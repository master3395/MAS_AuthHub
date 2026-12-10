<?php
/**
 * Signed OAuth state carrying return_type (admin vs mams) without relying on PHP session.
 */
if (!defined('CMS_VERSION')) {
    exit;
}

final class Mas_Ah_OAuthState
{
    /**
     * Build state: {nonce}.{return_type}.{hmac16}
     * Legacy callers still store the full string as sso_pending.code.
     */
    public static function issue(CMSModule $mod, $returnType)
    {
        $returnType = self::normalizeReturnType($returnType);
        $nonce = bin2hex(random_bytes(16));
        $payload = $nonce . '.' . $returnType;
        $sig = substr(hash_hmac('sha256', $payload, self::secret($mod)), 0, 16);
        return $payload . '.' . $sig;
    }

    /**
     * @return string admin|admin_link|mams|mams_link or '' if not a signed state / invalid
     */
    public static function parseReturnType(CMSModule $mod, $state)
    {
        $state = (string) $state;
        $parts = explode('.', $state);
        if (count($parts) !== 3) {
            return '';
        }
        list($nonce, $rt, $sig) = $parts;
        if (!ctype_xdigit($nonce) || strlen($nonce) < 16) {
            return '';
        }
        $rt = self::normalizeReturnType($rt);
        if ($rt === '') {
            return '';
        }
        if (!is_string($sig) || strlen($sig) !== 16 || !ctype_xdigit($sig)) {
            return '';
        }
        $expect = substr(hash_hmac('sha256', $nonce . '.' . $rt, self::secret($mod)), 0, 16);
        if (!hash_equals($expect, $sig)) {
            return '';
        }
        return $rt;
    }

    public static function normalizeReturnType($raw)
    {
        $returnType = (string) $raw;
        if (strpos($returnType, '|') !== false) {
            $returnType = (string) strtok($returnType, '|');
        }
        return in_array($returnType, array('admin', 'admin_link', 'mams', 'mams_link'), true) ? $returnType : '';
    }

    private static function secret(CMSModule $mod)
    {
        $key = (string) Mas_Ah_Config::encryptionKey($mod);
        if ($key !== '') {
            return $key;
        }
        $config = cms_utils::get_config();
        return (string) ($config['root_url'] ?? 'cms') . '|' . CMS_DB_PREFIX . '|mas_ah_oauth_state_v1';
    }
}
