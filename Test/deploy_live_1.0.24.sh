#!/usr/bin/env bash
set -euo pipefail
SITE="${SITE:-/home/newstargeted.com/public_html}"
LIVE="${SITE}/modules/MAS_AuthHub"
STAMP="$(date -u +%Y%m%dT%H%M%SZ)"
BACKUP="/home/backup/mas_authhub_pre_1.0.24_${STAMP}.tar.gz"
SRC="${SRC:-/home/Github/MAS_AuthHub}"
if [[ ! -d "$SRC" ]]; then
  echo "Missing SRC tree: $SRC" >&2
  exit 1
fi
mkdir -p /home/backup
tar -czf "$BACKUP" -C "$(dirname "$LIVE")" "$(basename "$LIVE")"
echo "Backup: $BACKUP"
rsync -a --delete \
  --exclude Test/ \
  --exclude vendor/ \
  --exclude .git/ \
  "$SRC/" "$LIVE/"
chown -R newst3922:newst6494 "$LIVE"
php -l "$LIVE/action.oauth_callback.php"
php -l "$LIVE/lib/mas_ah_oauth_callback_redirect.php"
php -l "$LIVE/lib/mas_ah_oauth_authorize.php"
php -l "$LIVE/lib/mas_ah_router.php"
echo "Deployed files. Run CMSMS upgrade MAS_AuthHub to 1.0.24 in admin."