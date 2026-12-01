<?php
declare(strict_types=1);

use Review\Amount;

require dirname(__DIR__) . '/support/check.php';
$autoload = dirname(__DIR__) . '/vendor/autoload.php';
if (!is_file($autoload)) {
    fwrite(STDERR, "Run composer install in the repository root first.\n");
    exit(1);
}
require $autoload;

check('class is lazy before new', false, class_exists(Amount::class, false));
$amount = new Amount(109);
check('class is loaded after new', true, class_exists(Amount::class, false));
check('amount 109 cents', '1.09', $amount->decimal());
check('zero cents', '0.00', (new Amount(0))->decimal());
try {
    new Amount(-1);
    $rejected = false;
} catch (InvalidArgumentException) {
    $rejected = true;
}
check('negative amount rejected', true, $rejected);
