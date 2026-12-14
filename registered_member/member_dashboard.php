<?php
session_start();
$memberName = $_SESSION['username'] ?? 'Member';
$safeMemberName = htmlspecialchars($memberName, ENT_QUOTES, 'UTF-8');
$avatarInitial = strtoupper(substr($memberName, 0, 1));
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
    <!-- Member Sidebar -->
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
      <a class="logout-link" href="#logout">Logout</a>
    </aside>

    <!-- Main Dashboard -->
    <main class="main-content" id="dashboard">
      <header class="topbar">
        <div class="greeting">
          <h1>Good morning, <?= $safeMemberName ?>!</h1>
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
          <h2>Order overview</h2>
          <span class="section-kicker">ALL-TIME ACTIVITY</span>
        </div>
        <div class="stats-grid">
          <article class="stat-card">
            <div class="stat-top"><span class="stat-icon lavender">★</span><span>Total Orders</span></div>
            <strong class="stat-value">24</strong>
            <p>Completed orders</p>
          </article>
          <article class="stat-card">
            <div class="stat-top"><span class="stat-icon sand">RM</span><span>Total Spending</span></div>
            <strong class="stat-value">RM 286.40</strong>
            <p>Across completed orders</p>
          </article>
          <article class="stat-card">
            <div class="stat-top"><span class="stat-icon lavender">#</span><span>Recent Order</span></div>
            <strong class="stat-value">#ZUS-1048</strong>
            <p><span class="status-pill">Delivered</span></p>
          </article>
        </div>
      </section>

      <section class="recent-section" id="transactions">
        <div class="section-heading">
          <div>
            <h2>Recently Ordered</h2>
            <p>Go back to your favourites in one tap.</p>
          </div>
          <a class="secondary-button" href="browse_menu.php">Order More →</a>
        </div>

        <div class="product-grid">
          <article class="product-card">
            <img src="assets/spanish_latte.png" alt="Iced Spanish Latte">
            <div class="product-info">
              <h3>Iced Spanish Latte</h3>
              <p>Espresso Sweet &amp; creamy</p>
              <div class="product-bottom">
                <strong>RM 12.90</strong>
                <a href="browse_menu.php" class="view-button">Order Again</a>
              </div>
            </div>
          </article>

          <article class="product-card">
            <img src="assets/americano.png" alt="Iced Americano">
            <div class="product-info">
              <h3>Iced Americano</h3>
              <p>Espresso Bold &amp; black</p>
              <div class="product-bottom">
                <strong>RM 8.90</strong>
                <a href="browse_menu.php" class="view-button">Order Again</a>
              </div>
            </div>
          </article>

          <article class="product-card">
            <img src="assets/matcha_latte.png" alt="Iced Matcha Latte">
            <div class="product-info">
              <h3>Iced Matcha Latte</h3>
              <p>Matcha Smooth &amp; earthy</p>
              <div class="product-bottom">
                <strong>RM 13.90</strong>
                <a href="browse_menu.php" class="view-button">Order Again</a>
              </div>
            </div>
          </article>
        </div>
      </section>

      <footer class="page-footer">
        <strong>ZUS COFFEE / MEMBER DASHBOARD</strong>
        <span>Made for your daily coffee ritual.</span>
      </footer>
    </main>
  </div>
</body>
</html>