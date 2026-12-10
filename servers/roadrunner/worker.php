<?php

declare(strict_types=1);

// RoadRunner worker. RoadRunner does not fill the superglobals. It hands each request to this
// process as a payload of two strings, a context and a body. The context is a protobuf message.
// The probe reports the context as the bytes that arrived, and as the fields those bytes decode
// to under RoadRunner's own message definition. No request object is built from it.
//
// A probe's output is the response body, sent once the probe returns. A probe can also send the
// body in parts while it runs, by calling the `research_send` global with each part and the
// response headers.

use RoadRunner\HTTP\DTO\V1\HeaderValue;
use RoadRunner\HTTP\DTO\V1\Request;
use RoadRunner\HTTP\DTO\V1\Response;
use Spiral\Goridge\Frame;
use Spiral\RoadRunner\Payload;
use Spiral\RoadRunner\Worker;

require '/worker/vendor/autoload.php';

/**
 * @param iterable<string, HeaderValue> $map
 *
 * @return array<string, list<string>>
 */
$values = static fn (iterable $map): array => array_map(
    static fn (HeaderValue $value): array => iterator_to_array($value->getValue(), false),
    iterator_to_array($map),
);

$worker  = Worker::create();
$handled = 0;
$headers = null;

/**
 * @param array<string, string> $with the response headers
 */
$respond = static function (int $status, string $body, array $with, bool $last) use ($worker): void {
    $response = new Response();
    $response->setStatus($status);
    $response->setHeaders(array_map(static fn (string $value): HeaderValue => new HeaderValue(['value' => [$value]]), $with));

    $worker->respond(new Payload($body, $response->serializeToString(), $last), Frame::CODEC_PROTO);
};

$GLOBALS['research_send'] = static function (string $part, array $with) use ($respond, &$headers): void {
    $respond(200, $part, $headers = $with, false);
};

while (($payload = $worker->waitPayload()) !== null) {
    $request = new Request();
    $request->mergeFromString($payload->header);

    $GLOBALS['research_worker']     = ['request' => ++$handled];
    $GLOBALS['research_roadrunner'] = [
        'context_base64' => base64_encode($payload->header),
        'context'        => [
            'remote_addr' => $request->getRemoteAddr(),
            'protocol'    => $request->getProtocol(),
            'method'      => $request->getMethod(),
            'uri'         => $request->getUri(),
            'header'      => $values($request->getHeader()),
            'cookies'     => $values($request->getCookies()),
            'raw_query'   => $request->getRawQuery(),
            'parsed'      => $request->getParsed(),
            'uploads'     => $request->getUploads(),
            'attributes'  => $values($request->getAttributes()),
        ],
        'body'           => $payload->body,
    ];

    $path    = (string) parse_url($request->getUri(), PHP_URL_PATH);
    $status  = 404;
    $body    = '';
    $headers = null;

    if (preg_match('~^/[a-z0-9-]+/probe\.php$~', $path) === 1 && is_file('/app/http' . $path)) {
        ob_start();
        require '/app/http' . $path;
        $body   = (string) ob_get_clean();
        $status = 200;
    }

    // The last part of a body sent in parts carries the headers the probe gave with the others.
    $respond($status, $body, $headers ?? ['Content-Type' => 'application/json'], true);
}
