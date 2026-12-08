<?php
/**
 * Deeper diagnostic when get_module(MAS_AuthHub) fails.
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');

$root = '/home/newstargeted.com/public_html';
chdir($root);
require_once $root . '/lib/include.php';

$out = array();
$out['cms_version'] = CMS_VERSION;
$out['module_available'] = cms_utils::module_available('MAS_AuthHub') ? 1 : 0;

$ops = ModuleOperations::get_instance();
$info = $ops->GetInstalledModuleInfo();
$out['modules_row'] = isset($info['MAS_AuthHub']) ? $info['MAS_AuthHub'] : null;

// Check file/version vs DB
$mi = $root . '/modules/MAS_AuthHub/moduleinfo.ini';
$out['moduleinfo'] = is_readable($mi) ? parse_ini_file($mi) : null;
$modphp = $root . '/modules/MAS_AuthHub/MAS_AuthHub.module.php';
$out['module_php_exists'] = is_readable($modphp) ? 1 : 0;

// Try force load and capture errors
set_error_handler(function ($errno, $errstr, $errfile, $errline) use (&$out) {
    $out['php_errors'][] = array(
        'errno' => $errno,
        'str' => $errstr,
        'file' => $errfile,
        'line' => $errline,
    );
    return false;
});

try {
    $loaded = $ops->get_module_instance('MAS_AuthHub', '', true);
    $out['force_load_type'] = is_object($loaded) ? get_class($loaded) : gettype($loaded);
    $out['force_load_ok'] = is_object($loaded) ? 1 : 0;
    if (is_object($loaded)) {
        $out['force_version'] = $loaded->GetVersion();
        $out['enable_admin_sso'] = $loaded->GetPreference('mas_ah_enable_admin_sso', '?');
        $out['admin_sso_mode'] = $loaded->GetPreference('mas_ah_admin_sso_mode', '?');
        if (class_exists('Mas_Ah_DriverRegistry', false)) {
            $providers = array();
            foreach (Mas_Ah_DriverRegistry::listProviders($loaded, true) as $p) {
                $providers[] = array(
                    'id' => (int) $p['id'],
                    'name' => (string) $p['name'],
                    'driver' => (string) $p['driver'],
                );
            }
            $out['enabled_providers'] = $providers;
        } else {
            $out['driver_registry_missing'] = 1;
        }
        $out['admin_ui_class'] = class_exists('Mas_Ah_AdminLoginUi', false) ? 1 : 0;
        $out['policy_allow'] = class_exists('Mas_Ah_Policy', false) && Mas_Ah_Policy::allowAdminSso($loaded) ? 1 : 0;
    }
} catch (Throwable $e) {
    $out['force_load_exception'] = array(
        'class' => get_class($e),
        'message' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine(),
        'trace' => array_slice(array_map(function ($f) {
            return (isset($f['file']) ? $f['file'] : '?') . ':' . (isset($f['line']) ? $f['line'] : '?')
                . ' ' . (isset($f['class']) ? $f['class'] . $f['type'] : '') . (isset($f['function']) ? $f['function'] : '');
        }, $e->getTrace()), 0, 12),
    );
}

// Normal get_module again
$m = cms_utils::get_module('MAS_AuthHub');
$out['normal_get_module'] = is_object($m) ? get_class($m) : 'null';

// Are modules auto-loaded on admin login?
$out['lazyloadadmin_from_info'] = isset($info['MAS_AuthHub']['lazyloadadmin']) ? $info['MAS_AuthHub']['lazyloadadmin'] : null;
$out['lazyloadfrontend_from_info'] = isset($info['MAS_AuthHub']['lazyloadfrontend']) ? $info['MAS_AuthHub']['lazyloadfrontend'] : null;

echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n";
