<?php

declare(strict_types=1);

// Reports what PHP holds once a request passes one of its input limits, and every sign of the
// limit that a script can see. The superglobals are reported as summaries, because a request here
// can hold a thousand names or megabytes. The probe gives the same input to parse_str(), and on PUT
// it calls request_parse_body(). Whatever those calls print is caught and reported with them,
// without the file and line, so the only text ahead of the report in a response is what PHP wrote
// before the probe ran.
$start = error_get_last();

if (! headers_sent()) {
    header('Content-Type: application/json');
}

require_once __DIR__ . '/../../lib/http/probe.php';

$depth   = static function (mixed $value) use (&$depth): int {
    return is_array($value) ? 1 + max([0, ...array_values(array_map($depth, $value))]) : 0;
};
$summary = static function (array $values) use ($depth): array|string {
    if (count($values) > 8) {
        return count($values) . ' entries, the last is ' . array_key_last($values);
    }

    return array_map(static fn (mixed $value): string => match (true) {
        is_array($value)             => 'array, ' . $depth($value) . ' deep',
        strlen((string) $value) > 64 => strlen((string) $value) . ' bytes',
        default                      => (string) $value,
    }, $values);
};
$error = static fn (?array $last): ?string => $last === null ? null : $last['message'];
$tried = static function (callable $call) use ($summary, $error): array {
    error_clear_last();
    ob_start();

    try {
        $gave = $summary($call());
    } catch (Throwable $thrown) {
        $gave = ['threw' => $thrown::class, 'message' => $thrown->getMessage()];
    }

    return ['gave' => $gave, 'error_get_last()' => $error(error_get_last()), 'printed' => preg_replace(['~\s+~', '~ in \S+ on line \d+$~'], [' ', ''], trim(strip_tags((string) ob_get_clean())))];
};
$parse = static function (string $string): array {
    parse_str($string, $parsed);

    return $parsed;
};

$roadrunner = $GLOBALS['research_roadrunner'] ?? null;
$method     = $roadrunner['context']['method'] ?? $_SERVER['REQUEST_METHOD'];
$query      = $roadrunner['context']['raw_query'] ?? $_SERVER['QUERY_STRING'] ?? '';
$type       = $roadrunner['context']['header']['Content-Type'][0] ?? $_SERVER['CONTENT_TYPE'] ?? '';
$urlencoded = str_starts_with($type, 'application/x-www-form-urlencoded');
$seen       = ['error_get_last() at the start' => $error($start)];

if ($query === '' && $type === '') {
    $seen['settings'] = array_map(ini_get(...), array_combine(
        $names = ['max_input_vars', 'max_input_nesting_level', 'post_max_size', 'enable_post_data_reading', 'display_errors', 'log_errors', 'error_log'],
        $names,
    ));
}

if ($query !== '') {
    $seen += $roadrunner === null ? ['$_GET' => $summary($_GET)] : [];
    $seen += ['parse_str() of the query string' => $tried(static fn (): array => $parse($query))];
}

if ($type !== '' && $roadrunner === null) {
    $seen += ['$_POST' => $summary($_POST)];

    if ($method === 'PUT') {
        // php://input is left unread, because request_parse_body() returns nothing once it has been read.
        $seen += ['request_parse_body()' => $tried(static fn (): array => request_parse_body()[0])];
    } else {
        $input = (string) file_get_contents('php://input');
        $seen += ['php://input' => strlen($input) . ' bytes'];
        $seen += $urlencoded ? ['parse_str() of php://input' => $tried(static fn (): array => $parse($input))] : [];
    }
}

if ($type !== '' && $roadrunner !== null) {
    $seen += ['payload body' => strlen($roadrunner['body']) . ' bytes'];
    $seen += match (true) {
        $roadrunner['context']['parsed'] => ['payload body, decoded' => $summary((array) json_decode($roadrunner['body'], true))],
        $urlencoded                      => ['parse_str() of the payload body' => $tried(static fn (): array => $parse($roadrunner['body']))],
        default                          => [],
    };
}

echo Matter\Research\Http\report(static fn (): array => $seen);

// A worker keeps its last error from one request to the next.
error_clear_last();
