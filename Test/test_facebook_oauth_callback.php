<?php
/**
 * Offline checks for Facebook PKCE disable + oauth callback failure redirects.
 */
$root = dirname(__DIR__);
$fail = 0;

function expect($label, $ok)
{
    global $fail;
    if (!$ok) {
        echo "FAIL: {$label}\n";
        $fail++;
        return;
    }
    echo "OK: {$label}\n";
}

$authorize = (string) file_get_contents($root . '/lib/mas_ah_oauth_authorize.php');
$router = (string) file_get_contents($root . '/lib/mas_ah_router.php');
$redirectHelper = (string) file_get_contents($root . '/lib/mas_ah_oauth_callback_redirect.php');
$session = (string) file_get_contents($root . '/lib/mas_ah_session.php');
$callback = (string) file_get_contents($root . '/action.oauth_callback.php');
$presets = (string) file_get_contents($root . '/lib/mas_ah_provider_presets.php');
$scope = (string) file_get_contents($root . '/lib/mas_ah_provider_scope.php');

expect('facebook preset disables pkce', strpos($presets, "'use_pkce' => false") !== false, true);
expect('authorize gates pkce on provider scope', strpos($authorize, 'Mas_Ah_ProviderScope::usesPkce') !== false, true);
expect('router token omits verifier when pkce off', strpos($router, 'if ($usePkce && $verifier !== \'\')') !== false, true);
expect('scope helper usesPkce exists', strpos($scope, 'function usesPkce') !== false, true);
expect('callback redirects failures not echo', strpos($callback, 'Mas_Ah_OAuthCallbackRedirect::redirectWithMessage') !== false, true);
expect('callback no error echo leftover', strpos($callback, 'echo $__mc_out') === false, true);
expect('authorize stores oauth redirect_uri in session', strpos($authorize, 'mas_ah_oauth_redirect_uri') !== false, true);
expect('router uses callback-request redirect_uri rebuild', strpos($router, 'redirectUriFromCallbackRequest') !== false, true);
expect('redirect helper strips oauth query params', strpos($redirectHelper, 'redirectUriFromCallbackRequest') !== false, true);
expect('session clear drops stored redirect_uri', strpos($session, 'mas_ah_oauth_redirect_uri') !== false, true);

exit($fail > 0 ? 1 : 0);