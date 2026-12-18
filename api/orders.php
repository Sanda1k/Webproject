<?php

declare(strict_types=1);

require_once __DIR__ . '/../server/auth.php';
require_once __DIR__ . '/../server/orders.php';

$method = require_method(['GET', 'POST']);
$pdo = db();

if ($method === 'GET') {
    if (isset($_GET['id'])) {
        $id = filter_var($_GET['id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $order = $id === false ? null : find_order($pdo, $id);

        if ($order === null) {
            send_error(404, 'Заявка не найдена');
        }

        send_json(200, $order);
    }

    send_json(200, find_orders($pdo));
}

$user = require_user();
require_csrf();

$input = read_json_body();
[$order, $errors] = validate_order($pdo, $input);

if ($errors !== []) {
    send_error(422, 'Проверьте данные заказа', $errors);
}

$id = insert_order($pdo, $order, $user['id']);

header('Location: orders.php?id=' . $id);
send_json(201, find_order($pdo, $id));