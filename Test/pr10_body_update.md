## Summary

- Frontend profile hub: SSO moves off Settings to a **Security** tab (`/profile?tab=security`) via `mams_security` action; upgrade heal patches nt-profile CMS content.
- **1.0.27:** **Update password** is back on the Security tab (dedicated form + `mams_changepassword` POST). AuthHub's MAMS consumer never declares `CAPABILITY_CHANGEPASSWD`, so MAMS stopped rendering password fields on Settings after the SSO split (regression from 1.0.26 intent).
- **1.0.28:** Security tab password form labels (**Password**, **Again**) and help text inherit light foreground on dark `nt-profile` (fixes low-contrast theme `label` rules).
- Connected provider chips show masked identity beside brand buttons (1.0.25).

## UX

- **Before (1.0.25):** MAMS changesettings echoed AuthHub connected providers above the member settings form on the Settings tab (password fields present via std consumer capabilities).
- **After (1.0.26):** Settings tab is MAMS profile fields only; Security tab hosts SSO connect/disconnect.
- **After (1.0.27):** Security tab also hosts Update password above connected providers; Settings stays profile-only.
- **After (1.0.28):** Password field labels match readable Security tab body copy on dark theme.

## Test plan

- [x] php Test/test_profile_security_tab.php
- [x] php Test/test_link_identity.php (if touched in branch)
- [x] CMS profile content includes Security tab (upgrade heal)
- [x] /assets/js/nt-profile-tabs.js updated for tab=security
- [x] Browser: Settings tab has no SSO block; Security tab shows Update password + providers with masked emails (screenshot redacted)
- [x] Browser: Security tab password labels readable on dark nt-profile (1.0.28)
- [ ] CMSMS admin: upgrade module to **1.0.28** on other sites using nt-profile

## Screenshots

Attach cropped Security tab with masked identities only (`Test/pr10-profile-security-password-sso.png`).