<?php

declare(strict_types=1);

require_once __DIR__ . '/../../lib/http/probe.php';

// Compares, inside one process, what PHP put in $_GET or $_POST with what parse_str() makes of the
// same input. parse_str() is given the input twice: as it arrived, and after the route a component
// would take. The route splits the string into pairs as the WHATWG rules for URL-encoded data do,
// without their last step of decoding the bytes as UTF-8. It then encodes each name and value with
// rawurlencode(), and joins them with `=` and `&`. For a multipart
// body the route starts from the pairs that fields.php holds for the group named in X-Group.
//
// Each result of parse_str() is reported as `same as $_GET` or `same as $_POST` when it is identical
// to the superglobal, keys, values, types and order. Otherwise the array is reported. Under
// RoadRunner there is no superglobal, so the arrays are reported. A byte that is not printable ASCII
// is reported as `\xNN`.
$parse = static function (string $string): array {
    parse_str($string, $parsed);

    return $parsed;
};
$split = static function (string $string): array {
    $pairs = [];

    foreach (explode('&', $string) as $piece) {
        if ($piece !== '') {
            $pairs[] = array_map(urldecode(...), explode('=', $piece, 2) + [1 => '']);
        }
    }

    return $pairs;
};
$route = static fn (array $pairs): array => $parse(implode('&', array_map(
    static fn (array $pair): string => rawurlencode($pair[0]) . '=' . rawurlencode($pair[1]),
    $pairs,
)));
$printable = Matter\Research\Http\printable(...);
$against = static fn (string $name, ?array $superglobal, array $parsed): array|string => $parsed === $superglobal ? "same as {$name}" : $printable($parsed);

$roadrunner = $GLOBALS['research_roadrunner']['context'] ?? null;
$query      = $roadrunner['raw_query'] ?? $_SERVER['QUERY_STRING'] ?? '';
$type       = $roadrunner === null ? ($_SERVER['CONTENT_TYPE'] ?? '') : '';
$seen       = [];

if ($query !== '') {
    $get   = $roadrunner === null ? $_GET : null;
    $seen += $get === null ? [] : ['$_GET' => $printable($get)];
    $seen += [
        'parse_str() of the query string' => $against('$_GET', $get, $parse($query)),
        'route from the query string'     => $against('$_GET', $get, $route($split($query))),
    ];
}

if (str_starts_with($type, 'application/x-www-form-urlencoded')) {
    $input = (string) file_get_contents('php://input');
    $seen += [
        '$_POST'                     => $printable($_POST),
        'parse_str() of php://input' => $against('$_POST', $_POST, $parse($input)),
        'route from php://input'     => $against('$_POST', $_POST, $route($split($input))),
    ];
}

if (str_starts_with($type, 'multipart/form-data')) {
    $groups = require __DIR__ . '/fields.php';
    $seen  += [
        '$_POST'                     => $printable($_POST),
        'route from the fields sent' => $against('$_POST', $_POST, $route($groups[$_SERVER['HTTP_X_GROUP']]['fields'])),
    ];
}

header('Content-Type: application/json');

echo Matter\Research\Http\report(static fn (): array => $seen ?: ['compared' => 'nothing']);
