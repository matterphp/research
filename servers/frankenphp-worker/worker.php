<?php

declare(strict_types=1);

// FrankenPHP worker script. One PHP thread stays alive and runs the requested case's probe for
// each request, with the superglobals FrankenPHP filled for that request.

$handled = 0;

$handler = static function () use (&$handled): void {
    $GLOBALS['research_worker'] = ['request' => ++$handled];

    $path = (string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);

    if (preg_match('~^/[a-z0-9-]+/probe\.php$~', $path) !== 1 || ! is_file('/app/http' . $path)) {
        http_response_code(404);

        return;
    }

    require '/app/http' . $path;
};

while (frankenphp_handle_request($handler)) {
}
