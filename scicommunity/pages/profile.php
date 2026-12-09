<?php
// Profiles – Week 7
// My profile: campus, interests, privacy settings (Komal's design, Amit's columns), followers and circles.
// Other people's profiles: profile.php?id=N, shown only as far as their privacy setting allows,
// checked on the server, so changing the id in the address never reveals more (Dr Howard, Week 6).
// "People you may know": study-buddy matching by campus and shared interests.
require_once __DIR__ . '/../auth/includes/auth.php';
require_once __DIR__ . '/../includes/shell.php';
start_secure_session();
require_permission('feed.view');

$pdo = get_db();
$me  = (int) $_SESSION['user_id'];
$id  = filter_var($_GET['id'] ?? $me, FILTER_VALIDATE_INT) ?: $me;
$own = $id === $me;

// ---------- actions ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $do = $_POST['do'] ?? '';
    $target = filter_var($_POST['user_id'] ?? '', FILTER_VALIDATE_INT) ?: 0;
    if ($do === 'save') {
        $vis    = in_array($_POST['visibility'] ?? '', ['members', 'circles', 'only_me'], true) ? $_POST['visibility'] : 'members';
        $showEv = isset($_POST['show_events']) ? 1 : 0;
        $campus = in_array($_POST['campus'] ?? '', ['Fitzwilliam Street', 'George Street'], true) ? $_POST['campus'] : null;
        $old = $pdo->prepare('SELECT profile_visibility, show_event_responses FROM users WHERE user_id = :me');
        $old->execute([':me' => $me]);
        $before = $old->fetch();
        $pdo->prepare('UPDATE users SET profile_visibility = :v, show_event_responses = :s, campus = :c WHERE user_id = :me')
            ->execute([':v' => $vis, ':s' => $showEv, ':c' => $campus, ':me' => $me]);
        $ids = array_map('intval', array_keys(array_filter((array) ($_POST['interests'] ?? []))));
        $pdo->prepare('DELETE FROM user_interests WHERE user_id = :me')->execute([':me' => $me]);
        $ins = $pdo->prepare('INSERT IGNORE INTO user_interests (user_id, interest_id) SELECT :me, interest_id FROM interests WHERE interest_id = :i');
        foreach (array_slice($ids, 0, 12) as $i) {
            $ins->execute([':me' => $me, ':i' => $i]);
        }
        if ($before['profile_visibility'] !== $vis || (int) $before['show_event_responses'] !== $showEv) {
            log_action($pdo, $me, 'PRIVACY_CHANGED', "visibility $vis, show events $showEv");   // Dr Howard: privacy changes are logged
        }
        $_SESSION['flash'] = 'Saved.';
        header('Location: profile.php');
        exit;
    }
    if (in_array($do, ['follow', 'unfollow'], true) && $target && $target !== $me && can('user.follow')) {
        if ($do === 'follow' && over_hourly_limit($pdo, 'follows', $me)) {
            $_SESSION['flash'] = 'You have followed a lot of people in the last hour. Please try again later.';
        } elseif ($do === 'follow') {
            $pdo->prepare('INSERT IGNORE INTO follows (follower_id, followed_id) SELECT :me, user_id FROM users WHERE user_id = :t')
                ->execute([':me' => $me, ':t' => $target]);
        } else {
            $pdo->prepare('DELETE FROM follows WHERE follower_id = :me AND followed_id = :t')->execute([':me' => $me, ':t' => $target]);
        }
    }
    header('Location: profile.php?id=' . $target);
    exit;
}

// ---------- who is this, and how much may I see? ----------
$u = $pdo->prepare('SELECT user_id, full_name, campus, role_id, profile_visibility, show_event_responses, created_at FROM users WHERE user_id = :id');
$u->execute([':id' => $id]);
$user = $u->fetch();

$level = 'none';   // full | name | none
if ($user) {
    if ($own || can('content.hide')) {
        $level = 'full';   // myself, moderators and the super admin
    } elseif (can('profile.view_other')) {
        $blocked = $pdo->prepare('SELECT 1 FROM user_blocks WHERE blocker_id = :t AND blocked_id = :me');
        $blocked->execute([':t' => $id, ':me' => $me]);
        if ($blocked->fetchColumn()) {
            $level = 'none';
        } elseif ($user['profile_visibility'] === 'members') {
            $level = 'full';
        } elseif ($user['profile_visibility'] === 'circles') {
            $shared = $pdo->prepare('SELECT 1 FROM circle_members a JOIN circle_members b ON a.circle_id = b.circle_id WHERE a.user_id = :t AND b.user_id = :me LIMIT 1');
            $shared->execute([':t' => $id, ':me' => $me]);
            $level = $shared->fetchColumn() ? 'full' : 'name';
        } else {
            $level = 'name';
        }
    }
    if ($level === 'none' && !$own) {
        log_action($pdo, $me, 'PROFILE_DENIED', "user $id");
    }
}
if (!$user || $level === 'none') {
    http_response_code(404);   // same answer for "does not exist" and "not allowed", so ids cannot be probed
}

if ($user && $level !== 'none') {
    $first = explode(' ', $user['full_name'])[0];
    $q = fn ($sql) => (function ($st) use ($id) { $st->execute([':id' => $id]); return $st; })($pdo->prepare($sql));
    $followers = (int) $q('SELECT COUNT(*) FROM follows WHERE followed_id = :id')->fetchColumn();
    $following = (int) $q('SELECT COUNT(*) FROM follows WHERE follower_id = :id')->fetchColumn();
    if ($level === 'full') {
        $interests = $q('SELECT i.name FROM user_interests ui JOIN interests i ON i.interest_id = ui.interest_id WHERE ui.user_id = :id ORDER BY i.name')->fetchAll(PDO::FETCH_COLUMN);
        $circles   = $q('SELECT c.circle_id, c.name, m.role FROM circle_members m JOIN circles c ON c.circle_id = m.circle_id WHERE m.user_id = :id ORDER BY c.name')->fetchAll();
        $events    = ($own || (int) $user['show_event_responses'] === 1)
            ? $q('SELECT e.title, e.starts_at, r.status FROM event_rsvps r JOIN events e ON e.event_id = r.event_id WHERE r.user_id = :id AND e.starts_at >= NOW() ORDER BY e.starts_at LIMIT 5')->fetchAll()
            : [];
    }
    $isFollowing = false;
    if (!$own) {
        $f = $pdo->prepare('SELECT 1 FROM follows WHERE follower_id = :me AND followed_id = :id');
        $f->execute([':me' => $me, ':id' => $id]);
        $isFollowing = (bool) $f->fetchColumn();
    }
    if ($own) {
        $allInterests = $pdo->query('SELECT interest_id, name FROM interests ORDER BY name')->fetchAll();
        $mineIds = $q('SELECT interest_id FROM user_interests WHERE user_id = :id')->fetchAll(PDO::FETCH_COLUMN);
        // People you may know: same campus or shared interests, not me, not followed, not blocked either way, visible to members
        $pm = $pdo->prepare(
            "SELECT u.user_id, u.full_name, u.campus,
                    (SELECT COUNT(*) FROM user_interests a JOIN user_interests b ON a.interest_id = b.interest_id
                      WHERE a.user_id = u.user_id AND b.user_id = :me1) AS shared,
                    (SELECT GROUP_CONCAT(i.name SEPARATOR ', ') FROM user_interests a JOIN user_interests b ON a.interest_id = b.interest_id
                      JOIN interests i ON i.interest_id = a.interest_id WHERE a.user_id = u.user_id AND b.user_id = :me2) AS shared_names
             FROM users u
             WHERE u.user_id <> :me3 AND u.profile_visibility = 'members' AND u.role_id IN (2, 3)
               AND u.user_id NOT IN (SELECT followed_id FROM follows WHERE follower_id = :me4)
               AND u.user_id NOT IN (SELECT blocked_id FROM user_blocks WHERE blocker_id = :me5)
               AND u.user_id NOT IN (SELECT blocker_id FROM user_blocks WHERE blocked_id = :me6)
             HAVING shared > 0 OR u.campus = :campus
             ORDER BY shared DESC, (u.campus = :campus2) DESC, u.full_name
             LIMIT 5");
        $pm->execute([':me1' => $me, ':me2' => $me, ':me3' => $me, ':me4' => $me, ':me5' => $me, ':me6' => $me,
                      ':campus' => $user['campus'] ?? '', ':campus2' => $user['campus'] ?? '']);
        $people = $pm->fetchAll();
    }
}
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
$initials = $user ? implode('', array_map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)), array_slice(preg_split('/\s+/', trim($user['full_name'])), 0, 2))) : '';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <title>SCI Community – Profile</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="css/madan-theme.css" rel="stylesheet">
<?php require __DIR__ . '/../includes/pwa-head.php'; ?>
</head>
<body>
<?php shell_top('profile'); ?>
<main class="container sc-page py-3">
<?php if ($flash): ?><div class="alert alert-success py-2"><?= e($flash) ?></div><?php endif; ?>

<?php if (!$user || $level === 'none'): ?>
  <p class="text-secondary">This profile is not available.</p>
<?php else: ?>
  <section class="text-center mb-3">
    <div class="sc-ava sc-ava-lg mx-auto mb-2" aria-hidden="true"><?= e($initials) ?></div>
    <h1 class="h4 fw-bold mb-0"><?= e($level === 'full' ? $user['full_name'] : $first) ?></h1>
    <?php if ($level === 'full'): ?>
      <p class="small text-secondary mb-1"><?= e(ROLE_LABELS[(int) $user['role_id']] ?? '') ?><?= $user['campus'] ? ' · ' . e($user['campus']) : '' ?></p>
    <?php else: ?>
      <p class="small text-secondary mb-1">This profile is private.</p>
    <?php endif; ?>
    <p class="small"><b><?= $followers ?></b> followers · <b><?= $following ?></b> following</p>
    <?php if (!$own): ?>
      <div class="d-flex justify-content-center gap-2 flex-wrap">
        <?php if (can('user.follow')): ?>
          <form method="post"><?= csrf_field() ?><input type="hidden" name="user_id" value="<?= (int) $id ?>">
            <button class="btn btn-sm <?= $isFollowing ? 'btn-outline-secondary' : 'btn-sc' ?>" name="do" value="<?= $isFollowing ? 'unfollow' : 'follow' ?>"><?= $isFollowing ? 'Following' : 'Follow' ?></button></form>
        <?php endif; ?>
        <form method="post" action="actions/block.php"><?= csrf_field() ?><input type="hidden" name="user_id" value="<?= (int) $id ?>"><input type="hidden" name="back" value="feed.php">
          <button class="btn btn-sm btn-outline-secondary">Block</button></form>
        <form method="post" action="actions/report.php"><?= csrf_field() ?><input type="hidden" name="target_type" value="user"><input type="hidden" name="target_id" value="<?= (int) $id ?>">
          <input type="hidden" name="reason" value="other"><input type="hidden" name="back" value="profile.php">
          <button class="btn btn-sm btn-outline-warning">Report</button></form>
      </div>
    <?php endif; ?>
  </section>

  <?php if ($level === 'full'): ?>
    <h2 class="h6 fw-bold">Interests</h2>
    <div class="sc-chips mb-3"><?php foreach ($interests as $t): ?><span class="badge rounded-pill sc-badge"><?= e($t) ?></span><?php endforeach; ?>
      <?php if (!$interests): ?><span class="small text-secondary">None yet.</span><?php endif; ?></div>

    <h2 class="h6 fw-bold">Circles</h2>
    <div class="list-group sc-list mb-3"><?php foreach ($circles as $c): ?>
      <a class="list-group-item list-group-item-action d-flex justify-content-between" href="circles.php?id=<?= (int) $c['circle_id'] ?>"><span><?= e($c['name']) ?></span>
        <?php if ($c['role'] === 'organiser'): ?><span class="badge text-bg-secondary">Organiser</span><?php endif; ?></a>
    <?php endforeach; ?>
      <?php if (!$circles): ?><span class="small text-secondary">Not in any circles yet. <a href="circles.php">Find one</a></span><?php endif; ?></div>

    <?php if ($events): ?>
      <h2 class="h6 fw-bold">Going to</h2>
      <ul class="list-group sc-list mb-3"><?php foreach ($events as $ev): ?>
        <li class="list-group-item"><?= e($ev['title']) ?> <small class="text-secondary">· <?= e(date('D j M', strtotime($ev['starts_at']))) ?> · <?= e(ucfirst($ev['status'])) ?></small></li>
      <?php endforeach; ?></ul>
    <?php endif; ?>
  <?php endif; ?>

  <?php if ($own): ?>
    <?php if ($people): ?>
      <h2 class="h6 fw-bold">People you may know</h2>
      <div class="list-group sc-list mb-3"><?php foreach ($people as $p): ?>
        <a class="list-group-item list-group-item-action" href="profile.php?id=<?= (int) $p['user_id'] ?>"><strong><?= e($p['full_name']) ?></strong><br>
          <small class="text-secondary"><?= $p['shared_names'] ? 'Also likes ' . e($p['shared_names']) : 'Same campus' ?><?= $p['campus'] ? ' · ' . e($p['campus']) : '' ?></small></a>
      <?php endforeach; ?></div>
    <?php endif; ?>

    <form method="post" class="card card-body mb-3" id="settings"><?= csrf_field() ?><input type="hidden" name="do" value="save">
      <h2 class="h6 fw-bold">My campus and interests</h2>
      <label class="form-label small" for="campus">Campus</label>
      <select class="form-select mb-2" id="campus" name="campus">
        <option value="">Not set</option>
        <?php foreach (['Fitzwilliam Street', 'George Street'] as $c): ?><option <?= $user['campus'] === $c ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?>
      </select>
      <fieldset class="mb-3"><legend class="form-label small">Interests (used for "Recommended for you")</legend>
        <div class="sc-chips flex-wrap"><?php foreach ($allInterests as $i): $on = in_array($i['interest_id'], $mineIds); ?>
          <input type="checkbox" class="btn-check" id="i<?= (int) $i['interest_id'] ?>" name="interests[<?= (int) $i['interest_id'] ?>]" value="1" <?= $on ? 'checked' : '' ?>>
          <label class="btn btn-sm btn-outline-secondary" for="i<?= (int) $i['interest_id'] ?>"><?= e($i['name']) ?></label>
        <?php endforeach; ?></div>
      </fieldset>

      <h2 class="h6 fw-bold">Privacy</h2>
      <p class="small text-secondary mb-2">Who can see my profile. SCI Community is never shown on Google.</p>
      <?php foreach (['members' => ['All SCI Community members', 'students and staff who have signed in'],
                      'circles' => ['Only people in my circles', 'others see your first name only'],
                      'only_me' => ['Only me', 'others see your first name only']] as $val => [$label, $help]): ?>
        <div class="form-check mb-1"><input class="form-check-input" type="radio" name="visibility" id="v_<?= $val ?>" value="<?= $val ?>" <?= $user['profile_visibility'] === $val ? 'checked' : '' ?>>
          <label class="form-check-label" for="v_<?= $val ?>"><?= e($label) ?> <small class="text-secondary">· <?= e($help) ?></small></label></div>
      <?php endforeach; ?>
      <div class="form-check form-switch mt-2 mb-3"><input class="form-check-input" type="checkbox" role="switch" id="show_events" name="show_events" <?= (int) $user['show_event_responses'] === 1 ? 'checked' : '' ?>>
        <label class="form-check-label" for="show_events">Show which events I am going to</label></div>
      <p class="small text-secondary">Your email address is never shown to other students.</p>
      <button class="btn btn-sc">Save</button>
    </form>
  <?php endif; ?>
<?php endif; ?>
</main>
<?php shell_bottom(); ?>
</body>
</html>
