<?php

declare(strict_types=1);

// Reads php://input in the way the `do` parameter of the query string names, and reports each step.
//
//   do=reread       Read the whole stream, call rewind() on the handle and read again. Then open a
//                   second handle and read that.
//   do=two-handles  Open two handles and read them in turn, `chunk` bytes at a time.
//   do=seek         Call fseek() to byte `to` on a new handle and read from there. Then read a
//                   second handle, call fseek() to the same byte on it and read again.
//
// A read is reported as its length. It is "the body sent" when its SHA-1 is the one the request
// gives in X-Sha1. After fseek() it is compared with X-Sha1-From-Middle in the same way.
//
// A temporary file is a file in PHP's temporary directory whose name starts with `php`, and which
// was written no earlier than a second before the time PHP gives for the request. A server can
// write the body to a file before it notes that time. The probe reports the size of each file.
//
// Under RoadRunner the probe reads nothing, because php://input is the pipe the payloads arrive on.
$usage = memory_get_usage();

require_once __DIR__ . '/../../lib/http/probe.php';

$sent = $_SERVER['HTTP_X_SHA1'] ?? null;
$open = static fn () => fopen('php://input', 'rb') ?: throw new RuntimeException('php://input did not open.');
$what = static fn (string|false $bytes, ?string $sha1, string $same = 'the body sent'): string => match (true) {
    $bytes === false       => 'false',
    $bytes === ''          => '0 bytes',
    sha1($bytes) === $sha1 => strlen($bytes) . " bytes, {$same}",
    default                => strlen($bytes) . " bytes, not {$same}",
};

$temporary = static function (): array {
    clearstatcache();

    $written = array_filter(glob(sys_get_temp_dir() . '/php*') ?: [], static fn (string $path): bool => filemtime($path) >= $_SERVER['REQUEST_TIME'] - 1);

    return array_map(filesize(...), array_values($written));
};

$do   = ($GLOBALS['research_roadrunner'] ?? null) === null ? $_GET['do'] ?? null : 'nothing';
$seen = null;

if ($do === 'nothing') {
    $seen = ['php://input' => 'not read'];
} elseif ($do === 'reread') {
    $first = $open();
    $seen  = [
        'memory_get_usage() at the start, in MiB' => round($usage / 1024 ** 2, 1),
        'temporary files at the start'            => $temporary(),
        'stream_get_meta_data() before a read'    => stream_get_meta_data($first),
        'first read'                              => $what(stream_get_contents($first), $sent),
        'temporary files after the first read'    => $temporary(),
        'rewind()'                                => rewind($first),
        'read after rewind()'                     => $what(stream_get_contents($first), $sent),
        'second handle'                           => $what(stream_get_contents($open()), $sent),
    ];
} elseif ($do === 'two-handles') {
    $chunk   = max(1, (int) ($_GET['chunk'] ?? 8192));
    $handles = [$open(), $open()];
    $read    = ['', ''];
    $rounds  = 0;

    do {
        $got = 0;

        foreach ($handles as $index => $handle) {
            $bytes = (string) fread($handle, $chunk);
            $read[$index] .= $bytes;
            $got += strlen($bytes);
        }

        $rounds += (int) ($got > 0);
    } while ($got > 0);

    $seen = [
        'rounds that read a byte' => $rounds,
        'first handle'            => $what($read[0], $sent),
        'second handle'           => $what($read[1], $sent),
    ];
} elseif ($do === 'seek') {
    $to     = (int) ($_GET['to'] ?? 0);
    $rest   = $_SERVER['HTTP_X_SHA1_FROM_MIDDLE'] ?? null;
    $first  = $open();
    $second = $open();
    $seen   = [
        'fseek()'                                 => fseek($first, $to),
        'ftell() after fseek()'                   => ftell($first),
        'read after fseek()'                      => $what(stream_get_contents($first), $rest, 'the body sent from that byte on'),
        'second handle'                           => $what(stream_get_contents($second), $sent),
        'fseek() on the second handle'            => fseek($second, $to),
        'read after fseek() on the second handle' => $what(stream_get_contents($second), $rest, 'the body sent from that byte on'),
    ];
}

echo Matter\Research\Http\report($seen === null ? null : static fn (): array => $seen);
