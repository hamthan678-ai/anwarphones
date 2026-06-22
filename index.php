<?php
require_once __DIR__ . '/helpers.php';
if (is_logged_in()) {
    redirect('dashboard.php');
}
$error = (string)($_SESSION['login_error'] ?? '');
unset($_SESSION['login_error']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>ANWAR AL BHARAIN PHONES — Login</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <div class="overlay"></div>
  <div class="container">
    <div class="left">
      <div class="brand-badge">Phone Service & Maintenance Experts</div>
      <h1>ANWAR AL BHARAIN <span>PHONES</span></h1>
      <p>Technician, stock, sales and maintenance tracking system</p>
      <ul class="features">
        <li>📱 Track phone repairs and stock</li>
        <li>🔧 Manage technician work orders</li>
        <li>📊 Monitor sales and maintenance reports</li>
      </ul>
    </div>
    <div class="login-card">
      <div class="logo"><img src="anwartech log.png" alt="Anwar Al Bharain Phones Logo"></div>
      <h2 class="card-title">Technician Maintenance</h2>
      <span class="status">● System Online</span>
      <h1 class="welcome">Welcome Back</h1>
      <p class="subtitle">Sign in to continue to your dashboard</p>
      <?php if ($error !== '') { ?><div class="error-msg" style="display:block"><?= e($error) ?></div><?php } ?>
      <form action="login.php" method="POST">
        <div class="input-group">
          <label for="email">Work Email</label>
          <div class="input-wrap"><span class="input-icon">✉</span><input type="email" id="email" name="email" placeholder="name@anwarphones.com" required autocomplete="username"></div>
        </div>
        <div class="input-group">
          <label for="password">Password</label>
          <div class="input-wrap"><span class="input-icon">🔒</span><input type="password" id="password" name="password" placeholder="Enter your password" required autocomplete="current-password"></div>
        </div>
        <button type="submit">Sign In</button>
      </form>
      <p class="footer-text">© 2026 Anwar Al Bharain Phones. All rights reserved.</p>
    </div>
  </div>
</body>
</html>
