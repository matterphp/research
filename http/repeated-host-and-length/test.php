<?php

declare(strict_types=1);

// Run from the repository root, with the services up: php http/repeated-host-and-length/test.php

require __DIR__ . '/../../lib/http/harness.php';

$get  = 'GET /repeated-host-and-length/probe.php HTTP/1.1';
$post = 'POST /repeated-host-and-length/probe.php HTTP/1.1';
$host = ['show' => ['Host'], 'server' => ['SERVER_NAME'], 'payload' => ['uri']];

Matter\Research\Http\run(__DIR__, [
    'host-twice-same' => [
        'about' => 'Two `Host` lines with the same value.',
        'lines' => [$get, 'Host: research.test', 'Host: research.test', 'Connection: close'],
        ...$host,
    ],
    'host-twice-different' => [
        'about' => 'Two `Host` lines with different values.',
        'lines' => [$get, 'Host: one.test', 'Host: two.test', 'Connection: close'],
        ...$host,
    ],
    'host-missing' => [
        'about' => 'No `Host` line, on HTTP/1.1.',
        'lines' => [$get, 'Connection: close'],
        ...$host,
    ],
    'length-twice-same' => [
        'about' => 'Two `Content-Length` lines that agree, with a body of that length.',
        'lines' => [$post, 'Host: research.test', 'Content-Length: 5', 'Content-Length: 5', 'Connection: close'],
        'body'  => 'AAAAA',
        'show'  => ['Content-Length'],
    ],
    'length-twice-different' => [
        'about' => 'Two `Content-Length` lines that differ, the shorter first, with a body of the longer length.',
        'lines' => [$post, 'Host: research.test', 'Content-Length: 5', 'Content-Length: 10', 'Connection: close'],
        'body'  => 'AAAAABBBBB',
        'show'  => ['Content-Length'],
    ],
    'length-twice-different-reversed' => [
        'about' => 'The same two lines in the other order, to tell "the first" from "the shorter".',
        'lines' => [$post, 'Host: research.test', 'Content-Length: 10', 'Content-Length: 5', 'Connection: close'],
        'body'  => 'AAAAABBBBB',
        'show'  => ['Content-Length'],
    ],
    'length-list' => [
        'about' => 'One `Content-Length` line holding a list of two equal lengths, with a body of that length.',
        'lines' => [$post, 'Host: research.test', 'Content-Length: 5, 5', 'Connection: close'],
        'body'  => 'AAAAA',
        'show'  => ['Content-Length'],
    ],
]);
