<?php

declare(strict_types=1);

function find_categories(PDO $pdo): array
{
    $statement = $pdo->query(
        'SELECT slug AS id, title, description AS text, icon
         FROM categories
         ORDER BY sort_order ASC, id ASC'
    );

    return $statement->fetchAll();
}

function format_order(array $row): array
{
    return [
        'id' => (int) $row['id'],
        'name' => $row['client_name'],
        'phone' => $row['phone'],
        'program' => $row['program'],
        'programTitle' => $row['program_title'],
        'startDate' => $row['start_date'],
        'days' => (int) $row['days'],
        'testDay' => (bool) $row['test_day'],
        'createdAt' => $row['created_at'],
    ];
}

function find_orders(PDO $pdo, int $limit = 10): array
{
    $statement = $pdo->prepare(
        'SELECT o.id, o.client_name, o.phone, o.start_date, o.days, o.test_day, o.created_at,
                c.slug AS program, c.title AS program_title
         FROM orders AS o
         JOIN categories AS c ON c.id = o.category_id
         ORDER BY o.created_at DESC, o.id DESC
         LIMIT :limit'
    );
    $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
    $statement->execute();

    return array_map('format_order', $statement->fetchAll());
}

function find_order(PDO $pdo, int $id): ?array
{
    $statement = $pdo->prepare(
        'SELECT o.id, o.client_name, o.phone, o.start_date, o.days, o.test_day, o.created_at,
                c.slug AS program, c.title AS program_title
         FROM orders AS o
         JOIN categories AS c ON c.id = o.category_id
         WHERE o.id = :id'
    );
    $statement->execute(['id' => $id]);
    $row = $statement->fetch();

    return $row === false ? null : format_order($row);
}