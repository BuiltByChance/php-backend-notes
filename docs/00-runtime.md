# 00 · 先确认是哪一个 PHP 在运行

同一台机器可以有多个 PHP。排查“网页能查库，定时任务却报找不到驱动”时，先在运行定时任务的环境中核对解释器版本、它加载的配置文件和它可用的数据库驱动。本章示例见 [00-runtime.php](../examples/00-runtime.php)。

## 识别解释器与扩展

在仓库根目录运行以下命令。`php --ini` 会列出主配置和额外扫描的配置文件，`php -m` 会列出该进程已加载的模块。`PDO::getAvailableDrivers()` 可以进一步回答 SQLite 驱动是否可用。[PHP CLI 选项](https://www.php.net/manual/zh/features.commandline.options.php) · [PHP 配置文件](https://www.php.net/manual/zh/configuration.file.php) · [PDO 可用驱动](https://www.php.net/manual/zh/pdo.getavailabledrivers.php)

```sh
php -v
php --ini
php -m
php -r "echo PHP_SAPI, PHP_EOL, implode(',', PDO::getAvailableDrivers()), PHP_EOL;"
php examples/00-runtime.php
```

预期第一条显示 PHP 8.3 或更高的 8.x CLI，第四条第一行为 `cli`、第二行包含 `sqlite`。文件路径和其他驱动随机器而异。脚本检查 CLI 身份及最低版本，成功时可以看到 `OK cli entry point`。部署到 FPM 时，它有自己的启动环境和配置加载过程。CLI 的输出只能说明这次命令的环境。

## 观察一次配置覆盖的作用域

下列命令都格式化 Unix 时间戳 `0`。只改进程参数，观察同一时刻在两个时区分别显示什么。[命令行参数 `-d`](https://www.php.net/manual/zh/features.commandline.options.php) · [默认时区](https://www.php.net/manual/zh/function.date-default-timezone-set.php)

```sh
php -d date.timezone=UTC -r "echo date('c', 0), PHP_EOL;"
php -d date.timezone=Asia/Shanghai -r "echo date('c', 0), PHP_EOL;"
```

预期依次得到 `1970-01-01T00:00:00+00:00` 和 `1970-01-01T08:00:00+08:00`。打开脚本，找到 `finally`。脚本在同一个进程里暂时设为上海时区，随后恢复进入实验时的默认时区。`OK timezone restored` 验证恢复后的实际值。这个习惯对长期运行多个作业的 CLI 进程尤其重要。

## 回忆题

1. `php -m` 有 `PDO`，足以说明 SQLite 查询能运行吗？
2. 如何在不改磁盘上 `php.ini` 的情况下，复现 UTC 时区的输出？

<details><summary>核对答案</summary>

1. 还要有 `pdo_sqlite`。可以让 PDO 自己列出驱动，查看结果中是否含 `sqlite`。
2. 使用上面的 `php -d date.timezone=UTC ...`。覆盖只在这次启动的进程中生效。

</details>
