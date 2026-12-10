<?php

declare(strict_types=1);

// Run from the repository root, with the services up: php http/parameter-names/test.php

require __DIR__ . '/../../lib/http/harness.php';

// Each value says which name it was sent under.
$names = [
    'a.b'    => 'dot',
    'c d'    => 'space',
    ' e'     => 'leading-space',
    'f[g'    => 'open-bracket',
    'h[i.j]' => 'dot-in-brackets',
];
$collision = [
    'm.n' => 'dot',
    'm_n' => 'underscore',
    'm n' => 'space',
    'm[n' => 'open-bracket',
];

$encode = static fn (array $fields): string => implode('&', array_map(
    static fn (string $name, string $value): string => rawurlencode($name) . '=' . $value,
    array_keys($fields),
    $fields,
));

$query = static fn (string $about, string $string): array => [
    'about'   => $about,
    'lines'   => ["GET /parameter-names/probe.php{$string} HTTP/1.1", 'Host: research.test', 'Connection: close'],
    'server'  => ['QUERY_STRING'],
    'globals' => ['_GET'],
    'payload' => ['raw_query'],
];

$form = static fn (string $about, string $type, string $body): array => [
    'about' => $about,
    'lines' => [
        'POST /parameter-names/probe.php HTTP/1.1',
        'Host: research.test',
        "Content-Type: {$type}",
        'Content-Length: ' . strlen($body),
        'Connection: close',
    ],
    'body'    => $body,
    'globals' => ['_POST'],
    'payload' => ['parsed'],
];

$multipart = static fn (array $fields): string => implode('', array_map(
    static fn (string $name, string $value): string => "--research\r\nContent-Disposition: form-data; name=\"{$name}\"\r\n\r\n{$value}\r\n",
    array_keys($fields),
    $fields,
)) . "--research--\r\n";

Matter\Research\Http\run(__DIR__, [
    'query-names' => $query(
        'Five names in a query string: one with a dot, one with a space, one with a leading space, one with an opening bracket that is never closed, and one with a dot inside brackets. Each is percent-encoded as `rawurlencode()` encodes it.',
        '?' . $encode($names),
    ),
    'query-plus' => $query(
        'A name with a space written as `+`, which is how URL-encoded form data writes a space.',
        '?c+d=plus',
    ),
    'query-collision' => $query(
        'Four names that differ only in using a dot, an underscore, a space or an opening bracket.',
        '?' . $encode($collision),
    ),
    'query-none' => $query(
        'No query string, to show what each source holds when there is nothing to parse.',
        '',
    ),
    'form-names' => $form(
        'The same five names in a URL-encoded form body.',
        'application/x-www-form-urlencoded',
        $encode($names),
    ),
    'form-collision' => $form(
        'The same four colliding names in a URL-encoded form body.',
        'application/x-www-form-urlencoded',
        $encode($collision),
    ),
    'multipart-names' => $form(
        'The same five names in a multipart form body, which carries each name without encoding.',
        'multipart/form-data; boundary=research',
        $multipart($names),
    ),
    'multipart-collision' => $form(
        'The same four colliding names in a multipart form body.',
        'multipart/form-data; boundary=research',
        $multipart($collision),
    ),
]);
