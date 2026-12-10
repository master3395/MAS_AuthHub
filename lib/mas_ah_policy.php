<?php
if (!defined('CMS_VERSION')) {
    exit;
}

final class Mas_Ah_Policy
{
    public const PREF_ADMIN_SSO = 'admin_sso_login';
    public const PREF_ADMIN_DISCORD = self::PREF_ADMIN_SSO;

    public static function allowAdminSso(CMSModule $mod)
    {
        return (int) $mod->GetPreference('mas_ah_enable_admin_sso', '1') === 1;
    }

    /**
     * Per-user admin SSO opt-in (cms_userprefs). Default off.
     */
    public static function userAdminSsoEnabled($userId)
    {
        $userId = (int) $userId;
        if ($userId < 1) {
            return false;
        }
        if (class_exists('\\CMSMS\\Mfa\\AdminService', false)
            && method_exists('\\CMSMS\\Mfa\\AdminService', 'admin_sso_enabled')
        ) {
            return (bool) \CMSMS\Mfa\AdminService::admin_sso_enabled($userId);
        }
        return (int) \cms_userprefs::get_for_user($userId, self::PREF_ADMIN_SSO, '0') === 1;
    }

    /**
     * True when at least one active admin opted into admin SSO.
     */
    public static function anyAdminSsoEnabled()
    {
        if (class_exists('\\CMSMS\\Mfa\\AdminService', false)
            && method_exists('\\CMSMS\\Mfa\\AdminService', 'any_admin_sso_enabled')
        ) {
            return (bool) \CMSMS\Mfa\AdminService::any_admin_sso_enabled();
        }
        try {
            $db = \CmsApp::get_instance()->GetDb();
            $prefix = \CmsApp::get_instance()->GetDbPrefix();
            $n = (int) $db->GetOne(
                'SELECT COUNT(*) FROM ' . $prefix . 'userprefs up
                 INNER JOIN ' . $prefix . 'users u ON u.user_id = up.user_id
                 WHERE up.preference = ? AND up.value = ? AND u.active = 1',
                array(self::PREF_ADMIN_SSO, '1')
            );
            return $n > 0;
        } catch (Throwable $e) {
            return false;
        } catch (Exception $e) {
            return false;
        }
    }

    public static function userAdminDiscordEnabled($userId)
    {
        return self::userAdminSsoEnabled($userId);
    }

    public static function anyAdminDiscordEnabled()
    {
        return self::anyAdminSsoEnabled();
    }

    public static function allowMamsSso(CMSModule $mod)
    {
        return (int) $mod->GetPreference('mas_ah_enable_mams_sso', '1') === 1;
    }

    public static function autoLinkByEmail(CMSModule $mod)
    {
        return (int) $mod->GetPreference('mas_ah_auto_link_email', '1') === 1;
    }

    public static function rateLimitAllow(CMSModule $mod, $bucket)
    {
        $max = (int) $mod->GetPreference('mas_ah_rate_per_hour', '60');
        if ($max < 1) {
            return true;
        }
        $key = 'mas_ah_rl_' . md5((string) $bucket);
        $raw = (string) $mod->GetPreference($key, '');
        $now = time();
        $window = 3600;
        $data = array('t' => $now, 'c' => 0);
        if ($raw !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $data = $decoded;
            }
        }
        if (!isset($data['t']) || ($now - (int) $data['t']) > $window) {
            $data = array('t' => $now, 'c' => 0);
        }
        $data['c'] = (int) ($data['c'] ?? 0) + 1;
        $mod->SetPreference($key, json_encode($data));
        return $data['c'] <= $max;
    }

    public static function cmsUserAllowed(CMSModule $mod, $user)
    {
        if (!$user || empty($user->id) || empty($user->active)) {
            return false;
        }
        $allowed = trim((string) $mod->GetPreference('mas_ah_admin_allowed_groups', ''));
        if ($allowed === '') {
            return true;
        }
        $ids = array_filter(array_map('intval', explode(',', $allowed)));
        if (count($ids) === 0) {
            return true;
        }
        $groups = $user->groups ?? array();
        foreach ($ids as $gid) {
            if (in_array($gid, $groups, true)) {
                return true;
            }
        }
        return false;
    }
}
