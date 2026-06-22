<?php
include "db.php";

$search = $_GET['search'] ?? '';
$category = $_GET['category'] ?? '';
$status = $_GET['status'] ?? '';

$where = [];

if ($search !== '') {
    $safeSearch = $conn->real_escape_string($search);
    $where[] = "(sku LIKE '%$safeSearch%' OR item_name LIKE '%$safeSearch%' OR category LIKE '%$safeSearch%')";
}

if ($category !== '') {
    $safeCategory = $conn->real_escape_string($category);
    $where[] = "category = '$safeCategory'";
}

if ($status === 'In Stock') {
    $where[] = "quantity > min_level";
} elseif ($status === 'Low Stock') {
    $where[] = "quantity > 0 AND quantity <= min_level";
} elseif ($status === 'Out of Stock') {
    $where[] = "quantity = 0";
}

$whereSql = count($where) ? "WHERE " . implode(" AND ", $where) : "";

$items = $conn->query("SELECT * FROM stock_items $whereSql ORDER BY id DESC");
$totalItems = $conn->query("SELECT COUNT(*) AS total FROM stock_items")->fetch_assoc()['total'];
$inStock = $conn->query("SELECT COUNT(*) AS total FROM stock_items WHERE quantity > min_level")->fetch_assoc()['total'];
$lowStock = $conn->query("SELECT COUNT(*) AS total FROM stock_items WHERE quantity > 0 AND quantity <= min_level")->fetch_assoc()['total'];
$stockValue = $conn->query("SELECT SUM(quantity * unit_price) AS total FROM stock_items")->fetch_assoc()['total'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Stock - ANWAR AL BHARAIN PHONES</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="modules.css" />
</head>
<body>
  <div class="overlay"></div>

  <header class="navbar">
    <div class="nav-left">
      <img src="anwartech log.png" alt="Logo" class="nav-logo" />
      <div class="nav-brand">
        <h1>ANWAR AL BHARAIN PHONES</h1>
        <span>Stock Module</span>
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
        <h2>Stock & Inventory</h2>
        <p>Track spare parts, accessories and phone stock levels</p>
      </div>
      <div class="header-actions">
        <a href="add_stock.php" class="btn btn-primary">+ Add Item</a>
      </div>
    </div>

    <div class="stats-row">
      <div class="stat-box blue">
        <div class="label">Total Items</div>
        <div class="value"><?php echo $totalItems; ?></div>
      </div>
      <div class="stat-box green">
        <div class="label">In Stock</div>
        <div class="value"><?php echo $inStock; ?></div>
      </div>
      <div class="stat-box red">
        <div class="label">Low Stock</div>
        <div class="value"><?php echo $lowStock; ?></div>
      </div>
      <div class="stat-box orange">
        <div class="label">Stock Value</div>
        <div class="value">BD <?php echo number_format($stockValue, 3); ?></div>
      </div>
    </div>

    <form class="filters-bar" method="GET">
      <input type="text" name="search" placeholder="Search item name, SKU, category..." value="<?php echo htmlspecialchars($search); ?>" />
      <select name="category">
        <option value="">All Categories</option>
        <?php
        $categories = ["Screens", "Batteries", "Chargers", "Cases", "Phones", "Accessories", "Tools"];
        foreach ($categories as $cat) {
            $selected = $category === $cat ? "selected" : "";
            echo "<option value='$cat' $selected>$cat</option>";
        }
        ?>
      </select>
      <select name="status">
        <option value="">All Status</option>
        <option value="In Stock" <?php if ($status === "In Stock") echo "selected"; ?>>In Stock</option>
        <option value="Low Stock" <?php if ($status === "Low Stock") echo "selected"; ?>>Low Stock</option>
        <option value="Out of Stock" <?php if ($status === "Out of Stock") echo "selected"; ?>>Out of Stock</option>
      </select>
      <button class="btn btn-secondary" type="submit">Filter</button>
    </form>

    <div class="table-card">
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>SKU</th>
              <th>Item Name</th>
              <th>Category</th>
              <th>Quantity</th>
              <th>Min Level</th>
              <th>Unit Price</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($items && $items->num_rows > 0) { ?>
              <?php while ($row = $items->fetch_assoc()) { ?>
                <?php
                if ((int)$row['quantity'] === 0) {
                    $label = "Out of Stock";
                    $class = "badge-low";
                } elseif ((int)$row['quantity'] <= (int)$row['min_level']) {
                    $label = "Low Stock";
                    $class = "badge-low";
                } else {
                    $label = "In Stock";
                    $class = "badge-ok";
                }
                ?>
                <tr>
                  <td><strong><?php echo htmlspecialchars($row['sku']); ?></strong></td>
                  <td><?php echo htmlspecialchars($row['item_name']); ?></td>
                  <td><?php echo htmlspecialchars($row['category']); ?></td>
                  <td><?php echo $row['quantity']; ?></td>
                  <td><?php echo $row['min_level']; ?></td>
                  <td>BD <?php echo number_format($row['unit_price'], 3); ?></td>
                  <td><span class="badge <?php echo $class; ?>"><?php echo $label; ?></span></td>
                  <td>
                    <a class="action-btn" href="edit_stock.php?id=<?php echo $row['id']; ?>">Edit</a>
                    <form method="POST" action="delete_stock.php" style="display:inline" onsubmit="return confirm('Delete this item?')"><?php echo csrf_field(); ?><input type="hidden" name="id" value="<?php echo (int)$row['id']; ?>"><button class="action-btn" type="submit">Delete</button></form>
                  </td>
                </tr>
              <?php } ?>
            <?php } else { ?>
              <tr>
                <td colspan="8">No stock items found.</td>
              </tr>
            <?php } ?>
          </tbody>
        </table>
      </div>
    </div>
  </main>

  <footer class="footer">© 2026 Anwar Al Bharain Phones. All rights reserved.</footer>
</body>
</html>
