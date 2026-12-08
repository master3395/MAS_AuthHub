<?php
/**
 * Shared Admin Settings and Donations lang keys for MAS_* modules.
 * Loaded automatically via mas_docs_defaults_en_US.php.
 */
if (!function_exists('mas_common_merge_admin_lang')) {
    /**
     * @param array<string,string> $lang
     */
    function mas_common_merge_admin_lang(array &$lang)
    {
        $masAdminDefaults = array(
            'adminsettings' => 'Admin Settings',
            'donationstab' => 'Donations',
            'donations_tab' => 'Donations',
            'tab_donations' => 'Donations',
            'donate_btn' => 'Donate',
            'donationstext' => 'A lot of time and effort has been put into creating this module. If it helps your site, please consider supporting continued development.',
            'sponsors' => 'Current sponsors, thank you for your support!',
            'donations_sponsor_logo_alt' => 'News Targeted logo',
            'donations_sponsor_link' => 'Visit NewsTargeted',
            'hidedonationssubmit' => 'Hide donations tab',
            'donations_tab_hidden' => 'Donations tab has been hidden. You can show it again in Admin Settings.',
            'show_donations_tab' => 'Show Donations tab',
            'show_donations_tab_help' => 'When turned off, the Donations tab is hidden until you enable it again in Admin Settings.',
            'showdonationstab' => 'Show donations tab',
            'adminsection' => 'Admin menu section',
            'adminsectionhelp' => 'Select which admin menu section this module appears under.',
            'main' => 'CMS',
            'files' => 'Files',
            'myprefs' => 'My Preferences',
            'extensions' => 'Extensions',
            'content' => 'Content',
            'siteadmin' => 'Site admin',
            'usersgroups' => 'User Management',
            'layout' => 'Layout',
            'ecommerce' => 'E-Commerce',
        );
        foreach ($masAdminDefaults as $k => $v) {
            if (!isset($lang[$k]) || $lang[$k] === '' || $lang[$k] === $k) {
                $lang[$k] = $v;
            }
        }
    }
}

if (isset($lang) && is_array($lang)) {
    mas_common_merge_admin_lang($lang);
}
