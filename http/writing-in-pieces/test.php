<?php

declare(strict_types=1);

// Run from the repository root, with the services up: php http/writing-in-pieces/test.php

require __DIR__ . '/../../lib/http/harness.php';

$request = static fn (string $about, string $query, array $with = []): array => [
    'about' => $about,
    'lines' => ["GET /writing-in-pieces/probe.php?{$query} HTTP/1.1", 'Host: research.test', 'Connection: close'],
] + $with;

$digest = ['stream' => 'digest'];
$timed  = ['stream' => 'arrivals'];

Matter\Research\Http\run(__DIR__, [
    'prepare'                       => $request('The probe writes the 200 MiB body to a file, which later requests read.', 'do=prepare'),
    'generator'                     => $request('The probe writes the 200 MiB body in pieces of 8,192 bytes, which a generator yields.', 'do=pieces&from=generator', $digest),
    'generator-length'              => $request('As `generator`, and the probe sets `Content-Length` first.', 'do=pieces&from=generator&length=1', $digest),
    'file'                          => $request('The probe writes the 200 MiB body in pieces of 8,192 bytes, which it reads from the file.', 'do=pieces&from=file', $digest),
    'file-length'                   => $request('As `file`, and the probe sets `Content-Length` first.', 'do=pieces&from=file&length=1', $digest),
    'buffered'                      => $request('As `generator`, but the probe calls `ob_start()` first and never ends that buffer.', 'do=pieces&from=generator&buffer=1', $digest),
    'one-string'                    => $request('The probe reads the 200 MiB of the file into one string with `file_get_contents()`, then writes the string.', 'do=string&mib=200', $digest),
    'after-one-string'              => $request('The request after `one-string`. The probe writes no body, and its report is the response.', 'do=memory'),
    'string-32-mib'                 => $request('As `one-string`, with the first 32 MiB of the file.', 'do=string&mib=32', $digest),
    'after-string-32-mib'           => $request('The request after `string-32-mib`. The probe writes no body, and its report is the response.', 'do=memory'),
    'events'                        => $request('The probe writes five events, one second apart.', 'do=events', $timed),
    'events-flush'                  => $request('As `events`, and the probe calls `flush()` after each event.', 'do=events&flush=1', $timed),
    'events-flush-no-buffers'       => $request('As `events-flush`, and the probe ends every output buffer before the first event.', 'do=events&flush=1&end=1', $timed),
    'events-flush-no-buffers-accel' => $request('As `events-flush-no-buffers`, and the probe sets `X-Accel-Buffering: no` first.', 'do=events&flush=1&end=1&accel=1', $timed),
    'paused'                        => $request('As `generator`. The harness reads nothing for five seconds after it has written the request.', 'do=pieces&from=generator', $digest + ['pause' => 5]),
    'paused-accel'                  => $request('As `paused`, and the probe sets `X-Accel-Buffering: no` first.', 'do=pieces&from=generator&accel=1', $digest + ['pause' => 5]),
    'remove'                        => $request('The probe removes the file.', 'do=remove'),
]);
