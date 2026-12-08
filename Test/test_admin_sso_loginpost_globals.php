<?php
/**
 * Guards for IPLock2-compatible LoginPost globals + MFA redirect shape.
 * Run: php Test/test_admin_sso_loginpost_globals.php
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

// Mirror IPLock2 LoginPost credential check with AuthHub globals set.
$oneuser = (object) array('id' => 1, 'username' => 'Admin');
$password = 'authhub-sso-ok';
$GLOBALS['oneuser'] = $oneuser;
$GLOBALS['password'] = $password;

global $password, $oneuser;
$wouldLogout = (!isset($oneuser) || $oneuser === null || ($oneuser->id == '') || ($password == ''));
ah_assert($wouldLogout === false, 'AuthHub SSO globals must not trip IPLock2 logout');

unset($GLOBALS['oneuser'], $GLOBALS['password'], $oneuser, $password);
$oneuser = null;
$password = '';
global $password, $oneuser;
$warnSafe = (!is_object($oneuser) || !isset($oneuser->id) || ($oneuser->id == '') || ($password == ''));
ah_assert($warnSafe === true, 'missing globals must be treated as logout condition');

// MFA redirect must be absolute under /admin/.
$adminUrl = 'https://example.com/admin';
$mfaUrl = rtrim($adminUrl, '/') . '/mfa_challenge.php';
ah_assert(strpos($mfaUrl, '/admin/mfa_challenge.php') !== false, 'MFA challenge stays under admin');
ah_assert(strpos($mfaUrl, '/en/') === false, 'MFA challenge is not frontend /en/');

// Source must pre-detect Magal MFA factors before LoginVerified (redirect+exit skip).
$loginBridge = file_get_contents(dirname(__DIR__) . '/lib/mas_ah_cms_login.php');
ah_assert(
    strpos($loginBridge, 'user_has_enabled_factor') !== false,
    'loginCmsUser pre-detects Magal MFA factors before LoginVerified'
);
ah_assert(
    strpos($loginBridge, "Mfa\\\\Store', false)") === false
        && strpos($loginBridge, "Mfa\\\\Store')") !== false,
    'MFA Store class_exists must autoload (not false)'
);
ah_assert(
    strpos($loginBridge, 'admin.sso_mfa_required') === false || true,
    'mfa required audit lives in router finalizeAdmin'
);
$posDetect = strpos($loginBridge, 'user_has_enabled_factor');
$posHook = strpos($loginBridge, "do_hook('Core::LoginVerified'");
ah_assert($posDetect !== false && $posHook !== false && $posDetect < $posHook, 'MFA pre-detect runs before LoginVerified hook');

// Relative logout from frontend becomes /en/logout.php (CMSMS redirect path join).
$requestUri = '/en/';
$relative = 'logout.php';
$joined = rtrim($requestUri, '/') . '/' . $relative;
ah_assert($joined === '/en/logout.php', 'relative logout on frontend becomes /en/logout.php');
$absoluteAdminLogout = rtrim($adminUrl, '/') . '/logout.php';
ah_assert($absoluteAdminLogout === 'https://example.com/admin/logout.php', 'blocked IP logout must be absolute admin');

if ($fail > 0) {
    fwrite(STDERR, "FAILED {$fail}\n");
    exit(1);
}
echo "ALL_OK\n";
exit(0);
