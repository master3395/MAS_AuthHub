<?php
if (!defined('CMS_VERSION')) exit;

/**
 * OAuth authorize URL builder and prompt=none interactive fallback.
 */
final class Mas_Ah_OAuthAuthorize
{
    public static function buildUrl(CMSModule $mod, array $provider, array $context, $oidc)
    {
        $cfg = $provider['config'] ?? array();
        $authUrl = isset($cfg['authorize_url']) ? (string) $cfg['authorize_url'] : '';
        $clientId = isset($cfg['client_id']) ? (string) $cfg['client_id'] : '';
        if ($authUrl === '' || $clientId === '') {
            return '';
        }
        if (session_status() !== PHP_SESSION_ACTIVE) {
            @session_start();
        }
        $returnType = Mas_Ah_OAuthState::normalizeReturnType($context['return_type'] ?? 'mams');
        if ($returnType === '') {
            $returnType = 'mams';
        }
        // Sign return_type into state so frontend callback survives session loss (admin vs mams).
        $state = Mas_Ah_OAuthState::issue($mod, $returnType);
        $usePkce = Mas_Ah_ProviderScope::usesPkce($provider);
        $verifier = $usePkce ? bin2hex(random_bytes(32)) : '';
        $_SESSION['mas_ah_oauth_state'] = $state;
        $_SESSION['mas_ah_oauth_pkce'] = $verifier;
        $_SESSION['mas_ah_oauth_provider'] = (int) $provider['id'];
        $_SESSION['mas_ah_return_type'] = $returnType;
        $context['provider_name'] = (string) ($provider['name'] ?? '');
        $context['provider_driver'] = (string) ($provider['driver'] ?? '');
        $promptValue = self::resolvePrompt($cfg, $context);
        $_SESSION['mas_ah_oauth_prompt'] = $promptValue;
        self::persistPending($mod, $provider, $state, $verifier, $promptValue);
        $redirectUri = Mas_Ah_Config::moduleActionUrl($mod, 'oauth_callback', array(
            'provider_id' => (int) $provider['id'],
        ));
        $_SESSION['mas_ah_oauth_redirect_uri'] = $redirectUri;
        $scope = isset($cfg['scope']) ? (string) $cfg['scope'] : ($oidc ? 'openid profile email' : 'profile email');
        $params = array(
            'client_id' => $clientId,
            'response_type' => 'code',
            'redirect_uri' => $redirectUri,
            'scope' => $scope,
            'state' => $state,
        );
        if ($usePkce) {
            $challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');
            $params['code_challenge'] = $challenge;
            $params['code_challenge_method'] = 'S256';
        }
        if ($promptValue !== '') {
            $params['prompt'] = $promptValue;
        }
        if ($oidc && !empty($cfg['nonce'])) {
            $params['nonce'] = bin2hex(random_bytes(8));
            $_SESSION['mas_ah_oauth_nonce'] = $params['nonce'];
        }
        return $authUrl . (strpos($authUrl, '?') === false ? '?' : '&') . http_build_query($params);
    }

    /**
     * When prompt=none fails (consent/login still required), retry once without prompt=none.
     *
     * @return array{redirect?:string}|null
     */
    public static function maybeRetryInteractive(CMSModule $mod, array $provider, array $params)
    {
        $oauthError = isset($params['error']) ? (string) $params['error'] : '';
        if ($oauthError === '') {
            $rawErr = filter_input(INPUT_GET, 'error', FILTER_UNSAFE_RAW);
            if (is_string($rawErr) && $rawErr !== '') {
                $oauthError = $rawErr;
            }
        }
        if (!in_array($oauthError, array('interaction_required', 'consent_required', 'login_required'), true)) {
            return null;
        }
        if (session_status() !== PHP_SESSION_ACTIVE) {
            @session_start();
        }
        $priorPrompt = isset($_SESSION['mas_ah_oauth_prompt']) ? (string) $_SESSION['mas_ah_oauth_prompt'] : '';
        $state = isset($params['state']) ? (string) $params['state'] : '';
        if ($state === '') {
            $rawState = filter_input(INPUT_GET, 'state', FILTER_UNSAFE_RAW);
            if (is_string($rawState) && $rawState !== '') {
                $state = $rawState;
            }
        }
        if ($priorPrompt === '' && $state !== '') {
            $priorPrompt = self::promptFromPending($mod, $state);
        }
        if ($priorPrompt !== 'none' || !empty($_SESSION['mas_ah_oauth_prompt_retried'])) {
            return null;
        }
        // Restore return_type from signed state / pending BEFORE marking used / new authorize.
        // Session is often empty here (frontend callback after Discord, SameSite/session loss).
        // Defaulting to mams would turn an admin Discord button into a member /profile login.
        $returnType = Mas_Ah_OAuthState::normalizeReturnType($_SESSION['mas_ah_return_type'] ?? '');
        if ($returnType === '' && $state !== '') {
            $returnType = Mas_Ah_OAuthState::parseReturnType($mod, $state);
        }
        if ($returnType === '' && $state !== '') {
            $returnType = self::returnTypeFromPending($mod, $state);
        }
        if ($returnType === '') {
            $returnType = 'mams';
        }
        $_SESSION['mas_ah_return_type'] = $returnType;
        $_SESSION['mas_ah_oauth_prompt_retried'] = 1;
        if ($state !== '') {
            self::markPendingUsed($mod, $state);
        }
        Mas_Ah_Audit::log($mod, 'oauth.prompt_none_fallback', 'info', array(
            'error' => $oauthError,
            'provider_id' => (int) $provider['id'],
            'return_type' => $returnType,
        ), 0, (int) $provider['id']);
        $driver = Mas_Ah_DriverRegistry::get((string) $provider['driver']);
        if (!$driver) {
            return null;
        }
        $url = $driver->getAuthorizationUrl($mod, $provider, array(
            'return_type' => $returnType,
            'skip_prompt_none' => true,
        ));
        return ($url !== '') ? array('redirect' => $url) : null;
    }

    private static function resolvePrompt(array $cfg, array $context)
    {
        if (isset($cfg['prompt']) && is_string($cfg['prompt']) && $cfg['prompt'] !== '') {
            return (string) $cfg['prompt'];
        }
        if (!empty($context['force_consent'])) {
            return 'consent';
        }
        if (!empty($context['skip_prompt_none'])) {
            return '';
        }
        // prompt=none is Discord-friendly; Google/Facebook/Roblox/X often reject or ignore it.
        $brand = Mas_Ah_ProviderBrand::key(
            (string) ($context['provider_name'] ?? ''),
            (string) ($context['provider_driver'] ?? ''),
            $cfg
        );
        if (Mas_Ah_ProviderBrand::isDiscord($brand) || !empty($cfg['prompt_none'])) {
            return 'none';
        }
        return '';
    }

    private static function persistPending(CMSModule $mod, array $provider, $state, $verifier, $promptValue)
    {
        try {
            $db = $mod->GetDb();
            $db->Execute(
                'DELETE FROM ' . Mas_Ah_Tables::oauthAuthCodes()
                . ' WHERE client_id = ? AND expires_at < ?',
                array('sso_pending', time())
            );
            $scopeMeta = (string) $_SESSION['mas_ah_return_type'];
            if ($promptValue !== '') {
                $scopeMeta .= '|prompt=' . $promptValue;
            }
            $db->Execute(
                'INSERT INTO ' . Mas_Ah_Tables::oauthAuthCodes()
                . ' (code, client_id, user_id, scopes, redirect_uri, expires_at, used, created)'
                . ' VALUES (?,?,?,?,?,?,0,?)',
                array(
                    $state,
                    'sso_pending',
                    (int) $provider['id'],
                    $scopeMeta,
                    $verifier,
                    time() + 900,
                    time(),
                )
            );
        } catch (Throwable $e) {
            error_log('MAS_AuthHub oauth pending persist: ' . $e->getMessage());
        }
    }

    private static function promptFromPending(CMSModule $mod, $state)
    {
        try {
            $pending = $mod->GetDb()->GetRow(
                'SELECT scopes FROM ' . Mas_Ah_Tables::oauthAuthCodes()
                . ' WHERE code = ? AND client_id = ? LIMIT 1',
                array($state, 'sso_pending')
            );
            if (!empty($pending['scopes']) && preg_match('/\|prompt=([^|]+)/', (string) $pending['scopes'], $m)) {
                return (string) $m[1];
            }
        } catch (Throwable $e) {
            error_log('MAS_AuthHub oauth prompt-from-pending: ' . $e->getMessage());
        }
        return '';
    }

    /**
     * Read return_type from sso_pending scopes (e.g. admin|prompt=none).
     */
    private static function returnTypeFromPending(CMSModule $mod, $state)
    {
        try {
            $pending = $mod->GetDb()->GetRow(
                'SELECT scopes FROM ' . Mas_Ah_Tables::oauthAuthCodes()
                . ' WHERE code = ? AND client_id = ? LIMIT 1',
                array($state, 'sso_pending')
            );
            if (empty($pending['scopes'])) {
                return '';
            }
            $returnType = Mas_Ah_OAuthState::normalizeReturnType((string) $pending['scopes']);
            if ($returnType !== '') {
                return $returnType;
            }
        } catch (Throwable $e) {
            error_log('MAS_AuthHub oauth return-type-from-pending: ' . $e->getMessage());
        }
        return '';
    }

    private static function markPendingUsed(CMSModule $mod, $state)
    {
        try {
            $mod->GetDb()->Execute(
                'UPDATE ' . Mas_Ah_Tables::oauthAuthCodes()
                . ' SET used = 1 WHERE code = ? AND client_id = ?',
                array($state, 'sso_pending')
            );
        } catch (Throwable $e) {
            error_log('MAS_AuthHub oauth mark-pending-used: ' . $e->getMessage());
        }
    }
}
