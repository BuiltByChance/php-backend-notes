# 07 · 从 HTTP 请求到 JSON 报价

一件商品单价 350 分，每次报价接受 1 至 20 件。客户端发来 `{"quantity":2}` 和 `{"quantity":"2"}` 时，接口该怎么回应？先写下两种情况的状态码，再从仓库根目录运行实验。

```sh
php examples/07-http.php
```

[报价接口](../public/quote.php)读取真实 HTTP 请求。[实验脚本](../examples/07-http.php)在随机本地端口启动 PHP，既核对状态码和响应头，也把收到的 JSON 解码后逐项比较。成功时每项输出一行 `OK`。实验需要启用 `proc_open`、`allow_url_fopen`，并允许监听回环地址。

## 方法和媒体类型

`GET /quote.php` 查询定价规则，`POST /quote.php` 提交数量并试算金额。入口读取 `$_SERVER['REQUEST_METHOD']` 分派方法。对已知资源发送 `DELETE` 会得到 405，响应头 `Allow` 列出它接受的方法。这里的 POST 只进行计算，成功返回 200。[PHP 手册 · 服务器变量](https://www.php.net/manual/zh/reserved.variables.server.php) · [RFC 9110 · 405 与 Allow](https://www.rfc-editor.org/rfc/rfc9110.html#section-15.5.6)

POST 先检查请求的 `Content-Type`。媒体类型后可带参数，所以脚本先取分号前的一段。PHP 会为标准 POST 表单填充 `$_POST`。这个接口接收 JSON，必须从 `php://input` 读取原始请求体。[PHP 手册 · 表单变量](https://www.php.net/manual/zh/reserved.variables.post.php) · [PHP 手册 · 输入流](https://www.php.net/manual/zh/wrappers.php.php)

| 实验中的请求 | 预期结果 |
| --- | --- |
| GET | 200，`unitPriceCents` 为 350，`maxQuantity` 为 20 |
| DELETE | 405，`Allow: GET, POST` |
| POST 表单 `quantity=2` | 415，错误标识 `expected_json` |
| POST，`Content-Type: application/json; charset=utf-8`，正文 `{"quantity":2}` | 200，`totalCents` 为 700 |

## 解码、校验、响应

`json_decode(..., associative: false, flags: JSON_THROW_ON_ERROR)` 将 JSON 对象解码为对象，语法错误抛出 `JsonException`。有效 JSON 也可以是数组、字符串或 `null`。解析成功后，代码单独读取 `quantity`，使用 `is_int` 和上下界检查约束业务输入。通过后才用整数分计算总额。[PHP 手册 · json_decode](https://www.php.net/manual/zh/function.json-decode.php)

| 以 JSON 媒体类型 POST 的正文 | 预期结果 | 哪一步决定结果 |
| --- | --- | --- |
| `{"quantity":` | 400，`invalid_json` | JSON 解码失败 |
| `{"quantity":"2"}` | 422，`invalid_quantity` | 字段是字符串 |
| `[2]` | 422，`invalid_quantity` | 缺少约定的对象字段 |
| `{"quantity":21}` | 422，`invalid_quantity` | 数值超过上限 |
| `{"quantity":2}` | 200，`{"quantity":2,"totalCents":700}` | 2 × 350 分 |

[响应函数](../support/http-response.php)先编码正文，再调用 `http_response_code()`、`header()`，最后输出并结束请求。这样编码失败时还来得及处理响应，也避免某个失败分支继续计算。实验的“响应媒体类型”检查实际收到的 `Content-Type: application/json; charset=utf-8`。[PHP 手册 · json_encode](https://www.php.net/manual/zh/function.json-encode.php) · [发送响应头](https://www.php.net/manual/zh/function.header.php) · [设置响应码](https://www.php.net/manual/zh/function.http-response-code.php) · [RFC 9110 · 422](https://www.rfc-editor.org/rfc/rfc9110.html#section-15.5.21)

## 手动发一次请求

在仓库根目录启动开发服务器。浏览器打开 `http://127.0.0.1:8080/quote.php` 可以查看定价规则。另开终端发 POST，然后把数量改为 0 重试，预期状态变为 422。完成后在服务终端按 Ctrl+C。[PHP 手册 · 内置开发服务器](https://www.php.net/manual/zh/features.commandline.webserver.php)

```sh
php -S 127.0.0.1:8080 -t public
```

**Bash**

```sh
curl -i -H 'Content-Type: application/json' --data '{"quantity":2}' http://127.0.0.1:8080/quote.php
```

**PowerShell 7 及以上**

```powershell
Invoke-WebRequest -SkipHttpErrorCheck -Method Post -Uri 'http://127.0.0.1:8080/quote.php' -ContentType 'application/json' -Body '{"quantity":2}'
```

## 合上笔记自测

1. 客户端声称发送 JSON，但正文是 `quantity=2`。哪个阶段会处理它？
2. 如果改成先对输入做 `(int)` 转换，再检查范围，表中哪组测试最先暴露契约变化？

<details>
<summary>核对答案</summary>

1. 媒体类型检查通过，解码阶段抛出异常，响应 400。把请求类型改成表单则会提前得到 415。
2. JSON 字符串 `"2"` 会被强制转换为整数 2，错误地得到 200。调用方原来可以依赖 422 发现字段类型错误。

</details>
