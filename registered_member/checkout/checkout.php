<?php
declare(strict_types=1);

require __DIR__ . '/checkout_process.php';

$csrf = get_csrf_token();
$receiptCode = trim((string) ($_GET['receipt'] ?? ''));
$receiptOrder = null;
$receiptItems = [];

if ($receiptCode !== '') {
    $stmt = $pdo->prepare('SELECT * FROM orders WHERE order_code = ? AND user_id = ? LIMIT 1');
    $stmt->execute([$receiptCode, (int) $_SESSION['user_id']]);
    $receiptOrder = $stmt->fetch();

    if ($receiptOrder) {
        $iStmt = $pdo->prepare('
            SELECT 
                oi.quantity,
                oi.unit_price,
                oi.customization_notes,
                p.name
            FROM order_items oi
            JOIN products p ON p.id = oi.product_id
            WHERE oi.order_id = ?
        ');
        $iStmt->execute([(int) $receiptOrder['id']]);
        $receiptItems = $iStmt->fetchAll();
    }
}

$old = $_SESSION['checkout_old'] ?? [];
$errors = $_SESSION['checkout_errors'] ?? [];
unset($_SESSION['checkout_old'], $_SESSION['checkout_errors']);

function old(string $k, string $default = ''): string
{
    global $old;
    return htmlspecialchars($old[$k] ?? $default, ENT_QUOTES, 'UTF-8');
}

function err(string $k): string
{
    global $errors;
    return isset($errors[$k])
        ? '<p class="field-error">' . htmlspecialchars($errors[$k], ENT_QUOTES, 'UTF-8') . '</p>'
        : '';
}

$method = $old['method'] ?? 'delivery';
$payment = $old['payment'] ?? 'card';
$memberName = $_SESSION['username'] ?? ($_SESSION['full_name'] ?? '');
$memberEmail = $_SESSION['email'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $receiptOrder ? 'Payment Receipt' : 'Checkout' ?> | ZUS Coffee</title>
    <link rel="stylesheet" href="checkout.css">
</head>
<body>

<?php if ($receiptOrder): ?>
<div class="checkout-container narrow">
    <div class="card success">
        <div class="tick">✓</div>
        <p class="eyebrow">PAYMENT CONFIRMED</p>
        <h1>Order #<?= h($receiptOrder['order_code']) ?></h1>
        <p>A receipt notification has been sent to <strong><?= h($receiptOrder['email']) ?></strong>.</p>

        <div class="detail-grid">
            <div>
                <small>CUSTOMER</small>
                <strong><?= h($receiptOrder['customer_name']) ?></strong>
                <em><?= h($receiptOrder['phone']) ?></em>
            </div>
            <div>
                <small>DATE &amp; TIME</small>
                <strong><?= h($receiptOrder['order_date']) ?></strong>
                <em><?= ucfirst(h($receiptOrder['method'])) ?></em>
            </div>
            <div>
                <small>PAYMENT METHOD</small>
                <strong><?= strtoupper(h($receiptOrder['payment_method'])) ?></strong>
                <em><?= h($receiptOrder['payment_detail']) ?></em>
            </div>
            <div>
                <small>STATUS</small>
                <strong><?= ucfirst(h($receiptOrder['status'])) ?></strong>
                <em><?= $receiptOrder['method'] === 'delivery' ? h($receiptOrder['address'] . ', ' . $receiptOrder['postcode'] . ' ' . $receiptOrder['city']) : 'Self Pickup at Store' ?></em>
            </div>
        </div>

        <h2>Items Ordered</h2>
        
        <?php foreach ($receiptItems as $ri): ?>
            <div class="row">
                <div>
                    <strong>
                        <?= (int) $ri['quantity'] ?> × <?= h($ri['name']) ?>
                    </strong>
                    <small style="display:block; color:#777; margin-top:4px;">
                        <?= h($ri['customization_notes']) ?>
                    </small>
                </div>

                <strong>
                    <?= rm((float) $ri['unit_price'] * (int) $ri['quantity']) ?>
                </strong>
            </div>
        <?php endforeach; ?>

        <hr>
        <div class="row"><span>Subtotal</span><strong><?= rm($receiptOrder['subtotal']) ?></strong></div>
        <div class="row"><span>Delivery</span><strong><?= rm($receiptOrder['delivery_fee']) ?></strong></div>
        <div class="row"><span>SST (6%)</span><strong><?= rm($receiptOrder['tax']) ?></strong></div>
        <div class="row total"><span>Total Paid</span><strong><?= rm($receiptOrder['total_amount']) ?></strong></div>

        <div class="actions">
            <button type="button" class="btn" onclick="window.print()">Print / Save PDF Receipt</button>
            <a href="../member_dashboard.php" class="btn ghost">Back to Dashboard</a>
        </div>
    </div>
</div>
<script>localStorage.removeItem("zusCart");</script>

<?php else: ?>
<div class="checkout-container">
    <header class="checkout-header">
        <div>
            <p class="eyebrow">ZUS COFFEE / CHECKOUT</p>
            <h1>Checkout</h1>
            <p>Confirm your details and place your order.</p>
        </div>
        <a href="../cart.php" class="back-button">← Back to Cart</a>
    </header>

    <?php if ($errors): ?>
        <div class="error-banner" role="alert">Please fix the highlighted fields and try again.</div>
    <?php endif; ?>

    <form id="checkoutForm" class="checkout-layout" action="checkout_process.php" method="post" novalidate>
        <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
        <input type="hidden" name="cart" id="cartField">

        <div class="checkout-main">
            <section class="card">
                <h2><span class="step">1</span> Order Type</h2>
                <div class="choice-row">
                    <label class="choice">
                        <input type="radio" name="method" value="delivery" <?= $method === 'delivery' ? 'checked' : '' ?>>
                        <span><strong>Delivery</strong><small>RM <?= number_format(DELIVERY_FEE, 2) ?></small></span>
                    </label>
                    <label class="choice">
                        <input type="radio" name="method" value="pickup" <?= $method === 'pickup' ? 'checked' : '' ?>>
                        <span><strong>Self Pickup</strong><small>Free</small></span>
                    </label>
                </div>
            </section>

            <section class="card">
                <h2><span class="step">2</span> Contact Details</h2>
                <div class="grid-2">
                    <div class="field">
                        <label for="name">Full name</label>
                        <input id="name" name="name" type="text" maxlength="80" autocomplete="name" value="<?= old('name', $memberName) ?>">
                        <?= err('name') ?>
                    </div>
                    <div class="field">
                        <label for="phone">Phone number</label>
                        <input id="phone" name="phone" type="tel" maxlength="15" placeholder="e.g. 0123456789" autocomplete="tel" value="<?= old('phone') ?>">
                        <?= err('phone') ?>
                    </div>
                </div>
                <div class="field">
                    <label for="email">Email</label>
                    <input id="email" name="email" type="email" maxlength="120" autocomplete="email" value="<?= old('email', $memberEmail) ?>">
                    <?= err('email') ?>
                </div>
            </section>

            <section class="card" id="addressCard">
                <h2><span class="step">3</span> Delivery Address</h2>
                <div class="field">
                    <label for="address">Street address</label>
                    <input id="address" name="address" type="text" maxlength="150" autocomplete="street-address" value="<?= old('address') ?>">
                    <?= err('address') ?>
                </div>
                <div class="grid-2">
                    <div class="field">
                        <label for="city">City</label>
                        <input id="city" name="city" type="text" maxlength="60" value="<?= old('city') ?>">
                        <?= err('city') ?>
                    </div>
                    <div class="field">
                        <label for="postcode">Postcode</label>
                        <input id="postcode" name="postcode" type="text" inputmode="numeric" maxlength="5" value="<?= old('postcode') ?>">
                        <?= err('postcode') ?>
                    </div>
                </div>
                <div class="field">
                    <label for="notes">Notes for rider / store <span class="optional">(optional)</span></label>
                    <textarea id="notes" name="notes" rows="2" maxlength="200"><?= old('notes') ?></textarea>
                </div>
            </section>

            <section class="card">
                <h2><span class="step">4</span> Payment</h2>
                <div class="choice-row">
                    <label class="choice"><input type="radio" name="payment" value="card" <?= $payment === 'card' ? 'checked' : '' ?>><span><strong>Credit / Debit Card</strong></span></label>
                    <label class="choice"><input type="radio" name="payment" value="fpx" <?= $payment === 'fpx' ? 'checked' : '' ?>><span><strong>Online Banking (FPX)</strong></span></label>
                    <label class="choice"><input type="radio" name="payment" value="ewallet" <?= $payment === 'ewallet' ? 'checked' : '' ?>><span><strong>E-Wallet</strong></span></label>
                    <label class="choice" id="cashChoice"><input type="radio" name="payment" value="cash" <?= $payment === 'cash' ? 'checked' : '' ?>><span><strong>Pay at Store</strong><small>Self pickup only</small></span></label>
                </div>
                <?= err('payment') ?>

                <div id="cardFields" class="pay-panel">
                    <div class="field">
                        <label for="card_number">Card number</label>
                        <input id="card_number" name="card_number" type="text" inputmode="numeric" autocomplete="cc-number" maxlength="19" placeholder="1234 5678 1234 5678">
                        <?= err('card_number') ?>
                    </div>
                    <div class="grid-2">
                        <div class="field">
                            <label for="card_expiry">Expiry (MM/YY)</label>
                            <input id="card_expiry" name="card_expiry" type="text" autocomplete="cc-exp" maxlength="5" placeholder="12/28">
                            <?= err('card_expiry') ?>
                        </div>
                        <div class="field">
                            <label for="card_cvv">CVV</label>
                            <input id="card_cvv" name="card_cvv" type="password" inputmode="numeric" autocomplete="cc-csc" maxlength="3" placeholder="123">
                            <?= err('card_cvv') ?>
                        </div>
                    </div>
                    <p class="hint">Simulation mode: Enter any 16-digit dummy card number, future expiry, and 3-digit CVV. No real payment is processed.</p>
                </div>

                <div id="fpxFields" class="pay-panel" hidden>
                    <div class="field">
                        <label for="bank">Select bank</label>
                        <select id="bank" name="bank">
                            <option value="">Choose a bank...</option>
                            <?php foreach (BANKS as $b): ?>
                                <option value="<?= h($b) ?>" <?= ($old['bank'] ?? '') === $b ? 'selected' : '' ?>><?= h($b) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?= err('bank') ?>
                    </div>
                </div>

                <div id="walletFields" class="pay-panel" hidden>
                    <div class="field">
                        <label for="wallet">Select e-wallet</label>
                        <select id="wallet" name="wallet">
                            <option value="">Choose an e-wallet...</option>
                            <?php foreach (WALLETS as $w): ?>
                                <option value="<?= h($w) ?>" <?= ($old['wallet'] ?? '') === $w ? 'selected' : '' ?>><?= h($w) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?= err('wallet') ?>
                    </div>
                </div>
            </section>
        </div>

        <aside class="summary">
            <h2>Order Summary</h2>
            <div id="summaryItems"></div>
            <hr>
            <div class="row"><span>Subtotal</span><strong id="sSubtotal">RM 0.00</strong></div>
            <div class="row"><span>Delivery</span><strong id="sDelivery">RM 0.00</strong></div>
            <div class="row"><span>SST (6%)</span><strong id="sTax">RM 0.00</strong></div>
            <div class="row total"><span>Total</span><strong id="sTotal">RM 0.00</strong></div>
            <?= err('cart') ?>
            <button type="submit" id="placeOrder">Place Order</button>
            <p class="note">Prices are confirmed by our server when you place the order.</p>
        </aside>
    </form>
</div>
<script>
window.CHECKOUT_CONFIG = { deliveryFee: <?= DELIVERY_FEE ?>, taxRate: <?= SST_RATE ?> };
</script>
<script>
// Live price: apply the latest database prices before checkout.js reads the cart
(function () {
    const prices = <?= json_encode(array_map(fn($p) => $p['price'], get_catalog($pdo)), JSON_FORCE_OBJECT) ?>;
    try {
        const cart = JSON.parse(localStorage.getItem("zusCart")) || [];
        cart.forEach(item => {
            if (prices[item.id] !== undefined) item.basePrice = item.price = prices[item.id];
        });
        localStorage.setItem("zusCart", JSON.stringify(cart));
    } catch (e) {}
})();
</script>
<script src="checkout.js"></script>
<?php endif; ?>
</body>
</html>