<?php
declare(strict_types=1);

/**
 * Start a session with strict cookie flags once per request.
 */
function start_secure_session(): void
{
    if (session_status() !== PHP_SESSION_NONE) {
        return;
    }

    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => $isHttps,
    ]);
    session_start();
}

/**
 * Enforce an authenticated role on protected pages.
 */
function require_role(string $expectedRole, string $loginRedirect): void
{
    start_secure_session();
    if (!empty($_SESSION['user_id']) && ($_SESSION['role'] ?? '') === $expectedRole) {
        return;
    }

    $_SESSION['auth_errors'] = ['general' => 'Please log in with an authorized account.'];
    header('Location: ' . $loginRedirect);
    exit;
}

/**
 * Destroy session state and cookie, then redirect to login.
 */
function logout_user(string $redirectTo): void
{
    start_secure_session();
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    session_destroy();
    header('Location: ' . $redirectTo);
    exit;
}
