<?php
/**
 * Block or unblock another user (Amit, Week 6).
 * A blocked user's posts and comments are hidden from the person who blocked them (feed.php reads user_blocks).
 * POST only, CSRF checked. Form fields: csrf, user_id, action (block | unblock), back.
 */
require_once __DIR__ . '/../../auth/includes/auth.php';
start_secure_session();
require_permission('user.block');
require_csrf();

$pdo    = get_db();
$me     = (int) $_SESSION['user_id'];
$target = filter_var($_POST['user_id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$back   = preg_match('~^[a-z0-9_\-/]+\.php$~i', $_POST['back'] ?? '') ? app_url('pages/' . $_POST['back']) : app_url('pages/feed.php');

if ($target === false || $target === $me) {
    $_SESSION['flash'] = 'That account cannot be blocked.';
} elseif (($_POST['action'] ?? '') === 'unblock') {
    $pdo->prepare('DELETE FROM user_blocks WHERE blocker_id = :me AND blocked_id = :t')->execute([':me' => $me, ':t' => $target]);
    log_action($pdo, $me, 'USER_UNBLOCKED', "user $target");
    $_SESSION['flash'] = 'Unblocked.';
} else {
    $exists = $pdo->prepare('SELECT 1 FROM users WHERE user_id = :t');
    $exists->execute([':t' => $target]);
    if ($exists->fetchColumn()) {
        $pdo->prepare('INSERT IGNORE INTO user_blocks (blocker_id, blocked_id) VALUES (:me, :t)')->execute([':me' => $me, ':t' => $target]);
        log_action($pdo, $me, 'USER_BLOCKED', "user $target");
    }
    // Same message either way, so blocking cannot be used to check which accounts exist
    $_SESSION['flash'] = 'Blocked. You will no longer see their posts or comments.';
}
header('Location: ' . $back);
exit;
