# 08 · 密码、HTML 输出与会话写入

验证登录密码、在 HTML 中显示姓名、接受浏览器提交的偏好，三种操作各有自己的检验条件。假设两个请求都提交 `locale=en`，一个只有会话 Cookie，另一个同时提交本会话的令牌，服务器分别会保存什么？

```sh
php examples/08-security.php
```

[实验脚本](../examples/08-security.php)先运行密码和 HTML 示例，再启动本地服务验证[语言偏好接口](../public/preferences.php)。每个成功检查打印 `OK`。HTTP 部分与[上一章](07-http.md)使用相同的本机环境，另需启用 PHP 会话支持。两章均可独立运行。

## 密码哈希如何验证和升级

注册时将 `password_hash($password, PASSWORD_DEFAULT)` 的完整返回值存入数据库。哈希包含验证所需的算法、参数和盐。默认算法可能随 PHP 版本演进，手册建议为哈希预留可扩展的空间，例如 255 字节。登录时把输入的明文和已存哈希一起交给 `password_verify()`。示例使用固定的练习口令，核对布尔结果。每次生成的哈希文本会随随机盐改变。[PHP 手册 · password_hash](https://www.php.net/manual/zh/function.password-hash.php) · [password_verify](https://www.php.net/manual/zh/function.password-verify.php)

| 实验 | 可观察的预期值 |
| --- | --- |
| 用原口令、另一口令分别验证同一哈希 | `true`、`false` |
| 用同一默认策略检查刚生成的哈希 | `password_needs_rehash()` 返回 `false` |
| 对实验中 cost 为 10 的 bcrypt 哈希检查目标 cost 11 | 返回 `true` |

最后一项模拟参数变更。实际登录流程先验证成功，再按新策略对本次输入重新哈希并更新存储。仅凭旧哈希无法完成这次升级。[PHP 手册 · password_needs_rehash](https://www.php.net/manual/zh/function.password-needs-rehash.php)

## 在输出位置对 HTML 编码

姓名 `R&D <HQ> "Lin"` 含有会被 HTML 解析器解释的字符。把原始姓名保存在数据层，在插入段落文本时调用 `htmlspecialchars($name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`。前一个标志同时处理单双引号，后一个标志为无效编码序列提供替代字符。这个函数适用于 HTML 文本等相应上下文。JavaScript、CSS、URL 有各自的编码规则。[PHP 手册 · htmlspecialchars](https://www.php.net/manual/zh/function.htmlspecialchars.php)

实验“HTML 文本输出”检查生成的源代码。浏览器解析实体后会原样显示姓名。

```html
<p>R&amp;D &lt;HQ&gt; &quot;Lin&quot;</p>
```

## 会话 Cookie 与 CSRF 令牌各管什么

首次 GET 调用 `session_start()` 后，PHP 用 Cookie 传递会话 ID，服务端保存实际数据。响应 JSON 返回当前偏好和该会话的随机令牌。实验读取响应里的 `Set-Cookie`，在后续请求中只回送 `名称=值`。启用 `use_only_cookies`、`use_strict_mode`，并观察初次响应的 `HttpOnly` 和 `SameSite=Lax`。前者限制脚本读取 Cookie，后者约束跨站请求携带 Cookie 的情形。本机示例走 HTTP，直接部署到 HTTPS 环境时应开启 `Secure`。结束 TLS 的反向代理需要相应的服务端配置。[PHP 手册 · session_start](https://www.php.net/manual/zh/function.session-start.php) · [会话安全配置](https://www.php.net/manual/zh/session.security.ini.php)

浏览器通常会在符合 Cookie 条件的请求中自动携带会话 ID。为了确认写操作来自持有本会话令牌的页面，接口用 `bin2hex(random_bytes(32))` 生成令牌，保存在 `$_SESSION` 中。POST 表单单独提交 `csrf`，服务端用 `hash_equals($stored, $submitted)` 核对，再校验 `locale` 的允许值。令牌随响应正文交给客户端，响应带 `Cache-Control: no-store`。这个偏好实验只区分匿名会话。涉及账户资源时仍需校验用户身份和资源权限。[PHP 手册 · random_bytes](https://www.php.net/manual/zh/function.random-bytes.php) · [hash_equals](https://www.php.net/manual/zh/function.hash-equals.php) · [OWASP · 同步令牌模式](https://cheatsheetseries.owasp.org/cheatsheets/Cross-Site_Request_Forgery_Prevention_Cheat_Sheet.html#synchronizer-token-pattern)

| 依次操作 | 可观察的预期值 |
| --- | --- |
| 第一次 GET | 默认 `zh-CN`，Cookie 名 `PHPNOTES`，令牌是 64 个十六进制字符 |
| 带 Cookie 提交 `locale=en`，省略令牌。再带相同 Cookie GET | POST 得到 403，重读仍为 `zh-CN` |
| 使用另一个会话的令牌提交 | 403 |
| 正确令牌，但语言是 `other` | 422，`invalid_locale` |
| 正确 Cookie 和令牌，提交 `locale=en` 后重读 | POST 为 200，相同 Cookie 查到 `en` |
| 全新客户端 GET | 显示初始值 `zh-CN` |

## 合上笔记自测

1. 注册时为同一口令生成两个哈希，为什么都能验证成功？
2. 用户把姓名改为 `A&B`，数据库和 HTML 源码应分别保存或输出什么？
3. 有效的 CSRF 令牌能否让任意语言代码通过？脚本怎样证明偏好确实跨请求保存？

<details>
<summary>核对答案</summary>

1. 每份哈希都含有自己的盐和算法信息。验证函数分别用它们核验同一个明文。
2. 数据库存原始 `A&B`。HTML 文本中输出 `A&amp;B`，浏览器显示为 `A&B`。
3. 令牌通过后还有允许值检查，`other` 会得到 422。写入 `en` 后再发一次 GET，相同 Cookie 读回 `en`。新会话仍是 `zh-CN`。

</details>
