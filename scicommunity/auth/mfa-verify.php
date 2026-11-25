<?php
/**
 * Step 2 of sign-in for accounts with two-step sign-in turned on (Amit, Week 5).
 * Accepts the 6-digit code from the authenticator app, or one of the recovery codes.
 */
require_once __DIR__ . '/includes/auth.php';
start_secure_session();

if (empty($_SESSION['mfa_user'])) {
    header('Location: login.php');
    exit;
}

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!check_csrf($_POST['csrf'] ?? null)) {
        $error = 'Your session expired. Please try again.';
    } else {
        $result = verify_mfa_login(get_db(), $_POST['code'] ?? '');
        if ($result === null) {
            header('Location: ../pages/home.php');
            exit;
        }
        if ($result === 'EXPIRED') {
            $_SESSION['flash'] = 'Please sign in again.';
            header('Location: login.php');
            exit;
        }
        $error = $result;
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Enter your code – SCI Community</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="../pages/css/madan-theme.css" rel="stylesheet">
<?php require __DIR__ . '/../includes/pwa-head.php'; ?>
</head>
<body>
<?php require_once __DIR__ . '/../includes/shell.php'; shell_top('', false); ?>
<main class="container sc-auth py-5">
  <div class="card">
    <div class="card-body p-4">
      <h1 class="h4 fw-bold mb-1">Two-step sign-in</h1>
      <p class="text-secondary small mb-4">Open your authenticator app and type the 6-digit code for SCI Community.</p>

      <?php if ($error): ?><div class="alert alert-danger" role="alert"><?= htmlspecialchars($error) ?></div><?php endif; ?>

      <form method="post" novalidate>
        <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
        <div class="mb-4">
          <label class="form-label" for="code">Code</label>
          <input class="form-control form-control-lg text-center" id="code" name="code" inputmode="numeric"
                 autocomplete="one-time-code" maxlength="9" placeholder="123456" required autofocus>
          <div class="form-text">Lost your phone? Type one of your recovery codes instead (like 7F3K-Q9WD).</div>
        </div>
        <button class="btn btn-sc btn-lg w-100" type="submit">Verify</button>
      </form>
      <p class="small text-center mt-4 mb-0"><a href="logout.php">Cancel and sign out</a></p>
    </div>
  </div>
</main>
<?php shell_bottom(); ?>
</body>
</html>
