<?php
declare(strict_types=1);

require_once __DIR__ . '/../backend/session_check.php';
start_secure_session();
require_once __DIR__ . '/../backend/db_connect.php';
require_once __DIR__ . '/../backend/mailer.php';

function redirect_with_errors(string $location, array $errors, array $oldInput = []): void
{
    $_SESSION['auth_errors'] = $errors;
    if ($oldInput !== []) {
        $_SESSION['old_input'] = $oldInput;
    }
    session_write_close();
    header('Location: ' . $location);
    exit;
}

function validate_registration(string $fullName, string $email, string $password): array
{
    $errors = [];

    if ($fullName === '' || strlen($fullName) > 100 || preg_match('/^[A-Za-z]+(?: [A-Za-z]+)*$/', $fullName) !== 1) {
        $errors['full_name'] = 'Full name must contain letters and single spaces only.';
    }

    if ($email === '' || strlen($email) > 190 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        $errors['email'] = 'Please enter a valid email address.';
    }

    if (preg_match('/\s/', $password) === 1) {
        $errors['password'] = 'Password must not contain spaces.';
    } elseif (strlen($password) < 6 || strlen($password) > 8) {
        $errors['password'] = 'Password must be 6 to 8 characters long.';
    } elseif (
        preg_match('/[A-Z]/', $password) !== 1 ||
        preg_match('/[0-9]/', $password) !== 1 ||
        preg_match('/[^A-Za-z0-9\s]/', $password) !== 1
    ) {
        $errors['password'] = 'Password needs 1 uppercase letter, 1 number, and 1 special character.';
    }

    return $errors;
}

function handle_register(PDO $pdo): void
{
    $registerPage = '../public_user/register/register.php';
    $fullName = trim((string) ($_POST['full_name'] ?? ''));
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');
    $oldInput = ['full_name' => $fullName, 'email' => $email];

    $errors = validate_registration($fullName, $email, $password);
    if ($errors !== []) {
        redirect_with_errors($registerPage, $errors, $oldInput);
    }

    try {
        $check = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $check->execute([$email]);
        if ($check->fetch()) {
            redirect_with_errors($registerPage, ['email' => 'This email is already registered.'], $oldInput);
        }

        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        $insert = $pdo->prepare(
            'INSERT INTO users (full_name, email, password_hash, role) VALUES (?, ?, ?, ?)'
        );
        $insert->execute([$fullName, $email, $passwordHash, 'member']);

        send_system_email(
            $email,
            'Welcome to ZUS Coffee!',
            "Hi {$fullName},\n\nYour ZUS Coffee member account is ready. Log in anytime to complete your order.\n\nWarm regards,\nZUS Coffee Team"
        );
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            redirect_with_errors($registerPage, ['email' => 'This email is already registered.'], $oldInput);
        }
        error_log('Registration failed: ' . $e->getMessage());
        redirect_with_errors($registerPage, ['general' => 'Unable to create account right now.'], $oldInput);
    }

    $_SESSION['auth_success'] = 'Account created successfully! A confirmation email has been sent.';
    session_write_close();
    header('Location: ../public_user/login/login.php');
    exit;
}

function handle_login(PDO $pdo): void
{
    $loginPage = '../public_user/login/login.php';
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');
    $oldInput = ['email' => $email];
    $errors = [];

    if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        $errors['email'] = 'Please enter a valid email address.';
    }
    if ($password === '') {
        $errors['password'] = 'Please enter your password.';
    }
    if ($errors !== []) {
        redirect_with_errors($loginPage, $errors, $oldInput);
    }

    try {
        $stmt = $pdo->prepare(
            'SELECT id, full_name, email, password_hash, role FROM users WHERE email = ? LIMIT 1'
        );
        $stmt->execute([$email]);
        $user = $stmt->fetch();
    } catch (PDOException $e) {
        error_log('Login query failed: ' . $e->getMessage());
        redirect_with_errors($loginPage, ['general' => 'Unable to log in right now.'], $oldInput);
    }

    if (!$user || !password_verify($password, $user['password_hash'])) {
        redirect_with_errors($loginPage, ['general' => 'Invalid email or password.'], $oldInput);
    }

    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['username'] = $user['full_name'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['role'] = $user['role'];
    session_regenerate_id(true);

    $targetUrl = '../registered_member/member_dashboard.php';
    if ($user['role'] === 'admin') {
        $targetUrl = '../administrator/admin_dashboard.php';
    } elseif (!empty($_SESSION['redirect_after_login'])) {
        $targetUrl = (string) $_SESSION['redirect_after_login'];
        unset($_SESSION['redirect_after_login']);
    }

    session_write_close();
    header('Location: ' . $targetUrl);
    exit;
}

function handle_update_profile(PDO $pdo): void
{
    if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'member') {
        session_write_close();
        header('Location: ../public_user/login/login.php');
        exit;
    }

    $dashboard = '../registered_member/member_dashboard.php#profile';
    $userId = (int) $_SESSION['user_id'];
    $fullName = trim((string) ($_POST['full_name'] ?? ''));
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));

    if ($fullName === '' || strlen($fullName) > 100 || preg_match('/^[A-Za-z]+(?: [A-Za-z]+)*$/', $fullName) !== 1) {
        $_SESSION['profile_flash'] = ['type' => 'error', 'msg' => 'Full name must contain letters and single spaces only.'];
        session_write_close();
        header('Location: ' . $dashboard);
        exit;
    }

    if ($email === '' || strlen($email) > 190 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        $_SESSION['profile_flash'] = ['type' => 'error', 'msg' => 'Please enter a valid email address.'];
        session_write_close();
        header('Location: ' . $dashboard);
        exit;
    }

    try {
        $check = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id <> ? LIMIT 1');
        $check->execute([$email, $userId]);
        if ($check->fetch()) {
            $_SESSION['profile_flash'] = ['type' => 'error', 'msg' => 'That email is already used by another account.'];
            session_write_close();
            header('Location: ' . $dashboard);
            exit;
        }

        $stmt = $pdo->prepare('UPDATE users SET full_name = ?, email = ? WHERE id = ?');
        $stmt->execute([$fullName, $email, $userId]);

        $_SESSION['username'] = $fullName;
        $_SESSION['email'] = $email;
        $_SESSION['profile_flash'] = ['type' => 'success', 'msg' => 'Profile updated successfully!'];
    } catch (PDOException $e) {
        error_log('Profile update failed: ' . $e->getMessage());
        $_SESSION['profile_flash'] = ['type' => 'error', 'msg' => 'Could not update profile right now.'];
    }

    session_write_close();
    header('Location: ' . $dashboard);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../public_user/login/login.php');
    exit;
}

$action = (string) ($_POST['action'] ?? '');
if ($action === '') {
    $action = array_key_exists('full_name', $_POST) ? 'register' : 'login';
}

if ($action === 'register') {
    handle_register($pdo);
} elseif ($action === 'login') {
    handle_login($pdo);
} elseif ($action === 'update_profile') {
    handle_update_profile($pdo);
} else {
    header('Location: ../public_user/login/login.php');
    exit;
}