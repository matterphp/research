# receiving-headers

## The question

How do request headers reach PHP on each server? What happens to a header's name, and what happens when a
header is sent more than once?

## Why it matters

The `matter/http` component parses request headers from what PHP is handed. Two decisions depend on the
answer. The first is whether its header parser will ever be given more than one line for a name, or always one
value that a server has already joined. The second is whether a header's original name can be kept.

## Method

`test.php` writes each request below to a TCP socket on every server. Every line shown ends with CRLF, and a
blank line follows the last header. A body, where there is one, follows the blank line. [test.php](test.php)
defines the requests, and the list below is generated from it.

For each request, the results list every place the headers under test surfaced in what PHP was handed, in the
order the report held them. `apache_request_headers()` is listed only where its entries differ from those of
`getallheaders()`.

<!-- requests -->

### `baseline`

A well-formed request, sent first. The PHP version and SAPI in the servers table are read from its report.

```http
GET /receiving-headers/probe.php HTTP/1.1
Host: research.test
X-Baseline: 1
Connection: close

```

### `mixed-case`

A header name in mixed case, in a form no server would produce by tidying a name.

```http
GET /receiving-headers/probe.php HTTP/1.1
Host: research.test
x-MiXeD-cAsE: value
Connection: close

```

### `colliding-names`

Two names that differ only in using a dash or an underscore.

```http
GET /receiving-headers/probe.php HTTP/1.1
Host: research.test
X-Under-Score: dash
X_Under_Score: underscore
Connection: close

```

### `repeated`

One header sent twice with different values.

```http
GET /receiving-headers/probe.php HTTP/1.1
Host: research.test
X-Repeat: a
X-Repeat: b
Connection: close

```

### `repeated-list-header`

A header whose value is defined as a list, sent twice.

```http
GET /receiving-headers/probe.php HTTP/1.1
Host: research.test
Accept: text/html
Accept: application/json
Connection: close

```

### `repeated-single-header`

A header defined to hold one value, sent twice with different values.

```http
POST /receiving-headers/probe.php HTTP/1.1
Host: research.test
Content-Type: text/plain
Content-Type: application/json
Content-Length: 2
Connection: close

{}
```

### `order`

Five headers in a known order, to see the order PHP is handed them in.

```http
GET /receiving-headers/probe.php HTTP/1.1
Host: research.test
X-Order-One: 1
X-Order-Two: 2
X-Order-Three: 3
X-Order-Four: 4
X-Order-Five: 5
Connection: close

```

### `order-again`

The same request a second time, to see whether that order is fixed.

```http
GET /receiving-headers/probe.php HTTP/1.1
Host: research.test
X-Order-One: 1
X-Order-Two: 2
X-Order-Three: 3
X-Order-Four: 4
X-Order-Five: 5
Connection: close

```

### `empty-value`

A header with an empty value.

```http
GET /receiving-headers/probe.php HTTP/1.1
Host: research.test
X-Empty:
Connection: close

```

<!-- /requests -->

## Results

<!-- results -->

Run on 2026-12-07 22:16 UTC with `php receiving-headers/test.php`. Every report is in [results.json](results.json) in full.

### Servers

| Service | Server | Server version | PHP | SAPI | `getallheaders()` and `apache_request_headers()` |
| --- | --- | --- | --- | --- | --- |
| `apache-fpm-8.5` | Apache with PHP-FPM | `Server version: Apache/2.4.71 (Unix)` | 8.5.13 | `fpm-fcgi` | same entries, same order, in every report |
| `apache-fpm-8.6` | Apache with PHP-FPM | `Server version: Apache/2.4.71 (Unix)` | 8.6.0 | `fpm-fcgi` | same entries, same order, in every report |
| `apache-mod-php-8.5` | Apache with mod_php | `Server version: Apache/2.4.71 (Debian)` | 8.5.13 | `apache2handler` | same entries, same order, in every report |
| `apache-mod-php-8.6` | Apache with mod_php | `Server version: Apache/2.4.71 (Debian)` | 8.6.0 | `apache2handler` | same entries, same order, in every report |
| `frankenphp-classic-8.5` | FrankenPHP, classic mode | `FrankenPHP v1.14.1 PHP 8.5.13 Caddy v2.11.9 h1:bhZtcRKQOq0fuLvEgCdPYvUxXyGn9kzjG4lh2332DTE=` | 8.5.13 | `frankenphp` | same entries in every report, not always in the same order |
| `frankenphp-classic-8.6` | FrankenPHP, classic mode | `FrankenPHP v1.14.1 PHP 8.6.0 Caddy v2.11.9 h1:bhZtcRKQOq0fuLvEgCdPYvUxXyGn9kzjG4lh2332DTE=` | 8.6.0 | `frankenphp` | same entries in every report, not always in the same order |
| `frankenphp-worker-8.5` | FrankenPHP, worker mode | `FrankenPHP v1.14.1 PHP 8.5.13 Caddy v2.11.9 h1:bhZtcRKQOq0fuLvEgCdPYvUxXyGn9kzjG4lh2332DTE=` | 8.5.13 | `frankenphp` | same entries in every report, not always in the same order |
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
| `mixed-case` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `colliding-names` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `repeated` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `repeated-list-header` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `repeated-single-header` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `order` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `order-again` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `empty-value` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |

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

### Results for `mixed-case`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_MIXED_CASE']` = `"value"`<br>`getallheaders()['X-Mixed-Case']` = `"value"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_MIXED_CASE']` = `"value"`<br>`getallheaders()['X-Mixed-Case']` = `"value"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_MIXED_CASE']` = `"value"`<br>`getallheaders()['x-MiXeD-cAsE']` = `"value"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_MIXED_CASE']` = `"value"`<br>`getallheaders()['x-MiXeD-cAsE']` = `"value"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_MIXED_CASE']` = `"value"`<br>`getallheaders()['X-Mixed-Case']` = `"value"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_MIXED_CASE']` = `"value"`<br>`getallheaders()['X-Mixed-Case']` = `"value"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_MIXED_CASE']` = `"value"`<br>`getallheaders()['X-Mixed-Case']` = `"value"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_MIXED_CASE']` = `"value"`<br>`getallheaders()['X-Mixed-Case']` = `"value"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_MIXED_CASE']` = `"value"`<br>`getallheaders()['X-Mixed-Case']` = `"value"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_MIXED_CASE']` = `"value"`<br>`getallheaders()['X-Mixed-Case']` = `"value"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_MIXED_CASE']` = `"value"`<br>`getallheaders()['x-MiXeD-cAsE']` = `"value"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_MIXED_CASE']` = `"value"`<br>`getallheaders()['x-MiXeD-cAsE']` = `"value"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload header['X-Mixed-Case']` = `["value"]` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload header['X-Mixed-Case']` = `["value"]` |

### Results for `colliding-names`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_UNDER_SCORE']` = `"dash"`<br>`getallheaders()['X-Under-Score']` = `"dash"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_UNDER_SCORE']` = `"dash"`<br>`getallheaders()['X-Under-Score']` = `"dash"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_UNDER_SCORE']` = `"dash"`<br>`getallheaders()['X-Under-Score']` = `"dash"`<br>`getallheaders()['X_Under_Score']` = `"underscore"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_UNDER_SCORE']` = `"dash"`<br>`getallheaders()['X-Under-Score']` = `"dash"`<br>`getallheaders()['X_Under_Score']` = `"underscore"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_UNDER_SCORE']` = `"dash"`<br>`getallheaders()['X-Under-Score']` = `"dash"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_UNDER_SCORE']` = `"dash"`<br>`getallheaders()['X-Under-Score']` = `"dash"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_UNDER_SCORE']` = `"dash"`<br>`getallheaders()['X-Under-Score']` = `"dash"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_UNDER_SCORE']` = `"dash"`<br>`getallheaders()['X-Under-Score']` = `"dash"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_UNDER_SCORE']` = `"dash"`<br>`getallheaders()['X-Under-Score']` = `"dash"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_UNDER_SCORE']` = `"dash"`<br>`getallheaders()['X-Under-Score']` = `"dash"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_UNDER_SCORE']` = `"underscore"`<br>`getallheaders()['X-Under-Score']` = `"dash"`<br>`getallheaders()['X_Under_Score']` = `"underscore"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_UNDER_SCORE']` = `"underscore"`<br>`getallheaders()['X-Under-Score']` = `"dash"`<br>`getallheaders()['X_Under_Score']` = `"underscore"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload header['X_under_score']` = `["underscore"]`<br>`payload header['X-Under-Score']` = `["dash"]` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload header['X-Under-Score']` = `["dash"]`<br>`payload header['X_under_score']` = `["underscore"]` |

### Results for `repeated`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_REPEAT']` = `"a, b"`<br>`getallheaders()['X-Repeat']` = `"a, b"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_REPEAT']` = `"a, b"`<br>`getallheaders()['X-Repeat']` = `"a, b"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_REPEAT']` = `"a, b"`<br>`getallheaders()['X-Repeat']` = `"a, b"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_REPEAT']` = `"a, b"`<br>`getallheaders()['X-Repeat']` = `"a, b"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_REPEAT']` = `"a, b"`<br>`getallheaders()['X-Repeat']` = `"a, b"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_REPEAT']` = `"a, b"`<br>`getallheaders()['X-Repeat']` = `"a, b"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_REPEAT']` = `"a, b"`<br>`getallheaders()['X-Repeat']` = `"a, b"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_REPEAT']` = `"a, b"`<br>`getallheaders()['X-Repeat']` = `"a, b"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_REPEAT']` = `"a, b"`<br>`getallheaders()['X-Repeat']` = `"a, b"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_REPEAT']` = `"a, b"`<br>`getallheaders()['X-Repeat']` = `"a, b"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_REPEAT']` = `"a, b"`<br>`getallheaders()['X-Repeat']` = `"a, b"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_REPEAT']` = `"a, b"`<br>`getallheaders()['X-Repeat']` = `"a, b"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload header['X-Repeat']` = `["a","b"]` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload header['X-Repeat']` = `["a","b"]` |

### Results for `repeated-list-header`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_ACCEPT']` = `"text/html, application/json"`<br>`getallheaders()['Accept']` = `"text/html, application/json"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_ACCEPT']` = `"text/html, application/json"`<br>`getallheaders()['Accept']` = `"text/html, application/json"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_ACCEPT']` = `"text/html, application/json"`<br>`getallheaders()['Accept']` = `"text/html, application/json"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_ACCEPT']` = `"text/html, application/json"`<br>`getallheaders()['Accept']` = `"text/html, application/json"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_ACCEPT']` = `"text/html, application/json"`<br>`getallheaders()['Accept']` = `"text/html, application/json"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_ACCEPT']` = `"text/html, application/json"`<br>`getallheaders()['Accept']` = `"text/html, application/json"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_ACCEPT']` = `"text/html, application/json"`<br>`getallheaders()['Accept']` = `"text/html, application/json"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_ACCEPT']` = `"text/html, application/json"`<br>`getallheaders()['Accept']` = `"text/html, application/json"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_ACCEPT']` = `"text/html, application/json"`<br>`getallheaders()['Accept']` = `"text/html, application/json"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_ACCEPT']` = `"text/html, application/json"`<br>`getallheaders()['Accept']` = `"text/html, application/json"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_ACCEPT']` = `"text/html, application/json"`<br>`getallheaders()['Accept']` = `"text/html, application/json"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_ACCEPT']` = `"text/html, application/json"`<br>`getallheaders()['Accept']` = `"text/html, application/json"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload header['Accept']` = `["text/html","application/json"]` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload header['Accept']` = `["text/html","application/json"]` |

### Results for `repeated-single-header`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['CONTENT_TYPE']` = `"text/plain, application/json"`<br>`getallheaders()['Content-Type']` = `"text/plain, application/json"`<br>`php://input` = `"{}"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['CONTENT_TYPE']` = `"text/plain, application/json"`<br>`getallheaders()['Content-Type']` = `"text/plain, application/json"`<br>`php://input` = `"{}"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['CONTENT_TYPE']` = `"text/plain, application/json"`<br>`getallheaders()['Content-Type']` = `"text/plain, application/json"`<br>`php://input` = `"{}"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['CONTENT_TYPE']` = `"text/plain, application/json"`<br>`getallheaders()['Content-Type']` = `"text/plain, application/json"`<br>`php://input` = `"{}"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_CONTENT_TYPE']` = `"text/plain, application/json"`<br>`$_SERVER['CONTENT_TYPE']` = `"text/plain"`<br>`getallheaders()['Content-Type']` = `"text/plain, application/json"`<br>`php://input` = `"{}"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_CONTENT_TYPE']` = `"text/plain, application/json"`<br>`$_SERVER['CONTENT_TYPE']` = `"text/plain"`<br>`getallheaders()['Content-Type']` = `"text/plain, application/json"`<br>`php://input` = `"{}"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_CONTENT_TYPE']` = `"text/plain, application/json"`<br>`$_SERVER['CONTENT_TYPE']` = `"text/plain"`<br>`getallheaders()['Content-Type']` = `"text/plain, application/json"`<br>`php://input` = `"{}"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_CONTENT_TYPE']` = `"text/plain, application/json"`<br>`$_SERVER['CONTENT_TYPE']` = `"text/plain"`<br>`getallheaders()['Content-Type']` = `"text/plain, application/json"`<br>`php://input` = `"{}"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_CONTENT_TYPE']` = `"text/plain, application/json"`<br>`$_SERVER['CONTENT_TYPE']` = `"text/plain, application/json"`<br>`getallheaders()['Content-Type']` = `"text/plain, application/json"`<br>`php://input` = `"{}"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_CONTENT_TYPE']` = `"text/plain, application/json"`<br>`$_SERVER['CONTENT_TYPE']` = `"text/plain, application/json"`<br>`getallheaders()['Content-Type']` = `"text/plain, application/json"`<br>`php://input` = `"{}"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['CONTENT_TYPE']` = `"text/plain, application/json"`<br>`$_SERVER['HTTP_CONTENT_TYPE']` = `"text/plain, application/json"`<br>`getallheaders()['Content-Type']` = `"text/plain, application/json"`<br>`php://input` = `"{}"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['CONTENT_TYPE']` = `"text/plain, application/json"`<br>`$_SERVER['HTTP_CONTENT_TYPE']` = `"text/plain, application/json"`<br>`getallheaders()['Content-Type']` = `"text/plain, application/json"`<br>`php://input` = `"{}"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload header['Content-Type']` = `["text/plain","application/json"]`<br>`payload body` = `"{}"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload header['Content-Type']` = `["text/plain","application/json"]`<br>`payload body` = `"{}"` |

### Results for `order`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_ORDER_FIVE']` = `"5"`<br>`$_SERVER['HTTP_X_ORDER_FOUR']` = `"4"`<br>`$_SERVER['HTTP_X_ORDER_THREE']` = `"3"`<br>`$_SERVER['HTTP_X_ORDER_TWO']` = `"2"`<br>`$_SERVER['HTTP_X_ORDER_ONE']` = `"1"`<br>`getallheaders()['X-Order-Five']` = `"5"`<br>`getallheaders()['X-Order-Four']` = `"4"`<br>`getallheaders()['X-Order-Three']` = `"3"`<br>`getallheaders()['X-Order-Two']` = `"2"`<br>`getallheaders()['X-Order-One']` = `"1"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_ORDER_FIVE']` = `"5"`<br>`$_SERVER['HTTP_X_ORDER_FOUR']` = `"4"`<br>`$_SERVER['HTTP_X_ORDER_THREE']` = `"3"`<br>`$_SERVER['HTTP_X_ORDER_TWO']` = `"2"`<br>`$_SERVER['HTTP_X_ORDER_ONE']` = `"1"`<br>`getallheaders()['X-Order-Five']` = `"5"`<br>`getallheaders()['X-Order-Four']` = `"4"`<br>`getallheaders()['X-Order-Three']` = `"3"`<br>`getallheaders()['X-Order-Two']` = `"2"`<br>`getallheaders()['X-Order-One']` = `"1"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_ORDER_ONE']` = `"1"`<br>`$_SERVER['HTTP_X_ORDER_TWO']` = `"2"`<br>`$_SERVER['HTTP_X_ORDER_THREE']` = `"3"`<br>`$_SERVER['HTTP_X_ORDER_FOUR']` = `"4"`<br>`$_SERVER['HTTP_X_ORDER_FIVE']` = `"5"`<br>`getallheaders()['X-Order-One']` = `"1"`<br>`getallheaders()['X-Order-Two']` = `"2"`<br>`getallheaders()['X-Order-Three']` = `"3"`<br>`getallheaders()['X-Order-Four']` = `"4"`<br>`getallheaders()['X-Order-Five']` = `"5"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_ORDER_ONE']` = `"1"`<br>`$_SERVER['HTTP_X_ORDER_TWO']` = `"2"`<br>`$_SERVER['HTTP_X_ORDER_THREE']` = `"3"`<br>`$_SERVER['HTTP_X_ORDER_FOUR']` = `"4"`<br>`$_SERVER['HTTP_X_ORDER_FIVE']` = `"5"`<br>`getallheaders()['X-Order-One']` = `"1"`<br>`getallheaders()['X-Order-Two']` = `"2"`<br>`getallheaders()['X-Order-Three']` = `"3"`<br>`getallheaders()['X-Order-Four']` = `"4"`<br>`getallheaders()['X-Order-Five']` = `"5"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_ORDER_FOUR']` = `"4"`<br>`$_SERVER['HTTP_X_ORDER_FIVE']` = `"5"`<br>`$_SERVER['HTTP_X_ORDER_ONE']` = `"1"`<br>`$_SERVER['HTTP_X_ORDER_TWO']` = `"2"`<br>`$_SERVER['HTTP_X_ORDER_THREE']` = `"3"`<br>`getallheaders()['X-Order-One']` = `"1"`<br>`getallheaders()['X-Order-Two']` = `"2"`<br>`getallheaders()['X-Order-Three']` = `"3"`<br>`getallheaders()['X-Order-Four']` = `"4"`<br>`getallheaders()['X-Order-Five']` = `"5"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_ORDER_FIVE']` = `"5"`<br>`$_SERVER['HTTP_X_ORDER_ONE']` = `"1"`<br>`$_SERVER['HTTP_X_ORDER_TWO']` = `"2"`<br>`$_SERVER['HTTP_X_ORDER_THREE']` = `"3"`<br>`$_SERVER['HTTP_X_ORDER_FOUR']` = `"4"`<br>`getallheaders()['X-Order-Five']` = `"5"`<br>`getallheaders()['X-Order-One']` = `"1"`<br>`getallheaders()['X-Order-Two']` = `"2"`<br>`getallheaders()['X-Order-Three']` = `"3"`<br>`getallheaders()['X-Order-Four']` = `"4"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_ORDER_FIVE']` = `"5"`<br>`$_SERVER['HTTP_X_ORDER_ONE']` = `"1"`<br>`$_SERVER['HTTP_X_ORDER_TWO']` = `"2"`<br>`$_SERVER['HTTP_X_ORDER_THREE']` = `"3"`<br>`$_SERVER['HTTP_X_ORDER_FOUR']` = `"4"`<br>`getallheaders()['X-Order-One']` = `"1"`<br>`getallheaders()['X-Order-Two']` = `"2"`<br>`getallheaders()['X-Order-Three']` = `"3"`<br>`getallheaders()['X-Order-Four']` = `"4"`<br>`getallheaders()['X-Order-Five']` = `"5"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_ORDER_ONE']` = `"1"`<br>`$_SERVER['HTTP_X_ORDER_TWO']` = `"2"`<br>`$_SERVER['HTTP_X_ORDER_THREE']` = `"3"`<br>`$_SERVER['HTTP_X_ORDER_FOUR']` = `"4"`<br>`$_SERVER['HTTP_X_ORDER_FIVE']` = `"5"`<br>`getallheaders()['X-Order-One']` = `"1"`<br>`getallheaders()['X-Order-Two']` = `"2"`<br>`getallheaders()['X-Order-Three']` = `"3"`<br>`getallheaders()['X-Order-Four']` = `"4"`<br>`getallheaders()['X-Order-Five']` = `"5"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_ORDER_FIVE']` = `"5"`<br>`$_SERVER['HTTP_X_ORDER_FOUR']` = `"4"`<br>`$_SERVER['HTTP_X_ORDER_THREE']` = `"3"`<br>`$_SERVER['HTTP_X_ORDER_TWO']` = `"2"`<br>`$_SERVER['HTTP_X_ORDER_ONE']` = `"1"`<br>`getallheaders()['X-Order-Five']` = `"5"`<br>`getallheaders()['X-Order-Four']` = `"4"`<br>`getallheaders()['X-Order-Three']` = `"3"`<br>`getallheaders()['X-Order-Two']` = `"2"`<br>`getallheaders()['X-Order-One']` = `"1"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_ORDER_FIVE']` = `"5"`<br>`$_SERVER['HTTP_X_ORDER_FOUR']` = `"4"`<br>`$_SERVER['HTTP_X_ORDER_THREE']` = `"3"`<br>`$_SERVER['HTTP_X_ORDER_TWO']` = `"2"`<br>`$_SERVER['HTTP_X_ORDER_ONE']` = `"1"`<br>`getallheaders()['X-Order-Five']` = `"5"`<br>`getallheaders()['X-Order-Four']` = `"4"`<br>`getallheaders()['X-Order-Three']` = `"3"`<br>`getallheaders()['X-Order-Two']` = `"2"`<br>`getallheaders()['X-Order-One']` = `"1"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_ORDER_ONE']` = `"1"`<br>`$_SERVER['HTTP_X_ORDER_TWO']` = `"2"`<br>`$_SERVER['HTTP_X_ORDER_THREE']` = `"3"`<br>`$_SERVER['HTTP_X_ORDER_FOUR']` = `"4"`<br>`$_SERVER['HTTP_X_ORDER_FIVE']` = `"5"`<br>`getallheaders()['X-Order-One']` = `"1"`<br>`getallheaders()['X-Order-Two']` = `"2"`<br>`getallheaders()['X-Order-Three']` = `"3"`<br>`getallheaders()['X-Order-Four']` = `"4"`<br>`getallheaders()['X-Order-Five']` = `"5"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_ORDER_ONE']` = `"1"`<br>`$_SERVER['HTTP_X_ORDER_TWO']` = `"2"`<br>`$_SERVER['HTTP_X_ORDER_THREE']` = `"3"`<br>`$_SERVER['HTTP_X_ORDER_FOUR']` = `"4"`<br>`$_SERVER['HTTP_X_ORDER_FIVE']` = `"5"`<br>`getallheaders()['X-Order-One']` = `"1"`<br>`getallheaders()['X-Order-Two']` = `"2"`<br>`getallheaders()['X-Order-Three']` = `"3"`<br>`getallheaders()['X-Order-Four']` = `"4"`<br>`getallheaders()['X-Order-Five']` = `"5"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload header['X-Order-Five']` = `["5"]`<br>`payload header['X-Order-One']` = `["1"]`<br>`payload header['X-Order-Two']` = `["2"]`<br>`payload header['X-Order-Three']` = `["3"]`<br>`payload header['X-Order-Four']` = `["4"]` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload header['X-Order-One']` = `["1"]`<br>`payload header['X-Order-Two']` = `["2"]`<br>`payload header['X-Order-Three']` = `["3"]`<br>`payload header['X-Order-Four']` = `["4"]`<br>`payload header['X-Order-Five']` = `["5"]` |

### Results for `order-again`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_ORDER_FIVE']` = `"5"`<br>`$_SERVER['HTTP_X_ORDER_FOUR']` = `"4"`<br>`$_SERVER['HTTP_X_ORDER_THREE']` = `"3"`<br>`$_SERVER['HTTP_X_ORDER_TWO']` = `"2"`<br>`$_SERVER['HTTP_X_ORDER_ONE']` = `"1"`<br>`getallheaders()['X-Order-Five']` = `"5"`<br>`getallheaders()['X-Order-Four']` = `"4"`<br>`getallheaders()['X-Order-Three']` = `"3"`<br>`getallheaders()['X-Order-Two']` = `"2"`<br>`getallheaders()['X-Order-One']` = `"1"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_ORDER_FIVE']` = `"5"`<br>`$_SERVER['HTTP_X_ORDER_FOUR']` = `"4"`<br>`$_SERVER['HTTP_X_ORDER_THREE']` = `"3"`<br>`$_SERVER['HTTP_X_ORDER_TWO']` = `"2"`<br>`$_SERVER['HTTP_X_ORDER_ONE']` = `"1"`<br>`getallheaders()['X-Order-Five']` = `"5"`<br>`getallheaders()['X-Order-Four']` = `"4"`<br>`getallheaders()['X-Order-Three']` = `"3"`<br>`getallheaders()['X-Order-Two']` = `"2"`<br>`getallheaders()['X-Order-One']` = `"1"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_ORDER_ONE']` = `"1"`<br>`$_SERVER['HTTP_X_ORDER_TWO']` = `"2"`<br>`$_SERVER['HTTP_X_ORDER_THREE']` = `"3"`<br>`$_SERVER['HTTP_X_ORDER_FOUR']` = `"4"`<br>`$_SERVER['HTTP_X_ORDER_FIVE']` = `"5"`<br>`getallheaders()['X-Order-One']` = `"1"`<br>`getallheaders()['X-Order-Two']` = `"2"`<br>`getallheaders()['X-Order-Three']` = `"3"`<br>`getallheaders()['X-Order-Four']` = `"4"`<br>`getallheaders()['X-Order-Five']` = `"5"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_ORDER_ONE']` = `"1"`<br>`$_SERVER['HTTP_X_ORDER_TWO']` = `"2"`<br>`$_SERVER['HTTP_X_ORDER_THREE']` = `"3"`<br>`$_SERVER['HTTP_X_ORDER_FOUR']` = `"4"`<br>`$_SERVER['HTTP_X_ORDER_FIVE']` = `"5"`<br>`getallheaders()['X-Order-One']` = `"1"`<br>`getallheaders()['X-Order-Two']` = `"2"`<br>`getallheaders()['X-Order-Three']` = `"3"`<br>`getallheaders()['X-Order-Four']` = `"4"`<br>`getallheaders()['X-Order-Five']` = `"5"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_ORDER_TWO']` = `"2"`<br>`$_SERVER['HTTP_X_ORDER_THREE']` = `"3"`<br>`$_SERVER['HTTP_X_ORDER_FOUR']` = `"4"`<br>`$_SERVER['HTTP_X_ORDER_FIVE']` = `"5"`<br>`$_SERVER['HTTP_X_ORDER_ONE']` = `"1"`<br>`getallheaders()['X-Order-One']` = `"1"`<br>`getallheaders()['X-Order-Two']` = `"2"`<br>`getallheaders()['X-Order-Three']` = `"3"`<br>`getallheaders()['X-Order-Four']` = `"4"`<br>`getallheaders()['X-Order-Five']` = `"5"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_ORDER_FIVE']` = `"5"`<br>`$_SERVER['HTTP_X_ORDER_ONE']` = `"1"`<br>`$_SERVER['HTTP_X_ORDER_TWO']` = `"2"`<br>`$_SERVER['HTTP_X_ORDER_THREE']` = `"3"`<br>`$_SERVER['HTTP_X_ORDER_FOUR']` = `"4"`<br>`getallheaders()['X-Order-One']` = `"1"`<br>`getallheaders()['X-Order-Two']` = `"2"`<br>`getallheaders()['X-Order-Three']` = `"3"`<br>`getallheaders()['X-Order-Four']` = `"4"`<br>`getallheaders()['X-Order-Five']` = `"5"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_ORDER_ONE']` = `"1"`<br>`$_SERVER['HTTP_X_ORDER_TWO']` = `"2"`<br>`$_SERVER['HTTP_X_ORDER_THREE']` = `"3"`<br>`$_SERVER['HTTP_X_ORDER_FOUR']` = `"4"`<br>`$_SERVER['HTTP_X_ORDER_FIVE']` = `"5"`<br>`getallheaders()['X-Order-Three']` = `"3"`<br>`getallheaders()['X-Order-Four']` = `"4"`<br>`getallheaders()['X-Order-Five']` = `"5"`<br>`getallheaders()['X-Order-One']` = `"1"`<br>`getallheaders()['X-Order-Two']` = `"2"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_ORDER_THREE']` = `"3"`<br>`$_SERVER['HTTP_X_ORDER_FOUR']` = `"4"`<br>`$_SERVER['HTTP_X_ORDER_FIVE']` = `"5"`<br>`$_SERVER['HTTP_X_ORDER_ONE']` = `"1"`<br>`$_SERVER['HTTP_X_ORDER_TWO']` = `"2"`<br>`getallheaders()['X-Order-Three']` = `"3"`<br>`getallheaders()['X-Order-Four']` = `"4"`<br>`getallheaders()['X-Order-Five']` = `"5"`<br>`getallheaders()['X-Order-One']` = `"1"`<br>`getallheaders()['X-Order-Two']` = `"2"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_ORDER_FIVE']` = `"5"`<br>`$_SERVER['HTTP_X_ORDER_FOUR']` = `"4"`<br>`$_SERVER['HTTP_X_ORDER_THREE']` = `"3"`<br>`$_SERVER['HTTP_X_ORDER_TWO']` = `"2"`<br>`$_SERVER['HTTP_X_ORDER_ONE']` = `"1"`<br>`getallheaders()['X-Order-Five']` = `"5"`<br>`getallheaders()['X-Order-Four']` = `"4"`<br>`getallheaders()['X-Order-Three']` = `"3"`<br>`getallheaders()['X-Order-Two']` = `"2"`<br>`getallheaders()['X-Order-One']` = `"1"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_ORDER_FIVE']` = `"5"`<br>`$_SERVER['HTTP_X_ORDER_FOUR']` = `"4"`<br>`$_SERVER['HTTP_X_ORDER_THREE']` = `"3"`<br>`$_SERVER['HTTP_X_ORDER_TWO']` = `"2"`<br>`$_SERVER['HTTP_X_ORDER_ONE']` = `"1"`<br>`getallheaders()['X-Order-Five']` = `"5"`<br>`getallheaders()['X-Order-Four']` = `"4"`<br>`getallheaders()['X-Order-Three']` = `"3"`<br>`getallheaders()['X-Order-Two']` = `"2"`<br>`getallheaders()['X-Order-One']` = `"1"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_ORDER_ONE']` = `"1"`<br>`$_SERVER['HTTP_X_ORDER_TWO']` = `"2"`<br>`$_SERVER['HTTP_X_ORDER_THREE']` = `"3"`<br>`$_SERVER['HTTP_X_ORDER_FOUR']` = `"4"`<br>`$_SERVER['HTTP_X_ORDER_FIVE']` = `"5"`<br>`getallheaders()['X-Order-One']` = `"1"`<br>`getallheaders()['X-Order-Two']` = `"2"`<br>`getallheaders()['X-Order-Three']` = `"3"`<br>`getallheaders()['X-Order-Four']` = `"4"`<br>`getallheaders()['X-Order-Five']` = `"5"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_ORDER_ONE']` = `"1"`<br>`$_SERVER['HTTP_X_ORDER_TWO']` = `"2"`<br>`$_SERVER['HTTP_X_ORDER_THREE']` = `"3"`<br>`$_SERVER['HTTP_X_ORDER_FOUR']` = `"4"`<br>`$_SERVER['HTTP_X_ORDER_FIVE']` = `"5"`<br>`getallheaders()['X-Order-One']` = `"1"`<br>`getallheaders()['X-Order-Two']` = `"2"`<br>`getallheaders()['X-Order-Three']` = `"3"`<br>`getallheaders()['X-Order-Four']` = `"4"`<br>`getallheaders()['X-Order-Five']` = `"5"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload header['X-Order-One']` = `["1"]`<br>`payload header['X-Order-Two']` = `["2"]`<br>`payload header['X-Order-Three']` = `["3"]`<br>`payload header['X-Order-Four']` = `["4"]`<br>`payload header['X-Order-Five']` = `["5"]` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload header['X-Order-Five']` = `["5"]`<br>`payload header['X-Order-One']` = `["1"]`<br>`payload header['X-Order-Two']` = `["2"]`<br>`payload header['X-Order-Three']` = `["3"]`<br>`payload header['X-Order-Four']` = `["4"]` |

### Results for `empty-value`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_EMPTY']` = `""`<br>`getallheaders()['X-Empty']` = `""` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_EMPTY']` = `""`<br>`getallheaders()['X-Empty']` = `""` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_EMPTY']` = `""`<br>`getallheaders()['X-Empty']` = `""` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_EMPTY']` = `""`<br>`getallheaders()['X-Empty']` = `""` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_EMPTY']` = `""`<br>`getallheaders()['X-Empty']` = `""` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_EMPTY']` = `""`<br>`getallheaders()['X-Empty']` = `""` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_EMPTY']` = `""`<br>`getallheaders()['X-Empty']` = `""` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_EMPTY']` = `""`<br>`getallheaders()['X-Empty']` = `""` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_EMPTY']` = `""`<br>`getallheaders()['X-Empty']` = `""` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_EMPTY']` = `""`<br>`getallheaders()['X-Empty']` = `""` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_EMPTY']` = `""`<br>`getallheaders()['X-Empty']` = `""` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_EMPTY']` = `""`<br>`getallheaders()['X-Empty']` = `""` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload header['X-Empty']` = `[""]` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload header['X-Empty']` = `[""]` |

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
| `frankenphp-worker-8.5` | 1357, 1358, 1359, 1360, 1361, 1362, 1363, 1364, 1365 | nothing |
| `frankenphp-worker-8.6` | 1357, 1358, 1359, 1360, 1361, 1362, 1363, 1364, 1365 | nothing |
| `nginx-fpm-8.5` | no worker script | `getallheaders()['Content-Length']` = `""`<br>`getallheaders()['Content-Type']` = `""` |
| `nginx-fpm-8.6` | no worker script | `getallheaders()['Content-Length']` = `""`<br>`getallheaders()['Content-Type']` = `""` |
| `php-builtin-8.5` | no worker script | nothing |
| `php-builtin-8.6` | no worker script | nothing |
| `roadrunner-8.5` | 877, 878, 879, 880, 881, 882, 883, 884, 885 | nothing |
| `roadrunner-8.6` | 877, 878, 879, 880, 881, 882, 883, 884, 885 | nothing |

<!-- /results -->

## What the results show

PHP 8.5 and PHP 8.6 gave the same results on every server, apart from the order of headers on FrankenPHP and
RoadRunner, which is covered below.

**Names.** On the six servers that fill the superglobals, `$_SERVER` holds a header under its name uppercased,
with dashes turned into underscores and `HTTP_` in front. `Content-Type` is the exception, covered below. The
name as sent does not survive in `$_SERVER`. `getallheaders()` returned the name as sent, `x-MiXeD-cAsE`, on the
built-in server and on Apache with mod_php. On nginx with PHP-FPM, Apache with PHP-FPM and both FrankenPHP
modes it returned `X-Mixed-Case`, which is not what was sent. RoadRunner's payload also holds `X-Mixed-Case`.
Wherever `getallheaders()` exists, `apache_request_headers()` returned the same entries.

**Colliding names.** `X-Under-Score` and `X_Under_Score` both reached PHP on three servers only. On the
built-in server they share one `$_SERVER` key, which holds the value of the header sent later, and
`getallheaders()` holds both. On Apache with mod_php the `$_SERVER` key holds the value of the dash header, and
`getallheaders()` holds both. RoadRunner's payload holds both, with the underscore name respelled as
`X_under_score`. On nginx with PHP-FPM, Apache with PHP-FPM and both FrankenPHP modes, only the dash header
reached PHP. The underscore header is absent from the whole report.

**Repeated headers.** Every server that fills the superglobals handed PHP the values of a repeated header as
one string, joined by a comma and a space in the order sent. That held for `X-Repeat`, for `Accept`, and for
`Content-Type`, whose definition allows one value, with one exception. On FrankenPHP
`$_SERVER['CONTENT_TYPE']` held the first `Content-Type` value alone. RoadRunner handed PHP the values
separately, as a list in the order sent.

**Content-Type.** Both Apache setups report it under `CONTENT_TYPE` only. nginx with PHP-FPM, the built-in
server and FrankenPHP report it under both `CONTENT_TYPE` and `HTTP_CONTENT_TYPE`. On FrankenPHP the two keys
disagree when the header is repeated. `CONTENT_TYPE` holds the first value alone, and `HTTP_CONTENT_TYPE`
holds both, joined.

**Empty value.** A header with an empty value reached PHP as an empty string on every server that fills the
superglobals, and as a list holding one empty string on RoadRunner.

**Order.** The built-in server and Apache with mod_php handed PHP the five headers in the order sent, both
times. Both PHP-FPM setups handed them over in the reverse order, both times. On FrankenPHP and RoadRunner the
order is not fixed. In some of their rows the second send of the same request reached PHP in a different
order. In some FrankenPHP rows `$_SERVER` and `getallheaders()` hold the headers in different orders within one
report. The servers table shows that `getallheaders()` and `apache_request_headers()` on FrankenPHP returned
the same entries, but not always in the same order.

**Carried over or added.** The FrankenPHP worker and the RoadRunner worker each handled the case's requests one
after another, by the worker's own count, and neither reported anything that the request did not contain. On
nginx with PHP-FPM, `getallheaders()` reported `Content-Type` and `Content-Length` with empty values on
requests that sent neither.

**For the two decisions.** RoadRunner is the only server that hands PHP the values of a repeated header
separately. Every server that fills the superglobals joins them into one string before PHP runs. Two results
can still give a parser two values for what it may treat as one name. On FrankenPHP, `CONTENT_TYPE` and
`HTTP_CONTENT_TYPE` held different values for a repeated `Content-Type`. On the built-in server and Apache
with mod_php, `getallheaders()` held `X-Under-Score` and `X_Under_Score` as separate entries, and RoadRunner's
payload did the same. The name as sent is available on the built-in server and Apache with mod_php only, and
only through `getallheaders()` and `apache_request_headers()`.
