<?php

declare(strict_types=1);

function startLoginSession(): void
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || getenv('CODESPACES') === 'true';

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name('gastro_chef_session');
    session_set_cookie_params([
        'path' => '/',
        'httponly' => true,
        'secure' => $https,
        'samesite' => 'Lax',
    ]);

    if (!session_start()) {
        throw new RuntimeException('Session could not start');
    }

    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function checkFormToken(mixed $token): bool
{
    return is_string($token) && hash_equals($_SESSION['csrf'], $token);
}

function loginUser(string $login, string $password): bool
{
    $path = __DIR__ . '/../config/config.php';
    if (!is_file($path)) {
        throw new RuntimeException('Create config/config.php from config/config.example.php');
    }

    $config = require $path;
    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
        $config['host'],
        $config['port'],
        $config['database'],
    );

    $pdo = new PDO($dsn, $config['user'], $config['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    $query = $pdo->prepare('SELECT id, name, password_hash FROM users WHERE login = :login');
    $query->execute(['login' => $login]);
    $user = $query->fetch(PDO::FETCH_ASSOC);

    if (!$user || !password_verify($password, $user['password_hash'])) {
        return false;
    }

    if (!session_regenerate_id(true)) {
        throw new RuntimeException('Session ID could not be regenerated');
    }

    $_SESSION['user'] = [
        'id' => (int) $user['id'],
        'name' => $user['name'],
    ];
    $_SESSION['csrf'] = bin2hex(random_bytes(32));

    return true;
}

function logoutUser(): void
{
    $_SESSION = [];
    $cookie = session_get_cookie_params();

    setcookie(session_name(), '', [
        'expires' => time() - 3600,
        'path' => $cookie['path'],
        'secure' => $cookie['secure'],
        'httponly' => $cookie['httponly'],
        'samesite' => $cookie['samesite'],
    ]);

    if (!session_destroy()) {
        throw new RuntimeException('Session could not be destroyed');
    }
}