<?php
include "db.php";

if (isset($_POST['update'])) {
    $id = $_POST['id'];
    $sku = $_POST['sku'];
    $itemName = $_POST['item_name'];
    $category = $_POST['category'];
    $quantity = $_POST['quantity'];
    $minLevel = $_POST['min_level'];
    $unitPrice = $_POST['unit_price'];
    $supplier = $_POST['supplier'];

    $sql = "UPDATE stock_items SET
        sku='$sku',
        item_name='$itemName',
        category='$category',
        quantity='$quantity',
        min_level='$minLevel',
        unit_price='$unitPrice',
        supplier='$supplier'
        WHERE id=$id";

    if ($conn->query($sql) === TRUE) {
        echo "<script>alert('Stock item updated successfully'); window.location='stock.php';</script>";
    } else {
        echo "MySQL Error: " . $conn->error;
    }
}
?>

