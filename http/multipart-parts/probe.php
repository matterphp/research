<?php

declare(strict_types=1);

use function Matter\Research\Http\printable;

// Reports what PHP made of the parts of a multipart body: the fields, the files, and each
// temporary file. On POST these come from $_POST and $_FILES. On PUT the probe calls
// request_parse_body() and reports what it returned. A byte that is not printable ASCII is
// reported as `\xNN`. A string of more than 200 bytes is reported as its length, and an array of
// more than 30 entries as its count and its last name.
//
// Each request also reports whether the temporary files of the request before it still exist. The
// probe leaves their paths in a file for the next request to read.
//
// For a group of names.php, named in X-Group, the probe turns the files into a tree with one entry
// for each file, whose value is the number in the file's name. It compares that tree with the text
// fields, and with what parse_str() gives for the same names and numbers.
$start = error_get_last();

if (! headers_sent()) {
    header('Content-Type: application/json');
}

require_once __DIR__ . '/../../lib/http/probe.php';

$roadrunner = $GLOBALS['research_roadrunner'] ?? null;
$handoff    = '/tmp/research-uploads.json';
$strings    = static function (mixed $value, ?string $under = null): array {
    $found = [];

    array_walk_recursive($value, static function (mixed $leaf, int|string $key) use (&$found, $under): void {
        if (is_string($leaf) && $leaf !== '' && ($under === null || $key === $under)) {
            $found[] = $leaf;
        }
    });

    return $found;
};

$shown = static function (mixed $value) use (&$shown): mixed {
    return match (true) {
        is_array($value) && count($value) > 30    => count($value) . ' entries, the last is ' . array_key_last($value),
        is_array($value)                         => array_map($shown, $value),
        is_string($value) && strlen($value) > 200 => strlen($value) . ' bytes',
        default                                  => $value,
    };
};

clearstatcache();

$seen = [
    'error_get_last() at the start'         => $start === null ? null : $start['message'],
    'temporary files of the request before' => array_map(
        static fn (string $path): string => file_exists($path) ? 'exists' : 'gone',
        array_combine($before = (array) json_decode((string) @file_get_contents($handoff), true), $before),
    ),
];

$post  = $_POST;
$files = $_FILES;

if ($roadrunner !== null) {
    $paths = $strings((array) json_decode($roadrunner['context']['uploads'], true), 'tmpName');
    $seen += ['payload body' => $roadrunner['context']['parsed'] && strlen($roadrunner['body']) <= 300 ? $roadrunner['body'] : strlen($roadrunner['body']) . ' bytes'];
} elseif ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    try {
        [$post, $files] = request_parse_body();
        $seen          += ['request_parse_body()' => ['fields' => printable($shown($post)), 'files' => printable($shown($files))]];
    } catch (Throwable $thrown) {
        $seen += ['request_parse_body()' => ['threw' => $thrown::class, 'message' => $thrown->getMessage()]];
    }

    $seen += ['error_get_last() after the call' => error_get_last() === $start ? null : error_get_last()['message'] ?? null];
} else {
    $seen += ['$_POST' => printable($shown($post)), '$_FILES' => printable($shown($files))];
}

$paths ??= $strings(array_column($files, 'tmp_name'));
$seen   += ['temporary files' => array_map(
    static fn (string $path): array => ['exists' => file_exists($path), 'is_uploaded_file()' => is_uploaded_file($path), 'bytes' => @filesize($path)],
    array_combine($paths, $paths),
)];

file_put_contents($handoff, json_encode($paths));

$group = $_SERVER['HTTP_X_GROUP'] ?? null;

if ($group !== null && $roadrunner === null) {
    $number = static function (mixed $name) use (&$number): mixed {
        return is_array($name) ? array_map($number, $name) : basename((string) $name, '.txt');
    };
    $tree = array_map(static fn (array $file): mixed => $number($file['name'] ?? null), $files);

    $pairs = [];

    foreach ((require __DIR__ . '/names.php')[$group] as $position => $name) {
        $pairs[] = rawurlencode($name) . '=' . ($position + 1);
    }

    parse_str(implode('&', $pairs), $parsed);

    $seen += [
        'files as a tree'              => printable($tree),
        'text fields against the tree' => $post === $tree ? 'same' : 'differ',
        'parse_str() against the tree' => $parsed === $tree ? 'same' : printable($parsed),
    ];
}

echo Matter\Research\Http\report(static fn (): array => $seen);

// A worker keeps its last error from one request to the next.
error_clear_last();
