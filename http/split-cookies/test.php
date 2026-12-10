<?php

declare(strict_types=1);

// Run from the repository root, with the services up: php http/split-cookies/test.php

require __DIR__ . '/../../lib/http/harness.php';

$request = static fn (string $about, string $protocol, string ...$cookies): array => [
    'about' => $about,
    'lines' => [
        "GET /split-cookies/probe.php {$protocol}",
        'Host: research.test',
        ...array_values(array_map(static fn (string $cookie): string => "Cookie: {$cookie}", $cookies)),
        ...($protocol === 'HTTP/2' ? [] : ['Connection: close']),
    ],
    'show'    => ['cookie'],
    'server'  => ['SERVER_PROTOCOL'],
    'globals' => ['_COOKIE'],
    'payload' => ['cookies', 'protocol'],
];

Matter\Research\Http\run(__DIR__, [
    'single'    => $request('Four cookies in one `cookie` field, over HTTP/2, for comparison.', 'HTTP/2', 'a=1; b=2; c=3; d=4'),
    'two'       => $request('The same four cookies in two `cookie` fields, over HTTP/2.', 'HTTP/2', 'a=1; b=2', 'c=3; d=4'),
    'several'   => $request('The same four cookies in four `cookie` fields, over HTTP/2.', 'HTTP/2', 'a=1', 'b=2', 'c=3', 'd=4'),
    'comma'     => $request('Two `cookie` fields over HTTP/2. The value in the first holds a comma.', 'HTTP/2', 'a=1,2', 'b=3'),
    'spaces'    => $request('Two `cookie` fields over HTTP/2. The value in the first holds spaces.', 'HTTP/2', 'a=one two three', 'b=4'),
    'http1-two' => $request('The four cookies in two `Cookie` header lines, over HTTP/1.1, for comparison.', 'HTTP/1.1', 'a=1; b=2', 'c=3; d=4'),
]);
