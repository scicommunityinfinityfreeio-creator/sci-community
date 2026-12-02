<?php
/**
 * Audit log viewer (Amit, Week 5). Week 6: super admin only (Dr Howard), and two-step sign-in must be on.
 * Shows who did what and when, with filters. Read-only: nothing on this page changes the log.
 */
require_once __DIR__ . '/../auth/includes/auth.php';
start_secure_session();
require_permission('audit.view');
require_admin_mfa();

$pdo    = get_db();
$action = trim($_GET['action'] ?? '');
$email  = trim($_GET['email'] ?? '');
$from   = $_GET['from'] ?? '';
$page   = max(1, (int) ($_GET['page'] ?? 1));
$per    = 50;

$where  = [];
$params = [];
if ($action !== '') { $where[] = 'a.action = :action';      $params[':action'] = $action; }
if ($email !== '')  { $where[] = 'u.email LIKE :email';     $params[':email']  = '%' . $email . '%'; }
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) { $where[] = 'a.created_at >= :from'; $params[':from'] = $from . ' 00:00:00'; }
$sqlWhere = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$count = $pdo->prepare("SELECT COUNT(*) FROM audit_log a LEFT JOIN users u ON u.user_id = a.user_id $sqlWhere");
$count->execute($params);
$total = (int) $count->fetchColumn();
$pages = max(1, (int) ceil($total / $per));
$page  = min($page, $pages);

$stmt = $pdo->prepare(
    "SELECT a.created_at, a.action, a.detail, a.ip_address, u.email
     FROM audit_log a LEFT JOIN users u ON u.user_id = a.user_id
     $sqlWhere ORDER BY a.log_id DESC LIMIT $per OFFSET " . (($page - 1) * $per)
);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$actions = $pdo->query('SELECT DISTINCT action FROM audit_log ORDER BY action')->fetchAll(PDO::FETCH_COLUMN);
log_action($pdo, (int) $_SESSION['user_id'], 'AUDIT_VIEWED');

function keep(array $extra): string
{
    return htmlspecialchars('?' . http_build_query(array_merge($_GET, $extra)));
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Audit log – SCI Community</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="../pages/css/madan-theme.css" rel="stylesheet">
<?php require __DIR__ . '/../includes/pwa-head.php'; ?>
</head>
<body>
<?php require_once __DIR__ . '/../includes/shell.php'; shell_top(''); ?>
<main class="container py-4">
  <h1 class="h4 fw-bold">Audit log</h1>
  <p class="text-secondary small"><?= $total ?> entries · newest first · viewing this page is itself recorded</p>

  <form class="row g-2 mb-3" method="get">
    <div class="col-12 col-md-4">
      <label class="form-label small" for="action">Action</label>
      <select class="form-select" id="action" name="action">
        <option value="">All actions</option>
        <?php foreach ($actions as $a): ?>
          <option <?= $a === $action ? 'selected' : '' ?>><?= htmlspecialchars($a) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-12 col-md-4">
      <label class="form-label small" for="email">User email contains</label>
      <input class="form-control" id="email" name="email" value="<?= htmlspecialchars($email) ?>">
    </div>
    <div class="col-8 col-md-3">
      <label class="form-label small" for="from">From date</label>
      <input class="form-control" type="date" id="from" name="from" value="<?= htmlspecialchars($from) ?>">
    </div>
    <div class="col-4 col-md-1 d-flex align-items-end">
      <button class="btn btn-sc w-100" type="submit">Filter</button>
    </div>
  </form>

  <div class="table-responsive">
    <table class="table table-sm table-striped align-middle bg-white">
      <thead><tr><th>When</th><th>User</th><th>Action</th><th>Detail</th><th>IP</th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td class="text-nowrap small"><?= htmlspecialchars($r['created_at']) ?></td>
          <td class="small"><?= htmlspecialchars($r['email'] ?? '(unknown)') ?></td>
          <td><span class="badge text-bg-<?= str_contains($r['action'], 'FAIL') || str_contains($r['action'], 'DENIED') || str_contains($r['action'], 'BLOCKED') ? 'danger' : 'secondary' ?>"><?= htmlspecialchars($r['action']) ?></span></td>
          <td class="small"><?= htmlspecialchars($r['detail'] ?? '') ?></td>
          <td class="small text-secondary"><?= htmlspecialchars($r['ip_address'] ?? '') ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="5" class="text-center text-secondary">No entries match.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>

  <?php if ($pages > 1): ?>
  <nav aria-label="Pages"><ul class="pagination pagination-sm">
    <?php for ($p = 1; $p <= $pages; $p++): ?>
      <li class="page-item <?= $p === $page ? 'active' : '' ?>"><a class="page-link" href="<?= keep(['page' => $p]) ?>"><?= $p ?></a></li>
    <?php endfor; ?>
  </ul></nav>
  <?php endif; ?>
</main>
<?php shell_bottom(); ?>
</body>
</html>
