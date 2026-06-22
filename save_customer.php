<?php
include "db.php";
require_post();
require_csrf();

try {
    $photoPath = upload_image('customer_photo');
    $name = trim((string)($_POST['customer_name'] ?? ''));
    $mobile = trim((string)($_POST['mobile_number'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $address = trim((string)($_POST['company_address'] ?? ''));
    $cpr = trim((string)($_POST['cpr_number'] ?? ''));
    $tag = (string)($_POST['tag'] ?? 'Regular');
    $notes = trim((string)($_POST['notes'] ?? ''));
    if ($name === '' || $mobile === '' || !in_array($tag, ['Regular', 'VIP', 'Company', 'Repair'], true)) {
        throw new RuntimeException('Please enter valid customer details.');
    }
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('Please enter a valid email address.');
    }

    $stmt = $conn->prepare("INSERT INTO customers
        (customer_photo, customer_name, mobile_number, email, company_address, cpr_number, tag, notes)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssssss", $photoPath, $name, $mobile, $email, $address, $cpr, $tag, $notes);
    $stmt->execute();
    redirect('customers.php');
} catch (Throwable $exception) {
    http_response_code(422);
    exit(e($exception->getMessage()));
}
