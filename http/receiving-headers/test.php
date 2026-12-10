<?php

declare(strict_types=1);

// Run from the repository root, with the services up: php http/receiving-headers/test.php

require __DIR__ . '/../../lib/http/harness.php';

$get = [
    'GET /receiving-headers/probe.php HTTP/1.1',
    'Host: research.test',
];

$order = [
    'lines' => [...$get, 'X-Order-One: 1', 'X-Order-Two: 2', 'X-Order-Three: 3', 'X-Order-Four: 4', 'X-Order-Five: 5', 'Connection: close'],
    'show'  => ['X-Order-One', 'X-Order-Two', 'X-Order-Three', 'X-Order-Four', 'X-Order-Five'],
];

Matter\Research\Http\run(__DIR__, [
    'mixed-case' => [
        'about' => 'A header name in mixed case, in a form no server would produce by tidying a name.',
        'lines' => [...$get, 'x-MiXeD-cAsE: value', 'Connection: close'],
        'show'  => ['x-MiXeD-cAsE'],
    ],
    'colliding-names' => [
        'about' => 'Two names that differ only in using a dash or an underscore.',
        'lines' => [...$get, 'X-Under-Score: dash', 'X_Under_Score: underscore', 'Connection: close'],
        'show'  => ['X-Under-Score'],
    ],
    'repeated' => [
        'about' => 'One header sent twice with different values.',
        'lines' => [...$get, 'X-Repeat: a', 'X-Repeat: b', 'Connection: close'],
        'show'  => ['X-Repeat'],
    ],
    'repeated-list-header' => [
        'about' => 'A header whose value is defined as a list, sent twice.',
        'lines' => [...$get, 'Accept: text/html', 'Accept: application/json', 'Connection: close'],
        'show'  => ['Accept'],
    ],
    'repeated-single-header' => [
        'about' => 'A header defined to hold one value, sent twice with different values.',
        'lines' => [
            'POST /receiving-headers/probe.php HTTP/1.1',
            'Host: research.test',
            'Content-Type: text/plain',
            'Content-Type: application/json',
            'Content-Length: 2',
            'Connection: close',
        ],
        'body' => '{}',
        'show' => ['Content-Type'],
    ],
    'order' => [
        'about' => 'Five headers in a known order, to see the order PHP is handed them in.',
        ...$order,
    ],
    'order-again' => [
        'about' => 'The same request a second time, to see whether that order is fixed.',
        ...$order,
    ],
    'empty-value' => [
        'about' => 'A header with an empty value.',
        'lines' => [...$get, 'X-Empty:', 'Connection: close'],
        'show'  => ['X-Empty'],
    ],
]);
