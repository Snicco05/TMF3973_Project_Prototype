<?php
declare(strict_types=1);

//to open the mysql-backed zus-sess sesssion
require_once __DIR__ . '/../../backend/session_check.php';
start_secure_session();
// to open $pdo mysql connection
require_once __DIR__ . '/../../backend/db_connect.php';

$member = '../../registered_member';
$assets = $member . '/assets';
$menuPage = $member . '/browse_menu.php';
$cartPage = $member . '/cart.php';

$drinks = $pdo->query("SELECT name, description, price, image FROM products ORDER BY id ASC LIMIT 6")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Order ZUS Coffee online">
    <title>Home | ZUS Coffee</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= $member ?>/style.css">
</head>
<body>
<div class="app-shell">
    <aside class="sidebar">
        <a class="brand" href="#home" aria-label="ZUS Coffee home">
            <span class="brand-mark">Z</span>
            <span class="brand-copy">
                <strong>ZUS COFFEE</strong>
                <small>ORDER ONLINE</small>
            </span>
        </a>
        <p class="nav-label">MENU</p>
        <nav class="main-nav" aria-label="Public navigation">
            <a class="nav-link active" href="#home">Home</a>
            <a class="nav-link" href="<?= $menuPage ?>">Browse Menu</a>
            <a class="nav-link" href="<?= $cartPage ?>">My Cart (<span id="navCartCount">0</span>)</a>
        </nav>
        <a class="logout-link" href="../login/login.php">Login</a>
    </aside>

    <main class="main-content" id="home">
        <header class="topbar">
            <div class="greeting">
                <h1>Welcome to ZUS Coffee!</h1>
                <p>What would you like to enjoy today?</p>
            </div>
            <div class="topbar-actions">
                <a class="secondary-button" href="../login/login.php">Login</a>
                <a class="primary-button" href="../register/register.php">Register</a>
            </div>
        </header>

        <section class="hero-banner" aria-label="Coffee promotion">
            <div class="hero-copy">
                <p class="eyebrow">THE COFFEE EDIT / 01</p>
                <h2>A better kind of brew.</h2>
                <p>Bold espresso, silky milk, and a little time for you.</p>
                <a class="primary-button" href="<?= $menuPage ?>">Browse Menu <span>→</span></a>
            </div>
            <img class="hero-image" src="<?= $assets ?>/banner.png" alt="Iced coffee and a ZUS reusable cup">
        </section>

        <section class="recent-section" aria-labelledby="featured-title">
            <div class="section-heading recent-heading">
                <div>
                    <h2 id="featured-title">Featured Drinks</h2>
                    <p>Add to your cart now, register when you check out.</p>
                </div>
                <a class="secondary-button" href="<?= $menuPage ?>">View full menu <span>→</span></a>
            </div>

            <div class="product-grid">
                <?php foreach ($drinks as $drink):
                    $imgFile = basename((string) ($drink['image'] ?: 'spanish_latte.png'));
                ?>
                    <article class="product-card">
                        <img src="<?= $assets ?>/<?= htmlspecialchars($imgFile, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($drink['name'], ENT_QUOTES, 'UTF-8') ?>">
                        <div class="product-info">
                            <h3><?= htmlspecialchars($drink['name'], ENT_QUOTES, 'UTF-8') ?></h3>
                            <p><?= htmlspecialchars($drink['description'], ENT_QUOTES, 'UTF-8') ?></p>
                            <div class="product-bottom">
                                <strong>RM <?= number_format((float) $drink['price'], 2) ?></strong>
                                <a href="<?= $menuPage ?>" class="order-again">+ <span>Order Now</span></a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>

        <footer class="page-footer">
            <strong>ZUS COFFEE / WELCOME</strong>
            <span>Made for your daily coffee ritual.</span>
        </footer>
    </main>
</div>

<script>
    const cart = JSON.parse(localStorage.getItem("zusCart")) || [];
    const totalItems = cart.reduce((sum, item) => sum + (Number(item.quantity) || 0), 0);
    document.getElementById("navCartCount").textContent = totalItems;
</script>
</body>
</html>