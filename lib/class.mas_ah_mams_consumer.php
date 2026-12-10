<?php
if (!defined('CMS_VERSION')) {
    exit;
}

require_once dirname(__DIR__) . '/../MAMS/lib/interface.mams_auth_consumer.php';

final class Mas_Ah_MamsConsumer implements mams_auth_consumer
{
    /** @var CMSModule */
    private $mod;

    public function __construct(CMSModule $mod)
    {
        $this->mod = $mod;
    }

    public function is_authenticated()
    {
        $mams = cms_utils::get_module('MAMS');
        if (!$mams) {
            return false;
        }
        return (int) $mams->LoggedInId() > 0;
    }

    public function get_capabilities()
    {
        return array(
            mams_auth_consumer::CAPABILITY_ALTLOGIN,
            mams_auth_consumer::CAPABILITY_LOGOUT,
            mams_auth_consumer::CAPABILITY_CHANGESETTINGS,
            mams_auth_consumer::CAPABILITY_USESTDCHANGESETTINGS,
        );
    }

    public function has_capability($flag)
    {
        if (!is_array($flag)) {
            $flag = array($flag);
        }
        foreach ($flag as $one) {
            if (in_array($one, $this->get_capabilities(), true)) {
                return true;
            }
        }
        return false;
    }

    public function get_login_display($id, $returnid, $params)
    {
        if (!Mas_Ah_Policy::allowMamsSso($this->mod)) {
            return '';
        }
        $smarty = cms_utils::get_smarty();
        if (!$smarty) {
            return '';
        }
        $providers = Mas_Ah_DriverRegistry::listProviders($this->mod, true);
        $links = array();
        foreach ($providers as $p) {
            if (!in_array((string) $p['driver'], array('oauth2', 'oidc', 'saml', 'webauthn'), true)) {
                continue;
            }
            if (!Mas_Ah_ProviderScope::allowsFrontend($p)) {
                continue;
            }
            $name = (string) ($p['name'] ?? '');
            $driver = (string) ($p['driver'] ?? '');
            $cfg = Mas_Ah_ProviderScope::configOf($p);
            $brand = Mas_Ah_ProviderBrand::key($name, $driver, $cfg);
            $links[] = array(
                'name' => $name,
                'url' => Mas_Ah_Config::moduleActionUrl($this->mod, 'oauth_start', array(
                    'provider_id' => (int) $p['id'],
                    'return_type' => 'mams',
                )),
                'driver' => $driver,
                'brand' => $brand,
                'icon_html' => Mas_Ah_ProviderBrand::svg($brand),
            );
        }
        $smarty->assign('mod', $this->mod);
        $smarty->assign('mas_ah_providers', $links);
        $smarty->assign('mas_ah_brand_css', Mas_Ah_ProviderBrand::buttonCss('.mas-authhub-alt-login'));
        $smarty->assign('mas_ah_webauthn_url', Mas_Ah_Config::moduleActionUrl($this->mod, 'webauthn', array(
            'mode' => 'login',
            'return_type' => 'mams',
        )));
        return $this->mod->ProcessTemplate('mams_alt_login.tpl');
    }

    public function get_logout_display($id, $returnid, $params)
    {
        return '';
    }

    public function get_changesettings_display($id, $returnid, $params)
    {
        // SSO connect/disconnect lives on the profile Security tab (action mams_security), not Settings.
        return '';
    }

    /**
     * Connected providers UI for the profile Security tab.
     */
    public function renderConnectedAccountsPanel($id, $returnid, $params)
    {
        if (!Mas_Ah_Policy::allowMamsSso($this->mod)) {
            return '';
        }
        $mams = cms_utils::get_module('MAMS');
        if (!$mams || (int) $mams->LoggedInId() < 1) {
            return '';
        }
        $smarty = cms_utils::get_smarty();
        if (!$smarty) {
            return '';
        }
        $mamsUid = (int) $mams->LoggedInId();
        $linked = Mas_Ah_UserLink::listForMamsUser($this->mod, $mamsUid);
        $linkedByProvider = array();
        foreach ($linked as $row) {
            $pid = (int) ($row['provider_id'] ?? 0);
            if ($pid > 0) {
                $linkedByProvider[$pid] = $row;
            }
        }
        $providers = Mas_Ah_DriverRegistry::listProviders($this->mod, true);
        $connect = array();
        $connected = array();
        foreach ($providers as $p) {
            if (!in_array((string) $p['driver'], array('oauth2', 'oidc', 'saml'), true)) {
                continue;
            }
            $name = (string) ($p['name'] ?? '');
            $driver = (string) ($p['driver'] ?? '');
            $cfg = Mas_Ah_ProviderScope::configOf($p);
            $brand = Mas_Ah_ProviderBrand::key($name, $driver, $cfg);
            $pid = (int) $p['id'];
            if (isset($linkedByProvider[$pid])) {
                $row = $linkedByProvider[$pid];
                $connected[] = Mas_Ah_LinkIdentity::augmentConnectedRow(array(
                    'name' => $name,
                    'brand' => $brand,
                    'provider_id' => $pid,
                    'icon_html' => Mas_Ah_ProviderBrand::svg($brand),
                    'external_sub' => (string) ($row['external_sub'] ?? ''),
                    'unlink_url' => Mas_Ah_Config::moduleActionUrl($this->mod, 'mams_unlink', array(
                        'provider_id' => $pid,
                        'returnid' => (int) $returnid,
                    )),
                ), $row);
                continue;
            }
            if (!Mas_Ah_ProviderScope::allowsFrontend($p)) {
                continue;
            }
            $connect[] = array(
                'name' => $name,
                'brand' => $brand,
                'provider_id' => $pid,
                'icon_html' => Mas_Ah_ProviderBrand::svg($brand),
                'url' => Mas_Ah_Config::moduleActionUrl($this->mod, 'oauth_start', array(
                    'provider_id' => $pid,
                    'return_type' => 'mams_link',
                )),
            );
        }
        $smarty->assign('mod', $this->mod);
        $smarty->assign('mas_ah_connect_providers', $connect);
        $smarty->assign('mas_ah_connected_providers', $connected);
        $smarty->assign('mas_ah_brand_css', Mas_Ah_ProviderBrand::buttonCss('.mas-authhub-connected'));
        $msg = '';
        if (session_status() !== PHP_SESSION_ACTIVE) {
            @session_start();
        }
        if (!empty($_SESSION['mas_ah_mams_settings_msg'])) {
            $msg = (string) $_SESSION['mas_ah_mams_settings_msg'];
            unset($_SESSION['mas_ah_mams_settings_msg']);
        }
        $smarty->assign('mas_ah_settings_msg', $msg);
        return $this->mod->ProcessTemplate('mams_connected_accounts.tpl');
    }

    public function get_user_info()
    {
        return array();
    }

    public function get_connecting_property_name()
    {
        return (string) $this->mod->GetPreference('mas_ah_default_connecting_property', 'authhub_sub');
    }

    public function get_unique_identifier()
    {
        return '';
    }

    public function get_group_list($with_count = false)
    {
        return array();
    }

    public function get_group_membership($userid)
    {
        return null;
    }

    public function get_default_groups()
    {
        return null;
    }

    public function get_username_prompt()
    {
        $mams = cms_utils::get_module('MAMS');
        return $mams ? $mams->Lang('prompt_username') : 'Username';
    }

    public function validate_username($username, $check_email_addr = false, $uid = -1)
    {
        $mams = cms_utils::get_module('MAMS');
        if ($mams && method_exists($mams, 'IsValidUsername')) {
            return (bool) $mams->IsValidUsername($username, $check_email_addr, $uid);
        }
        return true;
    }
}
