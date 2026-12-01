# 05 · 逐行导入、异常与资源释放

批次文件每行记录一个非负库存数量。假设文件的最后一个字节是 `0`，后面没有换行。导入函数能读到几行？假如第二行的值无效，临时文件还开着吗？

在仓库根目录运行[批次导入实验](../examples/05-errors-io.php)。脚本每次创建独立的临时文件，只需系统临时目录可写。

```sh
php examples/05-errors-io.php
```

## 1. 写完临时文件，再从头读

`openBatchFile()` 用 `tmpfile()` 创建读写文件并检查返回值。随后把流交给 `importQuantities()`，由后者负责关闭。写入会推进文件位置，所以程序用 `rewind()` 将游标移回开头。对这个小文件，写入字节数必须等于 `strlen($contents)`，部分写入会让导入立即失败。[PHP 手册 · tmpfile](https://www.php.net/manual/en/function.tmpfile.php) · [fwrite](https://www.php.net/manual/en/function.fwrite.php) · [rewind](https://www.php.net/manual/en/function.rewind.php)

实验 `final zero without newline` 写入 `"7\n0"` 三个字节，读回两行，总数量为 `7`。可以在本地临时去掉整段 `rewind` 检查再运行，第一项就会失败，因为游标已经停在文件末尾。恢复该段可继续后面的实验。

## 2. 区分“读到了 0”与“读取结束”

```php
while (($line = fgets($stream)) !== false) {
    // 此处的 $line 可能是字符串 "0"。
}
```

`fgets()` 读到的字符串可能包含行尾换行符。最后一行仅包含 `"0"` 时，这个字符串在布尔上下文里的值为假。`!== false` 可以保留这行。代码去掉行尾换行，再用 `FILTER_VALIDATE_INT` 和 `min_range` 转成非负整数。转换失败和有效整数 `0` 也用严格比较区分。循环结束后，若 `feof()` 仍为假，示例会报告读取提前中断。某些流错误也会使 `feof()` 返回真，所以仅凭它无法断定读取完整。[PHP 手册 · fgets](https://www.php.net/manual/en/function.fgets.php) · [feof](https://www.php.net/manual/en/function.feof.php) · [验证过滤器](https://www.php.net/manual/en/filter.constants.php)

| 实验检查 | 文件内容 | 预期返回值 |
| --- | --- | --- |
| `final zero without newline` | 第一行 `7`，最后一行 `0`，没有末尾换行 | `['rows' => 2, 'units' => 7]` |
| `empty batch` | 零字节 | `['rows' => 0, 'units' => 0]` |

## 3. 用异常传递失败原因，用 finally 管理句柄

`InvalidQuantity` 继承自 `UnexpectedValueException`。遇到负数量时，导入函数抛出带行号的异常，当次调用不会返回部分汇总。调用方只捕获 `InvalidQuantity`，保留读写失败的 `RuntimeException` 向外传播。临时文件由 `finally` 统一关闭。正常 `return` 和抛出异常都会先经过此处。[PHP 手册 · 异常与 finally](https://www.php.net/manual/en/control-structures.finally.php)

| 实验检查 | 操作 | 预期观察 |
| --- | --- | --- |
| `closed after return` | 完成有效批次后执行 `is_resource($valid)` | `false`，文件已关闭 |
| `invalid row reported` | 导入三行 `7`、`-1`、`3` | 捕获 `Invalid quantity on line 2` |
| `closed after throw` | 捕获上一项异常后检查原句柄 | `false`，异常路径也已关闭文件 |

上述实验用 `is_resource()` 观察句柄的生命周期。对已关闭的流，它返回 `false`。[PHP 手册 · is_resource](https://www.php.net/manual/en/function.is-resource.php)

## 合上笔记后回答

1. 若循环条件改成 `while ($line = fgets($stream))`，为什么“总数量正确”不足以证明导入正确？
2. 把 `fclose()` 写在 `return` 前一行，哪条测试会揭示问题？
3. 要检查输入文件能否正确处理空内容，可以用哪些结果区分空文件和只有一个 `0` 的文件？

<details>
<summary>核对答案</summary>

1. 丢掉最后的 `0` 不会改变总数，但行数从 2 变成了 1。若还检查文件结束状态，也可能报告提前中断。
2. `closed after throw`。遇到非法行后，执行流程直接转入异常处理，跳过普通返回路径。
3. 两者总数都是 0，行数分别为 0 和 1。可以把 `empty batch` 的输入改为 `'0'` 来验证。

</details>
