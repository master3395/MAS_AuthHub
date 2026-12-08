#!/bin/bash
set -euo pipefail
SITE=/home/newstargeted.com/public_html
STAGE=/tmp/mas-authhub-1.0.16-stage

cp -a "$STAGE/AuthHub/CHANGELOG.md" "$SITE/modules/MAS_AuthHub/"
cp -a "$STAGE/AuthHub/MAS_AuthHub.module.php" "$SITE/modules/MAS_AuthHub/"
cp -a "$STAGE/AuthHub/moduleinfo.ini" "$SITE/modules/MAS_AuthHub/"
cp -a "$STAGE/AuthHub/method.upgrade.php" "$SITE/modules/MAS_AuthHub/"
cp -a "$STAGE/AuthHub/action.oauth_callback.php" "$SITE/modules/MAS_AuthHub/"
cp -a "$STAGE/AuthHub/lib/"*.php "$SITE/modules/MAS_AuthHub/lib/"
mkdir -p "$SITE/modules/MAS_AuthHub/Test" "$SITE/modules/MAS_AuthHub/to-do"
cp -a "$STAGE/AuthHub/Test/"* "$SITE/modules/MAS_AuthHub/Test/"
cp -a "$STAGE/AuthHub/to-do/"* "$SITE/modules/MAS_AuthHub/to-do/"

cp -a "$STAGE/Security/event.Core.LoginPost.php" "$SITE/modules/MAS_Security/"
cp -a "$STAGE/Security/moduleinfo.ini" "$SITE/modules/MAS_Security/"
cp -a "$STAGE/Security/MAS_Security.module.php" "$SITE/modules/MAS_Security/"
cp -a "$STAGE/Security/CHANGELOG.md" "$SITE/modules/MAS_Security/"

# Soft-heal IPLock2
cat > "$SITE/modules/IPLock2/event.Core.LoginPost.php" <<'PHP'
<?php
# Soft-healed for AuthHub Discord admin SSO / MFA finalize (backup under /home/backup).
# Prefer Core::LoginPost $params['user']; do not require legacy $password for federated logins.
# Absolute admin logout avoids /en/logout.php from frontend OAuth callbacks.
if( !isset($gCms) ) exit();

$this->_IPFilterInit ();
$ip = isset($_SERVER['HTTP_CF_CONNECTING_IP']) && $_SERVER['HTTP_CF_CONNECTING_IP'] !== ''
	? trim(explode(',', $_SERVER['HTTP_CF_CONNECTING_IP'])[0])
	: (isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '');

if ($this->GetPreference ( 'operating_process' ) == 'allow') {
	$allowedIP = !IPFilter::isDeniedIP ( $ip );
} else {
	$allowedIP = IPFilter::isAllowedIP ( $ip );
	$allowedIP = $allowedIP && ! IPFilter::isDeniedIP ( $ip );
}

$adminLogout = '/admin/logout.php';
try {
	$config = cms_utils::get_config();
	if (is_array($config) && !empty($config['admin_url'])) {
		$adminLogout = rtrim((string) $config['admin_url'], '/') . '/logout.php';
	}
} catch (Throwable $e) {
	// keep fallback
}

if (! $allowedIP) {
	$this->Audit ( 42, $this->GetName (), $this->Lang ( 'wrongip', $ip ) );
	redirect ( $adminLogout );
}

$hookUser = null;
if (isset($params) && is_array($params) && isset($params['user']) && is_object($params['user']) && !empty($params['user']->id)) {
	$hookUser = $params['user'];
}
global $password, $oneuser;
if ($hookUser) {
	$oneuser = $hookUser;
	if (!isset($password) || $password === '' || $password === null) {
		$password = 'federated-ok';
	}
}

$uidOk = (is_object($oneuser) && isset($oneuser->id) && (string) $oneuser->id !== '');
$passOk = (isset($password) && $password !== '' && $password !== null);
if (! $uidOk || ! $passOk) {
	IPFilter::watchIP($ip, $this->GetPreference('max_conn_min'));
	redirect ( $adminLogout );
}

IPFilter::watchIPFlush($ip);
PHP

chown -R newst3922:newst3922 \
  "$SITE/modules/MAS_AuthHub" \
  "$SITE/modules/MAS_Security/event.Core.LoginPost.php" \
  "$SITE/modules/MAS_Security/moduleinfo.ini" \
  "$SITE/modules/MAS_Security/MAS_Security.module.php" \
  "$SITE/modules/MAS_Security/CHANGELOG.md" \
  "$SITE/modules/IPLock2/event.Core.LoginPost.php"
chmod 644 "$SITE/modules/MAS_AuthHub/lib/"*.php \
  "$SITE/modules/MAS_Security/event.Core.LoginPost.php" \
  "$SITE/modules/IPLock2/event.Core.LoginPost.php"

php "$SITE/modules/MAS_AuthHub/Test/upgrade_module_cli.php"

php <<'PHP'
<?php
chdir('/home/newstargeted.com/public_html');
require_once '/home/newstargeted.com/public_html/lib/include.php';
$ops = ModuleOperations::get_instance();
$r = $ops->UpgradeModule('MAS_Security');
echo 'MAS_Security upgrade=' . json_encode($r) . PHP_EOL;
$config=[]; include '/home/newstargeted.com/public_html/config.php';
$m=new mysqli($config['db_hostname'],$config['db_username'],$config['db_password'],$config['db_name']);
$p=$config['db_prefix'];
$q=$m->query("SELECT module_name,version,status FROM {$p}modules WHERE module_name IN ('MAS_AuthHub','MAS_Security')");
while($r=$q->fetch_assoc()){ echo $r['module_name'].' v'.$r['version'].' '.$r['status'].PHP_EOL; }
$f=file_get_contents('/home/newstargeted.com/public_html/modules/MAS_AuthHub/lib/mas_ah_cms_login.php');
echo (strpos($f,'authhub-sso-ok')!==false?'cms_login globals:OK':'cms_login globals:MISSING').PHP_EOL;
echo (strpos($f,'LoginVerified')!==false?'LoginVerified:OK':'LoginVerified:MISSING').PHP_EOL;
$ip=file_get_contents('/home/newstargeted.com/public_html/modules/IPLock2/event.Core.LoginPost.php');
echo (strpos($ip,'federated-ok')!==false?'iplock soft-heal:OK':'iplock soft-heal:MISSING').PHP_EOL;
$sec=file_get_contents('/home/newstargeted.com/public_html/modules/MAS_Security/event.Core.LoginPost.php');
echo (strpos($sec,'admin_url')!==false?'security absolute logout:OK':'security absolute logout:MISSING').PHP_EOL;
PHP

php -l "$SITE/modules/MAS_AuthHub/lib/mas_ah_cms_login.php"
php -l "$SITE/modules/IPLock2/event.Core.LoginPost.php"
php -l "$SITE/modules/MAS_Security/event.Core.LoginPost.php"
php "$SITE/modules/MAS_AuthHub/Test/test_admin_sso_oauth_state.php"
php "$SITE/modules/MAS_AuthHub/Test/test_admin_sso_loginpost_globals.php"
echo DONE
