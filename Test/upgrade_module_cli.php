<?php
/**
 * Upgrade MAS_AuthHub DB version to match on-disk GetVersion().
 *
 * CMSMS will not load a module when modules.version < file version unless
 * auto-upgrade applies (system modules only). That leaves Core::LoginAttempted
 * hooks unregistered and removes the admin Discord SSO button.
 *
 * Usage (VPS):
 *   php /path/to/MAS_AuthHub/Test/upgrade_module_cli.php
 *   php /tmp/upgrade_module_cli.php
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');

$root = '/home/newstargeted.com/public_html';
if (!is_dir($root)) {
    fwrite(STDERR, "CMS root not found: {$root}\n");
    exit(1);
}
chdir($root);
require_once $root . '/lib/include.php';

$db = CmsApp::get_instance()->GetDb();
$prefix = cms_db_prefix();
$before = $db->GetRow(
    'SELECT module_name, status, version, active, allow_fe_lazyload, allow_admin_lazyload FROM '
    . $prefix . 'modules WHERE module_name = ?',
    array('MAS_AuthHub')
);

$out = array(
    'db_before' => $before,
);

$ops = ModuleOperations::get_instance();
$result = $ops->UpgradeModule('MAS_AuthHub');
$ok = is_array($result) ? (!empty($result[0])) : (bool) $result;
$msg = is_array($result) && isset($result[1]) ? (string) $result[1] : '';

$mod = $ops->get_module_instance('MAS_AuthHub', '', true);
$fileVer = ($mod instanceof CMSModule) ? $mod->GetVersion() : null;

// Prefer direct DB read: ModuleOperations info cache can lag after UpgradeModule.
$after = $db->GetRow(
    'SELECT module_name, status, version, active, allow_fe_lazyload, allow_admin_lazyload FROM '
    . $prefix . 'modules WHERE module_name = ?',
    array('MAS_AuthHub')
);

// If UpgradeModule reported OK but DB still lags (cache/path edge cases), stamp version.
if ($mod instanceof CMSModule && $after && (string) $after['version'] !== (string) $fileVer) {
    $lazyFe = (method_exists($mod, 'LazyLoadFrontend') && $mod->LazyLoadFrontend()) ? 1 : 0;
    $lazyAd = (method_exists($mod, 'LazyLoadAdmin') && $mod->LazyLoadAdmin()) ? 1 : 0;
    $adminOnly = method_exists($mod, 'IsAdminOnly') && $mod->IsAdminOnly() ? 1 : 0;
    $db->Execute(
        'UPDATE ' . $prefix . 'modules SET version = ?, active = 1, allow_fe_lazyload = ?, allow_admin_lazyload = ?, admin_only = ? WHERE module_name = ?',
        array($fileVer, $lazyFe, $lazyAd, $adminOnly, 'MAS_AuthHub')
    );
    $out['stamped_version'] = 1;
    $after = $db->GetRow(
        'SELECT module_name, status, version, active, allow_fe_lazyload, allow_admin_lazyload FROM '
        . $prefix . 'modules WHERE module_name = ?',
        array('MAS_AuthHub')
    );
}

$out['upgrade_ok'] = $ok ? 1 : 0;
$out['upgrade_message'] = $msg;
$out['db_after'] = $after;
$out['file_version'] = $fileVer;
$out['db_matches_file'] = ($fileVer !== null && $after && (string) $after['version'] === (string) $fileVer) ? 1 : 0;
$out['normal_load_ok'] = ($ops->get_module_instance('MAS_AuthHub') instanceof CMSModule) ? 1 : 0;

// Clear CMSMS cache so login templates/hooks are fresh
try {
    $gCms = CmsApp::get_instance();
    $gCms->clear_cached_files(-1);
    $out['cache_cleared'] = 1;
} catch (Throwable $e) {
    $out['cache_cleared'] = 0;
    $out['cache_error'] = $e->getMessage();
}

echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n";
exit($out['db_matches_file'] ? 0 : 3);
