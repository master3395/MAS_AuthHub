<?php
/**
 * Live AuthHub admin UI render probe (no secrets printed).
 * Bootstraps CMSMS, renders audit/sessions/providers/oauth templates, asserts UI contracts.
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');

$root = '/home/newstargeted.com/public_html';
if (!is_dir($root)) {
    fwrite(STDERR, "CMS root not found\n");
    exit(1);
}
chdir($root);
require_once $root . '/lib/include.php';

$out = array('ok' => 1, 'checks' => array());
$fail = 0;

function check(&$out, &$fail, $label, $cond)
{
    $out['checks'][$label] = $cond ? 1 : 0;
    if (!$cond) {
        $fail++;
        $out['ok'] = 0;
    }
}

$ops = ModuleOperations::get_instance();
$mod = $ops->get_module_instance('MAS_AuthHub', '', true);
check($out, $fail, 'module_loaded', $mod instanceof CMSModule);
check($out, $fail, 'version_1_0_21', $mod instanceof CMSModule && $mod->GetVersion() === '1.0.21');

if (!($mod instanceof CMSModule)) {
    echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), PHP_EOL;
    exit(1);
}

$db = CmsApp::get_instance()->GetDb();
$p = cms_db_prefix();
$dbVer = $db->GetOne('SELECT version FROM ' . $p . 'modules WHERE module_name = ?', array('MAS_AuthHub'));
check($out, $fail, 'db_matches_file', (string) $dbVer === '1.0.21');

$audit = Mas_Ah_Audit::queryAdmin($mod, '', 1, null);
check($out, $fail, 'audit_query_ok', !empty($audit['ok']));
check($out, $fail, 'audit_page_size_10', !empty($audit['ok']) && count($audit['rows']) <= 10 && count($audit['rows']) > 0);
check($out, $fail, 'audit_readable_time', !empty($audit['rows'][0]['created_display']) && strpos((string) $audit['rows'][0]['created_display'], '-') !== false);
check($out, $fail, 'audit_total_gt_10', !empty($audit['ok']) && (int) $audit['total'] > 10);
check($out, $fail, 'audit_pages_gt_1', !empty($audit['ok']) && (int) $audit['pages'] > 1);

$auditSearch = Mas_Ah_Audit::queryAdmin($mod, 'oauth.state_mismatch', 1, null);
check($out, $fail, 'audit_search_ok', !empty($auditSearch['ok']) && (int) $auditSearch['total'] > 0);
if (!empty($auditSearch['rows'][0]['event'])) {
    check($out, $fail, 'audit_search_match', strpos((string) $auditSearch['rows'][0]['event'], 'oauth') !== false);
}

$sess = Mas_Ah_Session::queryAdmin($mod, '', 1);
check($out, $fail, 'sessions_query_ok', !empty($sess['ok']));
check($out, $fail, 'sessions_have_rows', !empty($sess['ok']) && (int) $sess['total'] >= 1);
check($out, $fail, 'sessions_page_size_10', !empty($sess['ok']) && count($sess['rows']) <= 10);
if (!empty($sess['rows'][0])) {
    check($out, $fail, 'sessions_readable_expiry', !empty($sess['rows'][0]['expires_display']) && strpos((string) $sess['rows'][0]['expires_display'], '-') !== false);
    check($out, $fail, 'sessions_no_ip_hash_in_row', !array_key_exists('ip_hash', $sess['rows'][0]));
}

$tok = Mas_Ah_TokenStore::queryAdmin($mod, '', 1);
check($out, $fail, 'tokens_query_ok', !empty($tok['ok']));
check($out, $fail, 'tokens_have_rows', !empty($tok['ok']) && (int) $tok['total'] >= 1);
check($out, $fail, 'tokens_page_size_10', !empty($tok['ok']) && count($tok['rows']) <= 10);
if (!empty($tok['rows'][0])) {
    check($out, $fail, 'tokens_no_token_enc', !array_key_exists('token_enc', $tok['rows'][0]));
    check($out, $fail, 'tokens_type_label', !empty($tok['rows'][0]['type_label']));
}

$pager = Mas_Ah_AdminList::pagerHtml($mod, 'm1_', 'audit', 'audit_q', '', 'audit_page', 2, (int) $audit['total']);
check($out, $fail, 'pager_has_prev', strpos($pager, 'Previous') !== false);
check($out, $fail, 'pager_has_next', strpos($pager, 'Next') !== false);
check($out, $fail, 'pager_go_to_page', strpos($pager, 'Go to page') !== false);
check($out, $fail, 'pager_moduleinterface', strpos($pager, 'moduleinterface.php') !== false);
check($out, $fail, 'pager_not_admin_home', strpos($pager, '/admin/index.php?') === false);

$editUrl = $mod->create_url('m1_', 'defaultadmin', '', array('activetab' => 'providers', 'edit_provider' => 1));
$editUrl0 = $mod->create_url('m1_', 'defaultadmin', '0', array('activetab' => 'providers', 'edit_provider' => 1));
check($out, $fail, 'create_url_empty_return_moduleinterface', strpos($editUrl, 'moduleinterface.php') !== false);
check($out, $fail, 'create_url_zero_return_is_home_bug', strpos($editUrl0, 'index.php') !== false || strpos(html_entity_decode($editUrl0), 'index.php') !== false);

$providersTpl = file_get_contents(dirname(__DIR__) . '/templates/providers.tpl');
$oauthTpl = file_get_contents(dirname(__DIR__) . '/templates/oauth_clients.tpl');
$auditTpl = file_get_contents(dirname(__DIR__) . '/templates/audit.tpl');
$sessTpl = file_get_contents(dirname(__DIR__) . '/templates/sessions.tpl');
check($out, $fail, 'tpl_provider_dialog', strpos($providersTpl, 'mas-ah-provider-dialog') !== false);
check($out, $fail, 'tpl_provider_edit_button', strpos($providersTpl, 'mas-ah-edit-provider') !== false);
check($out, $fail, 'tpl_provider_no_edit_url', strpos($providersTpl, 'edit_url') === false);
check($out, $fail, 'tpl_redirect_rows_4', strpos($oauthTpl, 'rows="4"') !== false);
check($out, $fail, 'tpl_redirect_width_class', strpos($oauthTpl, 'mas-ah-redirect-uris') !== false);
check($out, $fail, 'tpl_audit_clear_confirm', strpos($auditTpl, 'audit_clear_confirm') !== false);
check($out, $fail, 'tpl_audit_readable', strpos($auditTpl, 'created_display') !== false);
check($out, $fail, 'tpl_sessions_pager', strpos($sessTpl, 'sess_pager_html') !== false);

$_SERVER['REQUEST_METHOD'] = 'GET';
check($out, $fail, 'clear_requires_post', Mas_Ah_AdminList::confirmedPost(array('confirm' => '1')) === false);
$_SERVER['REQUEST_METHOD'] = 'POST';
check($out, $fail, 'clear_requires_confirm_flag', Mas_Ah_AdminList::confirmedPost(array('clear_audit' => '1')) === false);
check($out, $fail, 'clear_accepts_confirm_post', Mas_Ah_AdminList::confirmedPost(array('confirm' => '1')) === true);

$out['counts'] = array(
    'audit_total' => isset($audit['total']) ? (int) $audit['total'] : 0,
    'audit_page1_rows' => isset($audit['rows']) ? count($audit['rows']) : 0,
    'sessions_total' => isset($sess['total']) ? (int) $sess['total'] : 0,
    'tokens_total' => isset($tok['total']) ? (int) $tok['total'] : 0,
);
$out['fail'] = $fail;

echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), PHP_EOL;
exit($fail > 0 ? 1 : 0);
