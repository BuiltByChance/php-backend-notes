<?php
declare(strict_types=1);

require dirname(__DIR__) . '/support/check.php';

// 1. 参数绑定、默认值以及不定长实参。
function pageBounds(int $page = 1, int $size = 20): array
{
    return ['offset' => ($page - 1) * $size, 'limit' => $size];
}

function totalCents(int ...$items): int
{
    return array_sum($items);
}

check('命名实参跳过默认参数', ['offset' => 0, 'limit' => 5], pageBounds(size: 5));
check('参数可按名称交换顺序', ['offset' => 10, 'limit' => 5], pageBounds(size: 5, page: 3));
check('列表展开并汇总', 490, totalCents(...[150, 240, 100]));
check('空实参列表', 0, totalCents());

// 2. 值传递保留调用方的数组；显式引用参数允许写回。
function withJob(array $queue, string $job): array
{
    $queue[] = $job;
    return $queue;
}

function enqueue(array &$queue, string $job): void
{
    $queue[] = $job;
}

$queue = ['收单'];
check('返回新队列', ['收单', '校验'], withJob($queue, '校验'));
check('值参数保留原队列', ['收单'], $queue);
enqueue($queue, '校验');
check('引用参数修改调用方', ['收单', '校验'], $queue);

$attempts = [0, 2];
foreach ($attempts as &$attempt) {
    ++$attempt;
}
unset($attempt);
$attempt = 99;
check('解除循环变量引用后可复用变量名', [1, 3], $attempts);

// 3. 函数内静态局部变量在当前脚本的后续调用间保留。
function nextSequence(): int
{
    static $sequence = 0;
    return ++$sequence;
}

$sequence = 100;
check('静态局部变量首次调用', 1, nextSequence());
check('静态局部变量再次调用', 2, nextSequence());
check('同名的外部变量独立', 100, $sequence);

// 4. 折扣门槛可能在回调注册之后调整。
$threshold = 1_000;
$initialRule = static fn (int $cents): bool => $cents >= $threshold;
$currentRule = static function (int $cents) use (&$threshold): bool {
    return $cents >= $threshold;
};
$threshold = 2_000;
check('箭头函数捕获定义时的标量值', true, $initialRule(1_500));
check('闭包按引用读取新门槛', false, $currentRule(1_500));

// 5. 消费者要到下一个 ID 时，生产者才做下一次工作。
function pendingJobIds(int $lastId, callable $recordRead): Generator
{
    for ($id = 1; $id <= $lastId; ++$id) {
        $recordRead($id);
        yield $id;
    }
}

$readIds = [];
$jobs = pendingJobIds(3, static function (int $id) use (&$readIds): void {
    $readIds[] = $id;
});
check('创建生成器时无读取', [], $readIds);
$handled = [];
foreach ($jobs as $id) {
    $handled[] = $id;
    if (count($handled) === 2) {
        break;
    }
}
check('只处理两项', [1, 2], $handled);
check('提前退出后第三项未读取', [1, 2], $readIds);
