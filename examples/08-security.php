<?php
declare(strict_types=1);

require dirname(__DIR__) . '/support/check.php';
require dirname(__DIR__) . '/support/http-lab.php';

$sample = 'demo-only-long-passphrase';
$stored = password_hash($sample, PASSWORD_DEFAULT);
check('密码匹配', true, password_verify($sample, $stored));
check('密码不匹配', false, password_verify('some-other-value', $stored));
check('当前密码策略', false, password_needs_rehash($stored, PASSWORD_DEFAULT));
$exampleHash = password_hash($sample, PASSWORD_BCRYPT, ['cost' => 10]);
check('调整 bcrypt 开销', true, password_needs_rehash($exampleHash, PASSWORD_BCRYPT, ['cost' => 11]));

$displayName = 'R&D <HQ> "Lin"';
$escaped = htmlspecialchars($displayName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
check('HTML 文本输出', '<p>R&amp;D &lt;HQ&gt; &quot;Lin&quot;</p>', "<p>$escaped</p>");

withHttpServer(function (string $base): void {
    $url = $base . '/preferences.php';
    [$status, $headers, $initial] = requestJson($url);
    check('会话初始值', [200, 'zh-CN'], [$status, $initial['locale']]);
    $parts = array_map('trim', explode(';', $headers['set-cookie']));
    $cookie = array_shift($parts);
    check('会话标识', true, str_starts_with($cookie, 'PHPNOTES='));
    $attributes = array_map('strtolower', $parts);
    check('HttpOnly', true, in_array('httponly', $attributes, true));
    check('SameSite', true, in_array('samesite=lax', $attributes, true));
    check('随机令牌格式', 1, preg_match('/^[a-f0-9]{64}$/D', $initial['csrf']));

    $form = ["Cookie: $cookie", 'Content-Type: application/x-www-form-urlencoded'];
    [$status, , $body] = requestJson($url, 'POST', $form, 'locale=en');
    check('缺少令牌', [403, 'invalid_csrf'], [$status, $body['error']]);
    [, , $body] = requestJson($url, 'GET', ["Cookie: $cookie"]);
    check('拒绝写入后重读', 'zh-CN', $body['locale']);

    $fields = ['csrf' => $initial['csrf'], 'locale' => 'en'];
    [, , $otherSession] = requestJson($url);
    $otherToken = http_build_query(['csrf' => $otherSession['csrf'], 'locale' => 'en']);
    [$status] = requestJson($url, 'POST', $form, $otherToken);
    check('不同会话的令牌', 403, $status);

    $invalidLocale = http_build_query(['csrf' => $initial['csrf'], 'locale' => 'other']);
    [$status, , $body] = requestJson($url, 'POST', $form, $invalidLocale);
    check('偏好值范围', [422, 'invalid_locale'], [$status, $body['error']]);
    [$status, , $body] = requestJson($url, 'POST', $form, http_build_query($fields));
    check('合法修改偏好', [200, 'en'], [$status, $body['locale']]);
    [, , $body] = requestJson($url, 'GET', ["Cookie: $cookie"]);
    check('相同 Cookie 重读', 'en', $body['locale']);
    [, , $body] = requestJson($url);
    check('独立会话', 'zh-CN', $body['locale']);
});
