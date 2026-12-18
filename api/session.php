<?php

declare(strict_types=1);

require_once __DIR__ . '/../server/auth.php';

require_method(['GET']);
start_app_session();

send_json(200, [
    'user' => current_user(),
    'csrfToken' => $_SESSION['csrf'],
]);