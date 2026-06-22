<?php
include "db.php";
require_post();
require_csrf();

$sku = trim((string)($_POST['sku'] ?? ''));
$itemName = trim((string)($_POST['item_name'] ?? ''));
$category = trim((string)($_POST['category'] ?? ''));
$quantity = max(0, (int)($_POST['quantity'] ?? 0));
$minLevel = max(0, (int)($_POST['min_level'] ?? 0));
$unitPrice = max(0, (float)($_POST['unit_price'] ?? 0));
$supplier = trim((string)($_POST['supplier'] ?? ''));
if ($sku === '' || $itemName === '' || $category === '') {
    http_response_code(422);
    exit('Please enter valid stock details.');
}

$stmt = $conn->prepare("INSERT INTO stock_items
    (sku, item_name, category, quantity, min_level, unit_price, supplier)
    VALUES (?, ?, ?, ?, ?, ?, ?)");
$stmt->bind_param("sssiids", $sku, $itemName, $category, $quantity, $minLevel, $unitPrice, $supplier);
$stmt->execute();
redirect('stock.php');
