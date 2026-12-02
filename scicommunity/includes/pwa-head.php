<?php
// PWA tags for the <head> of every page (Harjinder, Week 5).
// Usage: inside <head>, add a PHP line that requires this file, for example
//   require __DIR__ . '/../includes/pwa-head.php';   (the path depends on the page's folder)
// Works out the project's web address itself, so it is correct from /, /pages, /auth or /admin.

$pwaRoot   = str_replace('\\', '/', realpath(__DIR__ . '/..'));
$pwaScript = str_replace('\\', '/', realpath($_SERVER['SCRIPT_FILENAME'] ?? ''));
$pwaBase   = $_SERVER['SCRIPT_NAME'] ?? '/';
$pwaBase   = ($pwaScript !== '' && str_starts_with($pwaScript, $pwaRoot))
    ? substr($pwaBase, 0, strlen($pwaBase) - strlen(substr($pwaScript, strlen($pwaRoot))))
    : rtrim(dirname($pwaBase), '/');
$pwaBase   = htmlspecialchars(rtrim($pwaBase, '/'));
?>
  <link rel="manifest" href="<?= $pwaBase ?>/manifest.webmanifest">
  <meta name="theme-color" content="#3b2f8f">
  <meta name="mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-title" content="SCI Community">
  <link rel="apple-touch-icon" href="<?= $pwaBase ?>/icons/icon-192.png">
  <link rel="icon" type="image/png" sizes="192x192" href="<?= $pwaBase ?>/icons/icon-192.png">
  <script<?= function_exists('csp_nonce_attr') ? csp_nonce_attr() : '' ?>>
    if ('serviceWorker' in navigator) {
      window.addEventListener('load', function () {
        navigator.serviceWorker.register('<?= $pwaBase ?>/sw.js', { scope: '<?= $pwaBase ?>/' });
      });
    }
  </script>
