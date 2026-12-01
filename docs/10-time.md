# 10 · 把业务日期转换成查询区间

产品要求“统计纽约 3 月 10 日的收款”。数据库存 UTC，用户给的 `2024-03-10` 只表示当地日历上的一天。先决定日期所属时区，再计算当地当天与下一天的起点，最后把两个边界转换为 UTC。运行 [10-time.php](../examples/10-time.php)，对照它所使用的 [BusinessDay.php](../src/BusinessDay.php)。

```sh
composer install
php examples/10-time.php
```

## 校验日期输入

`BusinessDay::fromDate` 先要求四位年、两位月和两位日，再用 `createFromFormat('!Y-m-d', ...)` 解析。`!` 会重置未填写的字段，因此时分秒从午夜开始。解析器可以把越界的日数进位到下个月。将解析结果按同一格式写回，才能发现用户提交的日期发生了变化。[按格式创建日期](https://www.php.net/manual/zh/datetimeimmutable.createfromformat.php)

| 输入 | 预期 | 断言覆盖的原因 |
| --- | --- | --- |
| `2024-02-29` | 接受 | 闰年的 2 月有 29 天。 |
| `2024-02-30` | 拒绝 | 格式正确，但日期进位后无法按原样写回。 |
| `2024-2-01` | 拒绝 | 接口约定月、日均为两位。 |

## 跨越夏令时的一天有多少秒

`DateTimeImmutable::setTimezone` 返回新对象，表示的瞬间保持相同。`modify('tomorrow')` 从当地日历求下一天零点。实验里纽约进入夏令时时，UTC 偏移在一天内从 `-05:00` 变成 `-04:00`。[不可变日期对象](https://www.php.net/manual/zh/class.datetimeimmutable.php) · [转换时区](https://www.php.net/manual/zh/datetimeimmutable.settimezone.php) · [日期时间运算示例](https://www.php.net/manual/en/datetime.examples-arithmetic.php)

| 固定业务日期 | UTC 起点（含） | UTC 终点（不含） | 经过时间 |
| --- | --- | --- | --- |
| 纽约 2024-03-10 | 03-10 05:00 | 03-11 04:00 | 23 小时 |
| 纽约 2024-11-03 | 11-03 04:00 | 11-04 05:00 | 25 小时 |

在脚本中找到 `getTimestamp()` 的减法，将结果与 `23 * 3600`、`25 * 3600` 对照。`original timezone preserved` 还会检查转换后的原对象仍然带有纽约时区。下一章直接复用这两个边界做 SQL 查询。

## 回忆题

1. 直接用纽约春季切换当天的起点加 86400 秒作终点，会怎样？
2. 如果查询按毫秒记录，仍能使用“小于次日零点”吗？

<details><summary>核对答案</summary>

1. 终点会落到次日当地 01:00，把下一天的第一小时也统计进来。
2. 可以。把参数与列用统一的时区和精度表示，半开区间 `[start, end)` 就能覆盖最后一秒中的所有毫秒。

</details>
