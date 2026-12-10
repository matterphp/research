<?php

declare(strict_types=1);

// Writes a response body the way the query string names.
//
//   do=prepare  Write the 200 MiB file that `from=file` reads.
//   do=pieces   Write 200 MiB in pieces of 8,192 bytes. `from` is `generator` or `file`. `length`
//               sets Content-Length first. `buffer` calls ob_start() first and never ends it.
//   do=string   Read the first `mib` MiB of the file into one string with file_get_contents(),
//               then write the string.
//   do=events   Write five events a second apart as text/event-stream. `flush` calls flush()
//               after each event. `end` ends every output buffer before the first event.
//   do=memory   Write no body. The report is the response.
//   do=remove   Remove the file.
//
// `accel` sets X-Accel-Buffering to `no` first, for `pieces` and for `events`.
//
// Piece n of a body is n as eight digits, then 8,183 dots, then a line feed.
//
// The response to `pieces`, `string` and `events` is the body and nothing else. The report is in
// the file that report() leaves. If the script dies, a shutdown function leaves the report.
//
// Under RoadRunner PHP's output reaches the client only once the probe returns. Each write goes
// to the worker script's `research_send` instead, which sends it to RoadRunner as one part of the body. With
// `buffer` the probe writes nothing there.
require_once __DIR__ . '/../../lib/http/probe.php';

use function Matter\Research\Http\report;

$usage = memory_get_usage(true);
$start = ['memory_limit' => ini_get('memory_limit'), 'output_buffering' => ini_get('output_buffering'), 'ob_get_level() at the start' => ob_get_level()];

// A worker script keeps both of these from one request to the next.
memory_reset_peak_usage();
error_clear_last();

parse_str($GLOBALS['research_roadrunner']['context']['raw_query'] ?? $_SERVER['QUERY_STRING'] ?? '', $query);

$do      = $query['do'] ?? null;
$writing = in_array($do, ['pieces', 'string', 'events'], true);
$send    = $GLOBALS['research_send'] ?? null;
$file    = sys_get_temp_dir() . '/research-writing-in-pieces';
$headers = [];
$sha1    = hash_init('sha1');
$writes  = 0;
$bytes   = 0;

$pieces = static function (int $mib): Generator {
    for ($n = 0; $n < $mib * 128; $n++) {
        yield sprintf('%08d', $n) . str_repeat('.', 8183) . "\n";
    }
};

$stored = static function () use ($file): Generator {
    $handle = fopen($file, 'rb') ?: throw new RuntimeException("Could not open {$file}.");

    while (($piece = (string) fread($handle, 8192)) !== '') {
        yield $piece;
    }

    fclose($handle);
};

$header = static function (string $name, string $value) use (&$headers, $send): void {
    $headers[$name] = $value;

    if ($send === null) {
        header("{$name}: {$value}");
    }
};

$write = static function (string $piece) use (&$headers, &$writes, &$bytes, $sha1, $send): void {
    if ($send === null) {
        echo $piece;
    } else {
        $send($piece, $headers);
    }

    hash_update($sha1, $piece);

    $writes++;
    $bytes += strlen($piece);
};

$seen = static function () use ($writing, $start, $usage, &$writes, &$bytes, $sha1): array {
    $written = $writing ? ['writes' => $writes, 'bytes written' => $bytes, 'SHA-1 of the bytes written' => hash_final(hash_copy($sha1))] : [];

    return $start + ['memory_get_usage(true) at the start, in MiB' => $usage / 1024 ** 2] + $written + [
        'memory_get_peak_usage(true) at the end, in MiB' => memory_get_peak_usage(true) / 1024 ** 2,
        'memory_get_usage(true) at the end, in MiB'      => memory_get_usage(true) / 1024 ** 2,
        'error_get_last()'                               => error_get_last()['message'] ?? null,
    ];
};

// Leaves the report the first time it is called, and returns that report every time.
$leave = static function () use ($seen): string {
    static $report = null;

    return $report ??= report($seen);
};

register_shutdown_function(static function () use ($leave): void {
    // A script that died at its memory limit may have no room left for the report.
    ini_set('memory_limit', '-1');
    $leave();
});

if (isset($query['accel'])) {
    $header('X-Accel-Buffering', 'no');
}

if ($do === 'prepare') {
    $handle = fopen($file, 'wb') ?: throw new RuntimeException("Could not open {$file}.");

    foreach ($pieces(200) as $piece) {
        fwrite($handle, $piece);
    }

    fclose($handle);
}

if ($do === 'remove') {
    unlink($file);
}

if ($do === 'pieces') {
    $header('Content-Type', 'application/octet-stream');

    if (isset($query['length'])) {
        $header('Content-Length', (string) (200 * 1024 ** 2));
    }

    if (isset($query['buffer']) && $send === null) {
        ob_start();
    }

    if (! isset($query['buffer']) || $send === null) {
        foreach (($query['from'] ?? null) === 'file' ? $stored() : $pieces(200) as $piece) {
            $write($piece);
        }
    }
}

if ($do === 'string') {
    $header('Content-Type', 'application/octet-stream');

    $whole = (string) file_get_contents($file, length: max(0, (int) ($query['mib'] ?? 0)) * 1024 ** 2);

    $write($whole);

    // Freed, so that the memory in use at the end is what the write left behind.
    unset($whole);
}

if ($do === 'events') {
    $header('Content-Type', 'text/event-stream');

    while (isset($query['end']) && $send === null && ob_get_level() > 0) {
        ob_end_flush();
    }

    for ($n = 1; $n <= 5; $n++) {
        if ($n > 1) {
            sleep(1);
        }

        $write("data: piece {$n}\n\n");

        if (isset($query['flush'])) {
            flush();
        }
    }
}

$report = $leave();

if (! $writing) {
    echo $report;
}
