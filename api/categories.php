<?php

declare(strict_types=1);

require __DIR__ . '/../server/db.php';

header('Content-Type: application/json; charset=utf-8');

$statement = db()->query(
    'SELECT slug AS id, title, description AS text, icon
     FROM categories
     ORDER BY sort_order ASC'
);

echo json_encode($statement->fetchAll(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);