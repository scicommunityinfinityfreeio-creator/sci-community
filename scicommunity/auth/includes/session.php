<?php
/**
 * Secure session handling.
 *  - cookie is HttpOnly and SameSite=Lax (Secure when the site runs on HTTPS)
 *  - session id is regenerated at login and whenever the role changes (see auth.php)
 *  - strict mode: PHP refuses session ids it did not create itself (Week 6)
 *  - idle timeout (Week 6, Dr Howard): 15 minutes for admin, moderator, IT and super admin,
 *    30 minutes for students and staff
 *  - security headers are sent on every page (security.php, Week 6)
 */

require_once __DIR__ . '/../../db.php';
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/permissions.php';
require_once __DIR__ . '/../../includes/https.php';   // Harjinder, Week 6

const SESSION_IDLE_STUDENT = 30 * 60;
const SESSION_IDLE_ADMIN   = 15 * 60;

function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    enforce_https();            // Week 6: http -> https when FORCE_HTTPS is on
    send_security_headers();
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_name('scic_session');
    session_start();

    // Idle timeout, shorter for accounts that can change other people's data
    $now   = time();
    $limit = is_privileged_role((int) ($_SESSION['role_id'] ?? 0)) ? SESSION_IDLE_ADMIN : SESSION_IDLE_STUDENT;
    if (isset($_SESSION['user_id'], $_SESSION['last_seen']) && ($now - $_SESSION['last_seen']) > $limit) {
        $_SESSION = [];
        session_destroy();
        session_start();
        session_regenerate_id(true);
        $_SESSION['flash'] = 'You were signed out after ' . ($limit / 60) . ' minutes of inactivity.';
    }
    $_SESSION['last_seen'] = $now;
    refresh_role(get_db());
}

/** One CSRF token per session, checked on every POST form. */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function check_csrf(?string $token): bool
{
    return is_string($token) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
}

/**
 * Week 6: re-reads the signed-in user's role from the database, so a role change takes effect at once,
 * and gives the session a new id when it changes.
 */
function refresh_role(PDO $pdo): void
{
    if (!isset($_SESSION['user_id'])) {
        return;
    }
    $stmt = $pdo->prepare('SELECT role_id FROM users WHERE user_id = :id');
    $stmt->execute([':id' => $_SESSION['user_id']]);
    $role = $stmt->fetchColumn();
    if ($role === false) {             // account deleted: sign out
        $_SESSION = [];
        session_destroy();
        return;
    }
    if ((int) $role !== (int) ($_SESSION['role_id'] ?? 0)) {
        session_regenerate_id(true);
        $_SESSION['role_id'] = (int) $role;
    }
}
