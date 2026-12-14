
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Register | ZUS Coffee</title>

    <link rel="stylesheet" href="register.css">
</head>

<body>

    <!-- Navigation -->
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


    <!-- Registration Section -->
    <main class="register-container">

        <div class="register-card">

            <!-- Left Promotional Panel -->
            <section class="welcome-panel">

                <p class="panel-brand">ZUS COFFEE</p>

                <div class="welcome-content">
                    <span class="eyebrow">GOOD COFFEE. BETTER TOGETHER.</span>

                    <h1>Join Our<br>Coffee Community</h1>

                    <p>
                        Your favourite coffee is just a few clicks away.
                        Create an account and enjoy your coffee moments with us.
                    </p>

                    <div class="coffee-decoration">
                        <span class="coffee-icon">☕</span>
                        <span class="coffee-circle"></span>
                    </div>
                </div>

                <p class="panel-footer">
                    YOUR DAILY COFFEE RITUAL STARTS HERE.
                </p>

            </section>


            <!-- Right Registration Form -->
            <section class="form-panel">

                <div class="form-heading">

                    <span class="form-eyebrow">CREATE ACCOUNT</span>

                    <h2>Create Your Account</h2>

                    <p>Join us and enjoy your favourite coffee.</p>

                </div>


                <form id="registerForm" method="POST">

                    <!-- Full Name -->
                    <div class="form-group">

                        <label for="full_name">Full Name</label>

                        <input
                            type="text"
                            id="full_name"
                            name="full_name"
                            placeholder="Enter your full name"
                            required
                        >

                        <small class="error-message" id="nameError"></small>

                    </div>


                    <!-- Email -->
                    <div class="form-group">

                        <label for="email">Email Address</label>

                        <input
                            type="email"
                            id="email"
                            name="email"
                            placeholder="Enter your email address"
                            required
                        >

                        <small class="error-message" id="emailError"></small>

                    </div>


                    <!-- Password -->
                    <div class="form-group">

                        <label for="password">Password</label>

                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Create your password"
                            required
                        >

                        <small class="password-hint">
                            Password must contain 6–8 characters,
                            including one uppercase letter, one number
                            and one special character.
                        </small>

                        <small class="error-message" id="passwordError"></small>

                    </div>


                    <!-- Submit -->
                    <button type="submit" class="register-button">
                        Create Account
                    </button>

                </form>


                <div class="form-divider">
                    <span></span>
                    <p>or</p>
                    <span></span>
                </div>


                <p class="login-link">
                    Already have an account?
                    <a href="../login/login.php">Login</a>
                </p>


                <a href="../public_dashboard/index.php" class="home-link">
                    ← Back to Homepage
                </a>

            </section>

        </div>

    </main>


    <!-- Validation JavaScript -->
    <script src="validation.js"></script>

</body>
</html>
