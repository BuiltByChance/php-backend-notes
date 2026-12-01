<?php
declare(strict_types=1);

use Review\Amount;
use Review\BusinessDay;

require dirname(__DIR__) . '/support/check.php';
require dirname(__DIR__) . '/vendor/autoload.php';

/** @return Generator<int, array{id: int, note: string, cents: int}> */
function paymentsInDay(PDO $db, BusinessDay $day): Generator
{
    $query = $db->prepare(
        'SELECT id, note, cents FROM payment
         WHERE paid_at >= :start AND paid_at < :end
         ORDER BY paid_at, id'
    );
    // Every stored timestamp uses the same fixed-width UTC format and second precision.
    $utc = new DateTimeZone('UTC');
    $query->execute([
        'start' => $day->start->setTimezone($utc)->format('Y-m-d H:i:s'),
        'end' => $day->end->setTimezone($utc)->format('Y-m-d H:i:s'),
    ]);
    try {
        while (($row = $query->fetch(PDO::FETCH_ASSOC)) !== false) {
            yield $row;
        }
    } finally {
        $query->closeCursor();
    }
}

function exportPayments(iterable $payments, $stream): void
{
    $write = static function (array $fields) use ($stream): void {
        if (fputcsv($stream, $fields, ',', '"', '', "\n") === false) {
            throw new RuntimeException('CSV write failed.');
        }
    };
    $write(['id', 'note', 'amount']);
    foreach ($payments as $payment) {
        $write([$payment['id'], $payment['note'], (new Amount($payment['cents']))->decimal()]);
    }
}

$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec('CREATE TABLE payment (id INTEGER PRIMARY KEY, paid_at TEXT, note TEXT, cents INTEGER)');
$insert = $db->prepare('INSERT INTO payment (id, paid_at, note, cents) VALUES (?, ?, ?, ?)');
foreach ([
    [1, '2024-03-10 04:59:59', 'earlier', 100],
    [2, '2024-03-10 05:00:00', 'coffee, dark', 605],
    [3, '2024-03-11 03:59:59', 'book', 2020],
    [4, '2024-03-11 04:00:00', 'next day', 300],
] as $row) {
    $insert->execute($row);
}

$zone = new DateTimeZone('America/New_York');
$stream = fopen('php://temp', 'w+b');
if ($stream === false) {
    throw new RuntimeException('Cannot open CSV stream.');
}
try {
    exportPayments(paymentsInDay($db, BusinessDay::fromDate('2024-03-10', $zone)), $stream);
    rewind($stream);
    check('csv header', ['id', 'note', 'amount'], fgetcsv($stream, null, ',', '"', ''));
    check('inclusive midnight and quoted field', ['2', 'coffee, dark', '6.05'], fgetcsv($stream, null, ',', '"', ''));
    check('final second included', ['3', 'book', '20.20'], fgetcsv($stream, null, ',', '"', ''));
    check('next midnight excluded', false, fgetcsv($stream, null, ',', '"', ''));
} finally {
    fclose($stream);
}

$empty = paymentsInDay($db, BusinessDay::fromDate('2024-03-15', $zone));
check('empty business day', [], iterator_to_array($empty));
