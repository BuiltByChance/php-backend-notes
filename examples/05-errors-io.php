<?php
declare(strict_types=1);

require dirname(__DIR__) . '/support/check.php';

final class InvalidQuantity extends UnexpectedValueException {}

function openBatchFile()
{
    $stream = tmpfile();
    if ($stream === false) {
        throw new RuntimeException('Cannot open a temporary file');
    }
    return $stream;
}

/** @param resource $stream This function takes ownership of the temporary file. */
function importQuantities($stream, string $contents): array
{
    try {
        if (fwrite($stream, $contents) !== strlen($contents)) {
            throw new RuntimeException('Incomplete batch file');
        }
        if (!rewind($stream)) {
            throw new RuntimeException('Cannot rewind the batch file');
        }

        $rows = 0;
        $units = 0;
        while (($line = fgets($stream)) !== false) {
            ++$rows;
            $quantity = filter_var(rtrim($line, "\r\n"), FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 0],
            ]);
            if ($quantity === false) {
                throw new InvalidQuantity("Invalid quantity on line {$rows}");
            }
            $units += $quantity;
        }
        if (!feof($stream)) {
            throw new RuntimeException('Reading stopped before the end of the file');
        }
        return ['rows' => $rows, 'units' => $units];
    } finally {
        fclose($stream);
    }
}

$valid = openBatchFile();
check('final zero without newline', ['rows' => 2, 'units' => 7], importQuantities($valid, "7\n0"));
check('closed after return', false, is_resource($valid));

$empty = openBatchFile();
check('empty batch', ['rows' => 0, 'units' => 0], importQuantities($empty, ''));

$invalid = openBatchFile();
$message = null;
try {
    importQuantities($invalid, "7\n-1\n3");
} catch (InvalidQuantity $e) {
    $message = $e->getMessage();
}
check('invalid row reported', 'Invalid quantity on line 2', $message);
check('closed after throw', false, is_resource($invalid));
