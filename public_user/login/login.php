
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login | ZUS Coffee</title>

    <link rel="stylesheet" href="login.css">
</head>

<body>

    <!-- Navigation -->
    <header class="auth-navbar">

        <a href="../public_dashboard/index.php" class="brand">
            <span class="brand-mark">ϟ</span>
            <span>ZUS <small>COFFEE</small></span>
        </a>

        <nav class="auth-nav-links">
            <a href="login.php" class="nav-login">Login</a>
            <a href="../register/register.php" class="nav-register">
                Register
            </a>
        </nav>

    </header>


    <!-- Login Section -->
    <main class="login-container">

        <div class="login-card">

            <!-- Left Promotional Panel -->
            <section class="welcome-panel">

                <p class="panel-brand">ZUS COFFEE</p>

                <div class="welcome-content">

                    <span class="eyebrow">
                        WELCOME BACK
                    </span>

                    <h1>Your Coffee<br>Awaits You.</h1>

                    <p>
                        Your favourite drinks are just a few clicks away.
                        Sign in and enjoy your coffee moments with us.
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


            <!-- Right Login Form -->
            <section class="form-panel">

                <div class="form-heading">

                    <span class="form-eyebrow">
                        MEMBER LOGIN
                    </span>

                    <h2>Welcome Back!</h2>

                    <p>Sign in to continue your coffee journey.</p>

                </div>


                <form id="loginForm" method="POST">

                    <!-- Email Address -->
                    <div class="form-group">

                        <label for="email">
                            Email Address
                        </label>

                        <input
                            type="email"
                            id="email"
                            name="email"
                            placeholder="Enter your email address"
                            required
                        >

                        <small
                            class="error-message"
                            id="emailError">
                        </small>

                    </div>


                    <!-- Password -->
                    <div class="form-group">

                        <label for="password">
                            Password
                        </label>

                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Enter your password"
                            required
                        >

                        <small
                            class="error-message"
                            id="passwordError">
                        </small>

                    </div>


                    <!-- Login Button -->
                    <button type="submit" class="login-button">
                        Login to Your Account
                    </button>

                </form>


                <!-- Divider -->
                <div class="form-divider">
                    <span></span>
                    <p>or</p>
                    <span></span>
                </div>


                <!-- Register Link -->
                <p class="register-link">
                    Don't have an account?
                    <a href="../register/register.php">
                        Create Account
                    </a>
                </p>


                <!-- Homepage Link -->
                <a
                    href="../public_dashboard/index.php"
                    class="home-link">
                    ← Back to Homepage
                </a>

            </section>

        </div>

    </main>

</body>
</html>
