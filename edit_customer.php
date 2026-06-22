<?php
include "db.php";

$id = positive_id($_GET['id'] ?? null);
$stmt = $conn->prepare("SELECT * FROM customers WHERE id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$customer = $stmt->get_result()->fetch_assoc();
if (!$customer) {
    http_response_code(404);
    exit('Customer not found');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Edit Customer</title>
  <link rel="stylesheet" href="modules.css" />
</head>
<body>
  <div class="overlay"></div>
  <main class="main-content">
    <div class="page-header">
      <div>
        <h2>Edit Customer</h2>
        <p>Update customer information</p>
      </div>
      <a href="customers.php" class="btn btn-secondary">Back</a>
    </div>

    <div class="table-card" style="padding:24px;">
      <form method="POST" action="update_customer.php" enctype="multipart/form-data">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="id" value="<?php echo $customer['id']; ?>">
        <input type="hidden" name="old_photo" value="<?php echo htmlspecialchars($customer['customer_photo']); ?>">
        <div class="filters-bar">
          <input type="file" name="customer_photo" accept="image/*">
          <input type="text" name="customer_name" value="<?php echo htmlspecialchars($customer['customer_name']); ?>" required>
          <input type="text" name="mobile_number" value="<?php echo htmlspecialchars($customer['mobile_number']); ?>" required>
          <input type="email" name="email" value="<?php echo htmlspecialchars($customer['email']); ?>">
          <input type="text" name="company_address" value="<?php echo htmlspecialchars($customer['company_address']); ?>">
          <input type="text" name="cpr_number" value="<?php echo htmlspecialchars($customer['cpr_number']); ?>">
          <select name="tag" required>
            <option <?php if ($customer['tag'] === "Regular") echo "selected"; ?>>Regular</option>
            <option <?php if ($customer['tag'] === "VIP") echo "selected"; ?>>VIP</option>
            <option <?php if ($customer['tag'] === "Company") echo "selected"; ?>>Company</option>
            <option <?php if ($customer['tag'] === "Repair") echo "selected"; ?>>Repair</option>
          </select>
          <input type="text" name="notes" value="<?php echo htmlspecialchars($customer['notes']); ?>">
          <button class="btn btn-primary" type="submit" name="update">Update Customer</button>
        </div>
      </form>
    </div>
  </main>
</body>
</html>
