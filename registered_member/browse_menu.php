<?php
session_start();
$products = [
  [
    "id" => 1,
    "name" => "Iced Spanish Latte",
    "category" => "Coffee",
    "description" => "Rich espresso blended with smooth, creamy milk.",
    "price" => 12.90,
    "image" => "assets/spanish_latte.png"
  ],
  [
    "id" => 2,
    "name" => "Iced Americano",
    "category" => "Coffee",
    "description" => "Bold espresso with refreshing chilled water.",
    "price" => 8.90,
    "image" => "assets/americano.png"
  ],
  [
    "id" => 3,
    "name" => "Iced Matcha Latte",
    "category" => "Matcha",
    "description" => "Smooth Japanese-inspired matcha with creamy milk.",
    "price" => 13.90,
    "image" => "assets/matcha_latte.png"
  ]
];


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
    <!-- Member's Sidebar -->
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
        <a class="nav-link" href="member_dashboard.php">Dashboard</a>
        <a class="nav-link active" href="browse_menu.php">Browse Menu</a>
        <a class="nav-link" href="cart.php">My Cart</a>
        <a class="nav-link" href="member_dashboard.php#transactions">My Transactions</a> <!-- Clicking My Transaction will jumps directly to the transaction section in member_dashboard.php -->
        <a class="nav-link" href="member_dashboard.php#profile">My Profile</a> <!-- Clicking My Profile will jumps directly to the profile section in member_dashboard.php -->
      </nav>
      <a class="logout-link" href="../public_user/login/login.php">Logout</a>
    </aside>

    <!-- Main Content -->
    <main class="main-content">
      <header class="menu-header">
        <div>
          <p class="eyebrow">ZUS COFFEE / MEMBER MENU</p>
          <h1>Find your favourite brew.</h1>
          <p>Explore our selection of coffee and refreshing drinks.</p>
        </div>
        <a href="cart.php" class="back-button">My Cart →</a>
      </header>

      <div class="menu-controls">
        <input type="search" id="searchInput" placeholder="Search coffee or drinks..." aria-label="Search products">
        <div class="category-filters">
          <button class="category-btn active" data-category="All">All</button>
          <button class="category-btn" data-category="Coffee">Coffee</button>
          <button class="category-btn" data-category="Matcha">Matcha</button>
        </div>
      </div>

      <section class="product-section">
        <div class="section-title">
          <h2>Our Menu</h2>
          <span><?= count($products) ?> products</span>
        </div>

        <div class="product-grid" id="productGrid">
          <?php foreach ($products as $product): ?>
            <article class="product-card"
              data-category="<?= htmlspecialchars($product['category']) ?>"
              data-name="<?= htmlspecialchars(strtolower($product['name'])) ?>">
              <img src="<?= htmlspecialchars($product['image']) ?>" alt="<?= htmlspecialchars($product['name']) ?>">
              <div class="product-info">
                <span class="product-category"><?= htmlspecialchars($product['category']) ?></span>
                <h3><?= htmlspecialchars($product['name']) ?></h3>
                <p><?= htmlspecialchars($product['description']) ?></p>
                <div class="product-bottom">
                  <strong>RM <?= number_format($product['price'], 2) ?></strong>
                  <button class="view-button add-to-cart" type="button"
                    data-id="<?= $product['id'] ?>"
                    data-name="<?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?>"
                    data-price="<?= $product['price'] ?>"
                    data-image="<?= htmlspecialchars($product['image'], ENT_QUOTES, 'UTF-8') ?>">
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
  <script src="cart.js"></script>
</body>
</html>