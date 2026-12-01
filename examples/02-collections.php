<?php
declare(strict_types=1);

require dirname(__DIR__) . '/support/check.php';

// 1. PHP 数组兼作列表和键值表，键的转换会影响记录数。
$customers = ['8' => '初次登记', '08' => '保留前导零', 8 => '修改后'];
check('键的转换和覆盖', [8 => '修改后', '08' => '保留前导零'], $customers);
check('客户表是映射', false, array_is_list($customers));

// 2. 给配置补缺省值、拼接普通列表，对重复键的处理不同。
$options = ['limit' => 10];
$defaults = ['limit' => 50, 'sort' => 'newest'];
check('配置补缺', ['limit' => 10, 'sort' => 'newest'], $options + $defaults);
check('合并时后面的字符串键覆盖', 50, array_merge($options, $defaults)['limit']);
check('合并时数字键重排', ['a', 'b'], array_merge([7 => 'a'], [7 => 'b']));
check('联合时保留左侧数字键', [7 => 'a'], [7 => 'a'] + [7 => 'b']);

// 3. 订单项被过滤之后，应根据 API 约定决定是否重新编号。
$quantities = [3, 0, 2];
$inStock = array_filter($quantities, static fn (int $qty): bool => $qty > 0);
check('过滤保留原键', [0, 2], array_keys($inStock));
check('有空档的数组编码为对象', '{"0":3,"2":2}', json_encode($inStock, JSON_THROW_ON_ERROR));
$list = array_values($inStock);
check('列表响应的 JSON', '[3,2]', json_encode($list, JSON_THROW_ON_ERROR));

// 4. 按金额排序，金额相同的订单保留输入次序。
$orders = [
    ['id' => 'A', 'cents' => 500],
    ['id' => 'B', 'cents' => 200],
    ['id' => 'C', 'cents' => 500],
];
usort($orders, static fn (array $a, array $b): int => $a['cents'] <=> $b['cents']);
check('按金额稳定排序', ['B', 'A', 'C'], array_column($orders, 'id'));

// 5. 内容长度与搜索位置均按字节解释。源文件使用 UTF-8。
$subject = '订单:42';
check('UTF-8 负载字节数', 9, strlen($subject));
check('前缀位于零偏移', 0, strpos($subject, '订单'));
check('分隔符的字节偏移', 6, strpos($subject, ':'));
check('查找失败的返回值', false, strpos($subject, '#'));
check('只需判断是否包含', true, str_contains($subject, '订单'));
