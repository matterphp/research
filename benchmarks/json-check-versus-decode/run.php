<?php

declare(strict_types=1);

// Run from the repository root: php benchmarks/json-check-versus-decode/run.php

use function Matter\Research\Benchmarks\median;
use function Matter\Research\Benchmarks\spreads;
use function Matter\Research\code;
use function Matter\Research\table;

require __DIR__ . '/../../lib/benchmarks/harness.php';

// The decode that the check is compared with.
const DECODE = 'arrays, big integers as strings';

Matter\Research\Benchmarks\run(__DIR__, static function (array $record): string {
    $runs      = $record['runs'];
    $documents = reset($runs)['documents'];
    $texts     = static fn (array $run): array => array_map(static fn (array $document): array => [$document['bytes'], $document['sha1'], $document['valid']], $run['documents']);

    if (count(array_unique(array_map(json_encode(...), array_map($texts, $runs)))) !== 1 || in_array(false, array_column($documents, 'valid'), true)) {
        throw new RuntimeException('The runs did not use the same documents, or a document is not valid where it should be.');
    }

    $names   = array_map(static fn (array $document): string => code($document['shape']) . ', ' . number_format($document['bytes']) . ' bytes', $documents);
    $middle  = static fn (array $document, string $subject): float => median($document['times'][$subject]['samples']);
    $share   = static function (string $subject, string $of) use ($runs, $names, $middle): string {
        $rows = [];

        foreach ($names as $at => $name) {
            $rows[] = [$name, ...array_map(
                static fn (array $run): string => round(100 * $middle($run['documents'][$at], $subject) / $middle($run['documents'][$at], $of)) . '%',
                array_values($runs),
            )];
        }

        return table(['Document', ...array_keys($runs)], $rows);
    };
    $rounds  = count($documents[0]['times']['json_validate()']['samples']);
    $decodes = ['arrays', 'arrays, big integers as strings', 'objects', 'objects, big integers as strings'];
    $columns = array_map(static fn (string $decode): string => "`json_decode()`, {$decode}", $decodes);
    $bytes   = static fn (int $bytes, int $text): string => number_format($bytes) . ' bytes, ' . number_format($bytes / $text, 1) . ' times the text';

    $out = [
        '### Documents',
        'Every run made the same documents. The SHA-1 is of the text.',
        table(['Document', 'SHA-1'], array_map(static fn (string $name, array $document): array => [$name, code($document['sha1'])], $names, $documents)),
        '### The check as a share of the decode',
        'Each cell is the median time of `json_validate()` as a percentage of the median time of `json_decode()` as arrays with `JSON_BIGINT_AS_STRING`, in one run.',
        $share('json_validate()', DECODE),
        '### The check as a share of the decode without `JSON_BIGINT_AS_STRING`',
        'Each cell is the median time of `json_validate()` as a percentage of the median time of `json_decode()` as arrays without `JSON_BIGINT_AS_STRING`, in one run.',
        $share('json_validate()', 'arrays'),
        '### The check then the decode as a share of the decode alone',
        'Each cell is the median time of `json_validate()` then `json_decode()` as a percentage of the median time of that `json_decode()` alone, in one run. Both decode as arrays with `JSON_BIGINT_AS_STRING`.',
        $share('json_validate() then json_decode()', DECODE),
    ];

    foreach ($runs as $run => $in) {
        $out[] = "### Times, {$run}";
        $out[] = "Each cell is the median of {$rounds} samples, then the least and the greatest sample. The four columns of `json_decode()` give how it decoded.";
        $out[] = table(
            ['Document', 'An empty call', '`json_validate()`', ...$columns, '`json_validate()` then `json_decode()`'],
            array_map(static fn (string $name, array $document): array => [$name, ...spreads($document['times'])], $names, $in['documents']),
        );
    }

    // Runs whose tables would be the same share one.
    $memory = [];

    foreach ($runs as $run => $in) {
        $rows = array_map(static fn (string $name, array $document): array => [
            $name,
            ...array_map(static fn (string $decode): string => $bytes($document['memory'][$decode]['held'], $document['bytes']), $decodes),
            number_format($document['memory']['an empty call']['peak']) . ' bytes',
            number_format($document['memory']['json_validate()']['peak']) . ' bytes',
            $bytes($document['memory'][DECODE]['peak'], $document['bytes']),
        ], $names, $in['documents']);

        $memory[(string) json_encode($rows)] ??= ['runs' => [], 'rows' => $rows];
        $memory[(string) json_encode($rows)]['runs'][] = $run;
    }

    foreach ($memory as $same) {
        $out[] = '### Memory, ' . array_shift($same['runs']);
        $out[] = 'The four columns of `json_decode()` give what the decoded data held. A peak is the most that was in use during the call, above what was in use before it.';

        if ($same['runs'] !== []) {
            $out[] = "These runs gave the same table.\n\n- " . implode("\n- ", $same['runs']);
        }

        $out[] = table(['Document', ...$columns, 'Peak during an empty call', 'Peak during `json_validate()`', 'Peak during `json_decode()`, ' . DECODE], $same['rows']);
    }

    foreach ($runs as $run => $in) {
        $rows = [];

        foreach ($in['documents'] as $at => $document) {
            foreach ($document['invalid'] as $where => $times) {
                $rows[] = [$names[$at], $where === 'start' ? 'after the first byte' : 'at the end', ...spreads($times)];
            }
        }

        $out[] = "### Invalid JSON, {$run}";
        $out[] = "Each cell is the median of {$rounds} samples, then the least and the greatest sample.";
        $out[] = table(['Document', 'Where the text is invalid', '`json_validate()`', '`json_decode()`', '`json_decode()` with `JSON_THROW_ON_ERROR`'], $rows);
    }

    return implode("\n\n", $out);
});
