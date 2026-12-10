<?php

declare(strict_types=1);

// Run from the repository root, with the services up: php http/parse-str/test.php

require __DIR__ . '/../../lib/http/harness.php';

/** @var array<string, array{about: string, fields: list<array{string, string}>, raw?: string}> $groups */
$groups = require __DIR__ . '/fields.php';

$encode = static fn (array $fields): string => implode('&', array_map(
    static fn (array $field): string => rawurlencode($field[0]) . '=' . $field[1],
    $fields,
));

$multipart = static fn (array $fields): string => implode('', array_map(
    static fn (array $field): string => "--research\r\nContent-Disposition: form-data; name=\"{$field[0]}\"\r\n\r\n{$field[1]}\r\n",
    $fields,
)) . "--research--\r\n";

$form = static fn (string $about, string $group, string $type, string $body): array => [
    'about' => $about,
    'lines' => [
        'POST /parse-str/probe.php HTTP/1.1',
        'Host: research.test',
        "X-Group: {$group}",
        "Content-Type: {$type}",
        'Content-Length: ' . strlen($body),
        'Connection: close',
    ],
    'body'    => $body,
    'payload' => ['parsed'],
];

$requests = [];

foreach ($groups as $name => $group) {
    $string = $group['raw'] ?? $encode($group['fields']);
    $how    = isset($group['raw']) ? 'as the raw string of the group' : 'with each name percent-encoded as `rawurlencode()` encodes it';

    $requests["query-{$name}"] = [
        'about'   => "{$group['about']} In a query string, {$how}.",
        'lines'   => ["GET /parse-str/probe.php?{$string} HTTP/1.1", 'Host: research.test', 'Connection: close'],
        'server'  => ['QUERY_STRING'],
        'payload' => ['raw_query'],
    ];
    $requests["form-{$name}"]      = $form("The `{$name}` group in a URL-encoded form body, encoded as in the query string.", $name, 'application/x-www-form-urlencoded', $string);
    $requests["multipart-{$name}"] = $form("The `{$name}` group in a multipart form body, each name and value as the bytes it holds.", $name, 'multipart/form-data; boundary=research', $multipart($group['fields']));
}

Matter\Research\Http\run(__DIR__, $requests);
