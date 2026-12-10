<?php

declare(strict_types=1);

// What the HTTP cases and the benchmarks share: running Docker, and writing a README's tables.

namespace Matter\Research;

use RuntimeException;

/**
 * Run a docker command from the repository root.
 *
 * @return list<string> the lines the command printed
 */
function docker(string ...$arguments): array
{
    $command = 'docker ' . implode(' ', array_map(escapeshellarg(...), $arguments));
    $process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, dirname(__DIR__));

    if ($process === false) {
        throw new RuntimeException("Could not start: {$command}");
    }

    $output  = stream_get_contents($pipes[1]);
    $errors  = stream_get_contents($pipes[2]);

    if (proc_close($process) !== 0) {
        throw new RuntimeException("Failed: {$command}\n{$errors}");
    }

    return array_values(array_filter(explode("\n", trim((string) $output)), static fn (string $line): bool => $line !== ''));
}

function code(string $text): string
{
    return '`' . str_replace('|', '\|', $text) . '`';
}

/**
 * @param list<string>       $headings
 * @param list<list<string>> $rows
 */
function table(array $headings, array $rows): string
{
    $line = static fn (array $cells): string => '| ' . implode(' | ', $cells) . ' |';

    return implode("\n", [$line($headings), $line(array_fill(0, count($headings), '---')), ...array_map($line, $rows)]);
}

/**
 * Replace what lies between `<!-- region -->` and `<!-- /region -->`.
 */
function fill(string $document, string $region, string $content): string
{
    $filled = preg_replace_callback(
        "~(<!-- {$region} -->).*?(<!-- /{$region} -->)~s",
        static fn (array $match): string => "{$match[1]}\n\n{$content}\n\n{$match[2]}",
        $document,
        1,
        $count,
    );

    if ($count !== 1) {
        fwrite(STDERR, "README.md has no <!-- {$region} --> region. The results are in results.json only.\n");
    }

    return (string) $filled;
}
