<?php
/**
 * Force MAS_AuthHub modules.version to match on-disk GetVersion().
 * Also runs Upgrade() so method.upgrade.php side effects execute.
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');

$root = '/home/newstargeted.com/public_html';
chdir($root);
require_once $root . '/lib/include.php';

$out = array();
$db = CmsApp::get_instance()->GetDb();
$prefix = cms_db_prefix();

$before = $db->GetRow('SELECT module_name, status, version, active FROM ' . $prefix . 'modules WHERE module_name = ?', array('MAS_AuthHub'));
$out['db_before'] = $before;

$ops = ModuleOperations::get_instance();
$mod = $ops->get_module_instance('MAS_AuthHub', '', true);
if (!($mod instanceof CMSModule)) {
    $out['error'] = 'force_load_failed';
    echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n";
    exit(2);
}

$fileVer = $mod->GetVersion();
$dbVer = isset($before['version']) ? (string) $before['version'] : '0';
$out['file_version'] = $fileVer;
$out['db_version_before'] = $dbVer;

// Run method.upgrade.php explicitly with correct oldversion
$upgradeResult = $mod->Upgrade($dbVer, $fileVer);
$out['upgrade_return'] = $upgradeResult === false ? 'FALSE_success_convention' : $upgradeResult;

// Stamp DB version (CMSMS success path when Upgrade returns FALSE)
$lazyFe = (method_exists($mod, 'LazyLoadFrontend') && $mod->LazyLoadFrontend()) ? 1 : 0;
$lazyAd = (method_exists($mod, 'LazyLoadAdmin') && $mod->LazyLoadAdmin()) ? 1 : 0;
$adminOnly = method_exists($mod, 'IsAdminOnly') && $mod->IsAdminOnly() ? 1 : 0;

$ok = $db->Execute(
    'UPDATE ' . $prefix . 'modules SET version = ?, active = 1, allow_fe_lazyload = ?, allow_admin_lazyload = ?, admin_only = ? WHERE module_name = ?',
    array($fileVer, $lazyFe, $lazyAd, $adminOnly, 'MAS_AuthHub')
);
$out['update_ok'] = $ok ? 1 : 0;
$out['db_error'] = $ok ? '' : (string) $db->ErrorMsg();

$after = $db->GetRow('SELECT module_name, status, version, active, allow_fe_lazyload, allow_admin_lazyload FROM ' . $prefix . 'modules WHERE module_name = ?', array('MAS_AuthHub'));
$out['db_after'] = $after;

// Clear caches so LoadModules sees new version
try {
    // Clear ModuleOperations internal cache via reflection if present
    $ref = new ReflectionClass($ops);
    if ($ref->hasProperty('_moduleinfo')) {
        $p = $ref->getProperty('_moduleinfo');
        $p->setAccessible(true);
        $p->setValue($ops, array());
    }
} catch (Throwable $e) {
    $out['reflect_error'] = $e->getMessage();
}

try {
    CmsApp::get_instance()->clear_cached_files(-1);
    $out['cache_cleared'] = 1;
} catch (Throwable $e) {
    $out['cache_cleared'] = 0;
    $out['cache_error'] = $e->getMessage();
}

// Verify normal (non-force) load works like login page
$ops2 = ModuleOperations::get_instance();
$mod2 = $ops2->get_module_instance('MAS_AuthHub'); // no force
$out['normal_load_ok'] = ($mod2 instanceof CMSModule) ? 1 : 0;
$out['normal_load_version'] = ($mod2 instanceof CMSModule) ? $mod2->GetVersion() : null;
$out['hooks_class'] = class_exists('Mas_Ah_AdminLoginUi', false) ? 1 : 0;

$match = ($after && (string) $after['version'] === (string) $fileVer && $out['normal_load_ok'] === 1) ? 1 : 0;
$out['success'] = $match;

echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n";
exit($match ? 0 : 3);
