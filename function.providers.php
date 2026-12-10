<?php
if (!function_exists('cmsms')) {
    exit;
}
$drivers = Mas_Ah_DriverRegistry::listKeys();
$rows = Mas_Ah_DriverRegistry::listProviders($this, false);
$pendingDelete = 0;
if (isset($params['delete_provider']) && (int) $params['delete_provider'] > 0 && $this->CheckPermission(MAS_AuthHub::PERM_MANAGE)) {
    $pid = (int) $params['delete_provider'];
    if (Mas_Ah_AdminList::confirmedPost($params)) {
        $this->GetDb()->Execute('DELETE FROM ' . Mas_Ah_Tables::providers() . ' WHERE id = ?', array($pid));
        echo $this->ShowMessage($this->Lang('provider_deleted'));
        $rows = Mas_Ah_DriverRegistry::listProviders($this, false);
    } else {
        $pendingDelete = $pid;
    }
}
if (isset($params['submit_provider']) && $this->CheckPermission(MAS_AuthHub::PERM_MANAGE)) {
    $presetKey = strtolower(trim((string) ($params['preset'] ?? '')));
    if ($presetKey === 'x') {
        $presetKey = 'twitter';
    }
    $cfg = array(
        'provider_key' => preg_replace('/[^a-z0-9_\-]/i', '', (string) ($params['provider_key'] ?? 'p' . time())),
        'client_id' => trim((string) ($params['client_id'] ?? '')),
        'authorize_url' => trim((string) ($params['authorize_url'] ?? '')),
        'token_url' => trim((string) ($params['token_url'] ?? '')),
        'userinfo_url' => trim((string) ($params['userinfo_url'] ?? '')),
        'scope' => trim((string) ($params['scope'] ?? 'openid profile email')),
        'idp_entity_id' => trim((string) ($params['idp_entity_id'] ?? '')),
        'idp_sso_url' => trim((string) ($params['idp_sso_url'] ?? '')),
        'mams_connecting_property' => trim((string) ($params['mams_connecting_property'] ?? '')),
        'login_scope' => Mas_Ah_ProviderScope::normalize($params['login_scope'] ?? Mas_Ah_ProviderScope::BOTH),
        'token_auth' => strtolower(trim((string) ($params['token_auth'] ?? 'body'))) === 'basic' ? 'basic' : 'body',
    );
    if ($presetKey !== '' && $presetKey !== 'custom') {
        $cfg = Mas_Ah_ProviderPresets::applyToConfig($cfg, $presetKey, false);
        $cfg['preset'] = $presetKey;
        $cfg['brand'] = (string) (($cfg['brand'] ?? $presetKey));
        if ($cfg['provider_key'] === '' || preg_match('/^p\d+$/', $cfg['provider_key'])) {
            $cfg['provider_key'] = $presetKey;
        }
    }
    $secret = trim((string) ($params['client_secret'] ?? ''));
    if ($secret !== '') {
        $this->SetPreference('mas_ah_secret_' . $cfg['provider_key'] . '_client_secret', Mas_Ah_Crypto::encryptPref($this, $secret));
    }
    $driver = (string) ($params['driver'] ?? 'oauth2');
    $name = trim((string) ($params['name'] ?? 'Provider'));
    if ($presetKey !== '' && $presetKey !== 'custom') {
        $preset = Mas_Ah_ProviderPresets::get($presetKey);
        if ($preset) {
            if ($name === '' || strtolower($name) === 'provider') {
                $name = (string) $preset['label'];
            }
            if (empty($params['driver'])) {
                $driver = (string) $preset['driver'];
            }
        }
    }
    $now = time();
    $db = $this->GetDb();
    $editId = (int) ($params['provider_id'] ?? 0);
    if ($editId > 0) {
        $db->Execute(
            'UPDATE ' . Mas_Ah_Tables::providers() . ' SET driver=?, name=?, enabled=?, config_json=?, sort_order=?, updated=? WHERE id=?',
            array(
                $driver,
                $name,
                !empty($params['enabled']) ? 1 : 0,
                json_encode($cfg, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                (int) ($params['sort_order'] ?? 0),
                $now,
                $editId,
            )
        );
    } else {
        $db->Execute(
            'INSERT INTO ' . Mas_Ah_Tables::providers() . ' (driver,name,enabled,config_json,sort_order,created,updated) VALUES (?,?,?,?,?,?,?)',
            array(
                $driver,
                $name,
                !empty($params['enabled']) ? 1 : 0,
                json_encode($cfg, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                (int) ($params['sort_order'] ?? 0),
                $now,
                $now,
            )
        );
    }
    echo $this->ShowMessage($this->Lang('prefsupdated'));
    $rows = Mas_Ah_DriverRegistry::listProviders($this, false);
}
$smarty->assign('mod', $this);
$smarty->assign('id', $id);
$smarty->assign('returnid', $returnid);
$smarty->assign('actionid', $actionid);
$smarty->assign('drivers', $drivers);
$presets = Mas_Ah_ProviderPresets::all();
$presetOptions = array('custom' => $this->Lang('provider_preset_custom'));
foreach ($presets as $pkey => $pinfo) {
    $presetOptions[$pkey] = (string) $pinfo['label'];
}
$smarty->assign('preset_options', $presetOptions);
$smarty->assign('scope_options', array(
    Mas_Ah_ProviderScope::OFF => Mas_Ah_ProviderScope::label($this, Mas_Ah_ProviderScope::OFF),
    Mas_Ah_ProviderScope::ADMIN => Mas_Ah_ProviderScope::label($this, Mas_Ah_ProviderScope::ADMIN),
    Mas_Ah_ProviderScope::FRONTEND => Mas_Ah_ProviderScope::label($this, Mas_Ah_ProviderScope::FRONTEND),
    Mas_Ah_ProviderScope::BOTH => Mas_Ah_ProviderScope::label($this, Mas_Ah_ProviderScope::BOTH),
));
$editProvider = null;
$editId = (int) ($params['edit_provider'] ?? 0);
if ($editId > 0) {
    $editProvider = Mas_Ah_DriverRegistry::getProvider($this, $editId);
}
$smarty->assign('edit_provider', $editProvider);
$keepCfg = array('preset', 'provider_key', 'client_id', 'authorize_url', 'token_url', 'userinfo_url', 'scope', 'token_auth', 'idp_sso_url', 'idp_entity_id', 'login_scope');
$publicRows = array();
foreach ($rows as $idx => $row) {
    $cfg = Mas_Ah_ProviderScope::configOf($row);
    $rows[$idx]['login_scope'] = Mas_Ah_ProviderScope::of($row);
    $rows[$idx]['login_scope_label'] = Mas_Ah_ProviderScope::label($this, $rows[$idx]['login_scope']);
    $rows[$idx]['brand'] = Mas_Ah_ProviderBrand::key(
        (string) ($row['name'] ?? ''),
        (string) ($row['driver'] ?? ''),
        $cfg
    );
    $safe = array();
    foreach ($keepCfg as $key) {
        if (isset($cfg[$key]) && !is_array($cfg[$key])) {
            $safe[$key] = (string) $cfg[$key];
        }
    }
    $pkey = isset($cfg['provider_key']) ? (string) $cfg['provider_key'] : strtolower((string) ($row['name'] ?? ''));
    $hasSecret = (string) Mas_Ah_Config::getProviderSecret($this, $pkey, 'client_secret') !== '';
    $publicRows[] = array(
        'id' => (int) $row['id'],
        'name' => (string) ($row['name'] ?? ''),
        'driver' => (string) ($row['driver'] ?? ''),
        'enabled' => !empty($row['enabled']) ? 1 : 0,
        'has_client_secret' => $hasSecret ? 1 : 0,
        'config' => $safe,
    );
}
$flags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE;
$json = json_encode($publicRows, $flags);
$smarty->assign('providers_json', $json === false ? '[]' : $json);
$smarty->assign('providers', $rows);
$smarty->assign('pending_delete', $pendingDelete);
$smarty->assign('providers_cancel_url', Mas_Ah_AdminList::tabUrl($this, $id, 'providers'));
$smarty->assign('delete_form_id', $id . 'moduleform_mas_ah_delete_provider');
$formParams = array('activetab' => 'providers', 'submit_provider' => '1');
$smarty->assign('formstart', $this->CreateFormStart($id, 'defaultadmin', '', 'post', '', false, 'mas_ah_provider_edit', $formParams));
$smarty->assign('formend', $this->CreateFormEnd());
$smarty->assign('delete_form_start', $this->CreateFormStart($id, 'defaultadmin', '', 'post', '', false, 'mas_ah_delete_provider', array('activetab' => 'providers')));
$smarty->assign('delete_form_end', $this->CreateFormEnd());
if ($pendingDelete > 0) {
    $smarty->assign('delete_confirm_start', $this->CreateFormStart($id, 'defaultadmin', '', 'post', '', false, 'mas_ah_delete_confirm', array(
        'activetab' => 'providers',
        'delete_provider' => (string) $pendingDelete,
        'confirm' => '1',
    )));
    $smarty->assign('delete_confirm_end', $this->CreateFormEnd());
}
$smarty->assign('provider_scope_help', $this->Lang('provider_scope_help'));
$smarty->assign('provider_admin_optin_help', $this->Lang('provider_admin_optin_help'));
echo $this->ProcessTemplate('providers.tpl');
