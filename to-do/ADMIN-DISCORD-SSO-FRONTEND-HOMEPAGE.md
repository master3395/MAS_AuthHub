# Admin Discord SSO landed on website homepage

## Root cause

1. Discord OAuth callback always runs on the **frontend** (`index.php` + `cntnt01returnid` = default content / home, e.g. page 33).
2. PHP session often empty on return (`has_session=false` in AuthHub audit) because the flow starts from `/admin/login.php` then returns to the frontend callback.
3. Prior fix restored `return_type` from `sso_pending`, but `prompt=none` + interactive retry marked pending **used** early. A second hit then logged `oauth.state_mismatch` and rendered the error inside the **home** page shell.
4. Older builds cleared `return_type` before finalize and finished as **mams** (`mams.sso_success` with zero `admin.sso_success` in NT audit).

## Fix (1.0.15)

- Signed OAuth `state` embeds `admin` / `mams` / `mams_link`.
- Admin SSO never uses `prompt=none`.
- Pending consumed only after token success; used pending still recoverable for PKCE.
- `Mas_Ah_CmsLoginBridge::redirectAfterLogin()` always forces an absolute URL under `admin_url` (buffer clear + `Location`).

## Admin vs member

| Flow | Start | After success |
|------|--------|----------------|
| Admin Discord | `/admin/login.php` button (`return_type=admin`) | `https://…/admin/index.php` (or last admin page under `/admin/`) |
| Member Discord | MAMS / frontend (`return_type=mams`) | MAMS `pageid_login` (e.g. profile), not admin |

## Verify

1. From allowlisted IP: `/admin/login.php` → Discord → must end at `/admin/` (not site home).
2. Audit: `oauth.callback_resolved` with `return_type=admin`, then `admin.sso_success`.
3. Member Discord still reaches profile/home as configured.
