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
$providerId = (int) ($params['provider_id'] ?? 0);
$provider = Mas_Ah_DriverRegistry::getProvider($this, $providerId);
if (!$provider) {
    $__mc_out = '<p>' . cms_htmlentities($this->Lang('error_generic')) . '</p>';
    echo $__mc_out;
    return;
}
$driver = Mas_Ah_DriverRegistry::get((string) $provider['driver']);
if (!$driver) {
    $__mc_out = '<p>' . cms_htmlentities($this->Lang('error_generic')) . '</p>';
    echo $__mc_out;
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
if (!empty($result['success']) && in_array(($result['type'] ?? ''), array('mams', 'mams_link'), true)) {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        @session_start();
    }
    unset($_SESSION['mas_ah_oauth_prompt_retried'], $_SESSION['mas_ah_oauth_prompt']);
    $config = cms_utils::get_config();
    $mams = cms_utils::get_module('MAMS');
    $dest = 'profile';
    if ($mams) {
        $pref = trim((string) $mams->GetPreference('pageid_login', 'profile'));
        if ($pref !== '') {
            $dest = $pref;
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
$msg = $this->Lang('error_generic');
if (!empty($result['error']) && $result['error'] === 'already_linked_other') {
    $msg = 'That Discord account is already linked to a different member. Unlink it there first, or sign in with Discord.';
} elseif (!empty($result['error']) && $result['error'] === 'login_required') {
    $msg = 'Please sign in with your password first, then link Discord from Account settings.';
} elseif (!empty($result['error']) && ($result['error'] === 'admin_discord_not_enabled' || $result['error'] === 'admin_discord_opt_in_required')) {
    $msg = $this->Lang('error_admin_discord_not_enabled');
} elseif (!empty($result['error']) && $result['error'] === 'no_admin_account') {
    $msg = 'No CMS admin account is linked to this Discord login. Sign in with your admin password, or link Discord to your admin user in AuthHub.';
} elseif (!empty($result['error']) && $result['error'] === 'access_denied') {
    $msg = 'This Discord login is not allowed for CMS admin access.';
} elseif (!empty($result['error']) && $result['error'] === 'admin_login_failed') {
    $msg = 'Discord verified your identity, but CMS admin session could not be created. Try password login, or retry Discord SSO.';
}
$__mc_out = '<p>' . cms_htmlentities($msg) . '</p>';
echo $__mc_out;
