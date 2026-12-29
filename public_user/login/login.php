<?php
require_once __DIR__ . '/../../backend/session_check.php';
start_secure_session();

$errors  = $_SESSION['auth_errors'] ?? [];
$old     = $_SESSION['old_input'] ?? [];
$success = $_SESSION['auth_success'] ?? '';
unset($_SESSION['auth_errors'], $_SESSION['old_input'], $_SESSION['auth_success']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login | ZUS Coffee</title>
  <link rel="stylesheet" href="../auth.css"> 
</head>
<body>
  <header class="auth-navbar">
    <a href="../public_dashboard/index.php" class="brand">
      <span class="brand-mark">ÏŸ</span>
      <span>ZUS <small>COFFEE</small></span>
    </a>
    <nav class="auth-nav-links">
      <a href="login.php" class="nav-login">Login</a>
      <a href="../register/register.php" class="nav-register">Register</a>
    </nav>
  </header>

  <main class="login-container">
    <div class="login-card">
      <section class="welcome-panel">
        <p class="panel-brand">ZUS COFFEE</p>
        <div class="welcome-content">
          <span class="eyebrow">WELCOME BACK</span>
          <h1>Your Coffee<br>Awaits You.</h1>
          <p>Your favourite drinks are just a few clicks away. Sign in and enjoy your coffee moments with us.</p>
          <div class="coffee-decoration">
            <span class="coffee-icon">&#9749;</span>
            <span class="coffee-circle"></span>
          </div>
        </div>
        <p class="panel-footer">YOUR DAILY COFFEE RITUAL STARTS HERE.</p>
      </section>

      <section class="form-panel">
        <div class="form-heading">
          <span class="form-eyebrow">MEMBER LOGIN</span>
          <h2>Welcome Back!</h2>
          <p>Sign in to continue your coffee journey.</p>
        </div>

        <?php if ($success !== ''): ?>
          <div class="alert-box alert-success"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <?php if (!empty($errors['general'])): ?>
          <div class="alert-box alert-error"><?= htmlspecialchars($errors['general'], ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <form id="loginForm" action="../../auth/auth_process.php" method="POST">
          <input type="hidden" name="action" value="login">

          <div class="form-group">
            <label for="email">Email Address</label>
            <input type="email" id="email" name="email" placeholder="Enter your email address"
                   value="<?= htmlspecialchars($old['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
            <small class="error-message" id="emailError"><?= htmlspecialchars($errors['email'] ?? '', ENT_QUOTES, 'UTF-8') ?></small>
          </div>


<div class="form-group">
  <label for="password">Password</label>
  <div class="password-wrapper">
    <input type="password" id="password" name="password"
           placeholder="Enter your password" required>
    <button type="button" class="toggle-password"
            aria-label="Show password"
            aria-pressed="false"
            aria-controls="password">
      <svg class="eye-icon" xmlns="http://www.w3.org/2000/svg"
           width="20" height="20" viewBox="0 0 24 24"
           fill="none" stroke="currentColor" stroke-width="2"
           stroke-linecap="round" stroke-linejoin="round">
        <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/>
        <circle cx="12" cy="12" r="3"/>
        <path class="eye-slash" d="M3 3l18 18"/>
      </svg>
    </button>
  </div>
  <small class="error-message" id="passwordError"><?= htmlspecialchars($errors['password'] ?? '', ENT_QUOTES, 'UTF-8') ?></small>
</div>


          <button type="submit" class="login-button">Login to Your Account</button>
        </form>

        <div class="form-divider">
          <span></span><p>or</p><span></span>
        </div>

        <p class="register-link">
          Don't have an account? <a href="../register/register.php">Create Account</a>
        </p>

        <a href="../public_dashboard/index.php" class="home-link">&larr; Back to Homepage</a>
      </section>
    </div>
  </main>

  <script src="../validation.js"></script>
</body>
</html>
