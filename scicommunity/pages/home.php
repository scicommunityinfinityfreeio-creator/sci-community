<?php
// Homepage – Madan Giri (Week 4), simplified in the Week 5 clean-up.
// Signed-in users only; visitors go to the welcome page.
require_once __DIR__ . '/../auth/includes/session.php';
require_once __DIR__ . '/../includes/shell.php';
start_secure_session();
if (empty($_SESSION['user_id'])) {
    header('Location: welcome.php');
    exit;
}
$first   = explode(' ', $_SESSION['name'] ?? 'there')[0];
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>SCI Community – Home</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="css/madan-theme.css" rel="stylesheet">
<?php require __DIR__ . '/../includes/pwa-head.php'; ?>
</head>
<body>
<?php shell_top('home'); ?>

<main class="container sc-page py-3">
  <h1 class="h4 fw-bold mb-3">Hi <?= htmlspecialchars($first) ?> 👋</h1>

  <div id="alerts" class="sc-alert-line" role="status">
    <b>Fitzwilliam Street:</b> Level 2 lift is under maintenance today. Use the stairs or the George Street entrance.
  </div>

  <div class="d-flex justify-content-between align-items-baseline mt-4 mb-2">
    <h2 class="h6 fw-bold mb-0">Happening this week</h2>
    <a class="small" href="events.php">See all events</a>
  </div>
  <div class="list-group sc-list">
    <a href="events.php" class="list-group-item list-group-item-action">
      <strong>ICT907 study session</strong><br><small class="text-secondary">Thu 26 Nov · 5:00 pm · Room 2.04</small>
    </a>
    <a href="events.php" class="list-group-item list-group-item-action">
      <strong>New students' welcome lunch</strong><br><small class="text-secondary">Fri 27 Nov · 12:30 pm · George Street</small>
    </a>
  </div>
  <!-- These two events are sample text until Prakash's events table is ready. -->

  <h2 id="account" class="h6 fw-bold mt-4 mb-2">My account</h2>
  <div class="list-group sc-list">
    <a class="list-group-item list-group-item-action" href="../auth/mfa-setup.php">Two-step sign-in</a>
    <?php if (can('reports.handle')): ?>
      <a class="list-group-item list-group-item-action" href="../admin/moderation.php">Moderation queue <span class="badge text-bg-secondary ms-1">Moderator</span></a>
    <?php endif; ?>
    <?php if (can('roles.change')): ?>
      <a class="list-group-item list-group-item-action" href="../admin/roles.php">User roles <span class="badge text-bg-secondary ms-1">Super admin</span></a>
    <?php endif; ?>
    <?php if (can('audit.view')): ?>
      <a class="list-group-item list-group-item-action" href="../admin/audit-log.php">Audit log <span class="badge text-bg-secondary ms-1">Super admin</span></a>
    <?php endif; ?>
    <a class="list-group-item list-group-item-action text-danger" href="../auth/logout.php">Sign out</a>
  </div>
</main>

<?php shell_bottom(); ?>
</body>
</html>
