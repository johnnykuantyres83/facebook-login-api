<?php

declare(strict_types=1);

function load_env_file(string $path): void
{
    if (!is_file($path)) {
        return;
    }

    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return;
    }

    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }

        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value);

        if ($key === '') {
            continue;
        }

        if (
            (str_starts_with($value, '"') && str_ends_with($value, '"')) ||
            (str_starts_with($value, "'") && str_ends_with($value, "'"))
        ) {
            $value = substr($value, 1, -1);
        }

        if (getenv($key) === false) {
            putenv($key . '=' . $value);
            $_ENV[$key] = $value;
        }
    }
}

load_env_file(__DIR__ . '/.env');

function env(string $key, ?string $default = null): ?string
{
    $value = getenv($key);
    if ($value === false || $value === '') {
        return $default;
    }
    return $value;
}

function app_config(): array
{
    return [
        'app_name' => env('APP_NAME', 'Facebook Login API'),
        'app_base_url' => rtrim((string) env('APP_BASE_URL', 'http://localhost/facebook-login-api/public'), '/'),
        'facebook_app_id' => env('FACEBOOK_APP_ID', ''),
        'facebook_app_secret' => env('FACEBOOK_APP_SECRET', ''),
        'facebook_graph_version' => env('FACEBOOK_GRAPH_VERSION', 'v19.0'),
        'session_name' => env('SESSION_NAME', 'facebook_login_api'),
    ];
}

function start_app_session(): void
{
    $config = app_config();

    if (session_status() === PHP_SESSION_NONE) {
        session_name($config['session_name']);
        session_start();
    }
}

function json_response(array $payload, int $statusCode = 200): void
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function request_json(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return [];
    }

    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function curl_json(string $url, array $headers = [], ?array $postFields = null): array
{
    if (!function_exists('curl_init')) {
        return ['ok' => false, 'error' => 'cURL extension is required.'];
    }

    $ch = curl_init($url);
    $curlHeaders = array_merge(['Accept: application/json'], $headers);

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_HTTPHEADER => $curlHeaders,
    ]);

    if ($postFields !== null) {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postFields));
    }

    $body = curl_exec($ch);
    $error = curl_error($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($body === false) {
        return ['ok' => false, 'error' => $error ?: 'Unknown cURL error.', 'status' => $status];
    }

    $decoded = json_decode($body, true);
    if (!is_array($decoded)) {
        $decoded = ['raw' => $body];
    }

    return ['ok' => $status >= 200 && $status < 300, 'status' => $status, 'data' => $decoded];
}

function require_facebook_config(): array
{
    $config = app_config();
    if ($config['facebook_app_id'] === '' || $config['facebook_app_secret'] === '') {
        json_response([
            'success' => false,
            'error' => 'Facebook app credentials are not configured.',
        ], 500);
    }

    return $config;
}

