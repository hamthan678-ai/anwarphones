<?php
include "db.php";
$branch = currentBranch();
if (isAdmin()) {
    $openRepairs = (int)$conn->query("SELECT COUNT(*) total FROM repairs WHERE status NOT IN ('Completed', 'Don''t Want')")->fetch_assoc()['total'];
    $stockItems = (int)$conn->query("SELECT COUNT(*) total FROM stock_items")->fetch_assoc()['total'];
    $todaySales = (int)$conn->query("SELECT COUNT(*) total FROM sales WHERE sale_date=CURDATE()")->fetch_assoc()['total'];
} else {
    $stmt = $conn->prepare("SELECT COUNT(*) total FROM repairs WHERE branch_location=? AND status NOT IN ('Completed', 'Don''t Want')");
    $stmt->bind_param("s", $branch);
    $stmt->execute();
    $openRepairs = (int)$stmt->get_result()->fetch_assoc()['total'];
    $stockItems = (int)$conn->query("SELECT COUNT(*) total FROM stock_items")->fetch_assoc()['total'];
    $stmt = $conn->prepare("SELECT COUNT(*) total FROM sales WHERE branch_location=? AND sale_date=CURDATE()");
    $stmt->bind_param("s", $branch);
    $stmt->execute();
    $todaySales = (int)$stmt->get_result()->fetch_assoc()['total'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>ANWAR AL BHARAIN PHONES — Dashboard</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="dashboard.css" />
</head>
<body>

  <div class="overlay"></div>

  <!-- TOP NAVBAR -->
  <header class="navbar">
    <div class="nav-left">
      <img src="anwartech log.png" alt="Logo" class="nav-logo" />
      <div class="nav-brand">
        <h1>ANWAR AL BHARAIN PHONES</h1>
        <span>Maintenance & Sales System</span>
      </div>
    </div>

    <div class="nav-search">
      <span class="search-icon">🔍</span>
      <input type="text" placeholder="Search modules, repairs, stock..." />
    </div>

    <div class="nav-right">
      <button class="icon-btn" title="Notifications">🔔</button>
      <button class="icon-btn" title="Settings">⚙️</button>
      <div class="user-box">
        <div class="user-avatar">AT</div>
        <div class="user-info">
          <strong><?php echo htmlspecialchars($_SESSION["full_name"]); ?></strong>
          <span><?php echo isAdmin() ? "Administrator" : htmlspecialchars(currentBranch()); ?></span>
        </div>
      </div>
      <form method="POST" action="logout.php"><?php echo csrf_field(); ?><button type="submit" class="logout-btn">Logout</button></form>
    </div>
  </header>

  <!-- MAIN CONTENT -->
  <main class="main-content">

    <section class="welcome-section">
      <div>
        <h2>Welcome back 👋</h2>
        <p>Select a module to manage your phone repair & sales operations</p>
      </div>
      <div class="quick-stats">
        <div class="stat-card">
          <span class="stat-number"><?php echo $openRepairs; ?></span>
          <span class="stat-label">Open Repairs</span>
        </div>
        <div class="stat-card">
          <span class="stat-number"><?php echo $stockItems; ?></span>
          <span class="stat-label">Stock Items</span>
        </div>
        <div class="stat-card">
          <span class="stat-number"><?php echo $todaySales; ?></span>
          <span class="stat-label">Today's Sales</span>
        </div>
      </div>
    </section>

    <!-- APP ICON GRID (Odoo-style but styled) -->
    <section class="apps-section">
      <h3 class="section-title">Applications</h3>

      <div class="apps-grid">

        <a href="repairs.php" class="app-card color-1">
          <div class="app-icon">🔧</div>
          <h4>Repairs</h4>
          <p>Manage phone repairs & work orders</p>
          <span class="app-badge"><?php echo $openRepairs; ?> active</span>
        </a>

        <a href="stock.php" class="app-card color-2">
          <div class="app-icon">📦</div>
          <h4>Stock</h4>
          <p>Inventory & spare parts tracking</p>
          <span class="app-badge"><?php echo $stockItems; ?> items</span>
        </a>

        <a href="sales.php" class="app-card color-3">
          <div class="app-icon">💰</div>
          <h4>Sales</h4>
          <p>Sales orders & invoicing</p>
          <span class="app-badge"><?php echo $todaySales; ?> today</span>
        </a>

        <a href="customers.php" class="app-card color-4">
          <div class="app-icon">👥</div>
          <h4>Customers</h4>
          <p>Customer records & history</p>
        </a>

        <a href="technicians.php" class="app-card color-5">
          <div class="app-icon">🧑‍🔧</div>
          <h4>Technicians</h4>
          <p>Staff & task assignment</p>
        </a>

        <a href="devices.php" class="app-card color-6">
          <div class="app-icon">📱</div>
          <h4>Devices</h4>
          <p>Phone models & device catalog</p>
        </a>

        <a href="reports.php" class="app-card color-7">
          <div class="app-icon">📊</div>
          <h4>Reports</h4>
          <p>Analytics & business reports</p>
        </a>

        <a href="purchases.php" class="app-card color-8">
          <div class="app-icon">🛒</div>
          <h4>Purchases</h4>
          <p>Buy stock & supplier orders</p>
        </a>

        <a href="maintenance.php" class="app-card color-9">
          <div class="app-icon">📋</div>
          <h4>Maintenance</h4>
          <p>Preventive maintenance logs</p>
        </a>

        <a href="messages.php" class="app-card color-10">
          <div class="app-icon">💬</div>
          <h4>Messages</h4>
          <p>Internal team communication</p>
        </a>

        <a href="calendar.php" class="app-card color-11">
          <div class="app-icon">📅</div>
          <h4>Calendar</h4>
          <p>Appointments & schedules</p>
        </a>
        <a href="branches.php" class="app-card color-12">
          <div class="app-icon">🏢</div>
          <h4>Branches</h4>
          <p>Manage shop branches & locations</p>
        </a>
        <a href="branches.php" class="app-card color-12">
          <div class="app-icon">
            <img src="branches_icon.png" alt="Branches" style="width:48px;height:48px;object-fit:contain;">
          </div>
          <h4>Branches</h4>
          <p>Manage shop branches</p>
        </a>

        <a href="settings.php" class="app-card color-12">
          <div class="app-icon">⚙️</div>
          <h4>Settings</h4>
          <p>System configuration</p>
        </a>

        <a href="branch_reports.php" class="app-card color-7">
          <div class="app-icon">📊</div>
          <h4>Branch Reports</h4>
          <p><?php echo isAdmin() ? "All branch performance" : "Your branch performance"; ?></p>
        </a>

        <?php if (isAdmin()) { ?>
        <a href="users.php" class="app-card color-7">
          <div class="app-icon">👤</div>
          <h4>User Accounts</h4>
          <p>Admin and branch logins</p>
        </a>
        <?php } ?>

      </div>
    </section>

    <!-- RECENT ACTIVITY -->
    <section class="activity-section">
      <h3 class="section-title">Recent Activity</h3>
      <div class="activity-list">
        <div class="activity-item">
          <span class="activity-dot green"></span>
          <div>
            <strong>Repair #1042 completed</strong>
            <span>iPhone 14 screen replacement — 2 min ago</span>
          </div>
        </div>
        <div class="activity-item">
          <span class="activity-dot orange"></span>
          <div>
            <strong>Low stock alert</strong>
            <span>Samsung A54 batteries — 15 min ago</span>
          </div>
        </div>
        <div class="activity-item">
          <span class="activity-dot blue"></span>
          <div>
            <strong>New sale recorded</strong>
            <span>Phone case + charger — 1 hour ago</span>
          </div>
        </div>
      </div>
    </section>

  </main>

  <footer class="footer">
    © 2026 Anwar Al Bharain Phones. All rights reserved.
  </footer>

</body>
</html>
