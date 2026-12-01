<?php
declare(strict_types=1);

require dirname(__DIR__) . '/support/check.php';

function reserve(PDO $db, string $requestId, string $sku, int $quantity): void
{
    if ($quantity < 1) {
        throw new InvalidArgumentException('Quantity must be positive');
    }
    $db->beginTransaction();
    try {
        $debit = $db->prepare(
            'UPDATE stock SET available = available - :take WHERE sku = :sku AND available >= :required'
        );
        $debit->bindValue(':take', $quantity, PDO::PARAM_INT);
        $debit->bindValue(':sku', $sku);
        $debit->bindValue(':required', $quantity, PDO::PARAM_INT);
        $debit->execute();
        if ($debit->rowCount() !== 1) {
            throw new DomainException('Stock unavailable');
        }

        $insert = $db->prepare(
            'INSERT INTO reservations (request_id, sku, quantity) VALUES (:id, :sku, :quantity)'
        );
        $insert->bindValue(':id', $requestId);
        $insert->bindValue(':sku', $sku);
        $insert->bindValue(':quantity', $quantity, PDO::PARAM_INT);
        $insert->execute();
        $db->commit();
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $e;
    }
}

function stockRow(PDO $db, string $sku): array|false
{
    $lookup = $db->prepare('SELECT sku, available FROM stock WHERE sku = :sku');
    $lookup->execute(['sku' => $sku]);
    return $lookup->fetch(PDO::FETCH_ASSOC);
}

$db = new PDO('sqlite::memory:', null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_STRINGIFY_FETCHES => false,
]);
$db->exec('CREATE TABLE stock (sku TEXT PRIMARY KEY, available INTEGER NOT NULL CHECK (available >= 0))');
$db->exec('CREATE TABLE reservations (request_id TEXT PRIMARY KEY, sku TEXT NOT NULL, quantity INTEGER NOT NULL)');

$sku = "O'RING-7";
$seed = $db->prepare('INSERT INTO stock (sku, available) VALUES (:sku, :available)');
$seed->bindValue(':sku', $sku);
$seed->bindValue(':available', 5, PDO::PARAM_INT);
$seed->execute();
check('quoted SKU', ['sku' => $sku, 'available' => 5], stockRow($db, $sku));
check('absent SKU', false, stockRow($db, 'missing'));

reserve($db, 'r-001', $sku, 2);
check('committed stock', 3, stockRow($db, $sku)['available']);
$reservations = $db->query('SELECT request_id, quantity FROM reservations')->fetchAll(PDO::FETCH_ASSOC);
check('committed reservation', [['request_id' => 'r-001', 'quantity' => 2]], $reservations);

$error = null;
try {
    reserve($db, 'r-001', $sku, 1);
} catch (PDOException $e) {
    $error = $e::class;
}
check('duplicate request', PDOException::class, $error);
check('stock after rollback', 3, stockRow($db, $sku)['available']);

$error = null;
try {
    reserve($db, 'r-002', $sku, 4);
} catch (DomainException $e) {
    $error = $e->getMessage();
}
check('insufficient stock', 'Stock unavailable', $error);
check('stock after refusal', 3, stockRow($db, $sku)['available']);

$error = null;
try {
    reserve($db, 'r-003', $sku, -1);
} catch (InvalidArgumentException $e) {
    $error = $e->getMessage();
}
check('negative request', 'Quantity must be positive', $error);
check('stock after invalid quantity', 3, stockRow($db, $sku)['available']);
check('reservation count', 1, $db->query('SELECT COUNT(*) FROM reservations')->fetchColumn());
check('transaction is closed', false, $db->inTransaction());
