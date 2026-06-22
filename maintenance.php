<?php
include "db.php";

if (isset($_POST['save'])) {
    $taskNo = $_POST['task_no'];
    $title = $_POST['title'];
    $deviceName = $_POST['device_name'];
    $assignedTo = $_POST['assigned_to'];
    $priority = $_POST['priority'];
    $status = $_POST['status'];
    $dueDate = $_POST['due_date'];
    $notes = $_POST['notes'];
    $conn->query("INSERT INTO maintenance_tasks (task_no, title, device_name, assigned_to, priority, status, due_date, notes)
    VALUES ('$taskNo', '$title', '$deviceName', '$assignedTo', '$priority', '$status', '$dueDate', '$notes')");
    header("Location: maintenance.php");
    exit();
}

if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $conn->query("DELETE FROM maintenance_tasks WHERE id=$id");
    header("Location: maintenance.php");
    exit();
}

$tasks = $conn->query("SELECT * FROM maintenance_tasks ORDER BY id DESC");
$total = $conn->query("SELECT COUNT(*) AS total FROM maintenance_tasks")->fetch_assoc()['total'];
$pending = $conn->query("SELECT COUNT(*) AS total FROM maintenance_tasks WHERE status='Pending'")->fetch_assoc()['total'];
$done = $conn->query("SELECT COUNT(*) AS total FROM maintenance_tasks WHERE status='Completed'")->fetch_assoc()['total'];
?>
<!DOCTYPE html>
<html>
<head><title>Maintenance</title><link rel="stylesheet" href="modules.css"></head>
<body>
<div class="overlay"></div>
<header class="navbar">
  <div class="nav-left"><img src="anwartech log.png" class="nav-logo"><div class="nav-brand"><h1>ANWAR AL BHARAIN PHONES</h1><span>Maintenance Module</span></div></div>
  <div class="nav-right"><a href="dashboard.php" class="back-btn">Dashboard</a><form method="POST" action="logout.php"><?php echo csrf_field(); ?><button class="logout-btn" type="submit">Logout</button></form></div>
</header>
<main class="main-content">
  <div class="page-header"><div><h2>Maintenance</h2><p>Preventive maintenance tasks and service follow-ups</p></div></div>
  <div class="stats-row">
    <div class="stat-box blue"><div class="label">Total Tasks</div><div class="value"><?php echo $total; ?></div></div>
    <div class="stat-box orange"><div class="label">Pending</div><div class="value"><?php echo $pending; ?></div></div>
    <div class="stat-box green"><div class="label">Completed</div><div class="value"><?php echo $done; ?></div></div>
  </div>
  <div class="table-card" style="padding:24px;margin-bottom:22px;">
    <form method="POST"><div class="filters-bar">
      <input name="task_no" placeholder="Task No" required>
      <input name="title" placeholder="Task Title" required>
      <input name="device_name" placeholder="Device Name">
      <input name="assigned_to" placeholder="Assigned To">
      <select name="priority"><option>Low</option><option>Medium</option><option>High</option></select>
      <select name="status"><option>Pending</option><option>In Progress</option><option>Completed</option></select>
      <input type="date" name="due_date">
      <input name="notes" placeholder="Notes">
      <button class="btn btn-primary" name="save">Save Task</button>
    </div></form>
  </div>
  <div class="table-card"><div class="table-wrap"><table>
    <thead><tr><th>Task No</th><th>Title</th><th>Device</th><th>Assigned</th><th>Priority</th><th>Status</th><th>Due Date</th><th>Action</th></tr></thead>
    <tbody><?php while ($row = $tasks->fetch_assoc()) { ?><tr>
      <td><?php echo htmlspecialchars($row['task_no']); ?></td><td><?php echo htmlspecialchars($row['title']); ?></td><td><?php echo htmlspecialchars($row['device_name']); ?></td>
      <td><?php echo htmlspecialchars($row['assigned_to']); ?></td><td><?php echo htmlspecialchars($row['priority']); ?></td><td><span class="badge badge-progress"><?php echo htmlspecialchars($row['status']); ?></span></td>
      <td><?php echo htmlspecialchars($row['due_date']); ?></td><td><a class="action-btn" onclick="return confirm('Delete task?')" href="maintenance.php?delete=<?php echo $row['id']; ?>">Delete</a></td>
    </tr><?php } ?></tbody>
  </table></div></div>
</main>
</body>
</html>
