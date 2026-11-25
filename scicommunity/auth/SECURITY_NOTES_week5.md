# Security notes – Week 5 (Amit Thakur)

Dr Howard asked for MFA in the Week 5 workshop. This week adds **two-step sign-in with an authenticator app** and an **admin audit log page**.

## Files (paths inside the main project `htdocs/scicommunity`)

| File | What it does |
|---|---|
| `auth/includes/totp.php` | TOTP codes (RFC 6238, 6 digits, 30 seconds, HMAC-SHA1), Base32, recovery codes. No external library. |
| `auth/includes/auth.php` | Login now has two steps when two-step sign-in is on; `complete_login()`, `verify_mfa_login()`, `enable_mfa()`, `disable_mfa()`; `app_url()` so redirects work from `/admin`. |
| `auth/login.php` | Madan's layout. After the password, accounts with two-step sign-in go to `mfa-verify.php`; others go to the homepage. |
| `auth/mfa-verify.php` | Step 2: 6-digit code or a recovery code. 5 tries and 5 minutes, then back to sign-in. |
| `auth/mfa-setup.php` | Turn two-step sign-in on (QR code + key, confirm with a code, 8 recovery codes shown once) or off (needs a current code). |
| `admin/audit-log.php` | Admin only (`require_role(ROLE_ADMIN)`). Filter by action, email and date; 50 per page; viewing is logged as `AUDIT_VIEWED`. |
| `sql/mfa_tables.sql` | Adds `mfa_enabled`, `mfa_secret`, `mfa_last_step` to `users` and creates `mfa_recovery_codes`. Safe to run again. |

## Security decisions

- **Nobody is signed in after the password alone.** The session only holds `mfa_user` until the code is checked; `user_id` and `role_id` are set in `complete_login()`.
- **Codes cannot be reused.** The last accepted 30-second step is stored (`mfa_last_step`); the same or an older code is rejected.
- **Recovery codes are stored as hashes** (`password_hash`) and each works once. Gilsenan et al. (2023) found serious flaws in many authenticator apps' backup features, so recovery uses our own codes instead of app backups.
- **QR code is drawn in the browser** with qrcode.js, so the secret is never sent to an outside QR service.
- **Session ID changes** at each step (`session_regenerate_id`), and every step is written to the audit log (`LOGIN_PASSWORD_OK`, `MFA_OK`, `MFA_FAIL`, `MFA_RECOVERY_CODE_USED`, `MFA_ENABLED`, `MFA_DISABLED`).
- **Prototype limitation:** the TOTP secret is stored as plain Base32 in the database. A production version should encrypt it with a key kept outside the web folder.

## Make an admin account for testing

Register normally, then in phpMyAdmin (SQL tab):

```sql
UPDATE users SET role_id = 4 WHERE email = 'your.name@mysci.edu.au';
```

Sign out and in again so the new role is in your session.

## Test checklist (tick after running each one on XAMPP)

- [ ] Run `sql/mfa_tables.sql`; `users` has the three new columns
- [ ] Turn on two-step sign-in in `auth/mfa-setup.php` by scanning the QR code with a phone app
- [ ] Sign out, sign in: after the password you are asked for a code
- [ ] A wrong code shows an error; a correct code opens the homepage
- [ ] The same code used twice in a row is rejected the second time
- [ ] A recovery code signs you in once, then stops working
- [ ] A student opening `admin/audit-log.php` gets "You do not have permission"
- [ ] An admin sees the log, can filter by action, and sees their own `AUDIT_VIEWED` entry
