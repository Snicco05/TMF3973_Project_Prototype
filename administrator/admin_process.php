<?php
declare(strict_types=1);
ob_start();

require_once __DIR__ . '/../backend/session_check.php';
require_once __DIR__ . '/../backend/db_connect.php';
start_secure_session();

header('Content-Type: application/json; charset=utf-8');

if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    ob_clean();
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Unauthorized admin access.']);
    exit;
}

const CATEGORIES = ['Coffee', 'Matcha', 'Coconut', 'Pistachio', 'Mango', 'Tea', 'Chocolate'];

function respond(array $data, int $code = 200): void
{
    if (ob_get_length() !== false) {
        ob_clean();
    }
    http_response_code($code);
    echo json_encode($data);
    exit;
}

function read_product_input(): array
{
    $name = trim((string) ($_POST['name'] ?? ''));
    $category = (string) ($_POST['category'] ?? '');
    $description = trim((string) ($_POST['description'] ?? ''));
    $price = filter_var($_POST['price'] ?? '', FILTER_VALIDATE_FLOAT);

    if ($name === '' || mb_strlen($name) > 100) {
        respond(['ok' => false, 'error' => 'Drink name is required (max 100 characters).'], 422);
    }
    if (!in_array($category, CATEGORIES, true)) {
        respond(['ok' => false, 'error' => 'Invalid category.'], 422);
    }
    if ($description === '' || mb_strlen($description) > 255) {
        respond(['ok' => false, 'error' => 'Description is required (max 255 characters).'], 422);
    }
    if ($price === false || $price < 1 || $price > 999.99) {
        respond(['ok' => false, 'error' => 'Price must be between RM 1.00 and RM 999.99.'], 422);
    }

    return [$name, $category, $description, round((float) $price, 2)];
}

function handle_image_upload(?string $existingImage = null): string
{
    if (empty($_FILES['image']) || $_FILES['image']['error'] === UPLOAD_ERR_NO_FILE) {
        return $existingImage ?: 'spanish_latte.png';
    }

    if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
        respond(['ok' => false, 'error' => 'Image upload failed.'], 422);
    }

    $allowedMime = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($_FILES['image']['tmp_name']);
    if (!isset($allowedMime[$mime])) {
        respond(['ok' => false, 'error' => 'Only JPG, PNG, or WEBP images are allowed.'], 422);
    }

    $filename = 'drink_' . bin2hex(random_bytes(6)) . '.' . $allowedMime[$mime];
    $destDir = __DIR__ . '/../registered_member/assets/';
    if (!is_dir($destDir)) {
        mkdir($destDir, 0755, true);
    }
    move_uploaded_file($_FILES['image']['tmp_name'], $destDir . $filename);
    return $filename;
}

function build_sales(PDO $pdo, string $period): array
{
    $today = new DateTimeImmutable('today');
    $buckets = [];

    if ($period === 'weekly') {
        for ($i = 3; $i >= 0; $i--) {
            $end = $today->modify('+1 day')->modify('-' . ($i * 7) . ' days');
            $start = $end->modify('-7 days');
            $buckets[] = ['label' => 'Week ' . (4 - $i), 'start' => $start, 'end' => $end];
        }
    } elseif ($period === 'monthly') {
        for ($i = 4; $i >= 0; $i--) {
            $start = $today->modify('first day of this month')->modify("-{$i} months");
            $buckets[] = ['label' => $start->format('M Y'), 'start' => $start, 'end' => $start->modify('+1 month')];
        }
    } else {
        $period = 'daily';
        for ($i = 6; $i >= 0; $i--) {
            $start = $today->modify("-{$i} days");
            $buckets[] = ['label' => $start->format('D d'), 'start' => $start, 'end' => $start->modify('+1 day')];
        }
    }

    $from = $buckets[0]['start']->format('Y-m-d H:i:s');
    $to = end($buckets)['end']->format('Y-m-d H:i:s');

    $stmt = $pdo->prepare("
        SELECT o.order_code, COALESCE(u.full_name, 'Member') AS member,
               o.order_date, o.total_amount,
               COALESCE(GROUP_CONCAT(CONCAT(oi.quantity, 'x ', p.name) SEPARATOR ', '), 'ZUS Order') AS items
        FROM orders o
        LEFT JOIN users u ON u.id = o.user_id
        LEFT JOIN order_items oi ON oi.order_id = o.id
        LEFT JOIN products p ON p.id = oi.product_id
        WHERE o.status = 'completed' AND o.order_date >= ? AND o.order_date < ?
        GROUP BY o.id
        ORDER BY o.order_date DESC
    ");
    $stmt->execute([$from, $to]);
    $orders = $stmt->fetchAll();

    $totals = array_fill(0, count($buckets), 0.0);
    $sum = 0.0;

    foreach ($orders as $o) {
        $t = new DateTimeImmutable($o['order_date']);
        foreach ($buckets as $i => $b) {
            if ($t >= $b['start'] && $t < $b['end']) {
                $totals[$i] += (float) $o['total_amount'];
                break;
            }
        }
        $sum += (float) $o['total_amount'];
    }

    $transactions = array_map(fn($o) => [
        'id' => $o['order_code'],
        'member' => $o['member'],
        'date' => substr($o['order_date'], 0, 10),
        'items' => $o['items'],
        'total' => (float) $o['total_amount'],
    ], array_slice($orders, 0, 50));

    return [
        'period' => $period,
        'labels' => array_column($buckets, 'label'),
        'totals' => array_map(fn($v) => round($v, 2), $totals),
        'revenue' => round($sum, 2),
        'orders' => count($orders),
        'transactions' => $transactions,
    ];
}

$action = (string) ($_REQUEST['action'] ?? '');

try {
    switch ($action) {
        case 'create':
        case 'product_add':
            [$name, $category, $description, $price] = read_product_input();
            $image = handle_image_upload();
            $stmt = $pdo->prepare(
                'INSERT INTO products (name, category, description, price, image) VALUES (?, ?, ?, ?, ?)'
            );
            $stmt->execute([$name, $category, $description, $price, $image]);
            respond([
                'ok' => true,
                'product' => [
                    'id' => (int) $pdo->lastInsertId(),
                    'name' => $name,
                    'category' => $category,
                    'description' => $description,
                    'price' => $price,
                    'image' => $image,
                ],
            ]);

        case 'update':
        case 'product_update':
            $id = (int) ($_POST['product_id'] ?? $_POST['id'] ?? 0);
            [$name, $category, $description, $price] = read_product_input();

            $cur = $pdo->prepare('SELECT image FROM products WHERE id = ?');
            $cur->execute([$id]);
            $row = $cur->fetch();
            if (!$row) {
                respond(['ok' => false, 'error' => 'Product not found.'], 404);
            }

            $image = handle_image_upload($row['image']);
            $stmt = $pdo->prepare(
                'UPDATE products SET name = ?, category = ?, description = ?, price = ?, image = ? WHERE id = ?'
            );
            $stmt->execute([$name, $category, $description, $price, $image, $id]);
            respond([
                'ok' => true,
                'product' => [
                    'id' => $id,
                    'name' => $name,
                    'category' => $category,
                    'description' => $description,
                    'price' => $price,
                    'image' => $image,
                ],
            ]);

        case 'delete':
        case 'product_delete':
            $id = (int) ($_POST['product_id'] ?? $_POST['id'] ?? 0);
            $stmt = $pdo->prepare('DELETE FROM products WHERE id = ?');
            $stmt->execute([$id]);
            respond(['ok' => true, 'id' => $id]);

        case 'sales':
            $period = (string) ($_GET['period'] ?? 'daily');
            respond(['ok' => true] + build_sales($pdo, $period));

        default:
            respond(['ok' => false, 'error' => 'Unknown action.'], 400);
    }
} catch (PDOException $e) {
    error_log('Admin process DB error: ' . $e->getMessage());
    respond(['ok' => false, 'error' => 'Database error.'], 500);
}