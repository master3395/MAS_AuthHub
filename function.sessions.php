<?php
if (!function_exists('cmsms')) {
    exit;
}

$backfillOk = true;
try {
    $backfillOk = Mas_Ah_TokenStore::backfillHubFromSessions($this);
} catch (Throwable $e) {
    $backfillOk = false;
} catch (Exception $e) {
    $backfillOk = false;
}
if (!$backfillOk) {
    $this->Audit(0, $this->GetName(), 'Hub token backfill failed');
}

$sess = Mas_Ah_AdminList::readState($params, 'sess');
$tok = Mas_Ah_AdminList::readState($params, 'tok');
$pendingRevokeSid = '';
$pendingRevokeToken = 0;

if (isset($params['revoke_sid']) && (string) $params['revoke_sid'] !== '') {
    $sid = preg_replace('/[^a-f0-9]/i', '', (string) $params['revoke_sid']);
    if (Mas_Ah_AdminList::confirmedPost($params) && $this->CheckPermission(MAS_AuthHub::PERM_MANAGE)) {
        Mas_Ah_Session::revoke($this, $sid);
        echo $this->ShowMessage($this->Lang('session_revoked'));
    } elseif ($sid !== '') {
        $pendingRevokeSid = $sid;
    }
}
if (isset($params['revoke_token'])) {
    $tokenId = (int) $params['revoke_token'];
    if ($tokenId > 0 && Mas_Ah_AdminList::confirmedPost($params) && $this->CheckPermission(MAS_AuthHub::PERM_MANAGE)) {
        Mas_Ah_TokenStore::revoke($this, $tokenId);
        echo $this->ShowMessage($this->Lang('token_revoked'));
    } elseif ($tokenId > 0) {
        $pendingRevokeToken = $tokenId;
    }
}

$sessions = Mas_Ah_Session::queryAdmin($this, $sess['q'], $sess['page']);
$tokens = Mas_Ah_TokenStore::queryAdmin($this, $tok['q'], $tok['page']);
if (empty($sessions['ok']) || empty($tokens['ok'])) {
    echo $this->ShowErrors($this->Lang('sessions_query_failed'));
    $this->Audit(0, $this->GetName(), 'Sessions or tokens query failed');
}

$sessKeep = array();
if ($tok['q'] !== '') {
    $sessKeep[$tok['q_key']] = $tok['q'];
}
if ($tok['page'] > 1) {
    $sessKeep[$tok['page_key']] = $tok['page'];
}
$tokKeep = array();
if ($sess['q'] !== '') {
    $tokKeep[$sess['q_key']] = $sess['q'];
}
if ($sess['page'] > 1) {
    $tokKeep[$sess['page_key']] = $sess['page'];
}

$smarty->assign('mod', $this);
$smarty->assign('id', $id);
$smarty->assign('returnid', $returnid);
$smarty->assign('actionid', $actionid);
$smarty->assign('sessions', isset($sessions['rows']) && is_array($sessions['rows']) ? $sessions['rows'] : array());
$smarty->assign('tokens', isset($tokens['rows']) && is_array($tokens['rows']) ? $tokens['rows'] : array());
$smarty->assign('sess_q', $sess['q']);
$smarty->assign('tok_q', $tok['q']);
$smarty->assign('pending_revoke_sid', $pendingRevokeSid);
$smarty->assign('pending_revoke_token', $pendingRevokeToken);
$smarty->assign('sess_search_start', $this->CreateFormStart($id, 'defaultadmin', '', 'post', '', false, '', array_merge(array('activetab' => 'sessions'), $sessKeep)));
$smarty->assign('sess_search_end', $this->CreateFormEnd());
$smarty->assign('tok_search_start', $this->CreateFormStart($id, 'defaultadmin', '', 'post', '', false, '', array_merge(array('activetab' => 'sessions'), $tokKeep)));
$smarty->assign('tok_search_end', $this->CreateFormEnd());
$smarty->assign('revoke_session_form_id', $id . 'moduleform_mas_ah_revoke_session');
$smarty->assign('revoke_token_form_id', $id . 'moduleform_mas_ah_revoke_token');
$smarty->assign('revoke_session_start', $this->CreateFormStart($id, 'defaultadmin', '', 'post', '', false, 'mas_ah_revoke_session', array('activetab' => 'sessions')));
$smarty->assign('revoke_session_end', $this->CreateFormEnd());
$smarty->assign('revoke_token_start', $this->CreateFormStart($id, 'defaultadmin', '', 'post', '', false, 'mas_ah_revoke_token', array('activetab' => 'sessions')));
$smarty->assign('revoke_token_end', $this->CreateFormEnd());
$smarty->assign('sessions_cancel_url', Mas_Ah_AdminList::tabUrl($this, $id, 'sessions'));
if ($pendingRevokeSid !== '') {
    $smarty->assign('revoke_sid_confirm_start', $this->CreateFormStart($id, 'defaultadmin', '', 'post', '', false, '', array(
        'activetab' => 'sessions',
        'revoke_sid' => $pendingRevokeSid,
        'confirm' => '1',
    )));
    $smarty->assign('revoke_sid_confirm_end', $this->CreateFormEnd());
}
if ($pendingRevokeToken > 0) {
    $smarty->assign('revoke_token_confirm_start', $this->CreateFormStart($id, 'defaultadmin', '', 'post', '', false, '', array(
        'activetab' => 'sessions',
        'revoke_token' => (string) $pendingRevokeToken,
        'confirm' => '1',
    )));
    $smarty->assign('revoke_token_confirm_end', $this->CreateFormEnd());
}
$smarty->assign('sess_pager_html', Mas_Ah_AdminList::pagerHtml(
    $this,
    $id,
    'sessions',
    $sess['q_key'],
    $sess['q'],
    $sess['page_key'],
    isset($sessions['page']) ? (int) $sessions['page'] : 1,
    isset($sessions['total']) ? (int) $sessions['total'] : 0,
    $sessKeep
));
$smarty->assign('tok_pager_html', Mas_Ah_AdminList::pagerHtml(
    $this,
    $id,
    'sessions',
    $tok['q_key'],
    $tok['q'],
    $tok['page_key'],
    isset($tokens['page']) ? (int) $tokens['page'] : 1,
    isset($tokens['total']) ? (int) $tokens['total'] : 0,
    $tokKeep
));
echo $this->ProcessTemplate('sessions.tpl');
