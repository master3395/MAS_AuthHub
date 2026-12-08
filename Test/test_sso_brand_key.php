<?php
/**
 * Smoke-test brand key helpers without CMS bootstrap.
 * Run: php Test/test_sso_brand_key.php
 */

function provider_brand_key($name, $driver = '')
{
    $slug = strtolower(preg_replace('/[^a-z0-9]+/i', '', (string) $name));
    if ($slug !== '' && strpos($slug, 'discord') !== false) {
        return 'discord';
    }
    $driver = strtolower(trim((string) $driver));
    if ($driver === 'discord') {
        return 'discord';
    }
    return $driver !== '' ? preg_replace('/[^a-z0-9_-]/i', '', $driver) : 'sso';
}

$cases = array(
    array('Discord', 'oauth2', 'discord'),
    array('discord oauth', 'oauth2', 'discord'),
    array('Google', 'oidc', 'oidc'),
    array('Corp SAML', 'saml', 'saml'),
    array('', '', 'sso'),
);

$failed = 0;
foreach ($cases as $c) {
    $got = provider_brand_key($c[0], $c[1]);
    if ($got !== $c[2]) {
        fwrite(STDERR, "FAIL name={$c[0]} driver={$c[1]} expected={$c[2]} got={$got}\n");
        $failed++;
    } else {
        echo "OK {$c[0]}/{$c[1]} => {$got}\n";
    }
}
exit($failed > 0 ? 1 : 0);
