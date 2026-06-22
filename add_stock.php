<?php require_once __DIR__ . '/helpers.php'; require_login(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Add Stock Item</title>
  <link rel="stylesheet" href="modules.css" />
</head>
<body>
  <div class="overlay"></div>
  <main class="main-content">
    <div class="page-header">
      <div>
        <h2>Add Stock Item</h2>
        <p>Create a new inventory item</p>
      </div>
      <a href="stock.php" class="btn btn-secondary">Back</a>
    </div>

    <div class="table-card" style="padding:24px;">
      <form method="POST" action="save_stock.php">
        <?php echo csrf_field(); ?>
        <div class="filters-bar">
          <input type="text" name="sku" placeholder="SKU Code" required>
          <input type="text" name="item_name" placeholder="Item Name" required>
          <select name="category" required>
            <option value="">Select Category</option>
            <option>Screens</option>
            <option>Batteries</option>
            <option>Chargers</option>
            <option>Cases</option>
            <option>Phones</option>
            <option>Accessories</option>
            <option>Tools</option>
          </select>
          <input type="number" name="quantity" placeholder="Quantity" min="0" required>
          <input type="number" name="min_level" placeholder="Minimum Level" min="0" required>
          <input type="number" step="0.001" name="unit_price" placeholder="Unit Price" min="0" required>
          <input type="text" name="supplier" placeholder="Supplier">
          <button class="btn btn-primary" type="submit" name="save">Save Item</button>
        </div>
      </form>
    </div>
  </main>
</body>
</html>
