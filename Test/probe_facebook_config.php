<?php
error_reporting(E_ALL);
$root = '/home/newstargeted.com/public_html';
chdir($root);
require_once $root . '/lib/include.php';
$mod = cms_utils::get_module('MAS_AuthHub');
$out = array('module_version' => $mod ? $mod->GetVersion() : '');
$p = Mas_Ah_DriverRegistry::getProvider($mod, 2);
if ($p) {
    $cfg = Mas_Ah_ProviderScope::configOf($p);
    $out['use_pkce'] = Mas_Ah_ProviderScope::usesPkce($p) ? 1 : 0;
    $out['client_id_len'] = strlen((string) ($cfg['client_id'] ?? ''));
    $out['has_secret'] = (string) Mas_Ah_Config::getProviderSecret($mod, 'facebook', 'client_secret') !== '' ? 1 : 0;
    $out['config_use_pkce'] = array_key_exists('use_pkce', $cfg) ? ($cfg['use_pkce'] ? 1 : 0) : null;
}
echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);