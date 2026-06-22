<?php
include "db.php";
include "auth.php";

function tableExists($conn, $table) {
    $safe = $conn->real_escape_string($table);
    $result = $conn->query("SHOW TABLES LIKE '$safe'");
    return $result && $result->num_rows > 0;
}

function columnExists($conn, $table, $column) {
    $safeTable = str_replace('`', '', $table);
    $safeColumn = $conn->real_escape_string($column);
    $result = $conn->query("SHOW COLUMNS FROM `$safeTable` LIKE '$safeColumn'");
    return $result && $result->num_rows > 0;
}

function money($value) {
    return number_format((float)$value, 3);
}

$branch = isAdmin() ? trim($_GET['branch'] ?? '') : currentBranch();
$fromDate = $_GET['from_date'] ?? date('Y-m-01');
$toDate = $_GET['to_date'] ?? date('Y-m-d');
$safeBranch = $conn->real_escape_string($branch);
$safeFrom = $conn->real_escape_string($fromDate);
$safeTo = $conn->real_escape_string($toDate);

$branches = tableExists($conn, "branches")
    ? $conn->query(isAdmin()
        ? "SELECT branch_name, location FROM branches ORDER BY branch_name"
        : "SELECT branch_name, location FROM branches WHERE location='$safeBranch' OR branch_name='$safeBranch' ORDER BY branch_name")
    : false;

$branchNames = [];
if ($branches) {
    while ($row = $branches->fetch_assoc()) {
        $branchNames[] = $row;
    }
}

$salesReady = tableExists($conn, "sales") && columnExists($conn, "sales", "branch_location");
$purchasesReady = tableExists($conn, "purchases") && columnExists($conn, "purchases", "branch_location");
$repairsReady = tableExists($conn, "repairs") && columnExists($conn, "repairs", "branch_location");

$salesWhere = "sale_date BETWEEN '$safeFrom' AND '$safeTo'";
$purchasesWhere = "purchase_date BETWEEN '$safeFrom' AND '$safeTo'";
$repairsWhere = "repair_date BETWEEN '$safeFrom' AND '$safeTo'";
if ($branch !== '') {
    $salesWhere .= " AND branch_location='$safeBranch'";
    $purchasesWhere .= " AND branch_location='$safeBranch'";
    $repairsWhere .= " AND branch_location='$safeBranch'";
}

$salesTotal = 0;
$salesCount = 0;
$paidSales = 0;
$purchaseTotal = 0;
$purchaseCount = 0;
$repairCount = 0;
$completedRepairs = 0;

if ($salesReady) {
    $summary = $conn->query("SELECT COUNT(*) count_value, COALESCE(SUM(total_amount),0) total_value,
        COALESCE(SUM(CASE WHEN payment_status='Paid' THEN total_amount ELSE 0 END),0) paid_value
        FROM sales WHERE $salesWhere")->fetch_assoc();
    $salesCount = $summary['count_value'];
    $salesTotal = $summary['total_value'];
    $paidSales = $summary['paid_value'];
}

if ($purchasesReady) {
    $summary = $conn->query("SELECT COUNT(*) count_value, COALESCE(SUM(total_amount),0) total_value
        FROM purchases WHERE $purchasesWhere")->fetch_assoc();
    $purchaseCount = $summary['count_value'];
    $purchaseTotal = $summary['total_value'];
}

if ($repairsReady) {
    $summary = $conn->query("SELECT COUNT(*) count_value,
        SUM(CASE WHEN status IN ('Completed','Delivered') THEN 1 ELSE 0 END) completed_value
        FROM repairs WHERE $repairsWhere")->fetch_assoc();
    $repairCount = $summary['count_value'];
    $completedRepairs = $summary['completed_value'] ?? 0;
}

$branchSummary = [];
foreach ($branchNames as $branchRow) {
    $name = $branchRow['branch_name'];
    $location = $branchRow['location'];
    $keys = array_values(array_unique(array_filter([$name, $location])));
    $escapedKeys = array_map(function ($value) use ($conn) {
        return "'" . $conn->real_escape_string($value) . "'";
    }, $keys);
    $keySql = $escapedKeys ? implode(",", $escapedKeys) : "''";

    $row = [
        'branch' => $name,
        'location' => $location,
        'sales_count' => 0,
        'sales_total' => 0,
        'repairs' => 0,
        'completed' => 0,
        'purchases' => 0,
        'purchase_total' => 0
    ];

    if ($salesReady) {
        $data = $conn->query("SELECT COUNT(*) c, COALESCE(SUM(total_amount),0) t FROM sales
            WHERE sale_date BETWEEN '$safeFrom' AND '$safeTo' AND branch_location IN ($keySql)")->fetch_assoc();
        $row['sales_count'] = $data['c'];
        $row['sales_total'] = $data['t'];
    }
    if ($repairsReady) {
        $data = $conn->query("SELECT COUNT(*) c,
            SUM(CASE WHEN status IN ('Completed','Delivered') THEN 1 ELSE 0 END) done
            FROM repairs WHERE repair_date BETWEEN '$safeFrom' AND '$safeTo'
            AND branch_location IN ($keySql)")->fetch_assoc();
        $row['repairs'] = $data['c'];
        $row['completed'] = $data['done'] ?? 0;
    }
    if ($purchasesReady) {
        $data = $conn->query("SELECT COUNT(*) c, COALESCE(SUM(total_amount),0) t FROM purchases
            WHERE purchase_date BETWEEN '$safeFrom' AND '$safeTo' AND branch_location IN ($keySql)")->fetch_assoc();
        $row['purchases'] = $data['c'];
        $row['purchase_total'] = $data['t'];
    }
    $branchSummary[] = $row;
}

$recentSales = $salesReady
    ? $conn->query("SELECT invoice_no, customer_name, branch_location, total_amount, payment_status, sale_date
        FROM sales WHERE $salesWhere ORDER BY sale_date DESC, id DESC LIMIT 10")
    : false;
$recentRepairs = $repairsReady
    ? $conn->query("SELECT repair_bill, customer_name, branch_location, brand, model, status, repair_date
        FROM repairs WHERE $repairsWhere ORDER BY repair_date DESC, id DESC LIMIT 10")
    : false;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Branch-wise Reports - ANWAR AL BHARAIN PHONES</title>
  <link rel="stylesheet" href="modules.css">
  <style>
    .report-title { margin: 6px 0 16px; font-size: 1rem; }
    .setup-warning { padding: 16px; margin-bottom: 20px; border: 1px solid #f59e0b; background: rgba(245,158,11,.16); border-radius: 8px; }
    @media print {
      .navbar, .filters-bar, .header-actions, .overlay { display:none !important; }
      body { background:#fff; color:#111; }
      .main-content { max-width:none; padding:10px; }
      .table-card, .stat-box { background:#fff; color:#111; border:1px solid #ccc; }
      table, th, td { color:#111 !important; }
    }
  </style>
</head>
<body>
<div class="overlay"></div>
<header class="navbar">
  <div class="nav-left">
    <img src="anwartech log.png" alt="Logo" class="nav-logo">
    <div class="nav-brand"><h1>ANWAR AL BHARAIN PHONES</h1><span>Branch-wise Reports</span></div>
  </div>
  <div class="nav-right">
    <a href="reports.php" class="back-btn">Reports</a>
    <a href="dashboard.php" class="back-btn">Dashboard</a>
  </div>
</header>

<main class="main-content">
  <div class="page-header">
    <div><h2>Branch-wise Reports</h2><p>Sales, repairs and purchases performance by branch</p></div>
    <div class="header-actions"><button class="btn btn-secondary" onclick="window.print()">Print Report</button></div>
  </div>

  <?php if (!$salesReady || !$purchasesReady) { ?>
    <div class="setup-warning">First open <a href="setup_branch_reports.php" style="color:white;font-weight:bold;">Branch Reports Setup</a>.</div>
  <?php } ?>

  <form class="filters-bar" method="GET">
    <select name="branch" <?php if (!isAdmin()) echo "disabled"; ?>>
      <option value="">All Branches</option>
      <?php foreach ($branchNames as $item) {
        $value = $item['location'] !== '' ? $item['location'] : $item['branch_name']; ?>
        <option value="<?php echo htmlspecialchars($value); ?>" <?php if ($branch === $value) echo "selected"; ?>>
          <?php echo htmlspecialchars($item['branch_name']); ?>
        </option>
      <?php } ?>
    </select>
    <?php if (!isAdmin()) { ?><input type="hidden" name="branch" value="<?php echo htmlspecialchars($branch); ?>"><?php } ?>
    <input type="date" name="from_date" value="<?php echo htmlspecialchars($fromDate); ?>" required>
    <input type="date" name="to_date" value="<?php echo htmlspecialchars($toDate); ?>" required>
    <button class="btn btn-primary" type="submit">Apply Filter</button>
    <a href="branch_reports.php" class="btn btn-secondary">This Month</a>
  </form>

  <div class="stats-row">
    <div class="stat-box green"><div class="label">Sales Total</div><div class="value">BD <?php echo money($salesTotal); ?></div><div class="change"><?php echo $salesCount; ?> invoices</div></div>
    <div class="stat-box blue"><div class="label">Paid Sales</div><div class="value">BD <?php echo money($paidSales); ?></div></div>
    <div class="stat-box orange"><div class="label">Purchases</div><div class="value">BD <?php echo money($purchaseTotal); ?></div><div class="change"><?php echo $purchaseCount; ?> purchases</div></div>
    <div class="stat-box red"><div class="label">Sales - Purchases</div><div class="value">BD <?php echo money($salesTotal - $purchaseTotal); ?></div></div>
  </div>
  <div class="stats-row">
    <div class="stat-box blue"><div class="label">Total Repairs</div><div class="value"><?php echo $repairCount; ?></div></div>
    <div class="stat-box green"><div class="label">Completed Repairs</div><div class="value"><?php echo $completedRepairs; ?></div></div>
  </div>

  <div class="table-card" style="margin-bottom:22px;">
    <div class="table-wrap">
      <table>
        <thead><tr><th>Branch</th><th>Location</th><th>Sales</th><th>Sales Total</th><th>Repairs</th><th>Completed</th><th>Purchases</th><th>Purchase Total</th><th>Difference</th></tr></thead>
        <tbody>
        <?php if ($branchSummary) { foreach ($branchSummary as $row) { ?>
          <tr>
            <td><strong><?php echo htmlspecialchars($row['branch']); ?></strong></td>
            <td><?php echo htmlspecialchars($row['location']); ?></td>
            <td><?php echo $row['sales_count']; ?></td>
            <td>BD <?php echo money($row['sales_total']); ?></td>
            <td><?php echo $row['repairs']; ?></td>
            <td><?php echo $row['completed']; ?></td>
            <td><?php echo $row['purchases']; ?></td>
            <td>BD <?php echo money($row['purchase_total']); ?></td>
            <td>BD <?php echo money($row['sales_total'] - $row['purchase_total']); ?></td>
          </tr>
        <?php }} else { ?>
          <tr><td colspan="9">No branches found. Add branches first.</td></tr>
        <?php } ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="table-card" style="margin-bottom:22px;">
    <div class="table-wrap">
      <table>
        <thead><tr><th colspan="6">Recent Sales</th></tr><tr><th>Invoice</th><th>Customer</th><th>Branch</th><th>Total</th><th>Payment</th><th>Date</th></tr></thead>
        <tbody>
        <?php if ($recentSales && $recentSales->num_rows) { while ($row = $recentSales->fetch_assoc()) { ?>
          <tr><td><?php echo htmlspecialchars($row['invoice_no']); ?></td><td><?php echo htmlspecialchars($row['customer_name']); ?></td><td><?php echo htmlspecialchars($row['branch_location']); ?></td><td>BD <?php echo money($row['total_amount']); ?></td><td><?php echo htmlspecialchars($row['payment_status']); ?></td><td><?php echo htmlspecialchars($row['sale_date']); ?></td></tr>
        <?php }} else { ?><tr><td colspan="6">No sales found.</td></tr><?php } ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="table-card">
    <div class="table-wrap">
      <table>
        <thead><tr><th colspan="7">Recent Repairs</th></tr><tr><th>Bill</th><th>Customer</th><th>Branch</th><th>Brand</th><th>Model</th><th>Status</th><th>Date</th></tr></thead>
        <tbody>
        <?php if ($recentRepairs && $recentRepairs->num_rows) { while ($row = $recentRepairs->fetch_assoc()) { ?>
          <tr><td><?php echo htmlspecialchars($row['repair_bill']); ?></td><td><?php echo htmlspecialchars($row['customer_name']); ?></td><td><?php echo htmlspecialchars($row['branch_location']); ?></td><td><?php echo htmlspecialchars($row['brand']); ?></td><td><?php echo htmlspecialchars($row['model']); ?></td><td><?php echo htmlspecialchars($row['status']); ?></td><td><?php echo htmlspecialchars($row['repair_date']); ?></td></tr>
        <?php }} else { ?><tr><td colspan="7">No repairs found.</td></tr><?php } ?>
        </tbody>
      </table>
    </div>
  </div>
</main>
</body>
</html>
