<?php

declare(strict_types=1);

require_once __DIR__ . '/../server/json.php';
require_once __DIR__ . '/../server/orders.php';

require_method(['GET']);

send_json(200, find_categories(db()));