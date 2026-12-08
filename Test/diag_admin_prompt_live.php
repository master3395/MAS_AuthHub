<?php
/**
 * Live: confirm admin oauth_start uses prompt=none and signed admin state.
 * Does not print authorize URLs (may include client_id).
 */
$root = '/home/newstargeted.com/public_html';
chdir($root);
require_once $root . '/lib/include.php';
$mod = ModuleOperations::get_instance()->get_module_instance('MAS_AuthHub', '', true);
if (!$mod) {
    fwrite(STDERR, "AuthHub not loaded\n");
    exit(1);
}
require_once dirname(__DIR__) . '/lib/mas_ah_loader.php';
$db = $mod->GetDb();
$row = $db->GetRow('SELECT id FROM ' . cms_db_prefix() . 'mod_mas_ah_providers WHERE enabled=1 ORDER BY id ASC LIMIT 1');
$pid = (int) ($row['id'] ?? 0);
if ($pid < 1) {
    fwrite(STDERR, "no provider\n");
    exit(1);
}
$result = Mas_Ah_Router::startOAuth($mod, $pid, 'admin');
$redirect = is_array($result) ? (string) ($result['redirect'] ?? '') : '';
$qs = array();
parse_str((string) (parse_url($redirect, PHP_URL_QUERY) ?: ''), $qs);
$state = (string) ($qs['state'] ?? '');
$rt = class_exists('Mas_Ah_OAuthState', false)
    ? Mas_Ah_OAuthState::parseReturnType($mod, $state)
    : '';
$prompt = isset($qs['prompt']) ? (string) $qs['prompt'] : '';
$out = array(
    'has_redirect' => ($redirect !== ''),
    'return_type' => $rt,
    'prompt_value' => ($prompt !== '' ? $prompt : null),
    'prompt_none' => ($prompt === 'none'),
);
echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n";
exit(($out['prompt_none'] && $rt === 'admin') ? 0 : 1);
