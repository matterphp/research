<?php

declare(strict_types=1);

// Run from the repository root, with the services up: php http/leftover-uploads/test.php

require __DIR__ . '/../../lib/http/harness.php';

// A multipart body of a file and then a field. The file is `x` repeated, and its length names the request that sent it.
$body = static fn (string $name, int $bytes): string => "--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"{$name}.txt\"\r\nContent-Type: text/plain\r\n\r\n" . str_repeat('x', $bytes) . "\r\n"
    . "--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research--\r\n";

$list = static fn (string $about, string $do = 'list', bool $restart = false): array => [
    'about'   => $about,
    'lines'   => ["GET /leftover-uploads/probe.php?do={$do} HTTP/1.1", 'Host: research.test', 'Connection: close'],
    'restart' => $restart,
];

// Each upload as its method, what the probe does, the length of its file and a sentence about it.
$uploads = [
    'put-once'   => ['PUT', 'once', 101, 'The probe calls `request_parse_body()` once.'],
    'put-twice'  => ['PUT', 'twice', 202, 'The probe calls `request_parse_body()` twice.'],
    'put-limit'  => ['PUT', 'limit', 303, 'The probe calls `request_parse_body()` with `max_multipart_body_parts` at 1. The body has two parts, and the file is the first.'],
    'put-never'  => ['PUT', 'list', 404, 'The probe does not call `request_parse_body()`.'],
    'post-never' => ['POST', 'list', 505, 'The probe does not call `request_parse_body()`.'],
    'post-once'  => ['POST', 'once', 606, 'The probe calls `request_parse_body()` once.'],
];

$requests = ['clear' => $list('The probe removes the files that earlier runs left in the temporary directory, and reports their sizes.', 'clear')];

foreach ($uploads as $name => [$method, $do, $bytes, $about]) {
    $requests[$name] = [
        'about' => "A file of {$bytes} bytes and a field, sent with `{$method}`. {$about}",
        'lines' => [
            "{$method} /leftover-uploads/probe.php?do={$do} HTTP/1.1",
            'Host: research.test',
            'Content-Type: multipart/form-data; boundary=research',
            'Content-Length: ' . strlen($body($name, $bytes)),
            'Connection: close',
        ],
        'body' => $body($name, $bytes),
    ];

    $requests["after-{$name}"] = $list("The request after `{$name}`. The probe lists the temporary directory.");
}

$requests += [
    'end-script'       => $list('The probe calls `exit()` once it has sent its report. That ends a worker script.', 'exit'),
    'after-end-script' => $list('The request after `end-script`. The probe lists the temporary directory.'),
    'after-restart'    => $list('Sent once the container PHP runs in has been restarted on every target. The probe lists the temporary directory.', 'list', true),
];

Matter\Research\Http\run(__DIR__, $requests);
