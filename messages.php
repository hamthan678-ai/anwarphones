<?php
include "db.php";

if (isset($_POST['save'])) {
    $sender = $_POST['sender_name'];
    $receiver = $_POST['receiver_name'];
    $subject = $_POST['subject'];
    $message = $_POST['message_text'];
    $status = $_POST['message_status'];
    $date = $_POST['message_date'];
    $conn->query("INSERT INTO messages (sender_name, receiver_name, subject, message_text, message_status, message_date)
    VALUES ('$sender', '$receiver', '$subject', '$message', '$status', '$date')");
    header("Location: messages.php");
    exit();
}

if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $conn->query("DELETE FROM messages WHERE id=$id");
    header("Location: messages.php");
    exit();
}

$messages = $conn->query("SELECT * FROM messages ORDER BY id DESC");
$total = $conn->query("SELECT COUNT(*) AS total FROM messages")->fetch_assoc()['total'];
$unread = $conn->query("SELECT COUNT(*) AS total FROM messages WHERE message_status='Unread'")->fetch_assoc()['total'];
?>
<!DOCTYPE html>
<html>
<head><title>Messages</title><link rel="stylesheet" href="modules.css"></head>
<body>
<div class="overlay"></div>
<header class="navbar">
  <div class="nav-left"><img src="anwartech log.png" class="nav-logo"><div class="nav-brand"><h1>ANWAR AL BHARAIN PHONES</h1><span>Messages Module</span></div></div>
  <div class="nav-right"><a href="dashboard.php" class="back-btn">Dashboard</a><form method="POST" action="logout.php"><?php echo csrf_field(); ?><button class="logout-btn" type="submit">Logout</button></form></div>
</header>
<main class="main-content">
  <div class="page-header"><div><h2>Messages</h2><p>Internal team messages and notes</p></div></div>
  <div class="stats-row"><div class="stat-box blue"><div class="label">Total Messages</div><div class="value"><?php echo $total; ?></div></div><div class="stat-box orange"><div class="label">Unread</div><div class="value"><?php echo $unread; ?></div></div></div>
  <div class="table-card" style="padding:24px;margin-bottom:22px;">
    <form method="POST"><div class="filters-bar">
      <input name="sender_name" placeholder="Sender" required>
      <input name="receiver_name" placeholder="Receiver" required>
      <input name="subject" placeholder="Subject" required>
      <input name="message_text" placeholder="Message" required>
      <select name="message_status"><option>Unread</option><option>Read</option></select>
      <input type="date" name="message_date" required>
      <button class="btn btn-primary" name="save">Send Message</button>
    </div></form>
  </div>
  <div class="table-card"><div class="table-wrap"><table>
    <thead><tr><th>From</th><th>To</th><th>Subject</th><th>Message</th><th>Status</th><th>Date</th><th>Action</th></tr></thead>
    <tbody><?php while ($row = $messages->fetch_assoc()) { ?><tr>
      <td><?php echo htmlspecialchars($row['sender_name']); ?></td><td><?php echo htmlspecialchars($row['receiver_name']); ?></td><td><?php echo htmlspecialchars($row['subject']); ?></td>
      <td><?php echo htmlspecialchars($row['message_text']); ?></td><td><span class="badge badge-pending"><?php echo htmlspecialchars($row['message_status']); ?></span></td>
      <td><?php echo htmlspecialchars($row['message_date']); ?></td><td><a class="action-btn" onclick="return confirm('Delete message?')" href="messages.php?delete=<?php echo $row['id']; ?>">Delete</a></td>
    </tr><?php } ?></tbody>
  </table></div></div>
</main>
</body>
</html>
