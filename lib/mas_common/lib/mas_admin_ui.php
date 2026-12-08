<?php
/**
 * Shared CMSMS admin UI helpers for MAS_* modules (icon, banner, donations tab).
 *
 * @package MAS_Common
 */

if (!defined('MAS_COMMON_VERSION')) {
    define('MAS_COMMON_VERSION', '1.0.0');
}

if (!defined('MAS_ADMIN_UI_LOADED')) {
    define('MAS_ADMIN_UI_LOADED', true);
}

final class Mas_Admin_Ui
{
    public const SPONSOR_HREF = 'https://newstargeted.com';
    public const SPONSOR_LOGO = 'https://newstargeted.com/hotlink-ok/logo.png';
    public const DONATE_HREF = 'https://www.paypal.com/paypalme/KimBS';

    /**
     * @return string Absolute path to bundled mas_common root (lib/mas_common/).
     */
    public static function commonPath()
    {
        return dirname(__DIR__);
    }

    /**
     * Allow Smarty to load templates from lib/mas_common/templates/.
     *
     * @param Smarty_CMS|null $smarty
     */
    public static function registerSmartySecureDirs($smarty = null)
    {
        require_once __DIR__ . '/mas_smarty_secure.php';
        mas_common_register_smarty_secure_dirs($smarty, self::commonPath());
    }

    /**
     * CMSMS admin menu section keys (see CmsAdminThemeBase::$_valid_sections).
     *
     * @return string[]
     */
    public static function getValidAdminSections()
    {
        return array(
            'main',
            'content',
            'layout',
            'files',
            'usersgroups',
            'extensions',
            'siteadmin',
            'myprefs',
            'ecommerce',
        );
    }

    /**
     * @param string $section
     * @param string $default
     * @return string
     */
    public static function sanitizeAdminSection($section, $default = 'extensions')
    {
        $section = trim((string) $section);
        if (in_array($section, self::getValidAdminSections(), true)) {
            return $section;
        }
        return $default;
    }

    /**
     * Human label for an admin section key.
     *
     * @param $mod
     * @param string $section
     * @return string
     */
    public static function getAdminSectionLabel($mod, $section)
    {
        if ($section === 'main') {
            return 'CMS';
        }

        $label = $mod->Lang($section);
        if ($label !== '' && $label !== $section) {
            return $label;
        }

        if (function_exists('lang')) {
            $core = lang($section);
            if ($core !== '' && $core !== $section) {
                return $core;
            }
        }

        return ucfirst($section);
    }

    /**
     * Options for CreateInputDropdown (label => value), in CMSMS menu order.
     *
     * @param $mod
     * @return array<string,string>
     */
    public static function getAdminSectionOptions($mod)
    {
        $options = array();
        foreach (self::getValidAdminSections() as $section) {
            $options[self::getAdminSectionLabel($mod, $section)] = $section;
        }
        return $options;
    }

    /**
     * Rebuild CMSMS admin menu after adminsection preference changes.
     */
    public static function clearAdminMenuCache()
    {
        $uid = get_userid(false);
        if ($uid) {
            cms_cache_handler::get_instance()->erase('themeinfo' . (int) $uid);
        }

        $gCms = cmsms();
        if ($gCms && method_exists($gCms, 'ClearAdminMenuCache')) {
            $gCms->ClearAdminMenuCache();
        }
        if ($gCms && method_exists($gCms, 'ClearCache')) {
            $gCms->ClearCache();
        }
        if ($gCms) {
            $modops = $gCms->GetModuleOperations();
            if ($modops && method_exists($modops, 'ClearCache')) {
                $modops->ClearCache();
            }
        }
    }


    /**
     * @param $mod
     * @return string Public URL base for module assets (no trailing slash).
     */
    public static function moduleAssetsBase($mod)
    {
        $config = cms_utils::get_config();
        $root = rtrim((string) $config['root_url'], '/');
        return $root . '/modules/' . $mod->GetName();
    }

    /**
     * @param $mod
     * @return string Filesystem path to module directory.
     */
    public static function modulePath($mod)
    {
        return cms_join_path($mod->GetModulePath());
    }

    /**
     * @param $mod
     * @return bool
     */
    public static function showDonationsTab($mod)
    {
        if (!method_exists($mod, 'ShowDonationsTab')) {
            return true;
        }
        return (bool) $mod->ShowDonationsTab();
    }

    /**
     * Public module asset URL with ?v=filemtime so CDN caches refresh after image updates.
     *
     * @param $mod
     * @param string $relativePath Path under module root, e.g. images/banner.png
     * @return string URL or empty if file missing
     */
    public static function versionedAssetUrl($mod, $relativePath)
    {
        $relativePath = ltrim(str_replace('\\', '/', (string) $relativePath), '/');
        $path = cms_join_path(self::modulePath($mod), $relativePath);
        if (!is_file($path)) {
            return '';
        }
        $url = self::moduleAssetsBase($mod) . '/' . $relativePath;
        $mtime = @filemtime($path);
        if ($mtime) {
            $url .= '?v=' . (int) $mtime;
        }
        return $url;
    }

    /**
     * @param $mod
     * @return string URL or empty if banner file missing.
     */
    public static function bannerUrl($mod)
    {
        return self::versionedAssetUrl($mod, 'images/banner.png');
    }

    /**
     * @param $mod
     * @param Smarty_Internal_Template|Smarty $smarty
     */
    public static function assignBranding($mod, $smarty)
    {
        $smarty->assign('mas_banner_url', self::bannerUrl($mod));
        $smarty->assign('mas_module_version', $mod->GetVersion());
        $smarty->assign('mas_module_icon_url', self::versionedAssetUrl($mod, 'images/icon.gif'));
    }

    /**
     * @param $mod
     * @param Smarty_Internal_Template|Smarty $smarty
     * @param string $id
     * @param int|string $returnid
     * @param string $formAction
     * @param string $settingsFormAction
     */
    public static function assignDonations($mod, $smarty, $id, $returnid, $formAction = 'defaultadmin', $settingsFormAction = 'save_settings')
    {
        $smarty->assign('mod', $mod);
        $smarty->assign('donationstext', self::lang($mod, 'donationstext', 'If this module helps your project, you can support continued development.'));
        $smarty->assign('sponsorstext', self::lang($mod, 'sponsors', 'Sponsor'));
        $smarty->assign('donations_sponsor_href', self::SPONSOR_HREF);
        $smarty->assign('donations_sponsor_logo_url', self::SPONSOR_LOGO);
        $smarty->assign('donations_sponsor_logo_alt', self::lang($mod, 'donations_sponsor_logo_alt', 'News Targeted logo'));
        $smarty->assign('donations_sponsor_link', self::lang($mod, 'donations_sponsor_link', 'Visit NewsTargeted'));
        $smarty->assign('donate_btn', self::lang($mod, 'donate_btn', 'Donate'));
        $smarty->assign('donations_donate_href', self::DONATE_HREF);
        $smarty->assign('hidedonationssubmit', $mod->CreateInputSubmit($id, 'hidedonationssubmit', self::lang($mod, 'hidedonationssubmit', 'Hide Donations tab')));
        $smarty->assign('settings_form_start', $mod->CreateFormStart($id, $settingsFormAction, $returnid));
        $smarty->assign('settings_form_end', $mod->CreateFormEnd());
        $smarty->assign('form_start', $mod->CreateFormStart($id, $formAction, $returnid));
        $smarty->assign('form_end', $mod->CreateFormEnd());
        $smarty->assign('actionid', $id);
    }

    /**
     * Render donations tab using shared template.
     *
     * @param $mod
     * @param string $id
     * @param int|string $returnid
     * @param string $formAction
     * @param string $settingsFormAction
     */
    public static function renderDonationsTab($mod, $id, $returnid, $formAction = 'defaultadmin', $settingsFormAction = 'save_settings')
    {
        $smarty = cmsms()->GetSmarty();
        self::registerSmartySecureDirs($smarty);
        self::assignDonations($mod, $smarty, $id, $returnid, $formAction, $settingsFormAction);
        $tplPath = self::commonPath() . DIRECTORY_SEPARATOR . 'templates' . DIRECTORY_SEPARATOR . 'donations.tpl';
        $tpl = $smarty->createTemplate($tplPath);
        $tpl->assign('mod', $mod);
        $tpl->assign('donationstext', $smarty->getTemplateVars('donationstext'));
        $tpl->assign('sponsorstext', $smarty->getTemplateVars('sponsorstext'));
        $tpl->assign('donations_sponsor_href', self::SPONSOR_HREF);
        $tpl->assign('donations_sponsor_logo_url', self::SPONSOR_LOGO);
        $tpl->assign('donations_sponsor_logo_alt', $smarty->getTemplateVars('donations_sponsor_logo_alt'));
        $tpl->assign('donations_sponsor_link', $smarty->getTemplateVars('donations_sponsor_link'));
        $tpl->assign('donate_btn', $smarty->getTemplateVars('donate_btn'));
        $tpl->assign('donations_donate_href', self::DONATE_HREF);
        $tpl->assign('hidedonationssubmit', $smarty->getTemplateVars('hidedonationssubmit'));
        $tpl->assign('settings_form_start', $smarty->getTemplateVars('settings_form_start'));
        $tpl->assign('settings_form_end', $smarty->getTemplateVars('settings_form_end'));
        $tpl->assign('actionid', $id);
        echo $tpl->fetch();
    }

    /**
     * Echo settings banner block (for non-Smarty admin tabs).
     *
     * @param $mod
     * @param string $descriptionHtml Optional extra HTML below title (already escaped).
     */
    public static function echoSettingsBanner($mod, $descriptionHtml = '')
    {
        $smarty = cmsms()->GetSmarty();
        self::registerSmartySecureDirs($smarty);
        $tplFile = self::commonPath() . '/templates/settings_banner_echo.tpl';
        if (!is_file($tplFile)) {
            return;
        }
        $tpl = $smarty->CreateTemplate($tplFile, null, null, $smarty);
        $tpl->assign('mas_banner_url', self::bannerUrl($mod));
        $tpl->assign('mas_module_name', $mod->GetFriendlyName());
        $tpl->assign('mas_module_version', $mod->GetVersion());
        $tpl->assign('mas_description_html', $descriptionHtml);
        echo $tpl->fetch();
    }

    /**
     * Smarty banner snippet for settings templates.
     *
     * @return string
     */
    public static function settingsBannerSmartySnippet()
    {
        $path = self::commonPath() . '/templates/settings_banner_snippet.tpl';
        if (!is_file($path) || !is_readable($path)) {
            return '';
        }
        $content = file_get_contents($path);
        return ($content !== false) ? (string) $content : '';
    }

    /**
     * @param $mod
     * @param string $key
     * @param string $fallback
     * @return string
     */
    private static function lang($mod, $key, $fallback)
    {
        $v = $mod->Lang($key);
        if ($v === '' || $v === $key) {
            return $fallback;
        }
        return $v;
    }

    /**
     * Create images/icon.gif from icon.png when missing (requires ImageMagick convert).
     *
     * @param $mod
     * @return bool
     */
    public static function ensureIconGif($mod)
    {
        require_once __DIR__ . '/mas_admin_branding.php';
        return Mas_Admin_Branding::ensureIconGif($mod);
    }

    /**
     * Resize images/banner.png to 600x120 when file exists.
     *
     * @param $mod
     * @return bool
     */
    public static function ensureBanner($mod)
    {
        require_once __DIR__ . '/mas_admin_branding.php';
        return Mas_Admin_Branding::ensureBanner($mod);
    }

    /**
     * Generate CMSMS Forge listing assets under assets/ (icons, banners).
     * Also refreshes runtime images/icon.gif and images/banner.png.
     *
     * @param $mod
     * @param array<string,mixed> $options
     * @return array<string,mixed>
     */
    public static function ensureForgeAssets($mod, array $options = array())
    {
        require_once __DIR__ . '/mas_forge_assets.php';
        if ($mod->GetName() === 'MAS_Accessibility') {
            Mas_Forge_Assets::ensureAccessibilityMasters($mod);
        }
        return Mas_Forge_Assets::ensureForgeAssets($mod, $options);
    }

    /**
     * Validate Forge asset files for packaging.
     *
     * @param $mod
     * @param bool $requireScreenshots
     * @return array<string,mixed>
     */
    public static function validateForgeAssets($mod, $requireScreenshots = true)
    {
        require_once __DIR__ . '/mas_forge_assets.php';
        return Mas_Forge_Assets::validateForgeAssets($mod, $requireScreenshots);
    }

    /**
     * @return string[]
     */
    public static function publishableMasModules()
    {
        require_once __DIR__ . '/mas_forge_assets.php';
        return Mas_Forge_Assets::publishableModules();
    }

    /**
     * Tabbed Help (Module Manager). See Mas_Module_Docs.
     *
     * @param $mod
     * @param array<int,array<string,string>>|null $tabs
     * @param array<string,mixed> $extraAssign
     * @return string
     */
    public static function fetchTabbedHelp($mod, $tabs = null, array $extraAssign = array())
    {
        require_once __DIR__ . '/mas_module_docs.php';
        return Mas_Module_Docs::fetchTabbedHelp($mod, $tabs, $extraAssign);
    }

    /**
     * Tabbed About (Module Manager). See Mas_Module_Docs.
     *
     * @param $mod
     * @param array<int,array<string,string>>|null $tabs
     * @param array<string,mixed> $extraAssign
     * @return string
     */
    public static function fetchTabbedAbout($mod, $tabs = null, array $extraAssign = array())
    {
        require_once __DIR__ . '/mas_module_docs.php';
        return Mas_Module_Docs::fetchTabbedAbout($mod, $tabs, $extraAssign);
    }
}
