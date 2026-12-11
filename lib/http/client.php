<?php

declare(strict_types=1);

// Runs with `php -r` inside the container PHP runs in, for a request that names the address it is
// sent to. It connects to the address, writes the request, reads until the server closes the
// connection or goes quiet, and prints what happened as JSON. `name` is the address and port the
// client's own socket has, or null where the socket has no name. `{name}` in the request is replaced
// with that name before the request is written.
//
// In the address, `{link-local}` stands for the container's link-local IPv6 address with its
// interface as the zone, and `{global}` for its IPv6 address of global scope. Both are read from
// /proc/net/if_inet6.

[, $to, $request, $timeout] = $_SERVER['argv'];

$own = [];

foreach (@file('/proc/net/if_inet6') ?: [] as $line) {
    [$hex, , , $scope, , $interface] = (array) preg_split('~\s+~', trim($line));
    $address                         = inet_ntop((string) hex2bin((string) $hex));

    if ($scope === '20') {
        $own['{link-local}'] ??= "{$address}%{$interface}";
    } elseif ($scope === '00') {
        $own['{global}'] ??= $address;
    }
}

$to     = strtr($to, $own);
$socket = str_contains($to, '{') ? false : @stream_socket_client($to, $code, $message, 2);

if ($socket === false) {
    echo json_encode(['to' => $to, 'error' => $message ?? 'the container has no such address']);

    return;
}

stream_set_timeout($socket, (int) $timeout);

$name     = stream_socket_get_name($socket, false);
$response = '';
$ended    = 'closed';

fwrite($socket, str_replace('{name}', (string) $name, (string) base64_decode($request)));

while (! feof($socket)) {
    $response .= (string) fread($socket, 65536);

    if (stream_get_meta_data($socket)['timed_out']) {
        $ended = 'timeout';

        break;
    }
}

echo json_encode(['to' => $to, 'name' => $name === false ? null : $name, 'ended' => $ended, 'response' => base64_encode($response)]);
