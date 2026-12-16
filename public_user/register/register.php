<?php
require_once __DIR__ . '/../../backend/session_check.php';
start_secure_session();

$errors = $_SESSION['auth_errors'] ?? [];
$old    = $_SESSION['old_input'] ?? [];
unset($_SESSION['auth_errors'], $_SESSION['old_input']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Register | ZUS Coffee</title>
  <link rel="stylesheet" href="../auth.css">
</head>
<body>
  <header class="auth-navbar">
    <a href="../public_dashboard/index.php" class="brand">
      <span class="brand-mark">ϟ</span>
      <span>ZUS <small>COFFEE</small></span>
    </a>
    <nav class="auth-nav-links">
      <a href="../login/login.php" class="nav-login">Login</a>
      <a href="register.php" class="nav-register">Register</a>
    </nav>
  </header>

  <main class="register-container">
    <div class="register-card">
      <section class="welcome-panel">
        <p class="panel-brand">ZUS COFFEE</p>
        <div class="welcome-content">
          <span class="eyebrow">GOOD COFFEE. BETTER TOGETHER.</span>
          <h1>Join Our<br>Coffee Community</h1>
          <p>Your favourite coffee is just a few clicks away. Create an account and enjoy your coffee moments with us.</p>
          <div class="coffee-decoration">
            <span class="coffee-icon">☕</span>
            <span class="coffee-circle"></span>
          </div>
        </div>
        <p class="panel-footer">YOUR DAILY COFFEE RITUAL STARTS HERE.</p>
      </section>

      <section class="form-panel">
        <div class="form-heading">
          <span class="form-eyebrow">CREATE ACCOUNT</span>
          <h2>Create Your Account</h2>
          <p>Join us and enjoy your favourite coffee.</p>
        </div>

        <?php if (!empty($errors['general'])): ?>
          <div class="alert-box alert-error"><?= htmlspecialchars($errors['general'], ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <form id="registerForm" action="../../auth/auth_process.php" method="POST">
          <input type="hidden" name="action" value="register">

          <div class="form-group">
            <label for="full_name">Full Name</label>
            <input type="text" id="full_name" name="full_name" placeholder="Enter your full name"
                   value="<?= htmlspecialchars($old['full_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
            <small class="error-message" id="nameError"><?= htmlspecialchars($errors['full_name'] ?? '', ENT_QUOTES, 'UTF-8') ?></small>
          </div>

          <div class="form-group">
            <label for="email">Email Address</label>
            <input type="email" id="email" name="email" placeholder="Enter your email address"
                   value="<?= htmlspecialchars($old['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
            <small class="error-message" id="emailError"><?= htmlspecialchars($errors['email'] ?? '', ENT_QUOTES, 'UTF-8') ?></small>
          </div>

          <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" placeholder="Create your password" required>
            <small class="password-hint">
              Password must contain 6-8 characters, including one uppercase letter, one number and one special character.
            </small>
            <small class="error-message" id="passwordError"><?= htmlspecialchars($errors['password'] ?? '', ENT_QUOTES, 'UTF-8') ?></small>
          </div>

          <button type="submit" class="register-button">Create Account</button>
        </form>

        <div class="form-divider">
          <span></span><p>or</p><span></span>
        </div>

        <p class="login-link">
          Already have an account? <a href="../login/login.php">Login</a>
        </p>

        <a href="../public_dashboard/index.php" class="home-link">← Back to Homepage</a>
      </section>
    </div>
  </main>

  <script src="../validation.js"></script>
</body>
</html>