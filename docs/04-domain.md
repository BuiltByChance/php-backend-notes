# 04 · 用类型表达订单规则

一件商品单价 1,200 分，买两件并选择加急配送，结账金额是多少？这个例子把计算拆成商品行、配送方式和运费规则三个部分。运行前，先预测普通配送、加急配送和免运费三种结果。

在仓库根目录运行完整的[订单实验](../examples/04-domain.php)。

```sh
php examples/04-domain.php
```

输出中每行 `OK` 后面都是下面能在源码中搜索到的检查名。

## 1. 创建对象时建立约束

`CartLine` 的构造参数带有可见性，PHP 会为它们声明并初始化同名属性。这叫构造器属性提升。单价与数量都有 `int` 声明，但 `0` 也是整数，所以构造器单独检查数量至少为 1。检查放在构造阶段，`subtotalCents()` 就可以直接做乘法。例子用整数分表示价格，全程没有货币单位转换。[PHP 手册 · 构造器和属性提升](https://www.php.net/manual/en/language.oop5.decon.php)

| 实验检查 | 操作 | 预期 |
| --- | --- | --- |
| `line subtotal` | `(new CartLine(1200, 2))->subtotalCents()` | `2400` 分 |
| `zero quantity rejected` | 构造 `new CartLine(1200, 0)` | 抛出 `InvalidArgumentException` |

## 2. 冻结报价输入

类上的 `readonly` 使它的实例属性具有只读语义。已经构造好的商品行可以公开读取数量，再次给它的数量属性赋值时，PHP 抛出 `Error`。这条规则约束的是属性本身的写入。本例的两个属性都是整数。[PHP 手册 · readonly 类](https://www.php.net/manual/en/language.oop5.basic.php) · [PHP 手册 · readonly 属性](https://www.php.net/manual/en/language.oop5.properties.php)

在 `readonly reassignment` 处，把已有的 `$line->quantity` 赋为 `3`，检查捕获的类型为 `Error`。紧接着的 `quantity after failed write` 仍读到 `2`。这两步分别验证写入被拒绝和原始报价数据得到保留。

## 3. 把输入字符串转换为有限的配送方式

`enum Delivery: string` 把持久化的字符串与代码中的枚举成员对应起来。`Delivery::tryFrom('express')` 返回 `Delivery::Express`。输入 `'overnight'` 时返回 `null`。实验里的检查名是 `parse delivery` 和 `unknown delivery`。在 HTTP 入口完成这一步，下游的方法就能直接要求一个 `Delivery` 参数。[PHP 手册 · 有底层值的枚举](https://www.php.net/manual/en/language.enumerations.backed.php)

运费表使用 `match` 表达式。它按严格相等匹配，命中后返回该分支的值。这里为两个成员分别写出运费，并省略 `default`。实验 `all delivery rates` 遍历 `Delivery::cases()`，预期得到 `['standard' => 300, 'express' => 800]`。可以在本地加一行 `case Pickup = 'pickup';` 再运行，遍历到新成员时会抛出 `UnhandledMatchError`。这样，新增的配送方式会提醒维护者补上运费规则。[PHP 手册 · match](https://www.php.net/manual/en/control-structures.match.php)

## 4. 在构造器中传入运费规则

`Checkout` 接受实现了 `ShippingRates` 的对象，通过 `private` 属性保存它，对外提供 `totalCents()`。接口写明 `centsFor(Delivery $delivery): int`，由调用方选择 `CarrierRates` 或 `FreeShipping`。这种从外部传入协作对象的写法就是构造器依赖注入。[PHP 手册 · 对象接口](https://www.php.net/manual/en/language.oop5.interfaces.php) · [PHP 手册 · 可见性](https://www.php.net/manual/en/language.oop5.visibility.php)

| 实验检查 | 商品小计 | 传入的规则与配送方式 | 预期结账金额 |
| --- | ---: | --- | ---: |
| `carrier checkout` | 2,400 分 | 标准运费表，加急配送 | 3,200 分 |
| `free checkout` | 2,400 分 | 免运费，加急配送 | 2,400 分 |

## 合上笔记后回答

1. 调用方传入数量 `0`，哪个机制会拒绝？类型声明、只读属性，还是构造器里的范围检查？
2. 为什么验证未知配送值用 `tryFrom()`，而运费表里还要枚举全部成员？
3. 临时增加一个免运费活动，需要改 `Checkout::totalCents()` 的哪一行？

<details>
<summary>核对答案</summary>

1. 构造器里的范围检查抛出异常。`0` 满足 `int` 类型。
2. 输入边界需要处理任意字符串，未知值会得到 `null`。运费表接收已经验证过的成员，遍历全部成员可发现漏写的分支。
3. 计算方法无需修改。构造 `Checkout` 时传入 `new FreeShipping()` 即可。

</details>
