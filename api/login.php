<?php

declare(strict_types=1);

require_once __DIR__ . '/../server/auth.php';

require_method(['POST']);
require_csrf();

$input = read_json_body();
$errors = [];
$login = '';
$password = '';

if (!isset($input['login']) || !is_string($input['login']) || trim($input['login']) === '') {
    $errors['login'] = 'Введите логин';
} else {
    $login = strtolower(trim($input['login']));
}

// Пароль не обрезаем через trim(), чтобы не исказить его значение.
if (!isset($input['password']) || !is_string($input['password']) || $input['password'] === '') {
    $errors['password'] = 'Введите пароль';
} else {
    $password = $input['password'];
}

if ($errors !== []) {
    send_error(422, 'Заполните логин и пароль', $errors);
}

if (strlen($password) > 72 || strpos($password, "\0") !== false) {
    send_error(401, 'Неверный логин или пароль');
}

$pdo = db();
$statement = $pdo->prepare('SELECT id, login, name, password_hash FROM users WHERE login = :login');
$statement->execute(['login' => $login]);
$user = $statement->fetch();

if ($user === false || !password_verify($password, $user['password_hash'])) {
    send_error(401, 'Неверный логин или пароль');
}

$userId = (int) $user['id'];

if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
    $update = $pdo->prepare('UPDATE users SET password_hash = :hash WHERE id = :id');
    $update->execute([
        'hash' => password_hash($password, PASSWORD_DEFAULT),
        'id' => $userId,
    ]);
}

establish_login($userId);

send_json(200, [
    'user' => [
        'id' => $userId,
        'login' => $user['login'],
        'name' => $user['name'],
    ],
    'csrfToken' => $_SESSION['csrf'],
]);