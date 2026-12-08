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
        $propName = self::connectingProperty($provider);
        self::setConnectingProperty($mams, $mamsUid, $propName, $sub);
        if (method_exists($mams, 'SetSessionUser')) {
            $mams->SetSessionUser($mamsUid);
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
        if (!method_exists($mams, 'GetUserIDFromProperty')) {
            return 0;
        }
        $uid = $mams->GetUserIDFromProperty('email', $email);
        if ($uid) {
            return (int) $uid;
        }
        return 0;
    }

    private static function setConnectingProperty($mams, $uid, $propName, $sub)
    {
        if (method_exists($mams, 'SetUserPropertyFull')) {
            $mams->SetUserPropertyFull($uid, $propName, $sub);
        }
        if (method_exists($mams, 'SetUserProperty')) {
            $mams->SetUserProperty($uid, $propName, $sub);
        }
    }

    private static function jitCreate(CMSModule $mod, $mams, array $provider, array $profile, $sub, $email, $propName)
    {
        $username = self::uniqueUsername($mams, $profile, $email, $sub);
        // Random unusable password: Discord/SSO-only members should use Connect Discord / SSO, not this secret.
        $password = bin2hex(random_bytes(32));
        $uid = 0;
        if (method_exists($mams, 'AddUser')) {
            $uid = (int) $mams->AddUser($username, $password, $email);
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
        if (method_exists($mams, 'SetUserPropertyFull')) {
            $mams->SetUserPropertyFull($uid, 'display_name', $name);
            if ($email !== '') {
                $mams->SetUserPropertyFull($uid, 'email', $email);
            }
            $mams->SetUserPropertyFull($uid, 'authhub_provider', (string) ($provider['name'] ?? ''));
            $mams->SetUserPropertyFull($uid, 'authhub_auth_mode', 'sso_only');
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
