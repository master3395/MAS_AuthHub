<?php
/**
 * Render sanitized AuthHub admin tab HTML to /tmp for screenshots (no secrets).
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');

$root = '/home/newstargeted.com/public_html';
chdir($root);
require_once $root . '/lib/include.php';

$ops = ModuleOperations::get_instance();
$mod = $ops->get_module_instance('MAS_AuthHub', '', true);
if (!($mod instanceof CMSModule)) {
    fwrite(STDERR, "module missing\n");
    exit(1);
}

$id = 'm1_';
$actionid = $id;
$smarty = CmsApp::get_instance()->GetSmarty();
$dir = '/tmp/mas-ah-ui-shots';
if (!is_dir($dir)) {
    mkdir($dir, 0755, true);
}

$wrap = function ($title, $body) {
    $safe = preg_replace('/(__c=)[a-f0-9]+/i', '$1REDACTED', (string) $body);
    $safe = preg_replace('/(CMS_USER_KEY|userkey)[=:][^\s"&<]+/i', '$1=REDACTED', $safe);
    return '<!DOCTYPE html><html><head><meta charset="utf-8"><title>' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8')
        . '</title><style>body{font-family:Segoe UI,Arial,sans-serif;margin:1.5rem;background:#f8fafc;color:#0f172a}'
        . 'table.pagetable{border-collapse:collapse;width:100%;background:#fff}'
        . 'table.pagetable th,table.pagetable td{border:1px solid #cbd5e1;padding:.4rem .55rem;text-align:left}'
        . 'table.pagetable th{background:#1e293b;color:#fff}'
        . 'dialog{background:#fff;border:1px solid #cbd5e1;border-radius:8px;padding:1rem 1.25rem;width:min(42rem,96vw)}'
        . 'textarea.mas-ah-redirect-uris{display:block;width:100%!important;max-width:42rem;min-width:16rem;min-height:6.5em;box-sizing:border-box}'
        . '.pageoptions{margin:.75rem 0}'
        . 'button.mas-ah-textbtn{background:none;border:0;color:#1d4ed8;cursor:pointer;text-decoration:underline;font:inherit}</style></head><body><h1>'
        . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</h1>' . $safe . '</body></html>';
};

// Audit
$state = Mas_Ah_AdminList::readState(array(), 'audit');
$pack = Mas_Ah_Audit::queryAdmin($mod, $state['q'], $state['page'], null);
$smarty->assign('mod', $mod);
$smarty->assign('id', $id);
$smarty->assign('returnid', '');
$smarty->assign('actionid', $actionid);
$smarty->assign('rows', $pack['rows']);
$smarty->assign('audit_q', '');
$smarty->assign('audit_pending_clear', 0);
$smarty->assign('audit_search_start', $mod->CreateFormStart($id, 'defaultadmin', '', 'post', '', false, '', array('activetab' => 'audit')));
$smarty->assign('audit_search_end', $mod->CreateFormEnd());
$smarty->assign('audit_clear_start', $mod->CreateFormStart($id, 'defaultadmin', '', 'post', '', false, '', array('activetab' => 'audit', 'clear_audit' => '1')));
$smarty->assign('audit_clear_end', $mod->CreateFormEnd());
$smarty->assign('audit_confirm_start', '');
$smarty->assign('audit_confirm_end', '');
$smarty->assign('audit_cancel_url', Mas_Ah_AdminList::tabUrl($mod, $id, 'audit'));
$smarty->assign('export_url', $mod->create_url($id, 'defaultadmin', '', array('activetab' => 'audit', 'export_audit' => '1')));
$smarty->assign('audit_pager_html', Mas_Ah_AdminList::pagerHtml($mod, $id, 'audit', 'audit_q', '', 'audit_page', (int) $pack['page'], (int) $pack['total']));
$auditHtml = $mod->ProcessTemplate('audit.tpl');
file_put_contents($dir . '/audit.html', $wrap('Audit log', $auditHtml));

// Sessions / tokens
$sess = Mas_Ah_Session::queryAdmin($mod, '', 1);
$tok = Mas_Ah_TokenStore::queryAdmin($mod, '', 1);
$smarty->assign('sessions', $sess['rows']);
$smarty->assign('tokens', $tok['rows']);
$smarty->assign('sess_q', '');
$smarty->assign('tok_q', '');
$smarty->assign('pending_revoke_sid', '');
$smarty->assign('pending_revoke_token', 0);
$smarty->assign('sess_search_start', $mod->CreateFormStart($id, 'defaultadmin', '', 'post', '', false, '', array('activetab' => 'sessions')));
$smarty->assign('sess_search_end', $mod->CreateFormEnd());
$smarty->assign('tok_search_start', $mod->CreateFormStart($id, 'defaultadmin', '', 'post', '', false, '', array('activetab' => 'sessions')));
$smarty->assign('tok_search_end', $mod->CreateFormEnd());
$smarty->assign('revoke_session_form_id', $id . 'moduleform_mas_ah_revoke_session');
$smarty->assign('revoke_token_form_id', $id . 'moduleform_mas_ah_revoke_token');
$smarty->assign('revoke_session_start', $mod->CreateFormStart($id, 'defaultadmin', '', 'post', '', false, 'mas_ah_revoke_session', array('activetab' => 'sessions')));
$smarty->assign('revoke_session_end', $mod->CreateFormEnd());
$smarty->assign('revoke_token_start', $mod->CreateFormStart($id, 'defaultadmin', '', 'post', '', false, 'mas_ah_revoke_token', array('activetab' => 'sessions')));
$smarty->assign('revoke_token_end', $mod->CreateFormEnd());
$smarty->assign('sessions_cancel_url', Mas_Ah_AdminList::tabUrl($mod, $id, 'sessions'));
$smarty->assign('sess_pager_html', Mas_Ah_AdminList::pagerHtml($mod, $id, 'sessions', 'sess_q', '', 'sess_page', (int) $sess['page'], (int) $sess['total']));
$smarty->assign('tok_pager_html', Mas_Ah_AdminList::pagerHtml($mod, $id, 'sessions', 'tok_q', '', 'tok_page', (int) $tok['page'], (int) $tok['total']));
$sessHtml = $mod->ProcessTemplate('sessions.tpl');
file_put_contents($dir . '/sessions.html', $wrap('Sessions and tokens', $sessHtml));

// Providers
$rows = Mas_Ah_DriverRegistry::listProviders($mod, false);
$drivers = Mas_Ah_DriverRegistry::listKeys();
$presets = Mas_Ah_ProviderPresets::all();
$presetOptions = array('custom' => $mod->Lang('provider_preset_custom'));
foreach ($presets as $pkey => $pinfo) {
    $presetOptions[$pkey] = (string) $pinfo['label'];
}
$publicRows = array();
foreach ($rows as $idx => $row) {
    $cfg = Mas_Ah_ProviderScope::configOf($row);
    $rows[$idx]['login_scope'] = Mas_Ah_ProviderScope::of($row);
    $rows[$idx]['login_scope_label'] = Mas_Ah_ProviderScope::label($mod, $rows[$idx]['login_scope']);
    $rows[$idx]['brand'] = Mas_Ah_ProviderBrand::key((string) ($row['name'] ?? ''), (string) ($row['driver'] ?? ''), $cfg);
    $safe = array();
    foreach (array('preset', 'provider_key', 'client_id', 'authorize_url', 'token_url', 'userinfo_url', 'scope', 'token_auth', 'idp_sso_url', 'login_scope') as $key) {
        if (isset($cfg[$key]) && !is_array($cfg[$key])) {
            $safe[$key] = (string) $cfg[$key];
        }
    }
    // Redact client_id in screenshots
    if (isset($safe['client_id']) && $safe['client_id'] !== '') {
        $safe['client_id'] = 'REDACTED';
    }
    $publicRows[] = array(
        'id' => (int) $row['id'],
        'name' => (string) ($row['name'] ?? ''),
        'driver' => (string) ($row['driver'] ?? ''),
        'enabled' => !empty($row['enabled']) ? 1 : 0,
        'config' => $safe,
    );
}
$json = json_encode($publicRows, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
$smarty->assign('providers', $rows);
$smarty->assign('drivers', $drivers);
$smarty->assign('preset_options', $presetOptions);
$smarty->assign('scope_options', array(
    Mas_Ah_ProviderScope::OFF => Mas_Ah_ProviderScope::label($mod, Mas_Ah_ProviderScope::OFF),
    Mas_Ah_ProviderScope::ADMIN => Mas_Ah_ProviderScope::label($mod, Mas_Ah_ProviderScope::ADMIN),
    Mas_Ah_ProviderScope::FRONTEND => Mas_Ah_ProviderScope::label($mod, Mas_Ah_ProviderScope::FRONTEND),
    Mas_Ah_ProviderScope::BOTH => Mas_Ah_ProviderScope::label($mod, Mas_Ah_ProviderScope::BOTH),
));
$smarty->assign('edit_provider', null);
$smarty->assign('providers_json', $json === false ? '[]' : $json);
$smarty->assign('pending_delete', 0);
$smarty->assign('providers_cancel_url', Mas_Ah_AdminList::tabUrl($mod, $id, 'providers'));
$smarty->assign('delete_form_id', $id . 'moduleform_mas_ah_delete_provider');
$smarty->assign('formstart', $mod->CreateFormStart($id, 'defaultadmin', '', 'post', '', false, 'mas_ah_provider_edit', array('activetab' => 'providers', 'submit_provider' => '1')));
$smarty->assign('formend', $mod->CreateFormEnd());
$smarty->assign('delete_form_start', $mod->CreateFormStart($id, 'defaultadmin', '', 'post', '', false, 'mas_ah_delete_provider', array('activetab' => 'providers')));
$smarty->assign('delete_form_end', $mod->CreateFormEnd());
$smarty->assign('provider_scope_help', $mod->Lang('provider_scope_help'));
$smarty->assign('provider_admin_optin_help', $mod->Lang('provider_admin_optin_help'));
$provHtml = $mod->ProcessTemplate('providers.tpl');
file_put_contents($dir . '/providers.html', $wrap('Identity providers', $provHtml));

// OAuth clients
$clients = $mod->GetDb()->GetArray('SELECT id, client_id, name, enabled, created FROM ' . Mas_Ah_Tables::oauthClients() . ' ORDER BY id DESC');
$smarty->assign('clients', is_array($clients) ? $clients : array());
$smarty->assign('discovery_url', Mas_Ah_Config::moduleActionUrl($mod, 'oidc_discovery', array()));
$smarty->assign('formstart', $mod->CreateFormStart($id, 'defaultadmin', '', 'post', '', false, '', array('activetab' => 'oauth_clients')));
$smarty->assign('formend', $mod->CreateFormEnd());
$smarty->assign('oauth_client_name', $mod->CreateInputText($id, 'oauth_client_name', '', 40, 120));
$smarty->assign('oauth_client_id', $mod->CreateInputText($id, 'oauth_client_id', '', 40, 120));
$smarty->assign('oauth_client_secret', $mod->CreateInputPassword($id, 'oauth_client_secret', '', 40, 120));
$smarty->assign('oauth_scopes', $mod->CreateInputText($id, 'oauth_scopes', 'openid profile email', 40, 120));
$smarty->assign('submit_client', $mod->CreateInputSubmit($id, 'submit_oauth_client', $mod->Lang('oauth_client_add')));
$oauthHtml = $mod->ProcessTemplate('oauth_clients.tpl');
file_put_contents($dir . '/oauth.html', $wrap('OAuth clients', $oauthHtml));

$checks = array(
    'audit_readable_date' => (bool) preg_match('/\d{4}-\d{2}-\d{2}/', $auditHtml),
    'audit_pager' => strpos($auditHtml, 'Go to page') !== false,
    'audit_search' => strpos($auditHtml, 'audit_q') !== false,
    'audit_clear' => strpos($auditHtml, 'Clear audit log') !== false,
    'audit_ten_rows' => substr_count($auditHtml, '<tr>') >= 11,
    'sess_rows' => (bool) preg_match('/\d{4}-\d{2}-\d{2}/', $sessHtml) && strpos($sessHtml, 'Sessions') !== false,
    'tok_label' => strpos($sessHtml, 'SSO session') !== false,
    'provider_dialog' => strpos($provHtml, 'mas-ah-provider-dialog') !== false,
    'provider_edit_btn' => strpos($provHtml, 'mas-ah-edit-provider') !== false,
    'oauth_textarea' => strpos($oauthHtml, 'mas-ah-redirect-uris') !== false && strpos($oauthHtml, 'rows="4"') !== false,
);

$out = array('ok' => 1, 'dir' => $dir, 'checks' => array(), 'sizes' => array(), 'fail' => 0);
foreach ($checks as $k => $v) {
    $out['checks'][$k] = $v ? 1 : 0;
    if (!$v) {
        $out['fail']++;
        $out['ok'] = 0;
    }
}
foreach (array('audit', 'sessions', 'providers', 'oauth') as $n) {
    $out['sizes'][$n] = filesize($dir . '/' . $n . '.html');
}
echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), PHP_EOL;
exit($out['fail'] > 0 ? 1 : 0);
