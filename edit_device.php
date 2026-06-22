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
  <title>Edit Device</title>
  <link rel="stylesheet" href="modules.css" />
</head>
<body>
  <div class="overlay"></div>
  <main class="main-content">
    <div class="page-header">
      <div>
        <h2>Edit Device</h2>
        <p>Update device details</p>
      </div>
      <a href="devices.php" class="btn btn-secondary">Back</a>
    </div>

    <div class="table-card" style="padding:24px;">
      <form method="POST" action="update_device.php" enctype="multipart/form-data">
        <input type="hidden" name="id" value="<?php echo $device['id']; ?>">
        <input type="hidden" name="old_photo" value="<?php echo htmlspecialchars($device['device_photo']); ?>">
        <div class="filters-bar">
          <input type="file" name="device_photo" accept="image/*">
          <input type="text" name="device_name" value="<?php echo htmlspecialchars($device['device_name']); ?>" required>
          <input type="text" name="brand" value="<?php echo htmlspecialchars($device['brand']); ?>" required>
          <input type="text" name="model" value="<?php echo htmlspecialchars($device['model']); ?>" required>
          <input type="text" name="imei_number" value="<?php echo htmlspecialchars($device['imei_number']); ?>">
          <input type="text" name="serial_number" value="<?php echo htmlspecialchars($device['serial_number']); ?>">
          <input type="text" name="customer_name" value="<?php echo htmlspecialchars($device['customer_name']); ?>">
          <input type="text" name="mobile_number" value="<?php echo htmlspecialchars($device['mobile_number']); ?>">
          <select name="device_condition">
            <option <?php if ($device['device_condition'] === "New") echo "selected"; ?>>New</option>
            <option <?php if ($device['device_condition'] === "Good") echo "selected"; ?>>Good</option>
            <option <?php if ($device['device_condition'] === "Damaged") echo "selected"; ?>>Damaged</option>
            <option <?php if ($device['device_condition'] === "Water Damage") echo "selected"; ?>>Water Damage</option>
            <option <?php if ($device['device_condition'] === "Dead") echo "selected"; ?>>Dead</option>
          </select>
          <select name="status">
            <option <?php if ($device['status'] === "Active") echo "selected"; ?>>Active</option>
            <option <?php if ($device['status'] === "Under Repair") echo "selected"; ?>>Under Repair</option>
            <option <?php if ($device['status'] === "Returned") echo "selected"; ?>>Returned</option>
            <option <?php if ($device['status'] === "Sold") echo "selected"; ?>>Sold</option>
          </select>
          <select name="warranty_status">
            <option <?php if ($device['warranty_status'] === "No Warranty") echo "selected"; ?>>No Warranty</option>
            <option <?php if ($device['warranty_status'] === "Under Warranty") echo "selected"; ?>>Under Warranty</option>
            <option <?php if ($device['warranty_status'] === "Expired") echo "selected"; ?>>Expired</option>
          </select>
          <input type="date" name="purchase_date" value="<?php echo $device['purchase_date']; ?>">
          <input type="text" name="notes" value="<?php echo htmlspecialchars($device['notes']); ?>">
          <button class="btn btn-primary" type="submit" name="update">Update Device</button>
        </div>
      </form>
    </div>
  </main>
</body>
</html>
