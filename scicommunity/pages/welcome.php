<?php
// Welcome page for visitors who are not signed in (Week 5 clean-up of Madan's homepage hero).
require_once __DIR__ . '/../auth/includes/session.php';
require_once __DIR__ . '/../includes/shell.php';
start_secure_session();
if (!empty($_SESSION['user_id'])) {
    header('Location: home.php');
    exit;
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>SCI Community</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="css/madan-theme.css" rel="stylesheet">
<?php require __DIR__ . '/../includes/pwa-head.php'; ?>
</head>
<body>
<?php shell_top('', false); ?>

<main class="container sc-welcome py-4">
  <h1 class="fw-bold mb-2">Find your people at SCI</h1>
  <p class="text-secondary mb-4">Interest circles, campus events and campus news in one place, only for SCI students and staff.</p>

  <div class="d-grid gap-2 mb-4">
    <a class="btn btn-sc btn-lg" href="../auth/register.php">Create an account</a>
    <a class="btn btn-outline-secondary btn-lg" href="../auth/login.php">Sign in</a>
  </div>

  <ul class="sc-points list-unstyled">
    <li><span aria-hidden="true">👥</span><div><b>Circles</b><small>Small groups for study, sport, culture and tech.</small></div></li>
    <li><span aria-hidden="true">📅</span><div><b>Events</b><small>See what is on and mark Interested or Going.</small></div></li>
    <li><span aria-hidden="true">🔔</span><div><b>Campus news</b><small>Alerts from SCI staff, on time.</small></div></li>
  </ul>
</main>

<?php shell_bottom(); ?>
</body>
</html>
