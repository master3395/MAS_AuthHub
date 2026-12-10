# Changelog

## 1.0.28 - 10/12/2026

### Fixed

- Frontend profile Security tab **Update password** form: **Password** and **Again** field labels (and matching help copy) use inherited or lightened text so they stay readable on the NewsTargeted dark `nt-profile` theme (theme `label` rules no longer win over body copy).
- `GetVersion()` aligned with `moduleinfo.ini` at **1.0.28** (was stuck at 1.0.26 after 1.0.27 file bumps).

## 1.0.27 - 10/12/2026

### Fixed

- Frontend profile **Security** tab again includes **Update password** (new password plus repeat). The AuthHub MAMS consumer does not declare `CAPABILITY_CHANGEPASSWD`, so MAMS hid password fields on Settings after the 1.0.26 SSO split; password change now lives on Security beside connected providers.

### Added

- Actions `mams_changepassword` (POST) and template `mams_change_password.tpl` on `mams_security`.

## 1.0.26 - 10/12/2026

### Changed

- Frontend profile hub: SSO connect/disconnect moves from the Settings tab to a dedicated **Security** tab (`/profile?tab=security`). Upgrade heal adds the tab and `{MAS_AuthHub action=mams_security}` panel when the site uses the `nt-profile` hub layout.
- OAuth link/unlink and callback failures return to the Security tab instead of dumping SSO above the settings form.
- Site asset reference: `Test/site-assets/nt-profile-tabs.js` adds Security tab routing (deploy to `/assets/js/nt-profile-tabs.js` on themed sites).

## 1.0.25 - 10/12/2026

### Changed

- Connected provider chips show the best available identity (email, username, display name, or short provider id) from the link record and stored OAuth profile, not only the email column.
- Identity text sits beside the brand chip, not inside the pill; emails are masked by default (blur plus click or hover to reveal).

### Fixed

- Link upsert no longer clears a stored email when a later OAuth response omits it; attrs_json profiles are merged on reconnect.

## 1.0.24 - 10/12/2026

### Fixed

- Facebook OAuth uses classic app-secret token exchange (no PKCE); avoids failed token step with Meta Login.
- `oauth_callback` always redirects off the callback URL on failure (flash message), so `code` and `state` are not left in the address bar.
- Token exchange rebuilds `redirect_uri` from the callback request (and stores the authorize URI in session) so it matches the Facebook OAuth dialog byte-for-byte.
- Provider editor shows when a client secret is already stored (paste to replace).

## 1.0.23 - 09/12/2026

### Added

- My Account → SSO login lists AuthHub Admin-scoped providers with Connect / Disconnect (same brand icons as frontend MAMS).
- `return_type=admin_link` links a provider to the signed-in `cms_user` and returns to the SSO tab.
- Admin login **Sign in with** buttons only show providers that are Admin-scoped and Connected by at least one opted-in admin.

### Changed

- Admin SSO login no longer invents a cms_user binding from email alone; Connect first from My Account.

## 1.0.22 - 09/12/2026

### Security

- Every admin SSO provider now requires an explicit per-account opt-in under My Account → SSO login. The preference defaults off.
- OAuth callback processing checks the resolved CMSMS admin account before creating a session and returns a safe refusal when SSO is disabled.
- Password-based admin login remains available and the SSO preference can only be changed by the signed-in account through the CSRF-protected My Account form.

## 1.0.21 - 08/12/2026

### Fixed

- Identity provider Edit opens an in-page dialog on the AuthHub admin screen. The old link used admin return id 0, which CMSMS sent to the admin home page.
- OAuth client Redirect URIs is a normal full-width textarea (4 rows) with a one-URI-per-line placeholder.
- Sessions and tokens lists were limited to non-expired sessions and omitted hub SSO rows, so the tab looked empty. The admin list now shows stored sessions (active, expired, revoked) and token metadata.

### Added

- Audit log: 10 per page, previous/next and page numbers, search, go to page, readable local time, and clear with Confirm/Cancel. The server deletes only when a POST includes confirm=1.
- Sessions and tokens use the same paging, search, and go to page pattern. Revoke asks for confirmation. Token secrets are not selected or shown.
- CSV export stays available and downloads the full filtered audit set (up to 5000 rows), including a created_local column.

## 1.0.20 - 08/12/2026

### Fixed

- Admin module UI no longer fatals to a blank/white page: `defaultadmin` and related admin includes load bundled `lib/mas_common` via `mas_require_mas_admin_ui()` instead of a missing top-level `/modules/MAS_Common` path.

### Added

- Per-provider **login scope**: Off / Admin only / Frontend only / Both (AuthHub is source of truth for admin vs member enablement).
- Built-in presets and branded buttons for **Facebook**, **Google**, **Roblox**, and **Twitter/X** (alongside Discord).
- Twitter/X OAuth 2.0 PKCE token exchange supports HTTP Basic client auth.
- Provider edit UI with scope, preset, and endpoint fields.

### Changed

- Discord admin still requires My Account → Security opt-in as an extra gate; other providers use AuthHub Admin scope only.
- `prompt=none` is Discord-oriented; other providers omit it unless configured.

## 1.0.19 - 08/12/2026

### Added

- Frontend Discord SSO can **create** a new MAMS member when the Discord identity is unknown (JIT; Discord username/display; verified unique email; `authhub_auth_mode=sso_only` with a random unusable password).
- Logged-in email members can **Connect Discord** from MAMS Change Settings (`return_type=mams_link`).
- When Discord returns a **verified** email that already belongs to a MAMS member, AuthHub offers an explicit merge/confirm page (no silent hijack). Decline can create a separate Discord-only account without that email.

### Changed

- MAMS consumer declares `CAPABILITY_CHANGESETTINGS` plus `USESTDCHANGESETTINGS` so Connect Discord appears above the normal password/settings form.
- Admin Discord opt-in under My Account Security stays separate from frontend Connect Discord.

## 1.0.18 - 08/12/2026

### Fixed

- Admin Discord SSO with Magal MFA enrolled: detect enabled factors before `Core::LoginVerified` so Magal's redirect+exit no longer skips AuthHub `admin.sso_mfa_required` audit and the clean absolute `/admin/mfa_challenge.php` return path.

## 1.0.17 - 08/12/2026

### Changed

- Discord admin login is **opt-in per admin** (My Account → Security → Enable Discord for admin login). Default off.
- Until at least one active admin opts in, `/admin/login.php` shows a disabled Discord notice instead of a working button.
- OAuth callback rejects admin Discord SSO when the linked CMS user has not opted in.
- Admin Log records `Logged In (Discord)` / Discord + MFA factor when core MFA audit helpers are present.

## 1.0.16 - 08/12/2026

### Fixed

- Admin Discord SSO no longer bounces to frontend `/en/logout.php`: set legacy `$oneuser` / `$password` globals before `LoginPost` so IPLock2 does not treat federated login as a failed password login.
- Wire `Core::LoginVerified` on admin SSO so enrolled MFA challenges under absolute `/admin/mfa_challenge.php` (not frontend logout).
- Re-enable Discord `prompt=none` for admin (and members) for seamless SSO when Discord already authorized the app; interactive fallback still preserves signed `return_type`. Discord's own Authorize UI may still appear on first link, scope change, or Discord re-login.

## 1.0.15 - 08/12/2026

### Fixed

- Admin Discord SSO no longer lands on the website homepage (`index.php` / `returnid` home) after the frontend OAuth callback.
- Sign `return_type` (admin vs mams) into the OAuth `state` so admin vs member intent survives PHP session loss on Discord return.
- Skip `prompt=none` for admin SSO (avoids interactive-retry races that burned `sso_pending` and caused `oauth.state_mismatch` on the home page).
- Defer marking `sso_pending` used until after a successful token exchange; allow recovering PKCE from a just-used pending row.
- Force post-login redirect under `admin_url` (core `safe_post_login_url` when present), independent of frontend `cntnt01returnid`.
- After tip-copying 1.0.15 files, run CMSMS module upgrade so `cms_modules.version` matches on-disk `GetVersion()`. While DB lagged at 1.0.14, CMSMS refused to load AuthHub on `/admin/login.php`, so `Core::LoginAttempted` hooks never registered and the Discord blurple button disappeared (SSO prefs and Discord provider were still fine). See `to-do/ADMIN-SSO-BUTTON-MISSING-VERSION-SKEW.md` and `Test/upgrade_module_cli.php`.

## 1.0.6 - 07/08/2026

### Security

- Bumped `guzzlehttp/guzzle` to ^7.15.2 (fixes [GHSA-v5mv-p594-2x33](https://github.com/advisories/GHSA-v5mv-p594-2x33) and related host/cookie advisories).
- Bumped `guzzlehttp/psr7` to ^2.12.3 (host validation and CRLF fixes).
- Bumped `firebase/php-jwt` to ^7.0 (weak encryption advisory).
- Raised minimum PHP to 8.0.0 (required by php-jwt v7).

## 1.0.5 - 19/05/2026

### Changed

- **Help and About:** Tabbed documentation matching LogWatch style (`templates/help.tpl`, `templates/about.tpl`, and per-tab includes). `GetHelp()` and `GetAbout()` render Smarty templates instead of a single lang string.
- **Admin branding:** Refreshed `images/banner.png` (600x120), `images/icon-192.png`, `images/icon-512.png`, and `images/icon.gif` (32x32) with indigo identity styling and a shield/key motif. Regenerate via `Test/generate_brand_assets.py`.
- **CDN cache:** Module image URLs now append `?v=filemtime` via `Mas_Admin_Ui::versionedAssetUrl()` and OneEleven admin theme module header icon, so Cloudflare no longer serves stale Disqus copies cached under `/modules/MAS_AuthHub/images/`. Hard-refresh admin once after upgrade if needed.

### Fixed

- `webauthn_login.tpl`: invalid closing tag corrected to a proper `div` end tag.

## 1.0.4 - 19/05/2026

### Fixed

- Correct `CreateLink()` / `moduleActionUrl()` argument order (fixes modform foreach warnings, OIDC discovery showing "Array", and broken frontend action URLs).
- Admin export and revoke links built in PHP instead of incorrect Smarty `CreateLink` calls.
- Donations tab: added `donationstext` and `sponsors` language strings.

### Changed

- Replaced Disqus-copied `images/banner.png` and `images/icon.gif` with MAS AuthHub branding (blue identity theme).

## 1.0.3 - 19/05/2026

### Fixed

- Admin defaultadmin: `CreateFormStart()` argument order (`$params` was passed as `$extra`, causing modform warnings).
- `Mas_Ah_Config::moduleActionUrl()` treats `GetDefaultContent()` as page ID (int), not a content object (fatal on OAuth clients tab).
- Set `$actionid = $id` for included admin tab scripts; OAuth clients form uses CMSMS form helpers.

## 1.0.2 - 19/05/2026

### Fixed

- `DoEvent()` signature uses `&$params` to match `CMSModule::DoEvent()` (Module Manager fatal error).
- Install schema uses `id I KEY NOTNULL` (CMSMS ADODB convention).
- MAMS consumer class loads only from `GetMAMSAuthConsumer()` so module list does not require MAMS interface at bootstrap.

## 1.0.1 - 19/05/2026

### Fixed

- Renamed public static `audit()` to `logAudit()` so the module class does not conflict with final `CMSModule::audit()` (fatal error in Module Manager).

## 1.0.0 - 19/05/2026

### Added

- MAS_AuthHub CMSMS module: OAuth2/OIDC client, OAuth2/OIDC authorization server, SAML 2.0 SP, WebAuthn passkeys.
- CMSMS admin SSO and MAMS `GetMAMSAuthConsumer()` integration without modifying third-party MAMS modules.
- Hybrid secrets via site `config.php` `mas_authhub` block and encrypted module preferences.
- Audit log, session and token management, user identity links (CMS + MAMS).
- MAMSRegistration hook listeners (beforeNewUser, onNewUser, onUserRegistered) from AuthHub only.

### Operator notes

- Set MAMS Preferences, Authentication Module, to `MAS_AuthHub` for alt login on MAMS forms.
- Add `mas_authhub` encryption and provider secrets to `config.php` before production use.
- Run `composer install` in the module directory for SAML and JWT libraries.
