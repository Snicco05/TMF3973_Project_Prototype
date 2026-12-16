<?php
declare(strict_types=1);

$dbHost = 'sql304.byethost7.com';
$dbName = 'b7_43709971_zus_coffee';
$dbUser = 'b7_43709971';
$dbPass = 'Ainurhanum99';

$localConfig = __DIR__ . '/db_config.local.php';
if (is_file($localConfig)) {
    require $localConfig;
}

$dsn = "mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4";

try {
    $pdo = new PDO($dsn, $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    error_log('Database connection failed: ' . $e->getMessage());
    http_response_code(500);
    exit('Database connection failed. Please try again later.');
}
