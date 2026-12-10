<?php

declare(strict_types=1);

// Runs inside a PHP image and prints its measurements as JSON. run.php starts it.
//
// A document is JSON text of one shape and about one size. For each document this times
// json_validate(), json_decode() four ways, the two one after the other, and json_validate() and
// json_decode() on the text made invalid in two ways. It then measures the memory each takes.

use function Matter\Research\Benchmarks\compare;
use function Matter\Research\Benchmarks\environment;
use function Matter\Research\Benchmarks\memory;

require __DIR__ . '/../../lib/benchmarks/measure.php';

const SIZES = [200, 10_000, 100_000, 1_000_000, 4_000_000];

// Items are added until the text is at least `$bytes` long.
$until = static function (int $bytes, callable $item): string {
    $items  = [];
    $length = 0;

    do {
        $items[] = $item(count($items) + 1);
        $length += strlen(end($items)) + 1;
    } while ($length < $bytes);

    return implode(',', $items);
};

// An array of records with seven fields each. `$id` is the format of a record's `id`.
$records = static fn (string $id): Closure => static fn (int $bytes): string => '[' . $until($bytes, static fn (int $n): string => sprintf(
    '{"id":' . $id . ',"name":"Name %1$06d","email":"user%1$06d@example.test","active":%2$s,"score":%3$.2F,"tags":["tag%4$d","tag%5$d"],"created":"2026-01-%6$02d"}',
    $n,
    $n % 2 === 1 ? 'true' : 'false',
    $n % 100 / 4,
    $n % 7,
    $n % 11,
    $n % 28 + 1,
)) . ']';

$shapes = [
    'records' => $records('%1$d'),
    // The same records, with an `id` above PHP_INT_MAX.
    'records with big ids' => $records('18446744073709%1$06d'),
    // One object. A key with an odd number has a string for its value, and the others an integer.
    'flat' => static fn (int $bytes): string => '{' . $until($bytes, static fn (int $n): string => $n % 2 === 1
        ? sprintf('"key%06d":"value %06d"', $n, $n)
        : sprintf('"key%06d":%d', $n, $n)) . '}',
    // An array of chains. A chain is an object inside an object, up to 200 deep.
    'nested' => static function (int $bytes) use ($until): string {
        $depth = min(200, intdiv($bytes, 19));
        $chain = implode('', array_map(static fn (int $level): string => "{\"level\":{$level},\"next\":", range(1, $depth))) . 'null' . str_repeat('}', $depth);

        return '[' . $until($bytes, static fn (): string => $chain) . ']';
    },
    // An array of strings of up to 4,096 ASCII characters, with nothing to escape.
    'strings' => static fn (int $bytes): string => '[' . $until($bytes, static fn (): string => '"' . substr(str_repeat('The quick brown fox jumps over the lazy dog. ', 100), 0, min(4096, $bytes)) . '"') . ']',
];

$documents = [];

foreach ($shapes as $shape => $make) {
    foreach (SIZES as $size) {
        $json    = $make($size);
        $decodes = [
            'arrays'                           => static fn (): mixed => json_decode($json, true, 512, JSON_THROW_ON_ERROR),
            'arrays, big integers as strings'  => static fn (): mixed => json_decode($json, true, 512, JSON_THROW_ON_ERROR | JSON_BIGINT_AS_STRING),
            'objects'                          => static fn (): mixed => json_decode($json, false, 512, JSON_THROW_ON_ERROR),
            'objects, big integers as strings' => static fn (): mixed => json_decode($json, false, 512, JSON_THROW_ON_ERROR | JSON_BIGINT_AS_STRING),
        ];
        $subjects = ['json_validate()' => static fn (): bool => json_validate($json)] + $decodes + [
            'json_validate() then json_decode()' => static function () use ($json): mixed {
                return json_validate($json) ? json_decode($json, true, 512, JSON_THROW_ON_ERROR | JSON_BIGINT_AS_STRING) : null;
            },
        ];

        // The text made invalid near its start, by a comma after its first byte, and at its
        // very end, by the loss of its last byte.
        $invalid = [];

        foreach (['start' => substr_replace($json, ',', 1, 0), 'end' => substr($json, 0, -1)] as $where => $broken) {
            $invalid += [
                "{$where}, json_validate()"                        => static fn (): bool => json_validate($broken),
                "{$where}, json_decode()"                          => static fn (): mixed => json_decode($broken, true, 512, JSON_BIGINT_AS_STRING),
                "{$where}, json_decode() with JSON_THROW_ON_ERROR" => static function () use ($broken): void {
                    try {
                        json_decode($broken, true, 512, JSON_THROW_ON_ERROR | JSON_BIGINT_AS_STRING);
                    } catch (JsonException) {
                    }
                },
            ];
        }

        // One comparison holds every function, so each time can be set against any other.
        $times = compare(['an empty call' => static fn (): null => null] + $subjects + $invalid);
        $where = static fn (string $where): array => array_combine(
            ['json_validate()', 'json_decode()', 'json_decode() with JSON_THROW_ON_ERROR'],
            array_filter($times, static fn (string $name): bool => str_starts_with($name, "{$where}, "), ARRAY_FILTER_USE_KEY),
        );

        $documents[] = [
            'shape'   => $shape,
            'bytes'   => strlen($json),
            'sha1'    => sha1($json),
            'valid'   => json_validate($json) && ! json_validate(substr_replace($json, ',', 1, 0)) && ! json_validate(substr($json, 0, -1)),
            'times'   => array_diff_key($times, $invalid),
            'memory'  => array_map(memory(...), ['an empty call' => static fn (): null => null] + $subjects),
            'invalid' => ['start' => $where('start'), 'end' => $where('end')],
        ];
    }
}

echo json_encode(environment() + ['documents' => $documents], JSON_THROW_ON_ERROR), "\n";
