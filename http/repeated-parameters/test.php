<?php

declare(strict_types=1);

// Run from the repository root, with the services up: php http/repeated-parameters/test.php

require __DIR__ . '/../../lib/http/harness.php';

// Each name is sent twice. The first value sent is `one` and the second is `two`.
$repeated = [['r', 'one'], ['r', 'two'], ['s[]', 'one'], ['s[]', 'two'], ['t[k]', 'one'], ['t[k]', 'two']];
$mixed    = [['u', 'one'], ['u[]', 'two'], ['v[]', 'one'], ['v', 'two']];

$encode = static fn (array $fields): string => implode('&', array_map(
    static fn (array $field): string => rawurlencode($field[0]) . '=' . $field[1],
    $fields,
));

$multipart = static fn (array $fields): string => implode('', array_map(
    static fn (array $field): string => "--research\r\nContent-Disposition: form-data; name=\"{$field[0]}\"\r\n\r\n{$field[1]}\r\n",
    $fields,
)) . "--research--\r\n";

$query = static fn (string $about, array $fields): array => [
    'about'   => $about,
    'lines'   => ["GET /repeated-parameters/probe.php?{$encode($fields)} HTTP/1.1", 'Host: research.test', 'Connection: close'],
    'server'  => ['QUERY_STRING'],
    'globals' => ['_GET'],
    'payload' => ['raw_query'],
];

// RoadRunner does not give the mixed names the same result every time, so each is sent 30 times.
$times = 30;

$form = static fn (string $about, string $type, string $body, int $times = 1): array => [
    'about' => $about . ($times > 1 ? " Sent {$times} times to each target." : ''),
    'lines' => [
        'POST /repeated-parameters/probe.php HTTP/1.1',
        'Host: research.test',
        "Content-Type: {$type}",
        'Content-Length: ' . strlen($body),
        'Connection: close',
    ],
    'body'    => $body,
    'globals' => ['_POST'],
    'payload' => ['parsed'],
    'times'   => $times,
];

Matter\Research\Http\run(__DIR__, [
    'query-repeated' => $query(
        'Three names in a query string, each sent twice: a plain name, a name that ends in `[]`, and a name with a key in brackets. Each name is percent-encoded as `rawurlencode()` encodes it.',
        $repeated,
    ),
    'query-mixed' => $query(
        'Two names in a query string. One is sent plain and then with `[]`, and the other with `[]` and then plain.',
        $mixed,
    ),
    'form-repeated' => $form(
        'The same three repeated names in a URL-encoded form body.',
        'application/x-www-form-urlencoded',
        $encode($repeated),
    ),
    'form-mixed' => $form(
        'The same two mixed names in a URL-encoded form body.',
        'application/x-www-form-urlencoded',
        $encode($mixed),
        $times,
    ),
    'multipart-repeated' => $form(
        'The same three repeated names in a multipart form body, which carries each name without encoding.',
        'multipart/form-data; boundary=research',
        $multipart($repeated),
    ),
    'multipart-mixed' => $form(
        'The same two mixed names in a multipart form body.',
        'multipart/form-data; boundary=research',
        $multipart($mixed),
        $times,
    ),
]);
