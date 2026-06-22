<?php require_once __DIR__ . '/helpers.php'; require_login(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>New Customer</title>
  <link rel="stylesheet" href="modules.css" />
</head>
<body>
  <div class="overlay"></div>
  <main class="main-content">
    <div class="page-header">
      <div>
        <h2>New Customer</h2>
        <p>Add customer photo, contact details, CPR and notes</p>
      </div>
      <a href="customers.php" class="btn btn-secondary">Back</a>
    </div>

    <div class="table-card" style="padding:24px;">
      <form method="POST" action="save_customer.php" enctype="multipart/form-data">
        <?php echo csrf_field(); ?>
        <div class="filters-bar">
          <input type="file" name="customer_photo" accept="image/*">
          <input type="text" name="customer_name" placeholder="Customer Name" required>
          <input type="text" name="mobile_number" placeholder="Mobile Number" required>
          <input type="email" name="email" placeholder="Email Address">
          <input type="text" name="company_address" placeholder="Company Address">
          <input type="text" name="cpr_number" placeholder="CPR Number">
          <select name="tag" required>
            <option>Regular</option>
            <option>VIP</option>
            <option>Company</option>
            <option>Repair</option>
          </select>
          <input type="text" name="notes" placeholder="Notes">
          <button class="btn btn-primary" type="submit" name="save">Save Customer</button>
        </div>
      </form>
    </div>
  </main>
</body>
</html>
