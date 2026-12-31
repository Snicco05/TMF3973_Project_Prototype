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
    $catalog = get_catalog($pdo); $merged = [];
    foreach ($raw as $row) {
        $id = (int) ($row['id'] ?? 0); $qty = (int) ($row['quantity'] ?? 0);
        if (!isset($catalog[$id]) || $qty < 1) continue;
        $bean = trim((string)($row['bean'] ?? 'Lydia'));
        $milk = trim((string)($row['milk'] ?? 'Dairy'));
        $ice = trim((string)($row['ice'] ?? 'Normal')); $size = ($row['size'] ?? '') === 'Large' ? 'Large' : 'Regular';
        if (!in_array($bean, ['Lydia','Boss'], true) || !in_array($milk, ['Dairy','Soy','Almond','OATSIDE'], true) || !in_array($ice, ['Normal','Less'], true)) continue;
        $extraEspresso = filter_var($row['extra_espresso'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $milkCharges = ['Dairy'=>0.00, 'Soy'=>2.00, 'Almond'=>3.00, 'OATSIDE'=>3.00];
        $basePrice = (float)$catalog[$id]['price'];
        $unitPrice = round($basePrice + ($extraEspresso ? 2.00 : 0.00) + $milkCharges[$milk] + ($size === 'Large' ? 2.00 : 0.00), 2);
        $notes = "Bean: {$bean}, Espresso: " . ($extraEspresso ? 'Extra shot' : 'Regular') . ", Milk: {$milk}, Ice: " . ($ice === 'Less' ? 'Less ice' : 'Normal ice') . ", Size: {$size}";
        // No coffee options for these drinks
        if (in_array($pdo->query("SELECT category FROM products WHERE id = $id")->fetchColumn(), ['Matcha', 'Chocolate', 'Tea'], true)) {
            $notes = str_replace(["Bean: {$bean}, ", "Espresso: Regular, "], '', $notes);
        }
        $key = implode('_', [$id, $bean, (int)$extraEspresso, $milk, $ice, $size]);
        if (!isset($merged[$key])) $merged[$key] = ['id'=>$id,'name'=>$catalog[$id]['name'],'bean'=>$bean,'extra_espresso'=>$extraEspresso,'milk'=>$milk,'ice'=>$ice,'customization_notes'=>$notes,'price'=>$unitPrice,'quantity'=>0];
        $merged[$key]['quantity'] = min(20, $merged[$key]['quantity'] + $qty);
    }
    $lines=[]; $subtotal=0.00;
    foreach ($merged as $item) { $lineTotal=round($item['price']*$item['quantity'],2); $subtotal += $lineTotal; $item['line_total']=$lineTotal; $lines[]=$item; }
    return [$lines, round($subtotal,2)];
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
    if (strlen($num) !== 16) {
        $errors['card_number'] = 'Enter a 16-digit dummy card number (e.g. 1234 5678 1234 5678).';
    }
    if (!preg_match('/^(0[1-9]|1[0-2])\/(\d{2})$/', $in('card_expiry'), $m)) {
        $errors['card_expiry'] = 'Use MM/YY format (e.g. 12/28).';
    } elseif ((int) ('20' . $m[2]) * 100 + (int) $m[1] < (int) date('Ym')) {
        $errors['card_expiry'] = 'Expiry date cannot be in the past.';
    }
    if (!preg_match('/^\d{3}$/', $in('card_cvv'))) {
        $errors['card_cvv'] = 'Enter a 3-digit CVV (e.g. 123).';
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

// If a price changed after the page loaded, reload checkout with the new price
$catalog = get_catalog($pdo);
foreach ($rawCart as $row) {
    $id = (int) ($row['id'] ?? 0);
    if (isset($catalog[$id]) && abs($catalog[$id]['price'] - (float) ($row['base_price'] ?? 0)) > 0.001) {
        $old = $_POST;
        unset($old['card_number'], $old['card_cvv'], $old['card_expiry'], $old['csrf']);
        $_SESSION['checkout_old'] = $old;
        header('Location: checkout.php');
        exit;
    }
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
    'INSERT INTO order_items
        (order_id, product_id, customization_notes, quantity, unit_price)
     VALUES (?, ?, ?, ?, ?)'
);

foreach ($lines as $item) {
    $itemStmt->execute([
        $orderId,
        $item['id'],
        $item['customization_notes'],
        $item['quantity'],
        $item['price']
    ]);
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
    fn($i) =>
        "- {$i['name']}\n"
        . "  {$i['customization_notes']}\n"
        . "  Quantity: {$i['quantity']}\n"
        . "  Unit Price: " . rm($i['price']) . "\n"
        . "  Subtotal: " . rm($i['line_total']),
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

$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
header('Location: checkout.php?receipt=' . urlencode($orderCode));
exit;