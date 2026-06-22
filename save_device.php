<?php
include "db.php";
require_post();
require_csrf();

try {
    $photo = upload_image('device_photo');
    $device = trim((string)($_POST['device_name'] ?? ''));
    $brand = trim((string)($_POST['brand'] ?? ''));
    $model = trim((string)($_POST['model'] ?? ''));
    $imei = trim((string)($_POST['imei_number'] ?? ''));
    $serial = trim((string)($_POST['serial_number'] ?? ''));
    $customer = trim((string)($_POST['customer_name'] ?? ''));
    $mobile = trim((string)($_POST['mobile_number'] ?? ''));
    $condition = trim((string)($_POST['device_condition'] ?? ''));
    $status = trim((string)($_POST['status'] ?? 'Active'));
    $warranty = trim((string)($_POST['warranty_status'] ?? 'No Warranty'));
    $purchaseDate = ($_POST['purchase_date'] ?? '') !== '' ? (string)$_POST['purchase_date'] : null;
    $notes = trim((string)($_POST['notes'] ?? ''));
    if ($device === '' || $brand === '' || $model === '') {
        throw new RuntimeException('Please enter valid device details.');
    }
    $stmt = $conn->prepare("INSERT INTO devices
        (device_photo, device_name, brand, model, imei_number, serial_number, customer_name, mobile_number,
         device_condition, status, warranty_status, purchase_date, notes)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssssssssssss", $photo, $device, $brand, $model, $imei, $serial, $customer, $mobile, $condition, $status, $warranty, $purchaseDate, $notes);
    $stmt->execute();
    redirect('devices.php');
} catch (Throwable $exception) {
    http_response_code(422);
    exit(e($exception->getMessage()));
}
