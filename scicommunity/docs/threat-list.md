# SCI Community – Threat list (Amit Thakur, Week 6)

A PHP and MySQL community site with posts and comments is one of the most attacked kinds of web app
(Dr Howard, Week 6). This table lists the threats we address in the MVP and how.

| # | Threat | What could happen | How SCI Community addresses it | Where |
|---|---|---|---|---|
| T1 | SQL injection | A post, comment or form field changes a database query and reads or deletes data | Prepared statements for every query; real (not emulated) prepares; table names never come from input | `db.php`, every page |
| T2 | Cross-site scripting (XSS) | A post carries JavaScript that runs in other students' browsers | All output escaped with `e()`; Content-Security-Policy allows only our own scripts and nonce-tagged inline scripts; posts are plain text | `security.php`, `feed.php` |
| T3 | Cross-site request forgery (CSRF) | A fake page makes a signed-in student post, follow or change an RSVP without knowing | Secret random token in every form that changes data, checked with `hash_equals()`; rejects are logged as `CSRF_REJECTED` | `security.php`, all forms |
| T4 | Password guessing | Someone tries many passwords on one account or many accounts | Lockout after 5 wrong passwords; pause after 10 failures from one IP in 15 minutes; same message for wrong email or password | `auth.php` |
| T5 | Stolen password | An attacker signs in with a leaked password | Two-step sign-in (authenticator app), required for admin roles; one-time recovery codes stored only as hashes | `totp.php`, `mfa-*.php` |
| T6 | Session hijacking or fixation | Someone reuses another person's session cookie | Cookie is HttpOnly, SameSite and Secure on HTTPS; strict session mode; new session id at sign-in and on role change; idle sign-out 30 / 15 minutes | `session.php` |
| T7 | Broken access control | A student changes `profile_id=15` to `16`, or opens an admin page | Permission matrix checked on the server for every request; denials logged as `ACCESS_DENIED` | `permissions.php` |
| T8 | Malicious upload | An SVG with JavaScript, a disguised script, or a huge file | Only JPG, PNG, WebP checked by the real file bytes; 2 MB limit; server-made names; stored outside the web folder | `upload.php` |
| T9 | Clickjacking | Another site shows our pages in a hidden frame | `X-Frame-Options: DENY` and `frame-ancestors 'none'` | `security.php`, `.htaccess` |
| T10 | Information leaks | Folder lists, PHP version or config files visible in the browser | `Options -Indexes`; `X-Powered-By` removed; `.htaccess` blocks config, SQL, notes and logs | `.htaccess` |
| T11 | Search engines indexing profiles | Student names and posts appear in search results | `X-Robots-Tag: noindex` and `robots.txt`; profile visibility setting (members, circles, only me) | `security.php`, `04_security_week6.sql` |
| T12 | Abuse between users | Harassment or spam in posts and comments | Report and block; moderator queue records who handled each report and what they did | `report.php`, `block.php`, `moderation.php` |
| T13 | No evidence after an incident | Nobody can tell who did what | Audit log of sign-ins, failures, role changes, moderation and denied access; super admin only; passwords, codes and secrets are never logged | `audit.php`, `audit-log.php` |
| T14 | Data in transit | Passwords read on the network | HTTPS on XAMPP (Harjinder's setup); HSTS sent only once HTTPS is on; MySQL listens on localhost only | `https.php`, `my.ini` |

**Not in the MVP (future work):** a web application firewall, automatic CVE scanning of PHP versions,
MAC-address based guest Wi-Fi accounts (Dr Howard's networking challenge).
