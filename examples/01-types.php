<?php
declare(strict_types=1);

require dirname(__DIR__) . '/support/check.php';

// 1. 分页参数来自查询字符串，先验证业务范围，再交给有类型的函数。
function nextPage(int $page): int
{
    return $page + 1;
}

$query = ['page' => '2', 'offset' => '0'];
check('原始页码是字符串', 'string', get_debug_type($query['page']));
$range = ['options' => ['min_range' => 1, 'max_range' => 100]];
$page = filter_var($query['page'], FILTER_VALIDATE_INT, $range);
check('合法页码转换为整数', 2, $page);
check('下一页', 3, nextPage($page));
check('拒绝超出范围的页码', false, filter_var('101', FILTER_VALIDATE_INT, $range));
check('拒绝带有尾缀的页码', false, filter_var('2x', FILTER_VALIDATE_INT, $range));

$caught = false;
try {
    nextPage($query['page']);
} catch (TypeError) {
    $caught = true;
}
check('严格调用拒绝字符串页码', true, $caught);

// 2. 同一对输入能产生不同的比较结果。
check('宽松比较数字字符串', true, 2 == '2');
check('严格比较同时检查类型', false, 2 === '2');
check('零字符串转布尔', false, (bool) $query['offset']);
check('false 字样转布尔', true, (bool) 'false');
check('按布尔文本解析开关', false, filter_var('false', FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE));
check('无法识别的开关', null, filter_var('perhaps', FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE));

// 3. 缺省、显式清空和有效的零值在更新接口中各有含义。
$patch = ['label' => null, 'offset' => 0];
check('缺失的键使用默认值', 20, $patch['limit'] ?? 20);
check('空值使用默认值', '普通', $patch['label'] ?? '普通');
check('零偏移保留', 0, $patch['offset'] ?? 20);
check('简写三元对零取默认值', 20, $patch['offset'] ?: 20);
check('isset 遇到 null', false, isset($patch['label']));
check('显式清空可由键存在性识别', true, array_key_exists('label', $patch));
check('缺失的键', false, array_key_exists('limit', $patch));

// 4. 配送系统中的内部状态码和导入文件中的文本状态码。
function describeStatus(int|string $code): string
{
    return match ($code) {
        1 => '已发货',
        '1' => '待转换的文本',
        default => '未知',
    };
}

check('整数状态分支', '已发货', describeStatus(1));
check('字符串状态分支', '待转换的文本', describeStatus('1'));
check('未知状态分支', '未知', describeStatus(9));

// 5. 本例只处理人民币分，金额和数量均在整数范围内。
check('浮点加法存在表示误差', false, (0.1 + 0.2) === 0.3);
check('按分结算订单', 3_747, 1_249 * 3);
