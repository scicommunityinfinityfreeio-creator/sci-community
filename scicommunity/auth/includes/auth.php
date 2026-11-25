<?php
/**
 * Registration, login, two-step sign-in and role checks for SCI Community.
 * Week 5 changes (Amit): two-step sign-in with an authenticator app (TOTP),
 * one-time recovery codes, and redirects that work from any folder (e.g. /admin).
 * Every query uses prepared statements and passwords are stored only as password_hash() output.
 */

require_once __DIR__ . '/../../db.php';   // shared connection from the main project folder (scicommunity/db.php)
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/audit.php';
require_once __DIR__ . '/totp.php';

const ROLE_GUEST   = 1;
const ROLE_STUDENT = 2;
const ROLE_STAFF   = 3;
const ROLE_ADMIN   = 4;

const MAX_FAILED_LOGINS = 5;
const LOCKOUT_MINUTES   = 15;
const MFA_PENDING_LIMIT = 300;   // seconds allowed between password step and code step
const MFA_MAX_TRIES     = 5;

/** URL of a page relative to the project root, e.g. app_url('auth/login.php'), from any folder. */
function app_url(string $path): string
{
    $root   = str_replace('\\', '/', realpath(__DIR__ . '/../..'));
    $script = str_replace('\\', '/', realpath($_SERVER['SCRIPT_FILENAME'] ?? ''));
    $base   = $_SERVER['SCRIPT_NAME'] ?? '/';
    if ($script !== '' && str_starts_with($script, $root)) {
        $base = substr($base, 0, strlen($base) - strlen(substr($script, strlen($root))));
    } else {
        $base = rtrim(dirname($base), '/');
    }
    return rtrim($base, '/') . '/' . ltrim($path, '/');
}

/**
 * Creates a student account. Returns an error message, or null on success.
 */
function register_user(PDO $pdo, string $name, string $email, string $password): ?string
{
    $name  = trim($name);
    $email = strtolower(trim($email));

    if ($name === '' || mb_strlen($name) > 100) {
        return 'Please enter your full name.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !str_ends_with($email, '@mysci.edu.au')) {
        return 'Please use your SCI student email (@mysci.edu.au).';
    }
    if (strlen($password) < 10) {
        return 'Password must be at least 10 characters.';
    }

    $check = $pdo->prepare('SELECT 1 FROM users WHERE email = :email');
    $check->execute([':email' => $email]);
    if ($check->fetchColumn()) {
        return 'An account with this email already exists.';
    }

    $insert = $pdo->prepare(
        'INSERT INTO users (full_name, email, password_hash, role_id) VALUES (:name, :email, :hash, :role)'
    );
    $insert->execute([
        ':name'  => $name,
        ':email' => $email,
        ':hash'  => password_hash($password, PASSWORD_DEFAULT),
        ':role'  => ROLE_STUDENT,
    ]);
    log_action($pdo, (int) $pdo->lastInsertId(), 'REGISTER');
    return null;
}

/**
 * Step 1: checks the email and password.
 * Returns null when signed in, 'MFA_REQUIRED' when the user must now enter an authenticator code,
 * or an error message.
 */
function login_user(PDO $pdo, string $email, string $password): ?string
{
    $generic = 'Email or password is incorrect.';   // same message either way, so emails cannot be guessed
    $email   = strtolower(trim($email));

    $stmt = $pdo->prepare(
        'SELECT user_id, full_name, password_hash, role_id, failed_logins, locked_until, mfa_enabled
         FROM users WHERE email = :email'
    );
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch();

    if (!$user) {
        log_action($pdo, null, 'LOGIN_FAIL', 'unknown email');
        return $generic;
    }
    if ($user['locked_until'] !== null && strtotime($user['locked_until']) > time()) {
        log_action($pdo, (int) $user['user_id'], 'LOGIN_BLOCKED');
        return 'Too many attempts. Please try again in ' . LOCKOUT_MINUTES . ' minutes.';
    }
    if (!password_verify($password, $user['password_hash'])) {
        record_failed_login($pdo, $user);
        return $generic;
    }

    if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
        $pdo->prepare('UPDATE users SET password_hash = :h WHERE user_id = :id')
            ->execute([':h' => password_hash($password, PASSWORD_DEFAULT), ':id' => $user['user_id']]);
    }

    if ((int) $user['mfa_enabled'] === 1) {
        // Password is right, but nobody is signed in until the code is checked.
        session_regenerate_id(true);
        $_SESSION['mfa_user']    = (int) $user['user_id'];
        $_SESSION['mfa_started'] = time();
        $_SESSION['mfa_tries']   = 0;
        log_action($pdo, (int) $user['user_id'], 'LOGIN_PASSWORD_OK', 'waiting for authenticator code');
        return 'MFA_REQUIRED';
    }

    complete_login($pdo, (int) $user['user_id']);
    return null;
}

function record_failed_login(PDO $pdo, array $user): void
{
    $fails  = $user['failed_logins'] + 1;
    $locked = $fails >= MAX_FAILED_LOGINS ? date('Y-m-d H:i:s', time() + LOCKOUT_MINUTES * 60) : null;
    $pdo->prepare('UPDATE users SET failed_logins = :f, locked_until = :l WHERE user_id = :id')
        ->execute([':f' => $locked ? 0 : $fails, ':l' => $locked, ':id' => $user['user_id']]);
    log_action($pdo, (int) $user['user_id'], 'LOGIN_FAIL');
}

/** Final step for every successful sign-in (with or without two-step). */
function complete_login(PDO $pdo, int $userId): void
{
    $stmt = $pdo->prepare('SELECT user_id, full_name, role_id FROM users WHERE user_id = :id');
    $stmt->execute([':id' => $userId]);
    $user = $stmt->fetch();

    $pdo->prepare('UPDATE users SET failed_logins = 0, locked_until = NULL, last_login_at = NOW() WHERE user_id = :id')
        ->execute([':id' => $userId]);

    unset($_SESSION['mfa_user'], $_SESSION['mfa_started'], $_SESSION['mfa_tries']);
    session_regenerate_id(true);   // stops session fixation
    $_SESSION['user_id'] = (int) $user['user_id'];
    $_SESSION['name']    = $user['full_name'];
    $_SESSION['role_id'] = (int) $user['role_id'];
    log_action($pdo, $userId, 'LOGIN_OK');
}

/**
 * Step 2: checks an authenticator code (or a recovery code) for the user waiting in $_SESSION['mfa_user'].
 * Returns null when signed in, or an error message.
 */
function verify_mfa_login(PDO $pdo, string $code): ?string
{
    $userId = $_SESSION['mfa_user'] ?? null;
    if ($userId === null || time() - ($_SESSION['mfa_started'] ?? 0) > MFA_PENDING_LIMIT) {
        unset($_SESSION['mfa_user'], $_SESSION['mfa_started'], $_SESSION['mfa_tries']);
        return 'EXPIRED';
    }
    $_SESSION['mfa_tries'] = ($_SESSION['mfa_tries'] ?? 0) + 1;
    if ($_SESSION['mfa_tries'] > MFA_MAX_TRIES) {
        log_action($pdo, $userId, 'MFA_TOO_MANY_TRIES');
        unset($_SESSION['mfa_user'], $_SESSION['mfa_started'], $_SESSION['mfa_tries']);
        return 'EXPIRED';
    }

    $stmt = $pdo->prepare('SELECT mfa_secret, mfa_last_step FROM users WHERE user_id = :id AND mfa_enabled = 1');
    $stmt->execute([':id' => $userId]);
    $row = $stmt->fetch();
    if (!$row) {
        return 'Two-step sign-in is not set up for this account.';
    }

    $step = totp_verify($row['mfa_secret'], $code, $row['mfa_last_step'] === null ? null : (int) $row['mfa_last_step']);
    if ($step !== null) {
        $pdo->prepare('UPDATE users SET mfa_last_step = :s WHERE user_id = :id')->execute([':s' => $step, ':id' => $userId]);
        log_action($pdo, $userId, 'MFA_OK');
        complete_login($pdo, $userId);
        return null;
    }
    if (use_recovery_code($pdo, $userId, $code)) {
        log_action($pdo, $userId, 'MFA_RECOVERY_CODE_USED');
        complete_login($pdo, $userId);
        return null;
    }
    log_action($pdo, $userId, 'MFA_FAIL');
    return 'That code is not right. Check the time on your phone and try the newest code.';
}

function use_recovery_code(PDO $pdo, int $userId, string $code): bool
{
    $code = strtoupper(trim($code));
    if (!preg_match('/^[A-Z0-9]{4}-?[A-Z0-9]{4}$/', $code)) {
        return false;
    }
    $code = substr(str_replace('-', '', $code), 0, 4) . '-' . substr(str_replace('-', '', $code), 4);
    $stmt = $pdo->prepare('SELECT code_id, code_hash FROM mfa_recovery_codes WHERE user_id = :id AND used_at IS NULL');
    $stmt->execute([':id' => $userId]);
    foreach ($stmt->fetchAll() as $row) {
        if (password_verify($code, $row['code_hash'])) {
            $pdo->prepare('UPDATE mfa_recovery_codes SET used_at = NOW() WHERE code_id = :c')->execute([':c' => $row['code_id']]);
            return true;
        }
    }
    return false;
}

/** Turns two-step sign-in on and returns the recovery codes to show the user once. */
function enable_mfa(PDO $pdo, int $userId, string $secretB32, int $step): array
{
    $pdo->beginTransaction();
    $pdo->prepare('UPDATE users SET mfa_enabled = 1, mfa_secret = :s, mfa_last_step = :st WHERE user_id = :id')
        ->execute([':s' => $secretB32, ':st' => $step, ':id' => $userId]);
    $pdo->prepare('DELETE FROM mfa_recovery_codes WHERE user_id = :id')->execute([':id' => $userId]);
    $codes = make_recovery_codes();
    $ins = $pdo->prepare('INSERT INTO mfa_recovery_codes (user_id, code_hash) VALUES (:id, :h)');
    foreach ($codes as $c) {
        $ins->execute([':id' => $userId, ':h' => password_hash($c, PASSWORD_DEFAULT)]);
    }
    $pdo->commit();
    log_action($pdo, $userId, 'MFA_ENABLED');
    return $codes;
}

function disable_mfa(PDO $pdo, int $userId): void
{
    $pdo->prepare('UPDATE users SET mfa_enabled = 0, mfa_secret = NULL, mfa_last_step = NULL WHERE user_id = :id')
        ->execute([':id' => $userId]);
    $pdo->prepare('DELETE FROM mfa_recovery_codes WHERE user_id = :id')->execute([':id' => $userId]);
    log_action($pdo, $userId, 'MFA_DISABLED');
}

function current_role(): int
{
    return $_SESSION['role_id'] ?? ROLE_GUEST;
}

/**
 * Put at the top of any protected page, e.g. require_role(ROLE_STAFF) on "post an alert".
 * Higher roles include the rights of lower ones (admin > staff > student > guest).
 */
function require_role(int $minimum): void
{
    if (current_role() < $minimum) {
        if (isset($_SESSION['user_id'])) {
            log_action(get_db(), $_SESSION['user_id'], 'ACCESS_DENIED', $_SERVER['REQUEST_URI'] ?? '');
            http_response_code(403);
            exit('You do not have permission to view this page.');
        }
        header('Location: ' . app_url('auth/login.php'));
        exit;
    }
}

function logout_user(PDO $pdo): void
{
    if (isset($_SESSION['user_id'])) {
        log_action($pdo, $_SESSION['user_id'], 'LOGOUT');
    }
    $_SESSION = [];
    session_destroy();
}
