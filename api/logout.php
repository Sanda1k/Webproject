<?php

declare(strict_types=1);

require_once __DIR__ . '/../server/auth.php';

require_method(['POST']);
require_csrf();

$_SESSION = [];

$params = session_get_cookie_params();
setcookie(session_name(), '', [
    'expires' => time() - 3600,
    'path' => $params['path'],
    'domain' => $params['domain'],
    'secure' => $params['secure'],
    'httponly' => $params['httponly'],
    'samesite' => $params['samesite'],
]);

if (!session_destroy()) {
    throw new RuntimeException('Не удалось завершить сессию');
}

send_json(200, [
    'user' => null,
    'csrfToken' => null,
]);