<?php
declare(strict_types=1);

require dirname(__DIR__) . '/support/check.php';
require dirname(__DIR__) . '/support/http-lab.php';

withHttpServer(function (string $base): void {
    $url = $base . '/quote.php';
    [$status, $headers, $body] = requestJson($url);
    check('GET 定价规则', [200, ['unitPriceCents' => 350, 'maxQuantity' => 20]], [$status, $body]);
    check('响应媒体类型', 'application/json; charset=utf-8', $headers['content-type']);

    [$status, $headers] = requestJson($url, 'DELETE');
    check('方法协商', [405, 'GET, POST'], [$status, $headers['allow']]);

    $json = ['Content-Type: application/json; charset=utf-8'];
    [$status, , $body] = requestJson($url, 'POST', $json, '{"quantity":2}');
    check('整数报价', [200, ['quantity' => 2, 'totalCents' => 700]], [$status, $body]);

    $cases = [
        ['表单媒体类型', ['Content-Type: application/x-www-form-urlencoded'], 'quantity=2', 415, 'expected_json'],
        ['JSON 语法', $json, '{"quantity":', 400, 'invalid_json'],
        ['JSON 数字字符串', $json, '{"quantity":"2"}', 422, 'invalid_quantity'],
        ['JSON 数组', $json, '[2]', 422, 'invalid_quantity'],
        ['数量上界', $json, '{"quantity":21}', 422, 'invalid_quantity'],
    ];
    foreach ($cases as [$label, $headers, $input, $expectedStatus, $expectedError]) {
        [$status, , $body] = requestJson($url, 'POST', $headers, $input);
        check($label, [$expectedStatus, $expectedError], [$status, $body['error']]);
    }
});
