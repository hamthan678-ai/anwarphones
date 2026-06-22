<?php
include "db.php";
require_post();
require_csrf();

header('Content-Type: application/json; charset=utf-8');

$id = positive_id($_POST['id'] ?? null);
$branch = currentBranch();

if (isAdmin()) {
    $stmt = $conn->prepare("UPDATE repairs SET priority=IF(priority=1,0,1) WHERE id=?");
    $stmt->bind_param("i", $id);
} else {
    $stmt = $conn->prepare("UPDATE repairs SET priority=IF(priority=1,0,1) WHERE id=? AND branch_location=?");
    $stmt->bind_param("is", $id, $branch);
}
$stmt->execute();

if ($stmt->affected_rows < 1) {
    http_response_code(404);
    echo json_encode(['ok' => false, 'message' => 'Repair not found']);
    exit;
}

$stmt = $conn->prepare("SELECT priority FROM repairs WHERE id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();

echo json_encode(['ok' => true, 'priority' => (int)$row['priority']]);
