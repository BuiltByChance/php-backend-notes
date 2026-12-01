# 03 · 函数边界、闭包与生成器

读一个批处理函数时，先检查它接收哪些参数，再追踪它会改写哪些变量，以及工作发生在调用时还是遍历时。本章用任务队列逐项验证。

在仓库根目录运行下列命令。[配套脚本](../examples/03-functions.php)中的五组实验均使用本地固定输入，可反复运行。

```sh
php examples/03-functions.php
```

## 1. 调用方如何绑定参数

`pageBounds(int $page = 1, int $size = 20)` 接受默认参数以及命名实参。函数用 `($page - 1) * $size` 求起始偏移。调用方使用命名实参后，参数名就成为它依赖的接口。对长度可变的金额列表，声明中的 `...` 收集实参，调用中的 `...` 展开列表。[PHP 手册 · 函数参数](https://www.php.net/manual/zh/functions.arguments.php)

| 第 1 组调用 | 预期结果 |
| --- | --- |
| `pageBounds(size: 5)` | `['offset' => 0, 'limit' => 5]` |
| `pageBounds(size: 5, page: 3)` | `['offset' => 10, 'limit' => 5]` |
| `totalCents(...[150, 240, 100])` | `490`。在函数内 `$items` 是三个整数的数组 |
| `totalCents()` | 空数组求和得到 `0` |

## 2. 找到写回调用方的位置

`withJob(array $queue, string $job)` 修改自己的数组并返回它。`enqueue(array &$queue, string $job)` 直接对传入的变量追加元素。例中的队列只含字符串。阅读参数签名便能发现第二个函数的副作用。[PHP 手册 · 函数参数](https://www.php.net/manual/zh/functions.arguments.php) · [引用](https://www.php.net/manual/zh/language.references.whatdo.php)

让初始队列只含 `'收单'`。调用 `withJob($queue, '校验')` 返回两项，外部队列仍为一项。调用 `enqueue($queue, '校验')` 后，外部队列变成 `['收单', '校验']`。

遍历也可能建立引用。第 2 组的第二个实验给每项重试次数加一。循环结束时 `$attempt` 仍与最后一个数组元素关联，`unset` 解除这个变量的关联。随后把 `99` 赋给同名变量，数组保持 `[1, 3]`。可在本地临时注释掉 `unset` 再运行，此项的实际值会变成 `[1, 99]`。[PHP 手册 · foreach 和引用](https://www.php.net/manual/zh/control-structures.foreach.php)

```php
foreach ($attempts as &$attempt) {
    ++$attempt;
}
unset($attempt);
```

## 3. 判断变量活多久

普通函数有自己的局部作用域。用 `static` 声明的局部变量会在同一次脚本执行的多次调用间保留其值。第 3 组让外部 `$sequence` 初值为 `100`，函数内部另设 `static $sequence = 0`。连续调用两次得到 `1`、`2`，外部变量仍为 `100`。重新执行整个 CLI 脚本，局部序号又从 `1` 开始。[PHP 手册 · 变量作用域](https://www.php.net/manual/zh/language.variables.scope.php)

## 4. 注册回调时，决定捕获哪个值

注册折扣规则时门槛是 1000 分，执行回调前调整到 2000 分。箭头函数自动按值捕获此处的标量。传统闭包用 `use (&$threshold)` 显式引用外部变量，可以读到更新后的门槛。[PHP 手册 · 匿名函数](https://www.php.net/manual/zh/functions.anonymous.php) · [箭头函数](https://www.php.net/manual/zh/functions.arrow.php)

```php
$threshold = 1000;
$initialRule = static fn (int $cents): bool => $cents >= $threshold;
$currentRule = static function (int $cents) use (&$threshold): bool {
    return $cents >= $threshold;
};
$threshold = 2000;
```

第 4 组把同一笔 1500 分的订单送给两个回调。`$initialRule(1500)` 返回 `true`，`$currentRule(1500)` 返回 `false`。可把捕获改成 `use ($threshold)` 再预测第二个回调的结果。

## 5. 观察批处理在何时读取下一项

`pendingJobIds(3, $recordRead)` 用 `yield` 每次交出一个任务 ID，并保留循环进度。实验在每次 `yield` 前记录 ID，因而可以直接观察生产方做了多少工作。数据源在本例中也是按需产生 ID 的。真实任务若先把全表读入数组，仅在下游使用 `yield` 仍会承担上游数组的内存成本。[PHP 手册 · 生成器总览](https://www.php.net/manual/zh/language.generators.overview.php) · [生成器语法](https://www.php.net/manual/zh/language.generators.syntax.php)

| 第 5 组操作 | 读取记录 |
| --- | --- |
| 执行 `$jobs = pendingJobIds(3, $recordRead)` | `[]`，函数返回生成器对象 |
| 开始 `foreach`，消费前两项并 `break` | `[1, 2]` |
| 检查实际处理过的任务 | 也是 `[1, 2]`。生产方没有运行到第三次记录 |

## 合上笔记再答

1. 删除 `unset($attempt)` 后，在循环后对 `$attempt` 赋值会改到哪里？
2. 后续业务配置变更时，为什么同一个金额会让两个折扣规则给出不同结果？
3. 想验证导出器只读取了第一页的两行，应该在生产方的哪个位置记录读取次数？

<details>
<summary>核对答案</summary>

1. 会改到数组最后一个元素。循环会结束，变量上的引用关系仍然存在。
2. 按值捕获的标量是在定义时取得的旧门槛。按引用捕获的变量在回调执行时已有新值。
3. 在每次取到数据、即将 `yield` 之前记录。先检查创建生成器时计数为零，再检查消费两行后计数为二。若上游有分页预取，数据库读取量要另外在取页处测量。

</details>
