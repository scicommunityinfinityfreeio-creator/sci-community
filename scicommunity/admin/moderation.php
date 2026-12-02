<?php
/**
 * Moderator queue (Amit, Week 6).
 * Dr Howard: report a user or post, send it to the moderator queue, and record who handled the report
 * and what action they took. Moderators and the super admin only; two-step sign-in required.
 * Decisions: dismiss, hide the content (posts and comments), or warn the user. Every decision is logged.
 */
require_once __DIR__ . '/../auth/includes/auth.php';
start_secure_session();
require_permission('reports.handle');
require_admin_mfa();

$pdo = get_db();
$me  = (int) $_SESSION['user_id'];

/** Hides a post or comment if Prakash's table has an is_hidden column; returns whether it did. */
function hide_target(PDO $pdo, string $type, int $id): bool
{
    $table = ['post' => ['posts', 'post_id'], 'comment' => ['comments', 'comment_id']][$type] ?? null;
    if ($table === null) {
        return false;
    }
    $col = $pdo->prepare(
        "SELECT COUNT(*) FROM information_schema.columns
         WHERE table_schema = DATABASE() AND table_name = :t AND column_name = 'is_hidden'"
    );
    $col->execute([':t' => $table[0]]);
    if (!(int) $col->fetchColumn()) {
        return false;
    }
    // table and column names come from the fixed list above, never from the request
    $pdo->prepare("UPDATE {$table[0]} SET is_hidden = 1 WHERE {$table[1]} = :id")->execute([':id' => $id]);
    return true;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $reportId = filter_var($_POST['report_id'] ?? '', FILTER_VALIDATE_INT);
    $decision = $_POST['decision'] ?? '';
    $note     = mb_substr(trim((string) ($_POST['note'] ?? '')), 0, 300);
    $r = $pdo->prepare("SELECT * FROM reports WHERE report_id = :id AND status = 'open'");
    $r->execute([':id' => $reportId]);
    $report = $r->fetch();
    if ($report && in_array($decision, ['dismissed', 'content_hidden', 'user_warned'], true)) {
        if ($decision === 'content_hidden' && !hide_target($pdo, $report['target_type'], (int) $report['target_id'])) {
            $note = trim($note . ' (content could not be hidden automatically)');
        }
        $pdo->prepare(
            'UPDATE reports SET status = :s, handled_by = :me, handled_note = :n, handled_at = NOW() WHERE report_id = :id'
        )->execute([':s' => $decision, ':me' => $me, ':n' => $note === '' ? null : $note, ':id' => $reportId]);
        log_action($pdo, $me, 'MODERATION_ACTION', "report $reportId: $decision");
        $_SESSION['flash'] = 'Report ' . $reportId . ' handled.';
    }
    header('Location: moderation.php');
    exit;
}

$open = $pdo->query(
    "SELECT r.report_id, r.target_type, r.target_id, r.reason, r.note, r.created_at, u.full_name AS reporter
     FROM reports r JOIN users u ON u.user_id = r.reporter_id
     WHERE r.status = 'open' ORDER BY r.created_at"
)->fetchAll();
$done = $pdo->query(
    "SELECT r.report_id, r.target_type, r.target_id, r.status, r.handled_note, r.handled_at, m.full_name AS handler
     FROM reports r LEFT JOIN users m ON m.user_id = r.handled_by
     WHERE r.status <> 'open' ORDER BY r.handled_at DESC LIMIT 20"
)->fetchAll();
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
$labels = ['spam' => 'Spam', 'harassment' => 'Harassment', 'hate' => 'Hate speech',
           'false_information' => 'False information', 'privacy' => 'Privacy', 'other' => 'Other'];
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Moderation – SCI Community</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="../pages/css/madan-theme.css" rel="stylesheet">
<?php require __DIR__ . '/../includes/pwa-head.php'; ?>
</head>
<body>
<?php require_once __DIR__ . '/../includes/shell.php'; shell_top(''); ?>
<main class="container sc-page py-4">
  <h1 class="h4 fw-bold">Moderation queue</h1>
  <p class="text-secondary small"><?= count($open) ?> open reports · oldest first · every decision is written to the audit log</p>
  <?php if ($flash): ?><div class="alert alert-success py-2"><?= e($flash) ?></div><?php endif; ?>

  <?php foreach ($open as $r): ?>
    <div class="card mb-3">
      <div class="card-body">
        <div class="d-flex justify-content-between flex-wrap gap-2">
          <strong><?= e(ucfirst($r['target_type'])) ?> #<?= (int) $r['target_id'] ?></strong>
          <span class="badge text-bg-warning"><?= e($labels[$r['reason']] ?? $r['reason']) ?></span>
        </div>
        <p class="small text-secondary mb-2">Reported by <?= e($r['reporter']) ?> · <?= e($r['created_at']) ?></p>
        <?php if ($r['note']): ?><p class="mb-2"><?= e($r['note']) ?></p><?php endif; ?>
        <form method="post" class="row g-2">
          <?= csrf_field() ?>
          <input type="hidden" name="report_id" value="<?= (int) $r['report_id'] ?>">
          <div class="col-12 col-md-6"><input class="form-control form-control-sm" name="note" maxlength="300" placeholder="Note (optional)"></div>
          <div class="col-12 col-md-6 d-flex gap-2 flex-wrap">
            <button class="btn btn-sm btn-outline-secondary" name="decision" value="dismissed">Dismiss</button>
            <button class="btn btn-sm btn-outline-danger" name="decision" value="content_hidden">Hide content</button>
            <button class="btn btn-sm btn-outline-dark" name="decision" value="user_warned">Warn user</button>
          </div>
        </form>
      </div>
    </div>
  <?php endforeach; ?>
  <?php if (!$open): ?><p class="text-secondary">Nothing to review.</p><?php endif; ?>

  <h2 class="h6 fw-bold mt-4">Recently handled</h2>
  <div class="table-responsive">
    <table class="table table-sm bg-white">
      <thead><tr><th>Report</th><th>Decision</th><th>By</th><th>When</th><th>Note</th></tr></thead>
      <tbody>
      <?php foreach ($done as $d): ?>
        <tr>
          <td class="small"><?= e(ucfirst($d['target_type'])) ?> #<?= (int) $d['target_id'] ?></td>
          <td class="small"><?= e(str_replace('_', ' ', $d['status'])) ?></td>
          <td class="small"><?= e($d['handler'] ?? '') ?></td>
          <td class="small text-nowrap"><?= e($d['handled_at']) ?></td>
          <td class="small"><?= e($d['handled_note'] ?? '') ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$done): ?><tr><td colspan="5" class="text-secondary small">None yet.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</main>
<?php shell_bottom(); ?>
</body>
</html>
