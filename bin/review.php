<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$selection = $argv[1] ?? null;
if ($argc > 2 || ($selection !== null && !preg_match('/^[0-9]{2}$/D', $selection))) {
    fwrite(STDERR, "Usage: php bin/review.php [chapter number, e.g. 06]\n");
    exit(2);
}

$pattern = $root . '/examples/' . ($selection ?? '[0-9][0-9]') . '-*.php';
$examples = glob($pattern);
if (!$examples) {
    fwrite(STDERR, "No matching chapter. See the chapter list in README.md.\n");
    exit(2);
}

foreach ($examples as $example) {
    echo PHP_EOL, '== ', basename($example), ' ==', PHP_EOL;
    $command = [PHP_BINARY];
    if ($ini = php_ini_loaded_file()) {
        array_push($command, '-c', $ini);
    }
    array_push($command, '-d', 'error_reporting=-1', '-d', 'display_errors=stderr', $example);
    $process = proc_open($command, [STDIN, STDOUT, STDERR], $pipes, $root);
    if (!is_resource($process)) {
        fwrite(STDERR, "Cannot start PHP CLI.\n");
        exit(1);
    }
    $exitCode = proc_close($process);
    if ($exitCode !== 0) {
        exit(1);
    }
}
echo PHP_EOL, 'PASS ', count($examples), ' chapter(s)', PHP_EOL;
