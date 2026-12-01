# 11 · 综合实验 · 导出一个营业日的收款流水

给定纽约的营业日期，把当天的流水导出为 `id,note,amount` 三列 CSV。这个任务把 [事务与查询](06-data.md)、[自动加载](09-composer.md) 和 [时区边界](10-time.md) 串在一起。先手算下面四笔记录，再运行 [11-report.php](../examples/11-report.php)。

```sh
composer install
php examples/11-report.php
```

| ID | 入库时间（UTC） | 金额（分） | 应进入纽约 2024-03-10 的报表吗？ |
| --- | --- | ---: | --- |
| 1 | 03-10 04:59:59 | 100 | 否，开端前一秒 |
| 2 | 03-10 05:00:00 | 605 | 是，恰好在开端 |
| 3 | 03-11 03:59:59 | 2020 | 是，终点前一秒 |
| 4 | 03-11 04:00:00 | 300 | 否，属于次日 |

## 沿着一行数据走完导出过程

1. **确定结果集。** `paymentsInDay()` 使用 `paid_at >= :start AND paid_at < :end`，用 `ORDER BY paid_at, id` 给同一秒的记录确定次序。本例 SQLite 文本列统一存固定宽度的 UTC 秒值，字典序与时间序一致。这一前提也约束查询参数的格式。[SQLite 日期表示](https://www.sqlite.org/lang_datefunc.html) · [PDO::prepare](https://www.php.net/manual/zh/pdo.prepare.php)
2. **逐条取数。** 每次 `fetch(PDO::FETCH_ASSOC)` 取一行，用 `yield` 交给 CSV 写入端。空营业日的第一次 `fetch` 返回 `false`，生成器产出零行。消费完毕后关闭游标。本例验证了 PHP 应用层的逐行处理。数据库驱动自己的缓冲策略需按驱动核对。[PDOStatement::fetch](https://www.php.net/manual/en/pdostatement.fetch.php) · [生成器](https://www.php.net/manual/zh/language.generators.overview.php)
3. **写出并验证字段。** `Amount` 把 `605` 分格式化为 `6.05`，`fputcsv` 负责引用包含逗号的备注，`fgetcsv` 从头读回并检查三列。读写两端显式传入空字符串作为 `escape`，写入端指定换行符。这样复现时不依赖默认转义参数。[fputcsv](https://www.php.net/manual/en/function.fputcsv.php) · [fgetcsv](https://www.php.net/manual/en/function.fgetcsv.php)

脚本在内存 SQLite 中写入上述四行，将 CSV 写入临时流。预期读回的内容等价于下列文本，随后遇到文件末尾。临时流和数据库均随本次实验释放，重复运行会得到相同结果。

```csv
id,note,amount
2,"coffee, dark",6.05
3,book,20.20
```

## 修改边界，检验理解

将示例的 `paid_at < :end` 改为 `paid_at <= :end` 并重新运行。预测会失败的第一条断言，再对照异常中的 `Expected` 和 `Actual`。实验完毕可把比较符改回 `<`。

<details><summary>核对答案</summary>

`next midnight excluded` 会失败，因为本应读到文件末尾时又读出了 ID 4。如果按天重复导出，该条流水会被两天同时统计。若把 CSV 拼接改为手写逗号连接，ID 2 的备注还会导致一行被读成四列，而当前测试要求三列。

</details>
