<?php
include "db.php";

$search = $_GET['search'] ?? '';
$payment = $_GET['payment'] ?? '';
$period = $_GET['period'] ?? 'All Time';

$where = [];

if ($search !== '') {
    $safeSearch = $conn->real_escape_string($search);
    $where[] = "(invoice_no LIKE '%$safeSearch%' OR customer_name LIKE '%$safeSearch%' OR item_details LIKE '%$safeSearch%')";
}

if ($payment !== '') {
    $safePayment = $conn->real_escape_string($payment);
    $where[] = "payment_status = '$safePayment'";
}

if ($period === 'Today') {
    $where[] = "sale_date = CURDATE()";
} elseif ($period === 'This Week') {
    $where[] = "YEARWEEK(sale_date, 1) = YEARWEEK(CURDATE(), 1)";
} elseif ($period === 'This Month') {
    $where[] = "YEAR(sale_date) = YEAR(CURDATE()) AND MONTH(sale_date) = MONTH(CURDATE())";
}

$whereSql = count($where) ? "WHERE " . implode(" AND ", $where) : "";

$sales = $conn->query("SELECT * FROM sales $whereSql ORDER BY sale_date DESC, id DESC");
$todaySales = $conn->query("SELECT SUM(total_amount) AS total FROM sales WHERE sale_date = CURDATE()")->fetch_assoc()['total'] ?? 0;
$todayOrders = $conn->query("SELECT COUNT(*) AS total FROM sales WHERE sale_date = CURDATE()")->fetch_assoc()['total'];
$monthSales = $conn->query("SELECT SUM(total_amount) AS total FROM sales WHERE YEAR(sale_date)=YEAR(CURDATE()) AND MONTH(sale_date)=MONTH(CURDATE())")->fetch_assoc()['total'] ?? 0;
$totalOrders = $conn->query("SELECT COUNT(*) AS total FROM sales")->fetch_assoc()['total'];
$unpaid = $conn->query("SELECT SUM(total_amount) AS total FROM sales WHERE payment_status='Unpaid'")->fetch_assoc()['total'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Sales - ANWAR AL BHARAIN PHONES</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="modules.css" />
</head>
<body>
  <div class="overlay"></div>

  <header class="navbar">
    <div class="nav-left">
      <img src="anwartech log.png" alt="Logo" class="nav-logo" />
      <div class="nav-brand">
        <h1>ANWAR AL BHARAIN PHONES</h1>
        <span>Sales Module</span>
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
        <h2>Sales</h2>
        <p>Track sales orders, invoices and daily revenue</p>
      </div>
      <div class="header-actions">
        <a href="add_sale.php" class="btn btn-primary">+ New Sale</a>
      </div>
    </div>

    <div class="stats-row">
      <div class="stat-box green">
        <div class="label">Today's Sales</div>
        <div class="value">BD <?php echo number_format($todaySales, 3); ?></div>
        <div class="change"><?php echo $todayOrders; ?> orders</div>
      </div>
      <div class="stat-box orange">
        <div class="label">This Month</div>
        <div class="value">BD <?php echo number_format($monthSales, 3); ?></div>
      </div>
      <div class="stat-box blue">
        <div class="label">Total Orders</div>
        <div class="value"><?php echo $totalOrders; ?></div>
      </div>
      <div class="stat-box red">
        <div class="label">Unpaid</div>
        <div class="value">BD <?php echo number_format($unpaid, 3); ?></div>
      </div>
    </div>

    <form class="filters-bar" method="GET">
      <input type="text" name="search" placeholder="Search invoice, customer, item..." value="<?php echo htmlspecialchars($search); ?>" />
      <select name="payment">
        <option value="">All Payment Status</option>
        <option value="Paid" <?php if ($payment === "Paid") echo "selected"; ?>>Paid</option>
        <option value="Unpaid" <?php if ($payment === "Unpaid") echo "selected"; ?>>Unpaid</option>
        <option value="Partial" <?php if ($payment === "Partial") echo "selected"; ?>>Partial</option>
      </select>
      <select name="period">
        <option <?php if ($period === "Today") echo "selected"; ?>>Today</option>
        <option <?php if ($period === "This Week") echo "selected"; ?>>This Week</option>
        <option <?php if ($period === "This Month") echo "selected"; ?>>This Month</option>
        <option <?php if ($period === "All Time") echo "selected"; ?>>All Time</option>
      </select>
      <button class="btn btn-secondary" type="submit">Filter</button>
    </form>

    <div class="table-card">
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Invoice</th>
              <th>Customer</th>
              <th>Items</th>
              <th>Total</th>
              <th>Payment</th>
              <th>Sold By</th>
              <th>Date</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($sales && $sales->num_rows > 0) { ?>
              <?php while ($row = $sales->fetch_assoc()) { ?>
                <?php
                $badge = $row['payment_status'] === 'Paid' ? 'badge-paid' : 'badge-unpaid';
                if ($row['payment_status'] === 'Partial') {
                    $badge = 'badge-pending';
                }
                ?>
                <tr>
                  <td><strong><?php echo htmlspecialchars($row['invoice_no']); ?></strong></td>
                  <td><?php echo htmlspecialchars($row['customer_name']); ?></td>
                  <td><?php echo htmlspecialchars($row['item_details']); ?></td>
                  <td>BD <?php echo number_format($row['total_amount'], 3); ?></td>
                  <td><span class="badge <?php echo $badge; ?>"><?php echo htmlspecialchars($row['payment_status']); ?></span></td>
                  <td><?php echo htmlspecialchars($row['sold_by']); ?></td>
                  <td><?php echo date("d M Y", strtotime($row['sale_date'])); ?></td>
                  <td>
                    <a class="action-btn" href="print_sale.php?id=<?php echo $row['id']; ?>" target="_blank">Print</a>
                    <a class="action-btn" href="edit_sale.php?id=<?php echo $row['id']; ?>">Edit</a>
                    <form method="POST" action="delete_sale.php" style="display:inline" onsubmit="return confirm('Delete this sale?')"><?php echo csrf_field(); ?><input type="hidden" name="id" value="<?php echo (int)$row['id']; ?>"><button class="action-btn" type="submit">Delete</button></form>
                  </td>
                </tr>
              <?php } ?>
            <?php } else { ?>
              <tr>
                <td colspan="8">No sales found.</td>
              </tr>
            <?php } ?>
          </tbody>
        </table>
      </div>
    </div>
  </main>

  <footer class="footer">© 2026 Anwar Al Bharain Phones. All rights reserved.</footer>
</body>
</html>
