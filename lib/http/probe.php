<?php

declare(strict_types=1);

namespace Matter\Research\Http;

/**
 * Everything PHP was handed for the current request, as JSON. The same JSON is left in a file,
 * because a response does not always carry it back. The response to HEAD has no body.
 *
 * A worker script may set two globals before it runs a probe. `research_worker` holds the number
 * of requests that worker has handled. `research_roadrunner` holds the payload RoadRunner
 * delivered, as the two strings it arrived as.
 *
 * A case that acts on the request passes `$after`. It runs once everything else has been read, and
 * what it returns is reported under `after`.
 *
 * @param (callable(): array<string, mixed>)|null $after
 */
function report(?callable $after = null): string
{
    $roadrunner = $GLOBALS['research_roadrunner'] ?? null;

    $report = json_encode([
        'probe'                  => 'matter-research',
        'id'                     => bin2hex(random_bytes(8)),
        'php'                    => ['version' => PHP_VERSION, 'sapi' => PHP_SAPI, 'pid' => getmypid()],
        'worker'                 => $GLOBALS['research_worker'] ?? null,
        '_SERVER'                => $_SERVER,
        '_GET'                   => $_GET,
        '_POST'                  => $_POST,
        '_COOKIE'                => $_COOKIE,
        '_FILES'                 => $_FILES,
        'getallheaders'          => function_exists('getallheaders') ? getallheaders() : null,
        'apache_request_headers' => function_exists('apache_request_headers') ? apache_request_headers() : null,
        // Under RoadRunner php://input is the pipe the payloads arrive on, so it is left alone.
        'input'                  => $roadrunner === null ? file_get_contents('php://input') : null,
        'roadrunner'             => $roadrunner,
        'after'                  => $after === null ? null : $after(),
        // ponytail: bytes that are not UTF-8 are substituted. Report base64 beside the text when a case sends such bytes.
    ], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

    file_put_contents('/tmp/research-report.json', $report);

    return $report;
}

/**
 * A value with every byte that is not printable ASCII written as `\xNN`, in its keys and in its
 * strings. A probe uses it where a report has to show the bytes PHP held.
 */
function printable(mixed $value): mixed
{
    $escape = static fn (string $text): string => (string) preg_replace_callback('~[^\x20-\x7E]~', static fn (array $byte): string => sprintf('\x%02X', ord($byte[0])), $text);

    if (! is_array($value)) {
        return is_string($value) ? $escape($value) : $value;
    }

    $escaped = [];

    foreach ($value as $key => $entry) {
        $escaped[is_string($key) ? $escape($key) : $key] = printable($entry);
    }

    return $escaped;
}
