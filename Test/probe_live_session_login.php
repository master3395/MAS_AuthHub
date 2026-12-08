<?php
/**
 * Prove AuthHub can establish a real MAMS session without password.
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');
$root = '/home/newstargeted.com/public_html';
chdir($root);
require_once $root . '/lib/include.php';

$mod = cms_utils::get_module('MAS_AuthHub');
$mams = cms_utils::get_module('MAMS');
$db = CmsApp::get_instance()->GetDb();
$p = cms_db_prefix();

// Prefer an unlinked test user so we do not disturb Discord-linked owner mid-session.
$uid = (int) $db->GetOne(
    'SELECT u.id FROM ' . $p . 'module_mams_users u
     WHERE u.disabled=0 AND u.id NOT IN (
       SELECT mams_user_id FROM ' . $p . 'mod_mas_ah_user_links WHERE mams_user_id IS NOT NULL AND mams_user_id>0
     ) ORDER BY u.id ASC LIMIT 1'
);
if ($uid < 1) {
    $uid = (int) $db->GetOne('SELECT id FROM ' . $p . 'module_mams_users WHERE disabled=0 ORDER BY id ASC LIMIT 1');
}

$before = (int) $mams->LoggedInId();
$ok = Mas_Ah_MamsProvisioner::finalizeMamsLogin(
    $mod,
    $uid,
    array('id' => 1, 'name' => 'Discord', 'config' => array()),
    'probe-sub-' . $uid
);
$after = (int) $mams->LoggedInId();

// Logout again so we do not leave a CLI session sticky in DB as "active" for browser.
if (method_exists($mams, 'Logout')) {
    try {
        $mams->Logout();
    } catch (Throwable $e) {
        // ignore
    }
}
$afterLogout = (int) $mams->LoggedInId();

$out = array(
    'version' => $mod->GetVersion(),
    'test_uid' => $uid,
    'before' => $before,
    'finalize_ok' => $ok ? 1 : 0,
    'after' => $after,
    'session_matches' => ($after === $uid) ? 1 : 0,
    'after_logout' => $afterLogout,
);
echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n";
exit(($out['finalize_ok'] === 1 && $out['session_matches'] === 1) ? 0 : 1);
