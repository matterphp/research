<?php

declare(strict_types=1);

// Run from the repository root, with the services up: php http/request-methods/test.php

require __DIR__ . '/../../lib/http/harness.php';

$request = static fn (string $method, string $about): array => [
    'about'   => $about,
    'lines'   => ["{$method} /request-methods/probe.php HTTP/1.1", 'Host: research.test', 'Connection: close'],
    'server'  => ['REQUEST_METHOD'],
    'payload' => ['method'],
];

Matter\Research\Http\run(__DIR__, [
    'head'        => $request('HEAD', 'A method whose response has no body.'),
    'post'        => $request('POST', 'A standard method, sent without a body.'),
    'put'         => $request('PUT', 'A standard method, sent without a body.'),
    'patch'       => $request('PATCH', 'A standard method, sent without a body.'),
    'delete'      => $request('DELETE', 'A standard method.'),
    'options'     => $request('OPTIONS', 'A standard method, sent for a path and not for `*`.'),
    'trace'       => $request('TRACE', 'A standard method that asks for the request to be echoed back.'),
    'connect'     => $request('CONNECT', 'A standard method, sent with a path where a host and port belong.'),
    'query'       => $request('QUERY', 'A method for a safe request that carries a body, sent here without one.'),
    'propfind'    => $request('PROPFIND', 'A registered method from WebDAV.'),
    'purge'       => $request('PURGE', 'An unregistered method that Squid accepts for removing a cached entry.'),
    'unknown'     => $request('FOO', 'A made-up method.'),
    'with-hyphen' => $request('FOO-BAR', 'A made-up method with a hyphen, which the grammar for a method allows.'),
    'lowercase'   => $request('get', 'A registered method in lowercase. Methods are case-sensitive, so this is not `GET`.'),
    'mixed-case'  => $request('Get', 'A registered method in mixed case.'),
]);
