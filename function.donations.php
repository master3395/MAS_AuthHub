<?php
if (!function_exists('cmsms')) {
    exit;
}
require_once dirname(__FILE__) . '/lib/mas_common_loader.php';
mas_require_mas_admin_ui();
Mas_Admin_Ui::renderDonationsTab($this, $id, $returnid, 'defaultadmin', 'admin_settings_save');
