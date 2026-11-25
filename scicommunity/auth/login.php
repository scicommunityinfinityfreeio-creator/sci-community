<?php
/**
 * Login handler (layout by Madan, Week 4). Week 5 (Amit): accounts with two-step sign-in
 * go on to mfa-verify.php after the password is accepted.
 */
require_once __DIR__ . '/includes/auth.php';
start_secure_session();

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!check_csrf($_POST['csrf'] ?? null)) {
        $error = 'Your session expired. Please try again.';
    } else {
        $error = login_user(get_db(), $_POST['email'] ?? '', $_POST['password'] ?? '');
        if ($error === 'MFA_REQUIRED') {          // Week 5: password OK, now ask for the authenticator code
            header('Location: mfa-verify.php');
            exit;
        }
        if ($error === null) {
            header('Location: ../pages/home.php');
            exit;
        }
    }
}
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Sign in – SCI Community</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="../pages/css/madan-theme.css" rel="stylesheet">
<?php require __DIR__ . '/../includes/pwa-head.php'; ?>
</head>
<body>
<?php require_once __DIR__ . '/../includes/shell.php'; shell_top('', false); ?>
<!-- Layout by Madan (Week 4). The PHP above is Amit's and is unchanged.
     Field names must stay the same: email, password, csrf. -->
<main class="container sc-auth py-5">
  <div class="card">
    <div class="card-body p-4">
      <h1 class="h4 fw-bold mb-1">Sign in</h1>
      <p class="text-secondary small mb-4">Use your SCI student email.</p>

      <?php if ($flash): ?><div class="alert alert-info"><?= htmlspecialchars($flash) ?></div><?php endif; ?>
      <?php if ($error): ?><div class="alert alert-danger" role="alert"><?= htmlspecialchars($error) ?></div><?php endif; ?>

      <form method="post" novalidate>
        <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
        <div class="mb-3">
          <label class="form-label" for="email">SCI email</label>
          <input class="form-control form-control-lg" type="email" id="email" name="email"
                 placeholder="name@mysci.edu.au" autocomplete="username" required>
        </div>
        <div class="mb-4">
          <label class="form-label" for="password">Password</label>
          <input class="form-control form-control-lg" type="password" id="password" name="password"
                 autocomplete="current-password" required>
        </div>
        <button class="btn btn-sc btn-lg w-100" type="submit">Sign in</button>
      </form>

      <p class="small text-center mt-4 mb-0">New to SCI Community? <a href="register.php">Create an account</a></p>
    </div>
  </div>
</main>
<?php shell_bottom(); ?>
</body>
</html>
