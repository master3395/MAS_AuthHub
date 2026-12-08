<?php
/**
 * Load / save module secrets from CMSMS preferences, with optional config.php fallback.
 * Prefs win when non-empty; readable config.php fills empty keys (advanced installs).
 */
if (!defined('CMS_VERSION') && !function_exists('cmsms')) {
    exit;
}

if (!function_exists('mas_module_config_secret_keys')) {
    function mas_module_config_secret_keys()
    {
        return array(
            'api_key',
            'client_secret',
            'webhook_secret',
            'ipn_secret',
            'creator_access_token',
            'creator_refresh_token',
            'client_id',
        );
    }
}

if (!function_exists('mas_module_config_keys_from_example')) {
    function mas_module_config_keys_from_example($modulePath)
    {
        $example = rtrim((string) $modulePath, '/\\') . DIRECTORY_SEPARATOR . 'config.php.example';
        if (!is_readable($example)) {
            return array();
        }
        $cfg = include $example;
        if (!is_array($cfg)) {
            return array();
        }
        $keys = array();
        foreach ($cfg as $k => $v) {
            if (is_string($k) && $k !== '') {
                $keys[] = $k;
            }
        }
        return $keys;
    }
}

if (!function_exists('mas_module_load_config')) {
    function mas_module_load_config($mod, $keys = null)
    {
        if (!is_object($mod) || !method_exists($mod, 'GetPreference')) {
            return array();
        }
        if ($keys === null) {
            $keys = mas_module_config_keys_from_example($mod->GetModulePath());
        }
        $fileCfg = array();
        $path = $mod->GetModulePath() . DIRECTORY_SEPARATOR . 'config.php';
        if (is_readable($path)) {
            $loaded = include $path;
            if (is_array($loaded)) {
                $fileCfg = $loaded;
            }
        }
        $out = array();
        foreach ($keys as $k) {
            $k = (string) $k;
            if ($k === '') {
                continue;
            }
            $fromPref = trim((string) $mod->GetPreference($k, ''));
            $fromFile = isset($fileCfg[$k]) ? trim((string) $fileCfg[$k]) : '';
            $out[$k] = ($fromPref !== '') ? $fromPref : $fromFile;
        }
        return $out;
    }
}

if (!function_exists('mas_module_save_config_prefs')) {
    function mas_module_save_config_prefs($mod, array $params, $keys = null)
    {
        if (!is_object($mod) || !method_exists($mod, 'SetPreference')) {
            return;
        }
        if ($keys === null) {
            $keys = mas_module_config_keys_from_example($mod->GetModulePath());
        }
        $secrets = mas_module_config_secret_keys();
        foreach ($keys as $k) {
            $k = (string) $k;
            if ($k === '' || !array_key_exists($k, $params)) {
                continue;
            }
            $v = trim((string) $params[$k]);
            if ($v === '' && in_array($k, $secrets, true)) {
                continue;
            }
            $mod->SetPreference($k, $v);
        }
    }
}

if (!function_exists('mas_module_config_has_required')) {
    function mas_module_config_has_required($mod, $keys = null)
    {
        $cfg = mas_module_load_config($mod, $keys);
        foreach ($cfg as $v) {
            if (trim((string) $v) !== '') {
                return true;
            }
        }
        return false;
    }
}

if (!function_exists('mas_require_mas_module_config')) {
    function mas_require_mas_module_config()
    {
    }
}
