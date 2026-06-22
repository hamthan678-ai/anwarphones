<?php
include "db.php";

$id = (int)($_GET['id'] ?? 0);
$stmt = $conn->prepare("SELECT * FROM sales WHERE id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$sale = $stmt->get_result()->fetch_assoc();
if (!$sale) {
    exit("Sale not found.");
}
$branches = $conn->query("SELECT branch_name, location FROM branches WHERE status='Active' ORDER BY branch_name");
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Edit Sale</title><link rel="stylesheet" href="modules.css"></head>
<body>
<div class="overlay"></div>
<main class="main-content">
  <div class="page-header"><div><h2>Edit Sale</h2><p>Update invoice and branch details</p></div><a href="sales.php" class="btn btn-secondary">Back</a></div>
  <div class="table-card" style="padding:24px;">
    <form method="POST" action="update_sale.php"><div class="filters-bar">
      <input type="hidden" name="id" value="<?php echo $sale['id']; ?>">
      <input type="text" name="invoice_no" value="<?php echo htmlspecialchars($sale['invoice_no']); ?>" required>
      <input type="text" name="customer_name" value="<?php echo htmlspecialchars($sale['customer_name']); ?>" required>
      <select name="branch_location" required><option value="">Select Branch</option>
        <?php while ($row = $branches->fetch_assoc()) { $value = $row['location'] ?: $row['branch_name']; ?>
          <option value="<?php echo htmlspecialchars($value); ?>" <?php if (($sale['branch_location'] ?? '') === $value) echo "selected"; ?>><?php echo htmlspecialchars($row['branch_name']); ?></option>
        <?php } ?>
      </select>
      <input type="text" name="item_details" value="<?php echo htmlspecialchars($sale['item_details']); ?>" required>
      <input type="number" step="0.001" name="total_amount" value="<?php echo htmlspecialchars($sale['total_amount']); ?>" min="0" required>
      <select name="payment_status" required>
        <?php foreach (["Paid","Unpaid","Partial"] as $status) { ?>
          <option <?php if ($sale['payment_status'] === $status) echo "selected"; ?>><?php echo $status; ?></option>
        <?php } ?>
      </select>
      <input type="text" name="sold_by" value="<?php echo htmlspecialchars($sale['sold_by']); ?>" required>
      <input type="date" name="sale_date" value="<?php echo htmlspecialchars($sale['sale_date']); ?>" required>
      <button class="btn btn-primary" type="submit" name="update">Update Sale</button>
    </div></form>
  </div>
</main>
</body>
</html>
