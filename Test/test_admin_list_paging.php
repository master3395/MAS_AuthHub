<?php
/**
 * Offline checks for admin list paging, confirm gate, and the provider/OAuth templates.
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');

$root = dirname(__DIR__);
define('CMS_VERSION', '2.2.24');
require_once $root . '/lib/mas_ah_admin_list.php';

$fail = 0;
function expect_true($label, $cond)
{
    global $fail;
    if ($cond) {
        echo "OK  {$label}\n";
        return;
    }
    $fail++;
    echo "FAIL {$label}\n";
}

expect_true('return id 0 becomes empty', Mas_Ah_AdminList::adminReturnId('0') === '');
expect_true('return id int 0 becomes empty', Mas_Ah_AdminList::adminReturnId(0) === '');
expect_true('blank return id stays empty', Mas_Ah_AdminList::adminReturnId('') === '');
expect_true('content return id kept', Mas_Ah_AdminList::adminReturnId('42') === '42');

$state = Mas_Ah_AdminList::readState(array('audit_q' => '  login  ', 'audit_page' => '3'), 'audit');
expect_true('search trimmed', $state['q'] === 'login');
expect_true('page read', $state['page'] === 3);
expect_true('bad page clamped', Mas_Ah_AdminList::readState(array('audit_page' => '-4'), 'audit')['page'] === 1);

expect_true('like escapes percent', Mas_Ah_AdminList::like('100%') === '%100\\%%');
expect_true('page window includes ends', in_array(1, Mas_Ah_AdminList::pageWindow(8, 20, 1), true) && in_array(20, Mas_Ah_AdminList::pageWindow(8, 20, 1), true));
expect_true('ten per page', Mas_Ah_AdminList::PER_PAGE === 10);
expect_true('zero time blank', Mas_Ah_AdminList::formatUnix(0) === '');
expect_true('unix time readable', strpos(Mas_Ah_AdminList::formatUnix(1700000000), '-') !== false);

$_SERVER['REQUEST_METHOD'] = 'GET';
expect_true('GET confirm rejected', Mas_Ah_AdminList::confirmedPost(array('confirm' => '1')) === false);
$_SERVER['REQUEST_METHOD'] = 'POST';
expect_true('POST without flag rejected', Mas_Ah_AdminList::confirmedPost(array('clear_audit' => '1')) === false);
expect_true('POST confirm=1 accepted', Mas_Ah_AdminList::confirmedPost(array('confirm' => '1')) === true);
expect_true('POST confirm=0 rejected', Mas_Ah_AdminList::confirmedPost(array('confirm' => '0')) === false);

$providers = file_get_contents($root . '/templates/providers.tpl');
$oauth = file_get_contents($root . '/templates/oauth_clients.tpl');
$audit = file_get_contents($root . '/templates/audit.tpl');
$sessions = file_get_contents($root . '/templates/sessions.tpl');
$auditPhp = file_get_contents($root . '/function.audit.php');
expect_true('edit is a button', strpos($providers, 'mas-ah-edit-provider') !== false);
expect_true('edit dialog exists', strpos($providers, '<dialog id="mas-ah-provider-dialog"') !== false);
expect_true('edit link removed', strpos($providers, 'edit_url') === false);
expect_true('redirect textarea rows', strpos($oauth, 'rows="4"') !== false);
expect_true('redirect textarea class', strpos($oauth, 'mas-ah-redirect-uris') !== false);
expect_true('old cols textarea gone', strpos($oauth, 'CreateTextArea') === false);
expect_true('audit readable time column', strpos($audit, 'created_display') !== false);
expect_true('audit confirm copy', strpos($audit, 'audit_clear_confirm') !== false);
expect_true('audit server confirm', strpos($auditPhp, 'confirmedPost') !== false);
expect_true('sessions pager', strpos($sessions, 'sess_pager_html') !== false);
expect_true('token type label', strpos($sessions, 'type_label') !== false);

if ($fail > 0) {
    fwrite(STDERR, "{$fail} failed\n");
    exit(1);
}
echo "All admin list checks passed\n";
exit(0);
