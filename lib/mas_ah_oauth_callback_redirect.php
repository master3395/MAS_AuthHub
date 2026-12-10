<?php
/**
 * OAuth callback failure redirects (never leave code/state in the browser URL).
 */
if (!defined('CMS_VERSION')) {
    exit;
}

final class Mas_Ah_OAuthCallbackRedirect
{
    /**
     * Best-effort return_type before full callback handling (signed state > session).
     *
     * @param array<string,mixed> $params
     */
    public static function guessReturnType(CMSModule $mod, array $params)
    {
        $state = isset($params['state']) ? (string) $params['state'] : '';
        if ($state === '') {
            $rawState = filter_input(INPUT_GET, 'state', FILTER_UNSAFE_RAW);
            if (is_string($rawState) && $rawState !== '') {
                $state = $rawState;
            }
        }
        if ($state !== '') {
            $fromState = Mas_Ah_OAuthState::parseReturnType($mod, $state);
            if ($fromState !== '') {
                return $fromState;
            }
        }
        if (session_status() !== PHP_SESSION_ACTIVE) {
            @session_start();
        }
        $fromSession = Mas_Ah_OAuthState::normalizeReturnType($_SESSION['mas_ah_return_type'] ?? '');
        return $fromSession !== '' ? $fromSession : 'mams';
    }

    /**
     * Redirect with a flash message; strips oauth query params from the address bar.
     */
    public static function redirectWithMessage(CMSModule $mod, $returnType, $message)
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            @session_start();
        }
        $returnType = Mas_Ah_OAuthState::normalizeReturnType($returnType);
        if ($returnType === '') {
            $returnType = 'mams';
        }
        unset($_SESSION['mas_ah_oauth_prompt_retried'], $_SESSION['mas_ah_oauth_prompt']);
        if ($returnType === 'admin' || $returnType === 'admin_link') {
            if ($returnType === 'admin') {
                $_SESSION['mas_ah_admin_login_oauth_msg'] = (string) $message;
                redirect(self::adminLoginUrl(), true);
                return;
            }
            $_SESSION['mas_ah_admin_settings_msg'] = (string) $message;
            redirect(Mas_Ah_AdminConnectedUi::myAccountSsoUrl(), true);
            return;
        }
        $_SESSION['mas_ah_mams_settings_msg'] = (string) $message;
        if ($returnType === 'mams_link') {
            Mas_Ah_MamsProfile::redirectToProfileSecurityTab();
            return;
        }
        $dest = self::mamsSettingsAlias(false);
        $contentops = cmsms()->GetContentOperations();
        $pageId = $contentops->GetPageIDFromAlias($dest);
        if ($pageId) {
            redirect_to_alias($dest);
            return;
        }
        $config = cms_utils::get_config();
        redirect(rtrim((string) $config['root_url'], '/') . '/' . ltrim($dest, '/'));
    }

    public static function adminLoginUrl()
    {
        $config = cms_utils::get_config();
        $admin = rtrim((string) ($config['admin_url'] ?? ''), '/');
        if ($admin === '') {
            $admin = rtrim((string) ($config['root_url'] ?? ''), '/') . '/admin';
        }
        return $admin . '/login.php';
    }

    /**
     * Rebuild redirect_uri from this callback request (minus code/state/error).
     * Facebook requires byte-identical redirect_uri vs the OAuth dialog.
     */
    public static function redirectUriFromCallbackRequest()
    {
        $host = isset($_SERVER['HTTP_HOST']) ? (string) $_SERVER['HTTP_HOST'] : '';
        if ($host === '') {
            return '';
        }
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443)
            || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https');
        $scheme = $https ? 'https' : 'http';
        $uri = isset($_SERVER['REQUEST_URI']) ? (string) $_SERVER['REQUEST_URI'] : '';
        if ($uri === '') {
            return '';
        }
        $path = $uri;
        $query = '';
        if (strpos($uri, '?') !== false) {
            list($path, $query) = explode('?', $uri, 2);
        }
        if (strpos($query, '#') !== false) {
            $query = (string) strtok($query, '#');
        }
        $params = array();
        if ($query !== '') {
            parse_str($query, $params);
        }
        foreach (array('code', 'state', 'error', 'error_description', 'error_reason') as $strip) {
            unset($params[$strip]);
        }
        $rebuilt = $scheme . '://' . $host . $path;
        if (!empty($params)) {
            $rebuilt .= '?' . http_build_query($params);
        }
        return $rebuilt;
    }

    private static function mamsSettingsAlias($preferChangeSettings)
    {
        $mams = cms_utils::get_module('MAMS');
        if (!$mams) {
            return 'profile';
        }
        if ($preferChangeSettings) {
            $cs = trim((string) $mams->GetPreference('pageid_changesettings', ''));
            if ($cs !== '') {
                return $cs;
            }
        }
        $pref = trim((string) $mams->GetPreference('pageid_login', 'profile'));
        return $pref !== '' ? $pref : 'profile';
    }
}