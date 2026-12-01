<?php
declare(strict_types=1);

namespace Review;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

final readonly class BusinessDay
{
    private function __construct(
        public DateTimeImmutable $start,
        public DateTimeImmutable $end
    ) {
    }

    public static function fromDate(string $date, DateTimeZone $zone): self
    {
        if (!preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2}\z/', $date)) {
            throw new InvalidArgumentException('Expected YYYY-MM-DD.');
        }

        $start = DateTimeImmutable::createFromFormat('!Y-m-d', $date, $zone);
        if ($start === false || $start->format('Y-m-d') !== $date) {
            throw new InvalidArgumentException('Date does not exist in the given zone.');
        }

        return new self($start, $start->modify('tomorrow'));
    }
}
