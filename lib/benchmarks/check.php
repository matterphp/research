<?php

declare(strict_types=1);

// Checks the benchmarks' own arithmetic and timing. Run: php lib/benchmarks/check.php

use function Matter\Research\Benchmarks\compare;
use function Matter\Research\Benchmarks\duration;
use function Matter\Research\Benchmarks\median;
use function Matter\Research\Benchmarks\memory;
use function Matter\Research\Benchmarks\spread;

require __DIR__ . '/harness.php';
require __DIR__ . '/measure.php';

$check = static function (bool $holds, string $what): void {
    if (! $holds) {
        fwrite(STDERR, "FAILED: {$what}\n");

        exit(1);
    }
};

$check(median([3.0, 1.0, 2.0]) === 2.0 && median([4.0, 1.0, 2.0, 3.0]) === 2.5, 'the median of an odd and of an even number of samples');
$check(duration(12.94) === '12.9 ns' && duration(999.4) === '999 ns' && duration(999.6) === '1.00 µs' && duration(4_310_000.0) === '4.31 ms' && duration(2.5e9) === '2.50 s', 'a time has three figures and the unit that fits it');
$check(spread([980_000.0, 1_031_000.0, 990_000.0]) === '990 µs (980 to 1,031)', 'the least and the greatest sample are in the unit of the median');

$times = compare(['short' => static fn (): int => strlen('a'), 'long' => static fn (): string => str_repeat('a', 100_000)], 3, 100_000);

$check(array_keys($times) === ['short', 'long'] && count($times['long']['samples']) === 3, 'every subject has one sample for each round');
$check($times['short']['calls'] > $times['long']['calls'] && array_sum($times['short']['samples']) < array_sum($times['long']['samples']), 'a shorter subject is called more often and takes less time');

$memory = memory(static fn (): string => str_repeat('a', 1_000_000));

$check($memory['held'] >= 1_000_000 && $memory['held'] < 1_100_000 && $memory['peak'] >= $memory['held'], 'a string of a megabyte holds a megabyte');
$check(memory(static fn (): null => null)['held'] === 0, 'an empty call holds nothing');

echo "ok\n";
