<?php
/**
 * Frontend profile Security tab: connected SSO providers (connect / disconnect).
 */
if (!defined('CMS_VERSION')) {
    exit;
}

if (!headers_sent()) {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');
}

$mams = cms_utils::get_module('MAMS');
if (!$mams || (int) $mams->LoggedInId() < 1) {
    echo '<p>' . cms_htmlentities($this->Lang('error_login_required_link')) . '</p>';
    return;
}

$consumer = $this->GetMAMSAuthConsumer();
if (!$consumer instanceof Mas_Ah_MamsConsumer) {
    echo '<p>' . cms_htmlentities($this->Lang('error_generic')) . '</p>';
    return;
}

echo Mas_Ah_MamsPassword::renderPanel($this, $id, $returnid);
echo $consumer->renderConnectedAccountsPanel($id, $returnid, $params);