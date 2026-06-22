<?php
include "db.php";

if (isset($_POST['save'])) {
    $shopName = $_POST['shop_name'];
    $phone = $_POST['phone'];
    $email = $_POST['email'];
    $address = $_POST['address'];
    $currency = $_POST['currency'];
    $tax = $_POST['tax_percent'];
    $invoicePrefix = $_POST['invoice_prefix'];
    $repairPrefix = $_POST['repair_prefix'];
    $notes = $_POST['notes'];
    $conn->query("UPDATE system_settings SET shop_name='$shopName', phone='$phone', email='$email', address='$address', currency='$currency', tax_percent='$tax', invoice_prefix='$invoicePrefix', repair_prefix='$repairPrefix', notes='$notes' WHERE id=1");
    header("Location: settings.php");
    exit();
}

$result = $conn->query("SELECT * FROM system_settings WHERE id=1");
$settings = $result->fetch_assoc();
?>
<!DOCTYPE html>
<html>
<head><title>Settings</title><link rel="stylesheet" href="modules.css"></head>
<body>
<div class="overlay"></div>
<header class="navbar">
  <div class="nav-left"><img src="anwartech log.png" class="nav-logo"><div class="nav-brand"><h1>ANWAR AL BHARAIN PHONES</h1><span>Settings Module</span></div></div>
  <div class="nav-right"><a href="dashboard.php" class="back-btn">Dashboard</a><form method="POST" action="logout.php"><?php echo csrf_field(); ?><button class="logout-btn" type="submit">Logout</button></form></div>
</header>
<main class="main-content">
  <div class="page-header"><div><h2>Settings</h2><p>Configure shop information, invoice prefixes and tax</p></div></div>
  <div class="table-card" style="padding:24px;">
    <form method="POST">
      <div class="filters-bar">
        <input name="shop_name" value="<?php echo htmlspecialchars($settings['shop_name']); ?>" placeholder="Shop Name" required>
        <input name="phone" value="<?php echo htmlspecialchars($settings['phone']); ?>" placeholder="Phone">
        <input type="email" name="email" value="<?php echo htmlspecialchars($settings['email']); ?>" placeholder="Email">
        <input name="address" value="<?php echo htmlspecialchars($settings['address']); ?>" placeholder="Address">
        <input name="currency" value="<?php echo htmlspecialchars($settings['currency']); ?>" placeholder="Currency">
        <input type="number" step="0.01" name="tax_percent" value="<?php echo htmlspecialchars($settings['tax_percent']); ?>" placeholder="Tax Percent">
        <input name="invoice_prefix" value="<?php echo htmlspecialchars($settings['invoice_prefix']); ?>" placeholder="Invoice Prefix">
        <input name="repair_prefix" value="<?php echo htmlspecialchars($settings['repair_prefix']); ?>" placeholder="Repair Prefix">
        <input name="notes" value="<?php echo htmlspecialchars($settings['notes']); ?>" placeholder="Notes">
        <button class="btn btn-primary" name="save">Save Settings</button>
      </div>
    </form>
  </div>
</main>
</body>
</html>
