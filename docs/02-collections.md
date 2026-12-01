# 02 · 数组、列表与字符串

同一种 PHP 数组可以保存按 ID 索引的客户，也可以保存按位置排列的商品。把它交给过滤、合并或 JSON 编码函数之前，先确定调用方是否依赖原来的键。

在仓库根目录执行以下命令，再按编号阅读[配套脚本](../examples/02-collections.php)。可以修改输入并重跑。断言会在实际值和预期值出现差异时停止。

```sh
php examples/02-collections.php
```

## 1. 预测键的类型和覆盖

PHP 数组是有序映射，键可以是整数或字符串。一些表示十进制整数的字符串在插入时会变成整数键，因此业务编号中的前导零值得单独测试。[PHP 手册 · 数组](https://www.php.net/manual/zh/language.types.array.php) · [array_is_list](https://www.php.net/manual/zh/function.array-is-list.php)

```php
$customers = ['8' => '初次登记', '08' => '保留前导零', 8 => '修改后'];
```

第 1 组预期只有两项。整数键 `8` 对应 `'修改后'`，字符串键 `'08'` 对应 `'保留前导零'`。此时 `array_is_list($customers)` 为 `false`。列表要求按顺序拥有从零开始的连续整数键。

## 2. 补配置还是拼列表

分页接口希望“客户端提交的 limit 优先，未提交的 sort 取默认值”。把客户端选项放在 `+` 左边即可。处理数组合并时，先预测输入的键是数字还是字符串，再按业务选择操作。[PHP 手册 · 数组联合](https://www.php.net/manual/zh/language.operators.array.php) · [array_merge](https://www.php.net/manual/zh/function.array-merge.php)

| 第 2 组输入 | 操作 | 预期 |
| --- | --- | --- |
| 左侧 `['limit' => 10]`，右侧 `['limit' => 50, 'sort' => 'newest']` | `$options + $defaults` | 保留 `limit=10`，补入 `sort='newest'` |
| 同上 | `array_merge($options, $defaults)` | 同名字符串键被后一个覆盖，得到 `limit=50` |
| `[7 => 'a']` 和 `[7 => 'b']` | `array_merge` | 数字键依次重排，得到 `[0 => 'a', 1 => 'b']` |
| 同上 | `+` | 重复键保留左值，得到 `[7 => 'a']` |

## 3. 过滤后保持 API 的 JSON 形状

库存数量原为 `[3, 0, 2]`，接口只返回正数。过滤后如果直接编码，客户端会收到一个对象。下面的两行分别验证过滤后的键，以及明确转回列表之后的 JSON。[PHP 手册 · array_filter](https://www.php.net/manual/zh/function.array-filter.php) · [json_encode](https://www.php.net/manual/zh/function.json-encode.php)

```php
$inStock = array_filter([3, 0, 2], static fn (int $qty): bool => $qty > 0);
array_keys($inStock);                                    // [0, 2]
json_encode($inStock, JSON_THROW_ON_ERROR);              // {"0":3,"2":2}
json_encode(array_values($inStock), JSON_THROW_ON_ERROR); // [3,2]
```

`array_filter` 保留原键。这里 `array_values` 重建了从零开始的连续键。若这些键原本就是订单 ID，应保留映射并在接口契约中说明。

## 4. 按金额稳定排序

`usort` 原地修改输入并重新编号。比较器返回负整数、零或正整数。第 4 组的比较器为 `$a['cents'] <=> $b['cents']`。金额相同时返回零，PHP 8 的排序会为这样的记录保留原顺序。[PHP 手册 · usort](https://www.php.net/manual/zh/function.usort.php)

| 按输入顺序的订单 | 按金额升序排列 |
| --- | --- |
| A 为 500 分、B 为 200 分、C 为 500 分 | `['B', 'A', 'C']` |

订单 ID 存在行内，因而重排数组下标之后仍可用 `array_column($orders, 'id')` 取回。

## 5. 区分零位置、未找到和字节长度

PHP 的字符串是字节序列。脚本以 UTF-8 保存，`'订单:42'` 中两个汉字各占三个字节，其余三个 ASCII 字符各占一个字节。因此 `strlen` 适合计量序列化负载的字节数。对需要位置的搜索，用 `!== false` 判断是否命中。只关心是否包含时可以直接使用 `str_contains`。[PHP 手册 · strlen](https://www.php.net/manual/zh/function.strlen.php) · [strpos](https://www.php.net/manual/zh/function.strpos.php) · [str_contains](https://www.php.net/manual/zh/function.str-contains.php)

| 第 5 组对 `'订单:42'` 的操作 | 预期返回值 |
| --- | --- |
| `strlen` | `9` |
| 查找 `'订单'`、`':'` 的位置 | `0`、`6` |
| 查找 `'#'` 的位置 | `false` |
| `str_contains($subject, '订单')` | `true` |

## 合上笔记再答

1. 客户端要求空库存项被剔除且 JSON 顶层为数组，在哪一步重建索引？
2. 两个数组都用整数订单 ID 作键，重复时以左侧为准。如何合并？
3. `if (strpos($subject, '订单'))` 为什么会漏掉匹配？

<details>
<summary>核对答案</summary>

1. 先用 `array_filter` 过滤，再在编码前调用 `array_values`。
2. 用数组联合 `$left + $right`。它保留左侧冲突项，且保留原数字键。
3. 此处命中位置是整数零，布尔判断会转为假。用 `strpos(...) !== false`，或者直接用 `str_contains`。

</details>
