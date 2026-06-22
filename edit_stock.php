<?php
include "db.php";

$id = positive_id($_GET['id'] ?? null);
$result = $conn->query("SELECT * FROM stock_items WHERE id=$id");
$item = $result->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Edit Stock Item</title>
  <link rel="stylesheet" href="modules.css" />
</head>
<body>
  <div class="overlay"></div>
  <main class="main-content">
    <div class="page-header">
      <div>
        <h2>Edit Stock Item</h2>
        <p>Update inventory details</p>
      </div>
      <a href="stock.php" class="btn btn-secondary">Back</a>
    </div>

    <div class="table-card" style="padding:24px;">
      <form method="POST" action="update_stock.php">
        <input type="hidden" name="id" value="<?php echo $item['id']; ?>">
        <div class="filters-bar">
          <input type="text" name="sku" value="<?php echo htmlspecialchars($item['sku']); ?>" required>
          <input type="text" name="item_name" value="<?php echo htmlspecialchars($item['item_name']); ?>" required>
          <select name="category" required>
            <?php
            $categories = ["Screens", "Batteries", "Chargers", "Cases", "Phones", "Accessories", "Tools"];
            foreach ($categories as $cat) {
                $selected = $item['category'] === $cat ? "selected" : "";
                echo "<option $selected>$cat</option>";
            }
            ?>
          </select>
          <input type="number" name="quantity" value="<?php echo $item['quantity']; ?>" min="0" required>
          <input type="number" name="min_level" value="<?php echo $item['min_level']; ?>" min="0" required>
          <input type="number" step="0.001" name="unit_price" value="<?php echo $item['unit_price']; ?>" min="0" required>
          <input type="text" name="supplier" value="<?php echo htmlspecialchars($item['supplier']); ?>">
          <button class="btn btn-primary" type="submit" name="update">Update Item</button>
        </div>
      </form>
    </div>
  </main>
</body>
</html>
