<?php
declare(strict_types=1);

require dirname(__DIR__) . '/support/http-response.php';

const UNIT_PRICE_CENTS = 350;
const MAX_QUANTITY = 20;

$method = $_SERVER['REQUEST_METHOD'];
if ($method === 'GET') {
    sendJson(200, ['unitPriceCents' => UNIT_PRICE_CENTS, 'maxQuantity' => MAX_QUANTITY]);
}
if ($method !== 'POST') {
    header('Allow: GET, POST');
    sendJson(405, ['error' => 'method_not_allowed']);
}

$contentType = explode(';', $_SERVER['CONTENT_TYPE'] ?? '', 2)[0];
if (strtolower(trim($contentType)) !== 'application/json') {
    sendJson(415, ['error' => 'expected_json']);
}

$raw = file_get_contents('php://input');
if ($raw === false) {
    sendJson(500, ['error' => 'body_read_failed']);
}
try {
    $payload = json_decode($raw, associative: false, flags: JSON_THROW_ON_ERROR);
} catch (JsonException) {
    sendJson(400, ['error' => 'invalid_json']);
}

$quantity = $payload->quantity ?? null;
if (!is_int($quantity) || $quantity < 1 || $quantity > MAX_QUANTITY) {
    sendJson(422, ['error' => 'invalid_quantity']);
}

sendJson(200, ['quantity' => $quantity, 'totalCents' => $quantity * UNIT_PRICE_CENTS]);
