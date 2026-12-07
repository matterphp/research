# repeated-parameters

## The question

What does each server hand PHP when a query or form parameter is sent more than once?

## Why it matters

The `matter/http` component has to record the query and form parameters that a client sent. A client can send
the same name more than once. The answer shows which of the values reach PHP on each server, and whether all of
the values as sent can still be read.

## Method

`test.php` writes each request below to a TCP socket on every server. Every line shown ends with CRLF, and a
blank line follows the last header. A body, where there is one, follows the blank line. Each line of a multipart
body also ends with CRLF. [test.php](test.php) defines the requests, and the list below is generated from it.

Two sets of names are sent three ways: in a query string, in a URL-encoded form body and in a multipart form
body. In the first set each name is sent twice in the same form. `r` is a plain name, `s[]` ends in empty
brackets, and `t[k]` has a key in brackets. In the second set each name is sent once plain and once with empty
brackets. `u` is sent plain first, and `v` is sent with brackets first. The first value sent under a name is
`one` and the second is `two`.

The two form requests with the second set are sent 30 times to each target, because RoadRunner did not give
them the same result every time. Their results count the sends that gave each result.

For each request, the results list `$_GET` or `$_POST` in full. They also list the places the values could
survive as sent: `$_SERVER['QUERY_STRING']`, the body from `php://input`, and the `raw_query` field and the body
of RoadRunner's payload. The `parsed` field of that payload says whether RoadRunner parsed the body.

This case also runs on four targets that change one setting each. `php-builtin-raw-body-8.5` and
`php-builtin-raw-body-8.6` run the built-in server with PHP's `enable_post_data_reading` setting turned off.
`roadrunner-raw-body-8.5` and `roadrunner-raw-body-8.6` run RoadRunner with its `http.raw_body` setting turned
on. Every other target runs on its defaults.

<!-- requests -->

### `baseline`

A well-formed request, sent first. The PHP version and SAPI in the servers table are read from its report.

```http
GET /repeated-parameters/probe.php HTTP/1.1
Host: research.test
X-Baseline: 1
Connection: close

```

### `query-repeated`

Three names in a query string, each sent twice: a plain name, a name that ends in `[]`, and a name with a key in brackets. Each name is percent-encoded as `rawurlencode()` encodes it.

```http
GET /repeated-parameters/probe.php?r=one&r=two&s%5B%5D=one&s%5B%5D=two&t%5Bk%5D=one&t%5Bk%5D=two HTTP/1.1
Host: research.test
Connection: close

```

### `query-mixed`

Two names in a query string. One is sent plain and then with `[]`, and the other with `[]` and then plain.

```http
GET /repeated-parameters/probe.php?u=one&u%5B%5D=two&v%5B%5D=one&v=two HTTP/1.1
Host: research.test
Connection: close

```

### `form-repeated`

The same three repeated names in a URL-encoded form body.

```http
POST /repeated-parameters/probe.php HTTP/1.1
Host: research.test
Content-Type: application/x-www-form-urlencoded
Content-Length: 61
Connection: close

r=one&r=two&s%5B%5D=one&s%5B%5D=two&t%5Bk%5D=one&t%5Bk%5D=two
```

### `form-mixed`

The same two mixed names in a URL-encoded form body. Sent 30 times to each target.

```http
POST /repeated-parameters/probe.php HTTP/1.1
Host: research.test
Content-Type: application/x-www-form-urlencoded
Content-Length: 35
Connection: close

u=one&u%5B%5D=two&v%5B%5D=one&v=two
```

### `multipart-repeated`

The same three repeated names in a multipart form body, which carries each name without encoding.

```http
POST /repeated-parameters/probe.php HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 390
Connection: close

--research
Content-Disposition: form-data; name="r"

one
--research
Content-Disposition: form-data; name="r"

two
--research
Content-Disposition: form-data; name="s[]"

one
--research
Content-Disposition: form-data; name="s[]"

two
--research
Content-Disposition: form-data; name="t[k]"

one
--research
Content-Disposition: form-data; name="t[k]"

two
--research--
```

### `multipart-mixed`

The same two mixed names in a multipart form body. Sent 30 times to each target.

```http
POST /repeated-parameters/probe.php HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 262
Connection: close

--research
Content-Disposition: form-data; name="u"

one
--research
Content-Disposition: form-data; name="u[]"

two
--research
Content-Disposition: form-data; name="v[]"

one
--research
Content-Disposition: form-data; name="v"

two
--research--
```

<!-- /requests -->

## Results

<!-- results -->

Run on 2026-12-07 22:17 UTC with `php repeated-parameters/test.php`. Every report is in [results.json](results.json) in full.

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
| `php-builtin-raw-body-8.5` | PHP built-in server, `enable_post_data_reading` off | `PHP 8.5.13` | 8.5.13 | `cli-server` | same entries, same order, in every report |
| `php-builtin-raw-body-8.6` | PHP built-in server, `enable_post_data_reading` off | `PHP 8.6.0` | 8.6.0 | `cli-server` | same entries, same order, in every report |
| `roadrunner-8.5` | RoadRunner | `rr version 3.3.2 (build time: 2026-12-03T05:52:16+0000, go1.27.4), OS: linux, arch: arm64` | 8.5.13 | `cli` | neither exists |
| `roadrunner-8.6` | RoadRunner | `rr version 3.3.2 (build time: 2026-12-03T05:52:16+0000, go1.27.4), OS: linux, arch: arm64` | 8.6.0 | `cli` | neither exists |
| `roadrunner-raw-body-8.5` | RoadRunner, `http.raw_body` on | `rr version 3.3.2 (build time: 2026-12-03T05:52:16+0000, go1.27.4), OS: linux, arch: arm64` | 8.5.13 | `cli` | neither exists |
| `roadrunner-raw-body-8.6` | RoadRunner, `http.raw_body` on | `rr version 3.3.2 (build time: 2026-12-03T05:52:16+0000, go1.27.4), OS: linux, arch: arm64` | 8.6.0 | `cli` | neither exists |

### Overview

Each cell is the status code of the response, or what happened in place of one. Bold marks a request that reached PHP.

| Request | `apache-fpm-8.5` | `apache-fpm-8.6` | `apache-mod-php-8.5` | `apache-mod-php-8.6` | `frankenphp-classic-8.5` | `frankenphp-classic-8.6` | `frankenphp-worker-8.5` | `frankenphp-worker-8.6` | `nginx-fpm-8.5` | `nginx-fpm-8.6` | `php-builtin-8.5` | `php-builtin-8.6` | `php-builtin-raw-body-8.5` | `php-builtin-raw-body-8.6` | `roadrunner-8.5` | `roadrunner-8.6` | `roadrunner-raw-body-8.5` | `roadrunner-raw-body-8.6` |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `baseline` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `query-repeated` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `query-mixed` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `form-repeated` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `form-mixed` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `multipart-repeated` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `multipart-mixed` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |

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
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload header['X-Baseline']` = `["1"]` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload header['X-Baseline']` = `["1"]` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload header['X-Baseline']` = `["1"]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload header['X-Baseline']` = `["1"]` |

### Results for `query-repeated`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"r=one&r=two&s%5B%5D=one&s%5B%5D=two&t%5Bk%5D=one&t%5Bk%5D=two"`<br>`$_GET` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"r=one&r=two&s%5B%5D=one&s%5B%5D=two&t%5Bk%5D=one&t%5Bk%5D=two"`<br>`$_GET` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"r=one&r=two&s%5B%5D=one&s%5B%5D=two&t%5Bk%5D=one&t%5Bk%5D=two"`<br>`$_GET` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"r=one&r=two&s%5B%5D=one&s%5B%5D=two&t%5Bk%5D=one&t%5Bk%5D=two"`<br>`$_GET` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"r=one&r=two&s%5B%5D=one&s%5B%5D=two&t%5Bk%5D=one&t%5Bk%5D=two"`<br>`$_GET` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"r=one&r=two&s%5B%5D=one&s%5B%5D=two&t%5Bk%5D=one&t%5Bk%5D=two"`<br>`$_GET` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"r=one&r=two&s%5B%5D=one&s%5B%5D=two&t%5Bk%5D=one&t%5Bk%5D=two"`<br>`$_GET` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"r=one&r=two&s%5B%5D=one&s%5B%5D=two&t%5Bk%5D=one&t%5Bk%5D=two"`<br>`$_GET` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"r=one&r=two&s%5B%5D=one&s%5B%5D=two&t%5Bk%5D=one&t%5Bk%5D=two"`<br>`$_GET` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"r=one&r=two&s%5B%5D=one&s%5B%5D=two&t%5Bk%5D=one&t%5Bk%5D=two"`<br>`$_GET` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"r=one&r=two&s%5B%5D=one&s%5B%5D=two&t%5Bk%5D=one&t%5Bk%5D=two"`<br>`$_GET` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"r=one&r=two&s%5B%5D=one&s%5B%5D=two&t%5Bk%5D=one&t%5Bk%5D=two"`<br>`$_GET` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"r=one&r=two&s%5B%5D=one&s%5B%5D=two&t%5Bk%5D=one&t%5Bk%5D=two"`<br>`$_GET` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"r=one&r=two&s%5B%5D=one&s%5B%5D=two&t%5Bk%5D=one&t%5Bk%5D=two"`<br>`$_GET` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `$_GET` = `[]`<br>`payload raw_query` = `"r=one&r=two&s%5B%5D=one&s%5B%5D=two&t%5Bk%5D=one&t%5Bk%5D=two"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `$_GET` = `[]`<br>`payload raw_query` = `"r=one&r=two&s%5B%5D=one&s%5B%5D=two&t%5Bk%5D=one&t%5Bk%5D=two"` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_GET` = `[]`<br>`payload raw_query` = `"r=one&r=two&s%5B%5D=one&s%5B%5D=two&t%5Bk%5D=one&t%5Bk%5D=two"` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_GET` = `[]`<br>`payload raw_query` = `"r=one&r=two&s%5B%5D=one&s%5B%5D=two&t%5Bk%5D=one&t%5Bk%5D=two"` |

### Results for `query-mixed`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"u=one&u%5B%5D=two&v%5B%5D=one&v=two"`<br>`$_GET` = `{"u":["two"],"v":"two"}` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"u=one&u%5B%5D=two&v%5B%5D=one&v=two"`<br>`$_GET` = `{"u":["two"],"v":"two"}` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"u=one&u%5B%5D=two&v%5B%5D=one&v=two"`<br>`$_GET` = `{"u":["two"],"v":"two"}` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"u=one&u%5B%5D=two&v%5B%5D=one&v=two"`<br>`$_GET` = `{"u":["two"],"v":"two"}` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"u=one&u%5B%5D=two&v%5B%5D=one&v=two"`<br>`$_GET` = `{"u":["two"],"v":"two"}` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"u=one&u%5B%5D=two&v%5B%5D=one&v=two"`<br>`$_GET` = `{"u":["two"],"v":"two"}` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"u=one&u%5B%5D=two&v%5B%5D=one&v=two"`<br>`$_GET` = `{"u":["two"],"v":"two"}` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"u=one&u%5B%5D=two&v%5B%5D=one&v=two"`<br>`$_GET` = `{"u":["two"],"v":"two"}` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"u=one&u%5B%5D=two&v%5B%5D=one&v=two"`<br>`$_GET` = `{"u":["two"],"v":"two"}` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"u=one&u%5B%5D=two&v%5B%5D=one&v=two"`<br>`$_GET` = `{"u":["two"],"v":"two"}` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"u=one&u%5B%5D=two&v%5B%5D=one&v=two"`<br>`$_GET` = `{"u":["two"],"v":"two"}` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"u=one&u%5B%5D=two&v%5B%5D=one&v=two"`<br>`$_GET` = `{"u":["two"],"v":"two"}` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"u=one&u%5B%5D=two&v%5B%5D=one&v=two"`<br>`$_GET` = `{"u":["two"],"v":"two"}` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"u=one&u%5B%5D=two&v%5B%5D=one&v=two"`<br>`$_GET` = `{"u":["two"],"v":"two"}` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `$_GET` = `[]`<br>`payload raw_query` = `"u=one&u%5B%5D=two&v%5B%5D=one&v=two"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `$_GET` = `[]`<br>`payload raw_query` = `"u=one&u%5B%5D=two&v%5B%5D=one&v=two"` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_GET` = `[]`<br>`payload raw_query` = `"u=one&u%5B%5D=two&v%5B%5D=one&v=two"` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_GET` = `[]`<br>`payload raw_query` = `"u=one&u%5B%5D=two&v%5B%5D=one&v=two"` |

### Results for `form-repeated`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}`<br>`php://input` = `"r=one&r=two&s%5B%5D=one&s%5B%5D=two&t%5Bk%5D=one&t%5Bk%5D=two"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}`<br>`php://input` = `"r=one&r=two&s%5B%5D=one&s%5B%5D=two&t%5Bk%5D=one&t%5Bk%5D=two"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}`<br>`php://input` = `"r=one&r=two&s%5B%5D=one&s%5B%5D=two&t%5Bk%5D=one&t%5Bk%5D=two"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}`<br>`php://input` = `"r=one&r=two&s%5B%5D=one&s%5B%5D=two&t%5Bk%5D=one&t%5Bk%5D=two"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}`<br>`php://input` = `"r=one&r=two&s%5B%5D=one&s%5B%5D=two&t%5Bk%5D=one&t%5Bk%5D=two"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}`<br>`php://input` = `"r=one&r=two&s%5B%5D=one&s%5B%5D=two&t%5Bk%5D=one&t%5Bk%5D=two"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}`<br>`php://input` = `"r=one&r=two&s%5B%5D=one&s%5B%5D=two&t%5Bk%5D=one&t%5Bk%5D=two"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}`<br>`php://input` = `"r=one&r=two&s%5B%5D=one&s%5B%5D=two&t%5Bk%5D=one&t%5Bk%5D=two"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}`<br>`php://input` = `"r=one&r=two&s%5B%5D=one&s%5B%5D=two&t%5Bk%5D=one&t%5Bk%5D=two"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}`<br>`php://input` = `"r=one&r=two&s%5B%5D=one&s%5B%5D=two&t%5Bk%5D=one&t%5Bk%5D=two"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}`<br>`php://input` = `"r=one&r=two&s%5B%5D=one&s%5B%5D=two&t%5Bk%5D=one&t%5Bk%5D=two"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}`<br>`php://input` = `"r=one&r=two&s%5B%5D=one&s%5B%5D=two&t%5Bk%5D=one&t%5Bk%5D=two"` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`php://input` = `"r=one&r=two&s%5B%5D=one&s%5B%5D=two&t%5Bk%5D=one&t%5Bk%5D=two"` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`php://input` = `"r=one&r=two&s%5B%5D=one&s%5B%5D=two&t%5Bk%5D=one&t%5Bk%5D=two"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`payload parsed` = `true`<br>`payload body` = `"{\"r\":\"two\",\"s\":[\"one\",\"two\"],\"t\":{\"k\":\"two\"}}"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`payload parsed` = `true`<br>`payload body` = `"{\"r\":\"two\",\"s\":[\"one\",\"two\"],\"t\":{\"k\":\"two\"}}"` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`payload parsed` = `false`<br>`payload body` = `"r=one&r=two&s%5B%5D=one&s%5B%5D=two&t%5Bk%5D=one&t%5Bk%5D=two"` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`payload parsed` = `false`<br>`payload body` = `"r=one&r=two&s%5B%5D=one&s%5B%5D=two&t%5Bk%5D=one&t%5Bk%5D=two"` |

### Results for `form-mixed`

| Service | Sends | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- | --- |
| `apache-fpm-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"u":["two"],"v":"two"}`<br>`php://input` = `"u=one&u%5B%5D=two&v%5B%5D=one&v=two"` |
| `apache-fpm-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"u":["two"],"v":"two"}`<br>`php://input` = `"u=one&u%5B%5D=two&v%5B%5D=one&v=two"` |
| `apache-mod-php-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"u":["two"],"v":"two"}`<br>`php://input` = `"u=one&u%5B%5D=two&v%5B%5D=one&v=two"` |
| `apache-mod-php-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"u":["two"],"v":"two"}`<br>`php://input` = `"u=one&u%5B%5D=two&v%5B%5D=one&v=two"` |
| `frankenphp-classic-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"u":["two"],"v":"two"}`<br>`php://input` = `"u=one&u%5B%5D=two&v%5B%5D=one&v=two"` |
| `frankenphp-classic-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"u":["two"],"v":"two"}`<br>`php://input` = `"u=one&u%5B%5D=two&v%5B%5D=one&v=two"` |
| `frankenphp-worker-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"u":["two"],"v":"two"}`<br>`php://input` = `"u=one&u%5B%5D=two&v%5B%5D=one&v=two"` |
| `frankenphp-worker-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"u":["two"],"v":"two"}`<br>`php://input` = `"u=one&u%5B%5D=two&v%5B%5D=one&v=two"` |
| `nginx-fpm-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"u":["two"],"v":"two"}`<br>`php://input` = `"u=one&u%5B%5D=two&v%5B%5D=one&v=two"` |
| `nginx-fpm-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"u":["two"],"v":"two"}`<br>`php://input` = `"u=one&u%5B%5D=two&v%5B%5D=one&v=two"` |
| `php-builtin-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"u":["two"],"v":"two"}`<br>`php://input` = `"u=one&u%5B%5D=two&v%5B%5D=one&v=two"` |
| `php-builtin-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"u":["two"],"v":"two"}`<br>`php://input` = `"u=one&u%5B%5D=two&v%5B%5D=one&v=two"` |
| `php-builtin-raw-body-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`php://input` = `"u=one&u%5B%5D=two&v%5B%5D=one&v=two"` |
| `php-builtin-raw-body-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`php://input` = `"u=one&u%5B%5D=two&v%5B%5D=one&v=two"` |
| `roadrunner-8.5` | 21 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`payload parsed` = `true`<br>`payload body` = `"{\"u\":[\"two\"],\"v\":\"two\"}"` |
| `roadrunner-8.5` | 8 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`payload parsed` = `true`<br>`payload body` = `"{\"u\":\"one\",\"v\":\"two\"}"` |
| `roadrunner-8.5` | 1 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`payload parsed` = `true`<br>`payload body` = `"{\"u\":[\"two\"],\"v\":[\"one\"]}"` |
| `roadrunner-8.6` | 24 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`payload parsed` = `true`<br>`payload body` = `"{\"u\":[\"two\"],\"v\":\"two\"}"` |
| `roadrunner-8.6` | 4 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`payload parsed` = `true`<br>`payload body` = `"{\"u\":[\"two\"],\"v\":[\"one\"]}"` |
| `roadrunner-8.6` | 2 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`payload parsed` = `true`<br>`payload body` = `"{\"u\":\"one\",\"v\":\"two\"}"` |
| `roadrunner-raw-body-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`payload parsed` = `false`<br>`payload body` = `"u=one&u%5B%5D=two&v%5B%5D=one&v=two"` |
| `roadrunner-raw-body-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`payload parsed` = `false`<br>`payload body` = `"u=one&u%5B%5D=two&v%5B%5D=one&v=two"` |

### Results for `multipart-repeated`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}`<br>`php://input` = `""` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}`<br>`php://input` = `""` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}`<br>`php://input` = `""` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}`<br>`php://input` = `""` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}`<br>`php://input` = `""` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}`<br>`php://input` = `""` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}`<br>`php://input` = `""` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}`<br>`php://input` = `""` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}`<br>`php://input` = `""` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}`<br>`php://input` = `""` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}`<br>`php://input` = `""` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}`<br>`php://input` = `""` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"r\"\r\n\r\none\r\n--research\r\nContent-Disposition: form-data; name=\"r\"\r\n\r\ntwo\r\n--research\r\nContent-Disposition: form-data; name=\"s[]\"\r\n\r\none\r\n--research\r\nContent-Disposition: form-data; name=\"s[]\"\r\n\r\ntwo\r\n--research\r\nContent-Disposition: form-data; name=\"t[k]\"\r\n\r\none\r\n--research\r\nContent-Disposition: form-data; name=\"t[k]\"\r\n\r\ntwo\r\n--research--\r\n"` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"r\"\r\n\r\none\r\n--research\r\nContent-Disposition: form-data; name=\"r\"\r\n\r\ntwo\r\n--research\r\nContent-Disposition: form-data; name=\"s[]\"\r\n\r\none\r\n--research\r\nContent-Disposition: form-data; name=\"s[]\"\r\n\r\ntwo\r\n--research\r\nContent-Disposition: form-data; name=\"t[k]\"\r\n\r\none\r\n--research\r\nContent-Disposition: form-data; name=\"t[k]\"\r\n\r\ntwo\r\n--research--\r\n"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`payload parsed` = `true`<br>`payload body` = `"{\"r\":\"two\",\"s\":[\"one\",\"two\"],\"t\":{\"k\":\"two\"}}"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`payload parsed` = `true`<br>`payload body` = `"{\"r\":\"two\",\"s\":[\"one\",\"two\"],\"t\":{\"k\":\"two\"}}"` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`payload parsed` = `false`<br>`payload body` = `"--research\r\nContent-Disposition: form-data; name=\"r\"\r\n\r\none\r\n--research\r\nContent-Disposition: form-data; name=\"r\"\r\n\r\ntwo\r\n--research\r\nContent-Disposition: form-data; name=\"s[]\"\r\n\r\none\r\n--research\r\nContent-Disposition: form-data; name=\"s[]\"\r\n\r\ntwo\r\n--research\r\nContent-Disposition: form-data; name=\"t[k]\"\r\n\r\none\r\n--research\r\nContent-Disposition: form-data; name=\"t[k]\"\r\n\r\ntwo\r\n--research--\r\n"` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`payload parsed` = `false`<br>`payload body` = `"--research\r\nContent-Disposition: form-data; name=\"r\"\r\n\r\none\r\n--research\r\nContent-Disposition: form-data; name=\"r\"\r\n\r\ntwo\r\n--research\r\nContent-Disposition: form-data; name=\"s[]\"\r\n\r\none\r\n--research\r\nContent-Disposition: form-data; name=\"s[]\"\r\n\r\ntwo\r\n--research\r\nContent-Disposition: form-data; name=\"t[k]\"\r\n\r\none\r\n--research\r\nContent-Disposition: form-data; name=\"t[k]\"\r\n\r\ntwo\r\n--research--\r\n"` |

### Results for `multipart-mixed`

| Service | Sends | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- | --- |
| `apache-fpm-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"u":["two"],"v":"two"}`<br>`php://input` = `""` |
| `apache-fpm-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"u":["two"],"v":"two"}`<br>`php://input` = `""` |
| `apache-mod-php-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"u":["two"],"v":"two"}`<br>`php://input` = `""` |
| `apache-mod-php-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"u":["two"],"v":"two"}`<br>`php://input` = `""` |
| `frankenphp-classic-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"u":["two"],"v":"two"}`<br>`php://input` = `""` |
| `frankenphp-classic-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"u":["two"],"v":"two"}`<br>`php://input` = `""` |
| `frankenphp-worker-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"u":["two"],"v":"two"}`<br>`php://input` = `""` |
| `frankenphp-worker-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"u":["two"],"v":"two"}`<br>`php://input` = `""` |
| `nginx-fpm-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"u":["two"],"v":"two"}`<br>`php://input` = `""` |
| `nginx-fpm-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"u":["two"],"v":"two"}`<br>`php://input` = `""` |
| `php-builtin-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"u":["two"],"v":"two"}`<br>`php://input` = `""` |
| `php-builtin-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"u":["two"],"v":"two"}`<br>`php://input` = `""` |
| `php-builtin-raw-body-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"u\"\r\n\r\none\r\n--research\r\nContent-Disposition: form-data; name=\"u[]\"\r\n\r\ntwo\r\n--research\r\nContent-Disposition: form-data; name=\"v[]\"\r\n\r\none\r\n--research\r\nContent-Disposition: form-data; name=\"v\"\r\n\r\ntwo\r\n--research--\r\n"` |
| `php-builtin-raw-body-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"u\"\r\n\r\none\r\n--research\r\nContent-Disposition: form-data; name=\"u[]\"\r\n\r\ntwo\r\n--research\r\nContent-Disposition: form-data; name=\"v[]\"\r\n\r\none\r\n--research\r\nContent-Disposition: form-data; name=\"v\"\r\n\r\ntwo\r\n--research--\r\n"` |
| `roadrunner-8.5` | 20 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`payload parsed` = `true`<br>`payload body` = `"{\"u\":[\"two\"],\"v\":\"two\"}"` |
| `roadrunner-8.5` | 7 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`payload parsed` = `true`<br>`payload body` = `"{\"u\":\"one\",\"v\":\"two\"}"` |
| `roadrunner-8.5` | 3 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`payload parsed` = `true`<br>`payload body` = `"{\"u\":[\"two\"],\"v\":[\"one\"]}"` |
| `roadrunner-8.6` | 22 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`payload parsed` = `true`<br>`payload body` = `"{\"u\":[\"two\"],\"v\":\"two\"}"` |
| `roadrunner-8.6` | 5 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`payload parsed` = `true`<br>`payload body` = `"{\"u\":[\"two\"],\"v\":[\"one\"]}"` |
| `roadrunner-8.6` | 3 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`payload parsed` = `true`<br>`payload body` = `"{\"u\":\"one\",\"v\":\"two\"}"` |
| `roadrunner-raw-body-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`payload parsed` = `false`<br>`payload body` = `"--research\r\nContent-Disposition: form-data; name=\"u\"\r\n\r\none\r\n--research\r\nContent-Disposition: form-data; name=\"u[]\"\r\n\r\ntwo\r\n--research\r\nContent-Disposition: form-data; name=\"v[]\"\r\n\r\none\r\n--research\r\nContent-Disposition: form-data; name=\"v\"\r\n\r\ntwo\r\n--research--\r\n"` |
| `roadrunner-raw-body-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`payload parsed` = `false`<br>`payload body` = `"--research\r\nContent-Disposition: form-data; name=\"u\"\r\n\r\none\r\n--research\r\nContent-Disposition: form-data; name=\"u[]\"\r\n\r\ntwo\r\n--research\r\nContent-Disposition: form-data; name=\"v[]\"\r\n\r\none\r\n--research\r\nContent-Disposition: form-data; name=\"v\"\r\n\r\ntwo\r\n--research--\r\n"` |

### Carried over or added

The second column is the worker script's own count of requests handled, for each request of this case in order. The third column lists every header PHP reported under a name the request did not contain, every body reported for a request sent without one, and any query, form, file or cookie values reported for a request that carried none. For headers, names are compared and values are not. For a request sent more than once, both columns are from its first send.

| Service | Worker request numbers | Reported but not sent |
| --- | --- | --- |
| `apache-fpm-8.5` | no worker script | nothing |
| `apache-fpm-8.6` | no worker script | nothing |
| `apache-mod-php-8.5` | no worker script | nothing |
| `apache-mod-php-8.6` | no worker script | nothing |
| `frankenphp-classic-8.5` | no worker script | nothing |
| `frankenphp-classic-8.6` | no worker script | nothing |
| `frankenphp-worker-8.5` | 1393, 1394, 1395, 1396, 1397, 1427, 1428 | nothing |
| `frankenphp-worker-8.6` | 1393, 1394, 1395, 1396, 1397, 1427, 1428 | nothing |
| `nginx-fpm-8.5` | no worker script | `getallheaders()['Content-Length']` = `""`<br>`getallheaders()['Content-Type']` = `""` |
| `nginx-fpm-8.6` | no worker script | `getallheaders()['Content-Length']` = `""`<br>`getallheaders()['Content-Type']` = `""` |
| `php-builtin-8.5` | no worker script | nothing |
| `php-builtin-8.6` | no worker script | nothing |
| `php-builtin-raw-body-8.5` | no worker script | nothing |
| `php-builtin-raw-body-8.6` | no worker script | nothing |
| `roadrunner-8.5` | 913, 914, 915, 916, 917, 947, 948 | nothing |
| `roadrunner-8.6` | 913, 914, 915, 916, 917, 947, 948 | nothing |
| `roadrunner-raw-body-8.5` | 21, 22, 23, 24, 25, 55, 56 | nothing |
| `roadrunner-raw-body-8.6` | 21, 22, 23, 24, 25, 55, 56 | nothing |

<!-- /results -->

## What the results show

PHP 8.5 and PHP 8.6 gave the same results on every server. The one difference between the two RoadRunner targets
at their defaults is in how many of the 30 sends gave each result.

**The six servers that fill the superglobals.** At their defaults, the built-in server, nginx with PHP-FPM, both
Apache setups and both FrankenPHP modes reported the same `$_GET`, `$_POST` and `php://input` as each other for
every request. They gave the same result on all 30 sends of each request that was sent 30 times. The rest of
this section calls these six, at their defaults, the six servers.

**A name sent twice in the same form.** On the six servers the plain name `r` kept only its second value. The
name with empty brackets, `s[]`, arrived as a list `s` that held both values in the order sent. The name with a
key, `t[k]`, arrived as an array `t` whose key `k` held only the second value. The query string, the URL-encoded
form body and the multipart form body all gave the same result.

**A name sent plain and with empty brackets.** On the six servers the later of the two decided the result. `u`,
sent plain and then with brackets, arrived as a list that held only the second value. `v`, sent with brackets
and then plain, arrived as the second value alone. In both, the first value is not in `$_GET` or `$_POST`.

**The values as sent.** On the six servers `$_SERVER['QUERY_STRING']` held the query string as sent, and
`php://input` held the URL-encoded form body as sent. For the multipart form body `php://input` was empty, and
`$_POST` is the only place the results list any of the values sent.

**RoadRunner at its defaults.** RoadRunner handed PHP the query string as sent, in `raw_query`, and did not
parse it. It parsed both kinds of form body itself and handed PHP JSON. For a name sent twice in the same form,
that JSON matched what the six servers reported in `$_POST`. For a name sent plain and with empty brackets, it
did not give the same result on every send. Across the 30 sends of each such request to each RoadRunner target,
three results appeared. In the most frequent on every target, `u` was a list that held `two` and `v` was `two`,
which matches the six servers. In one of the other two, `u` was `one` alone. In the other, `v` was a list that
held `one`. In both, the name that differs kept the first value sent and lost the second.

**With the body left unparsed.** With `enable_post_data_reading` off, the built-in server reported an empty
`$_POST` for every form request, and `php://input` held each body as sent, the multipart bodies included. With
`http.raw_body` on, RoadRunner reported `parsed` as false and handed PHP each form body as sent, the multipart
bodies included. Both gave the same result on all 30 sends.

**Carried over or added.** On the first send of each request, no worker reported query or form values that the
request did not carry. On nginx with PHP-FPM, `getallheaders()` reported `Content-Type` and `Content-Length`
with empty values on the requests that sent neither.

**For the decision.** At their defaults, the six servers hand PHP one value for a plain name sent twice, and it
is the second. Both values reach PHP only when the name ends in empty brackets both times. On those servers all
of the values as sent can be read from `QUERY_STRING` and, for a URL-encoded form body, from `php://input`. For
a multipart form body they cannot be read from `php://input`. RoadRunner at its defaults hands PHP the query
string unparsed. Its JSON for a form body does not hold the values that its parse dropped, and that parse is not
the same on every send when a name is sent both plain and with empty brackets.

With `enable_post_data_reading` off on the built-in server, and with `http.raw_body` on in RoadRunner, every
form body reached PHP as sent and unparsed. The other five servers were not run with `enable_post_data_reading`
off.
