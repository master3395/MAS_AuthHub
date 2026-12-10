<?php
/**
 * My Account → SSO login: Connect / Disconnect admin-scoped providers (MAMS-style).
 */
if (!defined('CMS_VERSION')) {
    exit;
}

final class Mas_Ah_AdminConnectedUi
{
    /**
     * HTML for the CMSMS My Account SSO tab (soft-called from Magal AccountSettings).
     *
     * @param int $cmsUserId
     * @return string
     */
    public static function renderForCmsUser(CMSModule $mod, $cmsUserId)
    {
        $cmsUserId = (int) $cmsUserId;
        if ($cmsUserId < 1 || !Mas_Ah_Policy::allowAdminSso($mod)) {
            return '';
        }
        $linked = Mas_Ah_UserLink::listForCmsUser($mod, $cmsUserId);
        $linkedByProvider = array();
        foreach ($linked as $row) {
            $pid = (int) ($row['provider_id'] ?? 0);
            if ($pid > 0) {
                $linkedByProvider[$pid] = $row;
            }
        }
        $providers = Mas_Ah_DriverRegistry::listProviders($mod, true);
        $connect = array();
        $connected = array();
        foreach ($providers as $p) {
            if (!in_array((string) ($p['driver'] ?? ''), array('oauth2', 'oidc', 'saml'), true)) {
                continue;
            }
            if (!Mas_Ah_ProviderScope::allowsAdmin($p)) {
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
                    'unlink_url' => Mas_Ah_Config::moduleActionUrl($mod, 'admin_unlink', array(
                        'provider_id' => $pid,
                    )),
                ), $row);
                continue;
            }
            $connect[] = array(
                'name' => $name,
                'brand' => $brand,
                'provider_id' => $pid,
                'icon_html' => Mas_Ah_ProviderBrand::svg($brand),
                'url' => Mas_Ah_Config::moduleActionUrl($mod, 'oauth_start', array(
                    'provider_id' => $pid,
                    'return_type' => 'admin_link',
                )),
            );
        }
        $msg = '';
        if (session_status() !== PHP_SESSION_ACTIVE) {
            @session_start();
        }
        if (!empty($_SESSION['mas_ah_admin_settings_msg'])) {
            $msg = (string) $_SESSION['mas_ah_admin_settings_msg'];
            unset($_SESSION['mas_ah_admin_settings_msg']);
        }
        try {
            $smarty = \CmsApp::get_instance()->GetSmarty();
            $tpl = $smarty->CreateTemplate(
                $mod->GetTemplateResource('admin_connected_accounts.tpl'),
                null,
                null,
                $smarty
            );
            $tpl->assign('mod', $mod);
            $tpl->assign('mas_ah_connect_providers', $connect);
            $tpl->assign('mas_ah_connected_providers', $connected);
            $tpl->assign('mas_ah_brand_css', Mas_Ah_ProviderBrand::buttonCss('.mas-authhub-admin-connected'));
            $tpl->assign('mas_ah_settings_msg', $msg);
            return (string) $tpl->fetch();
        } catch (Throwable $e) {
            audit(0, 'MAS_AuthHub', 'admin connected UI failed: ' . $e->getMessage());
            return self::fallbackHtml($mod, $connect, $connected, $msg);
        } catch (Exception $e) {
            audit(0, 'MAS_AuthHub', 'admin connected UI failed: ' . $e->getMessage());
            return self::fallbackHtml($mod, $connect, $connected, $msg);
        }
    }

    /**
     * Absolute My Account SSO tab URL for post-link redirects.
     *
     * @return string
     */
    public static function myAccountSsoUrl()
    {
        $config = cms_utils::get_config();
        $admin = rtrim((string) ($config['admin_url'] ?? ''), '/');
        if ($admin === '') {
            $admin = rtrim((string) ($config['root_url'] ?? ''), '/') . '/admin';
        }
        $url = $admin . '/myaccount.php?active_tab=ssotab';
        if (defined('CMS_SECURE_PARAM_NAME') && !empty($_SESSION[CMS_USER_KEY])) {
            $url .= '&' . CMS_SECURE_PARAM_NAME . '=' . rawurlencode((string) $_SESSION[CMS_USER_KEY]);
        }
        return $url;
    }

    /**
     * @param array<int,array<string,mixed>> $connect
     * @param array<int,array<string,mixed>> $connected
     */
    private static function fallbackHtml(CMSModule $mod, array $connect, array $connected, $msg)
    {
        $html = '<div class="mas-authhub-admin-connected" id="mas-authhub-admin-connected-accounts">';
        $html .= '<h3>' . cms_htmlentities($mod->Lang('admin_connected_accounts')) . '</h3>';
        $html .= '<p>' . cms_htmlentities($mod->Lang('admin_connected_accounts_help')) . '</p>';
        if ($msg !== '') {
            $html .= '<p class="pagemessage" role="status">' . cms_htmlentities($msg) . '</p>';
        }
        if (count($connected) > 0) {
            $html .= '<p><strong>' . cms_htmlentities($mod->Lang('mams_linked_providers')) . '</strong></p><ul>';
            foreach ($connected as $pr) {
                $html .= '<li><span>' . cms_htmlentities($pr['name']) . '</span> ';
                $html .= '<a href="' . cms_htmlentities($pr['unlink_url']) . '">'
                    . cms_htmlentities($mod->Lang('mams_unlink_provider')) . '</a></li>';
            }
            $html .= '</ul>';
        }
        if (count($connect) > 0) {
            $html .= '<p><strong>' . cms_htmlentities($mod->Lang('mams_connect_provider')) . '</strong></p><ul>';
            foreach ($connect as $pr) {
                $html .= '<li><a href="' . cms_htmlentities($pr['url']) . '">'
                    . cms_htmlentities(sprintf($mod->Lang('mams_connect_named'), $pr['name'])) . '</a></li>';
            }
            $html .= '</ul>';
        } elseif (count($connected) < 1) {
            $html .= '<p>' . cms_htmlentities($mod->Lang('admin_no_sso_providers')) . '</p>';
        }
        $html .= '</div>';
        return $html;
    }
}
