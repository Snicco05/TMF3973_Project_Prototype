<?php
session_start();

// Stop the browser keeping a copy, so Back can't show the page after logout
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

// Block anyone who has logged out
if (!empty($_SESSION['logged_out'])) {
    header('Location: ../public_user/login/login.php');
    exit;
}

$adminName = $_SESSION['username'] ?? 'Admin';
$safeAdminName = htmlspecialchars($adminName, ENT_QUOTES, 'UTF-8');
$avatarInitial = strtoupper(substr($adminName, 0, 1));
$memberPath = '../registered_member';

// Sample data for demonstration purposes
$members = [
    ['id' => 101, 'name' => 'Hain Hanah', 'email' => 'haainhnh@student.unimas.my', 'joined' => '2026-11-15', 'orders' => 8],
    ['id' => 102, 'name' => 'Daniel Tan', 'email' => 'daniel.tan@gmail.com', 'joined' => '2026-11-28', 'orders' => 5],
    ['id' => 103, 'name' => 'Nurul Izz', 'email' => 'izzah99@gmail.com', 'joined' => '2026-12-04', 'orders' => 11],
];

$products = [];
try {
    $pdo = new PDO(
        'mysql:host=localhost;dbname=zus_coffee;charset=utf8mb4',
        'root', '',
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
    $products = $pdo->query('SELECT id, name, category, price FROM products ORDER BY id')->fetchAll();
} catch (PDOException $e) {
    $products = [];
}

$transactions = [
    ['id' => 'ZUS-1048', 'member' => 'Hain Hanah', 'date' => '2026-12-14', 'items' => '2x Iced Spanish Latte', 'total' => 25.80, 'period' => 'daily'],
    ['id' => 'ZUS-1047', 'member' => 'Daniel Tan', 'date' => '2026-12-12', 'items' => '1x Iced Americano, 1x Matcha', 'total' => 22.80, 'period' => 'weekly'],
    ['id' => 'ZUS-1046', 'member' => 'Nurul Izz', 'date' => '2026-11-29', 'items' => '3x Iced Matcha Latte', 'total' => 41.70, 'period' => 'monthly'],
];


?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Dashboard | ZUS Coffee</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= $memberPath ?>/style.css">

  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>

  <style>
    /* Show only the active sidebar view */
    .tab-view { display: none; }
    .tab-view.active-view { display: block; }

    /* Ensure active sidebar link always has clear dark text on gold background */
    .sidebar .nav-link.active {
      background: linear-gradient(110deg, #e7bd99, #dcae88) !important;
      color: #172238 !important;
      font-weight: 700 !important;
    }

    .admin-card {
      background: var(--white);
      border: 1px solid var(--line);
      border-radius: 15px;
      padding: 24px;
      box-shadow: var(--shadow);
    }
    .admin-table {
      width: 100%;
      border-collapse: collapse;
      margin-top: 16px;
      font-size: 13px;
    }
    .admin-table th, .admin-table td {
      text-align: left;
      padding: 12px 14px;
      border-bottom: 1px solid var(--line);
    }
    .admin-table th {
      color: var(--muted);
      font-size: 11px;
      text-transform: uppercase;
      letter-spacing: 1px;
    }
    .crud-form {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
      gap: 12px;
      margin-top: 14px;
    }
    .crud-form input, .crud-form select, .filter-select {
      padding: 10px 14px;
      border: 1px solid #ddd;
      border-radius: 9px;
      background: var(--white);
      font-size: 13px;
    }
    .btn-edit {
      background: var(--pale-blue);
      color: #263a78;
      border: none;
      padding: 6px 12px;
      border-radius: 7px;
      font-size: 12px;
      font-weight: 700;
      cursor: pointer;
    }
    .btn-delete {
      background: #fdecec;
      color: #bd5656;
      border: none;
      padding: 6px 12px;
      border-radius: 7px;
      font-size: 12px;
      font-weight: 700;
      cursor: pointer;
      margin-left: 6px;
    }
    .chart-wrapper {
      position: relative;
      height: 300px;
      width: 100%;
      margin-top: 16px;
    }
    @media print {
      .sidebar, .topbar-actions, .no-print { display: none !important; }
      .main-content { margin-left: 0 !important; padding: 0 !important; }
      .tab-view { display: block !important; margin-bottom: 24px; }
    }
  </style>
</head>
<body>
  <div class="app-shell">

    <!-- Admin Sidebar -->
    <aside class="sidebar">
      <a class="brand" href="#" data-target="view-overview">
        <span class="brand-mark">ϟ</span>
        <span class="brand-copy">
          <strong>ZUS COFFEE</strong>
          <small>ADMIN PORTAL</small>
        </span>
      </a>

      <p class="nav-label">ADMIN BOARD</p>
      <nav class="main-nav" aria-label="Admin navigation">
        <a href="#" class="nav-link active" data-target="view-overview">
          <span class="nav-icon">▦</span>Dashboard
        </a>
        <a href="#" class="nav-link" data-target="view-analytics">
          <span class="nav-icon">📊</span>Sales &amp; Reports
        </a>
        <a href="#" class="nav-link" data-target="view-products">
          <span class="nav-icon">☕</span>Manage Menu
        </a>
        <a href="#" class="nav-link" data-target="view-members">
          <span class="nav-icon">👥</span>Members
        </a>
      </nav>

      <!-- click "Logout" will redirect to the login page -->
      <a class="logout-link" href="logout.php"><span class="nav-icon">⇥</span>Logout</a>
    </aside>

    <!-- Main Admin Content -->
    <main class="main-content">
      <header class="topbar">
        <div class="greeting">
          <h1 id="pageTitle">Admin Dashboard</h1>
          <p id="pageSubtitle">Welcome back, <?= $safeAdminName ?>. Here is your business overview.</p>
        </div>

        <div class="topbar-actions">
          <button type="button" class="primary-button" id="printReportBtn">🖨 Print / Save PDF Report</button>
          <div class="account-button">
            <span class="avatar"><?= htmlspecialchars($avatarInitial, ENT_QUOTES, 'UTF-8') ?></span>
            <span class="account-copy">
              <strong><?= $safeAdminName ?></strong>
              <small>Administrator</small>
            </span>
          </div>
        </div>
      </header>

      <!-- DASHBOARD OVERVIEW -->
      <section class="tab-view active-view" id="view-overview">
        <div class="section-heading">
          <h2>Business Overview</h2>
          <span class="section-kicker">LIVE SUMMARY</span>
        </div>
        <div class="stats-grid">
          <article class="stat-card">
            <div class="stat-top"><span class="stat-icon lavender">RM</span><span>Total Revenue</span></div>
            <strong class="stat-value">RM 1,420.50</strong>
            <p>Weekly sales total</p>
          </article>
          <article class="stat-card">
            <div class="stat-top"><span class="stat-icon sand">★</span><span>Total Orders</span></div>
            <strong class="stat-value">112</strong>
            <p>Completed transactions</p>
          </article>
          <article class="stat-card">
            <div class="stat-top"><span class="stat-icon lavender">👥</span><span>Registered Members</span></div>
            <strong class="stat-value"><?= count($members) ?></strong>
            <p>Active customer accounts</p>
          </article>
        </div>
      </section>

      <!-- SALES ANALYTICS & REPORTS -->
      <section class="tab-view" id="view-analytics">
        <div class="admin-card">
          <div class="section-heading">
            <div>
              <h2>Sales Analytics &amp; Transaction Summary</h2>
              <p style="color: var(--muted); font-size: 13px;">Filter daily, weekly, or monthly records dynamically without reloading.</p>
            </div>
            <select id="periodFilter" class="filter-select" aria-label="Filter transactions by period">
              <option value="daily">Daily View</option>
              <option value="weekly">Weekly View</option>
              <option value="monthly">Monthly View</option>
            </select>
          </div>

          <div class="stats-grid" style="margin-bottom: 18px;">
            <article class="stat-card">
              <div class="stat-top"><span class="stat-icon lavender">RM</span><span>Period Revenue</span></div>
              <strong class="stat-value" id="kpiRevenue">RM 1,420.50</strong>
            </article>
            <article class="stat-card">
              <div class="stat-top"><span class="stat-icon sand">★</span><span>Period Orders</span></div>
              <strong class="stat-value" id="kpiOrders">112</strong>
            </article>
          </div>

          <div class="chart-wrapper">
            <canvas id="salesChart"></canvas>
          </div>

          <table class="admin-table" id="transactionTable">
            <thead>
              <tr>
                <th>Order ID</th>
                <th>Member Name</th>
                <th>Date</th>
                <th>Items Ordered</th>
                <th>Total (RM)</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($transactions as $tx): ?>
                <tr>
                  <td><strong>#<?= htmlspecialchars($tx['id']) ?></strong></td>
                  <td><?= htmlspecialchars($tx['member']) ?></td>
                  <td><?= htmlspecialchars($tx['date']) ?></td>
                  <td><?= htmlspecialchars($tx['items']) ?></td>
                  <td><strong>RM <?= number_format($tx['total'], 2) ?></strong></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </section>

      <!-- MANAGE MENU (PERFORM CRUD) -->
      <section class="tab-view" id="view-products">
        <div class="admin-card">
          <div class="section-heading">
            <div>
              <h2>Manage Menu Items &amp; Prices</h2>
              <p style="color: var(--muted); font-size: 13px;">Create, update, or remove drinks from the store catalog.</p>
            </div>
          </div>

          <form class="crud-form no-print" id="productForm">
            <input type="text" id="prodName" placeholder="Drink Name (e.g. Caramel Macchiato)" required>
            <select id="prodCategory" required>
              <option value="Coffee">Coffee</option>
              <option value="Matcha">Matcha</option>
              <option value="Coconut">Coconut</option>
              <option value="Pistachio">Pistachio</option>
              <option value="Mango">Mango</option>
              <option value="Tea">Tea</option>
              <option value="Chocolate">Chocolate</option>
            </select>
            <input type="number" id="prodPrice" step="0.10" min="1" placeholder="Price (RM)" required>
            <button type="submit" class="secondary-button" id="saveProdBtn">+ Add Product</button>
          </form>

          <table class="admin-table" id="productTable">
            <thead>
              <tr>
                <th>ID</th>
                <th>Product Name</th>
                <th>Category</th>
                <th>Price (RM)</th>
                <th class="no-print">Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($products as $prod): ?>
                <tr>
                  <td><?= $prod['id'] ?></td>
                  <td><strong><?= htmlspecialchars($prod['name']) ?></strong></td>
                  <td><?= htmlspecialchars($prod['category']) ?></td>
                  <td>RM <?= number_format($prod['price'], 2) ?></td>
                  <td class="no-print">
                    <button type="button" class="btn-edit">Edit</button>
                    <button type="button" class="btn-delete">Delete</button>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </section>

      <!-- REGISTERED MEMBERS -->
      <section class="tab-view" id="view-members">
        <div class="admin-card">
          <div class="section-heading">
            <div>
              <h2>Registered Member Accounts</h2>
              <p style="color: var(--muted); font-size: 13px;">Read-only directory of registered customers.</p>
            </div>
          </div>

          <table class="admin-table">
            <thead>
              <tr>
                <th>Member ID</th>
                <th>Full Name</th>
                <th>Email Address</th>
                <th>Date Joined</th>
                <th>Total Orders</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($members as $m): ?>
                <tr>
                  <td>#M-<?= $m['id'] ?></td>
                  <td><strong><?= htmlspecialchars($m['name']) ?></strong></td>
                  <td><?= htmlspecialchars($m['email']) ?></td>
                  <td><?= htmlspecialchars($m['joined']) ?></td>
                  <td><?= $m['orders'] ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </section>

      <footer class="page-footer">
        <strong>ZUS COFFEE ADMINISTRATOR PANEL</strong>
        <span>Serve Your Customers Better</span>
      </footer>
    </main>
  </div>

  <script src="analytics.js"></script>
</body>
</html>