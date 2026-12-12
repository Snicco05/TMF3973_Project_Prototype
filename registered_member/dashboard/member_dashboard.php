<?php
session_start();

// Temporary fallback until the login team confirms session variable names.
$memberName = $_SESSION['username'] ?? 'Member';

// Escape member name before displaying it.
$safeMemberName = htmlspecialchars($memberName, ENT_QUOTES, 'UTF-8');

// Get the first letter for the profile avatar.
$avatarInitial = strtoupper(substr($memberName, 0, 1));
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="ZUS Coffee member dashboard">
  <title>Member Dashboard | ZUS Coffee</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="style.css">
</head>

<body>
  <div class="app-shell">

    <!-- Sidebar -->
    <aside class="sidebar">
      <a class="brand" href="#dashboard" aria-label="ZUS Coffee home">
        <span class="brand-mark">ϟ</span>
        <span class="brand-copy">
          <strong>ZUS COFFEE</strong>
          <small>ORDER ONLINE</small>
        </span>
      </a>

      <p class="nav-label">MEMBER MENU</p>

      <nav class="main-nav" aria-label="Member navigation">
        <a class="nav-link active" href="#dashboard">
          <span class="nav-icon">▦</span>Dashboard
        </a>

        <a class="nav-link" href="../browse/browse_menu.php">
          <span class="nav-icon">♨</span>Browse Menu
        </a>

        <a class="nav-link" href="../cart/cart.php">
          <span class="nav-icon">🛒</span>My Cart
        </a>

        <a class="nav-link" href="#transactions">
          <span class="nav-icon">▤</span>My Transactions
        </a>

        <a class="nav-link" href="#profile">
          <span class="nav-icon">♙</span>My Profile
        </a>
      </nav>

      <a class="logout-link" href="#logout">
        <span class="nav-icon">⇥</span>Logout
      </a>
    </aside>

    <!-- Main Dashboard -->
    <main class="main-content" id="dashboard">

      <!-- Topbar -->
      <header class="topbar">
        <div class="greeting">
          <h1>Good morning, <?= $safeMemberName ?>!</h1>
          <p>What would you like to enjoy today?</p>
        </div>

        <div class="topbar-actions">

          <label class="search-box">
            <span aria-hidden="true">⌕</span>
            <input
              type="search"
              placeholder="Search coffee or drinks"
              aria-label="Search coffee or drinks"
            >
          </label>

          <button class="icon-button" type="button" aria-label="Notifications">
            ♧
          </button>

          <button class="account-button" type="button" aria-label="Account menu">
            <span class="avatar"><?= htmlspecialchars($avatarInitial, ENT_QUOTES, 'UTF-8') ?></span>

            <span class="account-copy">
              <strong><?= $safeMemberName ?></strong>
              <small>Member</small>
            </span>

            <span class="chevron">⌄</span>
          </button>

        </div>
      </header>

      <!-- Promotional Banner -->
      <section class="hero-banner" aria-label="Coffee promotion">
        <div class="hero-copy">
          <p class="eyebrow">THE COFFEE EDIT / 01</p>
          <h2>A better kind of brew.</h2>
          <p>Bold espresso, silky milk, and a little time for you.</p>

          <a class="primary-button" href="#browse-menu">
            Browse Menu <span>→</span>
          </a>
        </div>

        <img
          class="hero-image"
          src="assets/banner.png"
          alt="Iced coffee and a ZUS reusable cup"
        >
      </section>

      <!-- Order Overview -->
      <section class="overview-section" aria-labelledby="overview-title">

        <div class="section-heading">
          <h2 id="overview-title">Order overview</h2>
          <span class="section-kicker">ALL-TIME ACTIVITY</span>
        </div>

        <div class="stats-grid">

          <article class="stat-card">
            <div class="stat-top">
              <span class="stat-icon lavender">♧</span>
              <span>Total Orders</span>
            </div>

            <strong class="stat-value">24</strong>
            <p>Completed orders</p>
          </article>

          <article class="stat-card">
            <div class="stat-top">
              <span class="stat-icon sand">▣</span>
              <span>Total Spending</span>
            </div>

            <strong class="stat-value">RM 286.40</strong>
            <p>Across completed orders</p>
          </article>

          <article class="stat-card">
            <div class="stat-top">
              <span class="stat-icon lavender">▤</span>
              <span>Recent Order</span>
            </div>

            <strong class="stat-value">#ZUS-1048</strong>
            <p><span class="status-pill">✓ Delivered</span></p>
          </article>

        </div>
      </section>

      <!-- Recently Ordered -->
      <section class="recent-section" aria-labelledby="recent-title">

        <div class="section-heading recent-heading">
          <div>
            <h2 id="recent-title">Recently Ordered</h2>
            <p>Go back to your favourites in one tap.</p>
          </div>

          <a class="secondary-button" href="#transactions">
            View order history <span>→</span>
          </a>
        </div>

        <div class="product-grid">

          <article class="product-card">
            <img src="assets/spanish_latte.png" alt="Iced Spanish Latte">

            <div class="product-info">
              <h3>Iced Spanish Latte</h3>
              <p>Espresso · Sweet &amp; creamy</p>

              <div class="product-bottom">
                <strong>RM 12.90</strong>
                <a href="#browse-menu" class="order-again">
                  ↻ <span>Order Again</span>
                </a>
              </div>
            </div>
          </article>

          <article class="product-card">
            <img src="assets/americano.png" alt="Iced Americano">

            <div class="product-info">
              <h3>Iced Americano</h3>
              <p>Espresso · Bold &amp; black</p>

              <div class="product-bottom">
                <strong>RM 8.90</strong>
                <a href="#browse-menu" class="order-again">
                  ↻ <span>Order Again</span>
                </a>
              </div>
            </div>
          </article>

          <article class="product-card">
            <img src="assets/matcha_latte.png" alt="Iced Matcha Latte">

            <div class="product-info">
              <h3>Iced Matcha Latte</h3>
              <p>Matcha · Smooth &amp; earthy</p>

              <div class="product-bottom">
                <strong>RM 13.90</strong>
                <a href="#browse-menu" class="order-again">
                  ↻ <span>Order Again</span>
                </a>
              </div>
            </div>
          </article>

        </div>
      </section>

      <!-- Footer -->
      <footer class="page-footer">
        <strong>ZUS COFFEE / MEMBER DASHBOARD</strong>
        <span>Made for your daily coffee ritual.</span>
      </footer>

    </main>
  </div>
</body>
</html>
