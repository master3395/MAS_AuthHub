# SSO providers, login scope, and blank admin UI (1.0.20)

## White / blank AuthHub admin UI

**Root cause:** `action.defaultadmin.php` (and several admin includes) did `require_once .../modules/MAS_Common/lib/mas_admin_ui.php`. That shared module path does not exist on NewsTargeted. PHP fatals before any theme HTML, so the browser shows an empty document.

**Fix:** Load the bundled copy via `lib/mas_common_loader.php` + `mas_require_mas_admin_ui()` (same pattern as MAS_Socials / MAS_Security). Ensure `lib/mas_common/` ships with the module.

## Login scope (AuthHub source of truth)

Per identity provider config key `login_scope`:

| Value | Admin login button | Frontend login / Connect |
|-------|--------------------|---------------------------|
| `off` | No | No |
| `admin` | Yes | No |
| `frontend` | No | Yes |
| `both` | Yes | Yes |

Global Settings still have master toggles: Enable CMSMS admin SSO / Enable MAMS frontend SSO.

### Discord extra admin gate

Discord admin login still requires My Account → Security → Enable Discord for admin login (per-user). AuthHub Admin scope must also allow Discord.

Facebook, Google, Roblox, and Twitter/X use AuthHub Admin scope only (no Magal Security opt-in).

## Enable Facebook / Google / Roblox / Twitter-X

1. Open **Extensions → MAS AuthHub → Identity providers**.
2. Choose a **Preset** (fills authorize/token/userinfo/scopes).
3. Paste **Client ID** and **Client secret** from the provider console (never commit secrets).
4. Set **Login scope** (Off / Admin only / Frontend only / Both).
5. Ensure master Enabled checkbox is on, and global admin/MAMS SSO toggles match the intended surfaces.
6. Add the AuthHub OAuth callback URL from the provider row / oauth_callback action as the redirect URI in the provider console.
7. Run module upgrade to 1.0.20 after tip-deploy so `cms_modules.version` matches.

Twitter/X: use OAuth 2.0 with PKCE; AuthHub uses HTTP Basic for token exchange when `token_auth=basic`.

Roblox: Open Cloud OAuth / OIDC userinfo; email is often absent (JIT without email still works when configured).
