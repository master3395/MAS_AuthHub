<?php
/**
 * Frontend profile Security tab: POST password change, then redirect back to ?tab=security.
 */
if (!defined('CMS_VERSION')) {
    exit;
}

if (!headers_sent()) {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');
}

Mas_Ah_MamsPassword::handlePost($this, $params);