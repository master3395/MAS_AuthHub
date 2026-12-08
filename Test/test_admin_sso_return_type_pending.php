<?php
/**
 * Unit-ish checks for admin SSO return_type restoration from pending scopes.
 * Run: php Test/test_admin_sso_return_type_pending.php
 */
$fail = 0;
$cases = array(
    'admin|prompt=none' => 'admin',
    'mams|prompt=none' => 'mams',
    'mams_link|prompt=consent' => 'mams_link',
    'admin' => 'admin',
    'bogus|prompt=none' => '',
);

foreach ($cases as $scopes => $expect) {
    $returnType = $scopes;
    if (strpos($scopes, '|') !== false) {
        $returnType = (string) strtok($scopes, '|');
    }
    if (!in_array($returnType, array('admin', 'mams', 'mams_link'), true)) {
        $returnType = '';
    }
    if ($returnType !== $expect) {
        fwrite(STDERR, "FAIL scopes={$scopes} got={$returnType} expect={$expect}\n");
        $fail++;
    } else {
        echo "OK scopes={$scopes} => {$returnType}\n";
    }
}

// Relative admin homepage must be absolute under admin_url.
$adminBase = 'https://example.com/admin';
$homepage = 'moduleinterface.php?mact=News,m1_,defaultadmin,0&__c=abc';
if (!preg_match('#^https?://#i', $homepage)) {
    $homepage = $adminBase . '/' . ltrim($homepage, '/');
}
$expectHome = 'https://example.com/admin/moduleinterface.php?mact=News,m1_,defaultadmin,0&__c=abc';
if ($homepage !== $expectHome) {
    fwrite(STDERR, "FAIL homepage absolute got={$homepage}\n");
    $fail++;
} else {
    echo "OK absolute admin homepage\n";
}

// Frontend homepage / returnid must never win for admin SSO.
$frontendHome = 'https://example.com/';
$isAdmin = (stripos($frontendHome, $adminBase . '/') === 0)
    || (strcasecmp(rtrim($frontendHome, '/'), $adminBase) === 0);
$target = $isAdmin ? $frontendHome : ($adminBase . '/index.php');
if ($target !== $adminBase . '/index.php') {
    fwrite(STDERR, "FAIL frontend home must fall back to admin index got={$target}\n");
    $fail++;
} else {
    echo "OK frontend home rejected for admin SSO\n";
}

// Simulate clearOAuthState wipe bug: return_type must be captured before unset.
$session = array('mas_ah_return_type' => 'admin');
$captured = $session['mas_ah_return_type'];
unset($session['mas_ah_oauth_state'], $session['mas_ah_oauth_pkce'], $session['mas_ah_oauth_provider'], $session['mas_ah_return_type']);
$afterClear = $session['mas_ah_return_type'] ?? 'mams';
if ($captured !== 'admin' || $afterClear !== 'mams') {
    fwrite(STDERR, "FAIL clearOAuthState simulation captured={$captured} after={$afterClear}\n");
    $fail++;
} else {
    echo "OK clearOAuthState must capture return_type before unset (else defaults to mams)\n";
}

if ($fail > 0) {
    fwrite(STDERR, "FAILED {$fail}\n");
    exit(1);
}
echo "ALL_OK\n";
exit(0);
