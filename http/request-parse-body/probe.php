<?php

declare(strict_types=1);

require_once __DIR__ . '/../../lib/http/probe.php';

// Calls request_parse_body() twice and reports what each call gave, with the superglobals and
// php://input on either side of the calls. php://input is read before the calls only when the
// query string is `read-first`. Under RoadRunner php://input is the pipe the payloads arrive on,
// so it is never read.
$input = static fn (): ?string => isset($GLOBALS['research_roadrunner']) ? null : (string) file_get_contents('php://input');
$call  = static function (): array {
    try {
        return ['returned' => request_parse_body()];
    } catch (Throwable $thrown) {
        return ['threw' => $thrown::class, 'message' => $thrown->getMessage()];
    }
};

$seen = ['$_POST before' => $_POST, '$_FILES before' => $_FILES];

if (($_SERVER['QUERY_STRING'] ?? '') === 'read-first') {
    $seen['php://input before'] = $input();
}

$seen += [
    'first call'  => $call(),
    'second call' => $call(),
];
$seen += [
    '$_POST after'      => $_POST,
    '$_FILES after'     => $_FILES,
    'php://input after' => $input(),
];

header('Content-Type: application/json');

echo Matter\Research\Http\report(static fn (): array => $seen);
