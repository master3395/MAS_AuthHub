<?php
/**
 * Live: confirm admin oauth_start uses prompt=none and signed admin state.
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
Mas_Ah_Loader::boot($mod);
$db = $mod->GetDb();
$row = $db->GetRow('SELECT id FROM ' . cms_db_prefix() . 'mod_mas_ah_providers WHERE enabled=1 ORDER BY id ASC LIMIT 1');
$pid = (int) ($row['id'] ?? 0);
if ($pid < 1) {
    fwrite(STDERR, "no provider\n");
    exit(1);
}
$url = Mas_Ah_Router::startOAuth($mod, $pid, 'admin');
$redirect = is_array($url) ? (string) ($url['redirect'] ?? '') : '';
$hasPromptNone = (strpos($redirect, 'prompt=none') !== false);
$qs = [];
parse_str(parse_url($redirect, PHP_URL_QUERY) ?: '', $qs);
$state = (string) ($qs['state'] ?? '');
$rt = Mas_Ah_OAuthState::parseReturnType($mod, $state);
echo json_encode(array(
    'has_redirect' => ($redirect !== ''),
    'prompt_none' => $hasPromptNone,
    'return_type' => $rt,
    'has_prompt_param' => isset($qs['prompt']),
    'prompt_value' => $qs['prompt'] ?? null,
), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
// Do not print full authorize URL (may include client_id).
exit(($hasPromptNone && $rt === 'admin') ? 0 : 1);
