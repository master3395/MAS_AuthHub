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
        $providers = self::enabledFederatedProviders($mod);
        if (count($providers) < 1) {
            return $payload;
        }
        // Discord admin SSO is per-user opt-in (My Account → Security). Until at least
        // one active admin enables it, do not offer Discord on /admin/login.php.
        if (!Mas_Ah_Policy::anyAdminDiscordEnabled()) {
            self::$injectHtml = self::renderDisabledDiscordHtml($mod);
            if (self::$injectHtml !== '') {
                self::registerSmartyFilter();
            }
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
        if (self::$injectHtml !== '') {
            self::registerSmartyFilter();
        }
        return $payload;
    }

    /**
     * Disabled Discord notice when global admin SSO is on but no admin opted in.
     */
    private static function renderDisabledDiscordHtml(CMSModule $mod)
    {
        $heading = cms_htmlentities($mod->Lang('sso_login_with'));
        $msg = cms_htmlentities($mod->Lang('admin_discord_opt_in_required'));
        return '<div class="mas-authhub-admin-sso mas-authhub-admin-sso--disabled" role="note" aria-label="'
            . $heading . '"'
            . ' style="margin:1em 0;padding:1em;border:1px solid #ccc;border-radius:6px;background:rgba(0,0,0,.03);opacity:.9;">'
            . '<p class="mas-authhub-sso-heading"><strong>' . $heading . '</strong></p>'
            . '<p class="mas-authhub-sso-disabled-msg" style="margin:0.5em 0 0;">' . $msg . '</p>'
            . '</div>';
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    private static function enabledFederatedProviders(CMSModule $mod)
    {
        $out = array();
        $rows = Mas_Ah_DriverRegistry::listProviders($mod, true);
        foreach ($rows as $row) {
            $driver = strtolower((string) ($row['driver'] ?? ''));
            if ($driver === 'webauthn') {
                continue;
            }
            $out[] = $row;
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
     * Brand key for SSO button styling (discord, oauth2, oidc, saml, ...).
     *
     * @param string $name
     * @param string $driver
     * @return string
     */
    public static function providerBrandKey($name, $driver = '')
    {
        $slug = strtolower(preg_replace('/[^a-z0-9]+/i', '', (string) $name));
        if ($slug !== '' && strpos($slug, 'discord') !== false) {
            return 'discord';
        }
        $driver = strtolower(trim((string) $driver));
        if ($driver === 'discord') {
            return 'discord';
        }
        return $driver !== '' ? preg_replace('/[^a-z0-9_-]/i', '', $driver) : 'sso';
    }

    /**
     * Official-style Discord Clyde mark (inline SVG, currentColor fill).
     *
     * @return string
     */
    public static function svgDiscordClyde()
    {
        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 127.14 96.36" aria-hidden="true" focusable="false">'
            . '<path d="M107.7 8.07A105.15 105.15 0 0 0 81.47 0a72.06 72.06 0 0 0-3.36 6.83 98.68 98.68 0 0 0-29.11 0A72.37 72.37 0 0 0 45.64 0 105.89 105.89 0 0 0 19.39 8.09C2.79 32.65-1.71 56.6.54 80.21a105.73 105.73 0 0 0 32.17 16.15 77.7 77.7 0 0 0 6.89-11.11 68.42 68.42 0 0 1-10.85-5.18c.91-.66 1.8-1.35 2.66-2a75.57 75.57 0 0 0 64.32 0c.87.71 1.76 1.39 2.66 2a68.68 68.68 0 0 1-10.87 5.19 77 77 0 0 0 6.89 11.1 105.25 105.25 0 0 0 32.19-16.14c2.64-27.38-4.51-51.09-18.87-72.18ZM42.45 65.69c-6.23 0-11.37-5.66-11.37-12.61s5-12.58 11.37-12.58 11.47 5.67 11.37 12.58c.01 6.95-5.04 12.61-11.37 12.61Zm42.24 0c-6.23 0-11.37-5.66-11.37-12.61s5-12.58 11.37-12.58 11.47 5.67 11.37 12.58c0 6.95-5.04 12.61-11.37 12.61Z"/>'
            . '</svg>';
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
            $items[] = array(
                'id' => $pid,
                'name' => $name,
                'driver' => $driver,
                'brand' => self::providerBrandKey($name, $driver),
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
        $html .= '<p class="mas-authhub-sso-heading"><strong>' . $heading . '</strong></p>';
        $html .= '<ul style="list-style:none;padding:0;margin:0;">';
        foreach ($items as $pr) {
            $brand = isset($pr['brand']) ? (string) $pr['brand'] : self::providerBrandKey(
                isset($pr['name']) ? $pr['name'] : '',
                isset($pr['driver']) ? $pr['driver'] : ''
            );
            $isDiscord = ($brand === 'discord');
            $class = 'mas-authhub-sso-btn' . ($isDiscord ? ' mas-authhub-sso-btn--discord' : '');
            $style = $isDiscord
                ? 'display:inline-flex;align-items:center;justify-content:center;gap:.55rem;min-height:2.5rem;padding:.45rem 1rem;border-radius:4px;border:1px solid #5865F2;background:#5865F2;color:#fff;font-weight:600;text-decoration:none;'
                : 'display:inline-flex;align-items:center;justify-content:center;gap:.55rem;min-height:2.5rem;padding:.45rem 1rem;border-radius:4px;border:1px solid #838282;background:#838282;color:#fff;font-weight:600;text-decoration:none;';
            $html .= '<li style="margin:0.5em 0;"><a class="' . cms_htmlentities($class) . '" href="'
                . cms_htmlentities($pr['url']) . '" style="' . $style . '"'
                . ($isDiscord ? ' data-provider="discord"' : '') . '>';
            if ($isDiscord) {
                $html .= '<span class="mas-authhub-sso-btn__icon" aria-hidden="true" style="display:inline-flex;width:1.25rem;height:1.25rem;">'
                    . str_replace('<svg ', '<svg style="display:block;width:100%;height:100%;fill:currentColor;" ', self::svgDiscordClyde())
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
}
