<?php
declare(strict_types=1);

require dirname(__DIR__) . '/support/http-response.php';

$method = $_SERVER['REQUEST_METHOD'];
if (!in_array($method, ['GET', 'POST'], true)) {
    header('Allow: GET, POST');
    sendJson(405, ['error' => 'method_not_allowed']);
}

$started = session_start([
    'name' => 'PHPNOTES',
    'use_strict_mode' => true,
    'use_cookies' => true,
    'use_only_cookies' => true,
    'cookie_path' => '/preferences.php',
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
    'cookie_secure' => ($_SERVER['HTTPS'] ?? 'off') === 'on',
]);
if (!$started) {
    sendJson(500, ['error' => 'session_unavailable']);
}
header('Cache-Control: no-store');
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));

if ($method === 'GET') {
    sendJson(200, ['locale' => $_SESSION['locale'] ?? 'zh-CN', 'csrf' => $_SESSION['csrf']]);
}

$token = $_POST['csrf'] ?? null;
if (!is_string($token) || !hash_equals($_SESSION['csrf'], $token)) {
    sendJson(403, ['error' => 'invalid_csrf']);
}
$locale = $_POST['locale'] ?? null;
if (!in_array($locale, ['zh-CN', 'en'], true)) {
    sendJson(422, ['error' => 'invalid_locale']);
}

$_SESSION['locale'] = $locale;
sendJson(200, ['locale' => $locale]);
