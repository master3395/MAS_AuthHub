<?php
/**
 * Counts only. Does not print tokens, secrets, session ids, or context JSON.
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');

$root = '/home/newstargeted.com/public_html';
if (!is_dir($root)) {
    fwrite(STDERR, "CMS root not found\n");
    exit(1);
}
chdir($root);
require_once $root . '/lib/include.php';

$db = CmsApp::get_instance()->GetDb();
$p = cms_db_prefix();
$out = array('ok' => 1);
foreach (array('mod_mas_ah_sessions', 'mod_mas_ah_tokens', 'mod_mas_ah_audit_log') as $t) {
    $count = $db->GetOne('SELECT COUNT(*) FROM ' . $p . $t);
    $out[$t] = ($count === false || $count === null) ? null : (int) $count;
}
$now = time();
$active = $db->GetOne('SELECT COUNT(*) FROM ' . $p . 'mod_mas_ah_sessions WHERE revoked = 0 AND expires_at > ' . (int) $now);
$expired = $db->GetOne('SELECT COUNT(*) FROM ' . $p . 'mod_mas_ah_sessions WHERE revoked = 0 AND expires_at <= ' . (int) $now);
$revoked = $db->GetOne('SELECT COUNT(*) FROM ' . $p . 'mod_mas_ah_sessions WHERE revoked = 1');
$out['sessions_active'] = (int) $active;
$out['sessions_expired'] = (int) $expired;
$out['sessions_revoked'] = (int) $revoked;
$types = $db->GetArray('SELECT token_type, COUNT(*) AS c FROM ' . $p . 'mod_mas_ah_tokens GROUP BY token_type');
$out['token_types'] = array();
if (is_array($types)) {
    foreach ($types as $row) {
        $out['token_types'][(string) $row['token_type']] = (int) $row['c'];
    }
}
$events = $db->GetArray('SELECT event, severity, FROM_UNIXTIME(created) AS ts FROM ' . $p . 'mod_mas_ah_audit_log ORDER BY id DESC LIMIT 5');
$out['audit_latest_events'] = array();
if (is_array($events)) {
    foreach ($events as $row) {
        $out['audit_latest_events'][] = array(
            'event' => (string) $row['event'],
            'severity' => (string) $row['severity'],
            'ts' => (string) $row['ts'],
        );
    }
}
echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), PHP_EOL;
