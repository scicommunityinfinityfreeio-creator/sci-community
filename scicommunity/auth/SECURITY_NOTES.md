# Security notes – Amit Thakur (Week 4)

Folder in the main project: `htdocs/scicommunity/auth` (run locally with XAMPP)

| Requirement | Where it is done |
|---|---|
| Passwords hashed, never stored in plain text | `password_hash()` / `password_verify()` in `includes/auth.php` |
| SQL injection protection | every query uses PDO prepared statements; emulated prepares are off in `db.php` |
| Session timeout | 20 minutes idle, `includes/session.php` |
| Session fixation | `session_regenerate_id(true)` after a successful login |
| Brute-force protection | account locked for 15 minutes after 5 wrong passwords |
| CSRF protection | hidden token on every form, checked with `hash_equals()` |
| XSS protection | all output passed through `htmlspecialchars()` |
| Roles | guest (1) < student (2) < staff (3) < admin (4); `require_role()` on protected pages |
| Audit log | `audit_log` table: user, action, detail, IP, time; `log_action()` in `includes/audit.php` |
| Data minimisation | only SCI email, name, campus and role are stored; the log keeps no message content |

## How to test
1. Run `sql/security_tables.sql` in phpMyAdmin.
2. Open `register.php`, create an account with an @mysci.edu.au email.
3. Check in phpMyAdmin that `password_hash` starts with `$2y$` (bcrypt), not the real password.
4. Try 5 wrong passwords – the 6th attempt says the account is locked.
5. Try `' OR '1'='1` as the email – login fails and `LOGIN_FAIL` appears in `audit_log`.
6. Leave the site idle for 20 minutes – you are signed out.

## Role plan for pilot features
| Feature | Guest | Student | Staff | Admin |
|---|---|---|---|---|
| View public events | ✔ | ✔ | ✔ | ✔ |
| Join circles, RSVP | | ✔ | ✔ | ✔ |
| Create events, post alerts | | | ✔ | ✔ |
| Manage users, view audit log | | | | ✔ |
