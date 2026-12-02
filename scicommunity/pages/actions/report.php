<?php
/**
 * Report a post, comment, user or event to the moderators (Amit, Week 6).
 * POST only, CSRF checked, one report per person per item. The report goes to admin/moderation.php.
 * Form fields: csrf, target_type, target_id, reason, note (optional), back (page to return to).
 */
require_once __DIR__ . '/../../auth/includes/auth.php';
start_secure_session();
require_permission('content.report');
require_csrf();

$pdo     = get_db();
$type    = $_POST['target_type'] ?? '';
$id      = filter_var($_POST['target_id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$reason  = $_POST['reason'] ?? '';
$note    = trim((string) ($_POST['note'] ?? ''));
$back    = safe_back($_POST['back'] ?? '');

$types   = ['post', 'comment', 'user', 'event'];
$reasons = ['spam', 'harassment', 'hate', 'false_information', 'privacy', 'other'];

if (!in_array($type, $types, true) || $id === false || !in_array($reason, $reasons, true) || mb_strlen($note) > 300) {
    $_SESSION['flash'] = 'The report could not be sent. Please choose a reason and try again.';
} else {
    $ins = $pdo->prepare(
        'INSERT IGNORE INTO reports (reporter_id, target_type, target_id, reason, note)
         VALUES (:me, :type, :id, :reason, :note)'
    );
    $ins->execute([':me' => $_SESSION['user_id'], ':type' => $type, ':id' => $id, ':reason' => $reason,
                   ':note' => $note === '' ? null : $note]);
    if ($ins->rowCount() === 1) {
        log_action($pdo, (int) $_SESSION['user_id'], 'CONTENT_REPORTED', "$type $id: $reason");
    }
    $_SESSION['flash'] = 'Thanks. A moderator will review this.';
}
header('Location: ' . $back);
exit;

/** Only allow going back to a page inside this app, never to another site. */
function safe_back(string $back): string
{
    return preg_match('~^[a-z0-9_\-/]+\.php(\?[a-z0-9_=&%\-]*)?(#[a-z0-9\-]+)?$~i', $back)
        ? app_url('pages/' . ltrim($back, '/'))
        : app_url('pages/feed.php');
}
