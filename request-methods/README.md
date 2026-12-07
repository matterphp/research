# request-methods

## The question

Which request methods reach PHP on each server, and what does the server do with the rest?

## Why it matters

The `matter/http` component has to represent the request method. The answer shows whether the component is
handed only the methods HTTP defines, or any name a client sends, in any letter case.

## Method

`test.php` writes each request below to a TCP socket on every server. Every line shown ends with CRLF, and a
blank line follows the last header. No request has a body or a `Content-Length`. [test.php](test.php) defines
the requests, and the list below is generated from it.

The `CONNECT` request names a path, where a host and port belong, so that it reaches the probe like every other
request here.

The response to `HEAD` has no body, so it cannot carry the probe's report. The probe also leaves each report in
a file inside the container, and the harness reads the results for `HEAD` from that file.

For each request, the results list `$_SERVER['REQUEST_METHOD']`, and the `method` field of RoadRunner's
payload.
<!-- requests -->

### `baseline`

A well-formed request, sent first. The PHP version and SAPI in the servers table are read from its report.

```http
GET /request-methods/probe.php HTTP/1.1
Host: research.test
X-Baseline: 1
Connection: close

```

### `head`

A method whose response has no body.

```http
HEAD /request-methods/probe.php HTTP/1.1
Host: research.test
Connection: close

```

### `post`

A standard method, sent without a body.

```http
POST /request-methods/probe.php HTTP/1.1
Host: research.test
Connection: close

```

### `put`

A standard method, sent without a body.

```http
PUT /request-methods/probe.php HTTP/1.1
Host: research.test
Connection: close

```

### `patch`

A standard method, sent without a body.

```http
PATCH /request-methods/probe.php HTTP/1.1
Host: research.test
Connection: close

```

### `delete`

A standard method.

```http
DELETE /request-methods/probe.php HTTP/1.1
Host: research.test
Connection: close

```

### `options`

A standard method, sent for a path and not for `*`.

```http
OPTIONS /request-methods/probe.php HTTP/1.1
Host: research.test
Connection: close

```

### `trace`

A standard method that asks for the request to be echoed back.

```http
TRACE /request-methods/probe.php HTTP/1.1
Host: research.test
Connection: close

```

### `connect`

A standard method, sent with a path where a host and port belong.

```http
CONNECT /request-methods/probe.php HTTP/1.1
Host: research.test
Connection: close

```

### `query`

A method for a safe request that carries a body, sent here without one.

```http
QUERY /request-methods/probe.php HTTP/1.1
Host: research.test
Connection: close

```

### `propfind`

A registered method from WebDAV.

```http
PROPFIND /request-methods/probe.php HTTP/1.1
Host: research.test
Connection: close

```

### `purge`

An unregistered method that Squid accepts for removing a cached entry.

```http
PURGE /request-methods/probe.php HTTP/1.1
Host: research.test
Connection: close

```

### `unknown`

A made-up method.

```http
FOO /request-methods/probe.php HTTP/1.1
Host: research.test
Connection: close

```

### `with-hyphen`

A made-up method with a hyphen, which the grammar for a method allows.

```http
FOO-BAR /request-methods/probe.php HTTP/1.1
Host: research.test
Connection: close

```

### `lowercase`

A registered method in lowercase. Methods are case-sensitive, so this is not `GET`.

```http
get /request-methods/probe.php HTTP/1.1
Host: research.test
Connection: close

```

### `mixed-case`

A registered method in mixed case.

```http
Get /request-methods/probe.php HTTP/1.1
Host: research.test
Connection: close

```

<!-- /requests -->

## Results

<!-- results -->

Run on 2026-12-07 22:17 UTC with `php request-methods/test.php`. Every report is in [results.json](results.json) in full.

### Servers

| Service | Server | Server version | PHP | SAPI | `getallheaders()` and `apache_request_headers()` |
| --- | --- | --- | --- | --- | --- |
| `apache-fpm-8.5` | Apache with PHP-FPM | `Server version: Apache/2.4.71 (Unix)` | 8.5.13 | `fpm-fcgi` | same entries, same order, in every report |
| `apache-fpm-8.6` | Apache with PHP-FPM | `Server version: Apache/2.4.71 (Unix)` | 8.6.0 | `fpm-fcgi` | same entries, same order, in every report |
| `apache-mod-php-8.5` | Apache with mod_php | `Server version: Apache/2.4.71 (Debian)` | 8.5.13 | `apache2handler` | same entries, same order, in every report |
| `apache-mod-php-8.6` | Apache with mod_php | `Server version: Apache/2.4.71 (Debian)` | 8.6.0 | `apache2handler` | same entries, same order, in every report |
| `frankenphp-classic-8.5` | FrankenPHP, classic mode | `FrankenPHP v1.14.1 PHP 8.5.13 Caddy v2.11.9 h1:bhZtcRKQOq0fuLvEgCdPYvUxXyGn9kzjG4lh2332DTE=` | 8.5.13 | `frankenphp` | same entries, same order, in every report |
| `frankenphp-classic-8.6` | FrankenPHP, classic mode | `FrankenPHP v1.14.1 PHP 8.6.0 Caddy v2.11.9 h1:bhZtcRKQOq0fuLvEgCdPYvUxXyGn9kzjG4lh2332DTE=` | 8.6.0 | `frankenphp` | same entries in every report, not always in the same order |
| `frankenphp-worker-8.5` | FrankenPHP, worker mode | `FrankenPHP v1.14.1 PHP 8.5.13 Caddy v2.11.9 h1:bhZtcRKQOq0fuLvEgCdPYvUxXyGn9kzjG4lh2332DTE=` | 8.5.13 | `frankenphp` | same entries, same order, in every report |
| `frankenphp-worker-8.6` | FrankenPHP, worker mode | `FrankenPHP v1.14.1 PHP 8.6.0 Caddy v2.11.9 h1:bhZtcRKQOq0fuLvEgCdPYvUxXyGn9kzjG4lh2332DTE=` | 8.6.0 | `frankenphp` | same entries in every report, not always in the same order |
| `nginx-fpm-8.5` | nginx with PHP-FPM | `nginx version: nginx/1.31.10` | 8.5.13 | `fpm-fcgi` | same entries, same order, in every report |
| `nginx-fpm-8.6` | nginx with PHP-FPM | `nginx version: nginx/1.31.10` | 8.6.0 | `fpm-fcgi` | same entries, same order, in every report |
| `php-builtin-8.5` | PHP built-in server | `PHP 8.5.13` | 8.5.13 | `cli-server` | same entries, same order, in every report |
| `php-builtin-8.6` | PHP built-in server | `PHP 8.6.0` | 8.6.0 | `cli-server` | same entries, same order, in every report |
| `roadrunner-8.5` | RoadRunner | `rr version 3.3.2 (build time: 2026-12-03T05:52:16+0000, go1.27.4), OS: linux, arch: arm64` | 8.5.13 | `cli` | neither exists |
| `roadrunner-8.6` | RoadRunner | `rr version 3.3.2 (build time: 2026-12-03T05:52:16+0000, go1.27.4), OS: linux, arch: arm64` | 8.6.0 | `cli` | neither exists |

### Overview

Each cell is the status code of the response, or what happened in place of one. Bold marks a request that reached PHP.

| Request | `apache-fpm-8.5` | `apache-fpm-8.6` | `apache-mod-php-8.5` | `apache-mod-php-8.6` | `frankenphp-classic-8.5` | `frankenphp-classic-8.6` | `frankenphp-worker-8.5` | `frankenphp-worker-8.6` | `nginx-fpm-8.5` | `nginx-fpm-8.6` | `php-builtin-8.5` | `php-builtin-8.6` | `roadrunner-8.5` | `roadrunner-8.6` |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `baseline` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `head` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `post` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `put` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `patch` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `delete` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `options` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `trace` | 200 | 200 | 405 | 405 | **200** | **200** | **200** | **200** | 405 | 405 | **200** | **200** | **200** | **200** |
| `connect` | 400 | 400 | 400 | 400 | **200** | **200** | **200** | **200** | 400 | 400 | **200** | **200** | **200** | **200** |
| `query` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | 501 | **200** | **200** | **200** |
| `propfind` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `purge` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | 501 | 501 | **200** | **200** |
| `unknown` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | 501 | 501 | **200** | **200** |
| `with-hyphen` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | 501 | 501 | **200** | **200** |
| `lowercase` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | 400 | 400 | closed | closed | **200** | **200** |
| `mixed-case` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | 400 | 400 | 501 | 501 | **200** | **200** |

### Results for `baseline`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload header['X-Baseline']` = `["1"]` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload header['X-Baseline']` = `["1"]` |

### Results for `head`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes, though the response did not carry the report | `$_SERVER['REQUEST_METHOD']` = `"HEAD"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes, though the response did not carry the report | `$_SERVER['REQUEST_METHOD']` = `"HEAD"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes, though the response did not carry the report | `$_SERVER['REQUEST_METHOD']` = `"HEAD"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes, though the response did not carry the report | `$_SERVER['REQUEST_METHOD']` = `"HEAD"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes, though the response did not carry the report | `$_SERVER['REQUEST_METHOD']` = `"HEAD"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes, though the response did not carry the report | `$_SERVER['REQUEST_METHOD']` = `"HEAD"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes, though the response did not carry the report | `$_SERVER['REQUEST_METHOD']` = `"HEAD"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes, though the response did not carry the report | `$_SERVER['REQUEST_METHOD']` = `"HEAD"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes, though the response did not carry the report | `$_SERVER['REQUEST_METHOD']` = `"HEAD"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes, though the response did not carry the report | `$_SERVER['REQUEST_METHOD']` = `"HEAD"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes, though the response did not carry the report | `$_SERVER['REQUEST_METHOD']` = `"HEAD"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes, though the response did not carry the report | `$_SERVER['REQUEST_METHOD']` = `"HEAD"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes, though the response did not carry the report | `payload method` = `"HEAD"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes, though the response did not carry the report | `payload method` = `"HEAD"` |

### Results for `post`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"POST"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"POST"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"POST"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"POST"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"POST"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"POST"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"POST"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"POST"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"POST"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"POST"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"POST"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"POST"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload method` = `"POST"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload method` = `"POST"` |

### Results for `put`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PUT"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PUT"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PUT"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PUT"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PUT"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PUT"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PUT"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PUT"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PUT"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PUT"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PUT"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PUT"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload method` = `"PUT"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload method` = `"PUT"` |

### Results for `patch`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PATCH"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PATCH"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PATCH"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PATCH"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PATCH"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PATCH"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PATCH"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PATCH"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PATCH"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PATCH"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PATCH"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PATCH"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload method` = `"PATCH"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload method` = `"PATCH"` |

### Results for `delete`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"DELETE"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"DELETE"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"DELETE"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"DELETE"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"DELETE"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"DELETE"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"DELETE"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"DELETE"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"DELETE"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"DELETE"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"DELETE"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"DELETE"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload method` = `"DELETE"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload method` = `"DELETE"` |

### Results for `options`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"OPTIONS"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"OPTIONS"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"OPTIONS"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"OPTIONS"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"OPTIONS"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"OPTIONS"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"OPTIONS"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"OPTIONS"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"OPTIONS"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"OPTIONS"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"OPTIONS"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"OPTIONS"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload method` = `"OPTIONS"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload method` = `"OPTIONS"` |

### Results for `trace`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | no |  |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | no |  |
| `apache-mod-php-8.5` | `HTTP/1.1 405 Method Not Allowed` | no |  |
| `apache-mod-php-8.6` | `HTTP/1.1 405 Method Not Allowed` | no |  |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"TRACE"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"TRACE"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"TRACE"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"TRACE"` |
| `nginx-fpm-8.5` | `HTTP/1.1 405 Not Allowed` | no |  |
| `nginx-fpm-8.6` | `HTTP/1.1 405 Not Allowed` | no |  |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"TRACE"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"TRACE"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload method` = `"TRACE"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload method` = `"TRACE"` |

### Results for `connect`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 400 Bad Request` | no |  |
| `apache-fpm-8.6` | `HTTP/1.1 400 Bad Request` | no |  |
| `apache-mod-php-8.5` | `HTTP/1.1 400 Bad Request` | no |  |
| `apache-mod-php-8.6` | `HTTP/1.1 400 Bad Request` | no |  |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"CONNECT"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"CONNECT"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"CONNECT"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"CONNECT"` |
| `nginx-fpm-8.5` | `HTTP/1.1 400 Bad Request` | no |  |
| `nginx-fpm-8.6` | `HTTP/1.1 400 Bad Request` | no |  |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"CONNECT"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"CONNECT"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload method` = `"CONNECT"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload method` = `"CONNECT"` |

### Results for `query`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"QUERY"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"QUERY"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"QUERY"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"QUERY"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"QUERY"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"QUERY"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"QUERY"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"QUERY"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"QUERY"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"QUERY"` |
| `php-builtin-8.5` | `HTTP/1.1 501 Not Implemented` | no |  |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"QUERY"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload method` = `"QUERY"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload method` = `"QUERY"` |

### Results for `propfind`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PROPFIND"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PROPFIND"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PROPFIND"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PROPFIND"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PROPFIND"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PROPFIND"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PROPFIND"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PROPFIND"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PROPFIND"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PROPFIND"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PROPFIND"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PROPFIND"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload method` = `"PROPFIND"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload method` = `"PROPFIND"` |

### Results for `purge`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PURGE"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PURGE"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PURGE"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PURGE"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PURGE"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PURGE"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PURGE"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PURGE"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PURGE"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PURGE"` |
| `php-builtin-8.5` | `HTTP/1.1 501 Not Implemented` | no |  |
| `php-builtin-8.6` | `HTTP/1.1 501 Not Implemented` | no |  |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload method` = `"PURGE"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload method` = `"PURGE"` |

### Results for `unknown`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"FOO"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"FOO"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"FOO"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"FOO"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"FOO"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"FOO"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"FOO"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"FOO"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"FOO"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"FOO"` |
| `php-builtin-8.5` | `HTTP/1.1 501 Not Implemented` | no |  |
| `php-builtin-8.6` | `HTTP/1.1 501 Not Implemented` | no |  |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload method` = `"FOO"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload method` = `"FOO"` |

### Results for `with-hyphen`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"FOO-BAR"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"FOO-BAR"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"FOO-BAR"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"FOO-BAR"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"FOO-BAR"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"FOO-BAR"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"FOO-BAR"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"FOO-BAR"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"FOO-BAR"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"FOO-BAR"` |
| `php-builtin-8.5` | `HTTP/1.1 501 Not Implemented` | no |  |
| `php-builtin-8.6` | `HTTP/1.1 501 Not Implemented` | no |  |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload method` = `"FOO-BAR"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload method` = `"FOO-BAR"` |

### Results for `lowercase`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"get"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"get"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"get"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"get"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"get"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"get"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"get"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"get"` |
| `nginx-fpm-8.5` | `HTTP/1.1 400 Bad Request` | no |  |
| `nginx-fpm-8.6` | `HTTP/1.1 400 Bad Request` | no |  |
| `php-builtin-8.5` | connection closed, nothing sent | no |  |
| `php-builtin-8.6` | connection closed, nothing sent | no |  |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload method` = `"get"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload method` = `"get"` |

### Results for `mixed-case`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"Get"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"Get"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"Get"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"Get"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"Get"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"Get"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"Get"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"Get"` |
| `nginx-fpm-8.5` | `HTTP/1.1 400 Bad Request` | no |  |
| `nginx-fpm-8.6` | `HTTP/1.1 400 Bad Request` | no |  |
| `php-builtin-8.5` | `HTTP/1.1 501 Not Implemented` | no |  |
| `php-builtin-8.6` | `HTTP/1.1 501 Not Implemented` | no |  |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload method` = `"Get"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload method` = `"Get"` |

### Carried over or added

The second column is the worker script's own count of requests handled, for each request of this case in order. The third column lists every header PHP reported under a name the request did not contain, every body reported for a request sent without one, and any query, form, file or cookie values reported for a request that carried none. For headers, names are compared and values are not.

| Service | Worker request numbers | Reported but not sent |
| --- | --- | --- |
| `apache-fpm-8.5` | no worker script | nothing |
| `apache-fpm-8.6` | no worker script | nothing |
| `apache-mod-php-8.5` | no worker script | nothing |
| `apache-mod-php-8.6` | no worker script | nothing |
| `frankenphp-classic-8.5` | no worker script | nothing |
| `frankenphp-classic-8.6` | no worker script | nothing |
| `frankenphp-worker-8.5` | 1368, 1369, 1370, 1371, 1372, 1373, 1374, 1375, 1376, 1377, 1378, 1379, 1380, 1381, 1382, 1383 | nothing |
| `frankenphp-worker-8.6` | 1368, 1369, 1370, 1371, 1372, 1373, 1374, 1375, 1376, 1377, 1378, 1379, 1380, 1381, 1382, 1383 | nothing |
| `nginx-fpm-8.5` | no worker script | `getallheaders()['Content-Length']` = `""`<br>`getallheaders()['Content-Type']` = `""` |
| `nginx-fpm-8.6` | no worker script | `getallheaders()['Content-Length']` = `""`<br>`getallheaders()['Content-Type']` = `""` |
| `php-builtin-8.5` | no worker script | nothing |
| `php-builtin-8.6` | no worker script | nothing |
| `roadrunner-8.5` | 888, 889, 890, 891, 892, 893, 894, 895, 896, 897, 898, 899, 900, 901, 902, 903 | nothing |
| `roadrunner-8.6` | 888, 889, 890, 891, 892, 893, 894, 895, 896, 897, 898, 899, 900, 901, 902, 903 | nothing |

<!-- /results -->

## What the results show

PHP 8.5 and PHP 8.6 gave the same results on every server, with one exception. The built-in server answered
`QUERY` with `501 Not Implemented` on PHP 8.5.13, and passed it to PHP on PHP 8.6.0.

**The method PHP sees.** Where PHP ran, it was handed the method as sent. No server changed a method's name or
its letter case. That includes `HEAD`, which reached PHP as `HEAD` on every server.

**Every server.** `GET`, `HEAD`, `POST`, `PUT`, `PATCH`, `DELETE`, `OPTIONS` and `PROPFIND` reached PHP on every
server.

**TRACE.** nginx and Apache with mod_php answered `405`, and PHP did not run. Apache with PHP-FPM answered `200`
itself, with the request echoed back as the body, and PHP did not run. FrankenPHP, RoadRunner and the built-in
server passed `TRACE` to PHP. The two Apache setups run different images. The mod_php image's configuration
sets `TraceEnable Off`, and the httpd image's does not set `TraceEnable`.

**CONNECT.** nginx and both Apache setups answered `400` to `CONNECT` with a path, and PHP did not run.
FrankenPHP, RoadRunner and the built-in server passed it to PHP.

**QUERY.** `QUERY` reached PHP on every server except the built-in server on PHP 8.5.13, which answered `501`.

**Unregistered methods.** `PURGE`, `FOO` and `FOO-BAR` reached PHP on every server except the built-in server,
which answered `501` to each.

**Letter case.** `get` and `Get` reached PHP unchanged on both Apache setups, both FrankenPHP modes and
RoadRunner. nginx answered `400` to both. The built-in server closed the connection without a response for
`get`, and answered `501` to `Get`.

**Carried over or added.** Neither worker reported anything that the request did not contain. On nginx with
PHP-FPM, `getallheaders()` reported `Content-Type` and `Content-Length` with empty values on requests that sent
neither.

**For the decision.** FrankenPHP and RoadRunner handed PHP every request in this case. Both Apache setups
stopped `TRACE` and `CONNECT`, and handed PHP every other method name sent, including unregistered names and
registered names in the wrong letter case. nginx stopped `TRACE`, `CONNECT` and the two methods that were not
uppercase, and handed PHP every other name, registered or not. The built-in server was the only server to
refuse the unregistered names.
