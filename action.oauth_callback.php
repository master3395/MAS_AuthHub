<?php
if (!defined('CMS_VERSION')) exit;
if (!headers_sent()) {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');
}
// Discord/OIDC append bare ?code=&state= (not cntnt01-prefixed). CMSMS only maps cntnt01* into $params.
foreach (array('code', 'state', 'error', 'error_description') as $oauthKey) {
    if (!empty($params[$oauthKey])) {
        continue;
    }
    $raw = filter_input(INPUT_GET, $oauthKey, FILTER_UNSAFE_RAW);
    if (is_string($raw) && $raw !== '') {
        $params[$oauthKey] = $raw;
    }
}
$guessReturnType = Mas_Ah_OAuthCallbackRedirect::guessReturnType($this, $params);
$failRedirect = function ($msg) use ($guessReturnType) {
    Mas_Ah_OAuthCallbackRedirect::redirectWithMessage($this, $guessReturnType, $msg);
};
$providerId = (int) ($params['provider_id'] ?? 0);
$provider = Mas_Ah_DriverRegistry::getProvider($this, $providerId);
if (!$provider) {
    $failRedirect($this->Lang('error_generic'));
    return;
}
$driver = Mas_Ah_DriverRegistry::get((string) $provider['driver']);
if (!$driver) {
    $failRedirect($this->Lang('error_generic'));
    return;
}
// prompt=none can fail with interaction_required / consent_required; retry once interactively.
$retry = Mas_Ah_Router::maybeRetryInteractiveOAuth($this, $provider, $params);
if (!empty($retry['redirect'])) {
    redirect($retry['redirect'], true);
    return;
}
$oidc = ((string) $provider['driver'] === 'oidc');
$result = Mas_Ah_Router::handleOAuthCallback($this, $provider, $params, array(), $oidc);
if (!empty($result['redirect_mfa'])) {
    // Absolute /admin/mfa_challenge.php (never frontend /en/...).
    redirect((string) $result['redirect_mfa'], true);
    return;
}
if (!empty($result['redirect_admin'])) {
    Mas_Ah_CmsLoginBridge::redirectAfterLogin();
    return;
}
if (!empty($result['pending_merge']) && !empty($result['confirm_url'])) {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        @session_start();
    }
    unset($_SESSION['mas_ah_oauth_prompt_retried'], $_SESSION['mas_ah_oauth_prompt']);
    redirect((string) $result['confirm_url'], true);
    return;
}
if (!empty($result['success']) && ($result['type'] ?? '') === 'admin_link') {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        @session_start();
    }
    unset($_SESSION['mas_ah_oauth_prompt_retried'], $_SESSION['mas_ah_oauth_prompt']);
    if (empty($_SESSION['mas_ah_admin_settings_msg'])) {
        $_SESSION['mas_ah_admin_settings_msg'] = $this->Lang('admin_link_success');
    }
    redirect(Mas_Ah_AdminConnectedUi::myAccountSsoUrl(), true);
    return;
}
if (!empty($result['success']) && in_array(($result['type'] ?? ''), array('mams', 'mams_link'), true)) {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        @session_start();
    }
    unset($_SESSION['mas_ah_oauth_prompt_retried'], $_SESSION['mas_ah_oauth_prompt']);
    if (($result['type'] ?? '') === 'mams_link') {
        if (empty($_SESSION['mas_ah_mams_settings_msg'])) {
            $_SESSION['mas_ah_mams_settings_msg'] = $this->Lang('mams_link_success');
        }
    }
    $config = cms_utils::get_config();
    $mams = cms_utils::get_module('MAMS');
    $dest = 'profile';
    if ($mams) {
        if (($result['type'] ?? '') === 'mams_link') {
            $cs = trim((string) $mams->GetPreference('pageid_changesettings', ''));
            if ($cs !== '') {
                $dest = $cs;
            } else {
                $pref = trim((string) $mams->GetPreference('pageid_login', 'profile'));
                if ($pref !== '') {
                    $dest = $pref;
                }
            }
        } else {
            $pref = trim((string) $mams->GetPreference('pageid_login', 'profile'));
            if ($pref !== '') {
                $dest = $pref;
            }
        }
    }
    if (!empty($params['redirect'])) {
        redirect((string) $params['redirect']);
        return;
    }
    $contentops = cmsms()->GetContentOperations();
    $pageId = $contentops->GetPageIDFromAlias($dest);
    if ($pageId) {
        redirect_to_alias($dest);
        return;
    }
    redirect(rtrim((string) $config['root_url'], '/') . '/' . ltrim($dest, '/'));
    return;
}
$resolvedType = !empty($result['type']) ? (string) $result['type'] : Mas_Ah_OAuthCallbackRedirect::guessReturnType($this, $params);
$msg = $this->Lang('error_generic');
if (!empty($result['error']) && $result['error'] === 'already_linked_other') {
    $msg = $this->Lang('error_already_linked_other');
} elseif (!empty($result['error']) && $result['error'] === 'login_required') {
    $msg = $this->Lang('error_login_required_link');
} elseif (!empty($result['error']) && $result['error'] === 'admin_login_required') {
    $msg = $this->Lang('error_login_required_admin_link');
} elseif (!empty($result['error']) && in_array(
    $result['error'],
    array('admin_sso_not_enabled', 'admin_sso_opt_in_required', 'admin_discord_not_enabled', 'admin_discord_opt_in_required'),
    true
)) {
    $msg = $this->Lang('error_admin_sso_not_enabled');
} elseif (!empty($result['error']) && $result['error'] === 'provider_admin_disabled') {
    $msg = $this->Lang('error_provider_admin_disabled');
} elseif (!empty($result['error']) && $result['error'] === 'provider_frontend_disabled') {
    $msg = $this->Lang('error_provider_frontend_disabled');
} elseif (!empty($result['error']) && $result['error'] === 'no_admin_account') {
    $msg = $this->Lang('error_no_admin_account');
} elseif (!empty($result['error']) && $result['error'] === 'access_denied') {
    $msg = $this->Lang('error_admin_access_denied');
} elseif (!empty($result['error']) && $result['error'] === 'admin_login_failed') {
    $msg = $this->Lang('error_admin_login_failed');
} elseif (!empty($result['error']) && $result['error'] === 'no_mams_account') {
    $msg = $this->Lang('error_no_mams_account');
} elseif (!empty($result['error']) && in_array($result['error'], array('token_exchange_failed', 'missing_client_secret'), true)) {
    $msg = $this->Lang('error_token_exchange');
} elseif (!empty($result['error']) && $result['error'] === 'invalid_state') {
    $msg = $this->Lang('error_oauth_state');
}
Mas_Ah_OAuthCallbackRedirect::redirectWithMessage($this, $resolvedType, $msg);