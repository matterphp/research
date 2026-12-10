<?php

declare(strict_types=1);

// Checks the harness's own reading of a response and of a report. Run: php lib/http/check.php

use function Matter\Research\Http\handed;
use function Matter\Research\Http\outcome;
use function Matter\Research\Http\parse;
use function Matter\Research\Http\shorten;
use function Matter\Research\Http\shown;
use function Matter\Research\Http\streamed;
use function Matter\Research\Http\unchunk;
use function Matter\Research\Http\unsent;
use function Matter\Research\Http\variants;

require __DIR__ . '/harness.php';

$check = static function (bool $holds, string $what): void {
    if (! $holds) {
        fwrite(STDERR, "FAILED: {$what}\n");

        exit(1);
    }
};

$chunked = parse("HTTP/1.1 200 OK\r\nTransfer-Encoding: chunked\r\n\r\n3\r\nabc\r\n2\r\nde\r\n0\r\n\r\nHTTP/1.1 400 Bad Request\r\n\r\n");
$check($chunked['status'] === 'HTTP/1.1 200 OK' && $chunked['body'] === 'abcde', 'a chunked body is joined');
$check($chunked['rest'] === "HTTP/1.1 400 Bad Request\r\n\r\n", 'a second response is kept apart from the first');

$sized = parse("HTTP/1.1 200 OK\r\nContent-Length: 2\r\n\r\nokHTTP/1.1 400 Bad Request\r\n\r\n");
$check($sized['body'] === 'ok' && str_starts_with($sized['rest'], 'HTTP/1.1 400'), 'a sized body ends at its length');
$check(parse('')['status'] === null && parse('garbage')['body'] === 'garbage', 'bytes that are not a response have no status');

$report = [
    '_SERVER'                => ['HTTP_HOST' => 'research.test', 'HTTP_X_STALE' => 'old', 'CONTENT_TYPE' => '', 'SERVER_NAME' => 'localhost'],
    'getallheaders'          => ['Host' => 'research.test', 'X-Stale' => 'old'],
    'apache_request_headers' => ['X-Stale' => 'old', 'Host' => 'research.test'],
    'input'                  => 'left over',
    'roadrunner'             => null,
];

$check(array_column(unsent($report, "GET / HTTP/1.1\r\nhost: research.test\r\n\r\n"), 0) === ["\$_SERVER['HTTP_X_STALE']", "getallheaders()['X-Stale']", 'body'], 'a header and a body that were not sent are found');
$check(array_column(handed($report, ['show' => ['host'], 'server' => ['SERVER_NAME']]), 0) === ["\$_SERVER['HTTP_HOST']", "\$_SERVER['SERVER_NAME']", "getallheaders()['Host']"], 'a header is found wherever it surfaced');

$ok  = parse("HTTP/1.1 200 OK\r\n\r\n") + ['ended' => 'closed', 'report' => null, 'from' => null];
$bad = array_replace($ok, ['status' => 'HTTP/1.1 400 Bad Request']);
$check(array_column(variants([$ok, $bad, $ok], []), 'times') === [2, 1], 'sends that gave the same result are counted together');

$check(shorten(['a' => str_repeat('x', 5000), 'b' => range(1, 300), 'c' => 'kept']) === ['a' => str_repeat('x', 64) . '[cut, 5000 bytes in all]', 'b' => [1, 2, 3, 4, 5, 6, 7, 8, '[cut]' => '300 entries in all'], 'c' => 'kept'], 'a long string and a long array are cut, with a note of their size');
$check(shown('q=' . str_repeat('a', 70) . "\xFF\x00") === 'q=a[70 times]\xFF\x00', 'a run of one byte and a byte that is not printable are shown readably');
$check(shown(str_repeat('a', 3_000_000) . 'b') === 'a[3000000 times]b', 'a run of megabytes is shown as a count');

$none = ['ended' => 'libcurl: Error in the HTTP2 framing layer', 'status' => null, 'body' => '', 'rest' => ''];
$check(outcome($none) === 'no response, `libcurl: Error in the HTTP2 framing layer`', 'an error from libcurl is quoted where no response came');
$check(outcome(['ended' => 'closed', 'status' => 'HTTP/2 200', 'body' => "<b>Fatal error</b>:  x\n", 'rest' => '']) === '`HTTP/2 200`, with `Fatal error: x` as the body', 'the body of a 200 that carried no report is quoted');

$chunks = "3\r\nabc\r\n10;name=value\r\n0123456789abcdef\r\n1\r\nz\r\n0\r\n\r\nrest";

// The chunked body arrives in two reads, split at every place it can be.
for ($split = 0; $split <= strlen($chunks); $split++) {
    [$first, $unread, $left, $complete]   = unchunk(substr($chunks, 0, $split), 0);
    [$second, $unread, $left, $complete] = $complete ? ['', $unread . substr($chunks, $split), 0, true] : unchunk($unread . substr($chunks, $split), $left);

    $check($first . $second === 'abc0123456789abcdefz' && $complete && $unread === "\r\nrest", "a chunked body split after byte {$split} is joined");
}

$received = ['framing' => 'chunked', 'complete' => true, 'bytes' => 10, 'sha1' => '', 'arrivals' => [[0.02, 4], [0.4, 2], [1.01, 4]], 'paused' => ['seconds' => 5, 'finished' => false]];
$check(streamed('HTTP/1.1 200 OK', '', "<b>data</b>\n\nmore", $received) === '`HTTP/1.1 200 OK`<br>chunked<br>10 bytes, `data more`<br>arrived as 6 bytes at 0 s, 4 bytes at 1 s<br>after 5 s with nothing read, PHP had not written the whole body', 'a response read as it arrived is given line by line');
$check(str_contains(streamed('HTTP/1.1 200 OK', "HTTP/1.1 200 OK\r\ncontent-length: 9000", '', ['framing' => 'length', 'complete' => false, 'bytes' => 5000, 'sha1' => 'abc']), '`content-length: 9000`, cut off<br>5000 bytes, SHA-1 `abc`'), 'a long body is given as its SHA-1, and a short one is marked as cut off');

echo "ok\n";
