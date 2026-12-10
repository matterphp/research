<?php

declare(strict_types=1);

// Compares two pairs of targets across every case, and writes the table between the pairs markers
// in the root README. Run from the repository root, after the cases: php lib/http/pairs.php
//
// A pair agrees on a request when both targets gave the same row in the case's results table, on
// both PHP versions. The name of a temporary file is left out, since it is new for each upload.

use function Matter\Research\Http\fill;
use function Matter\Research\Http\table;

require __DIR__ . '/harness.php';

const PAIRS = [
    'nginx with PHP-FPM, Apache with PHP-FPM'  => ['nginx-fpm', 'apache-fpm'],
    'Apache with mod_php, Apache with PHP-FPM' => ['apache-mod-php', 'apache-fpm'],
];

$root = dirname(__DIR__, 2);
$rows = [];

// What one target gave for one request: each distinct result, without how many sends gave it.
$gave = static function (array $response): array {
    $results = array_map(
        static fn (array $result): string => (string) preg_replace('~/tmp/php\w+~', '', (string) json_encode(
            [$result['status'], $result['rest'] !== '', $result['ended'], $result['from'] !== null, $result['handed'], $result['shown'] ?? null],
            JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_SLASHES,
        )),
        array_column($response['variants'] ?? [['result' => $response]], 'result'),
    );

    sort($results);

    return $results;
};

foreach (glob($root . '/*/results.json') ?: [] as $file) {
    $case   = basename(dirname($file));
    $record = json_decode((string) file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
    $row    = ["[{$case}](" . $case . '/README.md)'];

    foreach (PAIRS as [$first, $second]) {
        $differ = [];

        foreach ($record['requests'] as $name => $request) {
            foreach (['8.5', '8.6'] as $version) {
                if ($gave($request['responses']["{$first}-{$version}"]) !== $gave($request['responses']["{$second}-{$version}"])) {
                    $differ[$name] = "`{$name}`";
                }
            }
        }

        $count = count($record['requests']);
        $row[] = $differ === [] ? "agree on all {$count} requests" : 'differ on ' . count($differ) . " of {$count}: " . implode(', ', $differ);
    }

    $rows[] = $row;
}

$readme = $root . '/README.md';

file_put_contents($readme, fill((string) file_get_contents($readme), 'pairs', table(['Case', ...array_keys(PAIRS)], $rows)));

echo table(['Case', ...array_keys(PAIRS)], $rows), "\n";
