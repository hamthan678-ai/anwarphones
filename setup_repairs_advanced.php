<?php
include "db.php";
requireAdmin();

function repairColumnExists($conn, $column) {
    $safe = $conn->real_escape_string($column);
    $result = $conn->query("SHOW COLUMNS FROM repairs LIKE '$safe'");
    return $result && $result->num_rows > 0;
}

$columns = [
    "priority" => "TINYINT(1) NOT NULL DEFAULT 0 AFTER id",
    "customer_mobile" => "VARCHAR(50) NULL AFTER customer_name",
    "customer_mobile_2" => "VARCHAR(50) NULL AFTER customer_mobile",
    "serial_imei" => "VARCHAR(120) NULL AFTER model",
    "agent" => "VARCHAR(120) NULL AFTER complaint",
    "fixed_by" => "VARCHAR(120) NULL AFTER agent",
    "bill_executive" => "VARCHAR(150) NULL AFTER fixed_by",
    "price" => "DECIMAL(10,3) NOT NULL DEFAULT 0.000 AFTER fixed_by",
    "bill_created" => "DATE NULL AFTER repair_date",
    "customer_signature" => "MEDIUMTEXT NULL AFTER accessories_included",
    "agent_enabled" => "TINYINT(1) NOT NULL DEFAULT 0 AFTER agent",
    "send_to_agent" => "TINYINT(1) NOT NULL DEFAULT 0 AFTER agent_enabled",
    "agent_scheduled_at" => "DATETIME NULL AFTER send_to_agent",
    "agent_received" => "TINYINT(1) NOT NULL DEFAULT 0 AFTER agent_scheduled_at",
    "agent_received_at" => "DATETIME NULL AFTER agent_received",
    "old_invoice_no" => "VARCHAR(100) NULL AFTER under_warranty",
    "repair_note" => "TEXT NULL AFTER repair_description",
    "call_back" => "TINYINT(1) NOT NULL DEFAULT 0 AFTER repair_note",
    "call_back_at" => "DATETIME NULL AFTER call_back",
    "pending_device" => "TINYINT(1) NOT NULL DEFAULT 0 AFTER call_back_at",
    "not_answer" => "TINYINT(1) NOT NULL DEFAULT 0 AFTER pending_device",
    "pending_notes" => "TEXT NULL AFTER not_answer",
    "device_in_store" => "TINYINT(1) NOT NULL DEFAULT 0 AFTER pending_notes",
    "device_in_store_at" => "DATETIME NULL AFTER device_in_store"
];

$messages = [];
foreach ($columns as $name => $definition) {
    if (!repairColumnExists($conn, $name)) {
        if ($conn->query("ALTER TABLE repairs ADD `$name` $definition")) {
            $messages[] = "$name added successfully.";
        } else {
            $messages[] = "$name error: " . $conn->error;
        }
    } else {
        $messages[] = "$name already exists.";
    }
}

if (repairColumnExists($conn, "responsible") && repairColumnExists($conn, "fixed_by")) {
    $conn->query("UPDATE repairs SET fixed_by=responsible WHERE (fixed_by IS NULL OR fixed_by='') AND responsible IS NOT NULL");
}

if (repairColumnExists($conn, "bill_created")) {
    $conn->query("UPDATE repairs SET bill_created=repair_date WHERE bill_created IS NULL");
}

$conn->query("UPDATE repairs SET status='Completed' WHERE status='Delivered'");
$conn->query("UPDATE repairs SET status='Pending Device' WHERE status='Call Back'");
$conn->query("UPDATE repairs SET pending_device=1 WHERE call_back=1");
$conn->query("UPDATE repairs SET device_in_store=1 WHERE status='Store Devices'");

$conn->query("CREATE TABLE IF NOT EXISTS repair_parts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    repair_id INT NOT NULL,
    line_type VARCHAR(30) NOT NULL DEFAULT 'Part',
    stock_item_id INT NULL,
    product_name VARCHAR(180) NOT NULL,
    quantity DECIMAL(10,3) NOT NULL DEFAULT 1.000,
    unit_price DECIMAL(10,3) NOT NULL DEFAULT 0.000,
    tax_percent DECIMAL(6,3) NOT NULL DEFAULT 0.000,
    subtotal DECIMAL(10,3) NOT NULL DEFAULT 0.000,
    total DECIMAL(10,3) NOT NULL DEFAULT 0.000,
    unit VARCHAR(30) NOT NULL DEFAULT 'Unit',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_repair_parts_repair (repair_id),
    CONSTRAINT fk_repair_parts_repair FOREIGN KEY (repair_id) REFERENCES repairs(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Repairs Setup</title><link rel="stylesheet" href="modules.css"></head>
<body><div class="overlay"></div><main class="main-content">
  <div class="page-header"><div><h2>Advanced Repairs Setup</h2><p>Database update completed</p></div></div>
  <div class="table-card" style="padding:24px;line-height:2">
    <?php foreach ($messages as $message) { ?><p><?php echo htmlspecialchars($message); ?></p><?php } ?>
    <a href="repairs.php" class="btn btn-primary" style="margin-top:16px">Open Repairs</a>
  </div>
</main></body></html>
