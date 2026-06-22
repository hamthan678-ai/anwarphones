<?php
include "db.php";
require_post();
require_csrf();

try {
    $customer = trim((string)($_POST['customer_name'] ?? ''));
    $brand = trim((string)($_POST['brand'] ?? ''));
    $model = trim((string)($_POST['model'] ?? ''));
    $serialImei = trim((string)($_POST['serial_imei'] ?? ''));
    $complaint = trim((string)($_POST['complaint'] ?? ''));
    $accessories = trim((string)($_POST['accessories_included'] ?? ''));
    $billExecutive = trim((string)($_POST['bill_executive'] ?? ''));
    $branchLocation = isAdmin() ? trim((string)($_POST['branch_location'] ?? '')) : currentBranch();
    $price = max(0, (float)($_POST['price'] ?? 0));
    $signature = validated_signature($_POST['customer_signature'] ?? '');

    if ($customer === '' || $complaint === '' || $billExecutive === '' || $branchLocation === '') {
        throw new RuntimeException('Please complete all required repair fields.');
    }

    $status = 'Pending';
    $repairDate = date('Y-m-d');
    $billCreated = $repairDate;
    $saved = false;

    for ($attempt = 0; $attempt < 3 && !$saved; $attempt++) {
        $nextId = (int)$conn->query("SELECT COALESCE(MAX(id), 0) + 1 next_id FROM repairs")->fetch_assoc()['next_id'];
        $repairBill = 'RO/' . str_pad((string)$nextId, 5, '0', STR_PAD_LEFT);
        try {
            $stmt = $conn->prepare("INSERT INTO repairs
                (repair_bill, customer_name, brand, model, serial_imei, complaint, bill_executive, price,
                 branch_location, accessories_included, customer_signature, status, repair_date, bill_created)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssssssdssssss", $repairBill, $customer, $brand, $model, $serialImei,
                $complaint, $billExecutive, $price, $branchLocation, $accessories, $signature,
                $status, $repairDate, $billCreated);
            $stmt->execute();
            $saved = true;
        } catch (mysqli_sql_exception $exception) {
            if ((int)$exception->getCode() !== 1062 || $attempt === 2) {
                throw $exception;
            }
        }
    }

    redirect('repairs.php');
} catch (Throwable $exception) {
    http_response_code(422);
    exit(e($exception->getMessage()));
}
