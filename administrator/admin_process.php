<?php

session_start();
header('Content-Type: application/json; charset=utf-8');

/* ---------- 1. DATABASE SETTINGS (edit these) ---------- */
const DB_HOST = 'localhost';
const DB_NAME = 'zus_coffee';
const DB_USER = 'root';
const DB_PASS = '';

const REQUIRE_ADMIN_LOGIN = true;


const REQUIRE_CSRF = false;

const CATEGORIES = ['Coffee', 'Matcha', 'Coconut', 'Pistachio', 'Mango', 'Tea', 'Chocolate'];

function respond(array $data, int $code = 200): void {
    http_response_code($code);
    echo json_encode($data);
    exit;
}

/* ---------- 2. BLOCK AFTER LOGOUT ---------- */
if (REQUIRE_ADMIN_LOGIN && !empty($_SESSION['logged_out'])) {
    respond(['ok' => false, 'error' => 'You have logged out.'], 403);
}

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER, DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
         PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
} catch (PDOException $e) {
    respond(['ok' => false, 'error' => 'Database connection failed.'], 500);
}

$method = $_SERVER['REQUEST_METHOD'];
if (REQUIRE_CSRF && $method === 'POST') {
    $sent = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $sent)) {
        respond(['ok' => false, 'error' => 'Invalid security token. Refresh the page.'], 403);
    }
}

$action = $_REQUEST['action'] ?? '';

try {
    switch ($action) {

       
        case 'product_add':
            [$name, $category, $price] = read_product_input();
            $stmt = $pdo->prepare('INSERT INTO products (name, category, price) VALUES (?, ?, ?)');
            $stmt->execute([$name, $category, $price]);
            respond(['ok' => true, 'product' => [
                'id' => (int)$pdo->lastInsertId(),
                'name' => $name, 'category' => $category, 'price' => $price,
            ]]);

        
        case 'product_update':
            $id = (int)($_POST['id'] ?? 0);
            [$name, $category, $price] = read_product_input();
            $stmt = $pdo->prepare('UPDATE products SET name = ?, category = ?, price = ? WHERE id = ?');
            $stmt->execute([$name, $category, $price, $id]);
            respond(['ok' => true, 'product' => [
                'id' => $id, 'name' => $name, 'category' => $category, 'price' => $price,
            ]]);

        /* ===== PRODUCT: DELETE ===== */
        case 'product_delete':
            $id = (int)($_POST['id'] ?? 0);
            $stmt = $pdo->prepare('DELETE FROM products WHERE id = ?');
            $stmt->execute([$id]);
            respond(['ok' => true, 'id' => $id]);

        /* ===== SALES: CHART + KPI + TABLE ===== */
        case 'sales':
            $period = $_GET['period'] ?? 'daily';
            respond(['ok' => true] + build_sales($pdo, $period));

        default:
            respond(['ok' => false, 'error' => 'Unknown action.'], 400);
    }
} catch (PDOException $e) {
    respond(['ok' => false, 'error' => 'Database error.'], 500);
}


function read_product_input(): array {
    $name     = trim($_POST['name'] ?? '');
    $category = $_POST['category'] ?? '';
    $price    = filter_var($_POST['price'] ?? '', FILTER_VALIDATE_FLOAT);

    if ($name === '' || mb_strlen($name) > 80) {
        respond(['ok' => false, 'error' => 'Drink name is required (max 80 characters).'], 422);
    }
    if (!in_array($category, CATEGORIES, true)) {
        respond(['ok' => false, 'error' => 'Invalid category.'], 422);
    }
    if ($price === false || $price < 1 || $price > 999.99) {
        respond(['ok' => false, 'error' => 'Price must be between RM 1.00 and RM 999.99.'], 422);
    }
    return [$name, $category, round($price, 2)];
}


function build_sales(PDO $pdo, string $period): array {
    $today   = new DateTimeImmutable('today');
    $buckets = [];   // each: label, start, end (end is exclusive)

    if ($period === 'weekly') {                    // last 4 rolling weeks
        for ($i = 3; $i >= 0; $i--) {
            $end   = $today->modify('+1 day')->modify('-' . ($i * 7) . ' days');
            $start = $end->modify('-7 days');
            $buckets[] = ['label' => 'Week ' . (4 - $i), 'start' => $start, 'end' => $end];
        }
    } elseif ($period === 'monthly') {             // last 5 calendar months
        for ($i = 4; $i >= 0; $i--) {
            $start = $today->modify('first day of this month')->modify("-$i months");
            $buckets[] = ['label' => $start->format('M'), 'start' => $start,
                          'end' => $start->modify('+1 month')];
        }
    } else {                                       // daily: last 7 days
        $period = 'daily';
        for ($i = 6; $i >= 0; $i--) {
            $start = $today->modify("-$i days");
            $buckets[] = ['label' => $start->format('D'), 'start' => $start,
                          'end' => $start->modify('+1 day')];
        }
    }

    $from = $buckets[0]['start']->format('Y-m-d H:i:s');
    $to   = end($buckets)['end']->format('Y-m-d H:i:s');

    $stmt = $pdo->prepare(
        "SELECT o.order_code, COALESCE(m.name, 'Guest') AS member, o.created_at, o.total,
                GROUP_CONCAT(CONCAT(oi.quantity, 'x ', oi.product_name) SEPARATOR ', ') AS items
         FROM orders o
         LEFT JOIN members m      ON m.id = o.member_id
         LEFT JOIN order_items oi ON oi.order_id = o.id
         WHERE o.status = 'completed' AND o.created_at >= ? AND o.created_at < ?
         GROUP BY o.id
         ORDER BY o.created_at DESC"
    );
    $stmt->execute([$from, $to]);
    $orders = $stmt->fetchAll();

    $totals = array_fill(0, count($buckets), 0.0);
    $sum = 0.0;
    foreach ($orders as $o) {
        $t = new DateTimeImmutable($o['created_at']);
        foreach ($buckets as $i => $b) {
            if ($t >= $b['start'] && $t < $b['end']) { $totals[$i] += (float)$o['total']; break; }
        }
        $sum += (float)$o['total'];
    }

    $transactions = array_map(fn($o) => [
        'id'     => $o['order_code'],
        'member' => $o['member'],
        'date'   => substr($o['created_at'], 0, 10),
        'items'  => $o['items'] ?? '',
        'total'  => (float)$o['total'],
    ], array_slice($orders, 0, 50));

    return [
        'period'       => $period,
        'labels'       => array_column($buckets, 'label'),
        'totals'       => array_map(fn($v) => round($v, 2), $totals),
        'revenue'      => round($sum, 2),
        'orders'       => count($orders),
        'transactions' => $transactions,
    ];
}