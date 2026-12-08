<?php
/**
 * Register bundled mas_common template directory with Smarty security policy.
 *
 * @package MAS_Common
 */
if (!defined('MAS_SMARTY_SECURE_LOADED')) {
    define('MAS_SMARTY_SECURE_LOADED', true);
}

if (!function_exists('mas_common_register_smarty_secure_dirs')) {
    /**
     * @param Smarty_CMS|null $smarty
     * @param string|null $commonPath Bundled mas_common root; defaults via Mas_Admin_Ui when loaded.
     */
    function mas_common_register_smarty_secure_dirs($smarty = null, $commonPath = null)
    {
        if ($smarty === null) {
            $smarty = cms_utils::get_smarty();
        }
        if (!$smarty || !isset($smarty->security_policy) || !is_object($smarty->security_policy)) {
            return;
        }
        if ($commonPath === null && class_exists('Mas_Admin_Ui', false)) {
            $commonPath = Mas_Admin_Ui::commonPath();
        }
        if ($commonPath === null || $commonPath === '') {
            return;
        }
        $tplDir = realpath($commonPath . DIRECTORY_SEPARATOR . 'templates');
        if (!$tplDir || !is_dir($tplDir)) {
            return;
        }
        $tplDir = rtrim($tplDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        $policy = $smarty->security_policy;
        $secure = $policy->secure_dir;
        if ($secure === null) {
            $secure = array();
        } elseif (!is_array($secure)) {
            $secure = (array) $secure;
        }
        if (!in_array($tplDir, $secure, true)) {
            $secure[] = $tplDir;
            $policy->secure_dir = $secure;
        }
    }
}
