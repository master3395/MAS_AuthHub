# Admin Discord SSO button missing after tip deploy

## Root cause (2026-12-08)

Live `/admin/login.php` had username/password only (no `mas-authhub-admin-sso` / Discord blurple button).

Diagnosis:

| Check | Result |
|-------|--------|
| HTML source | No `mas-authhub` / Discord SSO markup |
| Preference `mas_ah_enable_admin_sso` | `1` (when module force-loaded) |
| Discord provider enabled | yes (id 1, oauth2) |
| On-disk module | `1.0.15` |
| DB `cms_modules.version` | `1.0.14` |

CMSMS `ModuleOperations::_load_module()` refuses to load an installed module when the database version is older than `GetVersion()` and the module is not eligible for automatic upgrade. `LoadModules()` therefore skips MAS_AuthHub on the admin login request. The module constructor never runs, so `Mas_Ah_AdminLoginUi::registerHooks()` never attaches to `Core::LoginAttempted`, and the Smarty output filter never injects the Discord button.

This is not a disabled SSO setting, missing provider, or broken blurple template. It is version skew after deploying 1.0.15 files without upgrading the module row.

## Fix

1. Backup `modules/MAS_AuthHub` under `/home/backup`.
2. Run `ModuleOperations::UpgradeModule('MAS_AuthHub')` so DB version becomes `1.0.15` (CLI: `Test/upgrade_module_cli.php`).
3. Clear CMSMS cached files.
4. Confirm `/admin/login.php` HTML contains `mas-authhub-admin-sso` and Discord blurple markup.
5. Keep admin OAuth redirect under `/admin/` (1.0.15 redirect fix unchanged).

## Deploy rule

After any AuthHub tip that bumps `GetVersion()` / `moduleinfo.ini`, upgrade the module in CMSMS before relying on admin login hooks.
