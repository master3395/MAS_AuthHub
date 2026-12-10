<?php
/**
 * Offline checks for linked-provider identity labels and masking.
 * Run: php Test/test_link_identity.php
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

if (!defined('CMS_VERSION')) {
    define('CMS_VERSION', '2.2.10');
}
require_once dirname(__DIR__) . '/lib/mas_ah_link_identity.php';

expect('maskEmail basic', Mas_Ah_LinkIdentity::maskEmail('kim@example.com'), 'k***@e***.com');

$rowGoogle = array(
    'email' => '',
    'external_sub' => 'google-sub-1234567890',
    'attrs_json' => json_encode(array(
        'email' => 'user@gmail.com',
        'name' => 'Test User',
    )),
);
$g = Mas_Ah_LinkIdentity::fromUserLinkRow($rowGoogle);
expect('google email from attrs', $g['identity_kind'], 'email');
expect('google masked', $g['identity_display'], Mas_Ah_LinkIdentity::maskEmail('user@gmail.com'));

$rowRoblox = array(
    'email' => '',
    'external_sub' => 'rbx-long-subject-id-here-9988',
    'attrs_json' => json_encode(array(
        'name' => 'RobloxDisplay',
        'username' => 'roblox_user',
    )),
);
$r = Mas_Ah_LinkIdentity::fromUserLinkRow($rowRoblox);
expect('roblox prefers username', $r['identity_kind'], 'username');
expect('roblox value', $r['identity_value'], 'roblox_user');
expect('roblox not email', $r['identity_is_email'], false);

// Minimal unsigned JWT payload (alg:none style) for offline id_token enrichment test.
$jwtPayload = rtrim(strtr(base64_encode('{"email":"oidc@gmail.com","name":"Oidc Name"}'), '+/', '-_'), '=');
$fakeJwt = 'e30.' . $jwtPayload . '.sig';
$rowOidcToken = array(
    'email' => '',
    'external_sub' => 'google-oidc-sub',
    'attrs_json' => json_encode(array(
        'sub' => 'google-oidc-sub',
        'token' => array('id_token' => $fakeJwt),
    )),
);
$o = Mas_Ah_LinkIdentity::fromUserLinkRow($rowOidcToken);
expect('oidc token email', $o['identity_kind'], 'email');
expect('oidc token masked', strpos($o['identity_display'], '@') !== false, true);

$rowBare = array(
    'email' => '',
    'external_sub' => 'abcd1234efgh5678',
    'attrs_json' => '{}',
);
$b = Mas_Ah_LinkIdentity::fromUserLinkRow($rowBare);
expect('fallback sub kind', $b['identity_kind'], 'sub');
expect('fallback sub short', $b['identity_value'], 'abcd…5678');

$root = dirname(__DIR__);
$mamsTpl = (string) file_get_contents($root . '/templates/mams_connected_accounts.tpl');
$adminTpl = (string) file_get_contents($root . '/templates/admin_connected_accounts.tpl');
expect('mams tpl identity outside chip', strpos($mamsTpl, 'mas-authhub-linked-identity') !== false, true);
expect('mams tpl no inline email paren', strpos($mamsTpl, 'mas-authhub-linked-email') === false, true);
expect('admin tpl identity', strpos($adminTpl, 'mas-authhub-linked-identity') !== false, true);

$mams = (string) file_get_contents($root . '/lib/class.mas_ah_mams_consumer.php');
expect('mams augment identity', strpos($mams, 'Mas_Ah_LinkIdentity::augmentConnectedRow') !== false, true);

exit($fail > 0 ? 1 : 0);