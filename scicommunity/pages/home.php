<?php
// Homepage – Madan Giri (Week 4), simplified in the Week 5 clean-up.
// Week 7: campus alerts, events and "Recommended for you" now come from the database.
// Signed-in users only; visitors go to the welcome page.
require_once __DIR__ . '/../auth/includes/auth.php';
require_once __DIR__ . '/../includes/shell.php';
require_once __DIR__ . '/../includes/recommend.php';
start_secure_session();
if (empty($_SESSION['user_id'])) {
    header('Location: welcome.php');
    exit;
}
$first = explode(' ', $_SESSION['name'] ?? 'there')[0];
$pdo   = get_db();
$me    = (int) $_SESSION['user_id'];
$alerts = $events = $recs = [];
try {
    $cs = $pdo->prepare('SELECT campus FROM users WHERE user_id = :me');
    $cs->execute([':me' => $me]);
    $myCampus = $cs->fetchColumn() ?: null;
    $al = $pdo->prepare("SELECT message, campus FROM alerts WHERE starts_at <= NOW() AND (ends_at IS NULL OR ends_at > NOW())
                         AND (campus = 'Both' OR :c1 IS NULL OR campus = :c2) ORDER BY starts_at DESC LIMIT 3");
    $al->execute([':c1' => $myCampus, ':c2' => $myCampus]);
    $alerts = $al->fetchAll();
    $events = $pdo->query('SELECT title, starts_at, campus, room FROM events WHERE starts_at >= NOW() ORDER BY starts_at LIMIT 3')->fetchAll();
    $mine = $pdo->prepare('SELECT i.name FROM user_interests ui JOIN interests i ON i.interest_id = ui.interest_id WHERE ui.user_id = :me');
    $mine->execute([':me' => $me]);
    $joined = $pdo->prepare('SELECT circle_id FROM circle_members WHERE user_id = :me');
    $joined->execute([':me' => $me]);
    $items = [];
    foreach ($pdo->query('SELECT c.circle_id, c.name, c.campus, (SELECT COUNT(*) FROM circle_members m WHERE m.circle_id = c.circle_id) AS members,
                                 (SELECT GROUP_CONCAT(i.name) FROM circle_interests ci JOIN interests i ON i.interest_id = ci.interest_id WHERE ci.circle_id = c.circle_id) AS tags
                          FROM circles c')->fetchAll() as $r) {
        $items[] = ['id' => (int) $r['circle_id'], 'title' => $r['name'], 'campus' => $r['campus'] === 'Both' ? ($myCampus ?? 'Both') : $r['campus'],
                    'tags' => $r['tags'] ? explode(',', $r['tags']) : [], 'members' => (int) $r['members']];
    }
    $recs = recommend(['tags' => $mine->fetchAll(PDO::FETCH_COLUMN), 'campus' => $myCampus,
                       'joined' => array_map('intval', $joined->fetchAll(PDO::FETCH_COLUMN))], $items, 2);
} catch (PDOException $ex) {
    // community tables not created yet: the page still shows the account links
}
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

  <?php foreach ($alerts as $a): ?>
    <div class="sc-alert-line" role="status"><b><?= e($a['campus'] === 'Both' ? 'Both campuses' : $a['campus']) ?>:</b> <?= e($a['message']) ?></div>
  <?php endforeach; ?>
  <?php if ($alerts): ?><p class="small mt-1 mb-0"><a href="alerts.php">All campus alerts</a></p><?php endif; ?>

  <div class="d-flex justify-content-between align-items-baseline mt-4 mb-2">
    <h2 class="h6 fw-bold mb-0">Happening soon</h2>
    <a class="small" href="events.php">See all events</a>
  </div>
  <div class="list-group sc-list">
    <?php foreach ($events as $ev): ?>
      <a href="events.php" class="list-group-item list-group-item-action">
        <strong><?= e($ev['title']) ?></strong><br><small class="text-secondary"><?= e(date('D j M · g:i a', strtotime($ev['starts_at']))) ?> · <?= e($ev['campus']) ?><?= $ev['room'] ? ' · ' . e($ev['room']) : '' ?></small>
      </a>
    <?php endforeach; ?>
    <?php if (!$events): ?><span class="list-group-item small text-secondary">No upcoming events yet.</span><?php endif; ?>
  </div>

  <?php if ($recs): ?>
    <div class="d-flex justify-content-between align-items-baseline mt-4 mb-2">
      <h2 class="h6 fw-bold mb-0">Recommended for you</h2>
      <a class="small" href="circles.php">All circles</a>
    </div>
    <div class="list-group sc-list">
      <?php foreach ($recs as $r): ?>
        <a href="circles.php?id=<?= (int) $r['id'] ?>" class="list-group-item list-group-item-action"><strong><?= e($r['title']) ?></strong><br>
          <small class="text-secondary"><?= e($r['why']) ?> · <?= (int) $r['members'] ?> members</small></a>
      <?php endforeach; ?>
    </div>
    <p class="small text-secondary mt-1">Pick your interests on <a href="profile.php#settings">your profile</a> to improve these.</p>
  <?php endif; ?>

  <h2 id="account" class="h6 fw-bold mt-4 mb-2">My account</h2>
  <div class="list-group sc-list">
    <a class="list-group-item list-group-item-action" href="profile.php#settings">Profile, interests and privacy</a>
    <a class="list-group-item list-group-item-action" href="../auth/mfa-setup.php">Two-step sign-in</a>
    <?php if (can('alert.post')): ?>
      <a class="list-group-item list-group-item-action" href="alerts.php">Post a campus alert <span class="badge text-bg-secondary ms-1">Staff</span></a>
    <?php endif; ?>
    <?php if (can('event.create')): ?>
      <a class="list-group-item list-group-item-action" href="event-new.php">Create an event <span class="badge text-bg-secondary ms-1">Staff</span></a>
    <?php endif; ?>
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
