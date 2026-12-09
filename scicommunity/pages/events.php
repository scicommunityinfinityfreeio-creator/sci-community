<?php
// Events page – Madan Giri, Week 5
// Goes in htdocs/scicommunity/pages/events.php
// Browse and search upcoming events by text, category and date, and mark Interested or Going.
// Uses Prakash's tables `events` and `event_rsvps` (see page-notes-week5.txt for the columns).
require_once __DIR__ . '/../auth/includes/auth.php';
start_secure_session();

$pdo      = get_db();
$userId   = $_SESSION['user_id'] ?? null;
$q        = trim($_GET['q'] ?? '');
$category = trim($_GET['category'] ?? '');
$from     = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['from'] ?? '') ? $_GET['from'] : date('Y-m-d');
$notice   = null;

// Interested / Going buttons (signed-in users only). Clicking the same button again removes it.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$userId) {
        header('Location: ../auth/login.php');
        exit;
    }
    $status  = $_POST['status'] ?? '';
    $eventId = (int) ($_POST['event_id'] ?? 0);
    if (check_csrf($_POST['csrf'] ?? null) && in_array($status, ['interested', 'going'], true) && $eventId > 0) {
        $cur = $pdo->prepare('SELECT status FROM event_rsvps WHERE event_id = :e AND user_id = :u');
        $cur->execute([':e' => $eventId, ':u' => $userId]);
        if ($cur->fetchColumn() === $status) {
            $pdo->prepare('DELETE FROM event_rsvps WHERE event_id = :e AND user_id = :u')
                ->execute([':e' => $eventId, ':u' => $userId]);
        } else {
            $pdo->prepare('INSERT INTO event_rsvps (event_id, user_id, status) VALUES (:e, :u, :s)
                           ON DUPLICATE KEY UPDATE status = VALUES(status), responded_at = NOW()')
                ->execute([':e' => $eventId, ':u' => $userId, ':s' => $status]);
        }
    }
    header('Location: events.php?' . http_build_query(['q' => $q, 'category' => $category, 'from' => $from]));
    exit;
}

$events = [];
$categories = [];
try {
    $categories = $pdo->query('SELECT DISTINCT category FROM events ORDER BY category')->fetchAll(PDO::FETCH_COLUMN);

    $sql = "SELECT e.event_id, e.title, e.description, e.category, e.starts_at, e.campus, e.room,
                   SUM(r.status = 'interested') AS interested, SUM(r.status = 'going') AS going,
                   MAX(CASE WHEN r.user_id = :me THEN r.status END) AS my_status
            FROM events e
            LEFT JOIN event_rsvps r ON r.event_id = e.event_id
            WHERE e.starts_at >= :from";
    $params = [':me' => $userId ?? 0, ':from' => $from . ' 00:00:00'];
    if ($q !== '') {
        $sql .= ' AND (e.title LIKE :q1 OR e.description LIKE :q2)';
        $params[':q1'] = $params[':q2'] = '%' . $q . '%';
    }
    if ($category !== '') {
        $sql .= ' AND e.category = :cat';
        $params[':cat'] = $category;
    }
    $sql .= ' GROUP BY e.event_id ORDER BY e.starts_at LIMIT 60';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $events = $stmt->fetchAll();
} catch (PDOException $ex) {
    // Table not created yet: Prakash's SQL script adds `events` and `event_rsvps`.
    $notice = 'The events tables are not in the database yet. Run Prakash\'s SQL script, then reload this page.';
}

function chip_link(string $cat, string $q, string $from): string
{
    return htmlspecialchars('events.php?' . http_build_query(['q' => $q, 'category' => $cat, 'from' => $from]));
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <title>SCI Community – Events</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="css/madan-theme.css" rel="stylesheet">
<?php require __DIR__ . '/../includes/pwa-head.php'; ?>
</head>
<body>
<?php require_once __DIR__ . '/../includes/shell.php'; shell_top('events'); ?>

<main class="container py-3">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 fw-bold mb-0">Events</h1>
    <?php if ($userId && can('event.create')): ?><a class="btn btn-sm btn-sc" href="event-new.php">New event</a><?php endif; ?>
  </div>

  <form class="sc-filter row g-2 align-items-end" method="get" role="search">
    <div class="col-12 col-md-6">
      <label class="form-label small mb-1" for="q">Search</label>
      <input class="form-control" type="search" id="q" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="Study session, lunch, cricket…">
    </div>
    <div class="col-7 col-md-3">
      <label class="form-label small mb-1" for="from">From</label>
      <input class="form-control" type="date" id="from" name="from" value="<?= htmlspecialchars($from) ?>">
    </div>
    <div class="col-5 col-md-3">
      <input type="hidden" name="category" value="<?= htmlspecialchars($category) ?>">
      <button class="btn btn-sc w-100" type="submit">Search</button>
    </div>
  </form>

  <?php if ($categories): ?>
  <div class="sc-chips my-3" aria-label="Categories">
    <a class="btn btn-sm <?= $category === '' ? 'btn-sc' : 'btn-outline-secondary' ?>" href="<?= chip_link('', $q, $from) ?>">All</a>
    <?php foreach ($categories as $c): ?>
      <a class="btn btn-sm <?= $c === $category ? 'btn-sc' : 'btn-outline-secondary' ?>" href="<?= chip_link($c, $q, $from) ?>"><?= htmlspecialchars(ucfirst($c)) ?></a>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <?php if ($notice): ?>
    <div class="alert alert-warning"><?= htmlspecialchars($notice) ?></div>
  <?php elseif (!$events): ?>
    <p class="text-secondary my-4">No events match. Try another word, category or date.</p>
  <?php endif; ?>

  <div class="sc-events">
    <?php foreach ($events as $e): ?>
      <article class="card sc-card">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-start gap-2">
            <h2 class="h6 fw-bold mb-1"><?= htmlspecialchars($e['title']) ?></h2>
            <span class="badge rounded-pill sc-badge"><?= htmlspecialchars(ucfirst($e['category'])) ?></span>
          </div>
          <p class="small text-secondary mb-2">
            <?= htmlspecialchars(date('D j M · g:i a', strtotime($e['starts_at']))) ?> ·
            <?= htmlspecialchars($e['campus']) ?><?= $e['room'] ? ' · ' . htmlspecialchars($e['room']) : '' ?>
          </p>
          <?php if ($e['description']): ?><p class="small mb-3"><?= htmlspecialchars($e['description']) ?></p><?php endif; ?>
          <p class="small text-secondary mb-2"><?= (int) $e['interested'] ?> interested · <?= (int) $e['going'] ?> going</p>
          <form method="post" class="sc-rsvp">
            <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
            <input type="hidden" name="event_id" value="<?= (int) $e['event_id'] ?>">
            <button class="btn btn-sm <?= $e['my_status'] === 'interested' ? 'btn-sc' : 'btn-outline-secondary' ?>"
                    name="status" value="interested" aria-pressed="<?= $e['my_status'] === 'interested' ? 'true' : 'false' ?>">★ Interested</button>
            <button class="btn btn-sm <?= $e['my_status'] === 'going' ? 'btn-sc' : 'btn-outline-secondary' ?>"
                    name="status" value="going" aria-pressed="<?= $e['my_status'] === 'going' ? 'true' : 'false' ?>">✓ Going</button>
          </form>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
  <?php if (!$userId && $events): ?>
    <p class="small text-secondary mt-3"><a href="../auth/login.php">Sign in</a> to mark Interested or Going.</p>
  <?php endif; ?>
</main>

<?php shell_bottom(); ?>
</body>
</html>
