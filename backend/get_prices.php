<?php
declare(strict_types=1);
require_once __DIR__ . '/db_connect.php';
header('Content-Type: application/json; charset=utf-8');

$rows = $pdo->query('SELECT id, price FROM products')->fetchAll(PDO::FETCH_ASSOC);
$prices = [];
foreach ($rows as $r) {
    $prices[(int) $r['id']] = (float) $r['price'];
}
echo json_encode(['ok' => true, 'prices' => $prices]);