<?php
/**
 * Live integration (no real Discord OAuth): JIT create, email-match offer, confirm/cancel, unlink.
 */
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
chdir('/home/newstargeted.com/public_html');
require 'lib/include.php';

$mod = cms_utils::get_module('MAS_AuthHub');
$mams = cms_utils::get_module('MAMS');
$provider = Mas_Ah_DriverRegistry::getProvider($mod, 1);
if (!$provider) {
    fwrite(STDERR, "no discord provider\n");
    exit(1);
}

$out = array('version' => $mod->GetVersion());
$subCreate = 'probe-create-' . bin2hex(random_bytes(6));
$profileCreate = array(
    'sub' => $subCreate,
    'email' => '',
    'name' => 'Probe Discord User',
    'username' => 'probe_discord_' . substr($subCreate, -6),
    'verified' => false,
);

$resolved = Mas_Ah_MamsProvisioner::resolveForLogin($mod, $provider, $profileCreate, $subCreate, '');
$out['create_status'] = $resolved['status'] ?? '';
$out['create_uid'] = (int) ($resolved['mams_uid'] ?? 0);

$createdOk = false;
if (($resolved['status'] ?? '') === 'created' && $out['create_uid'] > 0) {
    $loginOk = Mas_Ah_MamsProvisioner::finalizeMamsLogin($mod, $out['create_uid'], $provider, $subCreate);
    Mas_Ah_UserLink::upsert($mod, array(
        'provider_id' => (int) $provider['id'],
        'external_sub' => $subCreate,
        'mams_user_id' => $out['create_uid'],
        'email' => '',
        'attrs_json' => $profileCreate,
    ));
    $out['create_session'] = ($loginOk && (int) $mams->LoggedInId() === $out['create_uid']) ? 1 : 0;
    $createdOk = ($out['create_session'] === 1);

    // Unlink
    $un = Mas_Ah_UserLink::unlinkForMamsUser($mod, $out['create_uid'], (int) $provider['id']);
    $out['unlink_ok'] = $un ? 1 : 0;
    $left = Mas_Ah_UserLink::listForMamsUser($mod, $out['create_uid']);
    $out['unlink_cleared'] = (count($left) === 0) ? 1 : 0;
}

// Email-match offer against existing member email property.
$db = CmsApp::get_instance()->GetDb();
$p = cms_db_prefix();
$emailUid = 3; // kimskorgenes@newstargeted.com typically
$email = '';
if (is_callable(array($mams, 'GetUserPropertyFull'))) {
    $email = (string) $mams->GetUserPropertyFull('email', $emailUid, '');
}
if ($email === '') {
    // fallback username if it looks like email
    $uname = (string) $mams->GetUserName($emailUid);
    if (strpos($uname, '@') !== false) {
        $email = strtolower($uname);
    }
}
$out['match_email_uid'] = $emailUid;
$out['match_email_present'] = ($email !== '') ? 1 : 0;

$subMatch = 'probe-match-' . bin2hex(random_bytes(6));
$profileMatch = array(
    'sub' => $subMatch,
    'email' => $email,
    'name' => 'Probe Match',
    'username' => 'probe_match',
    'verified' => true,
);
$resolvedMatch = Mas_Ah_MamsProvisioner::resolveForLogin($mod, $provider, $profileMatch, $subMatch, $email);
$out['match_status'] = $resolvedMatch['status'] ?? '';
$out['match_uid'] = (int) ($resolvedMatch['email_match_uid'] ?? 0);

$mergeOffer = null;
if (($resolvedMatch['status'] ?? '') === 'email_match') {
    $mergeOffer = Mas_Ah_MamsMerge::storePending($mod, $provider, $profileMatch, (int) $resolvedMatch['email_match_uid']);
    $out['merge_token_len'] = strlen((string) ($mergeOffer['token'] ?? ''));
    $out['merge_url'] = (string) ($mergeOffer['confirm_url'] ?? '');
    // Render confirm page action indirectly via pending + template.
    $pending = Mas_Ah_MamsMerge::getPending();
    $out['pending_ok'] = is_array($pending) ? 1 : 0;

    // Cancel path (no silent link)
    $decl = Mas_Ah_MamsMerge::declinePending($mod, (string) $mergeOffer['token'], false);
    $out['cancel_type'] = (string) ($decl['type'] ?? '');
    $linkAfterCancel = Mas_Ah_UserLink::findByExternal($mod, (int) $provider['id'], $subMatch);
    $out['cancel_no_link'] = $linkAfterCancel ? 0 : 1;

    // Fresh offer then confirm
    $mergeOffer2 = Mas_Ah_MamsMerge::storePending($mod, $provider, $profileMatch, $emailUid);
    $conf = Mas_Ah_MamsMerge::confirmPending($mod, (string) $mergeOffer2['token']);
    $out['confirm_ok'] = !empty($conf['success']) ? 1 : 0;
    $out['confirm_logged'] = (int) $mams->LoggedInId();
    $linkAfter = Mas_Ah_UserLink::findByExternal($mod, (int) $provider['id'], $subMatch);
    $out['confirm_linked_uid'] = $linkAfter ? (int) ($linkAfter['mams_user_id'] ?? 0) : 0;

    // Cleanup test link
    if ($linkAfter) {
        Mas_Ah_UserLink::unlinkForMamsUser($mod, $emailUid, (int) $provider['id']);
    }
}

// No silent hijack: verified email match must not return created/linked without consent.
$out['no_silent_hijack'] = (($resolvedMatch['status'] ?? '') === 'email_match') ? 1 : 0;

// Cleanup JIT user if created (best-effort)
if ($out['create_uid'] > 0 && method_exists($mams, 'DeleteUserFull')) {
    try {
        $mams->DeleteUserFull($out['create_uid']);
        $out['create_user_deleted'] = 1;
    } catch (Throwable $e) {
        $out['create_user_deleted'] = 0;
    }
}

echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n";
$pass = !empty($createdOk)
    && !empty($out['unlink_ok'])
    && !empty($out['no_silent_hijack'])
    && !empty($out['cancel_no_link'])
    && !empty($out['confirm_ok'])
    && ((int) $out['confirm_linked_uid'] === $emailUid);
exit($pass ? 0 : 1);
