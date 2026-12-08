<?php
/**
 * Default Help / About lang keys for MAS_* modules.
 *
 * In lang/en_US.php:
 *   require_once dirname(__FILE__) . '/../lib/mas_common_loader.php';
 *   mas_require_mas_lang_defaults();
 *
 * The explicit merge call is required because require_once skips re-running this file
 * when another MAS module loaded Help/About strings first in the same request.
 */
if (!isset($lang)) {
    $lang = array();
}

require_once __DIR__ . '/mas_admin_defaults_en_US.php';

if (!function_exists('mas_common_merge_docs_lang')) {
    /**
     * @param array<string,string> $lang
     */
    function mas_common_merge_docs_lang(array &$lang)
    {
        if (function_exists('mas_common_merge_admin_lang')) {
            mas_common_merge_admin_lang($lang);
        }

        $masDocsDefaults = array(
            'help' => 'Open Help in the Module Manager for tabbed documentation.',
            'help_general' => 'General',
            'help_configuration' => 'Configuration',
            'help_troubleshooting' => 'Troubleshooting',
            'help_overview_heading' => 'Overview',
            'help_quickstart_heading' => 'Quick start',
            'help_quickstart_1' => 'Install or upgrade the module from Extensions, then open its admin screen.',
            'help_quickstart_2' => 'Configure options on the Settings tab and save.',
            'help_quickstart_3' => 'Use the module tags or actions on your site as described in the summary below.',
            'help_requirements_heading' => 'System requirements',
            'help_requirements_cms' => 'CMS Made Simple',
            'help_requirements_php' => 'PHP',
            'help_configuration_body' => 'Use the Settings and Admin settings tabs in the module admin. Preferences are stored in the CMSMS module preference store unless documented otherwise.',
            'help_config_admin_heading' => 'Admin',
            'help_config_admin_1' => 'Choose the admin menu section under Admin settings if the module supports it.',
            'help_config_admin_2' => 'Grant module permissions to the correct admin groups under Users and Groups.',
            'help_ts_1' => 'Clear CMSMS template and cache after changing module settings.',
            'help_ts_2' => 'Check the admin audit log and PHP error log for failures.',
            'help_ts_3' => 'Confirm file permissions and ownership match your host requirements.',
            'help_ts_support_body' => 'For site-specific support contact',
            'help_credits_heading' => 'Credits',
            'help_credits_body' => 'Developed by',
            'about_tab_module' => 'Module',
            'about_tab_compat' => 'Compatibility',
            'about_tab_summary' => 'Summary',
            'about_tab_changelog' => 'Change log',
            'about_label_name' => 'Name',
            'about_label_version' => 'Version',
            'about_label_author' => 'Author',
            'about_label_email' => 'Email',
            'about_label_url' => 'Website',
            'about_label_license' => 'License',
            'about_license_value' => 'MIT',
            'about_min_cms' => 'Minimum CMS Made Simple',
            'about_min_php' => 'Minimum PHP',
            'about_dependencies_heading' => 'Module dependencies',
            'about_dependencies_none' => 'No module dependencies declared.',
        );
        foreach ($masDocsDefaults as $k => $v) {
            if (!isset($lang[$k]) || $lang[$k] === '' || $lang[$k] === $k) {
                $lang[$k] = $v;
            }
        }
    }
}

if (isset($lang) && is_array($lang)) {
    mas_common_merge_docs_lang($lang);
}
