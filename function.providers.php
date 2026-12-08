<?php
if (!function_exists('cmsms')) {
    exit;
}
$drivers = Mas_Ah_DriverRegistry::listKeys();
$rows = Mas_Ah_DriverRegistry::listProviders($this, false);
if (isset($params['delete_provider']) && $this->CheckPermission(MAS_AuthHub::PERM_MANAGE)) {
    $pid = (int) $params['delete_provider'];
    $this->GetDb()->Execute('DELETE FROM ' . Mas_Ah_Tables::providers() . ' WHERE id = ?', array($pid));
    echo $this->ShowMessage('Provider deleted.');
    $rows = Mas_Ah_DriverRegistry::listProviders($this, false);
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
foreach ($rows as $idx => $row) {
    $cfg = Mas_Ah_ProviderScope::configOf($row);
    $rows[$idx]['login_scope'] = Mas_Ah_ProviderScope::of($row);
    $rows[$idx]['login_scope_label'] = Mas_Ah_ProviderScope::label($this, $rows[$idx]['login_scope']);
    $rows[$idx]['brand'] = Mas_Ah_ProviderBrand::key(
        (string) ($row['name'] ?? ''),
        (string) ($row['driver'] ?? ''),
        $cfg
    );
    $rows[$idx]['delete_url'] = $this->CreateLink(
        $id,
        'defaultadmin',
        $returnid,
        '',
        array('activetab' => 'providers', 'delete_provider' => (int) $row['id']),
        '',
        true
    );
    $rows[$idx]['edit_url'] = $this->CreateLink(
        $id,
        'defaultadmin',
        $returnid,
        '',
        array('activetab' => 'providers', 'edit_provider' => (int) $row['id']),
        '',
        true
    );
}
$smarty->assign('providers', $rows);
$formParams = array('activetab' => 'providers', 'submit_provider' => '1');
if ($editProvider) {
    $formParams['provider_id'] = (int) $editProvider['id'];
}
$smarty->assign('formstart', $this->CreateFormStart($id, 'defaultadmin', $returnid, 'post', '', false, '', $formParams));
$smarty->assign('formend', $this->CreateFormEnd());
$smarty->assign('provider_scope_help', $this->Lang('provider_scope_help'));
$smarty->assign('provider_admin_optin_help', $this->Lang('provider_admin_optin_help'));
echo $this->ProcessTemplate('providers.tpl');
