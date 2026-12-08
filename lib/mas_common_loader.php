<?php
/**
 * Bundled MAS_Common loader (identical copy in every MAS_* module lib/mas_common_loader.php).
 */
if (!defined('CMS_VERSION') && !function_exists('cmsms')) {
    exit;
}

if (!function_exists('mas_mas_common_root')) {
    /**
     * @return string
     */
    function mas_mas_common_root()
    {
        static $root = null;
        if ($root === null) {
            $root = dirname(__FILE__) . DIRECTORY_SEPARATOR . 'mas_common';
        }
        return $root;
    }
}

if (!function_exists('mas_mas_common_path')) {
    /**
     * @param string $relative Path relative to mas_common root (e.g. lib/mas_admin_ui.php)
     * @return string|null
     */
    function mas_mas_common_path($relative)
    {
        $relative = ltrim(str_replace(array('/', '\\'), DIRECTORY_SEPARATOR, (string) $relative), DIRECTORY_SEPARATOR);
        $path = mas_mas_common_root() . DIRECTORY_SEPARATOR . $relative;
        return is_readable($path) ? $path : null;
    }
}

if (!function_exists('mas_require_mas_admin_ui')) {
    function mas_require_mas_admin_ui()
    {
        if (class_exists('Mas_Admin_Ui', false)) {
            return;
        }
        $path = mas_mas_common_path('lib/mas_admin_ui.php');
        if ($path === null) {
            throw new RuntimeException(
                'MAS module: shared admin UI not found. Re-upload the module or restore lib/mas_common/.'
            );
        }
        require_once $path;
    }
}

if (!function_exists('mas_require_mas_lang_defaults')) {
    /**
     * Ensure shared lang helpers are loaded. Prefer mas_merge_lang_defaults_into($lang)
     * from lang/en_US.php so merge always applies (require_once alone may no-op).
     */
    function mas_require_mas_lang_defaults()
    {
        $path = mas_mas_common_path('lang/mas_docs_defaults_en_US.php');
        if ($path === null) {
            return;
        }
        require_once $path;
    }
}

if (!function_exists('mas_merge_lang_defaults_into')) {
    /**
     * @param array<string,string> $lang
     */
    function mas_merge_lang_defaults_into(array &$lang)
    {
        mas_require_mas_lang_defaults();
        if (function_exists('mas_common_merge_docs_lang')) {
            mas_common_merge_docs_lang($lang);
        } elseif (function_exists('mas_common_merge_admin_lang')) {
            mas_common_merge_admin_lang($lang);
        }
    }
}

if (!function_exists('mas_require_mas_forge_assets')) {
    function mas_require_mas_forge_assets()
    {
        if (class_exists('Mas_Forge_Assets', false)) {
            return;
        }
        $path = mas_mas_common_path('lib/mas_forge_assets.php');
        if ($path === null) {
            throw new RuntimeException(
                'MAS module: forge asset helpers not found. Re-upload the module or restore lib/mas_common/.'
            );
        }
        require_once $path;
    }
}
