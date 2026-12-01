<?php
declare(strict_types=1);

namespace Review;

use InvalidArgumentException;

final readonly class Amount
{
    public function __construct(public int $cents)
    {
        if ($cents < 0) {
            throw new InvalidArgumentException('Expected a nonnegative amount in cents.');
        }
    }

    public function decimal(): string
    {
        return sprintf('%d.%02d', intdiv($this->cents, 100), $this->cents % 100);
    }
}
