<?php
include "db.php";

$result = $conn->query("SELECT * FROM repairs");
?>

<!DOCTYPE html>
<html>
<head>
<title>Repairs List</title>
</head>
<body>

<h2>Repair List</h2>

<table border="1" cellpadding="10">

<tr>
<th>ID</th>
<th>Customer</th>
<th>Phone</th>
<th>Issue</th>
<th>Technician</th>
<th>Status</th>
<th>Date</th>
</tr>

<?php while($row = $result->fetch_assoc()) { ?>

<tr>
<td><?php echo $row['id']; ?></td>
<td><?php echo $row['customer_name']; ?></td>
<td><?php echo $row['phone_model']; ?></td>
<td><?php echo $row['issue_details']; ?></td>
<td><?php echo $row['technician']; ?></td>
<td><?php echo $row['status']; ?></td>
<td><?php echo $row['repair_date']; ?></td>
</tr>

<?php } ?>

</table>

</body>
</html>