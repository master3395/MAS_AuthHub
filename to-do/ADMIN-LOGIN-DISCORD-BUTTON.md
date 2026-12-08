# Admin login Discord SSO button branding

## Root cause

NewsTargeted CMSMS admin login (`/admin/login.php`, NewsTargeted theme) injects federated SSO via **MAS_AuthHub**:

- Hook: `Core::LoginAttempted` in `lib/mas_ah_admin_login_ui.php`
- Markup: `templates/admin_sso_buttons.tpl` (Smarty output filter inserts HTML after `</form>`)
- Fallback: `Mas_Ah_AdminLoginUi::fallbackButtonsHtml()`

Previously the Discord provider rendered as a plain blue text link (`<a>Discord</a>`) with no Clyde icon and no Discord blurple button styling, so it looked out of place next to Submit/Cancel.

Frontend MAMS alt login uses the same bare-link pattern in `templates/mams_alt_login.tpl`.

## Fix (1.0.15 UI)

- Detect Discord brand from provider **name** (and driver) via `Mas_Ah_AdminLoginUi::providerBrandKey()`.
- Render a full-width-friendly Discord blurple button with inline Clyde SVG (no CDN).
- Keep visible text label for accessibility; `role="navigation"` + heading label.
- Theme-friendly: works on OneEleven/NewsTargeted login card; dark mode via `html.nt-theme-dark`.
- Does not change OAuth start URL, password login, or MFA challenge flow.

## Paths

| Environment | Path |
|-------------|------|
| Live VPS | `/home/newstargeted.com/public_html/modules/MAS_AuthHub/` |
| Local mirror | `D:\OneDrive - v-man\Dokumenter\GitHub\MAS_AuthHub\` |
| GitHub | `https://github.com/master3395/MAS_AuthHub` |

Note: live module was ahead of GitHub `main` (1.0.14 vs older tagged main) when this branding landed. Branding files are the source of truth above.

## Secrets

Discord client secrets stay in CMSMS `config.php` / MAS_AuthHub provider settings. Do not commit secrets.
