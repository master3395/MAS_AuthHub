<?php
/**
 * Explicit MAMS Discord/email merge consent (no silent account hijack).
 */
if (!defined('CMS_VERSION')) {
    exit;
}

final class Mas_Ah_MamsMerge
{
    const SESSION_KEY = 'mas_ah_pending_merge';
    const TTL_SECONDS = 600;

    /**
     * @param array<string,mixed> $profile
     * @return array{token:string,confirm_url:string}
     */
    public static function storePending(CMSModule $mod, array $provider, array $profile, $mamsUid)
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            @session_start();
        }
        $token = bin2hex(random_bytes(16));
        $_SESSION[self::SESSION_KEY] = array(
            'token' => $token,
            'provider_id' => (int) ($provider['id'] ?? 0),
            'sub' => (string) ($profile['sub'] ?? ''),
            'email' => strtolower(trim((string) ($profile['email'] ?? ''))),
            'mams_uid' => (int) $mamsUid,
            'name' => (string) ($profile['name'] ?? ''),
            'username' => (string) ($profile['username'] ?? ''),
            'expires' => time() + self::TTL_SECONDS,
        );
        Mas_Ah_Audit::log(
            $mod,
            'mams.merge_offer',
            'info',
            array('email_match' => 1),
            (int) $mamsUid,
            (int) ($provider['id'] ?? 0)
        );
        return array(
            'token' => $token,
            'confirm_url' => Mas_Ah_Config::moduleActionUrl($mod, 'mams_link_confirm', array(
                'token' => $token,
            )),
        );
    }

    /**
     * @return array<string,mixed>|null
     */
    public static function getPending()
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            @session_start();
        }
        if (empty($_SESSION[self::SESSION_KEY]) || !is_array($_SESSION[self::SESSION_KEY])) {
            return null;
        }
        $pending = $_SESSION[self::SESSION_KEY];
        if ((int) ($pending['expires'] ?? 0) < time()) {
            self::clearPending();
            return null;
        }
        return $pending;
    }

    public static function clearPending()
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            @session_start();
        }
        unset($_SESSION[self::SESSION_KEY]);
    }

    /**
     * Confirm pending email-match merge for a logged-out SSO flow.
     *
     * @return array{success?:bool,type?:string,error?:string}
     */
    public static function confirmPending(CMSModule $mod, $token)
    {
        $pending = self::getPending();
        if (!$pending) {
            return array('error' => 'merge_expired');
        }
        if (!is_string($token) || $token === '' || !hash_equals((string) $pending['token'], $token)) {
            return array('error' => 'merge_token_mismatch');
        }
        $providerId = (int) ($pending['provider_id'] ?? 0);
        $mamsUid = (int) ($pending['mams_uid'] ?? 0);
        $sub = (string) ($pending['sub'] ?? '');
        if ($providerId < 1 || $mamsUid < 1 || $sub === '') {
            self::clearPending();
            return array('error' => 'merge_invalid');
        }
        $provider = Mas_Ah_DriverRegistry::getProvider($mod, $providerId);
        if (!$provider) {
            self::clearPending();
            return array('error' => 'invalid_provider');
        }
        $existing = Mas_Ah_UserLink::findByExternal($mod, $providerId, $sub);
        if ($existing && (int) ($existing['mams_user_id'] ?? 0) > 0 && (int) $existing['mams_user_id'] !== $mamsUid) {
            self::clearPending();
            return array('error' => 'already_linked_other');
        }
        $email = strtolower(trim((string) ($pending['email'] ?? '')));
        $profile = array(
            'sub' => $sub,
            'email' => $email,
            'name' => (string) ($pending['name'] ?? ''),
            'username' => (string) ($pending['username'] ?? ''),
        );
        Mas_Ah_UserLink::upsert($mod, array(
            'provider_id' => $providerId,
            'external_sub' => $sub,
            'mams_user_id' => $mamsUid,
            'email' => $email,
            'attrs_json' => $profile,
        ));
        $loggedIn = Mas_Ah_MamsProvisioner::finalizeMamsLogin($mod, $mamsUid, $provider, $sub);
        if (!$loggedIn) {
            Mas_Ah_Audit::log($mod, 'mams.merge_session_failed', 'error', array(), $mamsUid, $providerId);
            return array('error' => 'merge_session_failed');
        }
        Mas_Ah_Session::startHubSession($mod, array(
            'mams_user_id' => $mamsUid,
            'provider_id' => $providerId,
        ));
        \CMSMS\HookManager::do_hook('MAS_AuthHub::OnMamsLogin', array(
            'mams_uid' => $mamsUid,
            'provider_id' => $providerId,
            'sub' => $sub,
        ));
        Mas_Ah_Audit::log($mod, 'mams.merge_confirmed', 'info', array(), $mamsUid, $providerId);
        self::clearPending();
        return array('success' => true, 'type' => 'mams_link');
    }

    /**
     * Decline merge: clear pending and optionally JIT-create a Discord-only account without the conflicting email.
     *
     * @return array{success?:bool,type?:string,error?:string,redirect?:string}
     */
    public static function declinePending(CMSModule $mod, $token, $createSeparate = false)
    {
        $pending = self::getPending();
        if (!$pending) {
            return array('error' => 'merge_expired');
        }
        if (!is_string($token) || $token === '' || !hash_equals((string) $pending['token'], $token)) {
            return array('error' => 'merge_token_mismatch');
        }
        $providerId = (int) ($pending['provider_id'] ?? 0);
        $provider = Mas_Ah_DriverRegistry::getProvider($mod, $providerId);
        $profile = array(
            'sub' => (string) ($pending['sub'] ?? ''),
            'email' => '',
            'name' => (string) ($pending['name'] ?? ''),
            'username' => (string) ($pending['username'] ?? ''),
            'verified' => false,
        );
        self::clearPending();
        Mas_Ah_Audit::log($mod, 'mams.merge_declined', 'info', array(
            'create_separate' => $createSeparate ? 1 : 0,
        ), 0, $providerId);
        if (!$createSeparate || !$provider) {
            return array('success' => true, 'type' => 'mams_merge_cancelled');
        }
        // Create a separate Discord-only member without reusing the matched email.
        $mamsUid = Mas_Ah_MamsProvisioner::jitCreateOnly($mod, $provider, $profile, $profile['sub'], '');
        if ($mamsUid < 1) {
            return array('error' => 'no_mams_account');
        }
        Mas_Ah_UserLink::upsert($mod, array(
            'provider_id' => $providerId,
            'external_sub' => $profile['sub'],
            'mams_user_id' => $mamsUid,
            'email' => '',
            'attrs_json' => $profile,
        ));
        Mas_Ah_MamsProvisioner::finalizeMamsLogin($mod, $mamsUid, $provider, $profile['sub']);
        Mas_Ah_Session::startHubSession($mod, array(
            'mams_user_id' => $mamsUid,
            'provider_id' => $providerId,
        ));
        Mas_Ah_Audit::log($mod, 'mams.sso_success', 'info', array('via' => 'merge_decline_create'), $mamsUid, $providerId);
        return array('success' => true, 'type' => 'mams');
    }
}
