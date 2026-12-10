<?php

declare(strict_types=1);

// The part of a benchmark that runs on the host. A benchmark's run.php requires it.

namespace Matter\Research\Benchmarks;

use RuntimeException;

use function Matter\Research\code;
use function Matter\Research\docker;
use function Matter\Research\fill;
use function Matter\Research\table;

require_once __DIR__ . '/../shared.php';

// The php.ini settings each benchmark runs under, in every image.
const SETTINGS = [
    'defaults'        => [],
    'opcache'         => ['opcache.enable_cli=1'],
    'opcache and JIT' => ['opcache.enable_cli=1', 'opcache.jit=tracing', 'opcache.jit_buffer_size=64M'],
];

/**
 * Runs a benchmark. It runs the benchmark's bench.php in every `bench-` service of compose.yaml
 * under each of `SETTINGS`, then writes what that printed into the benchmark's results.json and
 * README.md.
 *
 * bench.php prints one JSON object, which holds `environment()` and the benchmark's own
 * measurements. `$results` turns the record into the tables that follow the table of runs.
 *
 * @param callable(array{date: string, cpu: string, host: string, runs: non-empty-array<string, array<string, mixed>>}): string $results
 */
function run(string $dir, callable $results): void
{
    $name     = basename($dir);
    $services = array_filter(docker('compose', '--profile', 'bench', 'config', '--services'), static fn (string $service): bool => str_starts_with($service, 'bench-'));
    $runs     = [];

    sort($services);

    foreach ($services as $service) {
        foreach (SETTINGS as $setting => $ini) {
            fwrite(STDERR, "{$service}, {$setting}\n");

            $set    = array_merge(...array_map(static fn (string $value): array => ['-d', $value], [...$ini, 'memory_limit=-1']));
            $output = docker('compose', '--profile', 'bench', 'run', '--rm', '-T', $service, 'php', ...[...$set, "/app/benchmarks/{$name}/bench.php"]);
            $run    = json_decode(implode("\n", $output), true, flags: JSON_THROW_ON_ERROR);

            $runs["PHP {$run['php']}, {$setting}"] = ['service' => $service] + $run;
        }
    }

    if ($runs === []) {
        throw new RuntimeException('compose.yaml has no service whose name starts with bench-.');
    }

    $record = ['date' => gmdate('Y-m-d H:i') . ' UTC', 'cpu' => cpu(), 'host' => php_uname('s') . ' ' . php_uname('r'), 'runs' => $runs];
    $readme = (string) file_get_contents($dir . '/README.md');
    $filled = fill($readme, 'results', implode("\n\n", [
        "Run on {$record['date']} with `php benchmarks/{$name}/run.php`, on {$record['cpu']} under {$record['host']}. Everything measured is in [results.json](results.json).",
        '### Runs',
        'Each run is one PHP process in a container. The kernel is the one the container reported, which is not the host\'s where Docker runs in a virtual machine. The times of two runs are comparable only as far as the machine was doing the same work during both.',
        table(['Run', 'Service', 'Kernel', 'Architecture', 'CPUs', 'Thread safe', 'Debug build', 'Opcache', 'JIT', '`memory_limit`'], array_map(
            static fn (string $run, array $in): array => [
                $run,
                code($in['service']),
                code($in['kernel']),
                code($in['architecture']),
                (string) $in['cpus'],
                $in['thread safe'] ? 'yes' : 'no',
                $in['debug build'] ? 'yes' : 'no',
                $in['opcache'] ? 'on' : 'off',
                $in['jit'] ? 'on' : 'off',
                code($in['ini']['memory_limit']),
            ],
            array_keys($runs),
            $runs,
        )),
        $results($record),
    ]));

    file_put_contents($dir . '/README.md', $filled);
    file_put_contents($dir . '/results.json', json_encode($record, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n");
}

/**
 * The host's CPU as the host names it.
 */
function cpu(): string
{
    $named = PHP_OS_FAMILY === 'Darwin'
        ? shell_exec('sysctl -n machdep.cpu.brand_string')
        : preg_replace('~^.*?:\s*~', '', (string) shell_exec('grep -m1 "model name" /proc/cpuinfo'));

    return trim((string) $named) ?: 'a CPU the host did not name';
}

/**
 * @param non-empty-list<float> $samples
 */
function median(array $samples): float
{
    sort($samples);

    $middle = intdiv(count($samples), 2);

    return count($samples) % 2 === 1 ? $samples[$middle] : ($samples[$middle - 1] + $samples[$middle]) / 2;
}

/**
 * The unit that keeps a time between 1 and 1,000, and that unit in nanoseconds.
 *
 * @return array{string, float}
 */
function unit(float $nanoseconds): array
{
    return match (true) {
        $nanoseconds < 999.5   => ['ns', 1.0],
        $nanoseconds < 999.5e3 => ['µs', 1e3],
        $nanoseconds < 999.5e6 => ['ms', 1e6],
        default                => ['s', 1e9],
    };
}

/**
 * A number to three significant figures, for a number between 1 and 1,000.
 */
function figure(float $value): string
{
    return number_format($value, match (true) {
        $value >= 99.95 => 0,
        $value >= 9.995 => 1,
        default         => 2,
    });
}

function duration(float $nanoseconds): string
{
    [$unit, $size] = unit($nanoseconds);

    return figure($nanoseconds / $size) . " {$unit}";
}

/**
 * The median of the samples, then the least and the greatest of them in the median's unit.
 *
 * @param non-empty-list<float> $samples
 */
function spread(array $samples): string
{
    [$unit, $size] = unit($median = median($samples));

    return figure($median / $size) . " {$unit} (" . figure(min($samples) / $size) . ' to ' . figure(max($samples) / $size) . ')';
}

/**
 * The spread of each subject, in the order `compare()` gave them.
 *
 * @param array<string, array{calls: int, samples: non-empty-list<float>}> $times
 *
 * @return list<string>
 */
function spreads(array $times): array
{
    return array_map(static fn (array $subject): string => spread($subject['samples']), array_values($times));
}
