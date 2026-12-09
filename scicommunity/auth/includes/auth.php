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
const IP_MAX_FAILS      = 10;   // Week 6: failed sign-ins allowed from one IP address ...
const IP_WINDOW_MINUTES = 15;   // ... within this many minutes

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

    // Week 6: on a brand-new install the first person to register becomes the super admin (sample accounts
    // from sql/03 cannot sign in, so they do not count); everyone after is a student.
    $first = (int) $pdo->query('SELECT COUNT(*) FROM users WHERE role_id = 7')->fetchColumn() === 0;

    $insert = $pdo->prepare(
        'INSERT INTO users (full_name, email, password_hash, role_id) VALUES (:name, :email, :hash, :role)'
    );
    $insert->execute([
        ':name'  => $name,
        ':email' => $email,
        ':hash'  => password_hash($password, PASSWORD_DEFAULT),
        ':role'  => $first ? ROLE_SUPER_ADMIN : ROLE_STUDENT,
    ]);
    log_action($pdo, (int) $pdo->lastInsertId(), 'REGISTER', $first ? 'first account: super admin' : null);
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

    // Week 6: slow down guessing from one network address, before the account is even looked up
    if (ip_is_throttled($pdo)) {
        log_action($pdo, null, 'LOGIN_THROTTLED', 'too many failed sign-ins from this IP');
        return 'Too many attempts. Please wait ' . IP_WINDOW_MINUTES . ' minutes and try again.';
    }

    $stmt = $pdo->prepare(
        'SELECT user_id, full_name, password_hash, role_id, failed_logins, locked_until, mfa_enabled
         FROM users WHERE email = :email'
    );
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch();

    if (!$user) {
        record_attempt($pdo, false);
        password_verify($password, '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG');   // same time as a real check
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

/** Week 6: one row per sign-in attempt, kept for the IP rate limit. */
function record_attempt(PDO $pdo, bool $ok): void
{
    $pdo->prepare('INSERT INTO login_attempts (ip_address, succeeded) VALUES (:ip, :ok)')
        ->execute([':ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown', ':ok' => $ok ? 1 : 0]);
}

function ip_is_throttled(PDO $pdo): bool
{
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM login_attempts
         WHERE ip_address = :ip AND succeeded = 0 AND attempted_at > NOW() - INTERVAL ' . IP_WINDOW_MINUTES . ' MINUTE'
    );
    $stmt->execute([':ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown']);
    return (int) $stmt->fetchColumn() >= IP_MAX_FAILS;
}

function record_failed_login(PDO $pdo, array $user): void
{
    record_attempt($pdo, false);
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

    record_attempt($pdo, true);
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
 * Higher roles include the rights of lower ones (super admin > web admin > staff, IT, moderator > student > guest).
 * Week 6: compares ranks (permissions.php), because the new role ids are not in rank order.
 * New pages use require_permission() instead.
 */
function require_role(int $minimum): void
{
    if (role_rank(current_role()) < role_rank($minimum)) {
        if (isset($_SESSION['user_id'])) {
            log_action(get_db(), $_SESSION['user_id'], 'ACCESS_DENIED', $_SERVER['REQUEST_URI'] ?? '');
            http_response_code(403);
            exit('You do not have permission to view this page.');
        }
        header('Location: ' . app_url('auth/login.php'));
        exit;
    }
}

/**
 * Week 6: changes a user's role (super admin only, see admin/roles.php). Logged as ROLE_CHANGED.
 * The changed user's next request picks up the new role (see refresh_role() in session.php).
 */
function change_role(PDO $pdo, int $actorId, int $userId, int $newRole): ?string
{
    if (!array_key_exists($newRole, ROLE_LABELS) || $newRole === ROLE_GUEST) {
        return 'Choose a valid role.';
    }
    if ($userId === $actorId) {
        return 'You cannot change your own role.';
    }
    $old = $pdo->prepare('SELECT role_id FROM users WHERE user_id = :id');
    $old->execute([':id' => $userId]);
    $oldRole = $old->fetchColumn();
    if ($oldRole === false) {
        return 'That account does not exist.';
    }
    $pdo->prepare('UPDATE users SET role_id = :r WHERE user_id = :id')->execute([':r' => $newRole, ':id' => $userId]);
    log_action($pdo, $actorId, 'ROLE_CHANGED', "user $userId: " . ROLE_LABELS[(int) $oldRole] . ' -> ' . ROLE_LABELS[$newRole]);
    return null;
}

/**
 * Week 6 (Dr Howard: required for administrators, offered to students): admin, moderator, IT and
 * super admin pages send the user to set up two-step sign-in first if it is not on yet.
 */
function require_admin_mfa(): void
{
    $stmt = get_db()->prepare('SELECT mfa_enabled FROM users WHERE user_id = :id');
    $stmt->execute([':id' => $_SESSION['user_id'] ?? 0]);
    if ((int) $stmt->fetchColumn() !== 1) {
        header('Location: ' . app_url('auth/mfa-setup.php?required=1'));
        exit;
    }
}

/**
 * Week 7 (FR-15): stops spam by limiting how many rows one user can add to a table in an hour.
 * $table and $column come from the fixed list below, never from the request.
 */
function over_hourly_limit(PDO $pdo, string $what, int $userId): bool
{
    $limits = [
        'posts'    => ['posts', 'user_id', 20],
        'comments' => ['comments', 'user_id', 20],
        'follows'  => ['follows', 'follower_id', 50],
    ];
    [$table, $col, $max] = $limits[$what];
    $st = $pdo->prepare("SELECT COUNT(*) FROM $table WHERE $col = :u AND created_at > NOW() - INTERVAL 1 HOUR");
    $st->execute([':u' => $userId]);
    if ((int) $st->fetchColumn() < $max) {
        return false;
    }
    log_action($pdo, $userId, 'RATE_LIMITED', $what);
    return true;
}

function logout_user(PDO $pdo): void
{
    if (isset($_SESSION['user_id'])) {
        log_action($pdo, $_SESSION['user_id'], 'LOGOUT');
    }
    $_SESSION = [];
    session_destroy();
}
