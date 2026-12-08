#!/bin/bash
# Deploy MAS_AuthHub 1.0.16 + MAS_Security LoginPost + soft-heal IPLock2 on NewsTargeted.
set -euo pipefail

STAMP=$(date +%Y%m%d%H%M%S)
BACKUP_ROOT="/home/backup"
SITE="/home/newstargeted.com/public_html"
AH_SRC="${1:-}"
SEC_SRC="${2:-}"

if [[ -z "$AH_SRC" || ! -d "$AH_SRC" ]]; then
  echo "Usage: $0 /path/to/MAS_AuthHub [/path/to/MAS_Security]" >&2
  exit 1
fi

mkdir -p "$BACKUP_ROOT"
AH_BAK="$BACKUP_ROOT/MAS_AuthHub-before-1.0.16-$STAMP"
SEC_BAK="$BACKUP_ROOT/MAS_Security-before-1.2.4-$STAMP"
IP_BAK="$BACKUP_ROOT/IPLock2-LoginPost-before-authhub-1.0.16-$STAMP"

echo "Backing up AuthHub -> $AH_BAK"
mkdir -p "$AH_BAK"
cp -a "$SITE/modules/MAS_AuthHub" "$AH_BAK/"
echo "Backing up Security LoginPost -> $SEC_BAK"
mkdir -p "$SEC_BAK"
cp -a "$SITE/modules/MAS_Security/event.Core.LoginPost.php" "$SEC_BAK/" 2>/dev/null || true
cp -a "$SITE/modules/MAS_Security/moduleinfo.ini" "$SEC_BAK/" 2>/dev/null || true
cp -a "$SITE/modules/MAS_Security/MAS_Security.module.php" "$SEC_BAK/" 2>/dev/null || true
cp -a "$SITE/modules/MAS_Security/CHANGELOG.md" "$SEC_BAK/" 2>/dev/null || true
echo "Backing up IPLock2 LoginPost -> $IP_BAK"
mkdir -p "$IP_BAK"
cp -a "$SITE/modules/IPLock2/event.Core.LoginPost.php" "$IP_BAK/"

echo "Syncing AuthHub files (preserve vendor/config)"
rsync -a --delete \
  --exclude vendor/ \
  --exclude '.git/' \
  --exclude 'Test/*.png' \
  "$AH_SRC/" "$SITE/modules/MAS_AuthHub/"

if [[ -n "$SEC_SRC" && -d "$SEC_SRC" ]]; then
  echo "Syncing MAS_Security LoginPost + version files"
  cp -a "$SEC_SRC/event.Core.LoginPost.php" "$SITE/modules/MAS_Security/event.Core.LoginPost.php"
  cp -a "$SEC_SRC/moduleinfo.ini" "$SITE/modules/MAS_Security/moduleinfo.ini"
  cp -a "$SEC_SRC/MAS_Security.module.php" "$SITE/modules/MAS_Security/MAS_Security.module.php"
  cp -a "$SEC_SRC/CHANGELOG.md" "$SITE/modules/MAS_Security/CHANGELOG.md"
fi

echo "Soft-heal IPLock2 LoginPost (params user + absolute admin logout)"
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

chown -R newst3922:newst3922 "$SITE/modules/MAS_AuthHub" "$SITE/modules/MAS_Security/event.Core.LoginPost.php" "$SITE/modules/IPLock2/event.Core.LoginPost.php" || true
find "$SITE/modules/MAS_AuthHub" -type f -name '*.php' -exec chmod 644 {} \;
chmod 644 "$SITE/modules/MAS_Security/event.Core.LoginPost.php" "$SITE/modules/IPLock2/event.Core.LoginPost.php"

echo "Upgrade CMSMS module rows"
php "$SITE/modules/MAS_AuthHub/Test/upgrade_module_cli.php" || php <<'PHP'
<?php
define('CMS_SOURCE_PATH', '/home/newstargeted.com/public_html');
require CMS_SOURCE_PATH . '/include.php';
$ops = ModuleOperations::get_instance();
foreach (array('MAS_AuthHub', 'MAS_Security') as $name) {
    $ok = $ops->UpgradeModule($name);
    echo $name . ' upgrade=' . ($ok ? 'ok' : 'fail') . PHP_EOL;
}
PHP

echo "Verify versions"
php <<'PHP'
<?php
$config=[]; include '/home/newstargeted.com/public_html/config.php';
$m=new mysqli($config['db_hostname'],$config['db_username'],$config['db_password'],$config['db_name']);
$p=$config['db_prefix'];
$q=$m->query("SELECT module_name,version,status FROM {$p}modules WHERE module_name IN ('MAS_AuthHub','MAS_Security')");
while($r=$q->fetch_assoc()){ echo $r['module_name'].' v'.$r['version'].' '.$r['status'].PHP_EOL; }
$f='/home/newstargeted.com/public_html/modules/MAS_AuthHub/lib/mas_ah_cms_login.php';
echo (strpos(file_get_contents($f),'authhub-sso-ok')!==false?'cms_login globals:OK':'cms_login globals:MISSING').PHP_EOL;
$ip=file_get_contents('/home/newstargeted.com/public_html/modules/IPLock2/event.Core.LoginPost.php');
echo (strpos($ip,'federated-ok')!==false?'iplock soft-heal:OK':'iplock soft-heal:MISSING').PHP_EOL;
PHP

echo "DONE $STAMP"
