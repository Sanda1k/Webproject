<?php

declare(strict_types=1);

const ORDER_NAME_MIN = 2;
const ORDER_NAME_MAX = 50;
const ORDER_DAYS_MIN = 1;
const ORDER_DAYS_MAX = 30;

function find_categories(PDO $pdo): array
{
    $statement = $pdo->query(
        'SELECT slug AS id, title, description AS text, icon
         FROM categories
         ORDER BY sort_order ASC, id ASC'
    );

    return $statement->fetchAll();
}

function find_category_id(PDO $pdo, string $slug): ?int
{
    $statement = $pdo->prepare('SELECT id FROM categories WHERE slug = :slug');
    $statement->execute(['slug' => $slug]);
    $id = $statement->fetchColumn();

    return $id === false ? null : (int) $id;
}

function format_order(array $row): array
{
    return [
        'id' => (int) $row['id'],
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
        'SELECT o.id, o.start_date, o.days, o.test_day, o.created_at,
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
        'SELECT o.id, o.start_date, o.days, o.test_day, o.created_at,
                c.slug AS program, c.title AS program_title
         FROM orders AS o
         JOIN categories AS c ON c.id = o.category_id
         WHERE o.id = :id'
    );
    $statement->execute(['id' => $id]);
    $row = $statement->fetch();

    return $row === false ? null : format_order($row);
}

function validate_order(PDO $pdo, array $input): array
{
    $errors = [];
    $order = [];

    $name = $input['name'] ?? null;
    if (!is_string($name) || trim($name) === '') {
        $errors['name'] = 'Заполните имя';
    } else {
        $name = trim($name);
        $length = mb_strlen($name);

        if ($length < ORDER_NAME_MIN || $length > ORDER_NAME_MAX) {
            $errors['name'] = sprintf('Имя — от %d до %d символов', ORDER_NAME_MIN, ORDER_NAME_MAX);
        } else {
            $order['client_name'] = $name;
        }
    }

    $phone = $input['phone'] ?? null;
    if (!is_string($phone) || trim($phone) === '') {
        $errors['phone'] = 'Укажите номер телефона';
    } else {
        $phone = trim($phone);
        $digits = preg_replace('/\D/', '', $phone) ?? '';

        if (!preg_match('/^\+?[0-9\s\-\(\)]{10,22}$/', $phone) || strlen($digits) < 10 || strlen($digits) > 15) {
            $errors['phone'] = 'Введите корректный телефон (от 10 до 15 цифр)';
        } else {
            $order['phone'] = $phone;
        }
    }

    $program = $input['program'] ?? null;
    $categoryId = is_string($program) && trim($program) !== ''
        ? find_category_id($pdo, trim($program))
        : null;

    if ($categoryId === null) {
        $errors['program'] = 'Выберите существующую программу питания из списка';
    } else {
        $order['category_id'] = $categoryId;
    }

    $startDate = $input['startDate'] ?? $input['start_date'] ?? null;
    if (!is_string($startDate) || trim($startDate) === '') {
        $errors['start_date'] = 'Выберите дату начала доставки';
    } else {
        $startDate = trim($startDate);
        $parsedDate = DateTimeImmutable::createFromFormat('!Y-m-d', $startDate);
        $today = new DateTimeImmutable('today');

        if ($parsedDate === false || $parsedDate->format('Y-m-d') !== $startDate) {
            $errors['start_date'] = 'Укажите дату в формате ГГГГ-ММ-ДД';
        } elseif ($parsedDate < $today) {
            $errors['start_date'] = 'Дата начала доставки не может быть в прошлом';
        } else {
            $order['start_date'] = $startDate;
        }
    }

    $days = $input['days'] ?? null;
    if (!is_int($days)) {
        $errors['days'] = 'Укажите количество дней целым числом';
    } elseif ($days < ORDER_DAYS_MIN || $days > ORDER_DAYS_MAX) {
        $errors['days'] = sprintf('Количество дней — от %d до %d', ORDER_DAYS_MIN, ORDER_DAYS_MAX);
    } else {
        $order['days'] = $days;
    }

    $testDay = $input['testDay'] ?? $input['test_day'] ?? false;
    if (!is_bool($testDay)) {
        $errors['test_day'] = 'Некорректное значение опции тест-дня';
    } else {
        $order['test_day'] = $testDay ? 1 : 0;
    }

    $termsAgreed = $input['termsAgreed'] ?? $input['terms_agreed'] ?? false;
    if ($termsAgreed !== true) {
        $errors['terms_agreed'] = 'Подтвердите согласие с условиями сотрудничества';
    }

    return [$order, $errors];
}

function insert_order(PDO $pdo, array $order, int $userId): int
{
    $statement = $pdo->prepare(
        'INSERT INTO orders (category_id, client_name, phone, start_date, days, test_day, user_id)
         VALUES (:category_id, :client_name, :phone, :start_date, :days, :test_day, :user_id)'
    );

    $statement->execute([
        'category_id' => $order['category_id'],
        'client_name' => $order['client_name'],
        'phone' => $order['phone'],
        'start_date' => $order['start_date'],
        'days' => $order['days'],
        'test_day' => $order['test_day'],
        'user_id' => $userId,
    ]);

    return (int) $pdo->lastInsertId();
}