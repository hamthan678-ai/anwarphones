<?php
include "db.php";
require_post();
require_csrf();

try {
    $photo = upload_image('branch_photo');
    $code = trim((string)($_POST['branch_code'] ?? ''));
    $name = trim((string)($_POST['branch_name'] ?? ''));
    $phone = trim((string)($_POST['phone'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $manager = trim((string)($_POST['manager_name'] ?? ''));
    $address = trim((string)($_POST['address'] ?? ''));
    $location = trim((string)($_POST['location'] ?? ''));
    $status = (string)($_POST['status'] ?? 'Active');
    $notes = trim((string)($_POST['notes'] ?? ''));
    if ($code === '' || $name === '' || !in_array($status, ['Active', 'Inactive'], true)) {
        throw new RuntimeException('Please enter valid branch details.');
    }
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('Please enter a valid email address.');
    }
    $stmt = $conn->prepare("INSERT INTO branches
        (branch_photo, branch_code, branch_name, phone, email, manager_name, address, location, status, notes)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssssssss", $photo, $code, $name, $phone, $email, $manager, $address, $location, $status, $notes);
    $stmt->execute();
    redirect('branches.php');
} catch (Throwable $exception) {
    http_response_code(422);
    exit(e($exception->getMessage()));
}
