<?php
declare(strict_types=1);

// Blocks unauthorized users and mmeber acc from accessing Admin via URL
require_once __DIR__ . '/../backend/session_check.php';
require_role('admin', '../public_user/login/login.php');
require_once __DIR__ . '/../backend/db_connect.php'; //connected to Mysql database

$adminName     = $_SESSION['username'] ?? 'Admin';
$safeAdminName = htmlspecialchars($adminName, ENT_QUOTES, 'UTF-8');
$avatarInitial = strtoupper(substr($adminName, 0, 1));
$memberPath    = '../registered_member';
$activeTab     = $_GET['tab'] ?? 'view-overview';

// 1. Read Registered Members from MySQL
$members = $pdo->query("
    SELECT u.id, u.full_name, u.email, DATE(u.created_at) AS joined, COUNT(o.id) AS orders
    FROM users u
    LEFT JOIN orders o ON o.user_id = u.id
    WHERE u.role = 'member'
    GROUP BY u.id
    ORDER BY u.id DESC
")->fetchAll();

// 2. Read Products from MySQL
$products = $pdo->query("SELECT * FROM products ORDER BY id ASC")->fetchAll();

// 3. Read Transactions & KPI Totals from MySQL
$transactions = $pdo->query("
    SELECT o.order_code, u.full_name AS member_name, DATE(o.order_date) AS order_date, o.total_amount,
           COALESCE(GROUP_CONCAT(CONCAT(oi.quantity, 'x ', p.name) SEPARATOR ', '), 'ZUS Order') AS items
    FROM orders o
    JOIN users u ON u.id = o.user_id
    LEFT JOIN order_items oi ON oi.order_id = o.id
    LEFT JOIN products p ON p.id = oi.product_id
    GROUP BY o.id
    ORDER BY o.order_date DESC
")->fetchAll();

//calculate real total revenue and total order count
$kpi = $pdo->query("SELECT COALESCE(SUM(total_amount), 0) AS revenue, COUNT(*) AS total_orders FROM orders")->fetch();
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
    .tab-view { display: none; }
    .tab-view.active-view { display: block; }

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
      vertical-align: middle;
    }
    .admin-table th {
      color: var(--muted);
      font-size: 11px;
      text-transform: uppercase;
      letter-spacing: 1px;
    }
    .prod-thumb {
      width: 42px;
      height: 42px;
      object-fit: cover;
      border-radius: 8px;
    }
    .crud-form {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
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
        <a href="#" class="nav-link <?= $activeTab === 'view-overview' ? 'active' : '' ?>" data-target="view-overview">
          <span class="nav-icon">▦</span>Dashboard
        </a>
        <a href="#" class="nav-link <?= $activeTab === 'view-analytics' ? 'active' : '' ?>" data-target="view-analytics">
          <span class="nav-icon">📊</span>Sales &amp; Reports
        </a>
        <a href="#" class="nav-link <?= $activeTab === 'view-products' ? 'active' : '' ?>" data-target="view-products">
          <span class="nav-icon">☕</span>Manage Menu
        </a>
        <a href="#" class="nav-link <?= $activeTab === 'view-members' ? 'active' : '' ?>" data-target="view-members">
          <span class="nav-icon">👥</span>Members
        </a>
      </nav>

      <a class="logout-link" href="../logout.php"><span class="nav-icon">⇥</span>Logout</a>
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
      <section class="tab-view <?= $activeTab === 'view-overview' ? 'active-view' : '' ?>" id="view-overview">
        <div class="section-heading">
          <h2>Business Overview</h2>
          <span class="section-kicker">LIVE SUMMARY</span>
        </div>
        <div class="stats-grid">
          <article class="stat-card">
            <div class="stat-top"><span class="stat-icon lavender">RM</span><span>Total Revenue</span></div>
            <strong class="stat-value">RM <?= number_format((float)$kpi['revenue'], 2) ?></strong>
            <p>All completed sales</p>
          </article>
          <article class="stat-card">
            <div class="stat-top"><span class="stat-icon sand">★</span><span>Total Orders</span></div>
            <strong class="stat-value"><?= (int)$kpi['total_orders'] ?></strong>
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
      <section class="tab-view <?= $activeTab === 'view-analytics' ? 'active-view' : '' ?>" id="view-analytics">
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
              <strong class="stat-value" id="kpiRevenue">RM <?= number_format((float)$kpi['revenue'], 2) ?></strong>
            </article>
            <article class="stat-card">
              <div class="stat-top"><span class="stat-icon sand">★</span><span>Period Orders</span></div>
              <strong class="stat-value" id="kpiOrders"><?= (int)$kpi['total_orders'] ?></strong>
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
              <?php if (empty($transactions)): ?>
                <tr><td colspan="5">No customer orders recorded yet.</td></tr>
              <?php else: ?>
                <?php foreach ($transactions as $tx): ?>
                  <tr>
                    <td><strong>#<?= htmlspecialchars($tx['order_code']) ?></strong></td>
                    <td><?= htmlspecialchars($tx['member_name']) ?></td>
                    <td><?= htmlspecialchars($tx['order_date']) ?></td>
                    <td><?= htmlspecialchars($tx['items']) ?></td>
                    <td><strong>RM <?= number_format((float)$tx['total_amount'], 2) ?></strong></td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </section>

      <!-- MANAGE MENU (PERFORM CRUD IN MYSQL) -->
      <section class="tab-view <?= $activeTab === 'view-products' ? 'active-view' : '' ?>" id="view-products">
        <div class="admin-card">
          <div class="section-heading">
            <div>
              <h2>Manage Menu Items &amp; Prices</h2>
              <p style="color: var(--muted); font-size: 13px;">Create, update, or remove drinks from the MySQL store catalog.</p>
            </div>
          </div>

          <form class="crud-form no-print" id="productForm" action="admin_process.php" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" id="formAction" value="create">
            <input type="hidden" name="product_id" id="editProdId" value="">
            <input type="text" name="name" id="prodName" placeholder="Drink Name (e.g. Caramel Macchiato)" required>
            <select name="category" id="prodCategory" required>
              <option value="Coffee">Coffee</option>
              <option value="Matcha">Matcha</option>
              <option value="Coconut">Coconut</option>
              <option value="Pistachio">Pistachio</option>
              <option value="Mango">Mango</option>
              <option value="Tea">Tea</option>
              <option value="Chocolate">Chocolate</option>
            </select>
            <input type="text" name="description" id="prodDesc" placeholder="Short description" required>
            <input type="number" name="price" id="prodPrice" step="0.10" min="1" placeholder="Price (RM)" required>
            <input type="file" name="image" id="prodImage" accept="image/png, image/jpeg, image/webp">
            <button type="submit" class="secondary-button" id="saveProdBtn">+ Add Product</button>
          </form>

          <table class="admin-table" id="productTable">
            <thead>
              <tr>
                <th>Photo</th>
                <th>Product Name</th>
                <th>Category</th>
                <th>Description</th>
                <th>Price (RM)</th>
                <th class="no-print">Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($products as $prod): ?>
                <tr data-id="<?= (int)$prod['id'] ?>"
                    data-name="<?= htmlspecialchars($prod['name'], ENT_QUOTES) ?>"
                    data-category="<?= htmlspecialchars($prod['category'], ENT_QUOTES) ?>"
                    data-desc="<?= htmlspecialchars($prod['description'], ENT_QUOTES) ?>"
                    data-price="<?= number_format((float)$prod['price'], 2, '.', '') ?>">
                  <td><img class="prod-thumb" src="<?= $memberPath ?>/assets/<?= htmlspecialchars($prod['image']) ?>" alt=""></td>
                  <td><strong><?= htmlspecialchars($prod['name']) ?></strong></td>
                  <td><?= htmlspecialchars($prod['category']) ?></td>
                  <td><?= htmlspecialchars($prod['description']) ?></td>
                  <td>RM <?= number_format((float)$prod['price'], 2) ?></td>
                  <td class="no-print">
                    <button type="button" class="btn-edit">Edit</button>
                    <form action="admin_process.php" method="POST" style="display:inline;" onsubmit="return confirm('Remove this drink from MySQL?');">
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="product_id" value="<?= (int)$prod['id'] ?>">
                      <button type="submit" class="btn-delete">Delete</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </section>

      <!-- REGISTERED MEMBERS -->
      <section class="tab-view <?= $activeTab === 'view-members' ? 'active-view' : '' ?>" id="view-members">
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
              <?php if (empty($members)): ?>
                <tr><td colspan="5">No registered members found.</td></tr>
              <?php else: ?>
                <?php foreach ($members as $m): ?>
                  <tr>
                    <td>#M-<?= (int)$m['id'] ?></td>
                    <td><strong><?= htmlspecialchars($m['full_name']) ?></strong></td>
                    <td><?= htmlspecialchars($m['email']) ?></td>
                    <td><?= htmlspecialchars($m['joined']) ?></td>
                    <td><?= (int)$m['orders'] ?></td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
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