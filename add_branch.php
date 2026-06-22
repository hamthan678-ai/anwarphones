<?php require_once __DIR__ . '/helpers.php'; require_login(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>New Branch</title>
  <link rel="stylesheet" href="modules.css" />
</head>
<body>
  <div class="overlay"></div>
  <main class="main-content">
    <div class="page-header">
      <div>
        <h2>New Branch</h2>
        <p>Add shop branch details</p>
      </div>
      <a href="branches.php" class="btn btn-secondary">Back</a>
    </div>

    <div class="table-card" style="padding:24px;">
      <form method="POST" action="save_branch.php" enctype="multipart/form-data">
        <?php echo csrf_field(); ?>
        <div class="filters-bar">
          <input type="file" name="branch_photo" accept="image/*">
          <input type="text" name="branch_code" placeholder="Branch Code, example BR-001" required>
          <input type="text" name="branch_name" placeholder="Branch Name" required>
          <input type="text" name="phone" placeholder="Phone">
          <input type="email" name="email" placeholder="Email">
          <input type="text" name="manager_name" placeholder="Manager Name">
          <input type="text" name="address" placeholder="Address">
          <input type="text" name="location" placeholder="Location, example Tubli / Manama">
          <select name="status">
            <option>Active</option>
            <option>Inactive</option>
          </select>
          <input type="text" name="notes" placeholder="Notes">
          <button class="btn btn-primary" type="submit" name="save">Save Branch</button>
        </div>
      </form>
    </div>
  </main>
</body>
</html>
