<?php
if (!defined('CMS_VERSION')) {
    exit;
}

/**
 * Batch login-method detection for MAMS admin user lists (SSO links + passkeys).
 */
final class Mas_Ah_MamsLoginMethods
{
    /**
     * @param int[] $mamsUserIds
     * @return array<int,array{providers:array<int,array{key:string,name:string,driver:string}>,passkey:bool,has_connecting_prop:bool}>
     */
    public static function batchForMamsUsers(CMSModule $mod, array $mamsUserIds)
    {
        $uids = array();
        foreach ($mamsUserIds as $uid) {
            $uid = (int) $uid;
            if ($uid > 0) {
                $uids[$uid] = $uid;
            }
        }
        $out = array();
        foreach ($uids as $uid) {
            $out[$uid] = array(
                'providers' => array(),
                'passkey' => false,
                'has_connecting_prop' => false,
            );
        }
        if (empty($uids)) {
            return $out;
        }

        $db = $mod->GetDb();
        $uidParams = array_values($uids);
        // Build IN (?,?…) on the same line (ModuleChecker requires a literal ? in WHERE lines).
        $sql = 'SELECT ul.mams_user_id, ul.provider_id, p.name AS provider_name, p.driver'
            . ' FROM ' . Mas_Ah_Tables::userLinks() . ' ul'
            . ' LEFT JOIN ' . Mas_Ah_Tables::providers() . ' p ON p.id = ul.provider_id'
            . ' WHERE ul.mams_user_id IN (?' . str_repeat(',?', count($uidParams) - 1) . ')'
            . ' ORDER BY ul.updated DESC';
        $rows = $db->GetArray($sql, $uidParams);
        if (is_array($rows)) {
            foreach ($rows as $row) {
                $uid = (int) ($row['mams_user_id'] ?? 0);
                if ($uid < 1 || !isset($out[$uid])) {
                    continue;
                }
                $name = trim((string) ($row['provider_name'] ?? ''));
                if ($name === '') {
                    $name = 'SSO';
                }
                $key = self::providerKey($name, (string) ($row['driver'] ?? ''));
                $seen = false;
                foreach ($out[$uid]['providers'] as $existing) {
                    if ($existing['key'] === $key) {
                        $seen = true;
                        break;
                    }
                }
                if ($seen) {
                    continue;
                }
                $out[$uid]['providers'][] = array(
                    'key' => $key,
                    'name' => $name,
                    'driver' => (string) ($row['driver'] ?? ''),
                );
            }
        }

        $sqlWa = 'SELECT DISTINCT mams_user_id FROM ' . Mas_Ah_Tables::webauthnCredentials()
            . ' WHERE mams_user_id IN (?' . str_repeat(',?', count($uidParams) - 1) . ')';
        $waRows = $db->GetCol($sqlWa, $uidParams);
        if (is_array($waRows)) {
            foreach ($waRows as $uid) {
                $uid = (int) $uid;
                if (isset($out[$uid])) {
                    $out[$uid]['passkey'] = true;
                }
            }
        }

        $prop = trim((string) $mod->GetPreference('mas_ah_default_connecting_property', 'authhub_sub'));
        if ($prop === '') {
            $prop = 'authhub_sub';
        }
        if (cms_utils::module_available('MAMS')) {
            $sqlProp = 'SELECT userid FROM ' . CMS_DB_PREFIX . 'module_mams_properties'
                . ' WHERE title = ? AND userid IN (?' . str_repeat(',?', count($uidParams) - 1) . ')'
                . ' AND data IS NOT NULL AND data <> ?';
            $propParams = array_merge(array($prop), $uidParams, array(''));
            $propRows = $db->GetCol($sqlProp, $propParams);
            if (is_array($propRows)) {
                foreach ($propRows as $uid) {
                    $uid = (int) $uid;
                    if (isset($out[$uid])) {
                        $out[$uid]['has_connecting_prop'] = true;
                    }
                }
            }
        }

        return $out;
    }

    /**
     * @param array{providers?:array,passkey?:bool,has_connecting_prop?:bool} $info
     */
    public static function renderIconsHtml(CMSModule $mod, array $info, $showPassword = true)
    {
        $bits = array();
        if ($showPassword) {
            $bits[] = self::iconSpan(
                'password',
                $mod->Lang('login_method_password'),
                self::svgPassword()
            );
        }

        $providers = isset($info['providers']) && is_array($info['providers']) ? $info['providers'] : array();
        $shownKeys = array();
        foreach ($providers as $p) {
            $key = isset($p['key']) ? (string) $p['key'] : 'sso';
            $name = isset($p['name']) ? (string) $p['name'] : 'SSO';
            if (isset($shownKeys[$key])) {
                continue;
            }
            $shownKeys[$key] = true;
            $label = $name;
            if (method_exists($mod, 'Lang')) {
                $tmp = $mod->Lang('login_method_provider', $name);
                if (is_string($tmp) && $tmp !== '' && strpos($tmp, 'Missing Languagestring') === false) {
                    $label = $tmp;
                }
            }
            $bits[] = self::iconSpan($key, $label, self::svgForProviderKey($key));
        }

        if (!empty($info['has_connecting_prop']) && empty($providers)) {
            $bits[] = self::iconSpan(
                'sso',
                $mod->Lang('login_method_sso'),
                self::svgSso()
            );
        }

        if (!empty($info['passkey'])) {
            $bits[] = self::iconSpan(
                'passkey',
                $mod->Lang('login_method_passkey'),
                self::svgPasskey()
            );
        }

        if (empty($bits)) {
            return '';
        }

        return '<span class="mams-login-methods" role="group" aria-label="'
            . htmlspecialchars($mod->Lang('login_methods_group'), ENT_QUOTES, 'UTF-8')
            . '">' . implode('', $bits) . '</span>';
    }

    public static function css()
    {
        return '<style type="text/css">'
            . '.mams-login-methods{display:inline-block;margin-left:6px;vertical-align:middle;white-space:nowrap;line-height:1;}'
            . '.mams-login-methods .mams-lm-icon{display:inline-flex;align-items:center;justify-content:center;'
            . 'width:16px;height:16px;margin:0 2px 0 0;vertical-align:middle;opacity:.9;}'
            . '.mams-login-methods .mams-lm-icon svg{width:14px;height:14px;display:block;}'
            . '.mams-login-methods .mams-lm-password svg{fill:#555;}'
            . '.mams-login-methods .mams-lm-discord svg{fill:#5865F2;}'
            . '.mams-login-methods .mams-lm-passkey svg{fill:#2a7;}'
            . '.mams-login-methods .mams-lm-sso svg,.mams-login-methods .mams-lm-oauth2 svg,'
            . '.mams-login-methods .mams-lm-oidc svg,.mams-login-methods .mams-lm-saml svg{fill:#369;}'
            . '</style>';
    }

    private static function providerKey($name, $driver)
    {
        $slug = strtolower(preg_replace('/[^a-z0-9]+/i', '', (string) $name));
        if ($slug !== '') {
            return $slug;
        }
        $driver = strtolower(trim((string) $driver));
        return $driver !== '' ? $driver : 'sso';
    }

    private static function iconSpan($key, $label, $svg)
    {
        $safeKey = preg_replace('/[^a-z0-9_-]/i', '', (string) $key);
        if ($safeKey === '') {
            $safeKey = 'sso';
        }
        $title = htmlspecialchars((string) $label, ENT_QUOTES, 'UTF-8');
        return '<span class="mams-lm-icon mams-lm-' . $safeKey . '" title="' . $title
            . '" aria-label="' . $title . '" role="img">' . $svg . '</span>';
    }

    private static function svgForProviderKey($key)
    {
        $key = strtolower((string) $key);
        if ($key === 'discord') {
            return self::svgDiscord();
        }
        return self::svgSso();
    }

    private static function svgPassword()
    {
        // Envelope: email / password (not a padlock, which looked like "locked account").
        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" aria-hidden="true" focusable="false">'
            . '<path d="M1.5 3A1.5 1.5 0 013 1.5h10A1.5 1.5 0 0114.5 3v10a1.5 1.5 0 01-1.5 1.5H3A1.5 1.5 0 011.5 13V3zm1.2.6l5.1 3.55a.4.4 0 00.4 0L13.3 3.6H2.7zM13 4.85L8.4 8.05a1.15 1.15 0 01-1.3 0L2.5 4.85V12.5h10.5V4.85z"/>'
            . '</svg>';
    }

    private static function svgDiscord()
    {
        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" aria-hidden="true" focusable="false">'
            . '<path d="M13.5 3.2a11.5 11.5 0 00-2.9-0.9l-.1.3c1 .3 1.8.7 2.6 1.2-1.1-.5-2.2-.9-3.4-1.1a9.6 9.6 0 00-3.4 0c-1.2.2-2.3.6-3.4 1.1.8-.5 1.6-.9 2.6-1.2l-.1-.3a11.5 11.5 0 00-2.9.9C.8 5.7.3 8.1.5 10.5c1.2 0.9 2.4 1.4 3.5 1.8l.7-1.1c-.4-.1-.7-.3-1.1-.5.1-.1.2-.1.3-.2 2.2 1 4.6 1 6.8 0 .1.1.2.1.3.2-.3.2-.7.4-1.1.5l.7 1.1c1.1-.3 2.3-.9 3.5-1.8.3-2.7-.4-5-1.6-7.3zM5.8 9.4c-.7 0-1.2-.6-1.2-1.3S5.1 6.8 5.8 6.8s1.3.6 1.2 1.3-.6 1.3-1.2 1.3zm4.4 0c-.7 0-1.2-.6-1.2-1.3s.6-1.3 1.2-1.3 1.3.6 1.2 1.3-.5 1.3-1.2 1.3z"/>'
            . '</svg>';
    }

    private static function svgPasskey()
    {
        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" aria-hidden="true" focusable="false">'
            . '<path d="M8 1.5a4 4 0 00-1.5 7.7V11H5v1.5h1.5V14H8v-4.8A4 4 0 008 1.5zm0 1.5a2.5 2.5 0 110 5 2.5 2.5 0 010-5z"/>'
            . '</svg>';
    }

    private static function svgSso()
    {
        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" aria-hidden="true" focusable="false">'
            . '<path d="M6.5 3.5a3 3 0 000 6h1V8h-1a1.5 1.5 0 110-3h1V3.5h-1zm2 1.5h1a1.5 1.5 0 110 3h-1v1.5h1a3 3 0 000-6H8.5V5z"/>'
            . '</svg>';
    }
}
