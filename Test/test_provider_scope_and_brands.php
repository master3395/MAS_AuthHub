<?php
/**
 * Offline checks for login scope, brands, presets, and white-UI require fix.
 * Run: php Test/test_provider_scope_and_brands.php
 */
$root = dirname(__DIR__);
$fail = 0;

function expect($label, $got, $want)
{
    global $fail;
    $ok = ($got === $want);
    echo ($ok ? '[PASS] ' : '[FAIL] ') . $label . ($ok ? '' : (' got=' . var_export($got, true) . ' want=' . var_export($want, true))) . PHP_EOL;
    if (!$ok) {
        $fail++;
    }
}

function expectTrue($label, $cond)
{
    expect($label, (bool) $cond, true);
}

define('CMS_VERSION', '2.2-test');
require_once $root . '/lib/mas_ah_provider_scope.php';
require_once $root . '/lib/mas_ah_provider_brand.php';
require_once $root . '/lib/mas_ah_provider_presets.php';

expect('scope normalize both', Mas_Ah_ProviderScope::normalize('BOTH'), 'both');
expect('scope normalize junk', Mas_Ah_ProviderScope::normalize('nope'), 'both');
expectTrue('allows admin both', Mas_Ah_ProviderScope::allowsAdmin(array('config' => array('login_scope' => 'both'))));
expectTrue('allows frontend both', Mas_Ah_ProviderScope::allowsFrontend(array('config' => array('login_scope' => 'both'))));
expectTrue('admin only admin', Mas_Ah_ProviderScope::allowsAdmin(array('config' => array('login_scope' => 'admin'))));
expectTrue('admin only not frontend', !Mas_Ah_ProviderScope::allowsFrontend(array('config' => array('login_scope' => 'admin'))));
expectTrue('frontend only frontend', Mas_Ah_ProviderScope::allowsFrontend(array('config' => array('login_scope' => 'frontend'))));
expectTrue('frontend only not admin', !Mas_Ah_ProviderScope::allowsAdmin(array('config' => array('login_scope' => 'frontend'))));
expectTrue('off neither admin', !Mas_Ah_ProviderScope::allowsAdmin(array('config' => array('login_scope' => 'off'))));
expectTrue('off neither frontend', !Mas_Ah_ProviderScope::allowsFrontend(array('config' => array('login_scope' => 'off'))));
expectTrue('legacy missing scope both', Mas_Ah_ProviderScope::of(array('config_json' => '{}')) === 'both');

expect('brand discord', Mas_Ah_ProviderBrand::key('Discord Login', 'oauth2'), 'discord');
expect('brand facebook', Mas_Ah_ProviderBrand::key('Facebook', 'oauth2'), 'facebook');
expect('brand google', Mas_Ah_ProviderBrand::key('Google', 'oidc'), 'google');
expect('brand roblox', Mas_Ah_ProviderBrand::key('Roblox', 'oidc'), 'roblox');
expect('brand twitter', Mas_Ah_ProviderBrand::key('Twitter / X', 'oauth2'), 'twitter');
expect('brand x config', Mas_Ah_ProviderBrand::key('X', 'oauth2', array('brand' => 'x')), 'twitter');
expectTrue('discord svg', Mas_Ah_ProviderBrand::svg('discord') !== '');
expectTrue('facebook svg', Mas_Ah_ProviderBrand::svg('facebook') !== '');
expectTrue('google svg', Mas_Ah_ProviderBrand::svg('google') !== '');
expectTrue('roblox svg', Mas_Ah_ProviderBrand::svg('roblox') !== '');
expectTrue('twitter svg', Mas_Ah_ProviderBrand::svg('twitter') !== '');

$presets = Mas_Ah_ProviderPresets::all();
foreach (array('discord', 'facebook', 'google', 'roblox', 'twitter') as $k) {
    expectTrue('preset ' . $k, isset($presets[$k]));
}
expect('twitter token auth', (string) $presets['twitter']['token_auth'], 'basic');
expect('google driver', (string) $presets['google']['driver'], 'oidc');
expect('roblox authorize host', (strpos((string) $presets['roblox']['authorize_url'], 'apis.roblox.com') !== false), true);

$files = array(
    'action.defaultadmin.php',
    'function.settings.php',
    'function.admin_settings.php',
    'function.donations.php',
    'method.install.php',
);
foreach ($files as $rel) {
    $src = file_get_contents($root . '/' . $rel);
    expectTrue($rel . ' no MAS_Common path', strpos($src, "/MAS_Common/lib/mas_admin_ui.php") === false);
    expectTrue($rel . ' uses mas_require', strpos($src, 'mas_require_mas_admin_ui') !== false);
}

expectTrue('bundled mas_admin_ui', is_readable($root . '/lib/mas_common/lib/mas_admin_ui.php'));

$router = file_get_contents($root . '/lib/mas_ah_router.php');
expectTrue('router provider admin scope', strpos($router, 'provider_admin_disabled') !== false);
expectTrue('router provider frontend scope', strpos($router, 'provider_frontend_disabled') !== false);
expectTrue('router basic token auth', strpos($router, "token_auth'] ?? 'body'") !== false || strpos($router, 'token_auth') !== false);
expectTrue('router twitter data unwrap', strpos($router, "info['data']") !== false);

$ui = file_get_contents($root . '/lib/mas_ah_admin_login_ui.php');
expectTrue('admin ui filters admin scope', strpos($ui, 'allowsAdmin') !== false);
expectTrue('admin ui requires account-wide SSO opt-in', strpos($ui, 'anyAdminSsoEnabled') !== false);

$consumer = file_get_contents($root . '/lib/class.mas_ah_mams_consumer.php');
expectTrue('consumer frontend scope', strpos($consumer, 'allowsFrontend') !== false);

$ver = file_get_contents($root . '/MAS_AuthHub.module.php');
expectTrue('version 1.0.22', strpos($ver, "return '1.0.22';") !== false);

echo PHP_EOL . ($fail === 0 ? 'ALL PASS' : ("FAILURES: $fail")) . PHP_EOL;
exit($fail === 0 ? 0 : 1);
