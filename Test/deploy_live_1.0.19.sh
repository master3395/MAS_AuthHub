#!/usr/bin/env bash
# Deploy AuthHub 1.0.19 Discord create/connect/merge to NewsTargeted live tree.
set -euo pipefail
STAMP=$(date +%Y%m%d%H%M%S)
SRC_ROOT="${1:-}"
LIVE="/home/newstargeted.com/public_html/modules/MAS_AuthHub"
BACKUP_ROOT="/home/backup/MAS_AuthHub-before-1.0.19-${STAMP}"

if [[ -z "${SRC_ROOT}" || ! -d "${SRC_ROOT}" ]]; then
  echo "Usage: $0 /path/to/MAS_AuthHub_source" >&2
  exit 1
fi

mkdir -p /home/backup
echo "Backing up ${LIVE} -> ${BACKUP_ROOT}"
cp -a "${LIVE}" "${BACKUP_ROOT}"
test -d "${BACKUP_ROOT}" || { echo "backup failed"; exit 1; }
echo "backup_ok=${BACKUP_ROOT}"
test -f "${BACKUP_ROOT}/MAS_AuthHub.module.php" || { echo "backup missing module file"; exit 1; }

rsync -a \
  --exclude 'vendor/' \
  --exclude '.git/' \
  --exclude 'Test/' \
  --exclude 'to-do/' \
  --exclude '*.md' \
  "${SRC_ROOT}/" "${LIVE}/"

mkdir -p "${LIVE}/Test"
cp -a "${SRC_ROOT}/Test/upgrade_module_cli.php" "${LIVE}/Test/" 2>/dev/null || true
cp -a "${SRC_ROOT}/Test/force_upgrade_authhub.php" "${LIVE}/Test/" 2>/dev/null || true
cp -a "${SRC_ROOT}/Test/test_admin_discord_opt_in.php" "${LIVE}/Test/" 2>/dev/null || true
cp -a "${SRC_ROOT}/Test/test_mams_discord_create_link.php" "${LIVE}/Test/" 2>/dev/null || true
cp -a "${SRC_ROOT}/Test/test_admin_sso_loginpost_globals.php" "${LIVE}/Test/" 2>/dev/null || true
cp -a "${SRC_ROOT}/Test/test_admin_sso_oauth_state.php" "${LIVE}/Test/" 2>/dev/null || true
cp -a "${SRC_ROOT}/Test/test_admin_sso_return_type_pending.php" "${LIVE}/Test/" 2>/dev/null || true

chown -R newst3922:newst3922 "${LIVE}"
echo "files_synced"

grep -F '1.0.19' "${LIVE}/moduleinfo.ini"
php -r '
$f=file_get_contents("/home/newstargeted.com/public_html/modules/MAS_AuthHub/MAS_AuthHub.module.php");
if (!preg_match("/function GetVersion\(\)\s*\{\s*return\s+'\''1\.0\.19'\''/", $f)) { fwrite(STDERR, "GetVersion not 1.0.19\n"); exit(1);} 
echo "file_GetVersion=1.0.19\n";
'
php -l "${LIVE}/lib/mas_ah_mams_provisioner.php"
php -l "${LIVE}/lib/mas_ah_mams_merge.php"
php -l "${LIVE}/lib/class.mas_ah_mams_consumer.php"
php -l "${LIVE}/action.mams_link_confirm.php"
php -l "${LIVE}/action.mams_unlink.php"
php -l "${LIVE}/action.oauth_callback.php"

php "${LIVE}/Test/upgrade_module_cli.php"
php "${LIVE}/Test/test_mams_discord_create_link.php"
php "${LIVE}/Test/test_admin_discord_opt_in.php"
echo "DEPLOY_OK backup=${BACKUP_ROOT}"
