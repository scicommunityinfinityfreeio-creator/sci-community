<?php
/**
 * Registration handler. Form fields expected: full_name, email, password, confirm, csrf.
 */
require_once __DIR__ . '/includes/auth.php';
start_secure_session();

$error = null;
$done  = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!check_csrf($_POST['csrf'] ?? null)) {
        $error = 'Your session expired. Please try again.';
    } elseif (($_POST['password'] ?? '') !== ($_POST['confirm'] ?? '')) {
        $error = 'The two passwords do not match.';
    } else {
        $error = register_user(get_db(), $_POST['full_name'] ?? '', $_POST['email'] ?? '', $_POST['password'] ?? '');
        $done  = $error === null;
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Create account – SCI Community</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="../pages/css/madan-theme.css" rel="stylesheet">
<?php require __DIR__ . '/../includes/pwa-head.php'; ?>
</head>
<body>
<?php require_once __DIR__ . '/../includes/shell.php'; shell_top('', false); ?>
<!-- Layout by Madan (Week 4). The PHP above is Amit's and is unchanged.
     Field names must stay the same: full_name, email, password, confirm, csrf. -->
<main class="container sc-auth py-5">
  <div class="card">
    <div class="card-body p-4">
      <h1 class="h4 fw-bold mb-1">Create your account</h1>
      <p class="text-secondary small mb-4">Only SCI students can join.</p>

      <?php if ($done): ?>
        <div class="alert alert-success">Account created. <a href="login.php" class="alert-link">Sign in now</a>.</div>
      <?php else: ?>
        <?php if ($error): ?><div class="alert alert-danger" role="alert"><?= htmlspecialchars($error) ?></div><?php endif; ?>

        <form method="post" novalidate>
          <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
          <div class="mb-3">
            <label class="form-label" for="full_name">Full name</label>
            <input class="form-control" id="full_name" name="full_name" maxlength="100" autocomplete="name" required
                   value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>">
          </div>
          <div class="mb-3">
            <label class="form-label" for="email">SCI email</label>
            <input class="form-control" type="email" id="email" name="email" placeholder="name@mysci.edu.au"
                   aria-describedby="emailHelp" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
            <div id="emailHelp" class="form-text">Must end with @mysci.edu.au</div>
          </div>
          <div class="row g-3 mb-4">
            <div class="col-12 col-sm-6">
              <label class="form-label" for="password">Password</label>
              <input class="form-control" type="password" id="password" name="password" minlength="10"
                     aria-describedby="pwHelp" autocomplete="new-password" required>
            </div>
            <div class="col-12 col-sm-6">
              <label class="form-label" for="confirm">Confirm password</label>
              <input class="form-control" type="password" id="confirm" name="confirm" minlength="10"
                     autocomplete="new-password" required>
            </div>
            <div id="pwHelp" class="form-text mt-1">At least 10 characters.</div>
          </div>
          <button class="btn btn-sc btn-lg w-100" type="submit">Create account</button>
        </form>
      <?php endif; ?>

      <p class="small text-center mt-4 mb-0">Already have an account? <a href="login.php">Sign in</a></p>
    </div>
  </div>
</main>
<?php shell_bottom(); ?>
</body>
</html>
