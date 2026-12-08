<?php
/**
 * Offline checks for frontend Discord create + connect + email-match merge (no DB / CMS bootstrap).
 * Run: php Test/test_mams_discord_create_link.php
 */
$root = dirname(__DIR__);
$fail = 0;

function expect($label, $got, $want)
{
    global $fail;
    $ok = ($got === $want);
    echo ($ok ? 'PASS' : 'FAIL') . " {$label}\n";
    if (!$ok) {
        echo "  got=" . var_export($got, true) . " want=" . var_export($want, true) . "\n";
        $fail++;
    }
}

$prov = file_get_contents($root . '/lib/mas_ah_mams_provisioner.php');
$merge = file_get_contents($root . '/lib/mas_ah_mams_merge.php');
$router = file_get_contents($root . '/lib/mas_ah_router.php');
$consumer = file_get_contents($root . '/lib/class.mas_ah_mams_consumer.php');
$callback = file_get_contents($root . '/action.oauth_callback.php');
$confirm = file_get_contents($root . '/action.mams_link_confirm.php');
$unlink = file_get_contents($root . '/action.mams_unlink.php');
$tplSettings = file_get_contents($root . '/templates/mams_connected_accounts.tpl');
$tplMerge = file_get_contents($root . '/templates/mams_merge_confirm.tpl');
$lang = file_get_contents($root . '/lang/en_US.php');
$mod = file_get_contents($root . '/MAS_AuthHub.module.php');
$ini = file_get_contents($root . '/moduleinfo.ini');
$loader = file_get_contents($root . '/lib/mas_ah_loader.php');

expect('loader loads merge helper', strpos($loader, 'mas_ah_mams_merge.php') !== false, true);
expect('provisioner resolveForLogin', strpos($prov, 'function resolveForLogin') !== false, true);
expect('provisioner no silent email link in resolve', strpos($prov, "status' => 'email_match'") !== false, true);
expect('provisioner sso_only flag', strpos($prov, "authhub_auth_mode', 'sso_only'") !== false, true);
expect('provisioner random password', strpos($prov, 'random_bytes(32)') !== false, true);
expect('provisioner establishMamsSession', strpos($prov, 'function establishMamsSession') !== false, true);
expect('provisioner uses GetManipulator session', strpos($prov, 'GetManipulator') !== false, true);
expect('provisioner writes _set_saved_logindetails', strpos($prov, '_set_saved_logindetails') !== false, true);
expect('provisioner AddUser expires', strpos($prov, "AddUser(\$username, \$password, \$expires)") !== false, true);
expect('provisioner SetUserPropertyFull title-first', strpos($prov, "SetUserPropertyFull(\$propName, \$sub, (int) \$uid)") !== false, true);
expect('provisioner email username fallback', strpos($prov, 'GetUserID($email)') !== false || strpos($prov, 'GetUserID(\$email)') !== false, true);
expect('merge storePending', strpos($merge, 'function storePending') !== false, true);
expect('merge confirmPending', strpos($merge, 'function confirmPending') !== false, true);
expect('router pending_merge return', strpos($router, "'pending_merge' => true") !== false, true);
expect('router verified email profile', strpos($router, "'verified' => \$verified") !== false, true);
expect('router mams skips email auto link', strpos($router, "\$returnType === 'admin' && Mas_Ah_Policy::autoLinkByEmail") !== false, true);
expect('consumer CHANGESETTINGS', strpos($consumer, 'CAPABILITY_CHANGESETTINGS') !== false, true);
expect('consumer USESTDCHANGESETTINGS', strpos($consumer, 'CAPABILITY_USESTDCHANGESETTINGS') !== false, true);
expect('consumer mams_link start', strpos($consumer, "'return_type' => 'mams_link'") !== false, true);
expect('callback redirects pending_merge', strpos($callback, 'pending_merge') !== false, true);
expect('confirm action exists', is_string($confirm) && strlen($confirm) > 100, true);
expect('unlink action exists', is_string($unlink) && strlen($unlink) > 100, true);
expect('settings tpl connect named', strpos($tplSettings, 'mams_connect_named') !== false, true);
expect('settings tpl linked chip icons', strpos($tplSettings, 'mas-authhub-linked-chip') !== false, true);
expect('consumer connected icon_html', strpos($consumer, "'icon_html' => Mas_Ah_ProviderBrand::svg(\$brand)") !== false, true);
expect('merge tpl consent', strpos($tplMerge, 'mams_merge_confirm') !== false, true);
$configPhp = file_get_contents($root . '/lib/mas_ah_config.php');
expect('moduleActionUrl decodes CreateLink entities', strpos($configPhp, 'html_entity_decode') !== false, true);
expect('lang connect discord', strpos($lang, 'mams_connect_discord') !== false, true);
expect('lang merge title', strpos($lang, 'mams_merge_title') !== false, true);
expect('version 1.0.21 module', strpos($mod, "return '1.0.21'") !== false, true);
expect('version 1.0.21 ini', strpos($ini, '1.0.21') !== false, true);
expect('no em dash in new lang keys', preg_match('/mams_connect_discord.*\x{2014}/u', $lang) !== 1, true);

echo $fail === 0 ? "ALL PASS\n" : "FAILURES={$fail}\n";
exit($fail === 0 ? 0 : 1);
