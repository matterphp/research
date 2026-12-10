<?php

declare(strict_types=1);

// Run from the repository root, with the services up: php http/array-names/test.php

require __DIR__ . '/../../lib/http/harness.php';

// Each group is a set of names with one thing in common. A value says where its name comes in the group.
$groups = [
    'lists' => [
        'Two values under a name that ends in `[]`, then three values under a plain name and three under a name that ends in `[]`.',
        [['s[]', 'one'], ['s[]', 'two'], ['r', 'one'], ['r', 'two'], ['r', 'three'], ['l[]', 'one'], ['l[]', 'two'], ['l[]', 'three']],
    ],
    'nested' => [
        'A name with two keys in brackets, and a name with four.',
        [['a[b][c]', 'two-deep'], ['d[e][f][g][h]', 'four-deep']],
    ],
    'indexes' => [
        'A name with the indexes `0` and `5`.',
        [['i[0]', 'zero'], ['i[5]', 'five']],
    ],
    'index-then-empty' => [
        'A name with the index `5`, then the same name with `[]`.',
        [['j[5]', 'five'], ['j[]', 'next']],
    ],
    'keyed-lists' => [
        'A name with `[]` followed by a key, sent twice.',
        [['k[][b]', 'one'], ['k[][b]', 'two']],
    ],
    'value-then-array' => [
        'A name sent as a value, then with a key.',
        [['w', 'one'], ['w[b]', 'two']],
    ],
    'array-then-value' => [
        'A name sent with a key, then as a value.',
        [['x[b]', 'one'], ['x', 'two']],
    ],
    'malformed' => [
        'Four names whose brackets are out of place: closed before opened, at the start, followed by more text, and doubled.',
        [['m]n[', 'one'], ['[o]', 'two'], ['p[q]r', 'three'], ['y[[z]]', 'four']],
    ],
];

$encode = static fn (array $fields): string => implode('&', array_map(
    static fn (array $field): string => rawurlencode($field[0]) . '=' . $field[1],
    $fields,
));

$multipart = static fn (array $fields): string => implode('', array_map(
    static fn (array $field): string => "--research\r\nContent-Disposition: form-data; name=\"{$field[0]}\"\r\n\r\n{$field[1]}\r\n",
    $fields,
)) . "--research--\r\n";

// RoadRunner does not parse every form body the same way each time, so each form request is sent 30 times.
$times = 30;

$form = static fn (string $about, string $type, string $body): array => [
    'about' => "{$about} Sent {$times} times to each target.",
    'lines' => [
        'POST /array-names/probe.php HTTP/1.1',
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

$requests = [];

foreach ($groups as $name => [$about, $fields]) {
    $requests["query-{$name}"] = [
        'about'   => "{$about} In a query string, percent-encoded as `rawurlencode()` encodes each name.",
        'lines'   => ["GET /array-names/probe.php?{$encode($fields)} HTTP/1.1", 'Host: research.test', 'Connection: close'],
        'server'  => ['QUERY_STRING'],
        'globals' => ['_GET'],
        'payload' => ['raw_query'],
    ];
    $requests["form-{$name}"]      = $form("The `{$name}` names in a URL-encoded form body.", 'application/x-www-form-urlencoded', $encode($fields));
    $requests["multipart-{$name}"] = $form("The `{$name}` names in a multipart form body.", 'multipart/form-data; boundary=research', $multipart($fields));
}

Matter\Research\Http\run(__DIR__, $requests);
