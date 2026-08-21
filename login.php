<?php
require 'config.php';

if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember_me']);

    if ($username === '' || $password === '') {
        $error = 'Please enter both username and password.';
    } else {
        $stmt = $conn->prepare("SELECT id, username, password FROM users WHERE username = ? LIMIT 1");
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];

                if ($remember) {
                    $expires = time() + (30 * 24 * 60 * 60);
                    setcookie('pfa_saved_username', $username, $expires, '/');
                    setcookie('pfa_saved_password', base64_encode($password), $expires, '/');
                    setcookie('pfa_save_remember', '1', $expires, '/');
                } else {
                    setcookie('pfa_saved_username', '', time() - 3600, '/');
                    setcookie('pfa_saved_password', '', time() - 3600, '/');
                    setcookie('pfa_save_remember', '', time() - 3600, '/');
                }

                header('Location: index.php');
                exit;
            } else {
                $error = 'Invalid username or password.';
            }
        } else {
            $error = 'Invalid username or password.';
        }
    }
}

$saved_username = $_COOKIE['pfa_saved_username'] ?? '';
$saved_password = isset($_COOKIE['pfa_saved_password']) ? base64_decode($_COOKIE['pfa_saved_password']) : '';
$is_remembered = isset($_COOKIE['pfa_save_remember']) && $_COOKIE['pfa_save_remember'] === '1';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Login - PFA Vehicle Tracker</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="auth-body">
<div class="container">
  <div class="row justify-content-center align-items-center min-vh-100 py-4">
    <div class="col-11 col-sm-9 col-md-8 col-lg-6 col-xl-5">
      <div class="card auth-card">
        <div class="auth-card-top"></div>
        <div class="card-body p-4 p-md-5">
          <div class="text-center mb-4">
            <img src="assets/img/pfa-logo.png" alt="Punjab Food Authority" class="auth-logo mb-3">
            <h3 class="brand-title mb-1">Punjab Food Authority</h3>
            <p class="brand-subtitle mb-0">Vehicle Maintenance Tracker</p>
            <div class="auth-divider my-3"><span></span><i class="fa-solid fa-star"></i><span></span></div>
            <div class="vehicle-badges">
              <div class="vehicle-badge"><i class="fa-solid fa-car-side"></i><small>Cars</small></div>
              <div class="vehicle-badge"><i class="fa-solid fa-motorcycle"></i><small>Bikes</small></div>
            </div>
          </div>

          <?php if ($error): ?>
            <div class="alert alert-danger py-2"><?php echo htmlspecialchars($error); ?></div>
          <?php endif; ?>

          <form method="POST" action="login.php" id="loginForm">
            <div class="mb-3">
              <label class="form-label">Username</label>
              <div class="input-group input-group-lg">
                <span class="input-group-text"><i class="fa-solid fa-user"></i></span>
                <input type="text" name="username" id="username" class="form-control" autocomplete="username" value="<?php echo htmlspecialchars($_POST['username'] ?? $saved_username); ?>" required autofocus>
              </div>
            </div>
            <div class="mb-3">
              <label class="form-label">Password</label>
              <div class="input-group input-group-lg">
                <span class="input-group-text"><i class="fa-solid fa-lock"></i></span>
                <input type="password" name="password" id="password" class="form-control" autocomplete="current-password" value="<?php echo htmlspecialchars($_SERVER['REQUEST_METHOD'] === 'POST' ? ($_POST['password'] ?? '') : $saved_password); ?>" required>
                <button class="btn btn-outline-secondary" type="button" id="togglePasswordBtn" title="Show/Hide Password">
                  <i class="fa-solid fa-eye" id="togglePasswordIcon"></i>
                </button>
              </div>
            </div>
            <div class="mb-3 form-check">
              <input type="checkbox" class="form-check-input" name="remember_me" id="savePasswordChk" value="1" <?php echo (($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remember_me'])) || ($_SERVER['REQUEST_METHOD'] !== 'POST' && $is_remembered)) ? 'checked' : ''; ?>>
              <label class="form-check-label" for="savePasswordChk">Save Password</label>
            </div>
            <button type="submit" class="btn btn-success btn-lg w-100 mt-2">
              <i class="fa-solid fa-right-to-bracket me-2"></i>Login
            </button>
          </form>
        </div>
      </div>
      <p class="text-center auth-footnote small mt-3">Authorized access only &mdash; Government of Punjab</p>
    </div>
  </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function() {
  const usernameInput = document.getElementById('username');
  const passwordInput = document.getElementById('password');
  const toggleBtn = document.getElementById('togglePasswordBtn');
  const toggleIcon = document.getElementById('togglePasswordIcon');
  const savePasswordChk = document.getElementById('savePasswordChk');

  // Option 1: Password Visibility Toggle
  if (toggleBtn && passwordInput && toggleIcon) {
    toggleBtn.addEventListener('click', function() {
      const isPassword = passwordInput.getAttribute('type') === 'password';
      passwordInput.setAttribute('type', isPassword ? 'text' : 'password');
      if (isPassword) {
        toggleIcon.classList.remove('fa-eye');
        toggleIcon.classList.add('fa-eye-slash');
      } else {
        toggleIcon.classList.remove('fa-eye-slash');
        toggleIcon.classList.add('fa-eye');
      }
    });
  }

  // Option 2: Sync with LocalStorage as client fallback
  if (savePasswordChk && savePasswordChk.checked && usernameInput.value && passwordInput.value) {
    localStorage.setItem('pfa_saved_username', usernameInput.value);
    localStorage.setItem('pfa_saved_password', passwordInput.value);
  } else if (savePasswordChk && !savePasswordChk.checked && !<?php echo json_encode($is_remembered); ?>) {
    localStorage.removeItem('pfa_saved_username');
    localStorage.removeItem('pfa_saved_password');
  } else if (!usernameInput.value && !passwordInput.value) {
    const savedUser = localStorage.getItem('pfa_saved_username');
    const savedPass = localStorage.getItem('pfa_saved_password');
    if (savedUser && savedPass) {
      usernameInput.value = savedUser;
      passwordInput.value = savedPass;
      savePasswordChk.checked = true;
    }
  }
});
</script>
</body>
</html>
