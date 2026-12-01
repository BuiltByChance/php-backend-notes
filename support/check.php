<?php
declare(strict_types=1);

function check(string $label, mixed $expected, mixed $actual): void
{
    if ($actual !== $expected) {
        throw new RuntimeException(sprintf(
            "%s\n  Expected: %s\n  Actual:   %s",
            $label,
            var_export($expected, true),
            var_export($actual, true)
        ));
    }

    echo 'OK ', $label, PHP_EOL;
}
