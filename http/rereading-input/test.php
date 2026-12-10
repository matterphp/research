<?php

declare(strict_types=1);

// Run from the repository root, with the services up: php http/rereading-input/test.php

require __DIR__ . '/../../lib/http/harness.php';

// Each kind of body as its method, its content type, a description, and what stands before and after the padding.
$kinds = [
    'json-post'      => ['POST', 'application/json', 'A JSON body', '{"request":"%s","pad":"', '"}'],
    'json-put'       => ['PUT', 'application/json', 'A JSON body', '{"request":"%s","pad":"', '"}'],
    'form-post'      => ['POST', 'application/x-www-form-urlencoded', 'A URL-encoded form body', 'request=%s&pad=', ''],
    'multipart-put'  => ['PUT', 'multipart/form-data; boundary=research', 'A multipart form body', "--research\r\nContent-Disposition: form-data; name=\"request\"\r\n\r\n%s\r\n--research\r\nContent-Disposition: form-data; name=\"pad\"\r\n\r\n", "\r\n--research--\r\n"],
    'multipart-post' => ['POST', 'multipart/form-data; boundary=research', 'A multipart form body', "--research\r\nContent-Disposition: form-data; name=\"request\"\r\n\r\n%s\r\n--research\r\nContent-Disposition: form-data; name=\"pad\"\r\n\r\n", "\r\n--research--\r\n"],
];

// The length of each body. A small body has no padding.
$sizes = ['small' => null, '1mib' => 1024 * 1024, '6mib' => 6 * 1024 * 1024];

// The padding is the numbers from 0000000 up, each followed by a full stop, so that no two parts of a body are alike.
$numbers = implode('', array_map(static fn (int $number): string => sprintf('%07d.', $number), range(0, 6 * 1024 * 128 - 1)));

$does = [
    'reread'      => 'The probe reads the stream, rewinds the handle and reads again, then reads a second handle.',
    'two-handles' => 'The probe reads two handles in turn, %s bytes at a time.',
    'seek'        => 'The probe seeks to byte %s before it reads, then seeks again on a second handle that has read the stream.',
];

$requests = [];

foreach ($does as $do => $steps) {
    foreach ($kinds as $kind => [$method, $type, $described, $head, $after]) {
        foreach ($sizes as $size => $bytes) {
            $name   = "{$do}-{$kind}-{$size}";
            $before = sprintf($head, $name);
            $pad    = $bytes === null ? '' : substr($numbers, 0, $bytes - strlen($before . $after));
            $body   = $before . $pad . $after;
            $middle = intdiv(strlen($body), 2);
            $chunk  = $bytes === null ? 7 : 8192;
            // The README shows the first two numbers of the padding, its last whole number and what follows that.
            $tail = 8 + strlen($pad) % 8;

            $requests[$name] = [
                'about' => "{$described} of " . number_format(strlen($body)) . " bytes, sent with `{$method}`. "
                    . sprintf($steps, $do === 'seek' ? number_format($middle) : number_format($chunk)),
                'lines' => [
                    "{$method} /rereading-input/probe.php?do={$do}" . ['reread' => '', 'two-handles' => "&chunk={$chunk}", 'seek' => "&to={$middle}"][$do] . ' HTTP/1.1',
                    'Host: research.test',
                    "Content-Type: {$type}",
                    'Content-Length: ' . strlen($body),
                    'X-Sha1: ' . sha1($body),
                    ...($do === 'seek' ? ['X-Sha1-From-Middle: ' . sha1(substr($body, $middle))] : []),
                    'Connection: close',
                ],
                'body'  => $body,
                'elide' => $pad === '' ? [] : [substr($pad, 16, -$tail) => sprintf('[the numbers 0000002 to %07d, each in the same form]', intdiv(strlen($pad), 8) - 2)],
            ];
        }
    }
}

// On a worker this request follows a body of 6 MiB.
$requests['no-body'] = [
    'about' => 'A `GET` request with no body, sent last. The probe reads the stream as it does for `reread`.',
    'lines' => ['GET /rereading-input/probe.php?do=reread HTTP/1.1', 'Host: research.test', 'Connection: close'],
];

Matter\Research\Http\run(__DIR__, $requests);
