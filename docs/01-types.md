# 01 · 请求参数、类型与分支

列表接口收到 `page=2&offset=0`。页码要进入整数运算，偏移量零要保留。如果客户端还允许清空标签，处理更新时就要区分“请求没带标签”和“标签值为 `null`”。

在仓库根目录运行以下命令。打开[配套脚本](../examples/01-types.php)，每一节的编号对应脚本中的注释。每个 `OK` 表示实际值与写在检查中的预期值、类型都相同。

```sh
php examples/01-types.php
```

## 1. 在入口解析页码

脚本用 `['page' => '2']` 模拟查询参数。先用整数过滤器检查整段输入和业务范围，再把结果交给 `nextPage(int $page): int`。合法输入给出整数。失败用 `=== false` 识别。在允许零的整数域中，这种判断也能保留合法的 `0`。[PHP 手册 · 类型声明](https://www.php.net/manual/zh/language.types.declarations.php) · [filter_var](https://www.php.net/manual/zh/function.filter-var.php) · [验证过滤器](https://www.php.net/manual/zh/filter.constants.php)

```php
$range = ['options' => ['min_range' => 1, 'max_range' => 100]];
$page = filter_var('2', FILTER_VALIDATE_INT, $range);  // int(2)
```

| 实验输入 | 可观察结果 |
| --- | --- |
| 先解析 `'2'`，再调用 `nextPage` | `3` |
| 解析 `'101'`、`'2x'` | 两次均为 `false` |
| 从声明 `strict_types=1` 的示例文件直接调用 `nextPage('2')` | 捕获 `TypeError` |

对这里的用户定义函数，**调用处所在文件**决定标量参数是否采用严格类型规则。把 `strict_types` 只写在函数定义文件头，并不能让其他文件的调用自动变严格。[PHP 手册 · 严格类型](https://www.php.net/manual/zh/language.types.declarations.php#language.types.declarations.strict)

## 2. 比较 ID，解析布尔开关

`2 == '2'` 会执行宽松比较，得到 `true`。`2 === '2'` 同时检查类型，得到 `false`。业务层若约定 ID 是整数，可以在入口统一类型，然后用 `===` 比较。布尔上下文也有自己的转换规则，尤其要注意查询字符串。[PHP 手册 · 比较运算符](https://www.php.net/manual/zh/language.operators.comparison.php) · [布尔类型](https://www.php.net/manual/zh/language.types.boolean.php)

| 脚本中的表达式或输入 | 结果 | 在接口中的含义 |
| --- | --- | --- |
| `(bool) '0'` | `false` | 单用真假判断会丢失零偏移 |
| `(bool) 'false'` | `true` | 只有空字符串和 `'0'` 在字符串转布尔时为假 |
| `'false'` 交给 `FILTER_VALIDATE_BOOL` | `false` | 识别为关闭 |
| `'perhaps'` 使用同一过滤器并加 `FILTER_NULL_ON_FAILURE` | `null` | 可以单独报告开关值无效 |

示例只验证给定的字符串。入口还需要按接口约定确定哪些字段必须提供。[PHP 手册 · 布尔验证过滤器](https://www.php.net/manual/zh/filter.constants.php)

## 3. 更新字段时保留零，识别清空

对 `$patch = ['label' => null, 'offset' => 0]`，先预测表中三行，再看脚本第 3 组。合并运算符 `??` 适合“缺失或空值时取默认值”。识别客户端是否提交了一个键，可以使用 `array_key_exists`。[PHP 手册 · null 合并运算符](https://www.php.net/manual/zh/language.operators.comparison.php#language.operators.comparison.coalesce) · [array_key_exists](https://www.php.net/manual/zh/function.array-key-exists.php)

| 键 | `isset($patch[$key])` | `array_key_exists($key, $patch)` | `??` 的默认值 | 最终结果 |
| --- | --- | --- | --- | --- |
| `'limit'` | `false` | `false` | `20` | `20` |
| `'label'` | `false` | `true` | `'普通'` | `'普通'` |
| `'offset'` | `true` | `true` | `20` | `0` |

脚本也对照了 `$patch['offset'] ?: 20`，结果为 `20`。简写三元在左侧转布尔为假时选右侧。

## 4. 用 match 翻译状态码

`describeStatus(int|string $code)` 声明了两种允许的输入类型。函数用 `return match ($code) { ... };` 返回命中分支的值。分支按 `===` 匹配，命中后结束，因此导入时可以分别处理整数状态和文本状态。[PHP 手册 · match](https://www.php.net/manual/zh/control-structures.match.php)

| 输入 | 第 4 组的预期返回值 |
| --- | --- |
| `1` | `'已发货'` |
| `'1'` | `'待转换的文本'` |
| `9` | `'未知'`，由 `default` 分支产生 |

## 5. 用最小货币单位结算

PHP 常用的二进制浮点数只能近似表示某些十进制小数。第 5 组中 `(0.1 + 0.2) === 0.3` 得到 `false`。订单示例约定金额以人民币分保存，单价 `1249` 分乘以数量 `3`，结果为整数 `3747` 分。这个约定适用于金额精度固定、且运算结果仍在整数范围内的业务。[PHP 手册 · 浮点数精度](https://www.php.net/manual/zh/language.types.float.php#language.types.float.precision)

## 合上笔记再答

1. 调用方收到 `'2x'`，希望返回参数错误，哪一步可以拒绝它？
2. 更新接口约定 `label: null` 表示清空，省略 `label` 表示保留。如何选判断函数？
3. 客户端提交字符串 `'false'`，要区分关闭与拼写错误，如何表示两种结果？

<details>
<summary>核对答案</summary>

1. 在调用分页函数之前使用 `FILTER_VALIDATE_INT` 验证完整输入，用 `=== false` 识别失败。
2. 先调用 `array_key_exists('label', $patch)` 判断是否提交。存在时再读取其值，此时 `null` 就代表清空。
3. 使用 `FILTER_VALIDATE_BOOL` 配合 `FILTER_NULL_ON_FAILURE`。合法的关闭值为 `false`，无法识别的文本为 `null`。

</details>
