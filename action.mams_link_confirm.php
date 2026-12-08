<?php
/**
 * Frontend consent page / handler for Discord email-match merge.
 */
if (!defined('CMS_VERSION')) {
    exit;
}
if (!headers_sent()) {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');
}

$token = isset($params['token']) ? (string) $params['token'] : '';
if ($token === '') {
    $raw = filter_input(INPUT_GET, 'token', FILTER_UNSAFE_RAW);
    if (is_string($raw) && $raw !== '') {
        $token = $raw;
    }
}
$decision = isset($params['decision']) ? (string) $params['decision'] : '';
if ($decision === '') {
    $rawDec = filter_input(INPUT_GET, 'decision', FILTER_UNSAFE_RAW);
    if (is_string($rawDec) && $rawDec !== '') {
        $decision = $rawDec;
    }
}
$decision = strtolower(trim($decision));

$redirectAfterMams = function () use ($params) {
    $config = cms_utils::get_config();
    $mams = cms_utils::get_module('MAMS');
    $dest = 'profile';
    if ($mams) {
        $pref = trim((string) $mams->GetPreference('pageid_login', 'profile'));
        if ($pref !== '') {
            $dest = $pref;
        }
    }
    if (!empty($params['redirect'])) {
        redirect((string) $params['redirect']);
        return;
    }
    $contentops = cmsms()->GetContentOperations();
    $pageId = $contentops->GetPageIDFromAlias($dest);
    if ($pageId) {
        redirect_to_alias($dest);
        return;
    }
    redirect(rtrim((string) $config['root_url'], '/') . '/' . ltrim($dest, '/'));
};

if ($decision === 'confirm') {
    $result = Mas_Ah_MamsMerge::confirmPending($this, $token);
    if (!empty($result['success'])) {
        $redirectAfterMams();
        return;
    }
    $msg = $this->Lang('error_generic');
    if (!empty($result['error']) && $result['error'] === 'already_linked_other') {
        $msg = $this->Lang('error_already_linked_other');
    } elseif (!empty($result['error']) && ($result['error'] === 'merge_expired' || $result['error'] === 'merge_token_mismatch')) {
        $msg = $this->Lang('error_merge_expired');
    }
    echo '<p>' . cms_htmlentities($msg) . '</p>';
    return;
}

if ($decision === 'create' || $decision === 'cancel') {
    $createSeparate = ($decision === 'create');
    $result = Mas_Ah_MamsMerge::declinePending($this, $token, $createSeparate);
    if (!empty($result['success']) && ($result['type'] ?? '') === 'mams') {
        $redirectAfterMams();
        return;
    }
    if (!empty($result['success'])) {
        $loginUrl = '';
        $mams = cms_utils::get_module('MAMS');
        if ($mams) {
            $loginPref = trim((string) $mams->GetPreference('pageid_login', 'login'));
            if ($loginPref !== '') {
                $loginUrl = $loginPref;
            }
        }
        if ($loginUrl !== '') {
            $contentops = cmsms()->GetContentOperations();
            if ($contentops->GetPageIDFromAlias($loginUrl)) {
                redirect_to_alias($loginUrl);
                return;
            }
        }
        echo '<p>' . cms_htmlentities($this->Lang('mams_merge_cancelled_msg')) . '</p>';
        return;
    }
    echo '<p>' . cms_htmlentities($this->Lang('error_generic')) . '</p>';
    return;
}

$pending = Mas_Ah_MamsMerge::getPending();
if (!$pending || $token === '' || !hash_equals((string) ($pending['token'] ?? ''), $token)) {
    echo '<p>' . cms_htmlentities($this->Lang('error_merge_expired')) . '</p>';
    return;
}

$providerName = '';
$provider = Mas_Ah_DriverRegistry::getProvider($this, (int) ($pending['provider_id'] ?? 0));
if ($provider) {
    $providerName = (string) ($provider['name'] ?? '');
}

$smarty = cms_utils::get_smarty();
$smarty->assign('mod', $this);
$smarty->assign('mas_ah_merge_email', (string) ($pending['email'] ?? ''));
$smarty->assign('mas_ah_merge_provider', $providerName);
$smarty->assign('mas_ah_confirm_url', Mas_Ah_Config::moduleActionUrl($this, 'mams_link_confirm', array(
    'token' => $token,
    'decision' => 'confirm',
)));
$smarty->assign('mas_ah_create_url', Mas_Ah_Config::moduleActionUrl($this, 'mams_link_confirm', array(
    'token' => $token,
    'decision' => 'create',
)));
$smarty->assign('mas_ah_cancel_url', Mas_Ah_Config::moduleActionUrl($this, 'mams_link_confirm', array(
    'token' => $token,
    'decision' => 'cancel',
)));
echo $this->ProcessTemplate('mams_merge_confirm.tpl');
