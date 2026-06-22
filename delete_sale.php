<?php
include "db.php";
require_post();
require_csrf();
$id = positive_id($_POST['id'] ?? null);
$stmt = $conn->prepare("DELETE FROM sales WHERE id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
redirect('sales.php');
