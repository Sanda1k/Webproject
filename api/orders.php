<?php

declare(strict_types=1);

require_once __DIR__ . '/../server/json.php';
require_once __DIR__ . '/../server/orders.php';

$method = require_method(['GET']);
$pdo = db();

if ($method === 'GET' && isset($_GET['id'])) {
    $id = filter_var($_GET['id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $order = $id === false ? null : find_order($pdo, $id);

    if ($order === null) {
        send_error(404, 'Заявка не найдена');
    }

    send_json(200, $order);
}

send_json(200, find_orders($pdo));