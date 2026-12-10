<?php
/**
 * Frontend profile Security tab: change MAMS member password (outside Settings form).
 */
if (!defined('CMS_VERSION')) {
    exit;
}

final class Mas_Ah_MamsPassword
{
    /**
     * Whether this member may set or change a local password from the profile Security tab.
     */
    public static function allowsPasswordChange(CMSModule $mod, $mamsUid)
    {
        $mamsUid = (int) $mamsUid;
        if ($mamsUid < 1) {
            return false;
        }
        $mams = cms_utils::get_module('MAMS');
        if (!$mams) {
            return false;
        }
        $mode = trim((string) $mams->GetUserPropertyFull('authhub_auth_mode', $mamsUid));
        if ($mode === 'password_disabled') {
            return false;
        }
        return true;
    }

    /**
     * @return string HTML
     */
    public static function renderPanel(CMSModule $mod, $actionId, $returnid)
    {
        $mams = cms_utils::get_module('MAMS');
        if (!$mams || (int) $mams->LoggedInId() < 1) {
            return '';
        }
        $uid = (int) $mams->LoggedInId();
        if (!self::allowsPasswordChange($mod, $uid)) {
            return '';
        }
        $smarty = cms_utils::get_smarty();
        if (!$smarty) {
            return '';
        }
        $result = $mams->GetUserInfo($uid);
        $forceNew = false;
        if (is_array($result) && !empty($result[0]) && is_array($result[1])) {
            $forceNew = !empty($result[1]['force_newpw']);
        }
        $pwLen = (int) $mams->GetPreference('passwordfldlength', 20);
        $pwMax = (int) $mams->GetPreference('max_passwordlength', 40);
        $msg = '';
        if (session_status() !== PHP_SESSION_ACTIVE) {
            @session_start();
        }
        if (!empty($_SESSION['mas_ah_mams_password_msg'])) {
            $msg = (string) $_SESSION['mas_ah_mams_password_msg'];
            unset($_SESSION['mas_ah_mams_password_msg']);
        }
        $pwErr = '';
        if (!empty($_SESSION['mas_ah_mams_password_error'])) {
            $pwErr = (string) $_SESSION['mas_ah_mams_password_error'];
            unset($_SESSION['mas_ah_mams_password_error']);
        }
        $smarty->assign('mod', $mod);
        $smarty->assign('mams_mod', $mams);
        $smarty->assign('mas_ah_password_msg', $msg);
        $smarty->assign('mas_ah_password_error', $pwErr);
        $smarty->assign('mas_ah_password_force', $forceNew ? 1 : 0);
        $smarty->assign('mas_ah_password_len', $pwLen > 0 ? $pwLen : 20);
        $smarty->assign('mas_ah_password_max', $pwMax > 0 ? $pwMax : 40);
        $smarty->assign('mas_ah_password_form_start', $mod->CreateFormStart(
            $actionId,
            'mams_changepassword',
            $returnid,
            'post',
            '',
            false,
            'mas-authhub-change-password-form'
        ));
        $smarty->assign('mas_ah_password_form_end', $mod->CreateFormEnd());
        return $mod->ProcessTemplate('mams_change_password.tpl');
    }

    /**
     * POST handler for action mams_changepassword.
     *
     * @return bool true when redirect was issued
     */
    public static function handlePost(CMSModule $mod, array $params)
    {
        $mams = cms_utils::get_module('MAMS');
        if (!$mams || (int) $mams->LoggedInId() < 1) {
            self::flashError($mod->Lang('error_login_required_link'));
            Mas_Ah_MamsProfile::redirectToProfileSecurityTab();
            return true;
        }
        $uid = (int) $mams->LoggedInId();
        if (!self::allowsPasswordChange($mod, $uid)) {
            self::flashError($mod->Lang('error_generic'));
            Mas_Ah_MamsProfile::redirectToProfileSecurityTab();
            return true;
        }
        if (class_exists('xt_utils', false) && method_exists('xt_utils', 'valid_form_csrf')) {
            if (!\xt_utils::valid_form_csrf()) {
                self::flashError($mod->Lang('error_security'));
                Mas_Ah_MamsProfile::redirectToProfileSecurityTab();
                return true;
            }
        }
        $result = $mams->GetUserInfo($uid);
        if (!is_array($result) || empty($result[0]) || !is_array($result[1])) {
            self::flashError($mod->Lang('error_generic'));
            Mas_Ah_MamsProfile::redirectToProfileSecurityTab();
            return true;
        }
        $uinfo = $result[1];
        $password = '';
        $repeat = '';
        if (isset($params['mams_input_password'])) {
            $password = cms_html_entity_decode(trim((string) $params['mams_input_password']));
        }
        if (isset($params['mams_input_repeatpassword'])) {
            $repeat = cms_html_entity_decode(trim((string) $params['mams_input_repeatpassword']));
        }
        if (!empty($uinfo['force_newpw']) && $password === '') {
            self::flashError($mams->Lang('error_requiredfield', $mams->Lang('password')));
            Mas_Ah_MamsProfile::redirectToProfileSecurityTab();
            return true;
        }
        if ($password === '' && $repeat === '') {
            self::flashSuccess($mod->Lang('mams_password_unchanged'));
            Mas_Ah_MamsProfile::redirectToProfileSecurityTab();
            return true;
        }
        if ($password !== $repeat) {
            self::flashError($mams->Lang('error_passwordmismatch'));
            Mas_Ah_MamsProfile::redirectToProfileSecurityTab();
            return true;
        }
        if ($password !== '' && method_exists($mams, 'IsValidPassword') && !$mams->IsValidPassword($password)) {
            self::flashError($mams->Lang('error_invalidpassword'));
            Mas_Ah_MamsProfile::redirectToProfileSecurityTab();
            return true;
        }
        $username = (string) ($uinfo['username'] ?? '');
        $setResult = $mams->SetUser($uid, $username, $password);
        if (!is_array($setResult) || empty($setResult[0])) {
            $detail = is_array($setResult) && isset($setResult[1]) ? (string) $setResult[1] : '';
            self::flashError($mams->Lang('error_problemsettinginfo') . ($detail !== '' ? ' ' . $detail : ''));
            Mas_Ah_MamsProfile::redirectToProfileSecurityTab();
            return true;
        }
        if (method_exists($mams, 'ForcePasswordChange')) {
            $mams->ForcePasswordChange($uid, false);
        }
        if (method_exists($mams, 'add_history')) {
            $mams->add_history($uid, 'change settings');
        }
        Mas_Ah_Audit::log($mod, 'mams.password_changed', 'info', array(), $uid, 0);
        self::flashSuccess($mod->Lang('mams_password_updated'));
        Mas_Ah_MamsProfile::redirectToProfileSecurityTab();
        return true;
    }

    private static function flashSuccess($message)
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            @session_start();
        }
        $_SESSION['mas_ah_mams_password_msg'] = (string) $message;
    }

    private static function flashError($message)
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            @session_start();
        }
        $_SESSION['mas_ah_mams_password_error'] = (string) $message;
    }
}