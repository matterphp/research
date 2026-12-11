<?php

declare(strict_types=1);

// Reports four checks of the address and port PHP holds for the client.
//
// The address is `$_SERVER['REMOTE_ADDR']` and the port is `$_SERVER['REMOTE_PORT']`. Under
// RoadRunner the address is the `remote_addr` field of the context, and the context has no field
// for the port.
//
// The client sends the name of its own socket in `X-Client-Socket`, as PHP gives it: `address:port`
// for IPv4, `[address]:port` for IPv6, and nothing for a socket with no name. The address and the
// port are each compared with that name, as text. The baseline request has no such header.

require_once __DIR__ . '/../../lib/http/probe.php';

$context = $GLOBALS['research_roadrunner']['context'] ?? null;
$address = $context === null ? $_SERVER['REMOTE_ADDR'] ?? null : $context['remote_addr'];
$port    = $_SERVER['REMOTE_PORT'] ?? null;
$name    = $context === null ? $_SERVER['HTTP_X_CLIENT_SOCKET'] ?? null : $context['header']['X-Client-Socket'][0] ?? null;
$client  = preg_match('~^\[?(.+?)\]?:(\d+)$~', (string) $name, $match) === 1 ? ['address' => $match[1], 'port' => $match[2]] : null;
$none    = $name === null ? 'the request gave no name' : 'the client socket has no name';

echo Matter\Research\Http\report(static fn (): array => [
    'filter_var() of the address with FILTER_VALIDATE_IP' => $address === null ? 'no address' : filter_var($address, FILTER_VALIDATE_IP),
    "the address against the client socket's"             => match (true) {
        $address === null                                   => 'no address',
        $client === null                                    => $none,
        $address === $client['address']                     => 'the same',
        $address === '::ffff:' . $client['address']         => 'the same, after `::ffff:`',
        str_starts_with($address, $client['address'] . '%') => 'the same, then a zone',
        default                                             => 'different',
    },
    'the port' => match (true) {
        $port === null => 'absent',
        default        => (is_int($port) ? 'an integer, ' : 'a string, ') . match (true) {
            $port === ''                            => 'empty',
            ! ctype_digit((string) $port)           => 'not digits',
            (int) $port === 0                       => 'zero',
            (int) $port <= 65535                    => 'from 1 to 65535',
            default                                 => 'over 65535',
        },
    },
    "the port against the client socket's" => match (true) {
        $port === null                     => 'no port',
        $client === null                   => $none,
        (string) $port === $client['port'] => 'the same',
        default                            => 'different',
    },
]);
