<?php
if (!defined('CMS_VERSION')) {
    exit;
}

final class Mas_Ah_CmsLoginBridge
{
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
        $key = $loginOps->finalize_authentication($user);
        audit($user->id, 'Admin Username: ' . $user->username, 'Logged In via MAS_AuthHub');
        return $key;
    }

    public static function redirectAfterLogin()
    {
        $config = cms_utils::get_config();
        $adminBase = rtrim((string) $config['admin_url'], '/');
        if (isset($_SESSION['login_redirect_to'])) {
            $url_ob = new \cms_url($_SESSION['login_redirect_to']);
            unset($_SESSION['login_redirect_to']);
            $url_ob->erase_queryvar('_s_');
            $url_ob->erase_queryvar('sp_');
            $url_ob->set_queryvar(CMS_SECURE_PARAM_NAME, $_SESSION[CMS_USER_KEY]);
            $to = (string) $url_ob;
            if ($adminBase !== '' && stripos($to, $adminBase) !== 0) {
                redirect($adminBase . '/index.php');
            }
            redirect($to);
        }
        $homepage = \cms_userprefs::get_for_user($_SESSION['cms_userid'], 'homepage');
        if (!$homepage) {
            $homepage = $adminBase . '/index.php';
        }
        $homepage = html_entity_decode((string) \CmsAdminUtils::get_session_url($homepage));
        $home_l = strtolower($homepage);
        if ($homepage === '' || strpos($home_l, 'logout.php') !== false || strpos($home_l, 'login.php') !== false) {
            $homepage = $adminBase . '/index.php';
        } elseif (!preg_match('#^https?://#i', $homepage)) {
            // OAuth callback runs on the frontend; relative admin paths must stay under admin_url.
            $homepage = $adminBase . '/' . ltrim($homepage, '/');
        } elseif ($adminBase !== '' && stripos($homepage, $adminBase) !== 0) {
            // Never send admin SSO into a frontend member destination.
            $homepage = $adminBase . '/index.php';
        }
        redirect($homepage);
    }
}
