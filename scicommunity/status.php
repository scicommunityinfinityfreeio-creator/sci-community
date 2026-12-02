<?php
// Status page: proves the local XAMPP server is running and can reach MySQL.
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth/includes/session.php';
start_secure_session();
$signedIn = $_SESSION['name'] ?? null;

$dbStatus = 'not connected';
$tables   = [];
try {
    $pdo      = get_db();
    $dbStatus = 'connected';
    $tables   = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    $dbStatus = 'error – check config.php';
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars(APP_NAME) ?> – Team Status</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<?php require __DIR__ . '/includes/pwa-head.php'; ?>
</head>
<body class="bg-light">
<main class="container py-5" style="max-width: 720px">
  <h1 class="h3 mb-1"><?= htmlspecialchars(APP_NAME) ?></h1>
  <p class="text-muted">ICT907 Capstone · team build status page (Week 6) · <a href="pages/welcome.php">Open the app</a></p>

  <ul class="list-group mb-4">
    <li class="list-group-item d-flex justify-content-between">
      <span>Web server / PHP</span><strong>running (PHP <?= PHP_VERSION ?>)</strong>
    </li>
    <li class="list-group-item d-flex justify-content-between">
      <span>Database</span>
      <strong class="<?= $dbStatus === 'connected' ? 'text-success' : 'text-danger' ?>"><?= htmlspecialchars($dbStatus) ?></strong>
    </li>
    <li class="list-group-item d-flex justify-content-between gap-3">
      <span>HTTPS</span><strong class="text-end"><?= htmlspecialchars(https_check()) ?></strong>
    </li>
    <li class="list-group-item d-flex justify-content-between">
      <span>Tables found</span><strong><?= count($tables) ?></strong>
    </li>
  </ul>

  <?php if ($tables): ?>
    <h2 class="h6">Tables</h2>
    <p class="small"><?= htmlspecialchars(implode(', ', $tables)) ?></p>
  <?php endif; ?>

  <h2 class="h6 mt-4">Signed in</h2>
  <p class="small"><?= $signedIn ? 'Yes, as ' . htmlspecialchars($signedIn) . ' · <a href="auth/logout.php">Sign out</a>' : 'No' ?></p>

  <h2 class="h6 mt-4">Parts added to the project</h2>
  <div class="list-group mb-4">
    <a class="list-group-item list-group-item-action" href="pages/welcome.php">Welcome and homepage <span class="text-muted small">(pages – Madan)</span></a>
    <a class="list-group-item list-group-item-action" href="pages/events.php">Events: search, Interested / Going <span class="text-muted small">(pages – Madan, needs Prakash's tables)</span></a>
    <a class="list-group-item list-group-item-action" href="auth/register.php">Create an account <span class="text-muted small">(auth – Amit, layout – Madan)</span></a>
    <a class="list-group-item list-group-item-action" href="auth/login.php">Sign in <span class="text-muted small">(auth – Amit, layout – Madan)</span></a>
    <a class="list-group-item list-group-item-action" href="auth/mfa-setup.php">Two-step sign-in setup <span class="text-muted small">(auth – Amit, signed-in users)</span></a>
    <a class="list-group-item list-group-item-action" href="pages/feed.php">Feed: post, comment, react, report, block <span class="text-muted small">(pages – Madan, Week 6, needs Prakash's tables)</span></a>
    <a class="list-group-item list-group-item-action" href="admin/moderation.php">Moderation queue <span class="text-muted small">(admin – Amit, Week 6, moderators)</span></a>
    <a class="list-group-item list-group-item-action" href="admin/roles.php">User roles <span class="text-muted small">(admin – Amit, Week 6, super admin)</span></a>
    <a class="list-group-item list-group-item-action" href="admin/audit-log.php">Audit log <span class="text-muted small">(admin – Amit, super admin only)</span></a>
    <a class="list-group-item list-group-item-action" href="pages/report-flow.html">Report and block design <span class="text-muted small">(pages – Komal, Week 6)</span></a>
    <a class="list-group-item list-group-item-action" href="pages/privacy-settings.html">Privacy settings design <span class="text-muted small">(pages – Komal, Week 6)</span></a>
    <a class="list-group-item list-group-item-action" href="pages/moderator-desktop.html">Moderator desktop design <span class="text-muted small">(pages – Komal, Week 6)</span></a>
    <a class="list-group-item list-group-item-action" href="pages/feed.html">Feed design <span class="text-muted small">(pages – Komal)</span></a>
    <a class="list-group-item list-group-item-action" href="pages/events-design.html">Events design <span class="text-muted small">(pages – Komal)</span></a>
    <a class="list-group-item list-group-item-action" href="pages/profile.html">Profile design <span class="text-muted small">(pages – Komal)</span></a>
    <a class="list-group-item list-group-item-action" href="pages/circles.html">Circles design <span class="text-muted small">(pages – Komal)</span></a>
  </div>
  <p class="small text-muted mb-0">Next: Prakash's tables for posts, comments, reactions, follows, circles, events and alerts (sql/03_...) · Product: SCI Community</p>
</main>
</body>
</html>
