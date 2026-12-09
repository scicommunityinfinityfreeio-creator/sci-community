<?php
// Interest circles – Week 7
// Browse and search circles, join or leave, start a circle (you become its organiser),
// "Recommended for you" from Harjinder's recommender, and a circle page with its members, posts and events.
// Uses Prakash's tables: circles, circle_members, circle_interests, user_interests, posts, events.
require_once __DIR__ . '/../auth/includes/auth.php';
require_once __DIR__ . '/../includes/shell.php';
require_once __DIR__ . '/../includes/recommend.php';
start_secure_session();
require_permission('feed.view');

$pdo = get_db();
$me  = (int) $_SESSION['user_id'];
const CIRCLE_CATEGORIES = ['Study', 'Tech', 'Games', 'Culture', 'Sport', 'Community', 'Career', 'Social'];

// ---------- actions ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $do = $_POST['do'] ?? '';
    $id = filter_var($_POST['circle_id'] ?? '', FILTER_VALIDATE_INT) ?: 0;
    $back = 'circles.php' . ($id && ($_POST['back'] ?? '') === 'view' ? '?id=' . $id : '');

    if ($do === 'join' && $id && can('circle.join')) {
        $pdo->prepare('INSERT IGNORE INTO circle_members (circle_id, user_id) SELECT circle_id, :me FROM circles WHERE circle_id = :c')
            ->execute([':me' => $me, ':c' => $id]);
    } elseif ($do === 'leave' && $id) {
        $pdo->prepare('DELETE FROM circle_members WHERE circle_id = :c AND user_id = :me')->execute([':c' => $id, ':me' => $me]);
    } elseif ($do === 'create' && can('circle.create')) {
        $name = trim((string) ($_POST['name'] ?? ''));
        $cat  = $_POST['category'] ?? '';
        $desc = trim((string) ($_POST['description'] ?? ''));
        $camp = $_POST['campus'] ?? 'Both';
        if (mb_strlen($name) < 3 || mb_strlen($name) > 80 || !in_array($cat, CIRCLE_CATEGORIES, true)
            || mb_strlen($desc) > 400 || !in_array($camp, ['Fitzwilliam Street', 'George Street', 'Both'], true)) {
            $_SESSION['flash'] = 'Please give the circle a name (3 to 80 characters), a category and a short description.';
        } else {
            try {
                $pdo->beginTransaction();
                $pdo->prepare('INSERT INTO circles (name, category, description, campus, created_by) VALUES (:n, :c, :d, :p, :me)')
                    ->execute([':n' => $name, ':c' => $cat, ':d' => $desc ?: null, ':p' => $camp, ':me' => $me]);
                $id = (int) $pdo->lastInsertId();
                $pdo->prepare("INSERT INTO circle_members (circle_id, user_id, role) VALUES (:c, :me, 'organiser')")->execute([':c' => $id, ':me' => $me]);
                $pdo->commit();
                log_action($pdo, $me, 'CIRCLE_CREATED', "circle $id");
                $back = 'circles.php?id=' . $id;
            } catch (PDOException $ex) {
                $pdo->rollBack();
                $_SESSION['flash'] = 'A circle with that name already exists.';
            }
        }
    } elseif ($do === 'post' && $id && can('post.create')) {
        $body = trim((string) ($_POST['body'] ?? ''));
        $member = $pdo->prepare('SELECT 1 FROM circle_members WHERE circle_id = :c AND user_id = :me');
        $member->execute([':c' => $id, ':me' => $me]);
        if ($member->fetchColumn() && $body !== '' && mb_strlen($body) <= 1000 && !over_hourly_limit($pdo, 'posts', $me)) {
            $pdo->prepare('INSERT INTO posts (user_id, circle_id, body) VALUES (:me, :c, :b)')->execute([':me' => $me, ':c' => $id, ':b' => $body]);
        }
        $back = 'circles.php?id=' . $id;
    }
    header('Location: ' . $back);
    exit;
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
$viewId = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT) ?: 0;

// ---------- one circle ----------
if ($viewId) {
    $c = $pdo->prepare('SELECT c.*, (SELECT COUNT(*) FROM circle_members m WHERE m.circle_id = c.circle_id) AS members,
                               (SELECT role FROM circle_members m WHERE m.circle_id = c.circle_id AND m.user_id = :me) AS my_role
                        FROM circles c WHERE c.circle_id = :id');
    $c->execute([':me' => $me, ':id' => $viewId]);
    $circle = $c->fetch();
    if (!$circle) {
        http_response_code(404);
    } else {
        $m = $pdo->prepare('SELECT u.user_id, u.full_name, m.role FROM circle_members m JOIN users u ON u.user_id = m.user_id
                            WHERE m.circle_id = :id ORDER BY m.role = \'organiser\' DESC, u.full_name LIMIT 50');
        $m->execute([':id' => $viewId]);
        $members = $m->fetchAll();
        $p = $pdo->prepare('SELECT p.body, p.created_at, TIMESTAMPDIFF(MINUTE, p.created_at, NOW()) AS mins, u.full_name
                            FROM posts p JOIN users u ON u.user_id = p.user_id
                            WHERE p.circle_id = :id AND p.is_hidden = 0
                              AND p.user_id NOT IN (SELECT blocked_id FROM user_blocks WHERE blocker_id = :me)
                            ORDER BY p.created_at DESC LIMIT 20');
        $p->execute([':id' => $viewId, ':me' => $me]);
        $posts = $p->fetchAll();
        $ev = $pdo->prepare('SELECT title, starts_at, campus, room FROM events WHERE circle_id = :id AND starts_at >= NOW() ORDER BY starts_at LIMIT 5');
        $ev->execute([':id' => $viewId]);
        $events = $ev->fetchAll();
        $tags = $pdo->prepare('SELECT i.name FROM circle_interests ci JOIN interests i ON i.interest_id = ci.interest_id WHERE ci.circle_id = :id ORDER BY i.name');
        $tags->execute([':id' => $viewId]);
        $tags = $tags->fetchAll(PDO::FETCH_COLUMN);
    }
} else {
    // ---------- list ----------
    $q    = trim($_GET['q'] ?? '');
    $cat  = in_array($_GET['category'] ?? '', CIRCLE_CATEGORIES, true) ? $_GET['category'] : '';
    $sql  = 'SELECT c.circle_id, c.name, c.category, c.description, c.campus,
                    (SELECT COUNT(*) FROM circle_members m WHERE m.circle_id = c.circle_id) AS members,
                    (SELECT role FROM circle_members m WHERE m.circle_id = c.circle_id AND m.user_id = :me) AS my_role
             FROM circles c WHERE 1 = 1';
    $args = [':me' => $me];
    if ($q !== '') { $sql .= ' AND (c.name LIKE :q1 OR c.description LIKE :q2)'; $args[':q1'] = $args[':q2'] = '%' . $q . '%'; }
    if ($cat !== '') { $sql .= ' AND c.category = :cat'; $args[':cat'] = $cat; }
    $list = $pdo->prepare($sql . ' ORDER BY members DESC, c.name LIMIT 60');
    $list->execute($args);
    $circles = $list->fetchAll();

    // Recommended for you (Harjinder's recommender): my interests and campus against each circle's tags
    $mine = $pdo->prepare('SELECT i.name FROM user_interests ui JOIN interests i ON i.interest_id = ui.interest_id WHERE ui.user_id = :me');
    $mine->execute([':me' => $me]);
    $cs = $pdo->prepare('SELECT campus FROM users WHERE user_id = :me');
    $cs->execute([':me' => $me]);
    $myCampus = $cs->fetchColumn() ?: null;
    $items = [];
    foreach ($pdo->query('SELECT c.circle_id, c.name, c.campus, (SELECT COUNT(*) FROM circle_members m WHERE m.circle_id = c.circle_id) AS members,
                                 (SELECT GROUP_CONCAT(i.name) FROM circle_interests ci JOIN interests i ON i.interest_id = ci.interest_id WHERE ci.circle_id = c.circle_id) AS tags
                          FROM circles c')->fetchAll() as $row) {
        // a circle for both campuses counts as being on my campus
        $items[] = ['id' => (int) $row['circle_id'], 'title' => $row['name'],
                    'campus' => $row['campus'] === 'Both' ? ($myCampus ?? 'Both') : $row['campus'],
                    'tags' => $row['tags'] ? explode(',', $row['tags']) : [], 'members' => (int) $row['members']];
    }
    $joined = $pdo->prepare('SELECT circle_id FROM circle_members WHERE user_id = :me');
    $joined->execute([':me' => $me]);
    $recs = recommend(['tags' => $mine->fetchAll(PDO::FETCH_COLUMN), 'campus' => $myCampus,
                       'joined' => array_map('intval', $joined->fetchAll(PDO::FETCH_COLUMN))], $items, 3);
}

function ago_min(int $m): string
{
    return $m < 1 ? 'just now' : ($m < 60 ? "$m min ago" : ($m < 1440 ? intdiv($m, 60) . ' h ago' : intdiv($m, 1440) . ' d ago'));
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <title>SCI Community – Circles</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="css/madan-theme.css" rel="stylesheet">
<?php require __DIR__ . '/../includes/pwa-head.php'; ?>
</head>
<body>
<?php shell_top('circles'); ?>
<main class="container sc-page py-3">
<?php if ($flash): ?><div class="alert alert-info py-2"><?= e($flash) ?></div><?php endif; ?>

<?php if ($viewId): ?>
  <?php if (!$circle): ?>
    <p class="text-secondary">That circle does not exist. <a href="circles.php">Back to circles</a></p>
  <?php else: ?>
    <a class="small" href="circles.php">← All circles</a>
    <div class="d-flex justify-content-between align-items-start gap-2 mt-2">
      <div>
        <h1 class="h4 fw-bold mb-1"><?= e($circle['name']) ?></h1>
        <p class="small text-secondary mb-1"><?= e($circle['category']) ?> · <?= e($circle['campus']) ?> · <?= (int) $circle['members'] ?> members</p>
      </div>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="circle_id" value="<?= (int) $circle['circle_id'] ?>"><input type="hidden" name="back" value="view">
        <?php if ($circle['my_role']): ?>
          <button class="btn btn-sm btn-outline-secondary" name="do" value="leave">Leave</button>
        <?php elseif (can('circle.join')): ?>
          <button class="btn btn-sm btn-sc" name="do" value="join">Join</button>
        <?php endif; ?>
      </form>
    </div>
    <?php if ($circle['description']): ?><p><?= e($circle['description']) ?></p><?php endif; ?>
    <?php if ($tags): ?><div class="sc-chips mb-3"><?php foreach ($tags as $t): ?><span class="badge rounded-pill sc-badge"><?= e($t) ?></span><?php endforeach; ?></div><?php endif; ?>

    <?php if ($circle['my_role'] && can('post.create')): ?>
      <form method="post" class="card card-body mb-3"><?= csrf_field() ?>
        <input type="hidden" name="do" value="post"><input type="hidden" name="circle_id" value="<?= (int) $circle['circle_id'] ?>">
        <label class="visually-hidden" for="body">Post in this circle</label>
        <textarea class="form-control mb-2" id="body" name="body" rows="2" maxlength="1000" placeholder="Post in <?= e($circle['name']) ?>…" required></textarea>
        <div class="text-end"><button class="btn btn-sc btn-sm">Post</button></div>
      </form>
    <?php endif; ?>

    <h2 class="h6 fw-bold">Posts</h2>
    <?php foreach ($posts as $p): ?>
      <div class="card card-body mb-2"><strong><?= e($p['full_name']) ?></strong>
        <small class="text-secondary"><?= e(ago_min((int) $p['mins'])) ?></small><p class="mb-0 mt-1"><?= nl2br(e($p['body'])) ?></p></div>
    <?php endforeach; ?>
    <?php if (!$posts): ?><p class="small text-secondary">No posts in this circle yet.</p><?php endif; ?>

    <?php if ($events): ?>
      <h2 class="h6 fw-bold mt-3">Upcoming events</h2>
      <ul class="list-group sc-list mb-3"><?php foreach ($events as $ev): ?>
        <li class="list-group-item"><strong><?= e($ev['title']) ?></strong><br><small class="text-secondary"><?= e(date('D j M, g:i a', strtotime($ev['starts_at']))) ?> · <?= e($ev['campus']) ?><?= $ev['room'] ? ' · ' . e($ev['room']) : '' ?></small></li>
      <?php endforeach; ?></ul>
    <?php endif; ?>

    <h2 class="h6 fw-bold mt-3">Members</h2>
    <div class="list-group sc-list"><?php foreach ($members as $m): ?>
      <a class="list-group-item list-group-item-action d-flex justify-content-between" href="profile.php?id=<?= (int) $m['user_id'] ?>">
        <span><?= e($m['full_name']) ?></span><?php if ($m['role'] === 'organiser'): ?><span class="badge text-bg-secondary">Organiser</span><?php endif; ?></a>
    <?php endforeach; ?></div>
  <?php endif; ?>

<?php else: ?>
  <h1 class="h4 fw-bold mb-3">Circles</h1>

  <?php if ($recs): ?>
    <h2 class="h6 fw-bold">Recommended for you</h2>
    <div class="list-group sc-list mb-3"><?php foreach ($recs as $r): ?>
      <a class="list-group-item list-group-item-action" href="circles.php?id=<?= (int) $r['id'] ?>"><strong><?= e($r['title']) ?></strong><br>
        <small class="text-secondary"><?= e($r['why']) ?> · <?= (int) $r['members'] ?> members</small></a>
    <?php endforeach; ?></div>
  <?php endif; ?>

  <form class="row g-2 mb-2" method="get" role="search">
    <div class="col-8"><label class="visually-hidden" for="q">Search circles</label>
      <input class="form-control" type="search" id="q" name="q" value="<?= e($q) ?>" placeholder="Chess, coding, food…"></div>
    <div class="col-4"><input type="hidden" name="category" value="<?= e($cat) ?>"><button class="btn btn-sc w-100">Search</button></div>
  </form>
  <div class="sc-chips mb-3" aria-label="Categories">
    <a class="btn btn-sm <?= $cat === '' ? 'btn-sc' : 'btn-outline-secondary' ?>" href="circles.php?<?= e(http_build_query(['q' => $q])) ?>">All</a>
    <?php foreach (CIRCLE_CATEGORIES as $c): ?>
      <a class="btn btn-sm <?= $c === $cat ? 'btn-sc' : 'btn-outline-secondary' ?>" href="circles.php?<?= e(http_build_query(['q' => $q, 'category' => $c])) ?>"><?= e($c) ?></a>
    <?php endforeach; ?>
  </div>

  <div class="sc-events">
    <?php foreach ($circles as $c): ?>
      <article class="card sc-card"><div class="card-body">
        <div class="d-flex justify-content-between gap-2"><h2 class="h6 fw-bold mb-1"><a href="circles.php?id=<?= (int) $c['circle_id'] ?>"><?= e($c['name']) ?></a></h2>
          <span class="badge rounded-pill sc-badge"><?= e($c['category']) ?></span></div>
        <p class="small text-secondary mb-2"><?= e($c['campus']) ?> · <?= (int) $c['members'] ?> members<?= $c['my_role'] === 'organiser' ? ' · you organise this' : '' ?></p>
        <?php if ($c['description']): ?><p class="small mb-2"><?= e($c['description']) ?></p><?php endif; ?>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="circle_id" value="<?= (int) $c['circle_id'] ?>">
          <?php if ($c['my_role']): ?><button class="btn btn-sm btn-outline-secondary" name="do" value="leave">Leave</button>
          <?php elseif (can('circle.join')): ?><button class="btn btn-sm btn-sc" name="do" value="join">Join</button><?php endif; ?>
        </form>
      </div></article>
    <?php endforeach; ?>
  </div>
  <?php if (!$circles): ?><p class="text-secondary">No circles match.</p><?php endif; ?>

  <?php if (can('circle.create')): ?>
    <details class="card card-body mt-3"><summary class="fw-bold">Start a circle</summary>
      <form method="post" class="mt-2"><?= csrf_field() ?><input type="hidden" name="do" value="create">
        <label class="form-label small" for="name">Name</label><input class="form-control mb-2" id="name" name="name" maxlength="80" required>
        <div class="row g-2 mb-2">
          <div class="col-6"><label class="form-label small" for="category">Category</label><select class="form-select" id="category" name="category"><?php foreach (CIRCLE_CATEGORIES as $c): ?><option><?= e($c) ?></option><?php endforeach; ?></select></div>
          <div class="col-6"><label class="form-label small" for="campus">Campus</label><select class="form-select" id="campus" name="campus"><option>Both</option><option>Fitzwilliam Street</option><option>George Street</option></select></div>
        </div>
        <label class="form-label small" for="description">What is it about?</label><textarea class="form-control mb-2" id="description" name="description" rows="2" maxlength="400"></textarea>
        <button class="btn btn-sc">Create circle</button> <small class="text-secondary">You become its organiser.</small>
      </form>
    </details>
  <?php endif; ?>
<?php endif; ?>
</main>
<?php shell_bottom(); ?>
</body>
</html>
