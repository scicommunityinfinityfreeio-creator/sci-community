<?php
/**
 * Secure session handling.
 *  - cookie is HttpOnly and SameSite=Lax (Secure when the site runs on HTTPS)
 *  - session id is regenerated at login (see auth.php)
 *  - users are logged out after SESSION_IDLE_LIMIT seconds without activity
 */

const SESSION_IDLE_LIMIT = 20 * 60;   // 20 minutes

function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_name('scic_session');
    session_start();

    // Idle timeout
    $now = time();
    if (isset($_SESSION['last_seen']) && ($now - $_SESSION['last_seen']) > SESSION_IDLE_LIMIT) {
        $_SESSION = [];
        session_destroy();
        session_start();
        $_SESSION['flash'] = 'You were signed out after 20 minutes of inactivity.';
    }
    $_SESSION['last_seen'] = $now;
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
