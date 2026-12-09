<?php
// Campus alerts – Week 7
// Everyone signed in sees the alerts that are on now (lift closures, train delays, room changes).
// Staff, web admins and the super admin can post an alert for one campus or both, for a set number of hours,
// and end it early. Posting and ending alerts is written to the audit log.
require_once __DIR__ . '/../auth/includes/auth.php';
require_once __DIR__ . '/../includes/shell.php';
start_secure_session();
require_permission('feed.view');

$pdo = get_db();
$me  = (int) $_SESSION['user_id'];
const CAMPUSES = ['Both', 'Fitzwilliam Street', 'George Street'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    require_permission('alert.post');
    if (($_POST['do'] ?? '') === 'post') {
        $msg   = trim((string) ($_POST['message'] ?? ''));
        $camp  = in_array($_POST['campus'] ?? '', CAMPUSES, true) ? $_POST['campus'] : 'Both';
        $hours = max(1, min(168, (int) ($_POST['hours'] ?? 24)));
        if ($msg === '' || mb_strlen($msg) > 300) {
            $_SESSION['flash'] = 'Alerts must be between 1 and 300 characters.';
        } else {
            $pdo->prepare('INSERT INTO alerts (message, campus, posted_by, starts_at, ends_at) VALUES (:m, :c, :me, NOW(), NOW() + INTERVAL :h HOUR)')
                ->execute([':m' => $msg, ':c' => $camp, ':me' => $me, ':h' => $hours]);
            log_action($pdo, $me, 'ALERT_POSTED', "alert " . $pdo->lastInsertId() . ", $camp, {$hours} h");
            $_SESSION['flash'] = 'Alert posted.';
        }
    } elseif (($_POST['do'] ?? '') === 'end') {
        $aid = (int) ($_POST['alert_id'] ?? 0);
        $pdo->prepare('UPDATE alerts SET ends_at = NOW() WHERE alert_id = :a AND (ends_at IS NULL OR ends_at > NOW())')->execute([':a' => $aid]);
        log_action($pdo, $me, 'ALERT_ENDED', "alert $aid");
    }
    header('Location: alerts.php');
    exit;
}

$active = $pdo->query('SELECT a.alert_id, a.message, a.campus, a.starts_at, a.ends_at, u.full_name
                       FROM alerts a LEFT JOIN users u ON u.user_id = a.posted_by
                       WHERE a.starts_at <= NOW() AND (a.ends_at IS NULL OR a.ends_at > NOW())
                       ORDER BY a.starts_at DESC')->fetchAll();
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <title>SCI Community – Campus alerts</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="css/madan-theme.css" rel="stylesheet">
<?php require __DIR__ . '/../includes/pwa-head.php'; ?>
</head>
<body>
<?php shell_top('home'); ?>
<main class="container sc-page py-3">
  <h1 class="h4 fw-bold mb-3">Campus alerts</h1>
  <?php if ($flash): ?><div class="alert alert-info py-2"><?= e($flash) ?></div><?php endif; ?>

  <?php foreach ($active as $a): ?>
    <div class="sc-alert-line d-flex justify-content-between gap-2 align-items-start">
      <div><b><?= e($a['campus'] === 'Both' ? 'Both campuses' : $a['campus']) ?>:</b> <?= e($a['message']) ?><br>
        <small>Posted by <?= e($a['full_name'] ?? 'SCI staff') ?><?= $a['ends_at'] ? ' · until ' . e(date('D j M, g:i a', strtotime($a['ends_at']))) : '' ?></small></div>
      <?php if (can('alert.post')): ?>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="do" value="end"><input type="hidden" name="alert_id" value="<?= (int) $a['alert_id'] ?>">
          <button class="btn btn-sm btn-outline-secondary">End</button></form>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>
  <?php if (!$active): ?><p class="text-secondary">No campus alerts right now.</p><?php endif; ?>

  <?php if (can('alert.post')): ?>
    <form method="post" class="card card-body mt-3"><?= csrf_field() ?><input type="hidden" name="do" value="post">
      <h2 class="h6 fw-bold">Post an alert</h2>
      <label class="form-label small" for="message">Message</label>
      <textarea class="form-control mb-2" id="message" name="message" rows="2" maxlength="300" placeholder="Level 2 lift is closed today. Use the stairs." required></textarea>
      <div class="row g-2 mb-2">
        <div class="col-7"><label class="form-label small" for="campus">Campus</label>
          <select class="form-select" id="campus" name="campus"><?php foreach (CAMPUSES as $c): ?><option><?= e($c) ?></option><?php endforeach; ?></select></div>
        <div class="col-5"><label class="form-label small" for="hours">Show for (hours)</label>
          <input class="form-control" type="number" id="hours" name="hours" min="1" max="168" value="24"></div>
      </div>
      <button class="btn btn-sc">Post alert</button>
    </form>
  <?php endif; ?>
</main>
<?php shell_bottom(); ?>
</body>
</html>
