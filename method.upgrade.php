<?php
if (!defined('CMS_VERSION')) {
    exit;
}

$old = isset($oldversion) ? $oldversion : '0';
if (version_compare($old, '1.0.0', '<')) {
    if (cms_utils::module_available('MAMS')) {
        Mas_Ah_MamsEvents::register($this);
    }
    if (cms_utils::module_available('MAMSRegistration')) {
        Mas_Ah_MamsRegistration::register($this);
    }
}

if (version_compare($old, '1.0.9', '<')) {
    require_once dirname(__FILE__) . '/lib/mas_ah_tables.php';
    $db = $this->GetDb();
    $tables = array(
        Mas_Ah_Tables::providers(),
        Mas_Ah_Tables::userLinks(),
        Mas_Ah_Tables::sessions(),
        Mas_Ah_Tables::tokens(),
        Mas_Ah_Tables::oauthClients(),
        Mas_Ah_Tables::oauthAuthCodes(),
        Mas_Ah_Tables::webauthnCredentials(),
        Mas_Ah_Tables::auditLog(),
    );
    foreach ($tables as $table) {
        $sql = 'ALTER TABLE ' . $table . ' MODIFY id INT NOT NULL AUTO_INCREMENT';
        $ok = $db->Execute($sql);
        if ($ok === false) {
            audit(
                0,
                $this->GetName(),
                'Upgrade 1.0.9 AUTO_INCREMENT failed for ' . $table . ': ' . (string) $db->ErrorMsg()
            );
        }
    }
    if ($this->GetPreference('mas_ah_admin_sso_mode', '') === '') {
        $this->SetPreference('mas_ah_admin_sso_mode', 'buttons');
    }
    if ($this->GetPreference('mas_ah_admin_sso_default_provider', '') === '') {
        $this->SetPreference('mas_ah_admin_sso_default_provider', '0');
    }
}

if (version_compare($old, '1.0.10', '<')) {
    if ($this->GetPreference('mas_ah_mams_jit_create', '') === '') {
        $this->SetPreference('mas_ah_mams_jit_create', '1');
    }
    if (trim((string) $this->GetPreference('mas_ah_mams_default_groups', '')) === '') {
        $this->SetPreference('mas_ah_mams_default_groups', '1');
    }
    if (trim((string) $this->GetPreference('mas_ah_default_connecting_property', '')) === '') {
        $this->SetPreference('mas_ah_default_connecting_property', 'authhub_sub');
    }
}

// 1.0.11: admin reassign UI / API only (no schema change).
// 1.0.12: MAMS Users list login-method icons API (no schema change).
// 1.0.13: email/password badge uses envelope SVG instead of padlock (no schema change).
// 1.0.14: admin Discord SSO branding / blurple button inject (no schema change).
// 1.0.15: admin Discord SSO redirect stays under /admin/ (signed OAuth state; no schema change).
// 1.0.16: Discord admin SSO sets legacy LoginPost globals (IPLock2) and MFA LoginVerified;
//         re-enable prompt=none for seamless already-authorized Discord (signed-state safe).
// 1.0.17: Discord admin SSO is per-user opt-in (cms_userprefs admin_discord_login, default off)
//         via My Account → Security; login page hides Discord until opted in; audit uses Discord method.
// 1.0.18: Pre-detect Magal admin MFA factors before Core::LoginVerified so Magal's
//         redirect+exit does not skip AuthHub admin.sso_mfa_required audit / clean redirect_mfa.
// 1.0.19: Frontend Discord create (JIT) + opt-in connect (mams_link) + explicit email-match merge.
// 1.0.22: all admin SSO providers require the per-user My Account SSO opt-in (no schema change).
// 1.0.23: per-provider admin Connect (admin_link) + login buttons only for connected providers.
// Important: after copying newer module files, run ModuleOperations::UpgradeModule('MAS_AuthHub')
// (or Extensions > Modules upgrade). CMSMS will not load the module while DB version lags,
// so Core::LoginAttempted hooks never register and the admin Discord button disappears.

if (version_compare($old, '1.0.20', '<')) {
    // Ensure existing providers have login_scope (default both) and known brand/preset hints.
    try {
        $db = $this->GetDb();
        $rows = $db->GetArray('SELECT id, name, driver, config_json FROM ' . Mas_Ah_Tables::providers());
        if (is_array($rows)) {
            foreach ($rows as $row) {
                $cfg = json_decode((string) ($row['config_json'] ?? '{}'), true);
                if (!is_array($cfg)) {
                    $cfg = array();
                }
                $changed = false;
                if (!isset($cfg['login_scope']) || $cfg['login_scope'] === '') {
                    $cfg['login_scope'] = 'both';
                    $changed = true;
                }
                $brand = Mas_Ah_ProviderBrand::key(
                    (string) ($row['name'] ?? ''),
                    (string) ($row['driver'] ?? ''),
                    $cfg
                );
                if (!isset($cfg['brand']) || $cfg['brand'] === '') {
                    $cfg['brand'] = $brand;
                    $changed = true;
                }
                if ((!isset($cfg['preset']) || $cfg['preset'] === '')
                    && in_array($brand, array('discord', 'facebook', 'google', 'roblox', 'twitter'), true)
                ) {
                    $cfg['preset'] = $brand;
                    $changed = true;
                }
                if ($brand === 'twitter' && (!isset($cfg['token_auth']) || $cfg['token_auth'] === '')) {
                    $cfg['token_auth'] = 'basic';
                    $changed = true;
                }
                if ($changed) {
                    $db->Execute(
                        'UPDATE ' . Mas_Ah_Tables::providers() . ' SET config_json = ?, updated = ? WHERE id = ?',
                        array(
                            json_encode($cfg, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                            time(),
                            (int) $row['id'],
                        )
                    );
                }
            }
        }
    } catch (Throwable $e) {
        audit(0, $this->GetName(), 'Upgrade 1.0.20 provider scope migrate: ' . $e->getMessage());
    } catch (Exception $e) {
        audit(0, $this->GetName(), 'Upgrade 1.0.20 provider scope migrate: ' . $e->getMessage());
    }
}

if (version_compare($old, '1.0.26', '<')) {
    try {
        Mas_Ah_MamsProfile::healProfileHubTabs($this);
    } catch (Throwable $e) {
        audit(0, $this->GetName(), 'Upgrade 1.0.26 profile security tab: ' . $e->getMessage());
    } catch (Exception $e) {
        audit(0, $this->GetName(), 'Upgrade 1.0.26 profile security tab: ' . $e->getMessage());
    }
}

if (version_compare($old, '1.0.25', '<')) {
    // Connected chip identity labels + attrs merge on link upsert (no schema change).
}

if (version_compare($old, '1.0.24', '<')) {
    // Facebook Login: classic client-secret flow (disable PKCE on stored facebook rows).
    try {
        $db = $this->GetDb();
        $rows = $db->GetArray('SELECT id, name, driver, config_json FROM ' . Mas_Ah_Tables::providers());
        if (is_array($rows)) {
            foreach ($rows as $row) {
                $cfg = json_decode((string) ($row['config_json'] ?? '{}'), true);
                if (!is_array($cfg)) {
                    $cfg = array();
                }
                $brand = Mas_Ah_ProviderBrand::key(
                    (string) ($row['name'] ?? ''),
                    (string) ($row['driver'] ?? ''),
                    $cfg
                );
                if ($brand !== 'facebook') {
                    continue;
                }
                if (array_key_exists('use_pkce', $cfg) && empty($cfg['use_pkce'])) {
                    continue;
                }
                $cfg['use_pkce'] = false;
                $db->Execute(
                    'UPDATE ' . Mas_Ah_Tables::providers() . ' SET config_json = ?, updated = ? WHERE id = ?',
                    array(
                        json_encode($cfg, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                        time(),
                        (int) $row['id'],
                    )
                );
            }
        }
    } catch (Throwable $e) {
        audit(0, $this->GetName(), 'Upgrade 1.0.24 facebook pkce: ' . $e->getMessage());
    } catch (Exception $e) {
        audit(0, $this->GetName(), 'Upgrade 1.0.24 facebook pkce: ' . $e->getMessage());
    }
}

if (version_compare($old, '1.0.21', '<')) {
    // Admin lists, readable times, and hub-session token metadata (no access/refresh secrets).
    try {
        if (!Mas_Ah_TokenStore::backfillHubFromSessions($this)) {
            audit(0, $this->GetName(), 'Upgrade 1.0.21 hub token backfill failed');
        }
    } catch (Throwable $e) {
        audit(0, $this->GetName(), 'Upgrade 1.0.21 hub token backfill failed');
    } catch (Exception $e) {
        audit(0, $this->GetName(), 'Upgrade 1.0.21 hub token backfill failed');
    }
}

require_once dirname(__FILE__) . '/lib/mas_common_loader.php';
mas_require_mas_admin_ui();
Mas_Admin_Ui::ensureIconGif($this);
Mas_Admin_Ui::ensureBanner($this);
Mas_Admin_Ui::ensureForgeAssets($this);
$this->Audit(0, $this->Lang('friendlyname'), $this->Lang('upgraded', $this->GetVersion()));
