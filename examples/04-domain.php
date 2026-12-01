<?php
declare(strict_types=1);

require dirname(__DIR__) . '/support/check.php';

final readonly class CartLine
{
    public function __construct(public int $unitCents, public int $quantity)
    {
        if ($unitCents < 0 || $quantity < 1) {
            throw new InvalidArgumentException('Invalid price or quantity');
        }
    }

    public function subtotalCents(): int
    {
        return $this->unitCents * $this->quantity;
    }
}

enum Delivery: string
{
    case Standard = 'standard';
    case Express = 'express';
}

interface ShippingRates
{
    public function centsFor(Delivery $delivery): int;
}

final class CarrierRates implements ShippingRates
{
    public function centsFor(Delivery $delivery): int
    {
        return match ($delivery) {
            Delivery::Standard => 300,
            Delivery::Express => 800,
        };
    }
}

final class FreeShipping implements ShippingRates
{
    public function centsFor(Delivery $delivery): int
    {
        return 0;
    }
}

final class Checkout
{
    public function __construct(private readonly ShippingRates $rates) {}

    public function totalCents(CartLine $line, Delivery $delivery): int
    {
        return $line->subtotalCents() + $this->rates->centsFor($delivery);
    }
}

$line = new CartLine(1200, 2);
check('line subtotal', 2400, $line->subtotalCents());

$error = null;
try {
    new CartLine(1200, 0);
} catch (InvalidArgumentException $e) {
    $error = $e::class;
}
check('zero quantity rejected', InvalidArgumentException::class, $error);

$error = null;
try {
    $line->quantity = 3;
} catch (Error $e) {
    $error = $e::class;
}
check('readonly reassignment', Error::class, $error);
check('quantity after failed write', 2, $line->quantity);

check('parse delivery', Delivery::Express, Delivery::tryFrom('express'));
check('unknown delivery', null, Delivery::tryFrom('overnight'));

$carrier = new CarrierRates();
$prices = [];
foreach (Delivery::cases() as $delivery) {
    $prices[$delivery->value] = $carrier->centsFor($delivery);
}
check('all delivery rates', ['standard' => 300, 'express' => 800], $prices);
check('carrier checkout', 3200, (new Checkout($carrier))->totalCents($line, Delivery::Express));
check('free checkout', 2400, (new Checkout(new FreeShipping()))->totalCents($line, Delivery::Express));
