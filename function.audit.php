<?php
if (!function_exists('cmsms')) {
    exit;
}

if (!function_exists('mas_ah_csv_cell')) {
    /**
     * Stop spreadsheet apps from treating a cell as a formula.
     */
    function mas_ah_csv_cell($value)
    {
        $value = (string) $value;
        if ($value !== '' && preg_match('/^[=+\\-@]/', $value)) {
            return "'" . $value;
        }
        return $value;
    }
}

$state = Mas_Ah_AdminList::readState($params, 'audit');
$pendingClear = false;
if (isset($params['clear_audit'])) {
    if (Mas_Ah_AdminList::confirmedPost($params) && $this->CheckPermission(MAS_AuthHub::PERM_MANAGE)) {
        if (Mas_Ah_Audit::clearAll($this)) {
            echo $this->ShowMessage($this->Lang('audit_cleared'));
        } else {
            echo $this->ShowErrors($this->Lang('audit_clear_failed'));
        }
        $state['q'] = '';
        $state['page'] = 1;
    } else {
        $pendingClear = true;
    }
}

if (isset($params['export_audit']) && !isset($params['clear_audit']) && $this->CheckPermission(MAS_AuthHub::PERM_MANAGE)) {
    $pack = Mas_Ah_Audit::queryAdmin($this, $state['q'], 1, 5000);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=mas_authhub_audit.csv');
    header('Cache-Control: no-store');
    $out = fopen('php://output', 'w');
    if ($out === false) {
        echo $this->ShowErrors($this->Lang('audit_query_failed'));
        return;
    }
    fputcsv($out, array('id', 'created', 'created_local', 'event', 'severity', 'user_id', 'provider_id'));
    if (!empty($pack['rows']) && is_array($pack['rows'])) {
        foreach ($pack['rows'] as $r) {
            fputcsv($out, array(
                (int) $r['id'],
                (int) $r['created'],
                (string) $r['created_display'],
                mas_ah_csv_cell(isset($r['event']) ? $r['event'] : ''),
                mas_ah_csv_cell(isset($r['severity']) ? $r['severity'] : ''),
                (int) $r['user_id'],
                (int) $r['provider_id'],
            ));
        }
    }
    fclose($out);
    exit;
}

$pack = Mas_Ah_Audit::queryAdmin($this, $state['q'], $state['page'], null);
if (empty($pack['ok'])) {
    echo $this->ShowErrors($this->Lang('audit_query_failed'));
    $this->Audit(0, $this->GetName(), 'Audit log query failed');
}

$smarty->assign('mod', $this);
$smarty->assign('id', $id);
$smarty->assign('returnid', $returnid);
$smarty->assign('actionid', $actionid);
$smarty->assign('rows', isset($pack['rows']) && is_array($pack['rows']) ? $pack['rows'] : array());
$smarty->assign('audit_q', $state['q']);
$smarty->assign('audit_pending_clear', $pendingClear ? 1 : 0);
$smarty->assign('audit_search_start', $this->CreateFormStart($id, 'defaultadmin', '', 'post', '', false, '', array('activetab' => 'audit')));
$smarty->assign('audit_search_end', $this->CreateFormEnd());
$smarty->assign('audit_clear_start', $this->CreateFormStart($id, 'defaultadmin', '', 'post', '', false, '', array(
    'activetab' => 'audit',
    'clear_audit' => '1',
)));
$smarty->assign('audit_clear_end', $this->CreateFormEnd());
$smarty->assign('audit_confirm_start', $this->CreateFormStart($id, 'defaultadmin', '', 'post', '', false, '', array(
    'activetab' => 'audit',
    'clear_audit' => '1',
    'confirm' => '1',
)));
$smarty->assign('audit_confirm_end', $this->CreateFormEnd());
$smarty->assign('audit_cancel_url', Mas_Ah_AdminList::tabUrl($this, $id, 'audit'));
$exportParams = array('activetab' => 'audit', 'export_audit' => '1');
if ($state['q'] !== '') {
    $exportParams['audit_q'] = $state['q'];
}
$smarty->assign('export_url', $this->create_url($id, 'defaultadmin', '', $exportParams));
$smarty->assign('audit_pager_html', Mas_Ah_AdminList::pagerHtml(
    $this,
    $id,
    'audit',
    $state['q_key'],
    $state['q'],
    $state['page_key'],
    isset($pack['page']) ? (int) $pack['page'] : 1,
    isset($pack['total']) ? (int) $pack['total'] : 0
));
echo $this->ProcessTemplate('audit.tpl');
