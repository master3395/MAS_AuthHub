# MAMS Discord create + connect (1.0.19)

## Behavior

1. **Create:** Unknown Discord identity on member login (`return_type=mams`) JIT-creates a MAMS user when `mas_ah_mams_jit_create` is on. Username prefers Discord username / display name. Verified unique Discord email is stored. Password is random; `authhub_auth_mode=sso_only`.
2. **Connect:** Logged-in email member uses MAMS Change Settings → **Connect Discord** (`return_type=mams_link`). Requires password session first.
3. **Email match:** Verified Discord email matching an existing MAMS member shows consent (`mams_link_confirm`). Confirm links; Create separate makes a Discord-only account without that email; Cancel aborts.
4. **Admin Discord opt-in** (My Account → Security) stays separate.

## How members enable Connect Discord

1. Sign in with email/password (or an already linked SSO).
2. Open MAMS **Change Settings** / Account settings (page from MAMS `pageid_changesettings`, or profile).
3. Under **Connected login providers**, click **Connect Discord**.
4. Finish Discord OAuth; return to settings with a connected status.

## Deploy notes

- Backup `/home/newstargeted.com/public_html/modules/MAS_AuthHub` under `/home/backup` before live tip.
- Copy files, then run module upgrade so DB version matches `1.0.19`.
- Confirm MAMS Preferences → Authentication Module is `MAS_AuthHub`.
