<?php

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';
start_app_session();

json_response([
    'success' => isset($_SESSION['facebook_user']),
    'user' => $_SESSION['facebook_user'] ?? null,
]);

