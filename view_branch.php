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
  <title>Branch Details</title>
  <link rel="stylesheet" href="modules.css" />
  <style>.profile-photo{width:130px;height:130px;border-radius:18px;object-fit:cover;background:rgba(255,255,255,.15);margin-bottom:18px;}</style>
</head>
<body>
  <div class="overlay"></div>
  <main class="main-content">
    <div class="page-header">
      <div>
        <h2><?php echo htmlspecialchars($branch['branch_name']); ?></h2>
        <p>Branch details and location</p>
      </div>
      <div class="header-actions">
        <a href="edit_branch.php?id=<?php echo $branch['id']; ?>" class="btn btn-primary">Edit</a>
        <a href="branches.php" class="btn btn-secondary">Back</a>
      </div>
    </div>

    <div class="table-card" style="padding:24px;">
      <?php if (!empty($branch['branch_photo'])) { ?>
        <img class="profile-photo" src="<?php echo htmlspecialchars($branch['branch_photo']); ?>" alt="Branch Photo">
      <?php } ?>
      <table>
        <tr><th>Branch Code</th><td><?php echo htmlspecialchars($branch['branch_code']); ?></td></tr>
        <tr><th>Branch Name</th><td><?php echo htmlspecialchars($branch['branch_name']); ?></td></tr>
        <tr><th>Phone</th><td><?php echo htmlspecialchars($branch['phone']); ?></td></tr>
        <tr><th>Email</th><td><?php echo htmlspecialchars($branch['email']); ?></td></tr>
        <tr><th>Manager</th><td><?php echo htmlspecialchars($branch['manager_name']); ?></td></tr>
        <tr><th>Address</th><td><?php echo htmlspecialchars($branch['address']); ?></td></tr>
        <tr><th>Location</th><td><?php echo htmlspecialchars($branch['location']); ?></td></tr>
        <tr><th>Status</th><td><?php echo htmlspecialchars($branch['status']); ?></td></tr>
        <tr><th>Notes</th><td><?php echo htmlspecialchars($branch['notes']); ?></td></tr>
      </table>
    </div>
  </main>
</body>
</html>
