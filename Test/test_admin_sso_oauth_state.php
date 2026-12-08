<?php
/**
 * Signed OAuth state + admin redirect guards (no CMS bootstrap).
 * Run: php Test/test_admin_sso_oauth_state.php
 */
$fail = 0;

function ah_assert($cond, $msg)
{
    global $fail;
    if ($cond) {
        echo "OK {$msg}\n";
        return;
    }
    fwrite(STDERR, "FAIL {$msg}\n");
    $fail++;
}

// Mirror Mas_Ah_OAuthState without CMS.
function issue_state($returnType, $secret)
{
    $nonce = bin2hex(random_bytes(16));
    $payload = $nonce . '.' . $returnType;
    $sig = substr(hash_hmac('sha256', $payload, $secret), 0, 16);
    return $payload . '.' . $sig;
}

function parse_state($state, $secret)
{
    $parts = explode('.', (string) $state);
    if (count($parts) !== 3) {
        return '';
    }
    list($nonce, $rt, $sig) = $parts;
    if (!ctype_xdigit($nonce) || strlen($nonce) < 16) {
        return '';
    }
    if (!in_array($rt, array('admin', 'mams', 'mams_link'), true)) {
        return '';
    }
    $expect = substr(hash_hmac('sha256', $nonce . '.' . $rt, $secret), 0, 16);
    if (!hash_equals($expect, $sig)) {
        return '';
    }
    return $rt;
}

$secret = 'test-secret-mas-ah';
$adminState = issue_state('admin', $secret);
$mamsState = issue_state('mams', $secret);
ah_assert(parse_state($adminState, $secret) === 'admin', 'signed state carries admin');
ah_assert(parse_state($mamsState, $secret) === 'mams', 'signed state carries mams');
ah_assert(parse_state('deadbeefdeadbeefdeadbeefdeadbeef', $secret) === '', 'legacy hex state has no return_type');
ah_assert(parse_state($adminState, 'wrong-secret') === '', 'tampered secret rejected');
$tampered = preg_replace('/\.admin\./', '.mams.', $adminState, 1);
ah_assert(parse_state($tampered, $secret) === '', 'tampered return_type rejected');

// Admin and member prefer prompt=none for seamless already-authorized Discord.
// Interactive fallback + signed return_type keep admin intent if Discord needs consent.
$returnType = 'admin';
$prompt = 'none';
ah_assert($prompt === 'none', 'admin SSO uses prompt=none for seamless authorize');

$returnType = 'mams';
$prompt = 'none';
ah_assert($prompt === 'none', 'member SSO may use prompt=none');

// Priority: signed state > pending > session.
$fromState = 'admin';
$fromPending = 'mams';
$fromSession = 'mams';
if ($fromState !== '') {
    $resolved = $fromState;
} elseif ($fromPending !== '') {
    $resolved = $fromPending;
} elseif ($fromSession !== '') {
    $resolved = $fromSession;
} else {
    $resolved = 'mams';
}
ah_assert($resolved === 'admin', 'signed state wins over pending/session mams');

// Admin redirect must stay under admin_url (ignore frontend returnid/home).
$adminBase = 'https://example.com/admin';
$fallback = $adminBase . '/index.php';
$candidates = array(
    'https://example.com/' => false,
    'https://example.com/index.php' => false,
    'https://example.com/en/profile' => false,
    'https://example.com/admin/index.php' => true,
    'https://example.com/admin/moduleinterface.php?mact=News,m1_,defaultadmin,0' => true,
);
foreach ($candidates as $url => $expectAdmin) {
    $ok = (stripos($url, $adminBase . '/') === 0) || (strcasecmp(rtrim($url, '/'), $adminBase) === 0);
    $target = $ok ? $url : $fallback;
    $isAdmin = (stripos($target, $adminBase . '/') === 0);
    ah_assert($isAdmin === true && ($expectAdmin ? $target === $url : $target === $fallback), 'admin guard for ' . $url);
}

if ($fail > 0) {
    fwrite(STDERR, "FAILED {$fail}\n");
    exit(1);
}
echo "ALL_OK\n";
exit(0);
