<?php
#--------------------------------------------------
# See LICENSE for full license information.
#--------------------------------------------------
/**
 * MAS_AuthHub: centralized identity and access management for CMS Made Simple.
 *
 * @author master3395
 */
if (!defined('CMS_VERSION')) exit;

require_once __DIR__ . '/lib/mas_common_loader.php';
require_once __DIR__ . '/lib/mas_ah_loader.php';

final class MAS_AuthHub extends CMSModule
{
    public const PERM_MANAGE = 'Manage MAS_AuthHub';
    public const PERM_USE = 'Use MAS_AuthHub';
    public const PREF_ADMIN_SECTION = 'mas_ah_admin_section';

    public function __construct()
    {
        parent::__construct();
        Mas_Ah_AdminLoginUi::registerHooks();
    }

    /**
     * Programmatic audit API (do not name "audit": CMSModule::audit() is final).
     */
    public static function logAudit($event, array $context = array(), $severity = 'info', $userId = 0, $providerId = 0)
    {
        $m = cms_utils::get_module('MAS_AuthHub');
        if ($m instanceof self) {
            Mas_Ah_Audit::log($m, $event, $severity, $context, $userId, $providerId);
        }
    }

    public static function linkUser($providerId, $externalSub, $cmsUserId = null, $mamsUserId = null, $email = '')
    {
        $m = cms_utils::get_module('MAS_AuthHub');
        if (!$m instanceof self) {
            return false;
        }
        return Mas_Ah_UserLink::upsert($m, array(
            'provider_id' => (int) $providerId,
            'external_sub' => (string) $externalSub,
            'cms_user_id' => $cmsUserId,
            'mams_user_id' => $mamsUserId,
            'email' => $email,
        ));
    }

    /**
     * Reassign an AuthHub user link to another MAMS member (admin API).
     *
     * @return array{ok:bool,error?:string,link?:array,from_uid?:int,to_uid?:int,displaced?:array}
     */
    public static function reassignMamsUserLink($linkId, $toMamsUserId, $fromMamsUserId = 0)
    {
        $m = cms_utils::get_module('MAS_AuthHub');
        if (!$m instanceof self) {
            return array('ok' => false, 'error' => 'module_unavailable');
        }
        return Mas_Ah_UserLink::reassignMamsUser($m, $linkId, $toMamsUserId, $fromMamsUserId);
    }

    /**
     * HTML panel for MAMS admin edit-user (Connected accounts / move Discord).
     *
     * @param int $mamsUserId
     * @param string $actionId
     * @param int|string $returnid
     * @return string
     */
    public function renderAdminMamsUserLinks($mamsUserId, $actionId = 'm1_', $returnid = '')
    {
        return Mas_Ah_AdminMamsLinksUi::renderForMamsUser($this, (int) $mamsUserId, $actionId, $returnid);
    }

    /**
     * HTML for My Account → SSO login: Connect / Disconnect admin-scoped providers.
     *
     * Soft-called from Magal AccountSettings when AuthHub is installed.
     *
     * @param int $cmsUserId
     * @return string
     */
    public function renderAdminConnectedAccounts($cmsUserId)
    {
        return Mas_Ah_AdminConnectedUi::renderForCmsUser($this, (int) $cmsUserId);
    }

    /**
     * Login methods for one MAMS member (SSO providers, passkey, connecting property).
     *
     * @param int $mamsUserId
     * @return array{providers:array,passkey:bool,has_connecting_prop:bool}
     */
    public function GetMamsUserLoginMethods($mamsUserId)
    {
        $map = $this->GetMamsUsersLoginMethods(array((int) $mamsUserId));
        $uid = (int) $mamsUserId;
        if (isset($map[$uid])) {
            return $map[$uid];
        }
        return array(
            'providers' => array(),
            'passkey' => false,
            'has_connecting_prop' => false,
        );
    }

    /**
     * Batch login methods for MAMS user ids (current admin list page).
     *
     * @param int[] $mamsUserIds
     * @return array<int,array{providers:array,passkey:bool,has_connecting_prop:bool}>
     */
    public function GetMamsUsersLoginMethods(array $mamsUserIds)
    {
        return Mas_Ah_MamsLoginMethods::batchForMamsUsers($this, $mamsUserIds);
    }

    /**
     * Compact accessible SVG icons for MAMS Users list rows.
     *
     * @param array{providers?:array,passkey?:bool,has_connecting_prop?:bool} $methods
     * @param bool $showPassword
     * @return string
     */
    public function renderMamsLoginMethodIcons(array $methods, $showPassword = true)
    {
        return Mas_Ah_MamsLoginMethods::renderIconsHtml($this, $methods, (bool) $showPassword);
    }

    /**
     * Once-per-page CSS for MAMS Users list login-method icons.
     *
     * @return string
     */
    public function getMamsLoginMethodIconsCss()
    {
        return Mas_Ah_MamsLoginMethods::css();
    }

    public function GetName()
    {
        return 'MAS_AuthHub';
    }

    public function GetFriendlyName()
    {
        return $this->Lang('friendlyname');
    }

    public function GetVersion()
    {
        return '1.0.28';
    }

    public function GetAuthor()
    {
        return 'master3395';
    }

    public function GetAuthorEmail()
    {
        return 'info@newstargeted.com';
    }

    public function GetAuthorUrl()
    {
        return 'https://newstargeted.com/contact/';
    }

    /**
     * Smarty assigns for Help/About integration status (soft dependencies).
     *
     * @return array<string,string>
     */
    private function masAhDocsExtraAssign()
    {
        return array(
            'mas_ah_have_mams' => cms_utils::module_available('MAMS') ? '1' : '0',
            'mas_ah_have_cmsms_ext' => cms_utils::module_available('CMSMSExt') ? '1' : '0',
            'mas_ah_have_mams_registration' => cms_utils::module_available('MAMSRegistration') ? '1' : '0',
        );
    }

    public function GetHelp()
    {
        mas_require_mas_admin_ui();
        $extra = $this->masAhDocsExtraAssign();
        return Mas_Admin_Ui::fetchTabbedHelp($this, array(
            array('id' => 'general', 'lang' => 'help_general'),
            array('id' => 'configuration', 'lang' => 'help_configuration'),
            array('id' => 'protocols', 'lang' => 'help_protocols'),
            array('id' => 'security', 'lang' => 'help_security'),
            array('id' => 'troubleshooting', 'lang' => 'help_troubleshooting'),
        ), $extra);
    }

    public function GetAbout()
    {
        mas_require_mas_admin_ui();
        return Mas_Admin_Ui::fetchTabbedAbout($this, null, $this->masAhDocsExtraAssign());
    }

    public function GetChangeLog()
    {
        $baseDir = realpath($this->GetModulePath());
        if (!$baseDir) {
            return '';
        }
        $candidates = array(
            'CHANGELOG.md',
            'to-do' . DIRECTORY_SEPARATOR . 'CHANGELOG.md',
        );
        foreach ($candidates as $rel) {
            $file = realpath($baseDir . DIRECTORY_SEPARATOR . $rel);
            if (!$file || !is_file($file) || !is_readable($file) || strpos($file, $baseDir) !== 0) {
                continue;
            }
            $markdown = file_get_contents($file);
            if ($markdown === false || trim($markdown) === '') {
                continue;
            }
            return '<div class="mas_ah_changelog">' . nl2br(cms_htmlentities($markdown)) . '</div>';
        }
        return '';
    }

    public function GetAdminDescription()
    {
        return $this->Lang('moddescription');
    }

    public function HasAdmin()
    {
        return true;
    }

    public function IsPluginModule()
    {
        return true;
    }

    public function GetAdminSection()
    {
        return $this->GetPreference(self::PREF_ADMIN_SECTION, 'extensions');
    }

    public function VisibleToAdminUser()
    {
        return $this->CheckPermission(self::PERM_MANAGE) || $this->CheckPermission(self::PERM_USE);
    }

    public function MinimumCMSVersion()
    {
        return '2.2.10';
    }

    /**
     * No hard module dependencies (Forge #12838). CMSMSExt and MAMS are optional; see About Compatibility.
     */
    public function GetDependencies()
    {
        return array();
    }

    public function GetMinimumPHPVersion()
    {
        return '7.4.0';
    }

    public function GetMAMSAuthConsumer()
    {
        $iface = dirname(__DIR__) . '/MAMS/lib/interface.mams_auth_consumer.php';
        if (!is_readable($iface)) {
            return null;
        }
        require_once dirname(__FILE__) . '/lib/class.mas_ah_mams_consumer.php';
        return new Mas_Ah_MamsConsumer($this);
    }

    public function ShowDonationsTab()
    {
        return $this->GetPreference('hidedonationstab') != $this->GetVersion();
    }

    public function InstallPostMessage()
    {
        return $this->Lang('postinstall');
    }

    public function UninstallPostMessage()
    {
        return $this->Lang('postuninstall');
    }

    public function UninstallPreMessage()
    {
        return $this->Lang('really_uninstall');
    }

    public function InitializeFrontend()
    {
        $this->RegisterModulePlugin(true, false);
        // Param cleaning is done in each action (cast/allowlist). ModuleChecker CMSMS_CMS_032
        // rejects SetParameterType/RestrictUnknownParams; oauth_start/callback already validate.
    }

    public function InitializeAdmin()
    {
    }

    public function RegisterEvents()
    {
        $this->CreateEvent('OnProviderLinked');
        $this->CreateEvent('OnMamsLogin');
        $this->CreateEvent('OnMamsLogout');
        $this->CreateEvent('OnMamsUserProvisioned');
    }

    public function DoEvent($originator, $eventname, &$params)
    {
        if ($originator === 'Core') {
            $this->handleCoreEvent($eventname, $params);
        }
        if ($originator === 'MAMS') {
            Mas_Ah_MamsEvents::handle($this, $originator, $eventname, $params);
        }
        if ($originator === 'MAMSRegistration') {
            Mas_Ah_MamsRegistration::handle($this, $originator, $eventname, $params);
        }
    }

    private function handleCoreEvent($eventname, &$params)
    {
        switch ($eventname) {
            case 'LoginFailed':
                Mas_Ah_Audit::log($this, 'core.login_failed', 'warning', $params, 0, 0);
                break;
            case 'LoginPost':
                $uid = isset($params['user']->id) ? (int) $params['user']->id : 0;
                Mas_Ah_Audit::log($this, 'core.login_post', 'info', array(), $uid, 0);
                break;
            case 'LogoutPost':
                Mas_Ah_Audit::log($this, 'core.logout_post', 'info', $params, isset($params['uid']) ? (int) $params['uid'] : 0, 0);
                break;
        }
    }
}
