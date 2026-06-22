<?php
include "db.php";
require_post();
require_csrf();
$id = positive_id($_POST['id'] ?? null);
$branch = currentBranch();
if (isAdmin()) {
    $stmt = $conn->prepare("DELETE FROM repairs WHERE id=?");
    $stmt->bind_param("i", $id);
} else {
    $stmt = $conn->prepare("DELETE FROM repairs WHERE id=? AND branch_location=?");
    $stmt->bind_param("is", $id, $branch);
}
$stmt->execute();
redirect('repairs.php');
