<?php
declare(strict_types=1);

require_once __DIR__ . '/../backend/session_check.php';
start_secure_session();

$isLoggedIn = !empty($_SESSION['user_id']) && ($_SESSION['role'] ?? '') === 'member';
if (!$isLoggedIn) {
    $_SESSION['redirect_after_login'] = '../registered_member/checkout/checkout.php';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Cart | ZUS Coffee</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="app-shell">
    <aside class="sidebar">
        <a class="brand" href="<?= $isLoggedIn ? 'member_dashboard.php' : '../public_user/public_dashboard/index.php' ?>">
            <span class="brand-mark">Z</span>
            <span class="brand-copy">
                <strong>ZUS COFFEE</strong>
                <small>ORDER ONLINE</small>
            </span>
        </a>
        <p class="nav-label"><?= $isLoggedIn ? 'MEMBER MENU' : 'GUEST MENU' ?></p>
        <nav class="main-nav">
            <?php if ($isLoggedIn): ?>
                <a class="nav-link" href="member_dashboard.php">Dashboard</a>
                <a class="nav-link" href="browse_menu.php">Browse Menu</a>
                <a class="nav-link active" href="cart.php">My Cart</a>
                <a class="nav-link" href="member_dashboard.php#transactions">My Transactions</a>
                <a class="nav-link" href="member_dashboard.php#profile">My Profile</a>
            <?php else: ?>
                <a class="nav-link" href="../public_user/public_dashboard/index.php">Home</a>
                <a class="nav-link" href="browse_menu.php">Browse Menu</a>
                <a class="nav-link active" href="cart.php">My Cart</a>
            <?php endif; ?>
        </nav>
        <?php if ($isLoggedIn): ?>
            <a class="logout-link" href="../auth/logout.php">Logout</a>
        <?php else: ?>
            <a class="logout-link" href="../public_user/login/login.php">Login</a>
        <?php endif; ?>
    </aside>

    <main class="main-content">
        <header class="cart-header">
            <div>
                <p class="eyebrow">ZUS COFFEE / YOUR ORDER</p>
                <h1>My Shopping Cart</h1>
                <p>Review your selections before checkout.</p>
            </div>
            <a href="browse_menu.php" class="back-button">← Continue Shopping</a>
        </header>

        <div class="cart-layout">
            <section class="cart-items-section">
                <div class="section-heading">
                    <h2>Your Items</h2>
                    <span id="itemCount">0 items</span>
                </div>
                <div id="cartItems"></div>
                <div id="emptyCart" class="empty-cart" hidden>
                    <h3>Your cart is looking a little empty.</h3>
                    <p>Discover your next favourite drink.</p>
                    <a href="browse_menu.php">Browse Menu →</a>
                </div>
            </section>

            <aside class="order-summary">
                <h2>Order Summary</h2>
                <div class="summary-row">
                    <span>Subtotal</span>
                    <strong id="subtotal">RM 0.00</strong>
                </div>
                <div class="summary-row">
                    <span>Delivery</span>
                    <strong>Confirmed at checkout</strong>
                </div>
                <hr>
                <div class="summary-total">
                    <span>Estimated Total</span>
                    <strong id="grandTotal">RM 0.00</strong>
                </div>
                <button id="checkoutButton" type="button">
                    <?= $isLoggedIn ? 'Proceed to Checkout →' : 'Register to Checkout →' ?>
                </button>
                <p class="summary-note">
                    <?= $isLoggedIn
                        ? 'Delivery charges and SST (6%) will be calculated at checkout.'
                        : 'Guest users will be directed to Member Registration before completing payment.' ?>
                </p>
            </aside>
        </div>
    </main>
</div>
<script>window.IS_LOGGED_IN = <?= $isLoggedIn ? 'true' : 'false' ?>;</script>
<script src="cart.js"></script>
</body>
</html>