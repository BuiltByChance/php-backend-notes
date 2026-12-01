# 06 · 用 PDO 保证库存和预留记录一致

仓库里有 5 个密封圈。第一次请求预留 2 个，随后同一个请求编号又到达一次。第二次扣减库存后，写预留表会触发唯一约束。怎样才能让最终库存仍是 3，预留表也恰好只有一条记录？

在仓库根目录运行[库存实验](../examples/06-data.php)。需要 PDO 和 `pdo_sqlite` 驱动，脚本使用 `sqlite::memory:`，库的生命周期与连接绑定。每次重新运行都从 5 个库存开始。[PHP 手册 · PDO_SQLITE 连接字符串](https://www.php.net/manual/en/ref.pdo-sqlite.connection.php)

```sh
php examples/06-data.php
```

## 1. 绑定数据，逐行取值

示例货号为 `O'RING-7`，本身就含有单引号。`prepare()` 先定义带 `:sku` 和 `:available` 的 SQL。`bindValue()` 传入原始货号，并以 `PDO::PARAM_INT` 传入库存数，最后 `execute()` 执行。占位符表示一个完整的数据值。表名、列名和排序方向由程序在构造 SQL 时确定。[PHP 手册 · prepare](https://www.php.net/manual/en/pdo.prepare.php) · [bindValue](https://www.php.net/manual/en/pdostatement.bindvalue.php)

`stockRow()` 用 `fetch(PDO::FETCH_ASSOC)` 取一行，以列名作为键。实验显式启用异常模式，并关闭 `ATTR_STRINGIFY_FETCHES`，使 SQLite 整数列按整数核对。查询未匹配任何行时，首次 `fetch()` 就返回 `false`。[PHP 手册 · fetch](https://www.php.net/manual/en/pdostatement.fetch.php) · [PDO 错误处理](https://www.php.net/manual/en/pdo.error-handling.php)

| 实验检查 | 输入 | 预期 |
| --- | --- | --- |
| `quoted SKU` | 按原始货号查找 | `['sku' => "O'RING-7", 'available' => 5]` |
| `absent SKU` | 按 `missing` 查找 | `false` |

## 2. 把库存前提写进更新语句

源码中的 `reserve()` 先验证请求数量大于零。随后在一条更新里同时检查和扣减库存，使两个动作由数据库一并判断。若应用先查询库存、稍后再无条件更新，两步之间库存可能已经变化。这里用两个不同的占位符绑定同一个数量。[PHP 手册 · 占位符](https://www.php.net/manual/en/pdo.prepare.php)

```sql
UPDATE stock SET available = available - :take
WHERE sku = :sku AND available >= :required
```

货号是主键，因此数量合法时，成功更新恰好影响一行。`rowCount()` 为 0 表示本次预留没有成功，可能是货号不存在，也可能是余量不足。示例用同一个业务异常表示这两种情况。取预留记录总数时，使用 `SELECT COUNT(*)` 再 `fetchColumn()`，这样结果不依赖驱动如何统计结果集行数。[PHP 手册 · rowCount](https://www.php.net/manual/en/pdostatement.rowcount.php) · [fetchColumn](https://www.php.net/manual/en/pdostatement.fetchcolumn.php)

## 3. 用事务把两次写入作为一个业务操作

`reserve()` 在扣库存前调用 `beginTransaction()`，扣减成功后再向预留表插入一行，两个操作都完成才 `commit()`。捕获 `Throwable` 后，先检查连接是否还在事务内。如果还在，就调用 `rollBack()`，随后重新抛出原异常，让调用方区分数据库约束和业务条件。建表操作在事务实验之前完成。[PHP 手册 · 事务和自动提交](https://www.php.net/manual/en/pdo.transactions.php)

下面的行按脚本实际顺序执行，共用同一连接。观察三列比只检查异常类型更能判断数据库里究竟保留了什么。

| 请求与检查 | 执行结果 | 操作后库存 | 操作后预留记录 |
| --- | --- | ---: | --- |
| `r-001` 要 2 个，见 `committed stock` 和 `committed reservation` | 两次写入提交 | 3 | 一条，`r-001` 的数量为 2 |
| 再用 `r-001` 要 1 个，见 `duplicate request` 和 `stock after rollback` | 扣减后，插入时主键冲突，抛出 `PDOException`，扣减回滚 | 3 | 仍为原记录 |
| `r-002` 要 4 个，见 `insufficient stock` 和 `stock after refusal` | 条件更新影响 0 行，抛出 `DomainException` | 3 | 仍为原记录 |
| `r-003` 要 -1 个，见 `negative request` 和 `stock after invalid quantity` | 参数校验抛出 `InvalidArgumentException` | 3 | 仍为原记录 |

脚本最后用 `reservation count` 核对总行数为 `1`，用 `transaction is closed` 核对连接的 `inTransaction()` 为 `false`。本例第二次使用相同编号时库存充足，因此会执行到插入并触发主键冲突。如果余量不足，条件更新会先抛出业务异常。若接口约定相同参数的重试可取回首次成功结果，还需要读取原预留记录并核对请求参数。

## 合上笔记后回答

1. 为什么收到库存不足异常就结束测试，还不能覆盖回滚的关键情形？
2. 若调用者传 `-1`，为什么仅靠 `available >= :required` 和表上的非负约束拦不住？
3. 两类操作都可能产生数值 0。更新时怎样判断失败？查询总数时怎样读出结果？

<details>
<summary>核对答案</summary>

1. 库存不足时，第一条更新就影响 0 行。重复请求能构造“第一条已写、第二条失败”的情形，再查询库存才能证明确实撤销了第一条写入。
2. 减去负数会增加库存，更新后的值仍满足非负约束，因此需要单独验证预留数量大于零。
3. 对这个条件更新检查 `rowCount() === 1`。计数查询从 `SELECT COUNT(*)` 的结果行用 `fetchColumn()` 取出数值。

</details>
