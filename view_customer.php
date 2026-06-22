<?php
include "db.php";

$id = positive_id($_GET['id'] ?? null);
$result = $conn->query("SELECT * FROM customers WHERE id=$id");
$customer = $result->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Customer Details</title>
  <link rel="stylesheet" href="modules.css" />
  <style>
    .profile-photo { width: 110px; height: 110px; border-radius: 18px; object-fit: cover; background: rgba(255,255,255,0.15); margin-bottom: 16px; }
  </style>
</head>
<body>
  <div class="overlay"></div>
  <main class="main-content">
    <div class="page-header">
      <div>
        <h2><?php echo htmlspecialchars($customer['customer_name']); ?></h2>
        <p>Customer profile and contact details</p>
      </div>
      <a href="customers.php" class="btn btn-secondary">Back</a>
    </div>

    <div class="table-card" style="padding:24px;">
      <?php if (!empty($customer['customer_photo'])) { ?>
        <img class="profile-photo" src="<?php echo htmlspecialchars($customer['customer_photo']); ?>" alt="Customer Photo">
      <?php } ?>
      <table>
        <tr><th>Name</th><td><?php echo htmlspecialchars($customer['customer_name']); ?></td></tr>
        <tr><th>Mobile Number</th><td><?php echo htmlspecialchars($customer['mobile_number']); ?></td></tr>
        <tr><th>Email</th><td><?php echo htmlspecialchars($customer['email']); ?></td></tr>
        <tr><th>Company Address</th><td><?php echo htmlspecialchars($customer['company_address']); ?></td></tr>
        <tr><th>CPR Number</th><td><?php echo htmlspecialchars($customer['cpr_number']); ?></td></tr>
        <tr><th>Tag</th><td><?php echo htmlspecialchars($customer['tag']); ?></td></tr>
        <tr><th>Notes</th><td><?php echo htmlspecialchars($customer['notes']); ?></td></tr>
      </table>
    </div>
  </main>
</body>
</html>
