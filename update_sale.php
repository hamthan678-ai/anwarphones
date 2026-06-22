<?php
include "db.php";

if (isset($_POST['update'])) {
    $id = (int)$_POST['id'];
    $stmt = $conn->prepare("UPDATE sales SET invoice_no=?, customer_name=?, branch_location=?,
        item_details=?, total_amount=?, payment_status=?, sold_by=?, sale_date=? WHERE id=?");
    $stmt->bind_param(
        "ssssdsssi",
        $_POST['invoice_no'],
        $_POST['customer_name'],
        $_POST['branch_location'],
        $_POST['item_details'],
        $_POST['total_amount'],
        $_POST['payment_status'],
        $_POST['sold_by'],
        $_POST['sale_date'],
        $id
    );
    if ($stmt->execute()) {
        header("Location: sales.php");
        exit();
    }
    echo "MySQL Error: " . htmlspecialchars($stmt->error);
}
?>
