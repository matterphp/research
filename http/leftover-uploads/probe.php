<?php

declare(strict_types=1);

// Does what the `do` parameter of the query string names, then lists PHP's temporary directory.
//
//   do=clear  Remove every file the list would show, and report the sizes of those removed.
//   do=list   Nothing more.
//   do=once   Call request_parse_body().
//   do=twice  Call request_parse_body() twice.
//   do=limit  Call request_parse_body() with max_multipart_body_parts at 1.
//   do=exit   Call exit() once the report is sent, which ends a worker script.
//
// The list holds the size of each file in PHP's temporary directory whose name starts with `php`,
// smallest first. Each upload request of the case sends a file of a size of its own, so a size in
// the list names the request that left the file.
//
// A call is reported as what it threw, or as the fields it returned and one line for each file.
//
// Under RoadRunner the probe calls nothing, because php://input is the pipe the payloads arrive on.
require_once __DIR__ . '/../../lib/http/probe.php';

$files = static function (): array {
    clearstatcache();

    return glob(sys_get_temp_dir() . '/php*') ?: [];
};

$sizes = static function (array $paths): array {
    $sizes = array_map(filesize(...), $paths);
    sort($sizes);

    return $sizes;
};

$upload = static fn (array $file): string => "{$file['name']}, {$file['size']} bytes, error {$file['error']}";

$call = static function (array $options = []) use ($upload): array {
    try {
        [$fields, $uploads] = request_parse_body($options);
    } catch (Throwable $thrown) {
        return ['threw' => $thrown::class, 'message' => $thrown->getMessage()];
    }

    return ['fields' => $fields, 'files' => array_map(
        static fn (array $file): string => $upload($file) . ', temporary file ' . (is_file($file['tmp_name']) ? 'exists' : 'does not exist'),
        $uploads,
    )];
};

$do   = ($GLOBALS['research_roadrunner'] ?? null) === null ? $_GET['do'] ?? null : 'nothing';
$seen = match ($do) {
    'nothing' => ['request_parse_body()' => 'not called'],
    'clear'   => ['removed' => $sizes($files())],
    'once'    => ['call' => $call()],
    'twice'   => ['first call' => $call(), 'second call' => $call()],
    'limit'   => ['call' => $call(['max_multipart_body_parts' => 1])],
    default   => [],
};

if ($do === 'clear') {
    array_map(unlink(...), $files());
}

if ($do !== null && $do !== 'nothing') {
    $seen += ['$_FILES' => array_map($upload, $_FILES), 'temporary files' => $sizes($files())];
}

echo Matter\Research\Http\report($do === null ? null : static fn (): array => $seen);

if ($do === 'exit') {
    exit;
}
