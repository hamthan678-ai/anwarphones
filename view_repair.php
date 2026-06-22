<?php
include "db.php";

if(isset($_POST['save']))
{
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

    if($conn->query($sql) === TRUE)
    {
        echo "<script>
        alert('Repair Added Successfully');
        window.location='view_repairs.php';
        </script>";
    }
    else
    {
        echo "MySQL Error: " . $conn->error;
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Add Repair</title>
</head>
<body>

<h2>Add Repair</h2>

<form method="POST" action="">
    <label>Customer Name</label><br>
    <input type="text" name="customer_name" required><br><br>

    <label>Phone Model</label><br>
    <input type="text" name="phone_model" required><br><br>

    <label>Issue Details</label><br>
    <textarea name="issue_details" required></textarea><br><br>

    <label>Technician</label><br>
    <input type="text" name="technician" required><br><br>

    <label>Status</label><br>
    <select name="status" required>
        <option value="Pending">Pending</option>
        <option value="In Progress">In Progress</option>
        <option value="Completed">Completed</option>
    </select><br><br>

    <label>Repair Date</label><br>
    <input type="date" name="repair_date" required><br><br>

    <button type="submit" name="save">Save Repair</button>
</form>

</body>
</html>
