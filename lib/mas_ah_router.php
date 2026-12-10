<?php
if (!defined('CMS_VERSION')) exit;

final class Mas_Ah_Router
{
    public static function startOAuth(CMSModule $mod, $providerId, $returnType = 'mams')
    {
        if (!Mas_Ah_Policy::rateLimitAllow($mod, 'oauth_start_' . cms_utils::get_real_ip())) {
            return array('error' => 'rate_limited');
        }
        $provider = Mas_Ah_DriverRegistry::getProvider($mod, $providerId);
        if (!$provider || !(int) $provider['enabled']) {
            return array('error' => 'invalid_provider');
        }
        $driver = Mas_Ah_DriverRegistry::get((string) $provider['driver']);
        if (!$driver) {
            return array('error' => 'invalid_driver');
        }
        if (session_status() !== PHP_SESSION_ACTIVE) {
            @session_start();
        }
        $returnType = in_array($returnType, array('admin', 'admin_link', 'mams', 'mams_link'), true)
            ? $returnType
            : 'mams';
        if (($returnType === 'admin' || $returnType === 'admin_link') && !Mas_Ah_Policy::allowAdminSso($mod)) {
            return array('error' => 'admin_sso_disabled');
        }
        if (($returnType === 'admin' || $returnType === 'admin_link')
            && !Mas_Ah_ProviderScope::allowsAdmin($provider)
        ) {
            return array('error' => 'provider_admin_disabled');
        }
        if (($returnType === 'mams' || $returnType === 'mams_link') && !Mas_Ah_Policy::allowMamsSso($mod)) {
            return array('error' => 'mams_sso_disabled');
        }
        if (($returnType === 'mams' || $returnType === 'mams_link') && !Mas_Ah_ProviderScope::allowsFrontend($provider)) {
            return array('error' => 'provider_frontend_disabled');
        }
        if ($returnType === 'admin_link') {
            $cmsUid = (int) get_userid(false);
            if ($cmsUid < 1) {
                return array('error' => 'admin_login_required');
            }
        }
        // Avoid starting admin OAuth when no active admin account has opted in.
        // The resolved account is checked again after the callback.
        if ($returnType === 'admin' && !Mas_Ah_Policy::anyAdminSsoEnabled()) {
            return array('error' => 'admin_sso_opt_in_required');
        }
        $_SESSION['mas_ah_return_type'] = $returnType;
        $url = $driver->getAuthorizationUrl($mod, $provider, array('return_type' => $returnType));
        if ($url === '') {
            return array('error' => 'authorize_url_failed');
        }
        return array('redirect' => $url);
    }

    public static function buildOAuthAuthorizeUrl(CMSModule $mod, array $provider, array $context, $oidc)
    {
        return Mas_Ah_OAuthAuthorize::buildUrl($mod, $provider, $context, $oidc);
    }

    /**
     * @return array{redirect?:string}|null
     */
    public static function maybeRetryInteractiveOAuth(CMSModule $mod, array $provider, array $params)
    {
        return Mas_Ah_OAuthAuthorize::maybeRetryInteractive($mod, $provider, $params);
    }

    public static function handleOAuthCallback(CMSModule $mod, array $provider, array $params, array $context, $oidc)
    {
        if (!Mas_Ah_Policy::rateLimitAllow($mod, 'oauth_cb_' . cms_utils::get_real_ip())) {
            return array('error' => 'rate_limited');
        }
        if (session_status() !== PHP_SESSION_ACTIVE) {
            @session_start();
        }
        // Providers return unprefixed query args; prefer $params, fall back to GET.
        $state = isset($params['state']) ? (string) $params['state'] : '';
        if ($state === '') {
            $rawState = filter_input(INPUT_GET, 'state', FILTER_UNSAFE_RAW);
            if (is_string($rawState) && $rawState !== '') {
                $state = $rawState;
            }
        }
        $sessionOk = ($state !== '' && isset($_SESSION['mas_ah_oauth_state'])
            && hash_equals((string) $_SESSION['mas_ah_oauth_state'], $state));
        $pending = null;
        // Prefer unused pending; if already marked used (retry race), still recover PKCE/return_type.
        if ($state !== '') {
            try {
                $pending = $mod->GetDb()->GetRow(
                    'SELECT * FROM ' . Mas_Ah_Tables::oauthAuthCodes()
                    . ' WHERE code = ? AND client_id = ? AND expires_at >= ?'
                    . ' ORDER BY used ASC, id DESC LIMIT 1',
                    array($state, 'sso_pending', time())
                );
            } catch (Throwable $e) {
                error_log('MAS_AuthHub oauth pending lookup: ' . $e->getMessage());
                $pending = null;
            }
        }
        // Signed state carries return_type even when PHP session is empty after Discord.
        // PKCE still requires session or sso_pending row (verifier lives in pending.redirect_uri).
        $fromState = ($state !== '') ? Mas_Ah_OAuthState::parseReturnType($mod, $state) : '';
        if (!$sessionOk && empty($pending)) {
            Mas_Ah_Audit::log($mod, 'oauth.state_mismatch', 'error', array(
                'has_state' => ($state !== ''),
                'has_session' => isset($_SESSION['mas_ah_oauth_state']),
                'signed_return_type' => ($fromState !== ''),
            ), 0, (int) $provider['id']);
            return array('error' => 'invalid_state');
        }
        $fromPending = '';
        if (!empty($pending)) {
            if (!$sessionOk || empty($_SESSION['mas_ah_oauth_pkce'])) {
                $_SESSION['mas_ah_oauth_pkce'] = (string) ($pending['redirect_uri'] ?? '');
            }
            $scopeMeta = (string) ($pending['scopes'] ?? 'mams');
            $fromPending = self::normalizeReturnType($scopeMeta);
            if (preg_match('/\|prompt=([^|]+)/', $scopeMeta, $pm)) {
                $_SESSION['mas_ah_oauth_prompt'] = (string) $pm[1];
            }
            $_SESSION['mas_ah_oauth_state'] = $state;
        }
        $fromSession = self::normalizeReturnType($_SESSION['mas_ah_return_type'] ?? '');
        // Priority: signed state > pending scopes > session (session alone was wrong after Discord).
        if ($fromState !== '') {
            $resolvedType = $fromState;
        } elseif ($fromPending !== '') {
            $resolvedType = $fromPending;
        } elseif ($fromSession !== '') {
            $resolvedType = $fromSession;
        } else {
            $resolvedType = 'mams';
        }
        $_SESSION['mas_ah_return_type'] = $resolvedType;
        $code = isset($params['code']) ? (string) $params['code'] : '';
        if ($code === '') {
            $rawCode = filter_input(INPUT_GET, 'code', FILTER_UNSAFE_RAW);
            if (is_string($rawCode) && $rawCode !== '') {
                $code = $rawCode;
            }
        }
        if ($code === '') {
            $oauthError = isset($params['error']) ? (string) $params['error'] : '';
            if ($oauthError === '') {
                $rawErr = filter_input(INPUT_GET, 'error', FILTER_UNSAFE_RAW);
                if (is_string($rawErr) && $rawErr !== '') {
                    $oauthError = $rawErr;
                }
            }
            if ($oauthError !== '') {
                return array('error' => 'oauth_provider_error', 'oauth_error' => $oauthError);
            }
            return array('error' => 'missing_code');
        }
        $cfg = $provider['config'] ?? array();
        $tokenUrl = isset($cfg['token_url']) ? (string) $cfg['token_url'] : '';
        $clientId = isset($cfg['client_id']) ? (string) $cfg['client_id'] : '';
        $pkey = isset($provider['provider_key']) ? $provider['provider_key'] : ('provider_' . $provider['id']);
        $clientSecret = (string) Mas_Ah_Config::getProviderSecret($mod, $pkey, 'client_secret');
        if ($clientSecret === '') {
            Mas_Ah_Audit::log($mod, 'oauth.token_failed', 'error', array('reason' => 'missing_client_secret'), 0, (int) $provider['id']);
            Mas_Ah_Session::clearOAuthState();
            return array('error' => 'missing_client_secret');
        }
        $usePkce = Mas_Ah_ProviderScope::usesPkce($provider);
        $verifier = $usePkce && isset($_SESSION['mas_ah_oauth_pkce'])
            ? (string) $_SESSION['mas_ah_oauth_pkce']
            : '';
        $redirectUri = Mas_Ah_Config::moduleActionUrl($mod, 'oauth_callback', array('provider_id' => (int) $provider['id']));
        $fromRequest = Mas_Ah_OAuthCallbackRedirect::redirectUriFromCallbackRequest();
        if ($fromRequest !== '') {
            $redirectUri = $fromRequest;
        } elseif (session_status() === PHP_SESSION_ACTIVE && !empty($_SESSION['mas_ah_oauth_redirect_uri'])) {
            $redirectUri = (string) $_SESSION['mas_ah_oauth_redirect_uri'];
        }
        $tokenAuth = strtolower(trim((string) ($cfg['token_auth'] ?? 'body')));
        $tokenFields = array(
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => $redirectUri,
        );
        if ($usePkce && $verifier !== '') {
            $tokenFields['code_verifier'] = $verifier;
        }
        $extraHeaders = array();
        if ($tokenAuth === 'basic') {
            // Twitter/X OAuth 2.0 confidential clients use HTTP Basic + PKCE.
            $basic = base64_encode(rawurlencode($clientId) . ':' . rawurlencode($clientSecret));
            $extraHeaders[] = 'Authorization: Basic ' . $basic;
        } else {
            $tokenFields['client_id'] = $clientId;
            $tokenFields['client_secret'] = $clientSecret;
        }
        $tokenBody = self::httpPostForm($tokenUrl, $tokenFields, $extraHeaders);
        if ((!is_array($tokenBody) || empty($tokenBody['access_token'])) && $tokenAuth === 'basic') {
            // Some apps accept body client_id/secret with PKCE as a fallback.
            $tokenFields['client_id'] = $clientId;
            $tokenFields['client_secret'] = $clientSecret;
            $tokenBody = self::httpPostForm($tokenUrl, $tokenFields, array());
        }
        if (!is_array($tokenBody) || empty($tokenBody['access_token'])) {
            $providerError = '';
            if (is_array($tokenBody) && !empty($tokenBody['error'])) {
                $err = $tokenBody['error'];
                if (is_array($err)) {
                    $providerError = substr((string) ($err['message'] ?? ''), 0, 120);
                    if ($providerError === '' && isset($err['code'])) {
                        $providerError = 'code_' . (string) $err['code'];
                    }
                } else {
                    $providerError = substr((string) $err, 0, 64);
                }
            }
            Mas_Ah_Audit::log($mod, 'oauth.token_failed', 'error', array(
                'http' => is_array($tokenBody) ? 'empty' : 'fail',
                'provider_error' => $providerError,
                'pkce' => $usePkce ? 1 : 0,
            ), 0, (int) $provider['id']);
            Mas_Ah_Session::clearOAuthState();
            return array(
                'error' => 'token_exchange_failed',
                'oauth_error' => $providerError,
            );
        }
        // Mark pending used only after a successful token exchange (keeps PKCE recoverable on failure).
        if (!empty($pending) && (int) ($pending['used'] ?? 0) === 0) {
            try {
                $mod->GetDb()->Execute(
                    'UPDATE ' . Mas_Ah_Tables::oauthAuthCodes() . ' SET used = 1 WHERE id = ?',
                    array((int) $pending['id'])
                );
            } catch (Throwable $e) {
                error_log('MAS_AuthHub oauth pending mark-used: ' . $e->getMessage());
            }
        }
        $profile = self::fetchUserProfile($cfg, $tokenBody, $oidc);
        // Capture return_type BEFORE clearOAuthState() (it unsets mas_ah_return_type).
        $returnType = self::normalizeReturnType($_SESSION['mas_ah_return_type'] ?? $resolvedType);
        if ($returnType === '') {
            $returnType = 'mams';
        }
        Mas_Ah_Audit::log($mod, 'oauth.callback_resolved', 'info', array(
            'return_type' => $returnType,
            'from_state' => ($fromState !== ''),
            'from_pending' => ($fromPending !== ''),
            'had_session' => $sessionOk,
        ), 0, (int) $provider['id']);
        Mas_Ah_Session::clearOAuthState();
        return self::finalizeFederatedLogin($mod, $provider, $profile, $returnType);
    }

    /**
     * Normalize return_type from session/pending (strip |prompt= meta; empty if unknown).
     */
    private static function normalizeReturnType($raw)
    {
        $normalized = Mas_Ah_OAuthState::normalizeReturnType($raw);
        return $normalized !== '' ? $normalized : '';
    }

    /**
     * @return array<string,mixed>
     */
    private static function fetchUserProfile(array $cfg, array $tokenBody, $oidc)
    {
        $sub = '';
        $email = '';
        $name = '';
        $verified = false;
        if ($oidc && !empty($tokenBody['id_token'])) {
            $parts = explode('.', (string) $tokenBody['id_token']);
            if (count($parts) >= 2) {
                $payload = json_decode(base64_decode(strtr($parts[1], '-_', '+/')), true);
                if (is_array($payload)) {
                    $sub = isset($payload['sub']) ? (string) $payload['sub'] : '';
                    $email = isset($payload['email']) ? (string) $payload['email'] : '';
                    $name = isset($payload['name']) ? (string) $payload['name'] : '';
                    if (array_key_exists('email_verified', $payload)) {
                        $verified = !empty($payload['email_verified']);
                    }
                }
            }
        }
        $username = '';
        // Discord (and many OAuth2 IdPs) need userinfo even when an id_token sub exists.
        if (!empty($cfg['userinfo_url']) && ($sub === '' || $email === '' || $name === '' || $username === '')) {
            $info = self::httpGetJson((string) $cfg['userinfo_url'], (string) $tokenBody['access_token']);
            if (is_array($info)) {
                // Twitter/X users/me wraps the user under data.
                if (isset($info['data']) && is_array($info['data'])) {
                    $info = array_merge($info, $info['data']);
                }
                if ($sub === '') {
                    $sub = isset($info['sub']) ? (string) $info['sub'] : (isset($info['id']) ? (string) $info['id'] : '');
                }
                if ($email === '' && isset($info['email'])) {
                    $email = (string) $info['email'];
                }
                // Discord/X use username; Roblox may use preferred_username / nickname; OIDC uses name.
                if ($username === '' && isset($info['username'])) {
                    $username = (string) $info['username'];
                }
                if ($username === '' && isset($info['preferred_username'])) {
                    $username = (string) $info['preferred_username'];
                }
                if ($username === '' && isset($info['nickname'])) {
                    $username = (string) $info['nickname'];
                }
                if ($name === '' && isset($info['global_name']) && (string) $info['global_name'] !== '') {
                    $name = (string) $info['global_name'];
                }
                if ($name === '' && isset($info['name'])) {
                    $name = (string) $info['name'];
                }
                if ($name === '' && $username !== '') {
                    $name = $username;
                }
                if (array_key_exists('verified', $info)) {
                    $verified = !empty($info['verified']);
                } elseif (array_key_exists('email_verified', $info)) {
                    $verified = !empty($info['email_verified']);
                }
            }
        }
        if ($oidc && !empty($tokenBody['id_token']) && !$verified) {
            $parts = explode('.', (string) $tokenBody['id_token']);
            if (count($parts) >= 2) {
                $payload = json_decode(base64_decode(strtr($parts[1], '-_', '+/')), true);
                if (is_array($payload) && array_key_exists('email_verified', $payload)) {
                    $verified = !empty($payload['email_verified']);
                }
            }
        }
        if ($sub === '') {
            $sub = hash('sha256', (string) $tokenBody['access_token']);
        }
        return array(
            'sub' => $sub,
            'email' => $email,
            'name' => $name,
            'username' => $username,
            'verified' => $verified,
            'token' => $tokenBody,
        );
    }

    public static function finalizeFederatedLogin(CMSModule $mod, array $provider, array $profile, $returnType)
    {
        $returnType = self::normalizeReturnType($returnType);
        if ($returnType === '') {
            $returnType = 'mams';
        }
        $sub = (string) ($profile['sub'] ?? '');
        $email = strtolower(trim((string) ($profile['email'] ?? '')));
        $link = Mas_Ah_UserLink::findByExternal($mod, (int) $provider['id'], $sub);
        // Admin login requires an existing cms_user link (Connect from My Account).
        // Do not invent an admin binding from email alone on the login path.
        if ($returnType === 'admin') {
            return self::finalizeAdmin($mod, $provider, $profile, $link, $sub, $email);
        }
        if ($returnType === 'admin_link') {
            return self::finalizeAdminLink($mod, $provider, $profile, $link, $sub, $email);
        }
        if ($returnType === 'mams_link') {
            return self::finalizeMamsLink($mod, $provider, $profile, $link, $sub, $email);
        }
        return self::finalizeMams($mod, $provider, $profile, $link, $sub, $email);
    }

    private static function finalizeAdminLink(CMSModule $mod, array $provider, array $profile, $link, $sub, $email)
    {
        $cmsUserId = (int) get_userid(false);
        if ($cmsUserId < 1) {
            Mas_Ah_Audit::log($mod, 'admin.link_requires_login', 'warning', array('sub' => $sub), 0, (int) $provider['id']);
            return array('error' => 'admin_login_required');
        }
        if (!Mas_Ah_ProviderScope::allowsAdmin($provider)) {
            return array('error' => 'provider_admin_disabled');
        }
        if ($link && (int) ($link['cms_user_id'] ?? 0) > 0 && (int) $link['cms_user_id'] !== $cmsUserId) {
            Mas_Ah_Audit::log(
                $mod,
                'admin.link_conflict',
                'warning',
                array('sub' => $sub, 'other' => (int) $link['cms_user_id']),
                $cmsUserId,
                (int) $provider['id']
            );
            return array('error' => 'already_linked_other');
        }
        Mas_Ah_UserLink::upsert($mod, array(
            'provider_id' => (int) $provider['id'],
            'external_sub' => $sub,
            'cms_user_id' => $cmsUserId,
            'email' => $email,
            'attrs_json' => $profile,
        ));
        Mas_Ah_Audit::log($mod, 'admin.link_success', 'info', array(), $cmsUserId, (int) $provider['id']);
        return array('success' => true, 'type' => 'admin_link');
    }

    private static function finalizeMamsLink(CMSModule $mod, array $provider, array $profile, $link, $sub, $email)
    {
        $mams = cms_utils::get_module('MAMS');
        if (!$mams || (int) $mams->LoggedInId() < 1) {
            Mas_Ah_Audit::log($mod, 'mams.link_requires_login', 'warning', array('sub' => $sub), 0, (int) $provider['id']);
            return array('error' => 'login_required');
        }
        $mamsUid = (int) $mams->LoggedInId();
        if ($link && (int) ($link['mams_user_id'] ?? 0) > 0 && (int) $link['mams_user_id'] !== $mamsUid) {
            Mas_Ah_Audit::log($mod, 'mams.link_conflict', 'warning', array('sub' => $sub, 'other' => (int) $link['mams_user_id']), $mamsUid, (int) $provider['id']);
            return array('error' => 'already_linked_other');
        }
        Mas_Ah_UserLink::upsert($mod, array(
            'provider_id' => (int) $provider['id'],
            'external_sub' => $sub,
            'mams_user_id' => $mamsUid,
            'email' => $email,
            'attrs_json' => $profile,
        ));
        Mas_Ah_MamsProvisioner::finalizeMamsLogin($mod, $mamsUid, $provider, $sub);
        Mas_Ah_Audit::log($mod, 'mams.link_success', 'info', array(), $mamsUid, (int) $provider['id']);
        return array('success' => true, 'type' => 'mams_link');
    }

    private static function finalizeAdmin(CMSModule $mod, array $provider, array $profile, $link, $sub, $email)
    {
        $cmsUserId = $link ? (int) ($link['cms_user_id'] ?? 0) : 0;
        if ($cmsUserId < 1) {
            Mas_Ah_Audit::log($mod, 'admin.login_no_link', 'warning', array('sub' => $sub), 0, (int) $provider['id']);
            return array('error' => 'no_admin_account');
        }
        $userops = UserOperations::get_instance();
        $user = $userops->LoadUserByID($cmsUserId);
        if (!$user || !Mas_Ah_Policy::cmsUserAllowed($mod, $user)) {
            return array('error' => 'access_denied');
        }
        if (!Mas_Ah_ProviderScope::allowsAdmin($provider)) {
            Mas_Ah_Audit::log($mod, 'admin.sso_provider_scope_denied', 'warning', array(), $cmsUserId, (int) $provider['id']);
            return array('error' => 'provider_admin_disabled');
        }
        if (!Mas_Ah_Policy::userAdminSsoEnabled($cmsUserId)) {
            Mas_Ah_Audit::log($mod, 'admin.sso_not_enabled', 'warning', array(), $cmsUserId, (int) $provider['id']);
            return array('error' => 'admin_sso_not_enabled');
        }
        Mas_Ah_UserLink::upsert($mod, array(
            'provider_id' => (int) $provider['id'],
            'external_sub' => $sub,
            'cms_user_id' => $cmsUserId,
            'email' => $email,
            'attrs_json' => $profile,
        ));
        try {
            $loginResult = Mas_Ah_CmsLoginBridge::loginCmsUser($user);
        } catch (Throwable $e) {
            Mas_Ah_Audit::log($mod, 'admin.sso_login_failed', 'error', array(
                'msg' => $e->getMessage(),
            ), $cmsUserId, (int) $provider['id']);
            return array('error' => 'admin_login_failed');
        }
        if (!empty($loginResult['mfa']) && !empty($loginResult['redirect_mfa'])) {
            Mas_Ah_Session::startHubSession($mod, array('cms_user_id' => $cmsUserId, 'provider_id' => (int) $provider['id']));
            Mas_Ah_Audit::log($mod, 'admin.sso_mfa_required', 'info', array(), $cmsUserId, (int) $provider['id']);
            return array(
                'success' => true,
                'type' => 'admin',
                'redirect_mfa' => (string) $loginResult['redirect_mfa'],
            );
        }
        Mas_Ah_Session::startHubSession($mod, array('cms_user_id' => $cmsUserId, 'provider_id' => (int) $provider['id']));
        Mas_Ah_Audit::log($mod, 'admin.sso_success', 'info', array(), $cmsUserId, (int) $provider['id']);
        return array('success' => true, 'type' => 'admin', 'redirect_admin' => true);
    }

    private static function finalizeMams(CMSModule $mod, array $provider, array $profile, $link, $sub, $email)
    {
        $mamsUid = $link ? (int) ($link['mams_user_id'] ?? 0) : 0;
        if ($mamsUid < 1) {
            $resolved = Mas_Ah_MamsProvisioner::resolveForLogin($mod, $provider, $profile, $sub, $email);
            $status = (string) ($resolved['status'] ?? '');
            if ($status === 'email_match') {
                $offer = Mas_Ah_MamsMerge::storePending(
                    $mod,
                    $provider,
                    $profile,
                    (int) ($resolved['email_match_uid'] ?? 0)
                );
                return array(
                    'pending_merge' => true,
                    'confirm_url' => (string) ($offer['confirm_url'] ?? ''),
                    'token' => (string) ($offer['token'] ?? ''),
                );
            }
            if ($status === 'linked' || $status === 'created') {
                $mamsUid = (int) ($resolved['mams_uid'] ?? 0);
            }
        }
        if ($mamsUid < 1) {
            Mas_Ah_Audit::log($mod, 'mams.login_no_user', 'warning', array('sub' => $sub), 0, (int) $provider['id']);
            return array('error' => 'no_mams_account');
        }
        Mas_Ah_UserLink::upsert($mod, array(
            'provider_id' => (int) $provider['id'],
            'external_sub' => $sub,
            'mams_user_id' => $mamsUid,
            'email' => $email,
            'attrs_json' => $profile,
        ));
        Mas_Ah_MamsProvisioner::finalizeMamsLogin($mod, $mamsUid, $provider, $sub);
        Mas_Ah_Session::startHubSession($mod, array('mams_user_id' => $mamsUid, 'provider_id' => (int) $provider['id']));
        \CMSMS\HookManager::do_hook('MAS_AuthHub::OnMamsLogin', array(
            'mams_uid' => $mamsUid,
            'provider_id' => (int) $provider['id'],
            'sub' => $sub,
        ));
        Mas_Ah_Audit::log($mod, 'mams.sso_success', 'info', array(), $mamsUid, (int) $provider['id']);
        return array('success' => true, 'type' => 'mams');
    }

    public static function handleSamlAcs(CMSModule $mod, array $provider, array $params, array $context)
    {
        $cfg = $provider['config'] ?? array();
        $pkey = isset($provider['provider_key']) ? $provider['provider_key'] : ('provider_' . $provider['id']);
        $autoload = dirname(__DIR__) . '/vendor/autoload.php';
        if (!is_readable($autoload)) {
            Mas_Ah_Audit::log($mod, 'saml.vendor_missing', 'error', array(), 0, (int) $provider['id']);
            return array('error' => 'saml_not_configured');
        }
        require_once $autoload;
        if (!class_exists('OneLogin\\Saml2\\Auth')) {
            return array('error' => 'saml_not_configured');
        }
        try {
            $settings = self::buildSamlSettings($mod, $provider, $cfg, $pkey);
            $auth = new OneLogin\Saml2\Auth($settings);
            $auth->processResponse();
            if (!$auth->isAuthenticated()) {
                return array('error' => 'saml_auth_failed');
            }
            $attrs = $auth->getAttributes();
            $email = '';
            if (isset($attrs['email'][0])) {
                $email = (string) $attrs['email'][0];
            } elseif (isset($attrs['http://schemas.xmlsoap.org/ws/2005/05/identity/claims/emailaddress'][0])) {
                $email = (string) $attrs['http://schemas.xmlsoap.org/ws/2005/05/identity/claims/emailaddress'][0];
            }
            $sub = (string) $auth->getNameId();
            $profile = array('sub' => $sub, 'email' => $email, 'name' => $sub, 'saml' => $attrs);
            $returnType = isset($_SESSION['mas_ah_return_type']) ? (string) $_SESSION['mas_ah_return_type'] : 'mams';
            return self::finalizeFederatedLogin($mod, $provider, $profile, $returnType);
        } catch (Throwable $e) {
            Mas_Ah_Audit::log($mod, 'saml.exception', 'error', array('msg' => $e->getMessage()), 0, (int) $provider['id']);
            return array('error' => 'saml_error');
        }
    }

    public static function buildSamlSettings(CMSModule $mod, array $provider, array $cfg, $pkey)
    {
        $base = Mas_Ah_Config::callbackBaseUrl($mod);
        $spEntityId = isset($cfg['sp_entity_id']) ? (string) $cfg['sp_entity_id'] : $base . '/mas-authhub-sp';
        $acs = Mas_Ah_Config::moduleActionUrl($mod, 'saml_acs', array('provider_id' => (int) $provider['id']));
        return array(
            'strict' => true,
            'debug' => false,
            'sp' => array(
                'entityId' => $spEntityId,
                'assertionConsumerService' => array(
                    'url' => $acs,
                    'binding' => 'urn:oasis:names:tc:SAML:2.0:bindings:HTTP-POST',
                ),
            ),
            'idp' => array(
                'entityId' => isset($cfg['idp_entity_id']) ? (string) $cfg['idp_entity_id'] : '',
                'singleSignOnService' => array(
                    'url' => isset($cfg['idp_sso_url']) ? (string) $cfg['idp_sso_url'] : '',
                ),
                'x509cert' => isset($cfg['idp_cert']) ? (string) $cfg['idp_cert'] : '',
            ),
            'security' => array(
                'wantAssertionsSigned' => true,
            ),
        );
    }

    /**
     * @param string $url
     * @param array<string,string> $fields
     * @param string[] $extraHeaders
     * @return array<string,mixed>|null
     */
    private static function httpPostForm($url, array $fields, array $extraHeaders = array())
    {
        if ($url === '') {
            return null;
        }
        $headers = array_merge(array(
            'Accept: application/json',
            'Content-Type: application/x-www-form-urlencoded',
        ), $extraHeaders);
        $ch = curl_init($url);
        curl_setopt_array($ch, array(
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query($fields),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTPHEADER => $headers,
        ));
        $body = curl_exec($ch);
        if ($body === false) {
            return null;
        }
        $decoded = json_decode($body, true);
        if (is_array($decoded)) {
            return $decoded;
        }
        // Facebook token endpoint may return query-string bodies.
        $qs = array();
        parse_str((string) $body, $qs);
        return is_array($qs) && !empty($qs['access_token']) ? $qs : null;
    }

    private static function httpGetJson($url, $accessToken)
    {
        if ($url === '') {
            return null;
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTPHEADER => array(
                'Authorization: Bearer ' . $accessToken,
                'Accept: application/json',
            ),
        ));
        $body = curl_exec($ch);
        if ($body === false) {
            return null;
        }
        $decoded = json_decode($body, true);
        return is_array($decoded) ? $decoded : null;
    }
}
