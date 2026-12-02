<?php
/**
 * Change user roles (Amit, Week 6). Super admin only, two-step sign-in required.
 * Every change is written to the audit log as ROLE_CHANGED (old role -> new role).
 */
require_once __DIR__ . '/../auth/includes/auth.php';
start_secure_session();
require_permission('roles.change');
require_admin_mfa();

$pdo   = get_db();
$me    = (int) $_SESSION['user_id'];
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $error = change_role($pdo, $me, (int) ($_POST['user_id'] ?? 0), (int) ($_POST['role_id'] ?? 0));
    if ($error === null) {
        $_SESSION['flash'] = 'Role updated.';
        header('Location: roles.php');
        exit;
    }
}

$users = $pdo->query('SELECT user_id, full_name, email, role_id, last_login_at FROM users ORDER BY full_name')->fetchAll();
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Roles – SCI Community</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="../pages/css/madan-theme.css" rel="stylesheet">
<?php require __DIR__ . '/../includes/pwa-head.php'; ?>
</head>
<body>
<?php require_once __DIR__ . '/../includes/shell.php'; shell_top(''); ?>
<main class="container sc-page py-4">
  <h1 class="h4 fw-bold">User roles</h1>
  <p class="text-secondary small">Who can do what is listed in docs/permission-matrix.md. Changes take effect on the user's next page.</p>
  <?php if ($flash): ?><div class="alert alert-success py-2"><?= e($flash) ?></div><?php endif; ?>
  <?php if ($error): ?><div class="alert alert-danger py-2"><?= e($error) ?></div><?php endif; ?>
  <div class="table-responsive">
    <table class="table table-sm align-middle bg-white">
      <thead><tr><th>Name</th><th>Email</th><th>Role</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($users as $u): ?>
        <tr>
          <td><?= e($u['full_name']) ?></td>
          <td class="small"><?= e($u['email']) ?></td>
          <?php if ((int) $u['user_id'] === $me): ?>
            <td><?= e(ROLE_LABELS[(int) $u['role_id']] ?? '') ?> (you)</td><td></td>
          <?php else: ?>
            <td colspan="2">
              <form method="post" class="d-flex gap-2">
                <?= csrf_field() ?>
                <input type="hidden" name="user_id" value="<?= (int) $u['user_id'] ?>">
                <select class="form-select form-select-sm" name="role_id" aria-label="Role for <?= e($u['full_name']) ?>">
                  <?php foreach (ROLE_LABELS as $id => $label): if ($id === ROLE_GUEST) continue; ?>
                    <option value="<?= $id ?>" <?= $id === (int) $u['role_id'] ? 'selected' : '' ?>><?= e($label) ?></option>
                  <?php endforeach; ?>
                </select>
                <button class="btn btn-sm btn-sc">Save</button>
              </form>
            </td>
          <?php endif; ?>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</main>
<?php shell_bottom(); ?>
</body>
</html>
