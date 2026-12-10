<?php

declare(strict_types=1);

// Run from the repository root, with the services up: php http/input-limits/test.php

require __DIR__ . '/../../lib/http/harness.php';

$get = static fn (string $about, string $query, array $elide = []): array => [
    'about' => $about,
    'lines' => ["GET /input-limits/probe.php?{$query} HTTP/1.1", 'Host: research.test', 'Connection: close'],
    'elide' => $elide,
];

$send = static fn (string $method, string $about, string $type, string $body, array $elide = []): array => [
    'about' => $about,
    'lines' => [
        "{$method} /input-limits/probe.php HTTP/1.1",
        'Host: research.test',
        "Content-Type: {$type}",
        'Content-Length: ' . strlen($body),
        'Connection: close',
    ],
    'body'    => $body,
    'payload' => ['parsed'],
    'elide'   => $elide,
];

$encode = static fn (array $names): string => implode('&', array_map(static fn (string $name): string => "{$name}=", $names));
$part   = static fn (string $name, string $value = ''): string => "--research\r\nContent-Disposition: form-data; name=\"{$name}\"\r\n\r\n{$value}\r\n";
$parts  = static fn (array $names): string => implode('', array_map($part, $names));
$end    = "--research--\r\n";

$urlencoded = 'application/x-www-form-urlencoded';
$multipart  = 'multipart/form-data; boundary=research';

// The names n0 to n1004, which is five more than max_input_vars allows by default. The README shows the first two and the last two.
$names  = array_map(static fn (int $number): string => "n{$number}", range(0, 1004));
$middle = array_slice($names, 2, -2);
$elided = [
    $encode($middle)                           => '[n2 to n1002, each in the same form]',
    str_replace("\r\n", "\n", $parts($middle)) => "[n2 to n1002, each in the same form]\n",
];

// Three names with 63, 64 and 65 keys in brackets, around max_input_nesting_level, and a plain name after them.
$nested  = static fn (int $keys): string => "x{$keys}" . str_repeat('[k]', $keys);
$nesting = [[$nested(63), 'keys-63'], [$nested(64), 'keys-64'], [$nested(65), 'keys-65'], ['after', 'plain']];

$requests = [
    'vars-query-1000' => $get(
        'A query string with 1,000 names, `n0` to `n999`, each with an empty value. That is the default value of `max_input_vars`.',
        $encode(array_slice($names, 0, 1000)),
        [$encode(array_slice($names, 2, 996)) => '[n2 to n997, each in the same form]'],
    ),
    'vars-query' => $get('A query string with 1,005 names, `n0` to `n1004`, each with an empty value.', $encode($names), $elided),
    'vars-form'  => $send('POST', 'The 1,005 names in a URL-encoded form body.', $urlencoded, $encode($names), $elided),
    'vars-multipart' => $send('POST', 'The 1,005 names in a multipart form body, one part for each.', $multipart, $parts($names) . $end, $elided),
    'vars-put-form' => $send('PUT', 'The URL-encoded body of 1,005 names sent with `PUT`, where the probe calls `request_parse_body()`.', $urlencoded, $encode($names), $elided),
    'vars-put-multipart' => $send('PUT', 'The multipart body of 1,005 names sent with `PUT`, where the probe calls `request_parse_body()`.', $multipart, $parts($names) . $end, $elided),
    'nesting-query' => $get(
        'Three names with 63, 64 and 65 keys in brackets, then a plain name, in a query string. The default value of `max_input_nesting_level` is 64.',
        implode('&', array_map(static fn (array $field): string => "{$field[0]}={$field[1]}", $nesting)),
    ),
    'nesting-form' => $send('POST', 'The same four names in a URL-encoded form body.', $urlencoded, implode('&', array_map(static fn (array $field): string => "{$field[0]}={$field[1]}", $nesting))),
    'nesting-multipart' => $send('POST', 'The same four names in a multipart form body.', $multipart, implode('', array_map(static fn (array $field): string => $part(...$field), $nesting)) . $end),
];

// A query string of one name and one value, at each length from 1 KiB to 2 MiB.
foreach ([1024, 2048, 4096, 8192, 16384, 32768, 65536, 131072, 262144, 524288, 1048576, 2097152] as $length) {
    $requests["query-{$length}"] = $get('A query string of ' . number_format($length) . ' bytes: the name `q` and one value.', 'q=' . str_repeat('a', $length - 2));
}

// A body over nginx's default limit of 1 MiB, and a body over the default value of post_max_size, which is 8 MiB.
foreach (['2 MiB' => 2 * 1024 * 1024, '9 MiB' => 9 * 1024 * 1024] as $size => $bytes) {
    $name = strtolower(str_replace(' ', '', $size));

    $requests["body-form-{$name}"]      = $send('POST', "A URL-encoded form body of {$size}: the name `f` and one value.", $urlencoded, 'f=' . str_repeat('a', $bytes - 2));
    $requests["body-multipart-{$name}"] = $send('POST', "A multipart form body of {$size}: one part with the name `f`.", $multipart, $part('f', str_repeat('a', $bytes - strlen($part('f') . $end))) . $end);
}

Matter\Research\Http\run(__DIR__, $requests);
