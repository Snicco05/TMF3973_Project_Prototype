<?php
declare(strict_types=1);
ob_start();

require_once __DIR__ . '/db_connect.php';

function zus_sess_open(string $path, string $name): bool
{
    return true;
}

function zus_sess_close(): bool
{
    return true;
}

function zus_sess_read(string $id): string
{
    global $pdo;
    $stmt = $pdo->prepare('SELECT data FROM php_sessions WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ? (string) $row['data'] : '';
}

function zus_sess_write(string $id, string $data): bool
{
    global $pdo;
    $stmt = $pdo->prepare(
        'INSERT INTO php_sessions (id, data, timestamp) VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE data = VALUES(data), timestamp = VALUES(timestamp)'
    );
    return $stmt->execute([$id, $data, time()]);
}

function zus_sess_destroy(string $id): bool
{
    global $pdo;
    $stmt = $pdo->prepare('DELETE FROM php_sessions WHERE id = ?');
    return $stmt->execute([$id]);
}

function zus_sess_gc(int $max_lifetime): int
{
    global $pdo;
    $stmt = $pdo->prepare('DELETE FROM php_sessions WHERE timestamp < ?');
    $stmt->execute([time() - $max_lifetime]);
    return (int) $stmt->rowCount();
}

function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    // 30 minutes (1800 seconds) of inactivity
    $lifetime = 1800;
    ini_set('session.gc_maxlifetime', (string) $lifetime);
    ini_set('session.lazy_write', '0');

    global $pdo;
    if ($pdo instanceof PDO) {
        session_set_save_handler(
            'zus_sess_open',
            'zus_sess_close',
            'zus_sess_read',
            'zus_sess_write',
            'zus_sess_destroy',
            'zus_sess_gc'
        );
    }

    session_name('ZUS_SESS');
    session_set_cookie_params([
        'lifetime' => $lifetime,
        'path' => '/',
        'domain' => '',
        'secure' => false,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();

    // Force DB timestamp refresh & extend cookie expiry on every request (sliding window)
    $_SESSION['last_activity'] = time();
    setcookie(session_name(), session_id(), [
        'expires' => time() + $lifetime,
        'path' => '/',
        'domain' => '',
        'secure' => false,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function get_csrf_token(): string
{
    start_secure_session();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function verify_csrf_token(?string $token): bool
{
    start_secure_session();
    return !empty($_SESSION['csrf']) && is_string($token) && hash_equals($_SESSION['csrf'], $token);
}

function require_role(string $expectedRole, string $loginRedirect): void
{
    start_secure_session();
    if (!empty($_SESSION['user_id']) && ($_SESSION['role'] ?? '') === $expectedRole) {
        return;
    }

    $_SESSION['auth_errors'] = ['general' => 'Please log in with an authorized account.'];
    session_write_close();
    header('Location: ' . $loginRedirect);
    exit;
}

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
            false,
            true
        );
    }

    session_destroy();
    header('Location: ' . $redirectTo);
    exit;
}