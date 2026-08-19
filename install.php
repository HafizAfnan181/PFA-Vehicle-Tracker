<?php
/**
 * RUN THIS FILE ONCE IN YOUR BROWSER AFTER IMPORTING database.sql
 * e.g. http://localhost/pfa-vehicle-tracker/install.php
 *
 * It creates the admin login account with a securely hashed password.
 * After it says "Setup complete", you should delete this file (install.php)
 * from your server for security, or it's fine to leave it since it will
 * refuse to run again once an admin account already exists.
 */
require 'config.php';

$defaultUsername = 'pfa_admin';
$defaultPassword = 'PFA@Vehicle2026';

$check = $conn->query("SELECT id FROM users LIMIT 1");

$message = '';
$alreadyDone = false;

if ($check && $check->num_rows > 0) {
    $alreadyDone = true;
} else {
    $hash = password_hash($defaultPassword, PASSWORD_DEFAULT);
    $stmt = $conn->prepare("INSERT INTO users (username, password) VALUES (?, ?)");
    $stmt->bind_param('ss', $defaultUsername, $hash);
    if ($stmt->execute()) {
        $message = 'success';
    } else {
        $message = 'error: ' . $conn->error;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Setup - PFA Vehicle Tracker</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="auth-body">
<div class="container">
  <div class="row justify-content-center">
    <div class="col-md-7 col-lg-6">
      <div class="card auth-card mt-5">
        <div class="auth-card-top"></div>
        <div class="card-body p-4 p-md-5 text-center">
          <img src="assets/img/pfa-logo.png" alt="Punjab Food Authority" class="auth-logo mb-3">
          <h3 class="brand-title mb-4">PFA Vehicle Tracker</h3>
          <?php if ($alreadyDone): ?>
            <div class="alert alert-info">
              Setup was already completed earlier. An admin account already exists.
            </div>
            <a href="login.php" class="btn btn-success w-100">Go to Login</a>
          <?php elseif ($message === 'success'): ?>
            <div class="alert alert-success">Setup complete! Your login has been created.</div>
            <div class="text-start bg-light border rounded p-3 mb-3">
              <strong>Username:</strong> <?php echo htmlspecialchars($defaultUsername); ?><br>
              <strong>Password:</strong> <?php echo htmlspecialchars($defaultPassword); ?>
            </div>
            <p class="text-muted small">Please change this password after logging in (or ask your developer to add a change-password feature). Keep it safe.</p>
            <a href="login.php" class="btn btn-success w-100">Go to Login</a>
          <?php else: ?>
            <div class="alert alert-danger">Setup failed: <?php echo htmlspecialchars($message); ?></div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>
</body>
</html>
