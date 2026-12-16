<?php
declare(strict_types=1);

require_once __DIR__ . '/../backend/session_check.php';
require_role('member', '../public_user/login/login.php');
require_once __DIR__ . '/../backend/db_connect.php';

$userId = (int) $_SESSION['user_id'];
$memberName = $_SESSION['username'] ?? 'Member';
$safeMemberName = htmlspecialchars($memberName, ENT_QUOTES, 'UTF-8');
$avatarInitial = strtoupper(substr($memberName, 0, 1));
$profileFlash = $_SESSION['profile_flash'] ?? null;
unset($_SESSION['profile_flash']);

// Real KPI summary from MySQL
$kpiStmt = $pdo->prepare("
    SELECT COUNT(*) AS total_orders, COALESCE(SUM(total_amount), 0) AS total_spent
    FROM orders
    WHERE user_id = ? AND status = 'completed'
");
$kpiStmt->execute([$userId]);
$kpi = $kpiStmt->fetch() ?: ['total_orders' => 0, 'total_spent' => 0];

// Real Transaction History with itemized details
$txStmt = $pdo->prepare("
    SELECT o.id, o.order_code, o.order_date, o.method, o.payment_method, o.subtotal, o.delivery_fee, o.tax, o.total_amount, o.status,
           COALESCE(GROUP_CONCAT(CONCAT(oi.quantity, 'x ', p.name, ' (RM', FORMAT(oi.unit_price, 2), ')') SEPARATOR ', '), 'ZUS Drink') AS item_details
    FROM orders o
    LEFT JOIN order_items oi ON oi.order_id = o.id
    LEFT JOIN products p ON p.id = oi.product_id
    WHERE o.user_id = ?
    GROUP BY o.id
    ORDER BY o.order_date DESC
");
$txStmt->execute([$userId]);
$transactions = $txStmt->fetchAll();
$latestOrderCode = $transactions[0]['order_code'] ?? 'None yet';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Member Dashboard | ZUS Coffee</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="app-shell">
    <aside class="sidebar">
        <a class="brand" href="member_dashboard.php">
            <span class="brand-mark">Z</span>
            <span class="brand-copy">
                <strong>ZUS COFFEE</strong>
                <small>ORDER ONLINE</small>
            </span>
        </a>
        <p class="nav-label">MEMBER MENU</p>
        <nav class="main-nav">
            <a class="nav-link active" href="member_dashboard.php">Dashboard</a>
            <a class="nav-link" href="browse_menu.php">Browse Menu</a>
            <a class="nav-link" href="cart.php">My Cart</a>
            <a class="nav-link" href="#transactions">My Transactions</a>
            <a class="nav-link" href="#profile">My Profile</a>
        </nav>
        <a class="logout-link" href="../auth/logout.php">Logout</a>
    </aside>

    <main class="main-content" id="dashboard">
        <header class="topbar">
            <div class="greeting">
                <h1>Good day, <?= $safeMemberName ?>!</h1>
                <p>What would you like to enjoy today?</p>
            </div>
            <div class="topbar-actions">
                <div class="account-button">
                    <span class="avatar"><?= htmlspecialchars($avatarInitial, ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="account-copy">
                        <strong><?= $safeMemberName ?></strong>
                        <small>Member</small>
                    </span>
                </div>
            </div>
        </header>

        <section class="hero-banner">
            <div class="hero-copy">
                <p class="eyebrow">THE COFFEE EDIT / 01</p>
                <h2>A better kind of brew.</h2>
                <p>Bold espresso, silky milk, and a little time for you.</p>
                <a class="primary-button" href="browse_menu.php">Browse Menu <span>→</span></a>
            </div>
            <img class="hero-image" src="assets/banner.png" alt="Iced coffee">
        </section>

        <section class="overview-section">
            <div class="section-heading">
                <h2>Order Overview</h2>
                <span class="section-kicker">ALL-TIME ACTIVITY</span>
            </div>
            <div class="stats-grid">
                <article class="stat-card">
                    <div class="stat-top"><span class="stat-icon lavender">★</span><span>Total Orders</span></div>
                    <strong class="stat-value"><?= (int) $kpi['total_orders'] ?></strong>
                    <p>Completed orders</p>
                </article>
                <article class="stat-card">
                    <div class="stat-top"><span class="stat-icon sand">RM</span><span>Total Spending</span></div>
                    <strong class="stat-value">RM <?= number_format((float) $kpi['total_spent'], 2) ?></strong>
                    <p>Across completed orders</p>
                </article>
                <article class="stat-card">
                    <div class="stat-top"><span class="stat-icon lavender">#</span><span>Latest Order</span></div>
                    <strong class="stat-value"><?= htmlspecialchars($latestOrderCode, ENT_QUOTES, 'UTF-8') ?></strong>
                    <p><span class="status-pill"><?= empty($transactions) ? 'Ready to order' : 'Completed' ?></span></p>
                </article>
            </div>
        </section>

        <section class="recent-section" id="transactions">
            <div class="section-heading">
                <div>
                    <h2>My Transaction History</h2>
                    <p>Detailed breakdown of your past orders and receipts.</p>
                </div>
                <a class="secondary-button" href="browse_menu.php">Order More →</a>
            </div>

            <div style="background: var(--white); border: 1px solid var(--line); border-radius: 15px; padding: 20px; overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse; font-size: 13px; text-align: left;">
                    <thead>
                        <tr style="border-bottom: 1px solid var(--line); color: var(--muted); font-size: 11px; text-transform: uppercase;">
                            <th style="padding: 10px;">Order Code</th>
                            <th style="padding: 10px;">Date &amp; Time</th>
                            <th style="padding: 10px;">Items &amp; Unit Price</th>
                            <th style="padding: 10px;">Subtotal</th>
                            <th style="padding: 10px;">Total Paid</th>
                            <th style="padding: 10px;">Receipt</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($transactions)): ?>
                            <tr><td colspan="6" style="padding: 16px; color: var(--muted);">No transactions yet. Browse our menu to place your first order!</td></tr>
                        <?php else: ?>
                            <?php foreach ($transactions as $tx): ?>
                                <tr style="border-bottom: 1px solid var(--line);">
                                    <td style="padding: 12px 10px;"><strong>#<?= htmlspecialchars($tx['order_code'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                                    <td style="padding: 12px 10px;"><?= htmlspecialchars($tx['order_date'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td style="padding: 12px 10px;"><?= htmlspecialchars($tx['item_details'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td style="padding: 12px 10px;">RM <?= number_format((float) $tx['subtotal'], 2) ?></td>
                                    <td style="padding: 12px 10px;"><strong>RM <?= number_format((float) $tx['total_amount'], 2) ?></strong></td>
                                    <td style="padding: 12px 10px;">
                                        <a class="view-button" href="checkout/checkout.php?receipt=<?= urlencode($tx['order_code']) ?>">View Receipt</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="recent-section" id="profile">
            <div class="section-heading">
                <div>
                    <h2>My Profile</h2>
                    <p>Update your account details below.</p>
                </div>
            </div>
            <?php if ($profileFlash): ?>
                <div style="margin-bottom: 14px; padding: 12px 16px; border-radius: 10px; max-width: 520px; font-size: 13px; background: <?= $profileFlash['type'] === 'success' ? '#e5f3eb' : '#fdecec' ?>; color: <?= $profileFlash['type'] === 'success' ? '#2c6846' : '#b83737' ?>;">
                    <?= htmlspecialchars($profileFlash['msg'], ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>
            <form action="../auth/auth_process.php" method="POST"
                  style="background: var(--white); border: 1px solid var(--line); border-radius: 15px; padding: 24px; max-width: 520px; display: grid; gap: 14px;">
                <input type="hidden" name="action" value="update_profile">
                <label style="font-size: 13px; font-weight: 700;">Full Name
                    <input type="text" name="full_name" value="<?= $safeMemberName ?>" required
                           style="width: 100%; margin-top: 6px; padding: 10px 14px; border: 1px solid #ddd; border-radius: 9px;">
                </label>
                <label style="font-size: 13px; font-weight: 700;">Email Address
                    <input type="email" name="email" value="<?= htmlspecialchars($_SESSION['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required
                           style="width: 100%; margin-top: 6px; padding: 10px 14px; border: 1px solid #ddd; border-radius: 9px;">
                </label>
                <button type="submit" class="secondary-button" style="justify-self: start;">Save Changes</button>
            </form>
        </section>

        <footer class="page-footer">
            <strong>ZUS COFFEE / MEMBER DASHBOARD</strong>
            <span>Made for your daily coffee ritual.</span>
        </footer>
    </main>
</div>
</body>
</html>