<?php
declare(strict_types=1);

require_once __DIR__ . '/../backend/session_check.php';
start_secure_session();
require_once __DIR__ . '/../backend/db_connect.php';

/**
 * Store flash errors and old form values, then redirect.
 */
function redirect_with_errors(string $location, array $errors, array $oldInput = []): void
{
    $_SESSION['auth_errors'] = $errors;
    if ($oldInput !== []) {
        $_SESSION['old_input'] = $oldInput;
    }
    header('Location: ' . $location);
    exit;
}

/**
 * Validate registration inputs against project security rules.
 */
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

/**
 * Register a new member account with hashed password.
 */
function handle_register(PDO $pdo): void
{
    $registerPage = 'public_user/register/register.php';
    $fullName = trim((string)($_POST['full_name'] ?? ''));
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    // Do not trim password so leading or trailing spaces fail validation.
    $password = (string)($_POST['password'] ?? '');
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
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            redirect_with_errors($registerPage, ['email' => 'This email is already registered.'], $oldInput);
        }
        error_log('Registration failed: ' . $e->getMessage());
        redirect_with_errors($registerPage, ['general' => 'Unable to create account right now.'], $oldInput);
    }

    $_SESSION['auth_success'] = 'Account created successfully. Please log in.';
    header('Location: public_user/login/login.php');
    exit;
}

/**
 * Authenticate a member or admin and redirect by role.
 */
function handle_login(PDO $pdo): void
{
    $loginPage = 'public_user/login/login.php';
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $password = (string)($_POST['password'] ?? '');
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

    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['username'] = $user['full_name'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['role'] = $user['role'];

    $target = $user['role'] === 'admin'
        ? 'administrator/admin_dashboard.php'
        : 'registered_member/member_dashboard.php';

    header('Location: ' . $target);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: public_user/login/login.php');
    exit;
}

$action = (string)($_POST['action'] ?? '');
if ($action === '') {
    // Fallback if forms omit hidden action input: register posts full_name, login does not.
    $action = array_key_exists('full_name', $_POST) ? 'register' : 'login';
}
if ($action === 'register') {
    handle_register($pdo);
} elseif ($action === 'login') {
    handle_login($pdo);
} else {
    header('Location: public_user/login/login.php');
    exit;
}
