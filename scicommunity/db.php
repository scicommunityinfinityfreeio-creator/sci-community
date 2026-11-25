<?php
// Shared database connection for every page in the project.
// Usage:  require_once __DIR__ . '/db.php';  $pdo = get_db();

if (!file_exists(__DIR__ . '/config.php')) {
    http_response_code(500);
    exit('config.php is missing. Copy config.sample.php to config.php and add your database details.');
}
require_once __DIR__ . '/config.php';

function get_db(): PDO
{
    static $pdo = null;               // one connection per request
    if ($pdo === null) {
        $port = defined('DB_PORT') ? DB_PORT : 3306;   // older config.php files have no DB_PORT
        $dsn  = 'mysql:host=' . DB_HOST . ';port=' . $port . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,   // real prepared statements
        ]);
    }
    return $pdo;
}
