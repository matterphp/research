<?php

declare(strict_types=1);

// RoadRunner worker. RoadRunner does not fill the superglobals. It hands each request to this
// process as a payload of two strings, a context and a body. The context is a protobuf message.
// The probe reports the context as the bytes that arrived, and as the fields those bytes decode
// to under RoadRunner's own message definition. No request object is built from it.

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

    $path   = (string) parse_url($request->getUri(), PHP_URL_PATH);
    $status = 404;
    $body   = '';

    if (preg_match('~^/[a-z0-9-]+/probe\.php$~', $path) === 1 && is_file('/app' . $path)) {
        ob_start();
        require '/app' . $path;
        $body   = (string) ob_get_clean();
        $status = 200;
    }

    $response = new Response();
    $response->setStatus($status);
    $response->setHeaders(['Content-Type' => new HeaderValue(['value' => ['application/json']])]);

    $worker->respond(new Payload($body, $response->serializeToString()), Frame::CODEC_PROTO);
}
