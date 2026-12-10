<?php

declare(strict_types=1);

// The part of a benchmark that runs inside a PHP image. A benchmark's bench.php requires it.

namespace Matter\Research\Benchmarks;

/**
 * The PHP that is running, and the settings that bear on a timing.
 *
 * @return array<string, mixed>
 */
function environment(): array
{
    $status = function_exists('opcache_get_status') ? opcache_get_status(false) : false;

    return [
        'php'          => PHP_VERSION,
        'architecture' => php_uname('m'),
        'kernel'       => php_uname('r'),
        'cpus'         => (int) shell_exec('nproc'),
        'thread safe'  => (bool) PHP_ZTS,
        'debug build'  => (bool) PHP_DEBUG,
        'opcache'      => is_array($status) && $status['opcache_enabled'],
        'jit'          => is_array($status) && ($status['jit']['on'] ?? false),
        'ini'          => array_map(ini_get(...), array_combine($names = ['opcache.enable_cli', 'opcache.jit', 'opcache.jit_buffer_size', 'memory_limit'], $names)),
    ];
}

/**
 * Time subjects against each other. A timing is a loop of calls to one subject, and a sample is
 * that timing divided by the number of calls. The number of calls is fixed for each subject
 * before the first round, as the number that makes its loop last about `$floor` nanoseconds.
 *
 * Every round times each subject once, in the order given, so a change in the machine during
 * the comparison falls on every subject. Times from two comparisons do not have that.
 *
 * @param array<string, callable(): mixed> $subjects
 *
 * @return array<string, array{calls: int, samples: list<float>}> each sample is the nanoseconds one call took
 */
function compare(array $subjects, int $rounds = 30, int $floor = 5_000_000): array
{
    $time = static function (callable $subject, int $calls): int {
        $start = hrtime(true);

        for ($i = 0; $i < $calls; $i++) {
            $subject();
        }

        return hrtime(true) - $start;
    };

    $times = [];

    foreach ($subjects as $name => $subject) {
        $calls = 1;

        // Each pass corrects the number of calls from a timing at the number before it.
        for ($pass = 0; $pass < 3; $pass++) {
            $calls = max(1, (int) ceil($calls * $floor / max(1, $time($subject, $calls))));
        }

        $times[$name] = ['calls' => $calls, 'samples' => []];
    }

    for ($round = 0; $round < $rounds; $round++) {
        foreach ($times as $name => &$of) {
            $of['samples'][] = $time($subjects[$name], $of['calls']) / $of['calls'];
        }

        unset($of);
    }

    return $times;
}

/**
 * The memory one call takes: what its result holds while the result is kept, and the most that
 * was in use during the call, both in bytes above what was in use before the call.
 *
 * @param callable(): mixed $subject
 *
 * @return array{held: int, peak: int}
 */
function memory(callable $subject): array
{
    // Called once first, so that nothing below is allocated for the first time.
    $subject();

    $before = memory_get_usage();

    memory_reset_peak_usage();

    $kept = $subject();
    $held = memory_get_usage() - $before;

    unset($kept);

    return ['held' => $held, 'peak' => memory_get_peak_usage() - $before];
}
