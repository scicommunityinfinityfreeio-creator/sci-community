<?php
// Create an event – Week 7 (staff, web admin, super admin)
// The event appears on the Events page, the home page and, if a circle is chosen, on that circle's page.
require_once __DIR__ . '/../auth/includes/auth.php';
require_once __DIR__ . '/../includes/shell.php';
start_secure_session();
require_permission('event.create');

$pdo   = get_db();
$me    = (int) $_SESSION['user_id'];
$cats  = ['Study', 'Social', 'Career', 'Games', 'Sport', 'Culture', 'Community'];
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $title  = trim((string) ($_POST['title'] ?? ''));
    $desc   = trim((string) ($_POST['description'] ?? ''));
    $cat    = $_POST['category'] ?? '';
    $campus = $_POST['campus'] ?? '';
    $room   = trim((string) ($_POST['room'] ?? ''));
    $when   = DateTime::createFromFormat('Y-m-d\TH:i', (string) ($_POST['starts_at'] ?? ''));
    $circle = filter_var($_POST['circle_id'] ?? '', FILTER_VALIDATE_INT) ?: null;
    if (mb_strlen($title) < 3 || mb_strlen($title) > 120) {
        $error = 'Give the event a title of 3 to 120 characters.';
    } elseif (!in_array($cat, $cats, true) || !in_array($campus, ['Fitzwilliam Street', 'George Street'], true)) {
        $error = 'Choose a category and a campus.';
    } elseif (!$when || $when < new DateTime('-1 hour')) {
        $error = 'Choose a date and time in the future.';
    } elseif (mb_strlen($desc) > 1000 || mb_strlen($room) > 40) {
        $error = 'The description or room is too long.';
    } else {
        $pdo->prepare('INSERT INTO events (title, description, category, starts_at, campus, room, circle_id, created_by)
                       VALUES (:t, :d, :c, :s, :p, :r, (SELECT circle_id FROM circles WHERE circle_id = :ci), :me)')
            ->execute([':t' => $title, ':d' => $desc ?: null, ':c' => $cat, ':s' => $when->format('Y-m-d H:i:00'), ':p' => $campus,
                       ':r' => $room ?: null, ':ci' => $circle ?? 0, ':me' => $me]);
        log_action($pdo, $me, 'EVENT_CREATED', 'event ' . $pdo->lastInsertId());
        header('Location: events.php');
        exit;
    }
}
$circles = $pdo->query('SELECT circle_id, name FROM circles ORDER BY name')->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <title>SCI Community – New event</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="css/madan-theme.css" rel="stylesheet">
<?php require __DIR__ . '/../includes/pwa-head.php'; ?>
</head>
<body>
<?php shell_top('events'); ?>
<main class="container sc-page py-3">
  <a class="small" href="events.php">← Events</a>
  <h1 class="h4 fw-bold my-2">New event</h1>
  <?php if ($error): ?><div class="alert alert-danger py-2"><?= e($error) ?></div><?php endif; ?>
  <form method="post" class="card card-body"><?= csrf_field() ?>
    <label class="form-label small" for="title">Title</label>
    <input class="form-control mb-2" id="title" name="title" maxlength="120" value="<?= e($_POST['title'] ?? '') ?>" required>
    <div class="row g-2 mb-2">
      <div class="col-6"><label class="form-label small" for="category">Category</label>
        <select class="form-select" id="category" name="category"><?php foreach ($cats as $c): ?><option <?= ($_POST['category'] ?? '') === $c ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select></div>
      <div class="col-6"><label class="form-label small" for="starts_at">Date and time</label>
        <input class="form-control" type="datetime-local" id="starts_at" name="starts_at" value="<?= e($_POST['starts_at'] ?? '') ?>" required></div>
    </div>
    <div class="row g-2 mb-2">
      <div class="col-7"><label class="form-label small" for="campus">Campus</label>
        <select class="form-select" id="campus" name="campus"><option>Fitzwilliam Street</option><option <?= ($_POST['campus'] ?? '') === 'George Street' ? 'selected' : '' ?>>George Street</option></select></div>
      <div class="col-5"><label class="form-label small" for="room">Room</label>
        <input class="form-control" id="room" name="room" maxlength="40" value="<?= e($_POST['room'] ?? '') ?>"></div>
    </div>
    <label class="form-label small" for="circle_id">Circle (optional)</label>
    <select class="form-select mb-2" id="circle_id" name="circle_id"><option value="">None</option>
      <?php foreach ($circles as $c): ?><option value="<?= (int) $c['circle_id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?></select>
    <label class="form-label small" for="description">Description</label>
    <textarea class="form-control mb-3" id="description" name="description" rows="3" maxlength="1000"><?= e($_POST['description'] ?? '') ?></textarea>
    <button class="btn btn-sc">Create event</button>
  </form>
</main>
<?php shell_bottom(); ?>
</body>
</html>
