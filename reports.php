<?php
include "db.php";

$fromDate = $_GET['from_date'] ?? '';
$toDate = $_GET['to_date'] ?? '';

function tableExists($conn, $tableName) {
    $safeTable = $conn->real_escape_string($tableName);
    $result = $conn->query("SHOW TABLES LIKE '$safeTable'");
    return $result && $result->num_rows > 0;
}

function countRows($conn, $tableName) {
    if (!tableExists($conn, $tableName)) {
        return 0;
    }
    return $conn->query("SELECT COUNT(*) AS total FROM $tableName")->fetch_assoc()['total'];
}

$salesWhere = "";
$repairsWhere = "";

if ($fromDate !== '' && $toDate !== '') {
    $safeFrom = $conn->real_escape_string($fromDate);
    $safeTo = $conn->real_escape_string($toDate);
    $salesWhere = "WHERE sale_date BETWEEN '$safeFrom' AND '$safeTo'";
    $repairsWhere = "WHERE repair_date BETWEEN '$safeFrom' AND '$safeTo'";
}

$salesTotal = 0;
$salesCount = 0;
$unpaidTotal = 0;
if (tableExists($conn, "sales")) {
    $salesTotal = $conn->query("SELECT SUM(total_amount) AS total FROM sales $salesWhere")->fetch_assoc()['total'] ?? 0;
    $salesCount = $conn->query("SELECT COUNT(*) AS total FROM sales $salesWhere")->fetch_assoc()['total'];
    $unpaidTotal = $conn->query("SELECT SUM(total_amount) AS total FROM sales WHERE payment_status='Unpaid'")->fetch_assoc()['total'] ?? 0;
}

$repairCount = 0;
$pendingRepairs = 0;
$completedRepairs = 0;
if (tableExists($conn, "repairs")) {
    $repairCount = $conn->query("SELECT COUNT(*) AS total FROM repairs $repairsWhere")->fetch_assoc()['total'];
    $pendingRepairs = $conn->query("SELECT COUNT(*) AS total FROM repairs WHERE status='Pending'")->fetch_assoc()['total'];
    $completedRepairs = $conn->query("SELECT COUNT(*) AS total FROM repairs WHERE status='Completed'")->fetch_assoc()['total'];
}

$stockItems = countRows($conn, "stock_items");
$lowStock = 0;
$stockValue = 0;
if (tableExists($conn, "stock_items")) {
    $lowStock = $conn->query("SELECT COUNT(*) AS total FROM stock_items WHERE quantity > 0 AND quantity <= min_level")->fetch_assoc()['total'];
    $stockValue = $conn->query("SELECT SUM(quantity * unit_price) AS total FROM stock_items")->fetch_assoc()['total'] ?? 0;
}

$customers = countRows($conn, "customers");
$technicians = countRows($conn, "technicians");
$devices = countRows($conn, "devices");

$recentSales = tableExists($conn, "sales") ? $conn->query("SELECT * FROM sales ORDER BY id DESC LIMIT 5") : false;
$lowStockItems = tableExists($conn, "stock_items") ? $conn->query("SELECT * FROM stock_items WHERE quantity <= min_level ORDER BY quantity ASC LIMIT 5") : false;
$recentRepairs = tableExists($conn, "repairs") ? $conn->query("SELECT * FROM repairs ORDER BY id DESC LIMIT 5") : false;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Reports - ANWAR AL BHARAIN PHONES</title>
  <link rel="stylesheet" href="modules.css" />
</head>
<body>
  <div class="overlay"></div>

  <header class="navbar">
    <div class="nav-left">
      <img src="anwartech log.png" alt="Logo" class="nav-logo" />
      <div class="nav-brand">
        <h1>ANWAR AL BHARAIN PHONES</h1>
        <span>Reports Module</span>
      </div>
    </div>
    <div class="nav-right">
      <a href="dashboard.php" class="back-btn">Dashboard</a>
      <form method="POST" action="logout.php"><?php echo csrf_field(); ?><button class="logout-btn" type="submit">Logout</button></form>
    </div>
  </header>

  <main class="main-content">
    <div class="page-header">
      <div>
        <h2>Reports</h2>
        <p>Business overview for sales, repairs, stock, customers and technicians</p>
      </div>
      <div class="header-actions">
        <button class="btn btn-secondary" onclick="window.print()">Print Report</button>
      </div>
    </div>

    <form class="filters-bar" method="GET">
      <input type="date" name="from_date" value="<?php echo htmlspecialchars($fromDate); ?>">
      <input type="date" name="to_date" value="<?php echo htmlspecialchars($toDate); ?>">
      <button class="btn btn-primary" type="submit">Apply Date Filter</button>
      <a href="reports.php" class="btn btn-secondary">Clear</a>
    </form>

    <div class="stats-row">
      <div class="stat-box green"><div class="label">Sales Total</div><div class="value">BD <?php echo number_format($salesTotal, 3); ?></div><div class="change"><?php echo $salesCount; ?> orders</div></div>
      <div class="stat-box orange"><div class="label">Repairs</div><div class="value"><?php echo $repairCount; ?></div><div class="change"><?php echo $pendingRepairs; ?> pending</div></div>
      <div class="stat-box blue"><div class="label">Stock Value</div><div class="value">BD <?php echo number_format($stockValue, 3); ?></div><div class="change"><?php echo $lowStock; ?> low stock</div></div>
      <div class="stat-box red"><div class="label">Unpaid Sales</div><div class="value">BD <?php echo number_format($unpaidTotal, 3); ?></div></div>
    </div>

    <div class="stats-row">
      <div class="stat-box blue"><div class="label">Customers</div><div class="value"><?php echo $customers; ?></div></div>
      <div class="stat-box green"><div class="label">Technicians</div><div class="value"><?php echo $technicians; ?></div></div>
      <div class="stat-box orange"><div class="label">Devices</div><div class="value"><?php echo $devices; ?></div></div>
      <div class="stat-box red"><div class="label">Stock Items</div><div class="value"><?php echo $stockItems; ?></div></div>
    </div>

    <div class="table-card" style="margin-bottom:22px;">
      <div class="table-wrap">
        <table>
          <thead>
            <tr><th colspan="6">Recent Sales</th></tr>
            <tr><th>Invoice</th><th>Customer</th><th>Items</th><th>Total</th><th>Payment</th><th>Date</th></tr>
          </thead>
          <tbody>
            <?php if ($recentSales && $recentSales->num_rows > 0) { ?>
              <?php while ($row = $recentSales->fetch_assoc()) { ?>
                <tr>
                  <td><?php echo htmlspecialchars($row['invoice_no']); ?></td>
                  <td><?php echo htmlspecialchars($row['customer_name']); ?></td>
                  <td><?php echo htmlspecialchars($row['item_details']); ?></td>
                  <td>BD <?php echo number_format($row['total_amount'], 3); ?></td>
                  <td><?php echo htmlspecialchars($row['payment_status']); ?></td>
                  <td><?php echo htmlspecialchars($row['sale_date']); ?></td>
                </tr>
              <?php } ?>
            <?php } else { ?>
              <tr><td colspan="6">No sales data found.</td></tr>
            <?php } ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="table-card" style="margin-bottom:22px;">
      <div class="table-wrap">
        <table>
          <thead>
            <tr><th colspan="5">Low Stock Items</th></tr>
            <tr><th>SKU</th><th>Item</th><th>Category</th><th>Quantity</th><th>Min Level</th></tr>
          </thead>
          <tbody>
            <?php if ($lowStockItems && $lowStockItems->num_rows > 0) { ?>
              <?php while ($row = $lowStockItems->fetch_assoc()) { ?>
                <tr>
                  <td><?php echo htmlspecialchars($row['sku']); ?></td>
                  <td><?php echo htmlspecialchars($row['item_name']); ?></td>
                  <td><?php echo htmlspecialchars($row['category']); ?></td>
                  <td><?php echo htmlspecialchars($row['quantity']); ?></td>
                  <td><?php echo htmlspecialchars($row['min_level']); ?></td>
                </tr>
              <?php } ?>
            <?php } else { ?>
              <tr><td colspan="5">No low stock data found.</td></tr>
            <?php } ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="table-card">
      <div class="table-wrap">
        <table>
          <thead>
            <tr><th colspan="6">Recent Repairs</th></tr>
            <tr><th>ID</th><th>Customer</th><th>Phone</th><th>Issue</th><th>Status</th><th>Date</th></tr>
          </thead>
          <tbody>
            <?php if ($recentRepairs && $recentRepairs->num_rows > 0) { ?>
              <?php while ($row = $recentRepairs->fetch_assoc()) { ?>
                <tr>
                  <td><?php echo htmlspecialchars($row['id']); ?></td>
                  <td><?php echo htmlspecialchars($row['customer_name']); ?></td>
                  <td><?php echo htmlspecialchars(trim($row['brand'] . ' ' . $row['model'])); ?></td>
                  <td><?php echo htmlspecialchars($row['complaint']); ?></td>
                  <td><?php echo htmlspecialchars($row['status']); ?></td>
                  <td><?php echo htmlspecialchars($row['repair_date']); ?></td>
                </tr>
              <?php } ?>
            <?php } else { ?>
              <tr><td colspan="6">No repairs data found.</td></tr>
            <?php } ?>
          </tbody>
        </table>
      </div>
    </div>
  </main>
</body>
</html>
