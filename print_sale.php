<?php
include "db.php";

$id = positive_id($_GET['id'] ?? null);
$result = $conn->query("SELECT * FROM sales WHERE id=$id");
$sale = $result->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Invoice <?php echo htmlspecialchars($sale['invoice_no']); ?></title>
  <style>
    body { font-family: Arial, sans-serif; margin: 40px; color: #111; }
    .invoice { max-width: 760px; margin: auto; border: 1px solid #ddd; padding: 28px; }
    .top { display: flex; justify-content: space-between; border-bottom: 2px solid #111; padding-bottom: 16px; }
    h1 { margin: 0; font-size: 24px; }
    table { width: 100%; border-collapse: collapse; margin-top: 24px; }
    th, td { border: 1px solid #ddd; padding: 12px; text-align: left; }
    .total { text-align: right; font-size: 20px; font-weight: bold; margin-top: 20px; }
    .actions { margin: 20px auto; max-width: 760px; text-align: right; }
    button { padding: 10px 18px; cursor: pointer; }
    @media print { .actions { display: none; } }
  </style>
</head>
<body>
  <div class="actions">
    <button onclick="window.print()">Print Invoice</button>
  </div>
  <div class="invoice">
    <div class="top">
      <div>
        <h1>ANWAR AL BHARAIN PHONES</h1>
        <p>Sales Invoice</p>
      </div>
      <div>
        <strong><?php echo htmlspecialchars($sale['invoice_no']); ?></strong><br>
        <?php echo date("d M Y", strtotime($sale['sale_date'])); ?>
      </div>
    </div>

    <p><strong>Customer:</strong> <?php echo htmlspecialchars($sale['customer_name']); ?></p>
    <p><strong>Sold By:</strong> <?php echo htmlspecialchars($sale['sold_by']); ?></p>
    <p><strong>Payment:</strong> <?php echo htmlspecialchars($sale['payment_status']); ?></p>

    <table>
      <tr>
        <th>Items</th>
        <th>Total</th>
      </tr>
      <tr>
        <td><?php echo htmlspecialchars($sale['item_details']); ?></td>
        <td>BD <?php echo number_format($sale['total_amount'], 3); ?></td>
      </tr>
    </table>

    <div class="total">Total: BD <?php echo number_format($sale['total_amount'], 3); ?></div>
  </div>
</body>
</html>
