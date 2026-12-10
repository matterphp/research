<?php

declare(strict_types=1);

// Run from the repository root, with the services up: php http/multipart-parts/test.php

require __DIR__ . '/../../lib/http/harness.php';

/** @var array<string, list<string>> $names */
$names = require __DIR__ . '/names.php';

// A part is its header lines and its content.
$part  = static fn (array $headers, string $content = ''): string => "--research\r\n" . implode("\r\n", $headers) . "\r\n\r\n{$content}\r\n";
$field = static fn (string $name, string $value = ''): string => $part(["Content-Disposition: form-data; name=\"{$name}\""], $value);
$file  = static fn (string $name, string $filename, string $content = 'file content'): string => $part(
    ["Content-Disposition: form-data; name=\"{$name}\"; filename=\"{$filename}\"", 'Content-Type: text/plain'],
    $content,
);
$end   = "--research--\r\n";
$after = $field('after', 'plain');
$shown = static fn (string $parts): string => str_replace("\r\n", "\n", $parts);

// Each entry is what the body is about, the body, and optionally the Content-Type header, a group of names.php, and what the README elides.
$bodies = [
    'kinds' => [
        'A part with a name only, a part with a filename, and a part with a name only that carries its own `Content-Type`.',
        $field('title', 'plain') . $file('upload', 'note.txt') . $part(['Content-Disposition: form-data; name="typed"', 'Content-Type: text/plain; charset=utf-8'], 'typed value') . $end,
    ],
    'empty-filename' => [
        'A part with an empty filename and no content, as a browser sends for a file input with no file chosen. A plain field follows.',
        $part(['Content-Disposition: form-data; name="upload"; filename=""', 'Content-Type: application/octet-stream']) . $after . $end,
    ],
    'empty-file' => [
        'A part with a filename and no content. A plain field follows.',
        $file('upload', 'empty.txt', '') . $after . $end,
    ],
    'no-name-field' => [
        'A part with no name and no filename. A plain field follows.',
        $part(['Content-Disposition: form-data'], 'nameless') . $after . $end,
    ],
    'no-name-file' => [
        'A part with a filename and no name. A plain field follows.',
        $part(['Content-Disposition: form-data; filename="orphan.txt"', 'Content-Type: text/plain'], 'file content') . $after . $end,
    ],
    'field-and-file' => [
        'One name used for a text field and then for a file.',
        $field('x', 'text') . $file('x', 'x.txt') . $end,
    ],
];

foreach ($names as $group => $list) {
    $bodies[$group] = [
        'The names of the `' . $group . '` group of [names.php](names.php). Each is sent as a text field and then as a file, and both carry the position of the name in the group.',
        implode('', array_map(static fn (string $name, int $at): string => $field($name, (string) ($at + 1)) . $file($name, ($at + 1) . '.txt'), $list, array_keys($list))) . $end,
        'group' => $group,
    ];
}

$filenames = [
    'filename-parent'         => ['a filename that starts with `../`', '../x.txt'],
    'filename-windows'        => ['a filename that is a Windows path', 'C:\dir\x.txt'],
    'filename-escaped-quote'  => ['a filename with a double quote, escaped with a backslash', 'quo\"te.txt'],
    'filename-backslash'      => ['a filename with a backslash, escaped with a backslash', 'back\\\\slash.txt'],
    'filename-percent-quote'  => ['a filename with a double quote, sent as `%22`', 'pct%22quote.txt'],
    'filename-utf8'           => ['a filename with the UTF-8 bytes `C3 A9`', "\xC3\xA9.txt"],
    'filename-latin1'         => ['a filename with the byte `E9`, which is not valid UTF-8', "\xE9.txt"],
];

foreach ($filenames as $name => [$about, $filename]) {
    $bodies[$name] = ["A file with {$about}. A plain field follows.", $file('upload', $filename) . $after . $end];
}

// The two bodies over 1 MiB come after a body with no file. nginx refuses them before PHP runs, so the
// request after them reports the temporary files of the request before them.
$bodies += [
    'filename-star' => [
        'A file whose part has `filename*` and no `filename`. A plain field follows.',
        $part(["Content-Disposition: form-data; name=\"upload\"; filename*=UTF-8''star%20name.txt", 'Content-Type: text/plain'], 'file content') . $after . $end,
    ],
    'filename-both' => [
        'A file whose part has `filename` and then `filename*`, with different names. A plain field follows.',
        $part(["Content-Disposition: form-data; name=\"upload\"; filename=\"plain.txt\"; filename*=UTF-8''star.txt", 'Content-Type: text/plain'], 'file content') . $after . $end,
    ],
    'many-files' => [
        'Twenty-two files, `u0` to `u21`. The default value of `max_file_uploads` is 20.',
        implode('', array_map(static fn (int $number): string => $file("u{$number}", "u{$number}.txt", 'x'), range(0, 21))) . $end,
        'elide' => [$shown(implode('', array_map(static fn (int $number): string => $file("u{$number}", "u{$number}.txt", 'x'), range(2, 19)))) => "[u2 to u19, each in the same form]\n"],
    ],
    'many-parts' => [
        'A body of 1,030 parts, the text fields `n0` to `n1029`. `max_multipart_body_parts` is -1 by default, which PHP documents as the sum of `max_input_vars` and `max_file_uploads`, 1,020 here.',
        implode('', array_map(static fn (int $number): string => $field("n{$number}"), range(0, 1029))) . $end,
        'elide' => [$shown(implode('', array_map(static fn (int $number): string => $field("n{$number}"), range(2, 1027)))) => "[n2 to n1027, each in the same form]\n"],
    ],
    'large-file' => [
        'One file of 2,098,176 bytes, which is 1 KiB over the default value of `upload_max_filesize`, 2M. A plain field follows.',
        $file('upload', 'large.txt', str_repeat('a', 2 * 1024 * 1024 + 1024)) . $after . $end,
    ],
    'large-field' => [
        'One text field of 3 MiB, which is over `upload_max_filesize` and under `post_max_size`. A plain field follows.',
        $field('large', str_repeat('a', 3 * 1024 * 1024)) . $after . $end,
    ],
    'max-file-size' => [
        'A `MAX_FILE_SIZE` field with the value 10, then a file of 100 bytes and a file of 5 bytes.',
        $field('MAX_FILE_SIZE', '10') . $file('big', 'big.txt', str_repeat('b', 100)) . $file('small', 'small.txt', 'small') . $end,
    ],
    'no-final-boundary' => [
        'A text field and a file, with no final boundary after them.',
        $field('title', 'plain') . $file('upload', 'note.txt'),
    ],
    'wrong-boundary' => [
        'A text field and a file in a body whose boundary is `other`, where the header says `research`.',
        str_replace('--research', '--other', $field('title', 'plain') . $file('upload', 'note.txt') . $end),
    ],
    'no-disposition' => [
        'A part with a `Content-Type` and no `Content-Disposition`, between two plain fields.',
        $field('before', 'plain') . $part(['Content-Type: text/plain'], 'orphan') . $after . $end,
    ],
    'no-boundary-parameter' => [
        'A text field and a file, where the `Content-Type` header names no boundary.',
        $field('title', 'plain') . $file('upload', 'note.txt') . $end,
        'type' => 'multipart/form-data',
    ],
];

$requests = [];

foreach (['POST' => 'Sent with `POST`.', 'PUT' => 'Sent with `PUT`, where the probe calls `request_parse_body()`.'] as $method => $how) {
    foreach ($bodies as $name => $body) {
        $requests[strtolower($method) . "-{$name}"] = [
            'about' => "{$body[0]} {$how}",
            'lines' => [
                "{$method} /multipart-parts/probe.php HTTP/1.1",
                'Host: research.test',
                ...(isset($body['group']) ? ["X-Group: {$body['group']}"] : []),
                'Content-Type: ' . ($body['type'] ?? 'multipart/form-data; boundary=research'),
                'Content-Length: ' . strlen($body[1]),
                'Connection: close',
            ],
            'body'    => $body[1],
            'payload' => ['parsed', 'uploads'],
            'elide'   => $body['elide'] ?? [],
        ];
    }
}

Matter\Research\Http\run(__DIR__, $requests);
