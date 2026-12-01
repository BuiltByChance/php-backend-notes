# PHP 后端开发复习笔记

请求里的 `"0"` 应该怎样解析？扣库存后写预留记录失败，怎样回滚？纽约切换夏令时当天的收款报表应该包含哪几笔？每章都有一份能独立运行的 PHP 脚本，正文给出输入、预期结果和官方文档，章末可以展开答案自测。

## 先跑一个例子

需要 PHP 8.3 或更高的 8.x CLI 和 Git。下面的第一章使用 PHP 默认启用的 filter 扩展。

```sh
git clone https://github.com/BuiltByChance/php-backend-notes.git
cd php-backend-notes
php examples/01-types.php
```

找到 `OK 零偏移保留`。打开 [请求参数、类型与分支](docs/01-types.md)，预测把 `??` 改成 `?:` 后会发生什么，再对照 [示例代码](examples/01-types.php)。每行 `OK` 表示一次严格比较通过。如果结果有差异，脚本会报告预期值、实际值并以非零状态退出。

## 运行整套实验

准备 Composer 2 和 PHP 的 `filter`、`PDO`、`pdo_sqlite`、`session` 扩展。HTTP 实验会短暂使用本机回环端口和系统临时目录，需要 CLI 允许 `proc_open` 与 `allow_url_fopen`。所有数据由脚本生成，数据库使用 SQLite 内存模式。[PHP 安装手册](https://www.php.net/manual/zh/install.php) · [Composer 官方安装说明](https://getcomposer.org/download/)

```sh
composer install
composer check-platform-reqs --lock
php bin/review.php
```

已在 Windows 上使用 PHP 8.3.37 和 8.5.13 分别跑通全部 129 项检查。最后一行为 `PASS 12 chapter(s)`。单独复习数据库可运行 `php bin/review.php 06`，也可以直接执行 `php examples/06-data.php`。编号 09–11 的脚本使用 Composer 生成的加载器。遇到 `could not find driver`，先执行 `php --ini` 确认 CLI 读取的配置，再运行 `php -r "print_r(PDO::getAvailableDrivers());"` 检查其中是否有 `sqlite`。[PHP 命令行选项](https://www.php.net/manual/zh/features.commandline.options.php) · [PDO_SQLITE](https://www.php.net/manual/zh/ref.pdo-sqlite.php)

## 复习路线

先根据“先预测”一栏写下结果，再运行右侧脚本。第一轮按顺序走通。第二轮优先重做预测错的题。

| 章 | 笔记 | 先预测 | 运行的代码 |
| --- | --- | --- | --- |
| 00 | [运行环境与配置](docs/00-runtime.md) | 两次 CLI 调用格式化同一时间戳，为何相差八小时？ | [00-runtime.php](examples/00-runtime.php) |
| 01 | [请求参数、类型与分支](docs/01-types.md) | 字段缺失、显式 `null`、整数 `0` 在 PATCH 中怎么区分？ | [01-types.php](examples/01-types.php) |
| 02 | [数组、列表与字符串](docs/02-collections.md) | 过滤掉中间元素后，JSON 会出现 `[]` 还是 `{}`？ | [02-collections.php](examples/02-collections.php) |
| 03 | [函数、闭包与生成器](docs/03-functions.md) | 只消费前两项，生成器会读取第三项吗？ | [03-functions.php](examples/03-functions.php) |
| 04 | [订单对象、枚举与接口](docs/04-domain.md) | 把运费策略改为免邮后，订单总额会变成多少？ | [04-domain.php](examples/04-domain.php) |
| 05 | [文件导入、异常与资源释放](docs/05-errors-io.md) | 文件最后一行只有 `0` 且无换行，应计入几行？ | [05-errors-io.php](examples/05-errors-io.php) |
| 06 | [PDO 与库存事务](docs/06-data.md) | 扣库存后第二次写入触发主键冲突，库存还剩多少？ | [06-data.php](examples/06-data.php) |
| 07 | [HTTP 请求与 JSON 报价](docs/07-http.md) | 请求体里 `2` 与 `"2"` 分别收到哪种状态码？ | [07-http.php](examples/07-http.php) |
| 08 | [密码、输出编码与会话](docs/08-security.md) | 带着自己的 Cookie，提交另一个会话的令牌会怎样？ | [08-security.php](examples/08-security.php) |
| 09 | [Composer 与 PSR-4](docs/09-composer.md) | `use`、`ClassName::class`、`new` 中哪一步触发自动加载？ | [09-composer.php](examples/09-composer.php) |
| 10 | [业务日期与时区](docs/10-time.md) | 纽约 2024-03-10 的两个当地零点相隔多少小时？ | [10-time.php](examples/10-time.php) |
| 11 | [按营业日导出收款 CSV](docs/11-report.md) | 四条边界流水中哪些进入报表，备注里的逗号如何保存？ | [11-report.php](examples/11-report.php) |

排查**请求校验**问题可回看 01 → 02 → 07，检查**写入一致性**可回看 04 → 05 → 06，复习**对账与导出**可回看 03 → 09 → 10 → 11。

## 查阅依据

语言与标准库以 PHP 官方手册为主。依赖管理以 Composer 文档为准，自动加载规则对照 PHP-FIG 的 PSR-4 原文。各章的具体规则都在对应实验旁标有来源。[PHP 语言参考](https://www.php.net/manual/zh/langref.php) · [PHP 版本支持周期](https://www.php.net/supported-versions.php) · [Composer 文档](https://getcomposer.org/doc/) · [PSR-4](https://www.php-fig.org/psr/psr-4/)
