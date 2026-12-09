<?php
// Community feed – Madan Giri, Week 6
// Built from Komal's feed design (feed.html). Post, comment and react, plus report and block (Amit's actions).
// Uses Prakash's tables: posts, comments, reactions (columns in page-notes-week6.txt).
// Every query is a prepared statement, every form has a CSRF token, and all text is escaped when shown.
// Phones: one column. Desktops (992px and up): feed on the left, upcoming events on the right.
require_once __DIR__ . '/../auth/includes/auth.php';
require_once __DIR__ . '/../includes/shell.php';
start_secure_session();
require_permission('feed.view');

$pdo  = get_db();
$me   = (int) $_SESSION['user_id'];
const POST_MAX    = 1000;
const COMMENT_MAX = 500;
const REACTIONS   = ['like' => '👍', 'celebrate' => '🎉', 'helpful' => '💡'];

/** Does a column exist? Used for Prakash's optional is_hidden column (set by moderators). */
function has_column(PDO $pdo, string $table, string $column): bool
{
    $s = $pdo->prepare('SELECT COUNT(*) FROM information_schema.columns
                        WHERE table_schema = DATABASE() AND table_name = :t AND column_name = :c');
    $s->execute([':t' => $table, ':c' => $column]);
    return (bool) $s->fetchColumn();
}

// ---------- actions (POST, then redirect so a refresh never posts twice) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $do     = $_POST['do'] ?? '';
    $postId = filter_var($_POST['post_id'] ?? '', FILTER_VALIDATE_INT) ?: 0;
    $body   = trim((string) ($_POST['body'] ?? ''));

    if ($do === 'post' && can('post.create')) {
        if ($body === '' || mb_strlen($body) > POST_MAX) {
            $_SESSION['flash'] = 'Posts must be between 1 and ' . POST_MAX . ' characters.';
        } elseif (over_hourly_limit($pdo, 'posts', $me)) {
            $_SESSION['flash'] = 'You have posted a lot in the last hour. Please try again later.';
        } else {
            $pdo->prepare('INSERT INTO posts (user_id, body) VALUES (:u, :b)')->execute([':u' => $me, ':b' => $body]);
        }
    } elseif ($do === 'comment' && can('comment.create') && $postId) {
        if (over_hourly_limit($pdo, 'comments', $me)) {
            $_SESSION['flash'] = 'You have commented a lot in the last hour. Please try again later.';
        } elseif ($body !== '' && mb_strlen($body) <= COMMENT_MAX) {
            $pdo->prepare('INSERT INTO comments (post_id, user_id, body) VALUES (:p, :u, :b)')
                ->execute([':p' => $postId, ':u' => $me, ':b' => $body]);
        }
    } elseif ($do === 'react' && can('reaction.add') && $postId && isset(REACTIONS[$_POST['type'] ?? ''])) {
        // Same reaction again removes it; a different one replaces it (one reaction per person per post)
        $cur = $pdo->prepare('SELECT type FROM reactions WHERE post_id = :p AND user_id = :u');
        $cur->execute([':p' => $postId, ':u' => $me]);
        if ($cur->fetchColumn() === $_POST['type']) {
            $pdo->prepare('DELETE FROM reactions WHERE post_id = :p AND user_id = :u')->execute([':p' => $postId, ':u' => $me]);
        } else {
            $pdo->prepare('INSERT INTO reactions (post_id, user_id, type) VALUES (:p, :u, :t)
                           ON DUPLICATE KEY UPDATE type = VALUES(type), created_at = NOW()')
                ->execute([':p' => $postId, ':u' => $me, ':t' => $_POST['type']]);
        }
    } elseif ($do === 'delete' && can('post.delete_own') && $postId) {
        // Only the author can delete; the user id in the WHERE clause stops deleting other people's posts
        $del = $pdo->prepare('DELETE FROM posts WHERE post_id = :p AND user_id = :u');
        $del->execute([':p' => $postId, ':u' => $me]);
        if ($del->rowCount()) {
            log_action($pdo, $me, 'POST_DELETED', "post $postId");
        }
    }
    header('Location: feed.php' . ($postId ? '#post-' . $postId : ''));
    exit;
}

// ---------- read the feed ----------
$posts = $comments = $events = [];
$notice = null;
try {
    $hidden = has_column($pdo, 'posts', 'is_hidden') ? 'AND p.is_hidden = 0' : '';
    $stmt = $pdo->prepare(
        "SELECT p.post_id, p.user_id, p.body, p.created_at, TIMESTAMPDIFF(SECOND, p.created_at, NOW()) AS age, u.full_name,
                SUM(r.type = 'like') AS n_like, SUM(r.type = 'celebrate') AS n_celebrate, SUM(r.type = 'helpful') AS n_helpful,
                MAX(CASE WHEN r.user_id = :me1 THEN r.type END) AS my_reaction
         FROM posts p
         JOIN users u ON u.user_id = p.user_id
         LEFT JOIN reactions r ON r.post_id = p.post_id
         WHERE p.user_id NOT IN (SELECT blocked_id FROM user_blocks WHERE blocker_id = :me2) $hidden
         GROUP BY p.post_id
         ORDER BY p.created_at DESC
         LIMIT 30"
    );
    $stmt->execute([':me1' => $me, ':me2' => $me]);
    $posts = $stmt->fetchAll();

    if ($posts) {
        $ids    = array_map('intval', array_column($posts, 'post_id'));
        $marks  = implode(',', array_fill(0, count($ids), '?'));
        $cHide  = has_column($pdo, 'comments', 'is_hidden') ? 'AND c.is_hidden = 0' : '';
        $cStmt  = $pdo->prepare(
            "SELECT c.comment_id, c.post_id, c.user_id, c.body, c.created_at, TIMESTAMPDIFF(SECOND, c.created_at, NOW()) AS age, u.full_name
             FROM comments c JOIN users u ON u.user_id = c.user_id
             WHERE c.post_id IN ($marks) $cHide
               AND c.user_id NOT IN (SELECT blocked_id FROM user_blocks WHERE blocker_id = ?)
             ORDER BY c.created_at"
        );
        $cStmt->execute([...$ids, $me]);
        foreach ($cStmt->fetchAll() as $c) {
            $comments[$c['post_id']][] = $c;
        }
    }
} catch (PDOException $ex) {
    $notice = "The feed tables are not in the database yet. Run Prakash's SQL script, then reload this page.";
}
try {   // side panel on desktops; quietly empty if the events table is not there yet
    $events = $pdo->query('SELECT event_id, title, starts_at, campus FROM events WHERE starts_at >= NOW() ORDER BY starts_at LIMIT 4')->fetchAll();
} catch (PDOException $ex) {
    $events = [];
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

/** "12 min ago". The age in seconds comes from MySQL, so PHP and MySQL time zones can never disagree. */
function ago(int $s, string $when): string
{
    return $s < 60 ? 'just now' : ($s < 3600 ? intdiv($s, 60) . ' min ago'
         : ($s < 86400 ? intdiv($s, 3600) . ' h ago' : date('j M', strtotime($when))));
}

function initials(string $name): string
{
    $out = '';
    foreach (array_slice(preg_split('/\s+/', trim($name)), 0, 2) as $p) {
        $out .= mb_strtoupper(mb_substr($p, 0, 1));
    }
    return $out;
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <title>SCI Community – Feed</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="css/madan-theme.css" rel="stylesheet">
<?php require __DIR__ . '/../includes/pwa-head.php'; ?>
</head>
<body>
<?php shell_top('feed'); ?>

<main class="container sc-feed-wrap py-3">
  <section class="sc-feed-main">
    <h1 class="h4 fw-bold mb-3">Feed</h1>
    <?php if ($flash): ?><div class="alert alert-info py-2"><?= e($flash) ?></div><?php endif; ?>
    <?php if ($notice): ?><div class="alert alert-warning"><?= e($notice) ?></div><?php endif; ?>

    <?php if (!$notice && can('post.create')): ?>
    <form method="post" class="sc-post card card-body mb-3">
      <?= csrf_field() ?>
      <input type="hidden" name="do" value="post">
      <label class="visually-hidden" for="body">Write a post</label>
      <textarea class="form-control mb-2" id="body" name="body" rows="3" maxlength="<?= POST_MAX ?>"
                placeholder="Share something with SCI students…" required></textarea>
      <div class="d-flex justify-content-between align-items-center">
        <small class="text-secondary">Text only · be kind · posts can be reported</small>
        <button class="btn btn-sc">Post</button>
      </div>
    </form>
    <?php endif; ?>

    <?php foreach ($posts as $p): $pid = (int) $p['post_id']; $mine = (int) $p['user_id'] === $me; ?>
    <article class="sc-post card mb-3" id="post-<?= $pid ?>">
      <div class="card-body">
        <header class="d-flex align-items-center gap-2 mb-2">
          <span class="sc-ava" aria-hidden="true"><?= e(initials($p['full_name'])) ?></span>
          <div class="flex-grow-1"><strong><?= e($p['full_name']) ?></strong><br>
            <small class="text-secondary"><?= e(ago((int) $p['age'], $p['created_at'])) ?></small></div>
          <details class="sc-more">
            <summary class="btn btn-sm btn-light" aria-label="More options">⋯</summary>
            <div class="sc-more-menu card card-body p-2">
              <?php if ($mine): ?>
                <form method="post"><?= csrf_field() ?><input type="hidden" name="do" value="delete">
                  <input type="hidden" name="post_id" value="<?= $pid ?>">
                  <button class="btn btn-sm btn-link text-danger p-1">Delete my post</button></form>
              <?php else: ?>
                <form method="post" action="actions/report.php" class="mb-1"><?= csrf_field() ?>
                  <input type="hidden" name="target_type" value="post"><input type="hidden" name="target_id" value="<?= $pid ?>">
                  <input type="hidden" name="back" value="feed.php">
                  <select class="form-select form-select-sm mb-1" name="reason" aria-label="Reason">
                    <option value="spam">Spam</option><option value="harassment">Harassment</option>
                    <option value="hate">Hate speech</option><option value="false_information">False information</option>
                    <option value="privacy">Shares private details</option><option value="other">Other</option>
                  </select>
                  <button class="btn btn-sm btn-outline-warning w-100">Report post</button></form>
                <form method="post" action="actions/block.php"><?= csrf_field() ?>
                  <input type="hidden" name="user_id" value="<?= (int) $p['user_id'] ?>">
                  <input type="hidden" name="back" value="feed.php">
                  <button class="btn btn-sm btn-link text-secondary p-1">Block <?= e(explode(' ', $p['full_name'])[0]) ?></button></form>
              <?php endif; ?>
            </div>
          </details>
        </header>

        <p class="sc-body mb-2"><?= nl2br(e($p['body'])) ?></p>

        <div class="sc-react d-flex gap-2 mb-2">
          <?php foreach (REACTIONS as $type => $emoji): $n = (int) $p['n_' . $type]; ?>
            <form method="post"><?= csrf_field() ?><input type="hidden" name="do" value="react">
              <input type="hidden" name="post_id" value="<?= $pid ?>"><input type="hidden" name="type" value="<?= $type ?>">
              <button class="btn btn-sm <?= $p['my_reaction'] === $type ? 'btn-sc' : 'btn-outline-secondary' ?>"
                      aria-pressed="<?= $p['my_reaction'] === $type ? 'true' : 'false' ?>" aria-label="<?= ucfirst($type) ?>">
                <?= $emoji ?> <?= $n ?: '' ?></button></form>
          <?php endforeach; ?>
        </div>

        <?php foreach ($comments[$pid] ?? [] as $c): ?>
          <div class="sc-comment"><strong><?= e($c['full_name']) ?></strong> <?= e($c['body']) ?>
            <small class="text-secondary">· <?= e(ago((int) $c['age'], $c['created_at'])) ?></small></div>
        <?php endforeach; ?>

        <?php if (can('comment.create')): ?>
        <form method="post" class="d-flex gap-2 mt-2"><?= csrf_field() ?>
          <input type="hidden" name="do" value="comment"><input type="hidden" name="post_id" value="<?= $pid ?>">
          <label class="visually-hidden" for="c<?= $pid ?>">Write a comment</label>
          <input class="form-control form-control-sm" id="c<?= $pid ?>" name="body" maxlength="<?= COMMENT_MAX ?>" placeholder="Write a comment…" required>
          <button class="btn btn-sm btn-outline-primary">Send</button>
        </form>
        <?php endif; ?>
      </div>
    </article>
    <?php endforeach; ?>
    <?php if (!$notice && !$posts): ?><p class="text-secondary">No posts yet. Be the first to say hello.</p><?php endif; ?>
  </section>

  <aside class="sc-feed-side">
    <div class="card card-body">
      <h2 class="h6 fw-bold">Upcoming events</h2>
      <?php foreach ($events as $ev): ?>
        <a class="d-block small mb-2" href="events.php"><?= e($ev['title']) ?><br>
          <span class="text-secondary"><?= e(date('D j M, g:i a', strtotime($ev['starts_at']))) ?> · <?= e($ev['campus']) ?></span></a>
      <?php endforeach; ?>
      <?php if (!$events): ?><p class="small text-secondary mb-0">No events yet.</p><?php endif; ?>
    </div>
  </aside>
</main>

<?php shell_bottom(); ?>
</body>
</html>
