<?php
/**
 * Live diagnostic for MAS_AuthHub admin SSO button inject.
 * Run on VPS: cd /home/newstargeted.com/public_html && php Test path...
 * Prefer: php /tmp/diag_admin_sso_live.php
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');

$root = '/home/newstargeted.com/public_html';
chdir($root);
require_once $root . '/lib/include.php';

$out = array(
    'cms_version' => defined('CMS_VERSION') ? CMS_VERSION : '?',
    'module_available' => cms_utils::module_available('MAS_AuthHub') ? 1 : 0,
);

$m = cms_utils::get_module('MAS_AuthHub');
if (!($m instanceof CMSModule)) {
    $out['error'] = 'module_get_failed';
    echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n";
    exit(2);
}

$out['version'] = $m->GetVersion();
$out['enable_admin_sso'] = $m->GetPreference('mas_ah_enable_admin_sso', '?');
$out['admin_sso_mode'] = $m->GetPreference('mas_ah_admin_sso_mode', '?');
$out['admin_sso_default_provider'] = $m->GetPreference('mas_ah_admin_sso_default_provider', '?');
$out['policy_allow'] = Mas_Ah_Policy::allowAdminSso($m) ? 1 : 0;
$out['hook_class'] = class_exists('Mas_Ah_AdminLoginUi', false) ? 1 : 0;
$out['lazy_admin'] = method_exists($m, 'LazyLoadAdmin') ? ($m->LazyLoadAdmin() ? 1 : 0) : 'default';
$out['lazy_frontend'] = method_exists($m, 'LazyLoadFrontend') ? ($m->LazyLoadFrontend() ? 1 : 0) : 'default';

$db = $m->GetDb();
$prefix = cms_db_prefix();
$row = $db->GetRow('SELECT module_name, status, version FROM ' . $prefix . 'modules WHERE module_name = ?', array('MAS_AuthHub'));
$out['modules_row'] = $row ? $row : null;

$providers = array();
foreach (Mas_Ah_DriverRegistry::listProviders($m, true) as $p) {
    $providers[] = array(
        'id' => (int) $p['id'],
        'name' => (string) $p['name'],
        'driver' => (string) $p['driver'],
    );
}
$out['enabled_providers'] = $providers;

$html = '';
$render_error = null;
try {
    $refUi = new ReflectionClass('Mas_Ah_AdminLoginUi');
    $ef = $refUi->getMethod('enabledFederatedProviders');
    $ef->setAccessible(true);
    $plist = $ef->invoke(null, $m);
    $rb = $refUi->getMethod('renderButtonsHtml');
    $rb->setAccessible(true);
    $html = (string) $rb->invoke(null, $m, $plist);
    $out['render_provider_count'] = count($plist);
} catch (Throwable $e) {
    $render_error = $e->getMessage();
}
$out['render_html_len'] = strlen($html);
$out['render_has_discord'] = (stripos($html, 'discord') !== false) ? 1 : 0;
$out['render_has_mas_authhub'] = (stripos($html, 'mas-authhub') !== false) ? 1 : 0;
$out['render_error'] = $render_error;

// Simulate whether hook is registered after construct (already constructed via get_module)
$hooks_present = 0;
try {
    $ref = new ReflectionClass('\\CMSMS\\HookManager');
    foreach (array('_hooks', 'hooks') as $prop) {
        if ($ref->hasProperty($prop)) {
            $p = $ref->getProperty($prop);
            $p->setAccessible(true);
            $val = $p->getValue();
            if (is_array($val) && isset($val['Core::LoginAttempted'])) {
                $hooks_present = is_array($val['Core::LoginAttempted']) ? count($val['Core::LoginAttempted']) : 1;
            }
            $out['hook_storage'] = $prop;
            break;
        }
    }
} catch (Throwable $e) {
    $out['hook_reflect_error'] = $e->getMessage();
}
$out['login_attempted_hooks_after_load'] = $hooks_present;

echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n";
