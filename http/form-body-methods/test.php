<?php

declare(strict_types=1);

// Run from the repository root, with the services up: php http/form-body-methods/test.php

require __DIR__ . '/../../lib/http/harness.php';

$urlencoded = 'field=value';
$multipart  = "--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n"
    . "--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n"
    . "--research--\r\n";

$request = static fn (string $method, string $about, string $type, string $body): array => [
    'about' => $about,
    'lines' => [
        "{$method} /form-body-methods/probe.php HTTP/1.1",
        'Host: research.test',
        "Content-Type: {$type}",
        'Content-Length: ' . strlen($body),
        'Connection: close',
    ],
    'body'    => $body,
    'server'  => ['REQUEST_METHOD'],
    'globals' => ['_POST', '_FILES'],
    'payload' => ['method', 'parsed', 'uploads'],
];

$requests = [];

foreach (['POST', 'PUT', 'PATCH', 'DELETE'] as $method) {
    $requests[strtolower($method) . '-urlencoded'] = $request(
        $method,
        "A URL-encoded form body with one field, sent with `{$method}`.",
        'application/x-www-form-urlencoded',
        $urlencoded,
    );
}

foreach (['POST', 'PUT', 'PATCH', 'DELETE'] as $method) {
    $requests[strtolower($method) . '-multipart'] = $request(
        $method,
        "A multipart form body with one field and one file, sent with `{$method}`.",
        'multipart/form-data; boundary=research',
        $multipart,
    );
}

Matter\Research\Http\run(__DIR__, $requests);
