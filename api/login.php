<?php

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';
start_app_session();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['success' => false, 'error' => 'Method not allowed.'], 405);
}

$input = request_json();
if (!isset($input['access_token']) || trim((string) $input['access_token']) === '') {
    $input = array_merge($input, $_POST);
}

$accessToken = trim((string) ($input['access_token'] ?? ''));
if ($accessToken === '') {
    json_response(['success' => false, 'error' => 'Missing access_token.'], 400);
}

$config = require_facebook_config();
$version = $config['facebook_graph_version'];
$appId = $config['facebook_app_id'];
$appSecret = $config['facebook_app_secret'];

$debugUrl = sprintf(
    'https://graph.facebook.com/%s/debug_token?input_token=%s&access_token=%s',
    rawurlencode($version),
    rawurlencode($accessToken),
    rawurlencode($appId . '|' . $appSecret)
);

$debug = curl_json($debugUrl);
if (!$debug['ok']) {
    json_response([
        'success' => false,
        'error' => 'Unable to validate Facebook token.',
        'details' => $debug['data'] ?? $debug['error'] ?? null,
    ], 401);
}

$debugData = $debug['data']['data'] ?? null;
if (!is_array($debugData) || empty($debugData['is_valid'])) {
    json_response([
        'success' => false,
        'error' => 'Invalid Facebook token.',
        'details' => $debug['data'] ?? null,
    ], 401);
}

if (($debugData['app_id'] ?? '') !== $appId) {
    json_response([
        'success' => false,
        'error' => 'Facebook token was issued for a different app.',
    ], 401);
}

$meUrl = sprintf(
    'https://graph.facebook.com/%s/me?fields=id,name,email,picture.width(200).height(200)&access_token=%s',
    rawurlencode($version),
    rawurlencode($accessToken)
);

$profile = curl_json($meUrl);
if (!$profile['ok']) {
    json_response([
        'success' => false,
        'error' => 'Unable to fetch Facebook profile.',
        'details' => $profile['data'] ?? $profile['error'] ?? null,
    ], 401);
}

$user = $profile['data'];
$normalizedUser = [
    'id' => (string) ($user['id'] ?? ''),
    'name' => (string) ($user['name'] ?? ''),
    'email' => (string) ($user['email'] ?? ''),
    'picture' => (string) ($user['picture']['data']['url'] ?? ''),
];

if ($normalizedUser['id'] === '' || $normalizedUser['name'] === '') {
    json_response([
        'success' => false,
        'error' => 'Facebook profile data is incomplete.',
    ], 401);
}

$_SESSION['facebook_user'] = $normalizedUser;
$_SESSION['facebook_access_token'] = $accessToken;

json_response([
    'success' => true,
    'user' => $normalizedUser,
]);

