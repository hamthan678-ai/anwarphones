<?php
include "db.php";

if (isset($_POST['save'])) {
    $stmt = $conn->prepare("INSERT INTO purchases
        (purchase_no, supplier_name, branch_location, item_details, quantity, total_amount, payment_status, purchase_date, notes)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssidsss", $_POST['purchase_no'], $_POST['supplier_name'], $_POST['branch_location'],
        $_POST['item_details'], $_POST['quantity'], $_POST['total_amount'], $_POST['payment_status'],
        $_POST['purchase_date'], $_POST['notes']);
    $stmt->execute();
    header("Location: purchases.php");
    exit();
}

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $conn->query("DELETE FROM purchases WHERE id=$id");
    header("Location: purchases.php");
    exit();
}

$branches = $conn->query("SELECT branch_name, location FROM branches WHERE status='Active' ORDER BY branch_name");
$purchases = $conn->query("SELECT * FROM purchases ORDER BY id DESC");
$totalPurchases = $conn->query("SELECT COUNT(*) total FROM purchases")->fetch_assoc()['total'];
$purchaseValue = $conn->query("SELECT COALESCE(SUM(total_amount),0) total FROM purchases")->fetch_assoc()['total'];
$unpaid = $conn->query("SELECT COALESCE(SUM(total_amount),0) total FROM purchases WHERE payment_status='Unpaid'")->fetch_assoc()['total'];
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Purchases</title><link rel="stylesheet" href="modules.css"></head>
<body>
<div class="overlay"></div>
<header class="navbar">
  <div class="nav-left"><img src="anwartech log.png" alt="Logo" class="nav-logo"><div class="nav-brand"><h1>ANWAR AL BHARAIN PHONES</h1><span>Purchases Module</span></div></div>
  <div class="nav-right"><a href="dashboard.php" class="back-btn">Dashboard</a><form method="POST" action="logout.php"><?php echo csrf_field(); ?><button class="logout-btn" type="submit">Logout</button></form></div>
</header>
<main class="main-content">
  <div class="page-header"><div><h2>Purchases</h2><p>Track supplier purchases by branch</p></div></div>
  <div class="stats-row">
    <div class="stat-box blue"><div class="label">Total Purchases</div><div class="value"><?php echo $totalPurchases; ?></div></div>
    <div class="stat-box green"><div class="label">Purchase Value</div><div class="value">BD <?php echo number_format($purchaseValue,3); ?></div></div>
    <div class="stat-box red"><div class="label">Unpaid</div><div class="value">BD <?php echo number_format($unpaid,3); ?></div></div>
  </div>
  <div class="table-card" style="padding:24px;margin-bottom:22px;">
    <form method="POST"><div class="filters-bar">
      <input type="text" name="purchase_no" placeholder="Purchase No" required>
      <input type="text" name="supplier_name" placeholder="Supplier Name" required>
      <select name="branch_location" required><option value="">Select Branch</option>
        <?php while ($branchRow = $branches->fetch_assoc()) { $value = $branchRow['location'] ?: $branchRow['branch_name']; ?>
          <option value="<?php echo htmlspecialchars($value); ?>"><?php echo htmlspecialchars($branchRow['branch_name']); ?></option>
        <?php } ?>
      </select>
      <input type="text" name="item_details" placeholder="Item Details" required>
      <input type="number" name="quantity" placeholder="Quantity" min="1" required>
      <input type="number" step="0.001" name="total_amount" placeholder="Total Amount" required>
      <select name="payment_status"><option>Paid</option><option>Unpaid</option><option>Partial</option></select>
      <input type="date" name="purchase_date" value="<?php echo date('Y-m-d'); ?>" required>
      <input type="text" name="notes" placeholder="Notes">
      <button class="btn btn-primary" name="save">Save Purchase</button>
    </div></form>
  </div>
  <div class="table-card"><div class="table-wrap"><table>
    <thead><tr><th>No</th><th>Supplier</th><th>Branch</th><th>Items</th><th>Qty</th><th>Total</th><th>Payment</th><th>Date</th><th>Action</th></tr></thead>
    <tbody>
    <?php if ($purchases && $purchases->num_rows) { while ($row = $purchases->fetch_assoc()) { ?>
      <tr>
        <td><?php echo htmlspecialchars($row['purchase_no']); ?></td>
        <td><?php echo htmlspecialchars($row['supplier_name']); ?></td>
        <td><?php echo htmlspecialchars($row['branch_location']); ?></td>
        <td><?php echo htmlspecialchars($row['item_details']); ?></td>
        <td><?php echo (int)$row['quantity']; ?></td>
        <td>BD <?php echo number_format($row['total_amount'],3); ?></td>
        <td><?php echo htmlspecialchars($row['payment_status']); ?></td>
        <td><?php echo htmlspecialchars($row['purchase_date']); ?></td>
        <td><a class="action-btn" onclick="return confirm('Delete purchase?')" href="purchases.php?delete=<?php echo $row['id']; ?>">Delete</a></td>
      </tr>
    <?php }} else { ?><tr><td colspan="9">No purchases found.</td></tr><?php } ?>
    </tbody>
  </table></div></div>
</main>
</body>
</html>
