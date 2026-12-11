<?php

declare(strict_types=1);

// Run from the repository root, with the services up: php http/client-address/test.php

require __DIR__ . '/../../lib/http/harness.php';

// Each request as the address it is sent to, inside the container PHP runs in, and what that address is.
$sent = [
    'ipv4-loopback'     => ['tcp://127.0.0.1:80', 'the IPv4 loopback address'],
    'ipv6-loopback'     => ['tcp://[::1]:80', 'the IPv6 loopback address'],
    'ipv6-unique-local' => ['tcp://[{global}]:80', "the container's own IPv6 address on the Docker network, which is a unique local address"],
    'ipv6-link-local'   => ['tcp://[{link-local}]:80', "the container's own link-local IPv6 address, with the interface as its zone"],
    'unix-socket'       => ['unix:///run/research/http.sock', 'the Unix socket the server listens on, where it listens on one'],
];

Matter\Research\Http\run(__DIR__, array_map(static fn (array $to): array => [
    'about' => "Sent to `{$to[0]}`, {$to[1]}. The client puts the name of its own socket in place of `{name}`.",
    'to'    => $to[0],
    'lines' => [
        'GET /client-address/probe.php HTTP/1.1',
        'Host: research.test',
        'X-Client-Socket: {name}',
        'Connection: close',
    ],
    'server'  => ['REMOTE_ADDR', 'REMOTE_HOST'],
    'payload' => ['remote_addr'],
], $sent));
