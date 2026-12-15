<?php

session_start();

const DB_HOST = 'localhost';
const DB_NAME = 'zus_coffee';
const DB_USER = 'root';
const DB_PASS = '';
const LOGIN_PAGE = '../public_user/login/login.php';

if (isset($_GET['do'])) {

    $_SESSION = [];
    $_SESSION['logged_out'] = true;
    session_regenerate_id(true);
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('Location: ' . LOGIN_PAGE);
    exit;
}

//blocked if this browser already logged out
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
if (!empty($_SESSION['logged_out'])) {
    header('Location: ' . LOGIN_PAGE);
    exit;
}

$adminName = htmlspecialchars($_SESSION['username'] ?? 'Admin', ENT_QUOTES, 'UTF-8');
$orders = [];
$itemsSold = [];
$revenue = 0.0;
$dbError = '';

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER, DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
    $from = date('Y-m-d 00:00:00');
    $to   = date('Y-m-d 00:00:00', strtotime('+1 day'));

    // Today's completed orders
    $stmt = $pdo->prepare(
        "SELECT o.id, o.order_code, COALESCE(m.name,'Guest') AS member, o.created_at, o.total
         FROM orders o LEFT JOIN members m ON m.id = o.member_id
         WHERE o.status = 'completed' AND o.created_at >= ? AND o.created_at < ?
         ORDER BY o.created_at"
    );
    $stmt->execute([$from, $to]);
    $orders = $stmt->fetchAll();
    foreach ($orders as $o) { $revenue += (float)$o['total']; }

    // Drinks sold today
    $stmt = $pdo->prepare(
        "SELECT oi.product_name, SUM(oi.quantity) AS qty, SUM(oi.quantity * oi.unit_price) AS amount
         FROM order_items oi JOIN orders o ON o.id = oi.order_id
         WHERE o.status = 'completed' AND o.created_at >= ? AND o.created_at < ?
         GROUP BY oi.product_name ORDER BY qty DESC"
    );
    $stmt->execute([$from, $to]);
    $itemsSold = $stmt->fetchAll();
} catch (PDOException $e) {
    $dbError = 'Could not load today\'s sales. You can still log out.';
}

function rm($n) { return 'RM ' . number_format((float)$n, 2); }
function e($s)  { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>End-of-Day Report | ZUS Coffee</title>
  <style>
    body { margin: 0; background: #f4f1ec; font-family: "Segoe UI", Arial, sans-serif; color: #172238; }
    .wrap { max-width: 560px; margin: 32px auto; padding: 0 16px; }
    .receipt { background: #fff; border-radius: 14px; padding: 28px; box-shadow: 0 6px 24px rgba(0,0,0,.08); }
    h1 { margin: 0; font-size: 22px; text-align: center; letter-spacing: 1px; }
    .sub { text-align: center; color: #6b7280; font-size: 13px; margin: 4px 0 18px; }
    hr { border: none; border-top: 1px dashed #c9c9c9; margin: 16px 0; }
    h2 { font-size: 13px; letter-spacing: 1px; text-transform: uppercase; color: #6b7280; margin: 0 0 8px; }
    table { width: 100%; border-collapse: collapse; font-size: 13px; }
    th, td { text-align: left; padding: 6px 0; }
    th:last-child, td:last-child { text-align: right; }
    .total td { font-weight: 700; font-size: 15px; border-top: 2px solid #172238; padding-top: 10px; }
    .empty, .error { text-align: center; color: #6b7280; font-size: 13px; padding: 8px 0; }
    .error { color: #bd5656; }
    .actions { display: flex; gap: 10px; margin-top: 20px; flex-wrap: wrap; }
    .btn { flex: 1; min-width: 140px; text-align: center; padding: 12px 16px; border-radius: 10px; font-weight: 700;
           font-size: 14px; text-decoration: none; border: none; cursor: pointer; }
    .btn-print { background: #101c38; color: #fff; }
    .btn-logout { background: #e7bd99; color: #172238; }
    .foot { text-align: center; font-size: 12px; color: #6b7280; margin-top: 14px; }
    @media print {
      body { background: #fff; }
      .no-print { display: none !important; }
      .wrap { margin: 0 auto; }
      .receipt { box-shadow: none; padding: 0; }
    }
  </style>
</head>
<body>
  <div class="wrap">
    <div class="receipt">
      <h1>ZUS COFFEE</h1>
      <p class="sub">End-of-Day Sales Report<br>
        <?= e(date('l, d M Y')) ?> &middot; Printed <?= e(date('h:i A')) ?><br>
        Admin: <?= $adminName ?></p>

      <?php if ($dbError): ?>
        <p class="error"><?= e($dbError) ?></p>
      <?php else: ?>

        <hr>
        <h2>Drinks sold today</h2>
        <?php if (!$itemsSold): ?>
          <p class="empty">No completed orders today.</p>
        <?php else: ?>
          <table>
            <thead><tr><th>Drink</th><th>Qty</th><th>Amount</th></tr></thead>
            <tbody>
            <?php foreach ($itemsSold as $it): ?>
              <tr><td><?= e($it['product_name']) ?></td><td><?= (int)$it['qty'] ?></td><td><?= rm($it['amount']) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        <?php endif; ?>

        <hr>
        <h2>Orders today</h2>
        <?php if (!$orders): ?>
          <p class="empty">&mdash;</p>
        <?php else: ?>
          <table>
            <thead><tr><th>Order</th><th>Member</th><th>Total</th></tr></thead>
            <tbody>
            <?php foreach ($orders as $o): ?>
              <tr><td>#<?= e($o['order_code']) ?></td><td><?= e($o['member']) ?></td><td><?= rm($o['total']) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        <?php endif; ?>

        <hr>
        <table>
          <tr><td>Total orders</td><td><?= count($orders) ?></td></tr>
          <tr class="total"><td>Total revenue</td><td><?= rm($revenue) ?></td></tr>
        </table>
      <?php endif; ?>

      <p class="foot">Thank you. Serve your customers better.</p>
    </div>

    <div class="actions no-print">
      <button type="button" class="btn btn-print" onclick="window.print()">🖨 Print / Save PDF</button>
      <a class="btn btn-logout" href="logout.php?do=1">Log out</a>
    </div>
  </div>
</body>
</html>