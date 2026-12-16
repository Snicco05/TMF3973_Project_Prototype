<?php
declare(strict_types=1);

require_once __DIR__ . '/../../backend/session_check.php';
require_role('member', '../../public_user/login/login.php');
require_once __DIR__ . '/../../backend/db_connect.php';
require_once __DIR__ . '/../../backend/mailer.php';

const DELIVERY_FEE = 5.00;
const SST_RATE = 0.06;
const BANKS = ['Maybank2u', 'CIMB Clicks', 'Public Bank', 'RHB Now', 'Hong Leong Connect', 'Bank Islam'];
const WALLETS = ["Touch 'n Go eWallet", 'GrabPay', 'Boost', 'ShopeePay'];

function get_catalog(PDO $pdo): array
{
    $rows = $pdo->query('SELECT id, name, price FROM products')->fetchAll();
    $catalog = [];
    foreach ($rows as $r) {
        $catalog[(int) $r['id']] = [
            'name' => $r['name'],
            'price' => (float) $r['price'],
        ];
    }
    return $catalog;
}

function price_cart(PDO $pdo, array $raw): array
{
    $catalog = get_catalog($pdo);
    $merged = [];
    foreach ($raw as $row) {
        $id = (int) ($row['id'] ?? 0);
        $qty = (int) ($row['quantity'] ?? 0);
        if (!isset($catalog[$id]) || $qty < 1) {
            continue;
        }
        $merged[$id] = min(20, ($merged[$id] ?? 0) + $qty);
    }

    $lines = [];
    $subtotal = 0.0;
    foreach ($merged as $id => $qty) {
        $p = $catalog[$id];
        $lt = round($p['price'] * $qty, 2);
        $subtotal += $lt;
        $lines[] = [
            'id' => $id,
            'name' => $p['name'],
            'price' => $p['price'],
            'quantity' => $qty,
            'line_total' => $lt,
        ];
    }
    return [$lines, round($subtotal, 2)];
}

function order_totals(float $subtotal, string $method): array
{
    $delivery = $method === 'delivery' ? DELIVERY_FEE : 0.00;
    $tax = round($subtotal * SST_RATE, 2);
    return [
        'subtotal' => $subtotal,
        'delivery' => $delivery,
        'tax' => $tax,
        'total' => round($subtotal + $delivery + $tax, 2),
    ];
}

function h($v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}

function rm($v): string
{
    return 'RM ' . number_format((float) $v, 2);
}

if (basename($_SERVER['SCRIPT_FILENAME']) !== basename(__FILE__)) {
    return;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: checkout.php');
    exit;
}

$in = fn(string $k): string => trim((string) ($_POST[$k] ?? ''));
if (!verify_csrf_token($in('csrf'))) {
    http_response_code(403);
    exit('Invalid security token. Please refresh and try again.');
}

$errors = [];
$method = in_array($in('method'), ['delivery', 'pickup'], true) ? $in('method') : 'delivery';
$payment = $in('payment');

$name = $in('name');
$phone = preg_replace('/[\s-]/', '', $in('phone'));
$email = $in('email');

if (mb_strlen($name) < 2) {
    $errors['name'] = 'Please enter your full name.';
}
if (!preg_match('/^\+?6?01\d{8,9}$/', $phone)) {
    $errors['phone'] = 'Enter a valid Malaysian mobile number.';
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors['email'] = 'Enter a valid email address.';
}

$address = $in('address');
$city = $in('city');
$postcode = $in('postcode');
if ($method === 'delivery') {
    if ($address === '') {
        $errors['address'] = 'Please enter your delivery address.';
    }
    if ($city === '') {
        $errors['city'] = 'Please enter your city.';
    }
    if (!preg_match('/^\d{5}$/', $postcode)) {
        $errors['postcode'] = 'Postcode must be 5 digits.';
    }
} else {
    $address = $city = $postcode = '';
}

$paymentDetail = '';
if (!in_array($payment, ['card', 'fpx', 'ewallet', 'cash'], true)) {
    $errors['payment'] = 'Please choose a payment method.';
} elseif ($payment === 'cash' && $method !== 'pickup') {
    $errors['payment'] = 'Pay at Store is only available for self pickup.';
} elseif ($payment === 'card') {
    $num = preg_replace('/\D/', '', $in('card_number'));
    $luhn = function (string $n): bool {
        $sum = 0;
        $alt = false;
        for ($i = strlen($n) - 1; $i >= 0; $i--) {
            $d = (int) $n[$i];
            if ($alt) {
                $d *= 2;
                if ($d > 9) {
                    $d -= 9;
                }
            }
            $sum += $d;
            $alt = !$alt;
        }
        return $sum % 10 === 0;
    };
    if (strlen($num) < 13 || strlen($num) > 19 || !$luhn($num)) {
        $errors['card_number'] = 'Enter a valid card number.';
    }
    if (!preg_match('/^(0[1-9]|1[0-2])\/(\d{2})$/', $in('card_expiry'), $m)) {
        $errors['card_expiry'] = 'Use MM/YY format.';
    } elseif ((int) ('20' . $m[2]) * 100 + (int) $m[1] < (int) date('Ym')) {
        $errors['card_expiry'] = 'This card has expired.';
    }
    if (!preg_match('/^\d{3,4}$/', $in('card_cvv'))) {
        $errors['card_cvv'] = 'Enter the 3 or 4 digit CVV.';
    }
    $paymentDetail = 'Card ending ' . substr($num, -4);
} elseif ($payment === 'fpx') {
    if (!in_array($in('bank'), BANKS, true)) {
        $errors['bank'] = 'Please select a bank.';
    }
    $paymentDetail = $in('bank');
} elseif ($payment === 'ewallet') {
    if (!in_array($in('wallet'), WALLETS, true)) {
        $errors['wallet'] = 'Please select an e-wallet.';
    }
    $paymentDetail = $in('wallet');
} else {
    $paymentDetail = 'Pay at store';
}

$rawCart = json_decode($in('cart'), true);
[$lines, $subtotal] = price_cart($pdo, is_array($rawCart) ? $rawCart : []);
if (!$lines) {
    $errors['cart'] = 'Your cart is empty or contains unavailable items.';
}

if ($errors) {
    $old = $_POST;
    $old['method'] = $method;
    unset($old['card_number'], $old['card_cvv'], $old['card_expiry'], $old['csrf']);
    $_SESSION['checkout_errors'] = $errors;
    $_SESSION['checkout_old'] = $old;
    header('Location: checkout.php');
    exit;
}

$totals = order_totals($subtotal, $method);
$orderCode = 'ZUS' . date('ymd') . strtoupper(bin2hex(random_bytes(3)));
$userId = (int) $_SESSION['user_id'];

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("
        INSERT INTO orders (
            user_id, order_code, customer_name, phone, email, method,
            address, city, postcode, notes, payment_method, payment_detail,
            subtotal, delivery_fee, tax, total_amount, status
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'completed')
    ");
    $stmt->execute([
        $userId,
        $orderCode,
        $name,
        $phone,
        $email,
        $method,
        $address,
        $city,
        $postcode,
        $in('notes'),
        $payment,
        $paymentDetail,
        $totals['subtotal'],
        $totals['delivery'],
        $totals['tax'],
        $totals['total'],
    ]);

    $orderId = (int) $pdo->lastInsertId();
    $itemStmt = $pdo->prepare(
        'INSERT INTO order_items (order_id, product_id, quantity, unit_price) VALUES (?, ?, ?, ?)'
    );
    foreach ($lines as $item) {
        $itemStmt->execute([$orderId, $item['id'], $item['quantity'], $item['price']]);
    }

    $pdo->commit();
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Order save failed: ' . $e->getMessage());
    $_SESSION['checkout_errors'] = ['cart' => 'Database error while saving order. Please try again.'];
    header('Location: checkout.php');
    exit;
}

// Send order confirmation email
$itemSummary = implode("\n", array_map(
    fn($i) => "- {$i['quantity']}x {$i['name']} (RM " . number_format($i['line_total'], 2) . ')',
    $lines
));
send_system_email(
    $email,
    "ZUS Coffee Order Receipt #{$orderCode}",
    "Thank you for ordering with ZUS Coffee, {$name}!\n\n"
    . "Order Reference: #{$orderCode}\n"
    . "Order Type: " . ucfirst($method) . "\n"
    . "Payment: " . strtoupper($payment) . " ({$paymentDetail})\n\n"
    . "Items:\n{$itemSummary}\n\n"
    . "Subtotal: " . rm($totals['subtotal']) . "\n"
    . "Delivery: " . rm($totals['delivery']) . "\n"
    . "SST (6%): " . rm($totals['tax']) . "\n"
    . "Total Paid: " . rm($totals['total']) . "\n\n"
    . "Enjoy your coffee!"
);

$_SESSION['csrf'] = bin2hex(random_bytes(32));
header('Location: checkout.php?receipt=' . urlencode($orderCode));
exit;