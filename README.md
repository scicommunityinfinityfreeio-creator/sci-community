# SCI Community – main app (end of Week 5)

**Project:** Design and Evaluation of SCI Community: A Student Engagement Platform for Southern Cross Institute
The app runs locally with XAMPP only (Dr Howard, Week 5: no outside hosting).

| File / folder | What it is |
|---|---|
| `scicommunity/` | The app: PHP 8 + MySQL. Copy it to `C:/xampp/htdocs/scicommunity`, or use the setup file below. |
| `setup-on-xampp.bat` + `setup-helper.ps1` | One-click setup for any member with XAMPP: finds XAMPP, moves MySQL to a free port if 3306 is blocked, copies the app to htdocs, sets `DB_PORT` in `config.php`, runs the SQL scripts in number order, opens the app. Safe to run again (keeps `config.php` and data). |
| `SCI Community - How to Set Up on Your Laptop.pdf` | Longer setup guide with fixes for common problems. |
| `share/` | What to send members: the latest setup pack zip and the one-page "How to Run" guide. |

## What is in the app so far

**Week 4**
- **Main project folder and status page** (Harjinder): shared database connection (`db.php`), team status page at `http://localhost/scicommunity/status.php`.
- **Login and security** (Amit), `auth/`: register with an `@mysci.edu.au` email, hashed passwords, prepared statements, lockout after 5 wrong passwords, 20-minute idle timeout, CSRF tokens, four roles, audit log.
- **Page designs** (Komal), `pages/`: Home, Circles and Event detail.
- **Homepage and forms** (Madan): `pages/home.php` and the Bootstrap layouts of sign in and register.

**Week 5** (Dr Howard: a social community that works on phones)
- **Installable app** (Harjinder): `manifest.webmanifest`, `sw.js`, `offline.html`, `icons/`, `includes/pwa-head.php` (added to every PHP page). Install it from Chrome or Edge at localhost.
- **Architecture and user flow diagrams**: `docs/system-architecture.png` (Harjinder), `docs/user-flow.png` (Komal).
- **Two-step sign-in** (Amit): authenticator app codes, recovery codes, `auth/mfa-setup.php` and `auth/mfa-verify.php`; **audit log page** for admins at `admin/audit-log.php`. Notes and tests: `auth/SECURITY_NOTES_week5.md`.
- **Events page** (Madan): `pages/events.php`, search by keyword, category and date, Interested / Going; phone-first layout in `pages/css/madan-theme.css`.
- **Feed, events and profile designs** (Komal): `pages/feed.html`, `pages/events-design.html`, `pages/profile.html`, updated `pages/circles.html`.
- **Clean-up (end of Week 5):** `http://localhost/scicommunity/` opens the app (welcome page for visitors, homepage after sign-in); one shared top bar and menu on every page (`includes/shell.php`, `pages/css/shell.css`): Home, Feed, Events, Circles, Profile, at the bottom on phones and under the top bar on laptops. Two-step sign-in, the audit log (admins) and sign out are under My account on the homepage. Feed, Circles and Profile are marked as design previews.

**Still to come (Week 6):** Prakash's tables for posts, comments, reactions, follows, circles, events, RSVPs and alerts (`sql/03_...`). Until they exist, the Events page shows a message instead of events; then the feed page is built from Komal's design.

## SQL scripts (run in number order)

| Script | Creates |
|---|---|
| `sql/00_create_database.sql` | the `scicommunity` database |
| `sql/01_security_tables.sql` | roles, users, audit_log (Amit, Week 4) |
| `sql/02_mfa_tables.sql` | two-step sign-in columns and recovery codes (Amit, Week 5) |

## Run it on XAMPP

1. Start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Double-click `setup-on-xampp.bat` (or copy `scicommunity` to `C:/xampp/htdocs/`, copy `config.sample.php` to `config.php`, and run the SQL scripts in phpMyAdmin in number order).
3. Open `http://localhost/scicommunity/` to use the app. The team status page (`http://localhost/scicommunity/status.php`) should say **Database: connected** and list the tables.
4. Register with an `@mysci.edu.au` email and sign in. To test admin pages, run in phpMyAdmin: `UPDATE users SET role_id = 4 WHERE email = 'your.name@mysci.edu.au';` then sign out and in again.

`.htaccess` files stop anyone opening `config.php`, the SQL scripts, the notes or `auth/includes` in a browser.
