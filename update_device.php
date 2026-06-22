<?php
include "db.php";

if (isset($_POST['update'])) {
    $id = $_POST['id'];
    $photoPath = $_POST['old_photo'];

    if (!empty($_FILES['device_photo']['name'])) {
        if (!is_dir("uploads")) {
            mkdir("uploads", 0777, true);
        }

        $fileName = time() . "_" . basename($_FILES['device_photo']['name']);
        $targetPath = "uploads/" . $fileName;

        if (move_uploaded_file($_FILES['device_photo']['tmp_name'], $targetPath)) {
            $photoPath = $targetPath;
        }
    }

    $deviceName = $_POST['device_name'];
    $brand = $_POST['brand'];
    $model = $_POST['model'];
    $imeiNumber = $_POST['imei_number'];
    $serialNumber = $_POST['serial_number'];
    $customerName = $_POST['customer_name'];
    $mobileNumber = $_POST['mobile_number'];
    $deviceCondition = $_POST['device_condition'];
    $status = $_POST['status'];
    $warrantyStatus = $_POST['warranty_status'];
    $purchaseDate = $_POST['purchase_date'];
    $notes = $_POST['notes'];

    $sql = "UPDATE devices SET
        device_photo='$photoPath',
        device_name='$deviceName',
        brand='$brand',
        model='$model',
        imei_number='$imeiNumber',
        serial_number='$serialNumber',
        customer_name='$customerName',
        mobile_number='$mobileNumber',
        device_condition='$deviceCondition',
        status='$status',
        warranty_status='$warrantyStatus',
        purchase_date='$purchaseDate',
        notes='$notes'
        WHERE id=$id";

    if ($conn->query($sql) === TRUE) {
        echo "<script>alert('Device updated successfully'); window.location='devices.php';</script>";
    } else {
        echo "MySQL Error: " . $conn->error;
    }
}
?>

