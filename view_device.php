<?php
include "db.php";

$id = positive_id($_GET['id'] ?? null);
$result = $conn->query("SELECT * FROM devices WHERE id=$id");
$device = $result->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Device Details</title>
  <link rel="stylesheet" href="modules.css" />
  <style>
    .profile-photo { width: 130px; height: 130px; border-radius: 18px; object-fit: cover; background: rgba(255,255,255,0.15); margin-bottom: 18px; }
  </style>
</head>
<body>
  <div class="overlay"></div>
  <main class="main-content">
    <div class="page-header">
      <div>
        <h2><?php echo htmlspecialchars($device['device_name']); ?></h2>
        <p>Device details and owner information</p>
      </div>
      <div class="header-actions">
        <a href="edit_device.php?id=<?php echo $device['id']; ?>" class="btn btn-primary">Edit</a>
        <a href="devices.php" class="btn btn-secondary">Back</a>
      </div>
    </div>

    <div class="table-card" style="padding:24px;">
      <?php if (!empty($device['device_photo'])) { ?>
        <img class="profile-photo" src="<?php echo htmlspecialchars($device['device_photo']); ?>" alt="Device Photo">
      <?php } ?>
      <table>
        <tr><th>Device Name</th><td><?php echo htmlspecialchars($device['device_name']); ?></td></tr>
        <tr><th>Brand</th><td><?php echo htmlspecialchars($device['brand']); ?></td></tr>
        <tr><th>Model</th><td><?php echo htmlspecialchars($device['model']); ?></td></tr>
        <tr><th>IMEI Number</th><td><?php echo htmlspecialchars($device['imei_number']); ?></td></tr>
        <tr><th>Serial Number</th><td><?php echo htmlspecialchars($device['serial_number']); ?></td></tr>
        <tr><th>Customer Name</th><td><?php echo htmlspecialchars($device['customer_name']); ?></td></tr>
        <tr><th>Mobile Number</th><td><?php echo htmlspecialchars($device['mobile_number']); ?></td></tr>
        <tr><th>Condition</th><td><?php echo htmlspecialchars($device['device_condition']); ?></td></tr>
        <tr><th>Status</th><td><?php echo htmlspecialchars($device['status']); ?></td></tr>
        <tr><th>Warranty</th><td><?php echo htmlspecialchars($device['warranty_status']); ?></td></tr>
        <tr><th>Purchase Date</th><td><?php echo htmlspecialchars($device['purchase_date']); ?></td></tr>
        <tr><th>Notes</th><td><?php echo htmlspecialchars($device['notes']); ?></td></tr>
      </table>
    </div>
  </main>
</body>
</html>
