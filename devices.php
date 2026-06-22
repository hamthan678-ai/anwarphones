<?php
include "db.php";

$search = $_GET['search'] ?? '';
$status = $_GET['status'] ?? '';

$where = [];

if ($search !== '') {
    $safeSearch = $conn->real_escape_string($search);
    $where[] = "(device_name LIKE '%$safeSearch%' OR brand LIKE '%$safeSearch%' OR model LIKE '%$safeSearch%' OR imei_number LIKE '%$safeSearch%' OR customer_name LIKE '%$safeSearch%')";
}

if ($status !== '') {
    $safeStatus = $conn->real_escape_string($status);
    $where[] = "status = '$safeStatus'";
}

$whereSql = count($where) ? "WHERE " . implode(" AND ", $where) : "";

$devices = $conn->query("SELECT * FROM devices $whereSql ORDER BY id DESC");
$totalDevices = $conn->query("SELECT COUNT(*) AS total FROM devices")->fetch_assoc()['total'];
$activeDevices = $conn->query("SELECT COUNT(*) AS total FROM devices WHERE status='Active'")->fetch_assoc()['total'];
$repairDevices = $conn->query("SELECT COUNT(*) AS total FROM devices WHERE status='Under Repair'")->fetch_assoc()['total'];
$warrantyDevices = $conn->query("SELECT COUNT(*) AS total FROM devices WHERE warranty_status='Under Warranty'")->fetch_assoc()['total'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Devices - ANWAR AL BHARAIN PHONES</title>
  <link rel="stylesheet" href="modules.css" />
  <style>
    .device-photo { width: 46px; height: 46px; border-radius: 10px; object-fit: cover; background: rgba(255,255,255,0.15); }
  </style>
</head>
<body>
  <div class="overlay"></div>
  <header class="navbar">
    <div class="nav-left">
      <img src="anwartech log.png" alt="Logo" class="nav-logo" />
      <div class="nav-brand">
        <h1>ANWAR AL BHARAIN PHONES</h1>
        <span>Devices Module</span>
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
        <h2>Devices</h2>
        <p>Manage phone models, IMEI, serial numbers, owners and warranty status</p>
      </div>
      <div class="header-actions">
        <a href="add_device.php" class="btn btn-primary">+ New Device</a>
      </div>
    </div>

    <div class="stats-row">
      <div class="stat-box blue"><div class="label">Total Devices</div><div class="value"><?php echo $totalDevices; ?></div></div>
      <div class="stat-box green"><div class="label">Active</div><div class="value"><?php echo $activeDevices; ?></div></div>
      <div class="stat-box orange"><div class="label">Under Repair</div><div class="value"><?php echo $repairDevices; ?></div></div>
      <div class="stat-box red"><div class="label">Warranty</div><div class="value"><?php echo $warrantyDevices; ?></div></div>
    </div>

    <form class="filters-bar" method="GET">
      <input type="text" name="search" placeholder="Search device, brand, model, IMEI, customer..." value="<?php echo htmlspecialchars($search); ?>">
      <select name="status">
        <option value="">All Status</option>
        <option value="Active" <?php if ($status === "Active") echo "selected"; ?>>Active</option>
        <option value="Under Repair" <?php if ($status === "Under Repair") echo "selected"; ?>>Under Repair</option>
        <option value="Returned" <?php if ($status === "Returned") echo "selected"; ?>>Returned</option>
        <option value="Sold" <?php if ($status === "Sold") echo "selected"; ?>>Sold</option>
      </select>
      <button class="btn btn-secondary" type="submit">Filter</button>
    </form>

    <div class="table-card">
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Photo</th>
              <th>Device</th>
              <th>Brand</th>
              <th>Model</th>
              <th>IMEI</th>
              <th>Customer</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($devices && $devices->num_rows > 0) { ?>
              <?php while ($row = $devices->fetch_assoc()) { ?>
                <?php $badge = $row['status'] === 'Active' ? 'badge-ok' : 'badge-pending'; ?>
                <tr>
                  <td>
                    <?php if (!empty($row['device_photo'])) { ?>
                      <img class="device-photo" src="<?php echo htmlspecialchars($row['device_photo']); ?>" alt="Device">
                    <?php } else { ?>
                      <div class="device-photo"></div>
                    <?php } ?>
                  </td>
                  <td><strong><?php echo htmlspecialchars($row['device_name']); ?></strong></td>
                  <td><?php echo htmlspecialchars($row['brand']); ?></td>
                  <td><?php echo htmlspecialchars($row['model']); ?></td>
                  <td><?php echo htmlspecialchars($row['imei_number']); ?></td>
                  <td><?php echo htmlspecialchars($row['customer_name']); ?></td>
                  <td><span class="badge <?php echo $badge; ?>"><?php echo htmlspecialchars($row['status']); ?></span></td>
                  <td>
                    <a class="action-btn" href="view_device.php?id=<?php echo $row['id']; ?>">View</a>
                    <a class="action-btn" href="edit_device.php?id=<?php echo $row['id']; ?>">Edit</a>
                    <form method="POST" action="delete_device.php" style="display:inline" onsubmit="return confirm('Delete this device?')"><?php echo csrf_field(); ?><input type="hidden" name="id" value="<?php echo (int)$row['id']; ?>"><button class="action-btn" type="submit">Delete</button></form>
                  </td>
                </tr>
              <?php } ?>
            <?php } else { ?>
              <tr><td colspan="8">No devices found.</td></tr>
            <?php } ?>
          </tbody>
        </table>
      </div>
    </div>
  </main>
</body>
</html>
