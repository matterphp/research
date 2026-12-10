# repeated-host-and-length

## The question

What does each server do when `Host` or `Content-Length` is repeated, or when `Host` is missing? Does it reject
the request itself, or pass it to PHP, and in what form?

## Why it matters

A request with two `Host` values or two `Content-Length` values is ambiguous. The `matter/http` component
either needs its own rules for these requests, or can rely on the server having settled them before PHP runs.
The answer decides which.

## Method

`test.php` writes each request below to a TCP socket on every server. Every line shown ends with CRLF, and a
blank line follows the last header. A body, where there is one, follows the blank line. [test.php](test.php)
defines the requests, and the list below is generated from it.

The requests with two different lengths carry a body of ten bytes, `AAAAABBBBB`, so the body PHP reads shows
which length the server used. They are sent in both orders, to tell a server that takes the first line from one
that takes the shorter length.

For each request, the results list every place `Host` or `Content-Length` surfaced in what PHP was handed. The
`Host` requests also list `$_SERVER['SERVER_NAME']`, and the `uri` field of RoadRunner's payload.

<!-- requests -->

### `baseline`

A well-formed request, sent first. The PHP version and SAPI in the servers table are read from its report.

```http
GET /repeated-host-and-length/probe.php HTTP/1.1
Host: research.test
X-Baseline: 1
Connection: close

```

### `host-twice-same`

Two `Host` lines with the same value.

```http
GET /repeated-host-and-length/probe.php HTTP/1.1
Host: research.test
Host: research.test
Connection: close

```

### `host-twice-different`

Two `Host` lines with different values.

```http
GET /repeated-host-and-length/probe.php HTTP/1.1
Host: one.test
Host: two.test
Connection: close

```

### `host-missing`

No `Host` line, on HTTP/1.1.

```http
GET /repeated-host-and-length/probe.php HTTP/1.1
Connection: close

```

### `length-twice-same`

Two `Content-Length` lines that agree, with a body of that length.

```http
POST /repeated-host-and-length/probe.php HTTP/1.1
Host: research.test
Content-Length: 5
Content-Length: 5
Connection: close

AAAAA
```

### `length-twice-different`

Two `Content-Length` lines that differ, the shorter first, with a body of the longer length.

```http
POST /repeated-host-and-length/probe.php HTTP/1.1
Host: research.test
Content-Length: 5
Content-Length: 10
Connection: close

AAAAABBBBB
```

### `length-twice-different-reversed`

The same two lines in the other order, to tell "the first" from "the shorter".

```http
POST /repeated-host-and-length/probe.php HTTP/1.1
Host: research.test
Content-Length: 10
Content-Length: 5
Connection: close

AAAAABBBBB
```

### `length-list`

One `Content-Length` line holding a list of two equal lengths, with a body of that length.

```http
POST /repeated-host-and-length/probe.php HTTP/1.1
Host: research.test
Content-Length: 5, 5
Connection: close

AAAAA
```

<!-- /requests -->

## Results

<!-- results -->

Run on 2026-12-07 22:17 UTC with `php repeated-host-and-length/test.php`. Every report is in [results.json](results.json) in full.

### Servers

| Service | Server | Server version | PHP | SAPI | `getallheaders()` and `apache_request_headers()` |
| --- | --- | --- | --- | --- | --- |
| `apache-fpm-8.5` | Apache with PHP-FPM | `Server version: Apache/2.4.71 (Unix)` | 8.5.13 | `fpm-fcgi` | same entries, same order, in every report |
| `apache-fpm-8.6` | Apache with PHP-FPM | `Server version: Apache/2.4.71 (Unix)` | 8.6.0 | `fpm-fcgi` | same entries, same order, in every report |
| `apache-mod-php-8.5` | Apache with mod_php | `Server version: Apache/2.4.71 (Debian)` | 8.5.13 | `apache2handler` | same entries, same order, in every report |
| `apache-mod-php-8.6` | Apache with mod_php | `Server version: Apache/2.4.71 (Debian)` | 8.6.0 | `apache2handler` | same entries, same order, in every report |
| `frankenphp-classic-8.5` | FrankenPHP, classic mode | `FrankenPHP v1.14.1 PHP 8.5.13 Caddy v2.11.9 h1:bhZtcRKQOq0fuLvEgCdPYvUxXyGn9kzjG4lh2332DTE=` | 8.5.13 | `frankenphp` | same entries, same order, in every report |
| `frankenphp-classic-8.6` | FrankenPHP, classic mode | `FrankenPHP v1.14.1 PHP 8.6.0 Caddy v2.11.9 h1:bhZtcRKQOq0fuLvEgCdPYvUxXyGn9kzjG4lh2332DTE=` | 8.6.0 | `frankenphp` | same entries, same order, in every report |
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
| `host-twice-same` | 400 | 400 | 400 | 400 | 400 | 400 | 400 | 400 | 400 | 400 | **200** | **200** | 400 | 400 |
| `host-twice-different` | 400 | 400 | 400 | 400 | 400 | 400 | 400 | 400 | 400 | 400 | **200** | **200** | 400 | 400 |
| `host-missing` | 400 | 400 | 400 | 400 | 400 | 400 | 400 | 400 | 400 | 400 | **200** | **200** | 400 | 400 |
| `length-twice-same` | 400 | 400 | 400 | 400 | **200** | **200** | **200** | **200** | 400 | 400 | **200** | **200** | **200** | **200** |
| `length-twice-different` | 400 | 400 | 400 | 400 | 400 | 400 | 400 | 400 | 400 | 400 | **200** | **200** | 400 | 400 |
| `length-twice-different-reversed` | 400 | 400 | 400 | 400 | 400 | 400 | 400 | 400 | 400 | 400 | **200** | **200** | 400 | 400 |
| `length-list` | 400 | 400 | 400 | 400 | 400 | 400 | 400 | 400 | 400 | 400 | closed | closed | 400 | 400 |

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

### Results for `host-twice-same`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 400 Bad Request` | no |  |
| `apache-fpm-8.6` | `HTTP/1.1 400 Bad Request` | no |  |
| `apache-mod-php-8.5` | `HTTP/1.1 400 Bad Request` | no |  |
| `apache-mod-php-8.6` | `HTTP/1.1 400 Bad Request` | no |  |
| `frankenphp-classic-8.5` | `HTTP/1.1 400 Bad Request` | no |  |
| `frankenphp-classic-8.6` | `HTTP/1.1 400 Bad Request` | no |  |
| `frankenphp-worker-8.5` | `HTTP/1.1 400 Bad Request` | no |  |
| `frankenphp-worker-8.6` | `HTTP/1.1 400 Bad Request` | no |  |
| `nginx-fpm-8.5` | `HTTP/1.1 400 Bad Request` | no |  |
| `nginx-fpm-8.6` | `HTTP/1.1 400 Bad Request` | no |  |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['SERVER_NAME']` = `"0.0.0.0"`<br>`$_SERVER['HTTP_HOST']` = `"research.test, research.test"`<br>`getallheaders()['Host']` = `"research.test, research.test"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['SERVER_NAME']` = `"0.0.0.0"`<br>`$_SERVER['HTTP_HOST']` = `"research.test, research.test"`<br>`getallheaders()['Host']` = `"research.test, research.test"` |
| `roadrunner-8.5` | `HTTP/1.1 400 Bad Request` | no |  |
| `roadrunner-8.6` | `HTTP/1.1 400 Bad Request` | no |  |

### Results for `host-twice-different`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 400 Bad Request` | no |  |
| `apache-fpm-8.6` | `HTTP/1.1 400 Bad Request` | no |  |
| `apache-mod-php-8.5` | `HTTP/1.1 400 Bad Request` | no |  |
| `apache-mod-php-8.6` | `HTTP/1.1 400 Bad Request` | no |  |
| `frankenphp-classic-8.5` | `HTTP/1.1 400 Bad Request` | no |  |
| `frankenphp-classic-8.6` | `HTTP/1.1 400 Bad Request` | no |  |
| `frankenphp-worker-8.5` | `HTTP/1.1 400 Bad Request` | no |  |
| `frankenphp-worker-8.6` | `HTTP/1.1 400 Bad Request` | no |  |
| `nginx-fpm-8.5` | `HTTP/1.1 400 Bad Request` | no |  |
| `nginx-fpm-8.6` | `HTTP/1.1 400 Bad Request` | no |  |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['SERVER_NAME']` = `"0.0.0.0"`<br>`$_SERVER['HTTP_HOST']` = `"one.test, two.test"`<br>`getallheaders()['Host']` = `"one.test, two.test"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['SERVER_NAME']` = `"0.0.0.0"`<br>`$_SERVER['HTTP_HOST']` = `"one.test, two.test"`<br>`getallheaders()['Host']` = `"one.test, two.test"` |
| `roadrunner-8.5` | `HTTP/1.1 400 Bad Request` | no |  |
| `roadrunner-8.6` | `HTTP/1.1 400 Bad Request` | no |  |

### Results for `host-missing`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 400 Bad Request` | no |  |
| `apache-fpm-8.6` | `HTTP/1.1 400 Bad Request` | no |  |
| `apache-mod-php-8.5` | `HTTP/1.1 400 Bad Request` | no |  |
| `apache-mod-php-8.6` | `HTTP/1.1 400 Bad Request` | no |  |
| `frankenphp-classic-8.5` | `HTTP/1.1 400 Bad Request: missing required Host header` | no |  |
| `frankenphp-classic-8.6` | `HTTP/1.1 400 Bad Request: missing required Host header` | no |  |
| `frankenphp-worker-8.5` | `HTTP/1.1 400 Bad Request: missing required Host header` | no |  |
| `frankenphp-worker-8.6` | `HTTP/1.1 400 Bad Request: missing required Host header` | no |  |
| `nginx-fpm-8.5` | `HTTP/1.1 400 Bad Request` | no |  |
| `nginx-fpm-8.6` | `HTTP/1.1 400 Bad Request` | no |  |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['SERVER_NAME']` = `"0.0.0.0"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['SERVER_NAME']` = `"0.0.0.0"` |
| `roadrunner-8.5` | `HTTP/1.1 400 Bad Request: missing required Host header` | no |  |
| `roadrunner-8.6` | `HTTP/1.1 400 Bad Request: missing required Host header` | no |  |

### Results for `length-twice-same`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 400 Bad Request` | no |  |
| `apache-fpm-8.6` | `HTTP/1.1 400 Bad Request` | no |  |
| `apache-mod-php-8.5` | `HTTP/1.1 400 Bad Request` | no |  |
| `apache-mod-php-8.6` | `HTTP/1.1 400 Bad Request` | no |  |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['CONTENT_LENGTH']` = `"5"`<br>`$_SERVER['HTTP_CONTENT_LENGTH']` = `"5"`<br>`getallheaders()['Content-Length']` = `"5"`<br>`php://input` = `"AAAAA"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['CONTENT_LENGTH']` = `"5"`<br>`$_SERVER['HTTP_CONTENT_LENGTH']` = `"5"`<br>`getallheaders()['Content-Length']` = `"5"`<br>`php://input` = `"AAAAA"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['CONTENT_LENGTH']` = `"5"`<br>`$_SERVER['HTTP_CONTENT_LENGTH']` = `"5"`<br>`getallheaders()['Content-Length']` = `"5"`<br>`php://input` = `"AAAAA"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['CONTENT_LENGTH']` = `"5"`<br>`$_SERVER['HTTP_CONTENT_LENGTH']` = `"5"`<br>`getallheaders()['Content-Length']` = `"5"`<br>`php://input` = `"AAAAA"` |
| `nginx-fpm-8.5` | `HTTP/1.1 400 Bad Request` | no |  |
| `nginx-fpm-8.6` | `HTTP/1.1 400 Bad Request` | no |  |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['CONTENT_LENGTH']` = `"5, 5"`<br>`$_SERVER['HTTP_CONTENT_LENGTH']` = `"5, 5"`<br>`getallheaders()['Content-Length']` = `"5, 5"`<br>`php://input` = `"AAAAA"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['CONTENT_LENGTH']` = `"5, 5"`<br>`$_SERVER['HTTP_CONTENT_LENGTH']` = `"5, 5"`<br>`getallheaders()['Content-Length']` = `"5, 5"`<br>`php://input` = `"AAAAA"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload header['Content-Length']` = `["5"]`<br>`payload body` = `"AAAAA"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload header['Content-Length']` = `["5"]`<br>`payload body` = `"AAAAA"` |

### Results for `length-twice-different`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 400 Bad Request` | no |  |
| `apache-fpm-8.6` | `HTTP/1.1 400 Bad Request` | no |  |
| `apache-mod-php-8.5` | `HTTP/1.1 400 Bad Request` | no |  |
| `apache-mod-php-8.6` | `HTTP/1.1 400 Bad Request` | no |  |
| `frankenphp-classic-8.5` | `HTTP/1.1 400 Bad Request` | no |  |
| `frankenphp-classic-8.6` | `HTTP/1.1 400 Bad Request` | no |  |
| `frankenphp-worker-8.5` | `HTTP/1.1 400 Bad Request` | no |  |
| `frankenphp-worker-8.6` | `HTTP/1.1 400 Bad Request` | no |  |
| `nginx-fpm-8.5` | `HTTP/1.1 400 Bad Request` | no |  |
| `nginx-fpm-8.6` | `HTTP/1.1 400 Bad Request` | no |  |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['CONTENT_LENGTH']` = `"5, 10"`<br>`$_SERVER['HTTP_CONTENT_LENGTH']` = `"5, 10"`<br>`getallheaders()['Content-Length']` = `"5, 10"`<br>`php://input` = `"AAAAABBBBB"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['CONTENT_LENGTH']` = `"5, 10"`<br>`$_SERVER['HTTP_CONTENT_LENGTH']` = `"5, 10"`<br>`getallheaders()['Content-Length']` = `"5, 10"`<br>`php://input` = `"AAAAABBBBB"` |
| `roadrunner-8.5` | `HTTP/1.1 400 Bad Request` | no |  |
| `roadrunner-8.6` | `HTTP/1.1 400 Bad Request` | no |  |

### Results for `length-twice-different-reversed`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 400 Bad Request` | no |  |
| `apache-fpm-8.6` | `HTTP/1.1 400 Bad Request` | no |  |
| `apache-mod-php-8.5` | `HTTP/1.1 400 Bad Request` | no |  |
| `apache-mod-php-8.6` | `HTTP/1.1 400 Bad Request` | no |  |
| `frankenphp-classic-8.5` | `HTTP/1.1 400 Bad Request` | no |  |
| `frankenphp-classic-8.6` | `HTTP/1.1 400 Bad Request` | no |  |
| `frankenphp-worker-8.5` | `HTTP/1.1 400 Bad Request` | no |  |
| `frankenphp-worker-8.6` | `HTTP/1.1 400 Bad Request` | no |  |
| `nginx-fpm-8.5` | `HTTP/1.1 400 Bad Request` | no |  |
| `nginx-fpm-8.6` | `HTTP/1.1 400 Bad Request` | no |  |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['CONTENT_LENGTH']` = `"10, 5"`<br>`$_SERVER['HTTP_CONTENT_LENGTH']` = `"10, 5"`<br>`getallheaders()['Content-Length']` = `"10, 5"`<br>`php://input` = `"AAAAA"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['CONTENT_LENGTH']` = `"10, 5"`<br>`$_SERVER['HTTP_CONTENT_LENGTH']` = `"10, 5"`<br>`getallheaders()['Content-Length']` = `"10, 5"`<br>`php://input` = `"AAAAA"` |
| `roadrunner-8.5` | `HTTP/1.1 400 Bad Request` | no |  |
| `roadrunner-8.6` | `HTTP/1.1 400 Bad Request` | no |  |

### Results for `length-list`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 400 Bad Request` | no |  |
| `apache-fpm-8.6` | `HTTP/1.1 400 Bad Request` | no |  |
| `apache-mod-php-8.5` | `HTTP/1.1 400 Bad Request` | no |  |
| `apache-mod-php-8.6` | `HTTP/1.1 400 Bad Request` | no |  |
| `frankenphp-classic-8.5` | `HTTP/1.1 400 Bad Request` | no |  |
| `frankenphp-classic-8.6` | `HTTP/1.1 400 Bad Request` | no |  |
| `frankenphp-worker-8.5` | `HTTP/1.1 400 Bad Request` | no |  |
| `frankenphp-worker-8.6` | `HTTP/1.1 400 Bad Request` | no |  |
| `nginx-fpm-8.5` | `HTTP/1.1 400 Bad Request` | no |  |
| `nginx-fpm-8.6` | `HTTP/1.1 400 Bad Request` | no |  |
| `php-builtin-8.5` | connection closed, nothing sent | no |  |
| `php-builtin-8.6` | connection closed, nothing sent | no |  |
| `roadrunner-8.5` | `HTTP/1.1 400 Bad Request` | no |  |
| `roadrunner-8.6` | `HTTP/1.1 400 Bad Request` | no |  |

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
| `frankenphp-worker-8.5` | 1366, 1367 | nothing |
| `frankenphp-worker-8.6` | 1366, 1367 | nothing |
| `nginx-fpm-8.5` | no worker script | `getallheaders()['Content-Length']` = `""`<br>`getallheaders()['Content-Type']` = `""` |
| `nginx-fpm-8.6` | no worker script | `getallheaders()['Content-Length']` = `""`<br>`getallheaders()['Content-Type']` = `""` |
| `php-builtin-8.5` | no worker script | nothing |
| `php-builtin-8.6` | no worker script | nothing |
| `roadrunner-8.5` | 886, 887 | nothing |
| `roadrunner-8.6` | 886, 887 | nothing |

<!-- /results -->

## What the results show

PHP 8.5 and PHP 8.6 gave the same response to every request on every server, and where PHP ran it was handed
the same values.

**Host.** nginx, Apache in both setups, FrankenPHP in both modes and RoadRunner answered `400 Bad Request` to
two `Host` lines, whether the values were the same or different, and to a request with no `Host` line. PHP did
not run. The built-in server passed all three requests to PHP. With two `Host` lines, `HTTP_HOST` and
`getallheaders()` hold both values joined by a comma and a space. With none, PHP was handed no `HTTP_HOST` at
all. `SERVER_NAME` held the address the server listens on in all three.

**Two lengths that agree.** nginx and both Apache setups answered `400 Bad Request`, and PHP did not run.
FrankenPHP and RoadRunner accepted the request and handed PHP a single length, `5`, with the five-byte body.
The built-in server accepted it and handed PHP `5, 5` as the length, with the five-byte body.

**Two lengths that differ.** Every server except the built-in server answered `400 Bad Request`, and PHP did
not run. The built-in server ran PHP and handed it both lengths joined, `5, 10` or `10, 5`. The body PHP read
was ten bytes when the second line said 10, and five bytes when the second line said 5. The built-in server
used the last line.

**One line holding a list.** Every server except the built-in server answered `400 Bad Request` to
`Content-Length: 5, 5`. The built-in server closed the connection without sending a response, and PHP did not
run.

**For the decision.** No server other than the built-in server handed PHP a repeated `Host`, a missing `Host`,
or a `Content-Length` that was anything but a single number. The built-in server handed PHP all of them except
the list.
