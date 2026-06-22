<?php
include "db.php";

$search = $_GET['search'] ?? '';
$tag = $_GET['tag'] ?? '';

$where = [];

if ($search !== '') {
    $safeSearch = $conn->real_escape_string($search);
    $where[] = "(customer_name LIKE '%$safeSearch%' OR mobile_number LIKE '%$safeSearch%' OR email LIKE '%$safeSearch%' OR cpr_number LIKE '%$safeSearch%' OR tag LIKE '%$safeSearch%')";
}

if ($tag !== '') {
    $safeTag = $conn->real_escape_string($tag);
    $where[] = "tag = '$safeTag'";
}

$whereSql = count($where) ? "WHERE " . implode(" AND ", $where) : "";

$customers = $conn->query("SELECT * FROM customers $whereSql ORDER BY id DESC");
$totalCustomers = $conn->query("SELECT COUNT(*) AS total FROM customers")->fetch_assoc()['total'];
$vipCustomers = $conn->query("SELECT COUNT(*) AS total FROM customers WHERE tag='VIP'")->fetch_assoc()['total'];
$companyCustomers = $conn->query("SELECT COUNT(*) AS total FROM customers WHERE tag='Company'")->fetch_assoc()['total'];
$repairCustomers = $conn->query("SELECT COUNT(*) AS total FROM customers WHERE tag='Repair'")->fetch_assoc()['total'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Customers - ANWAR AL BHARAIN PHONES</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="modules.css" />
  <style>
    .customer-photo { width: 44px; height: 44px; border-radius: 50%; object-fit: cover; background: rgba(255,255,255,0.15); }
  </style>
</head>
<body>
  <div class="overlay"></div>

  <header class="navbar">
    <div class="nav-left">
      <img src="anwartech log.png" alt="Logo" class="nav-logo" />
      <div class="nav-brand">
        <h1>ANWAR AL BHARAIN PHONES</h1>
        <span>Customers Module</span>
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
        <h2>Customers</h2>
        <p>Manage customer photo, contacts, CPR, tags and notes</p>
      </div>
      <div class="header-actions">
        <a href="add_customer.php" class="btn btn-primary">+ New Customer</a>
      </div>
    </div>

    <div class="stats-row">
      <div class="stat-box blue"><div class="label">Total Customers</div><div class="value"><?php echo $totalCustomers; ?></div></div>
      <div class="stat-box orange"><div class="label">VIP</div><div class="value"><?php echo $vipCustomers; ?></div></div>
      <div class="stat-box green"><div class="label">Company</div><div class="value"><?php echo $companyCustomers; ?></div></div>
      <div class="stat-box red"><div class="label">Repair</div><div class="value"><?php echo $repairCustomers; ?></div></div>
    </div>

    <form class="filters-bar" method="GET">
      <input type="text" name="search" placeholder="Search name, mobile, email, CPR, tag..." value="<?php echo htmlspecialchars($search); ?>" />
      <select name="tag">
        <option value="">All Tags</option>
        <option value="Regular" <?php if ($tag === "Regular") echo "selected"; ?>>Regular</option>
        <option value="VIP" <?php if ($tag === "VIP") echo "selected"; ?>>VIP</option>
        <option value="Company" <?php if ($tag === "Company") echo "selected"; ?>>Company</option>
        <option value="Repair" <?php if ($tag === "Repair") echo "selected"; ?>>Repair</option>
      </select>
      <button class="btn btn-secondary" type="submit">Filter</button>
    </form>

    <div class="table-card">
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Photo</th>
              <th>Name</th>
              <th>Mobile</th>
              <th>Email</th>
              <th>CPR</th>
              <th>Tag</th>
              <th>Company Address</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($customers && $customers->num_rows > 0) { ?>
              <?php while ($row = $customers->fetch_assoc()) { ?>
                <tr>
                  <td>
                    <?php if (!empty($row['customer_photo'])) { ?>
                      <img class="customer-photo" src="<?php echo htmlspecialchars($row['customer_photo']); ?>" alt="Customer">
                    <?php } else { ?>
                      <div class="customer-photo"></div>
                    <?php } ?>
                  </td>
                  <td><strong><?php echo htmlspecialchars($row['customer_name']); ?></strong></td>
                  <td><?php echo htmlspecialchars($row['mobile_number']); ?></td>
                  <td><?php echo htmlspecialchars($row['email']); ?></td>
                  <td><?php echo htmlspecialchars($row['cpr_number']); ?></td>
                  <td><span class="badge badge-progress"><?php echo htmlspecialchars($row['tag']); ?></span></td>
                  <td><?php echo htmlspecialchars($row['company_address']); ?></td>
                  <td>
                    <a class="action-btn" href="view_customer.php?id=<?php echo $row['id']; ?>">View</a>
                    <a class="action-btn" href="edit_customer.php?id=<?php echo $row['id']; ?>">Edit</a>
                    <form method="POST" action="delete_customer.php" style="display:inline" onsubmit="return confirm('Delete this customer?')">
                      <?php echo csrf_field(); ?><input type="hidden" name="id" value="<?php echo (int)$row['id']; ?>">
                      <button class="action-btn" type="submit">Delete</button>
                    </form>
                  </td>
                </tr>
              <?php } ?>
            <?php } else { ?>
              <tr><td colspan="8">No customers found.</td></tr>
            <?php } ?>
          </tbody>
        </table>
      </div>
    </div>
  </main>

  <footer class="footer">© 2026 Anwar Al Bharain Phones. All rights reserved.</footer>
</body>
</html>
