<?php

declare(strict_types=1);

namespace Matter\Research\Http;

use RuntimeException;

use function Matter\Research\code;
use function Matter\Research\docker;
use function Matter\Research\fill;
use function Matter\Research\table;

require_once __DIR__ . '/../shared.php';

const TIMEOUT = 5;

const BASELINE = [
    'about' => 'A well-formed request, sent first. The PHP version and SAPI in the servers table are read from its report.',
    'show'  => ['X-Baseline'],
];

/**
 * Run an HTTP case: send every request to every running target, then write what came back into
 * the case's README.md and results.json.
 *
 * Each request is a list of `lines` (the request line, then the header lines), an optional
 * `body`, a sentence `about` it, and what to pick out of each report for the results table:
 * `show` names headers to look for wherever they could surface, `server` names further
 * `$_SERVER` keys, `globals` names superglobals to list whole, such as `_GET`, and `payload` names
 * further fields of RoadRunner's request context. `times` sends the request that many times to each
 * target, for a request whose result is not the same every time. `restart` restarts the container
 * PHP runs in on every target before the request is sent.
 *
 * `to` names an address inside the container PHP runs in. The request is then sent from inside
 * that container to that address, by `inside()`, and not through the port the target publishes.
 *
 * `stream` is for a request whose response is a body the probe writes and not the probe's report.
 * The body is read as it arrives and is not kept, and the report is read from the file the probe
 * leaves. `stream` is `digest` or `arrivals`, and `arrivals` also records when the body's bytes
 * arrived. `pause` waits that many seconds between writing such a request and the first read.
 *
 * @param array<string, array{about: string, lines: list<string>, body?: string, show?: list<string>, server?: list<string>, globals?: list<string>, payload?: list<string>, times?: int, restart?: bool, stream?: 'digest'|'arrivals', pause?: int, to?: string, elide?: array<string, string>}> $requests
 */
function run(string $caseDir, array $requests): void
{
    $case     = basename($caseDir);
    $requests = ['baseline' => BASELINE + ['lines' => [
        "GET /{$case}/probe.php HTTP/1.1",
        'Host: research.test',
        'X-Baseline: 1',
        'Connection: close',
    ]]] + $requests;

    try {
        $targets = targets(basename($caseDir));
        $results = [];
        $seen    = [];

        foreach ($requests as $name => $request) {
            $raw     = raw($request);
            $restart = $request['restart'] ?? false;

            // Docker gives a restarted container a new host port, so the targets are read again.
            if ($restart) {
                docker('compose', 'restart', ...docker('inspect', '--format', '{{index .Config.Labels "com.docker.compose.service"}}', ...array_column($targets, 'php')));

                $targets = targets($case);
            }

            foreach ($targets as $service => $target) {
                // A target that does not listen on port 80 names the address it listens on.
                $to     = $request['to'] ?? $target['address'] ?? null;
                $send   = static fn (): array => $to === null ? send($service, $target['port'], $raw) : inside($target['php'], $to, $raw);
                $result = match (true) {
                    $name === 'baseline' || $restart => reached($service, $target, $send),
                    isset($request['stream'])        => stream($service, $target, $raw, $request['stream'] === 'arrivals', $request['pause'] ?? 0),
                    default                          => $send(),
                };

                // The probe also leaves its report in a file. The file shows whether PHP ran when the
                // response did not carry the report back.
                if ($result['report'] === null && ($left = left($target['php'])) !== null && $left['id'] !== $seen[$service]) {
                    $result = array_replace($result, ['report' => $left, 'from' => 'file']);
                }

                $seen[$service] = $result['report']['id'] ?? $seen[$service];
                $sends          = [$result];

                while (count($sends) < ($request['times'] ?? 1)) {
                    $sends[]        = $again = $send();
                    $seen[$service] = $again['report']['id'] ?? $seen[$service];
                }

                $results[$name][$service] = $result + (count($sends) > 1 ? ['variants' => variants($sends, $request)] : []);
            }
        }
    } catch (RuntimeException $exception) {
        fwrite(STDERR, $exception->getMessage() . "\n");

        exit(1);
    }

    $date     = gmdate('Y-m-d H:i') . ' UTC';
    $markdown = results($case, $date, $targets, $requests, $results);
    $readme   = (string) file_get_contents($caseDir . '/README.md');
    $readme   = fill($readme, 'requests', method($requests));
    $readme   = fill($readme, 'results', $markdown);

    $record = [
        'date'     => $date,
        'servers'  => array_map(static fn (array $target): array => array_diff_key($target, ['php' => true]), $targets),
        ...array_filter(['client' => client($requests)]),
        'requests' => [],
    ];

    foreach ($requests as $name => $request) {
        $record['requests'][$name] = [
            'request'   => shorten(raw($request)),
            ...(isset($request['to']) ? ['to' => $request['to']] : []),
            'responses' => array_map(static fn (array $result): array => recorded($result, $request), $results[$name]),
        ];
    }

    file_put_contents($caseDir . '/README.md', $readme);
    file_put_contents($caseDir . '/results.json', json_encode($record, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) . "\n");

    echo $markdown, "\n";
}

/**
 * The running HTTP targets for a case, read from Docker. A target is a Compose service that
 * carries the `research.http.server` label. `address` is its `research.http.address` label, which
 * a target carries when it does not listen on port 80.
 *
 * @return array<string, array{description: string, image: string, version: string, port: int, php: string, address?: string}>
 */
function targets(string $case): array
{
    // A target that names cases in research.http.cases runs only in those cases.
    $wanted = static fn (array $labels): bool => isset($labels['research.http.server'])
        && in_array($case, explode(' ', $labels['research.http.cases'] ?? $case), true);

    $ids = docker('compose', 'ps', '-q');

    if ($ids === []) {
        throw new RuntimeException('No services are running. Start them with: docker compose up -d --build');
    }

    $targets  = [];
    $expected = [];

    foreach (json_decode(implode("\n", docker('compose', 'config', '--format', 'json')), true, flags: JSON_THROW_ON_ERROR)['services'] as $service => $definition) {
        if ($wanted($definition['labels'] ?? [])) {
            $expected[] = $service;
        }
    }

    $containers = json_decode(implode("\n", docker('inspect', ...$ids)), true, flags: JSON_THROW_ON_ERROR);
    $php        = [];

    // PHP-FPM runs in a container of its own, which shares the network namespace of its web server.
    foreach ($containers as $container) {
        if (str_starts_with($container['HostConfig']['NetworkMode'], 'container:')) {
            $php[substr($container['HostConfig']['NetworkMode'], 10)] = $container['Id'];
        }
    }

    foreach ($containers as $container) {
        $labels = $container['Config']['Labels'];

        if (! $wanted($labels)) {
            continue;
        }

        $service = $labels['com.docker.compose.service'];
        $port    = $container['NetworkSettings']['Ports']['80/tcp'][0]['HostPort'] ?? null;

        if ($port === null) {
            throw new RuntimeException("Service {$service} publishes no port 80.");
        }

        $targets[$service] = [
            'description' => $labels['research.http.server'],
            'image'       => $container['Config']['Image'],
            'version'     => docker('exec', $container['Id'], 'sh', '-c', $labels['research.http.version'] . ' 2>&1')[0] ?? '',
            'port'        => (int) $port,
            'php'         => $php[$container['Id']] ?? $container['Id'],
            ...array_filter(['address' => $labels['research.http.address'] ?? null]),
        ];
    }

    // A stopped container is not listed at all, so a target that is down would otherwise go unnoticed.
    if (($missing = array_diff($expected, array_keys($targets))) !== []) {
        throw new RuntimeException('Not running: ' . implode(', ', $missing) . '. Start them with: docker compose up -d --build');
    }

    ksort($targets);

    return $targets;
}

/**
 * A result as `results.json` holds it. `handed` holds the fields that the results table lists
 * for it, so that results can be compared without the case's request list. For a response read
 * as it arrived, `shown` holds the table's account of it, in which each time is a whole second.
 *
 * @param array{ended: string, status: ?string, head: string, body: string, rest: string, report: ?array<string, mixed>, from: ?string, received?: array{framing: string, complete: bool, bytes: int, sha1: string, arrivals?: list<array{float, int}>, paused?: array{seconds: int, finished: bool}}, variants?: list<array{times: int, result: array{ended: string, status: ?string, head: string, body: string, rest: string, report: ?array<string, mixed>, from: ?string}}>} $result
 * @param array{body?: string, show?: list<string>, server?: list<string>, globals?: list<string>, payload?: list<string>} $request
 *
 * @return array<string, mixed>
 */
function recorded(array $result, array $request): array
{
    $handed = static fn (array $one): array => $one + ['handed' => $one['report'] === null ? null : handed($one['report'], $request)];

    foreach ($result['variants'] ?? [] as $index => $variant) {
        $result['variants'][$index]['result'] = $handed($variant['result']);
    }

    return $handed($result) + (isset($result['received']) ? ['shown' => outcome($result)] : []);
}

/**
 * The distinct results among the sends of one request to one target, each with the number of
 * sends that gave it. Two results are the same when the rows they make in the results table are
 * the same.
 *
 * @param list<array{ended: string, status: ?string, head: string, body: string, rest: string, report: ?array<string, mixed>, from: ?string}> $sends
 * @param array{body?: string, show?: list<string>, server?: list<string>, globals?: list<string>, payload?: list<string>} $request
 *
 * @return list<array{times: int, result: array{ended: string, status: ?string, head: string, body: string, rest: string, report: ?array<string, mixed>, from: ?string}}>
 */
function variants(array $sends, array $request): array
{
    $variants = [];

    foreach ($sends as $send) {
        $key = json_encode(cells($send, $request), JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);

        $variants[$key] ??= ['times' => 0, 'result' => $send];
        $variants[$key]['times']++;
    }

    usort($variants, static fn (array $a, array $b): int => $b['times'] <=> $a['times']);

    return $variants;
}

/**
 * A value with every string over 4,096 bytes cut to its first 64 bytes and a note of its length,
 * and every array over 256 entries cut to its first 8 and a note of its count. A case that sends
 * megabytes or thousands of names would otherwise fill the results with copies of them.
 */
function shorten(mixed $value): mixed
{
    return match (true) {
        is_array($value) && count($value) > 256     => array_slice($value, 0, 8, true) + ['[cut]' => count($value) . ' entries in all'],
        is_array($value)                           => array_map(shorten(...), $value),
        is_string($value) && strlen($value) > 4096 => substr($value, 0, 64) . '[cut, ' . strlen($value) . ' bytes in all]',
        default                                    => $value,
    };
}

/**
 * Send a request until it reaches PHP, then check that the report the probe leaves in a file can
 * be read. The baseline request is sent this way, and so is the first request after a restart.
 *
 * @param array{php: string}                                                                                                                              $target
 * @param callable(): array{ended: string, status: ?string, head: string, body: string, rest: string, report: ?array<string, mixed>, from: ?string} $send
 *
 * @return array{ended: string, status: ?string, head: string, body: string, rest: string, report: ?array<string, mixed>, from: ?string}
 */
function reached(string $service, array $target, callable $send): array
{
    $deadline = microtime(true) + 15;

    // A target where the well-formed request does not reach PHP is not up, or not up yet.
    while (($result = $send())['report'] === null) {
        if (microtime(true) > $deadline) {
            throw new RuntimeException("The request did not reach PHP on {$service}.");
        }

        usleep(250_000);
    }

    // A worker loads the probe once, so it runs an old probe until its service restarts.
    if ((left($target['php'])['id'] ?? null) !== ($result['report']['id'] ?? false)) {
        throw new RuntimeException("The report the probe leaves in a file could not be read on {$service}. If the probe has changed, restart the services.");
    }

    return $result;
}

/**
 * The report the probe last left in its file, in the container PHP runs in.
 *
 * @return array<string, mixed>|null
 */
function left(string $container): ?array
{
    $report = json_decode(implode("\n", docker('exec', $container, 'sh', '-c', 'cat /tmp/research-report.json 2>/dev/null || true')), true);

    return is_array($report) ? $report : null;
}

/**
 * @param array{lines: list<string>, body?: string} $request
 */
function raw(array $request): string
{
    return implode("\r\n", $request['lines']) . "\r\n\r\n" . ($request['body'] ?? '');
}

/**
 * Write the bytes to a socket and read until the server closes the connection or goes quiet.
 * The write side stays open while reading, because a client that half-closes can be taken for
 * one that gave up.
 *
 * A request whose first line ends in `HTTP/2` goes through `http2()` instead.
 *
 * @return array{ended: string, status: ?string, head: string, body: string, rest: string, report: ?array<string, mixed>, from: ?string, sent?: list<string>}
 */
function send(string $service, int $port, string $raw, int $tries = 4): array
{
    if (preg_match('~^\S+ \S+ HTTP/2\r\n~', $raw) === 1) {
        [$response, $ended, $sent] = http2($service, $port, $raw);

        return answer($response, $ended) + ['sent' => $sent];
    }

    $socket   = connect($service, $port);
    $response = '';
    $ended    = 'closed';

    // A server can answer and close before it has read a large request, and the close can discard
    // the answer. Whatever has arrived is read after each piece of the request is written.
    foreach (str_split($raw, 65536) as $piece) {
        if (@fwrite($socket, $piece) !== strlen($piece)) {
            break;
        }

        while (arrived($socket) && ($early = (string) fread($socket, 65536)) !== '') {
            $response .= $early;
        }
    }

    while (! feof($socket)) {
        $response .= (string) fread($socket, 65536);

        if (stream_get_meta_data($socket)['timed_out']) {
            $ended = 'timeout';

            break;
        }
    }

    fclose($socket);

    // Reading between the pieces does not always win that race. A large request that got nothing
    // back is sent again, up to three more times.
    if ($response === '' && strlen($raw) > 65536 && $tries > 1) {
        return send($service, $port, $raw, $tries - 1);
    }

    return answer($response, $ended);
}

/**
 * Send a request from inside the container PHP runs in, to an address there, by running
 * client.php in that container. `client` holds the address, with the container's own address
 * filled in where the address names one, the name of the client's socket, and whether the client
 * connected. Where it did not, `ended` holds the reason.
 *
 * @return array{ended: string, status: ?string, head: string, body: string, rest: string, report: ?array<string, mixed>, from: ?string, client: array{to: string, name: ?string, connected: bool}}
 */
function inside(string $container, string $to, string $raw): array
{
    // ponytail: the request travels as an argument of a command, so it has to be a small one.
    $code = substr((string) file_get_contents(__DIR__ . '/client.php'), strlen('<?php'));
    $said = json_decode(implode("\n", docker('exec', $container, 'php', '-r', $code, '--', $to, base64_encode($raw), (string) TIMEOUT)), true, flags: JSON_THROW_ON_ERROR);

    return answer((string) base64_decode($said['response'] ?? ''), $said['error'] ?? $said['ended'])
        + ['client' => ['to' => $said['to'], 'name' => $said['name'] ?? null, 'connected' => ! isset($said['error'])]];
}

/**
 * A socket to a target, which gives up on a read after `TIMEOUT` seconds.
 *
 * @return resource
 */
function connect(string $service, int $port)
{
    $deadline = microtime(true) + 15;

    while (($socket = @stream_socket_client("tcp://127.0.0.1:{$port}", timeout: 2)) === false) {
        if (microtime(true) > $deadline) {
            throw new RuntimeException("Service {$service} is unreachable on port {$port}.");
        }

        usleep(250_000);
    }

    stream_set_timeout($socket, TIMEOUT);

    return $socket;
}

/**
 * Send a request and read the response as it arrives, without keeping a body over 4,096 bytes.
 * The body is taken out of its chunks, and what is recorded of it is under `received`: how the
 * response framed it, whether it reached the end that framing gives it, its length, its SHA-1,
 * its last 256 bytes, which is where an error message would be, and how long it took. With
 * `$timed`, `arrivals` holds the time of each read that carried some of the body, in seconds
 * since the request was written, and the bytes of the body it carried.
 *
 * `body` holds the body itself when it is 4,096 bytes or less, and is cut as `shorten()` cuts a
 * string when it is longer.
 *
 * With `$pause`, nothing is read for that many seconds after the request is written. `paused`
 * then holds whether the probe left its report in that time, which it does once it has written
 * the whole body.
 *
 * @param array{port: int, php: string} $target
 *
 * @return array{ended: string, status: ?string, head: string, body: string, rest: string, report: null, from: null, received: array{framing: string, complete: bool, bytes: int, sha1: string, tail: string, seconds: float, arrivals?: list<array{float, int}>, paused?: array{seconds: int, finished: bool}}}
 */
function stream(string $service, array $target, string $raw, bool $timed, int $pause = 0): array
{
    $before = $pause > 0 ? left($target['php'])['id'] ?? null : null;
    $socket = connect($service, $target['port']);

    fwrite($socket, $raw);

    $start  = microtime(true);
    $paused = [];

    if ($pause > 0) {
        sleep($pause);

        $paused = ['paused' => ['seconds' => $pause, 'finished' => (left($target['php'])['id'] ?? null) !== $before]];
    }

    $ended    = 'closed';
    $head     = null;
    $unread   = '';
    $framing  = 'neither';
    $left     = 0;
    $complete = false;
    $sha1     = hash_init('sha1');
    $bytes    = 0;
    $first    = '';
    $tail     = '';
    $rest     = '';
    $arrivals = [];

    while (! feof($socket)) {
        $unread .= (string) fread($socket, 65536);

        if (stream_get_meta_data($socket)['timed_out']) {
            $ended = 'timeout';

            break;
        }

        if ($head === null) {
            if (! str_contains($unread, "\r\n\r\n")) {
                continue;
            }

            [$head, $unread] = explode("\r\n\r\n", $unread, 2);

            if (preg_match('~^transfer-encoding:.*chunked~mi', $head) === 1) {
                $framing = 'chunked';
            } elseif (preg_match('~^content-length:\s*(\d+)~mi', $head, $match) === 1) {
                $framing  = 'length';
                $left     = (int) $match[1];
                $complete = $left === 0;
            }
        }

        $body = '';

        if ($complete) {
            $rest  .= $unread;
            $unread = '';
        } elseif ($framing === 'chunked') {
            [$body, $unread, $left, $complete] = unchunk($unread, $left);
        } else {
            $body     = $framing === 'length' ? substr($unread, 0, $left) : $unread;
            $rest     = substr($unread, strlen($body));
            $unread   = '';
            $left    -= strlen($body);
            $complete = $framing === 'length' && $left === 0;
        }

        if ($body === '') {
            continue;
        }

        hash_update($sha1, $body);

        $first .= substr($body, 0, 4097 - strlen($first));
        $tail   = substr($tail . $body, -256);
        $bytes += strlen($body);

        if ($timed) {
            $arrivals[] = [round(microtime(true) - $start, 3), strlen($body)];
        }
    }

    fclose($socket);

    return [
        'ended'    => $ended,
        'status'   => $head === null ? null : explode("\r\n", $head)[0],
        'head'     => (string) $head,
        'body'     => $head === null ? $unread : ($bytes > 4096 ? substr($first, 0, 64) . "[cut, {$bytes} bytes in all]" : $first),
        // After the last chunk, the line end that closes a chunked body is not kept.
        'rest'     => substr((string) preg_replace('~^\r\n~', '', $framing === 'chunked' ? $rest . $unread : $rest), 0, 4096),
        'report'   => null,
        'from'     => null,
        'received' => [
            'framing'  => $framing,
            'complete' => $complete || ($framing === 'neither' && $head !== null && $ended === 'closed'),
            'bytes'    => $bytes,
            'sha1'     => hash_final($sha1),
            'tail'     => $tail,
            'seconds'  => round(microtime(true) - $start, 3),
        ] + ($timed ? ['arrivals' => $arrivals] : []) + $paused,
    ];
}

/**
 * Take the body out of what has arrived of a chunked body. `$left` is how much of the current
 * chunk had not arrived before.
 *
 * @return array{string, string, int, bool} the bytes of the body, the bytes that wait for the next read, how much of the current chunk has still not arrived, and whether the last chunk has arrived
 */
function unchunk(string $unread, int $left): array
{
    $body     = '';
    $at       = 0;
    $complete = false;

    // Each pass reads one chunk's size line, or takes what has arrived of that chunk. A size line
    // follows the line end that closes the chunk before it.
    while (! $complete && ($left > 0 || preg_match('~\G(?:\r\n)?([0-9a-f]+)[^\r\n]*\r\n~i', $unread, $match, 0, $at) === 1)) {
        if ($left === 0) {
            $at      += strlen($match[0]);
            $left     = (int) hexdec($match[1]);
            $complete = $left === 0;

            continue;
        }

        $piece = substr($unread, $at, $left);

        if ($piece === '') {
            break;
        }

        $body .= $piece;
        $at   += strlen($piece);
        $left -= strlen($piece);
    }

    // Bytes that stop short of a whole size line wait for the next read.
    return [$body, substr($unread, $at), $left, $complete];
}

/**
 * The client that sends a case's HTTP/2 requests, or null for a case that has none.
 *
 * @param array<string, array{lines: list<string>}> $requests
 */
function client(array $requests): ?string
{
    if (preg_grep('~ HTTP/2$~', array_column(array_column($requests, 'lines'), 0)) === []) {
        return null;
    }

    $curl = curl_version();

    return 'libcurl ' . ($curl === false ? 'of an unknown version' : $curl['version']) . ', through the curl extension of PHP ' . PHP_VERSION;
}

/**
 * Send a request over HTTP/2 in cleartext, with no HTTP/1.1 request before it. libcurl sends it,
 * through PHP's curl extension. The first line gives `:method` and `:path`, the `Host` line gives
 * `:authority`, and every other line is one header field.
 *
 * libcurl logs each field it puts on the stream. The fields logged are returned, and the send
 * fails unless they are the request's lines, in order, so a field that libcurl joined, dropped or
 * added does not go unnoticed.
 *
 * @return array{string, string, list<string>} the response as a status line, header lines and a body, how the exchange ended, and the fields sent
 */
function http2(string $service, int $port, string $raw): array
{
    $lines = explode("\r\n", rtrim($raw));

    if (preg_match('~^(\S+) (\S+) ~', (string) array_shift($lines), $line) !== 1) {
        throw new RuntimeException('An HTTP/2 request needs a first line with a method and a path.');
    }

    [, $method, $path] = $line;
    $expected          = [":method: {$method}", ':scheme: http', ':authority: ', ":path: {$path}"];

    foreach ($lines as $line) {
        [$name, $value] = explode(': ', $line, 2);

        if (strtolower($name) === 'host') {
            $expected[2] .= $value;
        } else {
            $expected[] = strtolower($name) . ": {$value}";
        }
    }

    $log  = fopen('php://temp', 'w+');
    $curl = curl_init("http://127.0.0.1:{$port}{$path}");

    if ($log === false || $curl === false) {
        throw new RuntimeException('Could not start libcurl.');
    }

    curl_setopt_array($curl, [
        CURLOPT_HTTP_VERSION   => CURL_HTTP_VERSION_2_PRIOR_KNOWLEDGE,
        CURLOPT_CUSTOMREQUEST  => $method,
        // libcurl adds an Accept field of its own unless it is given one with no value.
        CURLOPT_HTTPHEADER     => [...$lines, 'Accept:'],
        CURLOPT_HEADER         => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => TIMEOUT,
        CURLOPT_VERBOSE        => true,
        CURLOPT_STDERR         => $log,
    ]);

    $response = curl_exec($curl);
    $ended    = $response === false ? 'libcurl: ' . preg_replace('~\s+~', ' ', curl_error($curl)) : 'closed';

    rewind($log);
    preg_match_all('~^\* \[HTTP/2\] \[\d+\] \[(.*)\]$~m', (string) stream_get_contents($log), $logged);

    if ($logged[1] !== $expected) {
        throw new RuntimeException("libcurl did not send the fields listed to {$service}. It logged: " . implode(' | ', $logged[1]) . ". {$ended}");
    }

    // libcurl writes the status line of an HTTP/2 response with a space after the code.
    return [(string) preg_replace('~^(HTTP/2 \d{3}) \r\n~', "\$1\r\n", (string) $response), $ended, $logged[1]];
}

/**
 * A response as the harness records it: its parts, and the probe's report where it carried one.
 *
 * @return array{ended: string, status: ?string, head: string, body: string, rest: string, report: ?array<string, mixed>, from: ?string}
 */
function answer(string $response, string $ended): array
{
    $result = ['ended' => $ended] + parse($response) + ['report' => null, 'from' => null];
    // PHP can write a warning into the body before the probe's report.
    $start  = strpos($result['body'], '{"probe":"matter-research"');
    $report = $start === false ? null : json_decode(substr($result['body'], $start), true);

    if (is_array($report)) {
        // A probe report is kept once, decoded. Whatever came before it stays as the body.
        $result = array_replace($result, ['body' => substr($result['body'], 0, (int) $start), 'report' => shorten($report), 'from' => 'response']);
    }

    return $result;
}

/**
 * Whether the socket has something to read now.
 *
 * @param resource $socket
 */
function arrived($socket): bool
{
    $read  = [$socket];
    $write = $except = null;

    return @stream_select($read, $write, $except, 0) === 1;
}

/**
 * Split a response into its status line, its headers, its body, and whatever followed the body.
 *
 * @return array{status: ?string, head: string, body: string, rest: string}
 */
function parse(string $response): array
{
    if (! str_starts_with($response, 'HTTP/')) {
        return ['status' => null, 'head' => '', 'body' => $response, 'rest' => ''];
    }

    [$head, $rest] = array_pad(explode("\r\n\r\n", $response, 2), 2, '');
    $body          = '';

    if (preg_match('~^transfer-encoding:.*chunked~mi', $head) === 1) {
        while (preg_match('~^([0-9a-f]+)[^\r\n]*\r\n~i', $rest, $match) === 1) {
            $size = (int) hexdec($match[1]);
            $rest = substr($rest, strlen($match[0]));

            if ($size === 0) {
                $rest = (string) preg_replace('~^\r\n~', '', $rest);

                break;
            }

            $body .= substr($rest, 0, $size);
            $rest  = substr($rest, $size + 2);
        }
    } elseif (preg_match('~^content-length:\s*(\d+)~mi', $head, $match) === 1) {
        $body = substr($rest, 0, (int) $match[1]);
        $rest = substr($rest, (int) $match[1]);
    } else {
        [$body, $rest] = [$rest, ''];
    }

    return ['status' => explode("\r\n", $head)[0], 'head' => $head, 'body' => $body, 'rest' => $rest];
}

/**
 * The form a header name takes as a `$_SERVER` key, without the `HTTP_` prefix. Two names that
 * differ only in letter case, or in using a dash or an underscore, have the same form.
 */
function key(string $name): string
{
    return strtoupper(strtr($name, '-', '_'));
}

/**
 * An array's entries with their order set aside, so two arrays can be compared by content alone.
 *
 * @param array<array-key, mixed>|null $array
 *
 * @return array<array-key, mixed>|null
 */
function entries(?array $array): ?array
{
    if ($array !== null) {
        ksort($array);
    }

    return $array;
}

/**
 * Every place the named headers surfaced in a report, as `where = value` pairs, in the order the
 * report held them.
 *
 * @param array<string, mixed>                                                           $report
 * @param array{body?: string, show?: list<string>, server?: list<string>, globals?: list<string>, payload?: list<string>} $request
 *
 * @return list<array{string, mixed}>
 */
function handed(array $report, array $request): array
{
    $wanted  = array_map(key(...), $request['show'] ?? []);
    $found   = [];
    $payload = $report['roadrunner']['context'] ?? null;

    foreach ($report['_SERVER'] as $name => $value) {
        $name = (string) $name;

        if (in_array($name, $request['server'] ?? [], true) || in_array(preg_replace('~^HTTP_~', '', $name), $wanted, true)) {
            $found[] = ["\$_SERVER['{$name}']", $value];
        }
    }

    foreach ($request['globals'] ?? [] as $name) {
        $found[] = ["\${$name}", $report[$name]];
    }

    foreach (['getallheaders', 'apache_request_headers'] as $function) {
        // The second function is shown only where its entries differ from the first function's.
        if ($function === 'apache_request_headers' && entries($report[$function]) === entries($report['getallheaders'])) {
            continue;
        }

        foreach ($report[$function] ?? [] as $name => $value) {
            if (in_array(key((string) $name), $wanted, true)) {
                $found[] = ["{$function}()['{$name}']", $value];
            }
        }
    }

    foreach ($payload['header'] ?? [] as $name => $values) {
        if (in_array(key((string) $name), $wanted, true)) {
            $found[] = ["payload header['{$name}']", $values];
        }
    }

    foreach ($request['payload'] ?? [] as $field) {
        if ($payload !== null) {
            $found[] = ["payload {$field}", $payload[$field] ?? null];
        }
    }

    // A probe that acts on the request reports the body itself, on either side of what it does.
    if (($request['body'] ?? '') !== '' && ! isset($report['after'])) {
        $found[] = $payload === null ? ['php://input', $report['input']] : ['payload body', $report['roadrunner']['body']];
    }

    foreach ($report['after'] ?? [] as $name => $value) {
        $found[] = [(string) $name, $value];
    }

    return $found;
}

/**
 * What a report holds that the request did not send: headers under names the request did not
 * contain, a body when the request had none, and query, form, file or cookie values when the
 * request carried none. Names are compared, not values, so a stale value under a name the request
 * did send is not found.
 *
 * @param array<string, mixed> $report
 *
 * @return list<array{string, mixed}>
 */
function unsent(array $report, string $raw): array
{
    [$head, $body] = explode("\r\n\r\n", $raw, 2);
    $sent          = [];
    $found         = [];

    foreach (array_slice(explode("\r\n", $head), 1) as $line) {
        $sent[] = key(trim(explode(':', $line, 2)[0]));
    }

    foreach ($report['_SERVER'] as $name => $value) {
        $name   = (string) $name;
        $header = str_starts_with($name, 'HTTP_') || (in_array($name, ['CONTENT_TYPE', 'CONTENT_LENGTH'], true) && $value !== '');

        if ($header && ! in_array(preg_replace('~^HTTP_~', '', $name), $sent, true)) {
            $found[] = ["\$_SERVER['{$name}']", $value];
        }
    }

    foreach ($report['getallheaders'] ?? [] as $name => $value) {
        if (! in_array(key((string) $name), $sent, true)) {
            $found[] = ["getallheaders()['{$name}']", $value];
        }
    }

    foreach ($report['roadrunner']['context']['header'] ?? [] as $name => $values) {
        if (! in_array(key((string) $name), $sent, true)) {
            $found[] = ["payload header['{$name}']", $values];
        }
    }

    $received = $report['roadrunner']['body'] ?? $report['input'];

    if ($body === '' && $received !== '') {
        $found[] = ['body', $received];
    }

    $target = explode(' ', explode("\r\n", $head)[0])[1] ?? '';
    $unsent = [
        '_GET'    => ! str_contains($target, '?'),
        '_POST'   => $body === '',
        '_FILES'  => $body === '',
        '_COOKIE' => ! in_array('COOKIE', $sent, true),
    ];

    foreach ($unsent as $name => $absent) {
        if ($absent && ($report[$name] ?? []) !== []) {
            $found[] = ["\${$name}", $report[$name]];
        }
    }

    return $found;
}

/**
 * @param array<string, array{about: string, lines: list<string>, body?: string, elide?: array<string, string>}> $requests
 */
function method(array $requests): string
{
    $sections = [];

    foreach ($requests as $name => $request) {
        $sections[] = "### `{$name}`\n\n{$request['about']}\n\n```http\n" . strtr(shown(implode("\n", $request['lines']) . "\n\n" . (($request['body'] ?? '') === '' ? '' : rtrim(str_replace("\r\n", "\n", $request['body'])) . "\n")), $request['elide'] ?? []) . '```';
    }

    return implode("\n\n", $sections);
}

/**
 * @param array<string, array{description: string, image: string, version: string, port: int, php: string}>                                                            $targets
 * @param array<string, array{about: string, lines: list<string>, body?: string, show?: list<string>, server?: list<string>, globals?: list<string>, payload?: list<string>, times?: int, to?: string, elide?: array<string, string>}>     $requests
 * @param array<string, array<string, array{ended: string, status: ?string, head: string, body: string, rest: string, report: ?array<string, mixed>, from: ?string, client?: array{to: string, name: ?string, connected: bool}, variants?: list<array{times: int, result: array{ended: string, status: ?string, head: string, body: string, rest: string, report: ?array<string, mixed>, from: ?string, client?: array{to: string, name: ?string, connected: bool}}}>}>> $results
 */
function results(string $case, string $date, array $targets, array $requests, array $results): string
{
    $out = ["Run on {$date} with `php http/{$case}/test.php`. Every report is in [results.json](results.json) in full."];

    if (($client = client($requests)) !== null) {
        $out[0] .= " The HTTP/2 requests were sent with {$client}.";
    }

    $rows = [];

    foreach ($targets as $service => $target) {
        $reports   = array_filter(array_column(array_column($results, $service), 'report'));
        $php       = $results['baseline'][$service]['report']['php'] ?? [];
        $first     = array_column($reports, 'getallheaders');
        $second    = array_column($reports, 'apache_request_headers');
        $functions = match (true) {
            array_filter([...$first, ...$second], is_array(...)) === []       => 'neither exists',
            $first === $second                                               => 'same entries, same order, in every report',
            array_map(entries(...), $first) === array_map(entries(...), $second) => 'same entries in every report, not always in the same order',
            default                                                          => 'different entries in at least one report',
        };

        $rows[] = [
            "`{$service}`",
            $target['description'],
            code($target['version']),
            (string) ($php['version'] ?? ''),
            code((string) ($php['sapi'] ?? '')),
            $functions,
        ];
    }

    $out[] = "### Servers\n\n" . table(['Service', 'Server', 'Server version', 'PHP', 'SAPI', '`getallheaders()` and `apache_request_headers()`'], $rows);

    $rows = [];

    foreach ($requests as $name => $request) {
        $row = ["`{$name}`"];

        foreach ($targets as $service => $target) {
            $result = $results[$name][$service];
            $short  = match (true) {
                preg_match('~^HTTP/\S+ (\d{3})~', (string) $result['status'], $match) === 1 => $match[1],
                $result['status'] !== null || $result['body'] !== ''                        => 'not HTTP',
                $result['ended'] === 'timeout'                                              => 'timeout',
                ! ($result['client']['connected'] ?? true)                                  => 'no connection',
                default                                                                     => 'closed',
            };

            $row[] = $result['report'] === null ? $short : "**{$short}**";
        }

        $rows[] = $row;
    }

    $out[] = "### Overview\n\n"
        . "Each cell is the status code of the response, or what happened in place of one. Bold marks a request that reached PHP.\n\n"
        . table(['Request', ...array_map(static fn (string $service): string => "`{$service}`", array_keys($targets))], $rows);

    foreach ($requests as $name => $request) {
        $rows = [];

        $times = $request['times'] ?? 1;
        // Where a target got the request from inside its container, the table has two more
        // columns: the address the request was sent to, and the name of the client's socket.
        $inside = array_column($results[$name], 'client') !== [];

        foreach ($targets as $service => $target) {
            foreach ($results[$name][$service]['variants'] ?? [['times' => 1, 'result' => $results[$name][$service]]] as $variant) {
                $client = $variant['result']['client'] ?? null;
                $rows[] = [
                    "`{$service}`",
                    ...($times > 1 ? ["{$variant['times']} of {$times}"] : []),
                    ...($inside ? [$client === null ? 'the published port' : code($client['to']), match (true) {
                        ! ($client['connected'] ?? false) => '',
                        $client['name'] === null          => 'no name',
                        default                           => code($client['name']),
                    }] : []),
                    ...cells($variant['result'], $request),
                ];
            }
        }

        $out[] = "### Results for `{$name}`\n\n" . table(['Service', ...($times > 1 ? ['Sends'] : []), ...($inside ? ['Sent to', 'Client socket'] : []), 'Response', 'PHP ran', 'What PHP was handed'], $rows);
    }

    $rows = [];

    foreach ($targets as $service => $target) {
        $numbers = [];
        $unsent  = [];

        foreach ($requests as $name => $request) {
            $report = $results[$name][$service]['report'];

            if ($report === null) {
                continue;
            }

            if (isset($report['worker']['request'])) {
                $numbers[] = $report['worker']['request'];
            }

            foreach (unsent($report, raw($request)) as $pair) {
                $unsent[pairs([$pair])] = true;
            }
        }

        $rows[] = [
            "`{$service}`",
            $numbers === [] ? 'no worker script' : implode(', ', $numbers),
            match (true) {
                $unsent === [] => 'nothing',
                default        => implode('<br>', array_keys($unsent)),
            },
        ];
    }

    $out[] = "### Carried over or added\n\n"
        . "The second column is the worker script's own count of requests handled, for each request of this case in order. "
        . "The third column lists every header PHP reported under a name the request did not contain, every body reported for a request sent without one, and any query, form, file or cookie values reported for a request that carried none. For headers, names are compared and values are not."
        . (array_filter(array_column($requests, 'times'), static fn (int $times): bool => $times > 1) === [] ? '' : ' For a request sent more than once, both columns are from its first send.')
        . "\n\n"
        . table(['Service', 'Worker request numbers', 'Reported but not sent'], $rows);

    return implode("\n\n", $out);
}

/**
 * @param array{ended: string, status: ?string, head?: string, body: string, rest: string, report?: ?array<string, mixed>, received?: array{framing: string, complete: bool, bytes: int, sha1: string, arrivals?: list<array{float, int}>, paused?: array{seconds: int, finished: bool}}} $result
 */
function outcome(array $result): string
{
    if ($result['status'] !== null && isset($result['received'])) {
        return streamed($result['status'], $result['head'] ?? '', $result['body'], $result['received'])
            . (str_starts_with($result['rest'], 'HTTP/') ? '<br>then ' . code(explode("\r\n", $result['rest'])[0]) : '')
            . ($result['ended'] === 'timeout' ? '<br>connection left open' : '');
    }

    if ($result['status'] === null) {
        return match (true) {
            $result['body'] !== ''         => 'not HTTP: ' . code(substr($result['body'], 0, 60)),
            $result['ended'] === 'timeout' => 'no response in ' . TIMEOUT . ' s',
            $result['ended'] !== 'closed'  => 'no response, ' . code($result['ended']),
            default                        => 'connection closed, nothing sent',
        };
    }

    return code($result['status'])
        . (($result['report'] ?? null) === null && $result['body'] !== '' && preg_match('~^HTTP/\S+ 2\d\d~', $result['status']) === 1 ? ', with ' . code(substr(trim((string) preg_replace('~\s+~', ' ', strip_tags($result['body']))), 0, 200)) . ' as the body' : '')
        . (($result['report'] ?? null) !== null && $result['body'] !== '' ? ', with ' . code(substr(trim((string) preg_replace('~\s+~', ' ', strip_tags($result['body']))), 0, 200)) . ' before the report' : '')
        . (str_starts_with($result['rest'], 'HTTP/') ? ', then ' . code(explode("\r\n", $result['rest'])[0]) : '')
        . ($result['ended'] === 'timeout' ? ', connection left open' : '');
}

/**
 * A response whose body was read as it arrived, one line for each of these: the status line, how
 * the body was framed, the body, when it arrived, and what a pause before the first read found.
 * The framing line ends in `cut off` when the body stopped short of its length or of its last
 * chunk.
 *
 * A body of 4,096 bytes or less is quoted without its HTML tags and cut at 200 characters, and a
 * longer one is given as its SHA-1. Each time of arrival is to the nearest second after the
 * request was written.
 *
 * @param array{framing: string, complete: bool, bytes: int, sha1: string, arrivals?: list<array{float, int}>, paused?: array{seconds: int, finished: bool}} $received
 */
function streamed(string $status, string $head, string $body, array $received): string
{
    $lines = [code($status), match ($received['framing']) {
        'chunked' => 'chunked',
        'length'  => code(preg_match('~^content-length:.*~mi', $head, $match) === 1 ? trim($match[0]) : ''),
        default   => 'no `Content-Length`, not chunked',
    } . ($received['complete'] ? '' : ', cut off')];

    $lines[] = match (true) {
        $received['bytes'] === 0   => 'no body',
        $received['bytes'] <= 4096 => "{$received['bytes']} bytes, " . code(substr(trim((string) preg_replace('~\s+~', ' ', strip_tags($body))), 0, 200)),
        default                    => "{$received['bytes']} bytes, SHA-1 " . code($received['sha1']),
    };

    $seconds = [];

    foreach ($received['arrivals'] ?? [] as [$at, $bytes]) {
        $seconds[(int) round($at)] = ($seconds[(int) round($at)] ?? 0) + $bytes;
    }

    if ($seconds !== []) {
        $lines[] = 'arrived as ' . implode(', ', array_map(static fn (int $bytes, int $at): string => "{$bytes} bytes at {$at} s", $seconds, array_keys($seconds)));
    }

    if (isset($received['paused'])) {
        $lines[] = "after {$received['paused']['seconds']} s with nothing read, PHP " . ($received['paused']['finished'] ? 'had written the whole body' : 'had not written the whole body');
    }

    return implode('<br>', $lines);
}

/**
 * The cells of a results table that one result fills: the response, whether PHP ran, and what
 * PHP was handed.
 *
 * @param array{ended: string, status: ?string, head: string, body: string, rest: string, report: ?array<string, mixed>, from: ?string, received?: array{framing: string, complete: bool, bytes: int, sha1: string, arrivals?: list<array{float, int}>, paused?: array{seconds: int, finished: bool}}} $result
 * @param array{body?: string, show?: list<string>, server?: list<string>, globals?: list<string>, payload?: list<string>} $request
 *
 * @return array{string, string, string}
 */
function cells(array $result, array $request): array
{
    $handed = $result['report'] === null ? [] : handed($result['report'], $request);

    return [
        outcome($result),
        match ($result['from']) {
            'response' => 'yes',
            'file'     => isset($result['received']) ? 'yes' : 'yes, though the response did not carry the report',
            default    => 'no',
        },
        match (true) {
            $result['report'] === null => '',
            $handed === []             => 'nothing under these names',
            default                    => pairs($handed),
        },
    ];
}

/**
 * A request as the README shows it. A run of 64 or more of one byte is shown as the byte and a
 * count, and a byte that is not printable ASCII is shown as `\xNN`.
 */
function shown(string $request): string
{
    $short = '';

    // A loop, because a pattern with a backreference fails on a run of megabytes.
    for ($at = 0; $at < strlen($request); $at += $run) {
        $run    = strspn($request, $request[$at], $at);
        $short .= $run >= 64 ? $request[$at] . "[{$run} times]" : substr($request, $at, $run);
    }

    return (string) preg_replace_callback('~[^\n\x20-\x7E]~', static fn (array $byte): string => sprintf('\\x%02X', ord($byte[0])), $short);
}

/**
 * @param list<array{string, mixed}> $pairs
 */
function pairs(array $pairs): string
{
    return implode('<br>', array_map(
        static fn (array $pair): string => code($pair[0]) . ' = ' . code((string) json_encode($pair[1], JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE)),
        $pairs,
    ));
}
