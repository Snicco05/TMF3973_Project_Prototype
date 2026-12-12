<?php
session_start();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Cart | ZUS Coffee</title>

    <link rel="stylesheet" href="cart.css">
</head>

<body>

<div class="cart-container">

    <header class="cart-header">
        <div>
            <p class="eyebrow">ZUS COFFEE / YOUR ORDER</p>
            <h1>My Shopping Cart</h1>
            <p>Review your selections before checkout.</p>
        </div>

        <a href="../browse/browse_menu.php" class="back-button">
            ← Continue Shopping
        </a>
    </header>

    <main class="cart-layout">

        <section class="cart-items-section">

            <div class="section-heading">
                <h2>Your Items</h2>
                <span id="itemCount">0 items</span>
            </div>

            <div id="cartItems"></div>

            <div id="emptyCart" class="empty-cart" hidden>
                <h3>Your cart is looking a little empty.</h3>
                <p>Discover your next favourite drink.</p>

                <a href="../browse/browse_menu.php">
                    Browse Menu →
                </a>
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
                <strong>RM 0.00</strong>
            </div>

            <hr>

            <div class="summary-total">
                <span>Total</span>
                <strong id="grandTotal">RM 0.00</strong>
            </div>

            <button id="checkoutButton" type="button">
                Proceed to Checkout →
            </button>

            <p class="summary-note">
                Delivery charges and final payment will be confirmed at checkout.
            </p>

        </aside>

    </main>

</div>

<script src="cart.js"></script>

</body>
</html>
