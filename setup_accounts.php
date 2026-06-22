<?php
include "db.php";
requireAdmin();

$conn->query("CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(150) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role VARCHAR(30) NOT NULL DEFAULT 'branch',
    branch_location VARCHAR(150) NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'Active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

function addColumnIfMissing($conn, $column, $definition) {
    $safe = $conn->real_escape_string($column);
    $result = $conn->query("SHOW COLUMNS FROM users LIKE '$safe'");
    if (!$result || $result->num_rows === 0) {
        $conn->query("ALTER TABLE users ADD `$column` $definition");
    }
}

addColumnIfMissing($conn, "full_name", "VARCHAR(150) NOT NULL DEFAULT 'User'");
addColumnIfMissing($conn, "role", "VARCHAR(30) NOT NULL DEFAULT 'branch'");
addColumnIfMissing($conn, "branch_location", "VARCHAR(150) NULL");
addColumnIfMissing($conn, "status", "VARCHAR(20) NOT NULL DEFAULT 'Active'");

$adminEmail = "admin@anwarphones.com";
$adminPassword = password_hash("Admin@123", PASSWORD_DEFAULT);
$stmt = $conn->prepare("SELECT id FROM users WHERE email=?");
$stmt->bind_param("s", $adminEmail);
$stmt->execute();
$adminExists = $stmt->get_result()->num_rows > 0;

if (!$adminExists) {
    $role = "admin";
    $name = "System Admin";
    $status = "Active";
    $branch = null;
    $stmt = $conn->prepare("INSERT INTO users (full_name,email,password,role,branch_location,status) VALUES (?,?,?,?,?,?)");
    $stmt->bind_param("ssssss", $name, $adminEmail, $adminPassword, $role, $branch, $status);
    $stmt->execute();
}

$hamadEmail = "hamadtown@anwarphones.com";
$hamadPassword = password_hash("Hamad@123", PASSWORD_DEFAULT);
$stmt = $conn->prepare("SELECT id FROM users WHERE email=?");
$stmt->bind_param("s", $hamadEmail);
$stmt->execute();
$hamadExists = $stmt->get_result()->num_rows > 0;

if (!$hamadExists) {
    $name = "Hamad Town";
    $role = "branch";
    $branch = "HAMAD TOWN";
    $branchResult = $conn->query("SELECT branch_name, location FROM branches
        WHERE branch_name LIKE '%hamad%' OR location LIKE '%hamad%' LIMIT 1");
    if ($branchResult && $branchResult->num_rows > 0) {
        $branchRow = $branchResult->fetch_assoc();
        $branch = $branchRow["location"] ?: $branchRow["branch_name"];
    }
    $status = "Active";
    $stmt = $conn->prepare("INSERT INTO users (full_name,email,password,role,branch_location,status) VALUES (?,?,?,?,?,?)");
    $stmt->bind_param("ssssss", $name, $hamadEmail, $hamadPassword, $role, $branch, $status);
    $stmt->execute();
}
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Account Setup</title><link rel="stylesheet" href="modules.css"></head>
<body><div class="overlay"></div><main class="main-content">
  <div class="page-header"><div><h2>Account Setup Completed</h2><p>Admin and Hamad Town accounts are ready</p></div></div>
  <div class="table-card" style="padding:24px;line-height:2;">
    <p><strong>Admin:</strong> admin@anwarphones.com / Admin@123</p>
    <p><strong>Hamad Town:</strong> hamadtown@anwarphones.com / Hamad@123</p>
    <p style="margin-top:16px;"><a class="btn btn-primary" href="dashboard.php">Back to Dashboard</a></p>
  </div>
</main></body></html>
