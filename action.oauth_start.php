<?php
if (!defined('CMS_VERSION')) exit;
// OAuth start must never be cached (Cloudflare/browser can reuse a stale Discord authorize URL/state).
if (!headers_sent()) {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');
}
$providerId = (int) ($params['provider_id'] ?? 0);
$returnType = isset($params['return_type']) ? (string) $params['return_type'] : 'mams';
if (session_status() !== PHP_SESSION_ACTIVE) {
    @session_start();
}
// Fresh login attempt: clear one-shot prompt=none retry flag.
unset($_SESSION['mas_ah_oauth_prompt_retried']);
$result = Mas_Ah_Router::startOAuth($this, $providerId, $returnType);
if (!empty($result['redirect'])) {
    redirect($result['redirect'], true);
}
$__mc_out = '<p>' . cms_htmlentities($this->Lang('error_generic')) . '</p>';
echo $__mc_out;
