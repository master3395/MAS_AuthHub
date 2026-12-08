# Admin Discord SSO: logout bounce and confirmation

## Root causes

### (1) Confirmation during Discord admin login

- AuthHub 1.0.15 skipped Discord `prompt=none` for admin to avoid a pending-state race.
- Without `prompt=none`, Discord often shows its **Authorize** screen even when the app was already authorized.
- There is no AuthHub intermediate confirm page for already-linked admin Discord. The visible confirmation is Discord's own OAuth UI (or a Discord login if the Discord session expired).

### (2) Landing on `/en/logout.php` or site front instead of `/admin/`

1. Discord OAuth callback always runs on the **frontend** (`index.php`).
2. Earlier builds lost `return_type=admin` and finished as **mams** (`mams.sso_success`, profile/home). Fixed in 1.0.15 via signed state.
3. After 1.0.15 correctly resolved `return_type=admin`, finalize called `LoginOperations::finalize_authentication` which fires `Core::LoginPost`.
4. **IPLock2** `event.Core.LoginPost.php` still expects password-login globals `$oneuser` / `$password`. Discord SSO did not set them, so IPLock2 treated the login as failed credentials and called `redirect('logout.php')`.
5. CMSMS `redirect('logout.php')` from a frontend pretty URL resolves to **`/en/logout.php`** (not `/admin/logout.php`).
6. Audit evidence: `oauth.callback_resolved` with `return_type=admin` and **zero** `admin.sso_success` afterward; live OLS log: `Attempt to read property "id" on null in .../IPLock2/event.Core.LoginPost.php on line 41`.

### MFA (#76)

- Admin MFA factors on NT were **disabled** at investigate time, so MFA was not the active bounce.
- AuthHub previously skipped `Core::LoginVerified`, so Discord SSO would have bypassed MFA when factors are enabled.
- 1.0.16 wires LoginVerified and redirects MFA to absolute `/admin/mfa_challenge.php`. MFA finalize already sets `$oneuser` / `$password` for IPLock2 (PR #76).

## Fixes (1.0.16)

- Set `$GLOBALS['oneuser']` / `$GLOBALS['password']` before finalize (same pattern as MFA).
- Call `Core::LoginVerified`; if MFA required, redirect to absolute admin challenge URL.
- Re-enable `prompt=none` for seamless Discord when already authorized (signed `return_type` + pending recovery make the interactive fallback safe).
- MAS_Security 1.2.4: blocked-IP LoginPost uses absolute `admin_url/logout.php`.
- Live soft-heal of IPLock2 LoginPost: prefer hook `$params['user']`, absolute admin logout (backup under `/home/backup`).

## What Discord may still show

Discord's Authorize / login UI can still appear when:

- First time linking the Discord application
- OAuth scopes change
- Discord account session expired / needs re-login
- User previously denied the application

AuthHub cannot suppress Discord's own UI when Discord requires interaction; `prompt=none` only skips it when Discord can silently continue.

## Verify

1. From allowlisted IP: `/admin/login.php` → Discord → ends at `/admin/` (or `/admin/mfa_challenge.php` if MFA enrolled and enabled).
2. Audit: `oauth.callback_resolved` (`return_type=admin`) then `admin.sso_success` (or `admin.sso_mfa_required`).
3. Already-authorized Discord: preferably no Authorize click (`prompt=none` success).
4. Member Discord still reaches MAMS profile/home.
