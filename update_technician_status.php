<?php
include "db.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}
require_csrf();

$id = positive_id($_POST['id'] ?? null);
$status = trim((string)($_POST['technician_status'] ?? ''));
$validStatuses = ['Active', 'Leave', 'Inactive'];
if (!$id || !in_array($status, $validStatuses, true)) {
    http_response_code(422);
    exit('Invalid technician status.');
}

$stmt = $conn->prepare("UPDATE technicians SET technician_status=? WHERE id=?");
$stmt->bind_param("si", $status, $id);
$stmt->execute();

header("Location: view_technician.php?id=" . $id);
exit;
