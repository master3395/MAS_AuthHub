<?php
/**
 * Logged-in MAMS member unlinks an SSO provider (e.g. Discord) from Account settings.
 */
if (!defined('CMS_VERSION')) {
    exit;
}
if (!headers_sent()) {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');
}

$mams = cms_utils::get_module('MAMS');
if (!$mams || (int) $mams->LoggedInId() < 1) {
    echo '<p>' . cms_htmlentities($this->Lang('error_login_required_link')) . '</p>';
    return;
}

$mamsUid = (int) $mams->LoggedInId();
$providerId = (int) ($params['provider_id'] ?? 0);
if ($providerId < 1) {
    $raw = filter_input(INPUT_GET, 'provider_id', FILTER_VALIDATE_INT);
    if (is_int($raw) && $raw > 0) {
        $providerId = $raw;
    }
}
if ($providerId < 1) {
    echo '<p>' . cms_htmlentities($this->Lang('error_generic')) . '</p>';
    return;
}

$ok = Mas_Ah_UserLink::unlinkForMamsUser($this, $mamsUid, $providerId);
if ($ok) {
    Mas_Ah_Audit::log($this, 'mams.unlink_success', 'info', array('provider_id' => $providerId), $mamsUid, $providerId);
    if (session_status() !== PHP_SESSION_ACTIVE) {
        @session_start();
    }
    $_SESSION['mas_ah_mams_settings_msg'] = $this->Lang('mams_unlink_success');
} else {
    Mas_Ah_Audit::log($this, 'mams.unlink_failed', 'warning', array('provider_id' => $providerId), $mamsUid, $providerId);
}

$config = cms_utils::get_config();
$dest = trim((string) $mams->GetPreference('pageid_changesettings', ''));
if ($dest === '') {
    $dest = trim((string) $mams->GetPreference('pageid_login', 'profile'));
}
if ($dest === '') {
    $dest = 'profile';
}
$contentops = cmsms()->GetContentOperations();
if ($contentops->GetPageIDFromAlias($dest)) {
    redirect_to_alias($dest);
    return;
}
redirect(rtrim((string) $config['root_url'], '/') . '/');
