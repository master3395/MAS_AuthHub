<?php
/**
 * Offline checks for profile Security tab split.
 * Run: php Test/test_profile_security_tab.php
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
$consumer = (string) file_get_contents($root . '/lib/class.mas_ah_mams_consumer.php');
$profile = (string) file_get_contents($root . '/lib/mas_ah_mams_profile.php');
$action = (string) file_get_contents($root . '/action.mams_security.php');
$unlink = (string) file_get_contents($root . '/action.mams_unlink.php');
$cb = (string) file_get_contents($root . '/action.oauth_callback.php');
$tabsJs = (string) file_get_contents($root . '/Test/site-assets/nt-profile-tabs.js');
$lang = (string) file_get_contents($root . '/lang/en_US.php');
$password = (string) file_get_contents($root . '/lib/mas_ah_mams_password.php');
$pwTpl = (string) file_get_contents($root . '/templates/mams_change_password.tpl');
$pwAction = (string) file_get_contents($root . '/action.mams_changepassword.php');
$mainMod = (string) file_get_contents($root . '/MAS_AuthHub.module.php');
$ini = (string) file_get_contents($root . '/moduleinfo.ini');

expect('consumer empty changesettings', strpos($consumer, 'get_changesettings_display($id, $returnid, $params)') !== false
    && strpos($consumer, "return '';") !== false, true);
expect('consumer render panel', strpos($consumer, 'function renderConnectedAccountsPanel') !== false, true);
expect('mams_security action', strpos($action, 'renderConnectedAccountsPanel') !== false, true);
expect('profile security url', strpos($profile, 'tab=security') !== false, true);
expect('profile heal inject', strpos($profile, 'data-nt-tab="security"') !== false, true);
expect('unlink redirect security', strpos($unlink, 'redirectToProfileSecurityTab') !== false, true);
expect('callback mams_link security', strpos($cb, "=== 'mams_link'") !== false
    && strpos($cb, 'redirectToProfileSecurityTab') !== false, true);
expect('tabs js security', strpos($tabsJs, "name === 'security'") !== false, true);
expect('lang security tab', strpos($lang, 'mams_profile_security_tab') !== false, true);
expect('security renders password', strpos($action, 'Mas_Ah_MamsPassword::renderPanel') !== false, true);
expect('password helper', strpos($password, 'function renderPanel') !== false
    && strpos($password, 'mams_changepassword') !== false, true);
expect('password template', strpos($pwTpl, 'mams_input_password') !== false, true);
expect('password action', strpos($pwAction, 'Mas_Ah_MamsPassword::handlePost') !== false, true);
expect('lang password heading', strpos($lang, 'mams_change_password_heading') !== false, true);
expect('password label contrast css', strpos($pwTpl, 'mas-authhub-password__label') !== false
    && strpos($pwTpl, '[data-nt-profile] .mas-authhub-password label') !== false, true);
expect('module version 1.0.28', strpos($mainMod, "return '1.0.28'") !== false
    && strpos($ini, 'version = "1.0.28"') !== false, true);

exit($fail > 0 ? 1 : 0);