<?php
include "db.php";
requireAdmin();

$columns = [
    "branch_location" => "VARCHAR(150) NULL AFTER company",
    "skills" => "TEXT NULL AFTER job_title",
    "technician_status" => "VARCHAR(30) NOT NULL DEFAULT 'Active' AFTER skills"
];

$messages = [];
foreach ($columns as $name => $definition) {
    $safe = $conn->real_escape_string($name);
    $result = $conn->query("SHOW COLUMNS FROM technicians LIKE '$safe'");
    if ($result && $result->num_rows > 0) {
        $messages[] = "$name already exists.";
    } elseif ($conn->query("ALTER TABLE technicians ADD `$name` $definition")) {
        $messages[] = "$name added successfully.";
    }
}
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Technician Setup</title><link rel="stylesheet" href="modules.css"></head>
<body><div class="overlay"></div><main class="main-content"><div class="page-header"><div><h2>Technician Setup</h2><p>Database update completed</p></div></div>
<div class="table-card" style="padding:24px;line-height:2"><?php foreach ($messages as $message) { ?><p><?php echo e($message); ?></p><?php } ?><a href="technicians.php" class="btn btn-primary">Open Technicians</a></div>
</main></body></html>
