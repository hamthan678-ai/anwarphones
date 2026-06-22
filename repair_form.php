<?php require_once __DIR__ . '/helpers.php'; require_login(); ?>
<!DOCTYPE html>
<html>
<head>
<title>Add Repair</title>
</head>
<body>

<h2>Add New Repair</h2>

<form action="add_repair.php" method="POST">

Customer Name:
<input type="text" name="customer_name" required>
<br><br>

Phone Model:
<input type="text" name="phone_model" required>
<br><br>

Issue:
<input type="text" name="issue_details" required>
<br><br>

Technician:
<input type="text" name="technician">
<br><br>

Status:
<select name="status">
<option>Pending</option>
<option>In Progress</option>
<option>Completed</option>
</select>

<br><br>

Date:
<input type="date" name="repair_date">

<br><br>

<button type="submit" name="save">
Save Repair
</button>

</form>

</body>
</html>
