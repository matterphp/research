<?php

declare(strict_types=1);

// Run from the repository root, with the services up: php http/cookies/test.php

require __DIR__ . '/../../lib/http/harness.php';

$request = static fn (string $about, string ...$cookies): array => [
    'about' => $about,
    'lines' => [
        'GET /cookies/probe.php HTTP/1.1',
        'Host: research.test',
        ...array_values(array_map(static fn (string $cookie): string => "Cookie: {$cookie}", $cookies)),
        'Connection: close',
    ],
    'show'    => ['cookie'],
    'globals' => ['_COOKIE'],
    'payload' => ['cookies'],
];

Matter\Research\Http\run(__DIR__, [
    'plain' => $request('Two cookies with plain names and values, for comparison.', 'first=1; last=2'),
    'names' => $request(
        'Names that hold a dot, a space, a key in brackets and an opening bracket that is never closed.',
        'a.b=dot; c d=space; e[f]=brackets; g[h=open-bracket',
    ),
    'repeated'        => $request('One name twice, with two values.', 'r=one; r=two'),
    'no-equals'       => $request('A pair with no equals sign, between two plain cookies.', 'first=1; bare; last=2'),
    'empty-name'      => $request('A pair with an empty name, between two plain cookies.', 'first=1; =nameless; last=2'),
    'empty-value'     => $request('A pair with an empty value, between two plain cookies.', 'first=1; empty=; last=2'),
    'equals-in-value' => $request('A value that holds an equals sign, between two plain cookies.', 'first=1; eq=a=b; last=2'),
    'quoted'          => $request('A value wrapped in double quotes, between two plain cookies.', 'first=1; q="in quotes"; last=2'),
    'encoded'         => $request(
        'A value with a percent-encoded space, a value with a plus sign, a value with a percent-encoded plus sign, and a value with a percent-encoded semicolon.',
        'percent=a%20b; plus=a+b; encoded-plus=a%2Bb; semicolon=a%3Bb',
    ),
    'no-space'            => $request('Three cookies with no space after each semicolon.', 'a=1;b=2;c=3'),
    'extra-space'         => $request('Three cookies with two spaces after one semicolon and a space before another.', 'a=1;  b=2 ; c=3'),
    'space-around-equals' => $request('Three cookies with a space on both sides of the equals sign, after it, and before it.', 'a = 1; b= 2; c =3'),
    'comma'               => $request('Two cookies separated by a comma and a space in place of a semicolon.', 'a=1, b=2'),
    'two-headers'         => $request('Two `Cookie` header lines, each with two cookies.', 'a=1; b=2', 'c=3; d=4'),
]);
