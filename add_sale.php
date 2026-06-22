<?php
include "db.php";
$branches = $conn->query("SELECT branch_name, location FROM branches WHERE status='Active' ORDER BY branch_name");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>New Sale</title>
  <link rel="stylesheet" href="modules.css">
</head>
<body>
<div class="overlay"></div>
<main class="main-content">
  <div class="page-header"><div><h2>New Sale</h2><p>Create a customer invoice</p></div><a href="sales.php" class="btn btn-secondary">Back</a></div>
  <div class="table-card" style="padding:24px;">
    <form method="POST" action="save_sale.php"><div class="filters-bar">
      <input type="text" name="invoice_no" placeholder="Invoice No, example INV-2201" required>
      <input type="text" name="customer_name" placeholder="Customer Name" required>
      <select name="branch_location" required>
        <option value="">Select Branch</option>
        <?php while ($row = $branches->fetch_assoc()) { $value = $row['location'] ?: $row['branch_name']; ?>
          <option value="<?php echo htmlspecialchars($value); ?>"><?php echo htmlspecialchars($row['branch_name']); ?></option>
        <?php } ?>
      </select>
      <input type="text" name="item_details" placeholder="Items, example Charger + Cable" required>
      <input type="number" step="0.001" name="total_amount" placeholder="Total Amount" min="0" required>
      <select name="payment_status" required><option>Paid</option><option>Unpaid</option><option>Partial</option></select>
      <input type="text" name="sold_by" placeholder="Sold By" required>
      <input type="date" name="sale_date" value="<?php echo date('Y-m-d'); ?>" required>
      <button class="btn btn-primary" type="submit" name="save">Save Sale</button>
    </div></form>
  </div>
</main>
</body>
</html>
