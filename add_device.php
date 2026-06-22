<?php require_once __DIR__ . '/helpers.php'; require_login(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>New Device</title>
  <link rel="stylesheet" href="modules.css" />
</head>
<body>
  <div class="overlay"></div>
  <main class="main-content">
    <div class="page-header">
      <div>
        <h2>New Device</h2>
        <p>Add phone/device details</p>
      </div>
      <a href="devices.php" class="btn btn-secondary">Back</a>
    </div>

    <div class="table-card" style="padding:24px;">
      <form method="POST" action="save_device.php" enctype="multipart/form-data">
        <?php echo csrf_field(); ?>
        <div class="filters-bar">
          <input type="file" name="device_photo" accept="image/*">
          <input type="text" name="device_name" placeholder="Device Name" required>
          <input type="text" name="brand" placeholder="Brand" required>
          <input type="text" name="model" placeholder="Model" required>
          <input type="text" name="imei_number" placeholder="IMEI Number">
          <input type="text" name="serial_number" placeholder="Serial Number">
          <input type="text" name="customer_name" placeholder="Customer Name">
          <input type="text" name="mobile_number" placeholder="Mobile Number">
          <select name="device_condition">
            <option>New</option>
            <option>Good</option>
            <option>Damaged</option>
            <option>Water Damage</option>
            <option>Dead</option>
          </select>
          <select name="status">
            <option>Active</option>
            <option>Under Repair</option>
            <option>Returned</option>
            <option>Sold</option>
          </select>
          <select name="warranty_status">
            <option>No Warranty</option>
            <option>Under Warranty</option>
            <option>Expired</option>
          </select>
          <input type="date" name="purchase_date">
          <input type="text" name="notes" placeholder="Notes">
          <button class="btn btn-primary" type="submit" name="save">Save Device</button>
        </div>
      </form>
    </div>
  </main>
</body>
</html>
