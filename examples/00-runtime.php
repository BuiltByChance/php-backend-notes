<?php
declare(strict_types=1);

require dirname(__DIR__) . '/support/check.php';

check('cli entry point', 'cli', PHP_SAPI);
check('supported language level', true, PHP_VERSION_ID >= 80300 && PHP_VERSION_ID < 90000);

// Preserve the timezone so the rest of this process can keep using it.
$original = date_default_timezone_get();
try {
    date_default_timezone_set('Asia/Shanghai');
    check('timezone in this process', '1970-01-01 08:00', date('Y-m-d H:i', 0));
} finally {
    date_default_timezone_set($original);
}
check('timezone restored', $original, date_default_timezone_get());
