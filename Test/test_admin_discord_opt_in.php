<?php
/**
 * Offline checks for Discord admin opt-in gating (no DB / CMS bootstrap).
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

expect('policy pref constant', strpos($policy, "PREF_ADMIN_DISCORD = 'admin_discord_login'") !== false, true);
expect('policy anyAdminDiscordEnabled', strpos($policy, 'function anyAdminDiscordEnabled') !== false, true);
expect('policy userAdminDiscordEnabled', strpos($policy, 'function userAdminDiscordEnabled') !== false, true);
expect('ui gates on anyAdminDiscordEnabled', strpos($ui, 'anyAdminDiscordEnabled()') !== false, true);
expect('ui discord-only opt-in notice', strpos($ui, 'discordAdminBlockedNotice') !== false, true);
expect('ui uses brand isDiscord', strpos($ui, 'isDiscord') !== false, true);
expect('router start gates opt-in', strpos($router, 'admin_discord_opt_in_required') !== false, true);
expect('router finalize checks user', strpos($router, 'admin_discord_not_enabled') !== false, true);
expect('cms login sets Discord primary', strpos($cmsLogin, "set_login_primary('Discord')") !== false
    || strpos($cmsLogin, "cms_login_primary'] = 'Discord'") !== false, true);
expect('lang opt-in required', strpos($lang, 'admin_discord_opt_in_required') !== false, true);
expect('version 1.0.20 module', strpos($mod, "return '1.0.20'") !== false, true);
expect('version 1.0.20 ini', strpos($ini, '1.0.20') !== false, true);
expect('cms login MFA pre-detect', strpos($cmsLogin, 'user_has_enabled_factor') !== false, true);

if ($fail > 0) {
    echo 'FAILED=' . $fail . PHP_EOL;
    exit(1);
}
echo 'ALL_OK' . PHP_EOL;
exit(0);
