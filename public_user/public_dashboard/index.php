<?php
session_start();
$cartCount = array_sum($_SESSION['cart'] ?? []);

// Public dashboard 
$member   = '../../registered_member';
$assets   = $member . '/assets';
$menuPage = $member . '/browse_menu.php';
$cartPage = $member . '/cart.php';

$drinks = [
    ['Iced Spanish Latte', 'Espresso · Sweet & creamy', '12.90', 'spanish_latte.png'],
    ['Iced Americano', 'Espresso · Bold & black', '8.90', 'americano.png'],
    ['Iced Matcha Latte', 'Matcha · Smooth & earthy', '13.90', 'matcha_latte.png'],
];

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
        <span class="brand-mark">ϟ</span>
        <span class="brand-copy">
          <strong>ZUS COFFEE</strong>
          <small>ORDER ONLINE</small>
        </span>
      </a>

      <p class="nav-label">MENU</p>

      <nav class="main-nav" aria-label="Public navigation">
        <a class="nav-link active" href="#home">
          <span class="nav-icon">▦</span>Home
        </a>
        <a class="nav-link" href="<?= $menuPage ?>">
          <span class="nav-icon">♨</span>Browse Menu
        </a>
        <a class="nav-link" href="<?= $cartPage ?>">
          <span class="nav-icon">🛒</span>My Cart (<span id="navCartCount">0</span>)
        </a>
      </nav>

      <a class="logout-link" href="../login.php">
        <span class="nav-icon">⇥</span>Login
      </a>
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
          <a class="primary-button" href="<?= $menuPage ?>">
            Browse Menu <span>→</span>
          </a>
        </div>

        <img class="hero-image" src="<?= $assets ?>/banner.png" alt="Iced coffee and a ZUS reusable cup">
      </section>

      <section class="recent-section" aria-labelledby="featured-title">
        <div class="section-heading recent-heading">
          <div>
            <h2 id="featured-title">Featured Drinks</h2>
            <p>Add to your cart now, register when you check out.</p>
          </div>
          <a class="secondary-button" href="<?= $menuPage ?>">
            View full menu <span>→</span>
          </a>
        </div>

        <div class="product-grid">
          <?php foreach ($drinks as [$name, $desc, $price, $image]): ?>
            <article class="product-card">
              <img src="<?= $assets ?>/<?= $image ?>" alt="<?= htmlspecialchars($name) ?>">
              <div class="product-info">
                <h3><?= htmlspecialchars($name) ?></h3>
                <p><?= htmlspecialchars($desc) ?></p>
                <div class="product-bottom">
                  <strong>RM <?= $price ?></strong>
                  <a href="<?= $menuPage ?>" class="order-again">
                    + <span>Order Now</span>
                  </a>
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
  const totalItems = cart.reduce((sum, item) => sum + item.quantity, 0);
  document.getElementById("navCartCount").textContent = totalItems;
  </script>
</body>
</html>