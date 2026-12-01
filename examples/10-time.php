<?php
declare(strict_types=1);

use Review\BusinessDay;

require dirname(__DIR__) . '/support/check.php';
require dirname(__DIR__) . '/vendor/autoload.php';

$zone = new DateTimeZone('America/New_York');
$utc = new DateTimeZone('UTC');
$day = BusinessDay::fromDate('2024-03-10', $zone);

check('start in UTC', '2024-03-10T05:00:00+00:00', $day->start->setTimezone($utc)->format(DATE_ATOM));
check('original timezone preserved', 'America/New_York', $day->start->getTimezone()->getName());
check('end in UTC', '2024-03-11T04:00:00+00:00', $day->end->setTimezone($utc)->format(DATE_ATOM));
check('spring day in seconds', 23 * 3600, $day->end->getTimestamp() - $day->start->getTimestamp());

$autumn = BusinessDay::fromDate('2024-11-03', $zone);
check('autumn day in seconds', 25 * 3600, $autumn->end->getTimestamp() - $autumn->start->getTimestamp());

foreach (['2024-02-30', '2024-2-01'] as $input) {
    try {
        BusinessDay::fromDate($input, $zone);
        $accepted = true;
    } catch (InvalidArgumentException) {
        $accepted = false;
    }
    check('reject ' . $input, false, $accepted);
}
check('leap day accepted', '2024-02-29', BusinessDay::fromDate('2024-02-29', $zone)->start->format('Y-m-d'));
