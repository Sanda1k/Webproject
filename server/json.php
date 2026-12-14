<?php

declare(strict_types=1);

ini_set('display_errors', '0');
ini_set('log_errors', '1');

require_once __DIR__ . '/db.php';

function send_json(int $status, mixed $data): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function send_error(int $status, string $message, array $errors = [], ?string $debug = null): never
{
    $payload = ['error' => $message];

    if ($errors !== []) {
        $payload['errors'] = $errors;
    }

    if ($debug !== null) {
        $payload['debug'] = $debug;
    }

    send_json($status, $payload);
}

function require_method(array $allowed): string
{
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

    if (!in_array($method, $allowed, true)) {
        header('Allow: ' . implode(', ', $allowed));
        send_error(405, 'Метод не поддерживается');
    }

    return $method;
}

function read_json_body(): array
{
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

    if (stripos($contentType, 'application/json') !== 0) {
        send_error(415, 'Ожидается тело запроса в формате JSON (Content-Type: application/json)');
    }

    $raw = (string) file_get_contents('php://input');
    $decoded = json_decode($raw, false);

    if (!is_object($decoded)) {
        send_error(400, 'Тело запроса должно быть JSON-объектом');
    }

    $data = json_decode($raw, true);

    return is_array($data) ? $data : [];
}

set_exception_handler(static function (Throwable $e): never {
    error_log('Gastro Chef API error: ' . $e->getMessage());

    $debugMessage = null;
    try {
        $config = load_config();
        if (!empty($config['debug'])) {
            $debugMessage = $e->getMessage();
        }
    } catch (Throwable) {
        $debugMessage = null;
    }

    send_error(500, 'Внутренняя ошибка сервера', [], $debugMessage);
});