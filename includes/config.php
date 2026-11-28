<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$secretsFile = __DIR__ . '/secrets.php';
$secrets = is_file($secretsFile) ? require $secretsFile : [];

$dbHost = $secrets['db_host'] ?? (getenv('DB_HOST') ?: 'localhost');
$dbUser = $secrets['db_user'] ?? (getenv('DB_USER') ?: 'root');
$dbPass = $secrets['db_pass'] ?? (getenv('DB_PASS') ?: '');
$dbName = $secrets['db_name'] ?? (getenv('DB_NAME') ?: 'pharmacy_pos');

try {
    $pdo = new PDO("mysql:host=$dbHost;dbname=$dbName;charset=utf8mb4", $dbUser, $dbPass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}
