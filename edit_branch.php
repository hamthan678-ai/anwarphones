<?php
include "db.php";

$id = positive_id($_GET['id'] ?? null);
$result = $conn->query("SELECT * FROM branches WHERE id=$id");
$branch = $result->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Edit Branch</title>
  <link rel="stylesheet" href="modules.css" />
</head>
<body>
  <div class="overlay"></div>
  <main class="main-content">
    <div class="page-header">
      <div>
        <h2>Edit Branch</h2>
        <p>Update branch details</p>
      </div>
      <a href="branches.php" class="btn btn-secondary">Back</a>
    </div>

    <div class="table-card" style="padding:24px;">
      <form method="POST" action="update_branch.php" enctype="multipart/form-data">
        <input type="hidden" name="id" value="<?php echo $branch['id']; ?>">
        <input type="hidden" name="old_photo" value="<?php echo htmlspecialchars($branch['branch_photo']); ?>">
        <div class="filters-bar">
          <input type="file" name="branch_photo" accept="image/*">
          <input type="text" name="branch_code" value="<?php echo htmlspecialchars($branch['branch_code']); ?>" required>
          <input type="text" name="branch_name" value="<?php echo htmlspecialchars($branch['branch_name']); ?>" required>
          <input type="text" name="phone" value="<?php echo htmlspecialchars($branch['phone']); ?>">
          <input type="email" name="email" value="<?php echo htmlspecialchars($branch['email']); ?>">
          <input type="text" name="manager_name" value="<?php echo htmlspecialchars($branch['manager_name']); ?>">
          <input type="text" name="address" value="<?php echo htmlspecialchars($branch['address']); ?>">
          <input type="text" name="location" value="<?php echo htmlspecialchars($branch['location']); ?>">
          <select name="status">
            <option <?php if ($branch['status'] === "Active") echo "selected"; ?>>Active</option>
            <option <?php if ($branch['status'] === "Inactive") echo "selected"; ?>>Inactive</option>
          </select>
          <input type="text" name="notes" value="<?php echo htmlspecialchars($branch['notes']); ?>">
          <button class="btn btn-primary" type="submit" name="update">Update Branch</button>
        </div>
      </form>
    </div>
  </main>
</body>
</html>
