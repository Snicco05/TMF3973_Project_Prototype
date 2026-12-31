<?php
declare(strict_types=1);

require_once __DIR__ . '/../backend/session_check.php';
start_secure_session();
require_once __DIR__ . '/../backend/db_connect.php';

$isLoggedIn = !empty($_SESSION['user_id']) && ($_SESSION['role'] ?? '') === 'member';
$products = $pdo->query("SELECT * FROM products ORDER BY id ASC")->fetchAll();
$categories = ['All', 'Coffee', 'Matcha', 'Coconut', 'Pistachio', 'Mango', 'Tea', 'Chocolate'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Browse Menu | ZUS Coffee</title>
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
                <a class="nav-link active" href="browse_menu.php">Browse Menu</a>
                <a class="nav-link" href="cart.php">My Cart (<span id="navCartCount">0</span>)</a>
                <a class="nav-link" href="member_dashboard.php#transactions">My Transactions</a>
                <a class="nav-link" href="member_dashboard.php#profile">My Profile</a>
            <?php else: ?>
                <a class="nav-link" href="../public_user/public_dashboard/index.php">Home</a>
                <a class="nav-link active" href="browse_menu.php">Browse Menu</a>
                <a class="nav-link" href="cart.php">My Cart (<span id="navCartCount">0</span>)</a>
            <?php endif; ?>
        </nav>
        <?php if ($isLoggedIn): ?>
            <a class="logout-link" href="../auth/logout.php">Logout</a>
        <?php else: ?>
            <a class="logout-link" href="../public_user/login/login.php">Login</a>
        <?php endif; ?>
    </aside>

    <main class="main-content">
        <header class="menu-header">
            <div>
                <p class="eyebrow">ZUS COFFEE / MENU CATALOG</p>
                <h1>Find your favourite brew.</h1>
                <p>Explore our selection of coffee and refreshing drinks.</p>
            </div>
            <a href="cart.php" class="back-button">My Cart (<span id="headerCartCount">0</span>) →</a>
        </header>

        <div class="menu-controls">
            <input type="search" id="searchInput" placeholder="Search coffee or drinks..." aria-label="Search products">
            <div class="category-filters">
                <?php foreach ($categories as $idx => $cat): ?>
                    <button class="category-btn <?= $idx === 0 ? 'active' : '' ?>" data-category="<?= htmlspecialchars($cat, ENT_QUOTES, 'UTF-8') ?>">
                        <?= htmlspecialchars($cat, ENT_QUOTES, 'UTF-8') ?>
                    </button>
                <?php endforeach; ?>
            </div>
        </div>

        <section class="product-section">
            <div class="section-title">
                <h2>Our Menu</h2>
                <span><?= count($products) ?> products</span>
            </div>
            <div class="product-grid" id="productGrid">
                <?php foreach ($products as $product):
                    $imgFile = basename((string) ($product['image'] ?: 'spanish_latte.png'));
                    $imgSrc = 'assets/' . $imgFile;
                ?>
                    <article class="product-card"
                        data-category="<?= htmlspecialchars($product['category'], ENT_QUOTES, 'UTF-8') ?>"
                        data-name="<?= htmlspecialchars(strtolower($product['name']), ENT_QUOTES, 'UTF-8') ?>">
                        <img src="<?= htmlspecialchars($imgSrc, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?>">
                        <div class="product-info">
                            <span class="product-category"><?= htmlspecialchars($product['category'], ENT_QUOTES, 'UTF-8') ?></span>
                            <h3><?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?></h3>
                            <p><?= htmlspecialchars($product['description'], ENT_QUOTES, 'UTF-8') ?></p>
                            <div class="product-bottom">
                                <strong>RM <?= number_format((float) $product['price'], 2) ?></strong>
                                <button class="view-button add-to-cart" type="button"
                                    data-id="<?= (int) $product['id'] ?>"
                                    data-name="<?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?>"
                                    data-price="<?= number_format((float) $product['price'], 2, '.', '') ?>"
                                    data-image="<?= htmlspecialchars($imgSrc, ENT_QUOTES, 'UTF-8') ?>">
                                    + Add to Cart
                                </button>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
            <p id="noResults" class="no-results" hidden>No products found. Try another search.</p>
        </section>
    </main>
</div>

<div class="customize-backdrop" id="customizeModal" hidden>
  <section class="customize-dialog" role="dialog" aria-modal="true" aria-labelledby="customizeTitle">
    <button type="button" class="customize-close" id="closeCustomize" aria-label="Close">×</button>
    <p class="eyebrow">MAKE IT YOURS</p>
    <h2 id="customizeTitle">Customize your drink</h2>
    <p class="customize-product-name" id="customizeProductName"></p>
    <form id="customizeForm">
      <fieldset><legend>Cup size</legend>
        <label class="customize-option"><input type="radio" name="size" value="Regular" data-charge="0" checked> Regular <span>Included</span></label>
        <label class="customize-option"><input type="radio" name="size" value="Large" data-charge="2"> Large <span>+RM 2.00</span></label>
      </fieldset>
      <fieldset><legend>Choose your bean</legend>
        <label class="customize-option"><input type="radio" name="bean" value="Lydia" checked> Lydia</label>
        <label class="customize-option"><input type="radio" name="bean" value="Boss"> Boss</label>
      </fieldset>
      <fieldset><legend>Extra espresso</legend>
        <label class="customize-option"><input type="checkbox" id="extraEspresso"> Add an espresso shot <span>+RM 2.00</span></label>
      </fieldset>
      <fieldset><legend>Milk choice</legend>
        <label class="customize-option"><input type="radio" name="milk" value="Dairy" data-charge="0" checked> Dairy <span>Included</span></label>
        <label class="customize-option"><input type="radio" name="milk" value="Soy" data-charge="2"> Soy <span>+RM 2.00</span></label>
        <label class="customize-option"><input type="radio" name="milk" value="Almond" data-charge="3"> Almond <span>+RM 3.00</span></label>
        <label class="customize-option"><input type="radio" name="milk" value="OATSIDE" data-charge="3"> OATSIDE <span>+RM 3.00</span></label>
      </fieldset>
      <fieldset><legend>Ice level</legend>
        <label class="customize-option"><input type="radio" name="ice" value="Normal" checked> Normal ice</label>
        <label class="customize-option"><input type="radio" name="ice" value="Less"> Less ice</label>
      </fieldset>
      <div class="customize-total"><span>Price per drink</span><strong id="customizePrice">RM 0.00</strong></div>
      <button type="submit" class="customize-add">Add customized drink to cart</button>
    </form>
  </section>
</div>
<script>window.IS_LOGGED_IN = <?= $isLoggedIn ? 'true' : 'false' ?>;</script>
<script src="cart.js"></script>
</body>
</html>