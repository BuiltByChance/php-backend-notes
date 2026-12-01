# 09 · 从类名找到文件，从锁文件还原项目

跟踪一次 `new Amount(109)`，可以看到 PHP 如何解析类名、Composer 如何找到文件，以及构造函数如何检查金额。类的源码见 [Amount.php](../src/Amount.php)，自动加载配置见 [composer.json](../composer.json)，可执行断言见 [09-composer.php](../examples/09-composer.php)。

## 从干净的检出开始

```sh
composer install
composer check-platform-reqs --lock
php examples/09-composer.php
```

`install` 在有 [composer.lock](../composer.lock) 时使用锁定的依赖集合，并生成 `vendor/autoload.php`。本项目的 `packages` 为空，生成的加载器仍然有用。`check-platform-reqs --lock` 单独检查当前解释器和扩展是否满足锁文件里的平台要求。预期各行显示 `success`。要观察两次安装是否一致，在 Git 工作区再次执行 `composer install` 和 `git diff -- composer.lock`，最后一条输出应为空。[Composer 基本用法](https://getcomposer.org/doc/01-basic-usage.md) · [平台依赖检查](https://getcomposer.org/doc/03-cli.md#check-platform-reqs)

复习 `install` 和 `update` 的区别时，打开 `composer.json` 找到 `"php": "^8.3"`，这表示 `>=8.3.0 <9.0.0`。`update` 根据约束重新求解并写入锁文件。PHP 和扩展由系统提供，Composer 可以检查它们的版本。[版本约束](https://getcomposer.org/doc/articles/versions.md#caret-version-range-) · [平台依赖](https://getcomposer.org/doc/articles/composer-platform-dependencies.md)

## 跟踪第一次实例化

| 执行到这里 | 观察什么 |
| --- | --- |
| `use Review\Amount;` | 直接写 `Amount` 就会解析为 `Review\Amount`。`use` 为当前文件导入名字。 |
| `class_exists(Amount::class, false)` | 初始结果为 `false`。第二个参数关掉了这次探测可能触发的自动加载。 |
| `new Amount(109)` | 已注册的加载器把 `Review\` 前缀映射到 `src/`，读取 `src/Amount.php`。再次探测得到 `true`。 |
| `$amount->decimal()` | 得到字符串 `'1.09'`。整数分经过整除与取余生成两位小数，`0` 分得到 `'0.00'`，负数在构造时抛出异常。 |

PSR-4 要求类名的大小写与目录及文件名相符。在大小写敏感的文件系统上，这会直接决定类能否加载。`composer.json` 中的双反斜线是 JSON 对反斜线的转义。[PHP 命名空间导入](https://www.php.net/manual/zh/language.namespaces.importing.php) · [Composer 的 PSR-4 映射](https://getcomposer.org/doc/04-schema.md#psr-4) · [PSR-4 原文](https://www.php-fig.org/psr/psr-4/)

## 回忆题

1. 把 `class_exists` 的第二个参数从 `false` 改为 `true`，为什么第一个断言会失败？
2. 依照仓库的 PSR-4 规则，`Review\Billing\Receipt` 的文件应该放在哪里？

<details><summary>核对答案</summary>

1. 探测会调用 Composer 的加载器，类会在探测期间被加载，实际值变成 `true`。可以在本地改动第一处探测并重新运行，再还原这一行。
2. `src/Billing/Receipt.php`，类文件内声明 `namespace Review\Billing;`。

</details>
