c<?php
include "db.php";

if (isset($_POST['save'])) {
    $customer = $_POST['customer_name'];
    $phone = $_POST['phone_model'];
    $issue = $_POST['issue_details'];
    $tech = $_POST['technician'];
    $status = $_POST['status'];
    $date = $_POST['repair_date'];

    $sql = "INSERT INTO repairs
    (customer_name, phone_model, issue_details, technician, status, repair_date)
    VALUES
    ('$customer', '$phone', '$issue', '$tech', '$status', '$date')";

    if ($conn->query($sql) === TRUE) {
        echo "<script>
        alert('Repair Added Successfully');
        window.location='view_repairs.php';
        </script>";
    } else {
        echo "MySQL Error: " . $conn->error;
    }
} else {
    header("Location: repair_form.php");
    exit();
}
?>
