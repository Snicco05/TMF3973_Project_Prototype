<?php
/*
 * ZUS Coffee - Checkout logic.
 * Included by checkout.php (config + helpers) and also the POST target of the form.
 *
 * TODO (database): in the "SAVE ORDER" section, INSERT into `orders` / `order_items`.
 * Suggested MySQL schema:
 *   CREATE TABLE orders (order_id INT AUTO_INCREMENT PRIMARY KEY, order_no VARCHAR(20) UNIQUE,
 *     member_id INT NULL, customer_name VARCHAR(80), phone VARCHAR(15), email VARCHAR(120),
 *     method ENUM('delivery','pickup'), address VARCHAR(150), city VARCHAR(60), postcode CHAR(5),
 *     notes VARCHAR(200), payment_method ENUM('card','fpx','ewallet','cash'),
 *     payment_detail VARCHAR(60), status VARCHAR(20), subtotal DECIMAL(8,2),
 *     delivery_fee DECIMAL(8,2), tax DECIMAL(8,2), total DECIMAL(8,2),
 *     placed_at DATETIME DEFAULT CURRENT_TIMESTAMP);
 *   CREATE TABLE order_items (item_id INT AUTO_INCREMENT PRIMARY KEY, order_id INT, product_id INT,
 *     name VARCHAR(100), unit_price DECIMAL(8,2), quantity INT, line_total DECIMAL(8,2),
 *     FOREIGN KEY (order_id) REFERENCES orders(order_id) ON DELETE CASCADE);
 */

/* ---------- CONFIG & CATALOGUE (keep in sync with browse_menu.php) ---------- */
const DELIVERY_FEE = 5.00;
const SST_RATE     = 0.06;
const BANKS   = ['Maybank2u', 'CIMB Clicks', 'Public Bank', 'RHB Now', 'Hong Leong Connect', 'Bank Islam'];
const WALLETS = ["Touch 'n Go eWallet", 'GrabPay', 'Boost', 'ShopeePay'];

function get_catalog(): array {
    return [
        1 => ["name" => "Iced Spanish Latte", "price" => 12.90],
        2 => ["name" => "Iced Americano",     "price" => 8.90],
        3 => ["name" => "Iced Matcha Latte",  "price" => 13.90],
    ];
}

function price_cart(array $raw): array {
    $catalog = get_catalog(); $merged = [];
    foreach ($raw as $row) {
        $id = (int)($row['id'] ?? 0); $qty = (int)($row['quantity'] ?? 0);
        if (!isset($catalog[$id]) || $qty < 1) continue;
        $merged[$id] = min(20, ($merged[$id] ?? 0) + $qty);
    }
    $lines = []; $subtotal = 0.0;
    foreach ($merged as $id => $qty) {
        $p = $catalog[$id]; $lt = round($p['price'] * $qty, 2); $subtotal += $lt;
        $lines[] = ["id" => $id, "name" => $p['name'], "price" => $p['price'], "quantity" => $qty, "line_total" => $lt];
    }
    return [$lines, round($subtotal, 2)];
}

function order_totals(float $subtotal, string $method): array {
    $delivery = $method === 'delivery' ? DELIVERY_FEE : 0.00;
    $tax = round($subtotal * SST_RATE, 2);
    return ["subtotal" => $subtotal, "delivery" => $delivery, "tax" => $tax,
            "total" => round($subtotal + $delivery + $tax, 2)];
}

function h($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function rm($v): string { return 'RM ' . number_format((float)$v, 2); }

/* Everything below only runs when this file is the form's POST target. */
if (basename($_SERVER['SCRIPT_FILENAME']) !== basename(__FILE__)) return;

session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: checkout.php'); exit; }

$in = fn(string $k): string => trim((string)($_POST[$k] ?? ''));

if (!hash_equals($_SESSION['csrf'] ?? '', $in('csrf'))) {
    http_response_code(403);
    exit('Invalid request. Please go back and try again.');
}

$errors  = [];
$method  = in_array($in('method'), ['delivery', 'pickup'], true) ? $in('method') : 'delivery';
$payment = $in('payment');

// Contact
$name  = $in('name');
$phone = preg_replace('/[\s-]/', '', $in('phone'));
$email = $in('email');
if (mb_strlen($name) < 2)                       $errors['name']  = 'Please enter your full name.';
if (!preg_match('/^\+?6?01\d{8,9}$/', $phone))  $errors['phone'] = 'Enter a valid Malaysian mobile number.';
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Enter a valid email address.';

// Address
$address = $in('address'); $city = $in('city'); $postcode = $in('postcode');
if ($method === 'delivery') {
    if ($address === '')                     $errors['address']  = 'Please enter your delivery address.';
    if ($city === '')                        $errors['city']     = 'Please enter your city.';
    if (!preg_match('/^\d{5}$/', $postcode)) $errors['postcode'] = 'Postcode must be 5 digits.';
} else {
    $address = $city = $postcode = '';
}

// Payment
$paymentDetail = '';
if (!in_array($payment, ['card', 'fpx', 'ewallet', 'cash'], true)) {
    $errors['payment'] = 'Please choose a payment method.';
} elseif ($payment === 'cash' && $method !== 'pickup') {
    $errors['payment'] = 'Pay at Store is only available for self pickup.';
} elseif ($payment === 'card') {
    $num = preg_replace('/\D/', '', $in('card_number'));
    $luhn = function (string $n): bool {
        $sum = 0; $alt = false;
        for ($i = strlen($n) - 1; $i >= 0; $i--) {
            $d = (int)$n[$i];
            if ($alt) { $d *= 2; if ($d > 9) $d -= 9; }
            $sum += $d; $alt = !$alt;
        }
        return $sum % 10 === 0;
    };

    $num = preg_replace('/\D/','',$in('card_number'));

    if (strlen($num) < 13 || strlen($num) > 19) { 
        $errors['card_number'] = 'Enter a valid card number.';}
    if (!preg_match('/^(0[1-9]|1[0-2])\/(\d{2})$/', $in('card_expiry'), $m)) {
        $errors['card_expiry'] = 'Use MM/YY format.';
    } elseif ((int)('20' . $m[2]) * 100 + (int)$m[1] < (int)date('Ym')) {
        $errors['card_expiry'] = 'This card has expired.';
    }
    if (!preg_match('/^\d{3,4}$/', $in('card_cvv'))) $errors['card_cvv'] = 'Enter the 3 or 4 digit CVV.';
    $paymentDetail = 'Card ending ' . substr($num, -4);   // never store the full number
} elseif ($payment === 'fpx') {
    if (!in_array($in('bank'), BANKS, true)) $errors['bank'] = 'Please select a bank.';
    $paymentDetail = $in('bank');
} elseif ($payment === 'ewallet') {
    if (!in_array($in('wallet'), WALLETS, true)) $errors['wallet'] = 'Please select an e-wallet.';
    $paymentDetail = $in('wallet');
} else {
    $paymentDetail = 'Pay at store';
}

// Cart is re-priced on the server; browser prices are ignored.
$rawCart = json_decode($in('cart'), true);
[$lines, $subtotal] = price_cart(is_array($rawCart) ? $rawCart : []);
if (!$lines) $errors['cart'] = 'Your cart is empty or contains unavailable items.';

if ($errors) {
    $old = $_POST;
    $old['method'] = $method;
    unset($old['card_number'], $old['card_cvv'], $old['card_expiry'], $old['csrf']); // never keep card data
    $_SESSION['checkout_errors'] = $errors;
    $_SESSION['checkout_old']    = $old;
    header('Location: checkout.php');
    exit;
}

/* ---------- SAVE ORDER ---------- */
$order = [
    'order_no'  => 'ZUS' . date('ymd') . strtoupper(bin2hex(random_bytes(3))),
    'placed_at' => date('Y-m-d H:i:s'),
    'member'    => $_SESSION['username'] ?? 'Guest',
    'status'    => $payment === 'cash' ? 'Pending payment' : 'Paid',
    'method'    => $method, 'name' => $name, 'phone' => $phone, 'email' => $email,
    'address'   => $address, 'city' => $city, 'postcode' => $postcode, 'notes' => $in('notes'),
    'payment'   => $payment, 'payment_detail' => $paymentDetail,
    'items'     => $lines, 'totals' => order_totals($subtotal, $method),
];
// TODO: database INSERT here (prepared statements, in a transaction).
$_SESSION['orders']     = array_merge($_SESSION['orders'] ?? [], [$order]);
$_SESSION['last_order'] = $order;
$_SESSION['csrf']       = bin2hex(random_bytes(32));

header('Location: checkout.php?success=1');
exit;