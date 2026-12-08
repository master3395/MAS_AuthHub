<?php
if (!defined('CMS_VERSION')) {
    exit;
}

final class Mas_Ah_CmsLoginBridge
{
    /**
     * Establish a CMS admin session after federated identity proof.
     *
     * @return array{mfa?:bool,key?:string,redirect_mfa?:string}
     */
    public static function loginCmsUser($user)
    {
        if (!$user || empty($user->id)) {
            throw new InvalidArgumentException('Invalid CMS user');
        }
        if (empty($user->active)) {
            throw new RuntimeException('User account is not active');
        }
        $loginOps = \CMSMS\LoginOperations::get_instance();
        $loginOps->initialize_authentication($user);

        if (class_exists('\\CMSMS\\Mfa\\AdminService', false)
            && method_exists('\\CMSMS\\Mfa\\AdminService', 'set_login_primary')
        ) {
            \CMSMS\Mfa\AdminService::set_login_primary('Discord');
        } else {
            $_SESSION['cms_login_primary'] = 'Discord';
        }

        // Magal core MFA (AdminService::on_login_verified) redirects+exits inside
        // Core::LoginVerified when factors exist. Detect first so AuthHub can return
        // redirect_mfa and log admin.sso_mfa_required instead of dying mid-callback.
        // Autoload Store/Schema (do not pass false): they may not be loaded yet on OAuth callback.
        if (class_exists('\\CMSMS\\Mfa\\Store')
            && method_exists('\\CMSMS\\Mfa\\Store', 'user_has_enabled_factor')
            && class_exists('\\CMSMS\\Mfa\\Schema')
            && \CMSMS\Mfa\Store::user_has_enabled_factor(\CMSMS\Mfa\Schema::REALM_ADMIN, (int) $user->id)
        ) {
            $_SESSION['cms_mfa_required'] = 1;
            $_SESSION['cms_mfa_realm'] = \CMSMS\Mfa\Schema::REALM_ADMIN;
            $_SESSION['cms_mfa_uid'] = (int) $user->id;
            $config = cms_utils::get_config();
            $mfaUrl = rtrim((string) $config['admin_url'], '/') . '/mfa_challenge.php';
            return array(
                'mfa' => true,
                'redirect_mfa' => $mfaUrl,
            );
        }

        // Same gate as admin/login.php for other LoginVerified consumers (e.g. TwoFactor).
        if (class_exists('\\CMSMS\\HookManager', false)) {
            \CMSMS\HookManager::do_hook('Core::LoginVerified', array('user' => $user));
        }
        if (!empty($_SESSION['cms_mfa_required'])) {
            $config = cms_utils::get_config();
            $mfaUrl = rtrim((string) $config['admin_url'], '/') . '/mfa_challenge.php';
            return array(
                'mfa' => true,
                'redirect_mfa' => $mfaUrl,
            );
        }

        // Legacy LoginPost modules (IPLock2) still read login.php globals $oneuser / $password.
        // Without them, LoginPost treats Discord SSO as a failed password login and redirects
        // to relative logout.php, which on the frontend OAuth callback becomes /en/logout.php.
        $GLOBALS['oneuser'] = $user;
        $GLOBALS['password'] = 'authhub-sso-ok';

        $key = $loginOps->finalize_authentication($user);
        $loginAction = 'Logged In (Discord)';
        if (class_exists('\\CMSMS\\Mfa\\AdminService', false)
            && method_exists('\\CMSMS\\Mfa\\AdminService', 'login_audit_action')
        ) {
            $loginAction = \CMSMS\Mfa\AdminService::login_audit_action('', true);
        } else {
            unset($_SESSION['cms_login_primary']);
        }
        audit($user->id, 'Admin Username: ' . $user->username, $loginAction);
        return array('key' => $key);
    }

    /**
     * Always land under admin_url after admin Discord/SSO.
     * OAuth callback runs on frontend index.php (returnid=home); never follow that returnid.
     */
    public static function redirectAfterLogin()
    {
        $config = cms_utils::get_config();
        $adminBase = rtrim((string) $config['admin_url'], '/');
        $fallback = ($adminBase !== '') ? ($adminBase . '/index.php') : '/admin/index.php';
        $target = $fallback;

        if (isset($_SESSION['login_redirect_to'])) {
            $url_ob = new \cms_url($_SESSION['login_redirect_to']);
            unset($_SESSION['login_redirect_to']);
            $url_ob->erase_queryvar('_s_');
            $url_ob->erase_queryvar('sp_');
            if (!empty($_SESSION[CMS_USER_KEY])) {
                $url_ob->set_queryvar(CMS_SECURE_PARAM_NAME, $_SESSION[CMS_USER_KEY]);
            }
            $to = (string) $url_ob;
            if (self::isAdminUrl($to, $adminBase)) {
                $target = $to;
            }
        } else {
            $homepage = \cms_userprefs::get_for_user($_SESSION['cms_userid'] ?? 0, 'homepage');
            if ($homepage) {
                try {
                    $homepage = html_entity_decode((string) \CmsAdminUtils::get_session_url($homepage));
                } catch (Throwable $e) {
                    $homepage = '';
                }
                $home_l = strtolower((string) $homepage);
                if ($homepage === '' || strpos($home_l, 'logout.php') !== false || strpos($home_l, 'login.php') !== false) {
                    $homepage = '';
                } elseif (!preg_match('#^https?://#i', $homepage)) {
                    $homepage = $adminBase . '/' . ltrim($homepage, '/');
                }
                if ($homepage !== '' && self::isAdminUrl($homepage, $adminBase)) {
                    $target = $homepage;
                }
            }
            // Prefer Magal/core safe resolver when present (rejects /en/profile etc.).
            if (class_exists('\\CMSMS\\Mfa\\AdminService', false)
                && method_exists('\\CMSMS\\Mfa\\AdminService', 'safe_post_login_url')
            ) {
                try {
                    $safe = (string) \CMSMS\Mfa\AdminService::safe_post_login_url(
                        ($target !== $fallback) ? $target : null
                    );
                    if ($safe !== '' && self::isAdminUrl($safe, $adminBase)) {
                        $target = $safe;
                    }
                } catch (Throwable $e) {
                    // keep $target
                }
            }
        }

        if (!self::isAdminUrl($target, $adminBase)) {
            $target = $fallback;
        }

        if (!empty($_SESSION[CMS_USER_KEY]) && strpos($target, CMS_SECURE_PARAM_NAME . '=') === false) {
            $sep = (strpos($target, '?') !== false) ? '&' : '?';
            $target .= $sep . CMS_SECURE_PARAM_NAME . '=' . rawurlencode((string) $_SESSION[CMS_USER_KEY]);
        }

        self::forceRedirect($target);
    }

    private static function isAdminUrl($url, $adminBase)
    {
        $url = (string) $url;
        $adminBase = rtrim((string) $adminBase, '/');
        if ($url === '' || $adminBase === '') {
            return false;
        }
        if (stripos($url, $adminBase . '/') === 0) {
            return true;
        }
        return strcasecmp(rtrim($url, '/'), $adminBase) === 0;
    }

    private static function forceRedirect($url)
    {
        $url = (string) $url;
        while (ob_get_level() > 0) {
            @ob_end_clean();
        }
        if (!headers_sent()) {
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
            header('Location: ' . $url, true, 302);
            exit;
        }
        // Frontend module actions may have already flushed output; JS fallback.
        $safe = htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
        echo '<script type="text/javascript">location.replace(' . json_encode($url) . ');</script>';
        echo '<noscript><meta http-equiv="Refresh" content="0;URL=' . $safe . '"></noscript>';
        echo '<p><a href="' . $safe . '">Continue to admin</a></p>';
        exit;
    }
}
