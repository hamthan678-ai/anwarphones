<?php
include "db.php";
include "auth.php";
requireAdmin();

$message = "";

if (isset($_POST["save_user"])) {
    $name = trim($_POST["full_name"]);
    $email = trim($_POST["email"]);
    $password = password_hash($_POST["password"], PASSWORD_DEFAULT);
    $role = $_POST["role"] === "admin" ? "admin" : "branch";
    $branch = $role === "branch" ? trim($_POST["branch_location"]) : "";
    $status = "Active";

    $stmt = $conn->prepare("INSERT INTO users (full_name,email,password,role,branch_location,status) VALUES (?,?,?,?,?,?)");
    $stmt->bind_param("ssssss", $name, $email, $password, $role, $branch, $status);
    $message = $stmt->execute() ? "Account created successfully." : "Error: " . $stmt->error;
}

if (isset($_GET["toggle"])) {
    $id = (int)$_GET["toggle"];
    if ($id !== (int)$_SESSION["user_id"]) {
        $conn->query("UPDATE users SET status=IF(status='Active','Inactive','Active') WHERE id=$id");
    }
    header("Location: users.php");
    exit();
}

$branches = $conn->query("SELECT branch_name, location FROM branches WHERE status='Active' ORDER BY branch_name");
$users = $conn->query("SELECT * FROM users ORDER BY role, full_name");
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>User Accounts</title><link rel="stylesheet" href="modules.css"></head>
<body><div class="overlay"></div>
<header class="navbar">
  <div class="nav-left"><img src="anwartech log.png" alt="Logo" class="nav-logo"><div class="nav-brand"><h1>ANWAR AL BHARAIN PHONES</h1><span>User Accounts</span></div></div>
  <div class="nav-right"><a href="dashboard.php" class="back-btn">Dashboard</a><form method="POST" action="logout.php"><?php echo csrf_field(); ?><button class="logout-btn" type="submit">Logout</button></form></div>
</header>
<main class="main-content">
  <div class="page-header"><div><h2>Admin & Branch Accounts</h2><p>Create a separate login for every branch</p></div></div>
  <?php if ($message) { ?><div class="table-card" style="padding:14px;margin-bottom:20px;"><?php echo htmlspecialchars($message); ?></div><?php } ?>
  <div class="table-card" style="padding:24px;margin-bottom:22px;">
    <form method="POST"><div class="filters-bar">
      <input name="full_name" placeholder="Account Name" required>
      <input type="email" name="email" placeholder="Login Email" required>
      <input type="password" name="password" placeholder="Password" minlength="6" required>
      <select name="role" id="role" onchange="document.getElementById('branch').disabled=this.value==='admin'">
        <option value="branch">Branch Account</option><option value="admin">Admin Account</option>
      </select>
      <select name="branch_location" id="branch" required><option value="">Select Branch</option>
        <?php while ($row = $branches->fetch_assoc()) { $value = $row["location"] ?: $row["branch_name"]; ?>
          <option value="<?php echo htmlspecialchars($value); ?>"><?php echo htmlspecialchars($row["branch_name"]); ?></option>
        <?php } ?>
      </select>
      <button class="btn btn-primary" name="save_user">Create Account</button>
    </div></form>
  </div>
  <div class="table-card"><div class="table-wrap"><table>
    <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Branch</th><th>Status</th><th>Action</th></tr></thead>
    <tbody><?php while ($row = $users->fetch_assoc()) { ?>
      <tr>
        <td><?php echo htmlspecialchars($row["full_name"]); ?></td>
        <td><?php echo htmlspecialchars($row["email"]); ?></td>
        <td><?php echo htmlspecialchars(ucfirst($row["role"])); ?></td>
        <td><?php echo htmlspecialchars($row["branch_location"] ?: "All Branches"); ?></td>
        <td><?php echo htmlspecialchars($row["status"]); ?></td>
        <td><a class="action-btn" href="users.php?toggle=<?php echo $row["id"]; ?>"><?php echo $row["status"] === "Active" ? "Disable" : "Enable"; ?></a></td>
      </tr>
    <?php } ?></tbody>
  </table></div></div>
</main></body></html>
