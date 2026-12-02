<?php
// One-time database setup for the online copy (Harjinder, Week 6, DevOps).
// Runs sql/01 to sql/05 on the database in config.php (sql/00 is skipped: the host creates the database).
// After a successful run it writes install.lock, and from then on this page does nothing.
// The upload script (upload-to-infinityfree.ps1) puts this file next to the app.

header('Content-Type: text/html; charset=utf-8');
header('X-Robots-Tag: noindex');
$lock = __DIR__ . '/install.lock';
if (file_exists($lock)) {
    http_response_code(403);
    exit('<p>SCI Community is already installed. <a href="index.php">Open the app</a></p>');
}
if (!file_exists(__DIR__ . '/config.php')) {
    exit('<p>config.php is missing. Run the upload script again.</p>');
}
require __DIR__ . '/config.php';

mysqli_report(MYSQLI_REPORT_OFF);
$db = @new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, defined('DB_PORT') ? DB_PORT : 3306);
if ($db->connect_errno) {
    exit('<p>Could not connect to the database: ' . htmlspecialchars($db->connect_error) . '</p>');
}
$db->set_charset('utf8mb4');

$ok = true;
echo '<!doctype html><title>SCI Community setup</title><body style="font-family:sans-serif;max-width:720px;margin:40px auto">';
echo '<h1>SCI Community: database setup</h1><ul>';
foreach (['01_security_tables', '02_mfa_tables', '03_community_tables', '04_security_week6', '05_bi_views'] as $name) {
    $sql = file_get_contents(__DIR__ . "/sql/$name.sql");
    if ($sql === false) {
        echo "<li>$name: file missing</li>";
        $ok = false;
        break;
    }
    $error = null;
    if ($db->multi_query($sql)) {
        do {
            if ($r = $db->store_result()) {
                $r->free();
            }
            if ($db->errno) {
                $error = $db->error;
            }
        } while ($db->more_results() && $db->next_result());
    }
    if ($db->errno) {
        $error = $db->error;
    }
    if ($error && $name === '05_bi_views' && stripos($error, 'command denied') !== false) {
        // Free hosting does not allow CREATE VIEW. The app does not need the views; the same queries are in docs/bi-metrics.md.
        echo '<li>05_bi_views: skipped (this host does not allow database views)</li>';
        continue;
    }
    if ($error) {
        echo '<li style="color:#b00">' . $name . ': ' . htmlspecialchars($error) . '</li>';
        $ok = false;
        break;
    }
    echo "<li>$name: done</li>";
}
echo '</ul>';
if ($ok) {
    file_put_contents($lock, date('c'));
    echo '<p><b>All done.</b> <a href="index.php">Open SCI Community</a>. The first person to register becomes the super admin.</p>';
}
echo '</body>';
