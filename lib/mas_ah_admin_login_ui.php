<?php
/**
 * Inject CMSMS admin login SSO buttons / optional auto-redirect via HookManager.
 */
if (!defined('CMS_VERSION')) {
    exit;
}

final class Mas_Ah_AdminLoginUi
{
    /** @var bool */
    private static $registered = false;

    /** @var bool */
    private static $filterRegistered = false;

    /** @var string */
    private static $injectHtml = '';

    public static function registerHooks()
    {
        if (self::$registered) {
            return;
        }
        self::$registered = true;
        if (!class_exists('\\CMSMS\\HookManager', false)) {
            return;
        }
        \CMSMS\HookManager::add_hook(
            'Core::LoginAttempted',
            array(__CLASS__, 'onLoginAttempted'),
            \CMSMS\HookManager::PRIORITY_NORMAL
        );
    }

    /**
     * @param mixed $payload
     * @return mixed
     */
    public static function onLoginAttempted($payload = null)
    {
        $mod = cms_utils::get_module('MAS_AuthHub');
        if (!($mod instanceof CMSModule) || !Mas_Ah_Policy::allowAdminSso($mod)) {
            return $payload;
        }
        $scoped = self::enabledAdminProviders($mod);
        if (count($scoped) < 1) {
            return $payload;
        }
        if (!Mas_Ah_Policy::anyAdminSsoEnabled()) {
            self::$injectHtml = self::adminSsoBlockedNotice($mod, 'admin_sso_opt_in_required');
            self::registerSmartyFilter();
            return $payload;
        }
        $providers = self::connectedAdminProviders($mod, $scoped);
        if (count($providers) < 1) {
            self::$injectHtml = self::adminSsoBlockedNotice($mod, 'admin_sso_connect_required');
            self::registerSmartyFilter();
            return $payload;
        }
        $mode = (string) $mod->GetPreference('mas_ah_admin_sso_mode', 'buttons');
        if ($mode === 'redirect' && !self::isPasswordRecoveryRequest()) {
            $providerId = self::resolveRedirectProviderId($mod, $providers);
            if ($providerId > 0) {
                $result = Mas_Ah_Router::startOAuth($mod, $providerId, 'admin');
                if (!empty($result['redirect'])) {
                    redirect($result['redirect'], true);
                }
            }
        }
        self::$injectHtml = self::renderButtonsHtml($mod, $providers);
        $oauthMsg = self::pullOAuthLoginFlash();
        if ($oauthMsg !== '') {
            self::$injectHtml = '<p class="pagemessage mas-authhub-oauth-flash" role="alert">'
                . cms_htmlentities($oauthMsg) . '</p>' . self::$injectHtml;
        }
        if (self::$injectHtml !== '') {
            self::registerSmartyFilter();
        }
        return $payload;
    }

    /**
     * Notice when providers are configured but SSO is not usable yet.
     *
     * @param string $langKey
     */
    private static function adminSsoBlockedNotice(CMSModule $mod, $langKey = 'admin_sso_opt_in_required')
    {
        $heading = cms_htmlentities($mod->Lang('sso_login_with'));
        $msg = cms_htmlentities($mod->Lang($langKey));
        return '<div class="mas-authhub-admin-sso mas-authhub-admin-sso--disabled" role="note" aria-label="'
            . $heading . '"'
            . ' style="margin:1em 0;padding:1em;border:1px solid #ccc;border-radius:6px;background:rgba(0,0,0,.03);opacity:.9;">'
            . '<p class="mas-authhub-sso-heading"><strong>' . $heading . '</strong></p>'
            . '<p class="mas-authhub-sso-disabled-msg" style="margin:0.5em 0 0;">' . $msg . '</p>'
            . '</div>';
    }

    /**
     * Enabled federated providers with Admin (or Both) login scope.
     *
     * @return array<int,array<string,mixed>>
     */
    private static function enabledAdminProviders(CMSModule $mod)
    {
        $out = array();
        $rows = Mas_Ah_DriverRegistry::listProviders($mod, true);
        foreach ($rows as $row) {
            $driver = strtolower((string) ($row['driver'] ?? ''));
            if ($driver === 'webauthn') {
                continue;
            }
            if (!Mas_Ah_ProviderScope::allowsAdmin($row)) {
                continue;
            }
            $out[] = $row;
        }
        return $out;
    }

    /**
     * Admin-scoped providers that at least one opted-in admin has Connected.
     *
     * @param array<int,array<string,mixed>> $scoped
     * @return array<int,array<string,mixed>>
     */
    private static function connectedAdminProviders(CMSModule $mod, array $scoped)
    {
        $linkedIds = Mas_Ah_UserLink::providerIdsLinkedForAdminLogin($mod);
        if (count($linkedIds) < 1) {
            return array();
        }
        $want = array_fill_keys($linkedIds, true);
        $out = array();
        foreach ($scoped as $row) {
            $pid = (int) ($row['id'] ?? 0);
            if ($pid > 0 && isset($want[$pid])) {
                $out[] = $row;
            }
        }
        return $out;
    }

    /**
     * @param array<int,array<string,mixed>> $providers
     */
    private static function resolveRedirectProviderId(CMSModule $mod, array $providers)
    {
        $pref = (int) $mod->GetPreference('mas_ah_admin_sso_default_provider', '0');
        if ($pref > 0) {
            foreach ($providers as $row) {
                if ((int) $row['id'] === $pref) {
                    return $pref;
                }
            }
        }
        if (count($providers) === 1) {
            return (int) $providers[0]['id'];
        }
        return 0;
    }

    private static function isPasswordRecoveryRequest()
    {
        $forgotGet = filter_input(INPUT_GET, 'forgotpw', FILTER_UNSAFE_RAW);
        $forgotReq = filter_input(INPUT_POST, 'forgotpw', FILTER_UNSAFE_RAW);
        if (($forgotGet !== null && $forgotGet !== false && $forgotGet !== '')
            || ($forgotReq !== null && $forgotReq !== false && $forgotReq !== '')) {
            return true;
        }
        foreach (array('forgotpwform', 'forgotpwchangeform', 'recoverme', 'changepwhash', 'forcepwchangeform') as $key) {
            $g = filter_input(INPUT_GET, $key, FILTER_UNSAFE_RAW);
            $p = filter_input(INPUT_POST, $key, FILTER_UNSAFE_RAW);
            if (($g !== null && $g !== false && $g !== '')
                || ($p !== null && $p !== false && $p !== '')) {
                return true;
            }
        }
        return false;
    }

    /**
     * Brand key for SSO button styling.
     *
     * @param string $name
     * @param string $driver
     * @param array<string,mixed>|null $config
     * @return string
     */
    public static function providerBrandKey($name, $driver = '', $config = null)
    {
        return Mas_Ah_ProviderBrand::key($name, $driver, $config);
    }

    /**
     * Official-style Discord Clyde mark (inline SVG, currentColor fill).
     *
     * @return string
     */
    public static function svgDiscordClyde()
    {
        return Mas_Ah_ProviderBrand::svg('discord');
    }

    /**
     * @param array<int,array<string,mixed>> $providers
     */
    private static function renderButtonsHtml(CMSModule $mod, array $providers)
    {
        $items = array();
        foreach ($providers as $row) {
            $pid = (int) $row['id'];
            $name = (string) ($row['name'] ?? ('Provider ' . $pid));
            $driver = (string) ($row['driver'] ?? '');
            $cfg = Mas_Ah_ProviderScope::configOf($row);
            $brand = self::providerBrandKey($name, $driver, $cfg);
            $items[] = array(
                'id' => $pid,
                'name' => $name,
                'driver' => $driver,
                'brand' => $brand,
                'icon_html' => Mas_Ah_ProviderBrand::svg($brand),
                'url' => Mas_Ah_Config::moduleActionUrl($mod, 'oauth_start', array(
                    'provider_id' => $pid,
                    'return_type' => 'admin',
                )),
            );
        }
        if (count($items) < 1) {
            return '';
        }
        try {
            $smarty = \CmsApp::get_instance()->GetSmarty();
            $tpl = $smarty->CreateTemplate(
                $mod->GetTemplateResource('admin_sso_buttons.tpl'),
                null,
                null,
                $smarty
            );
            $tpl->assign('mod', $mod);
            $tpl->assign('mas_ah_providers', $items);
            $tpl->assign('mas_ah_sso_heading', $mod->Lang('sso_login_with'));
            $tpl->assign('mas_ah_brand_css', Mas_Ah_ProviderBrand::buttonCss('.mas-authhub-admin-sso'));
            $html = (string) $tpl->fetch();
            if ($html !== '') {
                return $html;
            }
            return self::fallbackButtonsHtml($mod, $items);
        } catch (\Throwable $e) {
            audit(0, 'MAS_AuthHub', 'admin SSO template failed: ' . $e->getMessage());
            return self::fallbackButtonsHtml($mod, $items);
        } catch (\Exception $e) {
            audit(0, 'MAS_AuthHub', 'admin SSO template failed: ' . $e->getMessage());
            return self::fallbackButtonsHtml($mod, $items);
        }
    }

    /**
     * @param array<int,array<string,string>> $items
     */
    private static function fallbackButtonsHtml(CMSModule $mod, array $items)
    {
        $heading = cms_htmlentities($mod->Lang('sso_login_with'));
        $html = '<div class="mas-authhub-admin-sso" role="navigation" aria-label="' . $heading . '"'
            . ' style="margin:1em 0;padding:1em;border:1px solid #ccc;border-radius:6px;background:rgba(0,0,0,.03);">';
        $html .= '<style type="text/css">' . Mas_Ah_ProviderBrand::buttonCss('.mas-authhub-admin-sso') . '</style>';
        $html .= '<p class="mas-authhub-sso-heading"><strong>' . $heading . '</strong></p>';
        $html .= '<ul style="list-style:none;padding:0;margin:0;">';
        foreach ($items as $pr) {
            $brand = isset($pr['brand']) ? Mas_Ah_ProviderBrand::normalize($pr['brand']) : 'sso';
            $class = 'mas-authhub-sso-btn';
            if ($brand !== '' && $brand !== 'sso') {
                $class .= ' mas-authhub-sso-btn--' . preg_replace('/[^a-z0-9_-]/i', '', $brand);
            }
            $style = 'display:inline-flex;align-items:center;justify-content:center;gap:.55rem;min-height:2.5rem;padding:.45rem 1rem;border-radius:4px;border:1px solid #838282;background:#838282;color:#fff;font-weight:600;text-decoration:none;';
            $html .= '<li style="margin:0.5em 0;"><a class="' . cms_htmlentities($class) . '" href="'
                . cms_htmlentities($pr['url']) . '" style="' . $style . '"'
                . ' data-provider="' . cms_htmlentities($brand) . '">';
            $svg = Mas_Ah_ProviderBrand::svg($brand);
            if ($svg !== '') {
                $html .= '<span class="mas-authhub-sso-btn__icon" aria-hidden="true" style="display:inline-flex;width:1.25rem;height:1.25rem;">'
                    . str_replace('<svg ', '<svg style="display:block;width:100%;height:100%;" ', $svg)
                    . '</span>';
            }
            $html .= '<span class="mas-authhub-sso-btn__label">' . cms_htmlentities($pr['name']) . '</span></a></li>';
        }
        $html .= '</ul></div>';
        return $html;
    }

    private static function registerSmartyFilter()
    {
        if (self::$filterRegistered) {
            return;
        }
        self::$filterRegistered = true;
        try {
            $smarty = \CmsApp::get_instance()->GetSmarty();
            if (method_exists($smarty, 'registerFilter')) {
                $smarty->registerFilter('output', array(__CLASS__, 'smartyOutputFilter'));
            } elseif (method_exists($smarty, 'register_outputfilter')) {
                $smarty->register_outputfilter(array(__CLASS__, 'smartyOutputFilter'));
            }
        } catch (\Throwable $e) {
            audit(0, 'MAS_AuthHub', 'admin SSO Smarty filter register failed: ' . $e->getMessage());
        } catch (\Exception $e) {
            audit(0, 'MAS_AuthHub', 'admin SSO Smarty filter register failed: ' . $e->getMessage());
        }
    }

    /**
     * @param string $tpl_output
     * @param mixed $smarty
     * @return string
     */
    public static function smartyOutputFilter($tpl_output, $smarty = null)
    {
        if (self::$injectHtml === '' || !is_string($tpl_output) || $tpl_output === '') {
            return $tpl_output;
        }
        if (stripos($tpl_output, 'mas-authhub-admin-sso') !== false) {
            return $tpl_output;
        }
        $pos = stripos($tpl_output, '</form>');
        if ($pos === false) {
            return $tpl_output;
        }
        $insertAt = $pos + strlen('</form>');
        return substr($tpl_output, 0, $insertAt) . "\n" . self::$injectHtml . substr($tpl_output, $insertAt);
    }

    private static function pullOAuthLoginFlash()
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            @session_start();
        }
        if (empty($_SESSION['mas_ah_admin_login_oauth_msg'])) {
            return '';
        }
        $msg = (string) $_SESSION['mas_ah_admin_login_oauth_msg'];
        unset($_SESSION['mas_ah_admin_login_oauth_msg']);
        return $msg;
    }
}
