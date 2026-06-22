<?php
include "db.php";

if (isset($_POST['save'])) {
    $title = $_POST['event_title'];
    $type = $_POST['event_type'];
    $customer = $_POST['customer_name'];
    $assigned = $_POST['assigned_to'];
    $date = $_POST['event_date'];
    $time = $_POST['event_time'];
    $status = $_POST['status'];
    $notes = $_POST['notes'];
    $conn->query("INSERT INTO calendar_events (event_title, event_type, customer_name, assigned_to, event_date, event_time, status, notes)
    VALUES ('$title', '$type', '$customer', '$assigned', '$date', '$time', '$status', '$notes')");
    header("Location: calendar.php");
    exit();
}

if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $conn->query("DELETE FROM calendar_events WHERE id=$id");
    header("Location: calendar.php");
    exit();
}

$events = $conn->query("SELECT * FROM calendar_events ORDER BY event_date ASC, event_time ASC");
$today = $conn->query("SELECT COUNT(*) AS total FROM calendar_events WHERE event_date=CURDATE()")->fetch_assoc()['total'];
$scheduled = $conn->query("SELECT COUNT(*) AS total FROM calendar_events WHERE status='Scheduled'")->fetch_assoc()['total'];
?>
<!DOCTYPE html>
<html>
<head><title>Calendar</title><link rel="stylesheet" href="modules.css"></head>
<body>
<div class="overlay"></div>
<header class="navbar">
  <div class="nav-left"><img src="anwartech log.png" class="nav-logo"><div class="nav-brand"><h1>ANWAR AL BHARAIN PHONES</h1><span>Calendar Module</span></div></div>
  <div class="nav-right"><a href="dashboard.php" class="back-btn">Dashboard</a><form method="POST" action="logout.php"><?php echo csrf_field(); ?><button class="logout-btn" type="submit">Logout</button></form></div>
</header>
<main class="main-content">
  <div class="page-header"><div><h2>Calendar</h2><p>Appointments, repair follow-ups and team schedules</p></div></div>
  <div class="stats-row"><div class="stat-box green"><div class="label">Today</div><div class="value"><?php echo $today; ?></div></div><div class="stat-box blue"><div class="label">Scheduled</div><div class="value"><?php echo $scheduled; ?></div></div></div>
  <div class="table-card" style="padding:24px;margin-bottom:22px;">
    <form method="POST"><div class="filters-bar">
      <input name="event_title" placeholder="Event Title" required>
      <select name="event_type"><option>General</option><option>Repair Follow-up</option><option>Customer Visit</option><option>Delivery</option><option>Meeting</option></select>
      <input name="customer_name" placeholder="Customer Name">
      <input name="assigned_to" placeholder="Assigned To">
      <input type="date" name="event_date" required>
      <input type="time" name="event_time">
      <select name="status"><option>Scheduled</option><option>Done</option><option>Cancelled</option></select>
      <input name="notes" placeholder="Notes">
      <button class="btn btn-primary" name="save">Save Event</button>
    </div></form>
  </div>
  <div class="table-card"><div class="table-wrap"><table>
    <thead><tr><th>Title</th><th>Type</th><th>Customer</th><th>Assigned</th><th>Date</th><th>Time</th><th>Status</th><th>Action</th></tr></thead>
    <tbody><?php while ($row = $events->fetch_assoc()) { ?><tr>
      <td><?php echo htmlspecialchars($row['event_title']); ?></td><td><?php echo htmlspecialchars($row['event_type']); ?></td><td><?php echo htmlspecialchars($row['customer_name']); ?></td>
      <td><?php echo htmlspecialchars($row['assigned_to']); ?></td><td><?php echo htmlspecialchars($row['event_date']); ?></td><td><?php echo htmlspecialchars($row['event_time']); ?></td>
      <td><span class="badge badge-progress"><?php echo htmlspecialchars($row['status']); ?></span></td><td><a class="action-btn" onclick="return confirm('Delete event?')" href="calendar.php?delete=<?php echo $row['id']; ?>">Delete</a></td>
    </tr><?php } ?></tbody>
  </table></div></div>
</main>
</body>
</html>
