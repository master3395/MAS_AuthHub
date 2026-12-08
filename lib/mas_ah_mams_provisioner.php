<?php
if (!defined('CMS_VERSION')) {
    exit;
}

final class Mas_Ah_MamsProvisioner
{
    public static function mamsModule()
    {
        $m = cms_utils::get_module('MAMS');
        return $m ? $m : null;
    }

    /**
     * Resolve MAMS user for SSO without silent email hijack.
     *
     * @return array{status:string,mams_uid?:int,email_match_uid?:int}
     *   status: linked|email_match|created|jit_disabled|failed
     */
    public static function resolveForLogin(CMSModule $mod, array $provider, array $profile, $sub, $email)
    {
        $mams = self::mamsModule();
        if (!$mams) {
            return array('status' => 'failed');
        }
        $propName = self::connectingProperty($provider);
        $existing = self::findMamsUserByProperty($mams, $propName, $sub);
        if ($existing > 0) {
            return array('status' => 'linked', 'mams_uid' => $existing);
        }

        $email = strtolower(trim((string) $email));
        $verified = !empty($profile['verified']);
        // Only offer email-match merge when Discord (or IdP) marks the email verified.
        if ($email !== '' && $verified) {
            $byEmail = self::findMamsUserByEmail($mams, $email);
            if ($byEmail > 0) {
                return array('status' => 'email_match', 'email_match_uid' => $byEmail);
            }
        }

        $jit = (int) $mod->GetPreference('mas_ah_mams_jit_create', '1');
        if ($jit !== 1) {
            return array('status' => 'jit_disabled');
        }

        // Unverified emails must not claim an address that may belong to someone else.
        $createEmail = ($email !== '' && $verified) ? $email : '';
        $uid = self::jitCreate($mod, $mams, $provider, $profile, $sub, $createEmail, $propName);
        if ($uid < 1) {
            return array('status' => 'failed');
        }
        return array('status' => 'created', 'mams_uid' => $uid);
    }

    /**
     * Legacy helper: provision or return existing by connecting property only (no silent email link).
     */
    public static function provisionOrLink(CMSModule $mod, array $provider, array $profile, $sub, $email)
    {
        $resolved = self::resolveForLogin($mod, $provider, $profile, $sub, $email);
        if (($resolved['status'] ?? '') === 'linked' || ($resolved['status'] ?? '') === 'created') {
            return (int) ($resolved['mams_uid'] ?? 0);
        }
        return 0;
    }

    /**
     * Public JIT create used when the member declines email-match merge.
     */
    public static function jitCreateOnly(CMSModule $mod, array $provider, array $profile, $sub, $email)
    {
        $mams = self::mamsModule();
        if (!$mams) {
            return 0;
        }
        $propName = self::connectingProperty($provider);
        return self::jitCreate($mod, $mams, $provider, $profile, $sub, $email, $propName);
    }

    public static function finalizeMamsLogin(CMSModule $mod, $mamsUid, array $provider, $sub)
    {
        $mams = self::mamsModule();
        if (!$mams) {
            return false;
        }
        $mamsUid = (int) $mamsUid;
        if ($mamsUid < 1) {
            return false;
        }
        $propName = self::connectingProperty($provider);
        self::setConnectingProperty($mams, $mamsUid, $propName, $sub);
        return self::establishMamsSession($mod, $mams, $mamsUid);
    }

    /**
     * Create a real MAMS frontend session for $mamsUid (passwordless SSO).
     * Magal/MAMS has no SetSessionUser; Login() requires a password. Mirror Login()'s
     * session write via GetManipulator() + _set_saved_logindetails.
     */
    private static function establishMamsSession(CMSModule $mod, $mams, $mamsUid)
    {
        $mamsUid = (int) $mamsUid;
        if ($mamsUid < 1) {
            return false;
        }
        if (session_status() !== PHP_SESSION_ACTIVE) {
            @session_start();
        }

        // Legacy hook if a fork exposes a real SetSessionUser (not MAMS __call no-op).
        // Do not use is_callable alone: Magal MAMS __call makes unknown methods "callable".
        if (method_exists($mams, 'SetSessionUser')) {
            try {
                $mams->SetSessionUser($mamsUid);
                if (is_callable(array($mams, 'LoggedInId')) && (int) $mams->LoggedInId() === $mamsUid) {
                    return true;
                }
            } catch (Throwable $e) {
                // Fall through to manipulator path.
            }
        }

        if (!method_exists($mams, 'GetManipulator')) {
            Mas_Ah_Audit::log($mod, 'mams.session_no_manipulator', 'error', array(), $mamsUid, 0);
            return false;
        }
        try {
            $manip = $mams->GetManipulator();
        } catch (Throwable $e) {
            Mas_Ah_Audit::log($mod, 'mams.session_manipulator_failed', 'error', array(
                'msg' => $e->getMessage(),
            ), $mamsUid, 0);
            return false;
        }
        if (!is_object($manip)) {
            return false;
        }

        if (method_exists($manip, 'CanUserLogin') && !$manip->CanUserLogin($mamsUid)) {
            Mas_Ah_Audit::log($mod, 'mams.session_account_blocked', 'warning', array(), $mamsUid, 0);
            return false;
        }

        // CMSMSExt xt_utils::get_real_ip() fatals when REMOTE_ADDR is missing (CLI).
        if (empty($_SERVER['REMOTE_ADDR'])) {
            $_SERVER['REMOTE_ADDR'] = '127.0.0.1';
        }

        // If another MAMS user already owns this PHP session, clear them first.
        // Magal LoggedInId() can keep returning the old uid from session even after DB deletes.
        $previousUid = 0;
        if (is_callable(array($mams, 'LoggedInId'))) {
            try {
                $previousUid = (int) $mams->LoggedInId();
            } catch (Throwable $e) {
                $previousUid = 0;
            }
        }
        // Magal LogoutUser($uid) requires the uid. Note: _set_saved_logindetails uses a
        // per-request static $_done, so a second finalize in the same PHP request cannot
        // rewrite session (normal HTTP OAuth/merge is one finalize per request).
        if ($previousUid > 0 && $previousUid !== $mamsUid && is_callable(array($mams, 'LogoutUser'))) {
            try {
                $mams->LogoutUser($previousUid);
            } catch (Throwable $e) {
                // Fall through; DB/session cleanup below still helps.
            }
        }

        // When repeated logins are disabled, free the loggedin row without LogoutUser().
        // LogoutUser() sets cms_cache mams_logout_{uid}, and the next LoggedInId() would
        // immediately clear the SSO session we are about to create.
        // Also clear this PHP session's prior MAMS row (and empty-sessionid leftovers from CLI).
        try {
            $db = $mod->GetDb();
            $table = cms_db_prefix() . 'module_mams_loggedin';
            $sid = (string) session_id();
            if ((int) $mams->GetPreference('allow_repeated_logins', '1') === 0) {
                $db->Execute('DELETE FROM ' . $table . ' WHERE userid = ?', array($mamsUid));
            }
            if ($sid !== '') {
                $db->Execute('DELETE FROM ' . $table . ' WHERE sessionid = ?', array($sid));
            }
            $db->Execute('DELETE FROM ' . $table . " WHERE sessionid = '' OR sessionid IS NULL");
        } catch (Throwable $e) {
            // Continue; session write may still succeed.
        }
        // Clear force-logout flags for the target and any previous session user.
        try {
            if (class_exists('cms_cache_handler', false)) {
                $cache = cms_cache_handler::get_instance();
                $cache->erase('mams_logout_' . $mamsUid, 'MAMSManipulator');
                if ($previousUid > 0 && $previousUid !== $mamsUid) {
                    $cache->erase('mams_logout_' . $previousUid, 'MAMSManipulator');
                }
            }
        } catch (Throwable $e) {
            // Non-fatal.
        }

        try {
            $ref = new ReflectionClass($manip);
            if (!$ref->hasMethod('_set_saved_logindetails')) {
                Mas_Ah_Audit::log($mod, 'mams.session_api_missing', 'error', array(), $mamsUid, 0);
                return false;
            }
            $method = $ref->getMethod('_set_saved_logindetails');
            // PHP 8.1+: private methods are invokable via Reflection without setAccessible.
            $method->invoke($manip, array(
                'uid' => $mamsUid,
                'time' => time(),
                'sessionid' => session_id(),
            ), true);
        } catch (Throwable $e) {
            Mas_Ah_Audit::log($mod, 'mams.session_write_failed', 'error', array(
                'msg' => $e->getMessage(),
            ), $mamsUid, 0);
            return false;
        }

        $username = '';
        if (is_callable(array($mams, 'GetUserName'))) {
            try {
                $username = (string) $mams->GetUserName($mamsUid);
            } catch (Throwable $e) {
                $username = '';
            }
        }
        if ($username === '' && method_exists($manip, 'GetUserName')) {
            try {
                $username = (string) $manip->GetUserName($mamsUid);
            } catch (Throwable $e) {
                $username = '';
            }
        }
        if (method_exists($manip, 'add_history')) {
            try {
                $manip->add_history($mamsUid, 'login');
            } catch (Throwable $e) {
                // Non-fatal.
            }
        }
        if (function_exists('audit') && $username !== '') {
            try {
                audit($mamsUid, $mams->GetName(), $username . ' logged in (AuthHub SSO)');
            } catch (Throwable $e) {
                // Non-fatal.
            }
        }
        if (class_exists('\\CMSMS\\HookManager', false)) {
            $ip = isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '';
            try {
                \CMSMS\HookManager::do_hook('MAMS::OnLogin', array(
                    'id' => $mamsUid,
                    'username' => $username,
                    'ip' => $ip,
                ));
            } catch (Throwable $e) {
                // Non-fatal.
            }
        }

        // LoggedInId is provided via MAMS __call -> manipulator (method_exists is false).
        $logged = is_callable(array($mams, 'LoggedInId')) ? (int) $mams->LoggedInId() : 0;
        if ($logged !== $mamsUid) {
            Mas_Ah_Audit::log($mod, 'mams.session_verify_failed', 'error', array(
                'logged' => $logged,
            ), $mamsUid, 0);
            return false;
        }
        return true;
    }

    public static function connectingProperty(array $provider)
    {
        $cfg = $provider['config'] ?? array();
        if (!empty($cfg['mams_connecting_property'])) {
            return (string) $cfg['mams_connecting_property'];
        }
        return 'authhub_' . preg_replace('/[^a-z0-9_]/i', '_', (string) ($provider['name'] ?? 'provider')) . '_sub';
    }

    private static function findMamsUserByProperty($mams, $propName, $sub)
    {
        if (!method_exists($mams, 'GetUserIDFromProperty')) {
            return 0;
        }
        $uid = $mams->GetUserIDFromProperty($propName, $sub);
        return $uid ? (int) $uid : 0;
    }

    private static function findMamsUserByEmail($mams, $email)
    {
        $email = strtolower(trim((string) $email));
        if ($email === '') {
            return 0;
        }
        if (is_callable(array($mams, 'GetUserIDFromProperty'))) {
            $uid = $mams->GetUserIDFromProperty('email', $email);
            if ($uid) {
                return (int) $uid;
            }
        }
        // Many NT members use email as username with no separate email property.
        if (is_callable(array($mams, 'GetUserID'))) {
            $uid = (int) $mams->GetUserID($email);
            if ($uid > 0) {
                return $uid;
            }
        }
        return 0;
    }

    private static function setConnectingProperty($mams, $uid, $propName, $sub)
    {
        // Magal MAMS: SetUserPropertyFull($title, $data, $userid)
        if (is_callable(array($mams, 'SetUserPropertyFull'))) {
            $mams->SetUserPropertyFull($propName, $sub, (int) $uid);
        }
    }

    private static function jitCreate(CMSModule $mod, $mams, array $provider, array $profile, $sub, $email, $propName)
    {
        $username = self::uniqueUsername($mams, $profile, $email, $sub);
        // Random unusable password: Discord/SSO-only members should use Connect Discord / SSO, not this secret.
        $password = bin2hex(random_bytes(32));
        // Magal MAMS AddUser($name, $password, $expires) returns [bool, uid|message].
        $expires = strtotime('+20 years');
        if ($expires < 1) {
            $expires = time() + (20 * 365 * 24 * 3600);
        }
        $uid = 0;
        if (is_callable(array($mams, 'AddUser'))) {
            try {
                $res = $mams->AddUser($username, $password, $expires);
                if (is_array($res)) {
                    if (!empty($res[0])) {
                        $uid = (int) ($res[1] ?? 0);
                    } else {
                        Mas_Ah_Audit::log($mod, 'mams.jit_adduser_failed', 'error', array(
                            'msg' => is_scalar($res[1] ?? null) ? (string) $res[1] : 'adduser_failed',
                        ), 0, (int) ($provider['id'] ?? 0));
                    }
                } else {
                    $uid = (int) $res;
                }
            } catch (Throwable $e) {
                Mas_Ah_Audit::log($mod, 'mams.jit_adduser_exception', 'error', array(
                    'msg' => $e->getMessage(),
                ), 0, (int) ($provider['id'] ?? 0));
                $uid = 0;
            }
        }
        if ($uid < 1) {
            return 0;
        }
        $groups = self::defaultGroups($mod, $provider);
        foreach ($groups as $gid) {
            if (method_exists($mams, 'AssignUserToGroup')) {
                $mams->AssignUserToGroup($uid, $gid);
            }
        }
        self::setConnectingProperty($mams, $uid, $propName, $sub);
        $name = '';
        if (!empty($profile['name'])) {
            $name = (string) $profile['name'];
        } elseif (!empty($profile['username'])) {
            $name = (string) $profile['username'];
        } else {
            $name = $username;
        }
        // Magal MAMS: SetUserPropertyFull($title, $data, $userid)
        if (is_callable(array($mams, 'SetUserPropertyFull'))) {
            if ($name !== '') {
                // Prefer existing "name" property when present; ignore failures for unknown defs.
                @$mams->SetUserPropertyFull('name', $name, $uid);
                @$mams->SetUserPropertyFull('display_name', $name, $uid);
            }
            if ($email !== '') {
                @$mams->SetUserPropertyFull('email', $email, $uid);
            }
            @$mams->SetUserPropertyFull('authhub_provider', (string) ($provider['name'] ?? ''), $uid);
            @$mams->SetUserPropertyFull('authhub_auth_mode', 'sso_only', $uid);
        }
        \CMSMS\HookManager::do_hook('MAS_AuthHub::OnMamsUserProvisioned', array(
            'mams_uid' => $uid,
            'provider_id' => (int) $provider['id'],
            'created' => true,
        ));
        Mas_Ah_Audit::log($mod, 'mams.jit_created', 'info', array(
            'username' => $username,
            'auth_mode' => 'sso_only',
        ), $uid, (int) $provider['id']);
        return $uid;
    }

    /**
     * @param array<string,mixed> $profile
     */
    private static function uniqueUsername($mams, array $profile, $email, $sub)
    {
        $base = '';
        if (!empty($profile['username'])) {
            $base = preg_replace('/[^a-z0-9_]/i', '_', (string) $profile['username']);
        }
        if ($base === '' && !empty($profile['name'])) {
            $base = preg_replace('/[^a-z0-9_]/i', '_', (string) $profile['name']);
        }
        if ($base === '' && $email !== '' && strpos($email, '@') !== false) {
            $base = preg_replace('/[^a-z0-9_]/i', '_', strstr($email, '@', true));
        }
        if ($base === '') {
            $base = 'discord';
        }
        $candidate = substr($base, 0, 40);
        $n = 0;
        while ($n < 100) {
            $try = $candidate . ($n > 0 ? (string) $n : '');
            if (method_exists($mams, 'IsValidUsername') && $mams->IsValidUsername($try)) {
                if (method_exists($mams, 'GetUserID') && !$mams->GetUserID($try)) {
                    return $try;
                }
            } elseif (!method_exists($mams, 'IsValidUsername')) {
                if (method_exists($mams, 'GetUserID') && !$mams->GetUserID($try)) {
                    return $try;
                }
            }
            $n++;
        }
        return 'authhub_' . substr(preg_replace('/[^a-z0-9]/i', '', (string) $sub) . bin2hex(random_bytes(3)), 0, 20);
    }

    private static function defaultGroups(CMSModule $mod, array $provider)
    {
        $cfg = $provider['config'] ?? array();
        if (!empty($cfg['mams_default_groups']) && is_array($cfg['mams_default_groups'])) {
            return array_map('intval', $cfg['mams_default_groups']);
        }
        $raw = trim((string) $mod->GetPreference('mas_ah_mams_default_groups', ''));
        if ($raw === '') {
            return array();
        }
        return array_filter(array_map('intval', explode(',', $raw)));
    }
}
