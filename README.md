# SCI Community – main app (Week 7)

**Project:** Design and Evaluation of SCI Community: A Student Engagement Platform for Southern Cross Institute
The app runs locally with XAMPP and online at **https://sciconnect.free.nf** (InfinityFree, same code). Code is kept in this private GitHub repository.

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

**Week 6** (Dr Howard: continuous stand-ups, security for a PHP community site, one diagram with every feature)
- **Security** (Amit), see `scicommunity/docs/threat-list.md` and `permission-matrix.md`: six roles with a permission matrix checked on every request (no guest access); security headers (Content-Security-Policy with nonce, nosniff, no framing, noindex); strict sessions with 30 / 15 minute idle sign-out; pause after 10 failed sign-ins from one IP; two-step sign-in required for admin roles; CSRF helpers; report and block (`pages/actions/`); moderation queue (`admin/moderation.php`); user roles page (`admin/roles.php`); audit log for the super admin only; safe image uploads (`includes/upload.php`); no folder listings (`.htaccess`), `robots.txt`.
- **Feed** (Madan): `pages/feed.php` with posts, comments, reactions, delete own post, report and block; two columns on desktops. The menu now opens it.
- **Designs and research** (Komal): `pages/report-flow.html`, `pages/privacy-settings.html`, `pages/moderator-desktop.html`.
- **DevOps and AI** (Harjinder): HTTPS switch (`includes/https.php`, `FORCE_HTTPS` in config.php, shown on the status page); "Recommended for you" scoring (`includes/recommend.php`); `docs/system-architecture.png` with every feature; `docs/risk-register.md`; `docs/ai-recommender-plan.md`.

- **Database and BI** (Prakash): `sql/03_community_tables.sql` (circles, posts, comments, reactions, follows, events, RSVPs, alerts, interests, with sample data), `sql/05_bi_views.sql` (evaluation metrics), `docs/er-diagram.png`, `docs/bi-metrics.md`. The feed and events now show real data.

**Week 7** (the app is now complete for the MVP: every menu page is real)
- **Circles** (`pages/circles.php`): browse and search by category, join and leave, start a circle (you become its organiser), "Recommended for you" from the recommender, and each circle's page with members, posts and upcoming events.
- **Profile** (`pages/profile.php`): campus and interests, privacy settings (all members, my circles, only me; show my events), followers and following, my circles and events. Other people's profiles are shown only as far as their privacy setting allows, checked on the server; unknown or hidden profiles give the same 404. Follow, block and report. "People you may know" matches students by campus and shared interests (study buddy matching).
- **Campus alerts** (`pages/alerts.php`): staff post an alert for one campus or both, for a set number of hours, and can end it early; the home page shows the alerts for your campus.
- **New event** (`pages/event-new.php`): staff create events, optionally for a circle.
- **Home** now shows real alerts, the next events and recommended circles; the menu opens the real Circles and Profile pages.

## SQL scripts (run in number order)

| Script | Creates |
|---|---|
| `sql/00_create_database.sql` | the `scicommunity` database |
| `sql/01_security_tables.sql` | roles, users, audit_log (Amit, Week 4) |
| `sql/02_mfa_tables.sql` | two-step sign-in columns and recovery codes (Amit, Week 5) |
| `sql/03_community_tables.sql` | interests, circles, posts, comments, reactions, follows, events, RSVPs, alerts + sample data (Prakash, Week 6) |
| `sql/04_security_week6.sql` | moderator, IT and super admin roles, privacy columns, login_attempts, reports, user_blocks (Amit, Week 6) |
| `sql/05_bi_views.sql` | BI views for the evaluation (Prakash, Week 6) |

## Run it on XAMPP

1. Start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Double-click `setup-on-xampp.bat` (or copy `scicommunity` to `C:/xampp/htdocs/`, copy `config.sample.php` to `config.php`, and run the SQL scripts in phpMyAdmin in number order).
3. Open `http://localhost/scicommunity/` to use the app. The team status page (`http://localhost/scicommunity/status.php`) should say **Database: connected** and list the tables.
4. Register with an `@mysci.edu.au` email and sign in. On a new install the first account becomes the **super admin** (it can give other accounts roles at `admin/roles.php`); everyone after that is a student. Admin pages ask for two-step sign-in first.
5. Optional HTTPS: set `const FORCE_HTTPS = true;` in `config.php` and open `https://localhost/scicommunity/` (the browser warns once because XAMPP's certificate is self-signed).

`.htaccess` files stop anyone opening `config.php`, the SQL scripts, the notes or `auth/includes` in a browser.

## Online copy (InfinityFree)

Live at **https://sciconnect.free.nf** (account `if0_43592448`, database `if0_43592448_scicommunity` on `sql303.infinityfree.com`).

| File | What it does |
|---|---|
| `hosting/upload-to-infinityfree.bat` / `.ps1` | Double-click: asks for the hosting password once, writes `config.php` for the host, uploads the whole `scicommunity` folder to `htdocs` over FTP, then opens the setup page. Run it again after any change. |
| `hosting/install.php` | One-time database setup on the host (runs `sql/01` to `sql/05`, then locks itself with `install.lock`). The free plan does not allow database views, so `05_bi_views` is skipped there; the BI queries are in `docs/bi-metrics.md`. |

The first person to register on the live site becomes the super admin.
