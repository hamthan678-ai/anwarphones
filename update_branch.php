<?php
include "db.php";

if (isset($_POST['update'])) {
    $id = $_POST['id'];
    $photoPath = $_POST['old_photo'];

    if (!empty($_FILES['branch_photo']['name'])) {
        if (!is_dir("uploads")) {
            mkdir("uploads", 0777, true);
        }

        $fileName = time() . "_" . basename($_FILES['branch_photo']['name']);
        $targetPath = "uploads/" . $fileName;

        if (move_uploaded_file($_FILES['branch_photo']['tmp_name'], $targetPath)) {
            $photoPath = $targetPath;
        }
    }

    $branchCode = $_POST['branch_code'];
    $branchName = $_POST['branch_name'];
    $phone = $_POST['phone'];
    $email = $_POST['email'];
    $managerName = $_POST['manager_name'];
    $address = $_POST['address'];
    $location = $_POST['location'];
    $status = $_POST['status'];
    $notes = $_POST['notes'];

    $sql = "UPDATE branches SET
        branch_photo='$photoPath',
        branch_code='$branchCode',
        branch_name='$branchName',
        phone='$phone',
        email='$email',
        manager_name='$managerName',
        address='$address',
        location='$location',
        status='$status',
        notes='$notes'
        WHERE id=$id";

    if ($conn->query($sql) === TRUE) {
        echo "<script>alert('Branch updated successfully'); window.location='branches.php';</script>";
    } else {
        echo "MySQL Error: " . $conn->error;
    }
}
?>

