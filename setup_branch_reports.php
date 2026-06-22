<?php
include "db.php";
requireAdmin();

function tableExists($conn, $table) {
    $safe = $conn->real_escape_string($table);
    $result = $conn->query("SHOW TABLES LIKE '$safe'");
    return $result && $result->num_rows > 0;
}

function columnExists($conn, $table, $column) {
    $safeTable = str_replace('`', '', $table);
    $safeColumn = $conn->real_escape_string($column);
    $result = $conn->query("SHOW COLUMNS FROM `$safeTable` LIKE '$safeColumn'");
    return $result && $result->num_rows > 0;
}

$messages = [];

foreach (["sales", "purchases"] as $table) {
    if (!tableExists($conn, $table)) {
        $messages[] = ucfirst($table) . " table not found.";
        continue;
    }

    if (!columnExists($conn, $table, "branch_location")) {
        $afterColumn = $table === "sales" ? "customer_name" : "supplier_name";
        if ($conn->query("ALTER TABLE `$table` ADD branch_location VARCHAR(150) NULL AFTER `$afterColumn`")) {
            $messages[] = ucfirst($table) . " branch field added.";
        } else {
            $messages[] = ucfirst($table) . " error: " . $conn->error;
        }
    } else {
        $messages[] = ucfirst($table) . " branch field already exists.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Branch Reports Setup</title>
  <link rel="stylesheet" href="modules.css">
</head>
<body>
<div class="overlay"></div>
<main class="main-content">
  <div class="page-header">
    <div><h2>Branch Reports Setup</h2><p>Database setup completed</p></div>
  </div>
  <div class="table-card" style="padding:24px;">
    <?php foreach ($messages as $message) { ?>
      <p style="margin-bottom:12px;"><?php echo htmlspecialchars($message); ?></p>
    <?php } ?>
    <a class="btn btn-primary" href="branch_reports.php">Open Branch Reports</a>
  </div>
</main>
</body>
</html>
