#!/usr/bin/env bash
# Deploy AuthHub 1.0.20 (admin UI fix + FB/Google/Roblox/X + login scope) to NewsTargeted.
set -euo pipefail
STAMP=$(date +%Y%m%d%H%M%S)
SRC_ROOT="${1:-}"
LIVE="/home/newstargeted.com/public_html/modules/MAS_AuthHub"
BACKUP_ROOT="/home/backup/MAS_AuthHub-before-1.0.20-${STAMP}"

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
cp -a "${SRC_ROOT}/Test/test_provider_scope_and_brands.php" "${LIVE}/Test/" 2>/dev/null || true
cp -a "${SRC_ROOT}/Test/test_mams_discord_create_link.php" "${LIVE}/Test/" 2>/dev/null || true

chown -R newst3922:newst3922 "${LIVE}"
echo "files_synced"

grep -F '1.0.20' "${LIVE}/moduleinfo.ini"
test -f "${LIVE}/lib/mas_common/lib/mas_admin_ui.php"
grep -F 'mas_require_mas_admin_ui' "${LIVE}/action.defaultadmin.php"
! grep -F '/MAS_Common/lib/mas_admin_ui.php' "${LIVE}/action.defaultadmin.php"

php -r '
$f=file_get_contents("/home/newstargeted.com/public_html/modules/MAS_AuthHub/MAS_AuthHub.module.php");
if (!preg_match("/function GetVersion\(\)\s*\{\s*return\s+'\''1\.0\.20'\''/", $f)) { fwrite(STDERR, "GetVersion not 1.0.20\n"); exit(1);}
echo "file_GetVersion=1.0.20\n";
'
php -l "${LIVE}/lib/mas_ah_provider_scope.php"
php -l "${LIVE}/lib/mas_ah_provider_brand.php"
php -l "${LIVE}/lib/mas_ah_provider_presets.php"
php -l "${LIVE}/lib/mas_ah_admin_login_ui.php"
php -l "${LIVE}/lib/mas_ah_router.php"
php -l "${LIVE}/action.defaultadmin.php"
php -l "${LIVE}/function.providers.php"

php "${LIVE}/Test/upgrade_module_cli.php"
php "${LIVE}/Test/test_provider_scope_and_brands.php"
php "${LIVE}/Test/test_admin_discord_opt_in.php"
echo "DEPLOY_OK backup=${BACKUP_ROOT}"
