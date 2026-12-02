<?php
/**
 * Turn two-step sign-in on or off (Amit, Week 5).
 * Any signed-in user can use it. Week 6: required for web admin, moderator, IT and super admin
 * (admin pages send them here until it is on, see require_admin_mfa() in auth.php).
 * The QR code is drawn in the browser (qrcode.js), so the secret is never sent to another site.
 */
require_once __DIR__ . '/includes/auth.php';
start_secure_session();
require_role(ROLE_STUDENT);

$pdo    = get_db();
$userId = (int) $_SESSION['user_id'];
$row    = $pdo->prepare('SELECT email, mfa_enabled FROM users WHERE user_id = :id');
$row->execute([':id' => $userId]);
$me     = $row->fetch();

$error = null;
$codes = null;   // recovery codes, shown once right after setup

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!check_csrf($_POST['csrf'] ?? null)) {
        $error = 'Your session expired. Please try again.';
    } elseif (($_POST['action'] ?? '') === 'enable' && !empty($_SESSION['mfa_new_secret'])) {
        $step = totp_verify($_SESSION['mfa_new_secret'], $_POST['code'] ?? '');
        if ($step === null) {
            $error = 'That code did not match. Check the time on your phone and try the newest code.';
        } else {
            $codes = enable_mfa($pdo, $userId, $_SESSION['mfa_new_secret'], $step);
            unset($_SESSION['mfa_new_secret']);
            $me['mfa_enabled'] = 1;
        }
    } elseif (($_POST['action'] ?? '') === 'disable' && (int) $me['mfa_enabled'] === 1) {
        $s = $pdo->prepare('SELECT mfa_secret, mfa_last_step FROM users WHERE user_id = :id');
        $s->execute([':id' => $userId]);
        $cur = $s->fetch();
        if (totp_verify($cur['mfa_secret'], $_POST['code'] ?? '', $cur['mfa_last_step'] === null ? null : (int) $cur['mfa_last_step']) === null) {
            $error = 'Enter a current code from your app to turn two-step sign-in off.';
        } else {
            disable_mfa($pdo, $userId);
            $me['mfa_enabled'] = 0;
        }
    }
}

if ((int) $me['mfa_enabled'] === 0 && empty($_SESSION['mfa_new_secret'])) {
    $_SESSION['mfa_new_secret'] = totp_new_secret();
}
$secret = $_SESSION['mfa_new_secret'] ?? null;
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Two-step sign-in – SCI Community</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="../pages/css/madan-theme.css" rel="stylesheet">
<?php require __DIR__ . '/../includes/pwa-head.php'; ?>
</head>
<body>
<?php require_once __DIR__ . '/../includes/shell.php'; shell_top(''); ?>
<main class="container sc-auth py-5">
  <div class="card">
    <div class="card-body p-4">
      <h1 class="h4 fw-bold mb-1">Two-step sign-in</h1>
      <p class="text-secondary small mb-4">Signed in as <?= htmlspecialchars($me['email']) ?></p>
      <?php if (isset($_GET['required']) && (int) $me['mfa_enabled'] === 0): ?>
        <div class="alert alert-warning" role="alert">Your role can change other people's data, so two-step sign-in must be on before you open admin pages.</div>
      <?php endif; ?>
      <?php if ($error): ?><div class="alert alert-danger" role="alert"><?= htmlspecialchars($error) ?></div><?php endif; ?>

      <?php if ($codes): ?>
        <div class="alert alert-success">Two-step sign-in is on.</div>
        <p class="fw-bold mb-1">Your recovery codes</p>
        <p class="small text-secondary">Each code works once if you lose your phone. Write them down now: they will not be shown again.</p>
        <ul class="list-unstyled font-monospace row row-cols-2 g-1 mb-3">
          <?php foreach ($codes as $c): ?><li class="col"><?= htmlspecialchars($c) ?></li><?php endforeach; ?>
        </ul>
        <a class="btn btn-sc w-100" href="../pages/home.php">Done</a>

      <?php elseif ((int) $me['mfa_enabled'] === 1): ?>
        <div class="alert alert-success">Two-step sign-in is on for your account.</div>
        <form method="post" novalidate>
          <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
          <input type="hidden" name="action" value="disable">
          <label class="form-label" for="code">To turn it off, enter a current code</label>
          <input class="form-control mb-3" id="code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" required>
          <button class="btn btn-outline-danger w-100" type="submit">Turn off two-step sign-in</button>
        </form>

      <?php else: ?>
        <ol class="small ps-3">
          <li>Install an authenticator app on your phone (Google Authenticator, Microsoft Authenticator or Authy).</li>
          <li>Scan this QR code, or type the key by hand.</li>
          <li>Enter the 6-digit code the app shows.</li>
        </ol>
        <div id="qr" class="d-flex justify-content-center my-3" aria-label="QR code for your authenticator app"></div>
        <p class="small text-center">Key: <code class="user-select-all"><?= htmlspecialchars(trim(chunk_split($secret, 4, ' '))) ?></code></p>
        <form method="post" novalidate>
          <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
          <input type="hidden" name="action" value="enable">
          <label class="form-label" for="code">Code from the app</label>
          <input class="form-control form-control-lg text-center mb-3" id="code" name="code" inputmode="numeric"
                 autocomplete="one-time-code" maxlength="6" placeholder="123456" required>
          <button class="btn btn-sc btn-lg w-100" type="submit">Turn on two-step sign-in</button>
        </form>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
        <script<?= csp_nonce_attr() ?>>
          new QRCode(document.getElementById('qr'), {
            text: <?= json_encode(totp_uri($me['email'], $secret)) ?>, width: 180, height: 180
          });
        </script>
      <?php endif; ?>
    </div>
  </div>
</main>
<?php shell_bottom(); ?>
</body>
</html>
