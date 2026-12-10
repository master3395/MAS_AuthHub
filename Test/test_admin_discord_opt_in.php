<?php
/**
 * Offline checks for account-wide admin SSO opt-in gating (no DB / CMS bootstrap).
 * Run: php Test/test_admin_discord_opt_in.php
 */
declare(strict_types=1);

$fail = 0;
function expect(string $label, $got, $want): void
{
    global $fail;
    if ($got !== $want) {
        echo 'FAIL: ' . $label . ' got=' . var_export($got, true) . ' want=' . var_export($want, true) . PHP_EOL;
        $fail++;
        return;
    }
    echo 'OK: ' . $label . PHP_EOL;
}

$root = dirname(__DIR__);
$policy = (string) file_get_contents($root . '/lib/mas_ah_policy.php');
$ui = (string) file_get_contents($root . '/lib/mas_ah_admin_login_ui.php');
$router = (string) file_get_contents($root . '/lib/mas_ah_router.php');
$cmsLogin = (string) file_get_contents($root . '/lib/mas_ah_cms_login.php');
$lang = (string) file_get_contents($root . '/lang/en_US.php');
$mod = (string) file_get_contents($root . '/MAS_AuthHub.module.php');
$ini = (string) file_get_contents($root . '/moduleinfo.ini');

expect('policy pref constant', strpos($policy, "PREF_ADMIN_SSO = 'admin_sso_login'") !== false, true);
expect('policy anyAdminSsoEnabled', strpos($policy, 'function anyAdminSsoEnabled') !== false, true);
expect('policy userAdminSsoEnabled', strpos($policy, 'function userAdminSsoEnabled') !== false, true);
expect('ui gates on anyAdminSsoEnabled', strpos($ui, 'anyAdminSsoEnabled()') !== false, true);
expect('ui account-wide opt-in notice', strpos($ui, 'adminSsoBlockedNotice') !== false, true);
expect('router start gates opt-in', strpos($router, 'admin_sso_opt_in_required') !== false, true);
expect('router finalize checks user', strpos($router, 'admin_sso_not_enabled') !== false, true);
expect('cms login sets Discord primary', strpos($cmsLogin, "set_login_primary('Discord')") !== false
    || strpos($cmsLogin, "cms_login_primary'] = 'Discord'") !== false, true);
expect('lang opt-in required', strpos($lang, 'admin_sso_opt_in_required') !== false, true);
expect('version 1.0.22 module', strpos($mod, "return '1.0.22'") !== false, true);
expect('version 1.0.22 ini', strpos($ini, '1.0.22') !== false, true);
expect('cms login MFA pre-detect', strpos($cmsLogin, 'user_has_enabled_factor') !== false, true);

if ($fail > 0) {
    echo 'FAILED=' . $fail . PHP_EOL;
    exit(1);
}
echo 'ALL_OK' . PHP_EOL;
exit(0);
