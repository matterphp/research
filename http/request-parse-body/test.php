<?php

declare(strict_types=1);

// Run from the repository root, with the services up: php http/request-parse-body/test.php

require __DIR__ . '/../../lib/http/harness.php';

// The names of the parameter-names case, then the names of the repeated-parameters case.
$fields = [
    ['a.b', 'dot'], ['c d', 'space'], [' e', 'leading-space'], ['f[g', 'open-bracket'], ['h[i.j]', 'dot-in-brackets'],
    ['m.n', 'dot'], ['m_n', 'underscore'], ['m n', 'space'], ['m[n', 'open-bracket'],
    ['r', 'one'], ['r', 'two'], ['s[]', 'one'], ['s[]', 'two'], ['t[k]', 'one'], ['t[k]', 'two'],
    ['u', 'one'], ['u[]', 'two'], ['v[]', 'one'], ['v', 'two'],
];

$urlencoded = implode('&', array_map(static fn (array $field): string => rawurlencode($field[0]) . '=' . $field[1], $fields));
$multipart  = implode('', array_map(
    static fn (array $field): string => "--research\r\nContent-Disposition: form-data; name=\"{$field[0]}\"\r\n\r\n{$field[1]}\r\n",
    $fields,
))
    . "--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n"
    . "--research--\r\n";

$request = static fn (string $method, string $about, string $type, string $body, string $query = ''): array => [
    'about' => $about,
    'lines' => [
        "{$method} /request-parse-body/probe.php{$query} HTTP/1.1",
        'Host: research.test',
        "Content-Type: {$type}",
        'Content-Length: ' . strlen($body),
        'Connection: close',
    ],
    'body' => $body,
];

$requests = [];

foreach (['PUT', 'PATCH', 'DELETE', 'POST'] as $method) {
    $requests[strtolower($method) . '-urlencoded'] = $request(
        $method,
        "The names of the `parameter-names` and `repeated-parameters` cases in a URL-encoded form body, sent with `{$method}`.",
        'application/x-www-form-urlencoded',
        $urlencoded,
    );
    $requests[strtolower($method) . '-multipart'] = $request(
        $method,
        "The same names and one file in a multipart form body, sent with `{$method}`.",
        'multipart/form-data; boundary=research',
        $multipart,
    );
}

$requests['put-urlencoded-read-first'] = $request(
    'PUT',
    'The URL-encoded body sent with `PUT`, where the probe reads `php://input` before it calls the function.',
    'application/x-www-form-urlencoded',
    $urlencoded,
    '?read-first',
);
$requests['put-multipart-read-first'] = $request(
    'PUT',
    'The multipart body sent with `PUT`, where the probe reads `php://input` before it calls the function.',
    'multipart/form-data; boundary=research',
    $multipart,
    '?read-first',
);

Matter\Research\Http\run(__DIR__, $requests);
