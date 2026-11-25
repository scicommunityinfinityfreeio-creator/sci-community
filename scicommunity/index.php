<?php
// Front door: opens the app. Signed-in users go to their homepage, visitors to the welcome page.
// The team's build status page is at status.php.
require_once __DIR__ . '/auth/includes/session.php';
start_secure_session();
header('Location: pages/' . (!empty($_SESSION['user_id']) ? 'home.php' : 'welcome.php'));
exit;
