# parameter-names

## The question

How do query and form field names that contain a dot, a space or a bracket arrive in PHP on each server?

## Why it matters

The `matter/http` component has to record the query and form parameters that a client sent. The answer shows
what each source of those parameters does to a name, and whether the name as sent can still be read.

## Method

`test.php` writes each request below to a TCP socket on every server. Every line shown ends with CRLF, and a
blank line follows the last header. A body, where there is one, follows the blank line. Each line of a multipart
body also ends with CRLF. [test.php](test.php) defines the requests, and the list below is generated from it.

The same names are sent three ways: in a query string, in a URL-encoded form body and in a multipart form body.
Each value says which name it was sent under, so a result shows which name became which.

For each request, the results list `$_GET` or `$_POST` in full. They also list the places a name could survive
as sent: `$_SERVER['QUERY_STRING']`, the body from `php://input`, and the `raw_query` field and the body of
RoadRunner's payload. The `parsed` field of that payload says whether RoadRunner parsed the body.

This case also runs on four targets that change one setting each. `php-builtin-raw-body-8.5` and
`php-builtin-raw-body-8.6` run the built-in server with PHP's `enable_post_data_reading` setting turned off.
`roadrunner-raw-body-8.5` and `roadrunner-raw-body-8.6` run RoadRunner with its `http.raw_body` setting turned
on. Every other target runs on its defaults.

<!-- requests -->

### `baseline`

A well-formed request, sent first. The PHP version and SAPI in the servers table are read from its report.

```http
GET /parameter-names/probe.php HTTP/1.1
Host: research.test
X-Baseline: 1
Connection: close

```

### `query-names`

Five names in a query string: one with a dot, one with a space, one with a leading space, one with an opening bracket that is never closed, and one with a dot inside brackets. Each is percent-encoded as `rawurlencode()` encodes it.

```http
GET /parameter-names/probe.php?a.b=dot&c%20d=space&%20e=leading-space&f%5Bg=open-bracket&h%5Bi.j%5D=dot-in-brackets HTTP/1.1
Host: research.test
Connection: close

```

### `query-plus`

A name with a space written as `+`, which is how URL-encoded form data writes a space.

```http
GET /parameter-names/probe.php?c+d=plus HTTP/1.1
Host: research.test
Connection: close

```

### `query-collision`

Four names that differ only in using a dot, an underscore, a space or an opening bracket.

```http
GET /parameter-names/probe.php?m.n=dot&m_n=underscore&m%20n=space&m%5Bn=open-bracket HTTP/1.1
Host: research.test
Connection: close

```

### `query-none`

No query string, to show what each source holds when there is nothing to parse.

```http
GET /parameter-names/probe.php HTTP/1.1
Host: research.test
Connection: close

```

### `form-names`

The same five names in a URL-encoded form body.

```http
POST /parameter-names/probe.php HTTP/1.1
Host: research.test
Content-Type: application/x-www-form-urlencoded
Content-Length: 84
Connection: close

a.b=dot&c%20d=space&%20e=leading-space&f%5Bg=open-bracket&h%5Bi.j%5D=dot-in-brackets
```

### `form-collision`

The same four colliding names in a URL-encoded form body.

```http
POST /parameter-names/probe.php HTTP/1.1
Host: research.test
Content-Type: application/x-www-form-urlencoded
Content-Length: 53
Connection: close

m.n=dot&m_n=underscore&m%20n=space&m%5Bn=open-bracket
```

### `multipart-names`

The same five names in a multipart form body, which carries each name without encoding.

```http
POST /parameter-names/probe.php HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 364
Connection: close

--research
Content-Disposition: form-data; name="a.b"

dot
--research
Content-Disposition: form-data; name="c d"

space
--research
Content-Disposition: form-data; name=" e"

leading-space
--research
Content-Disposition: form-data; name="f[g"

open-bracket
--research
Content-Disposition: form-data; name="h[i.j]"

dot-in-brackets
--research--
```

### `multipart-collision`

The same four colliding names in a multipart form body.

```http
POST /parameter-names/probe.php HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 284
Connection: close

--research
Content-Disposition: form-data; name="m.n"

dot
--research
Content-Disposition: form-data; name="m_n"

underscore
--research
Content-Disposition: form-data; name="m n"

space
--research
Content-Disposition: form-data; name="m[n"

open-bracket
--research--
```

<!-- /requests -->

## Results

<!-- results -->

Run on 2026-12-07 22:17 UTC with `php parameter-names/test.php`. Every report is in [results.json](results.json) in full.

### Servers

| Service | Server | Server version | PHP | SAPI | `getallheaders()` and `apache_request_headers()` |
| --- | --- | --- | --- | --- | --- |
| `apache-fpm-8.5` | Apache with PHP-FPM | `Server version: Apache/2.4.71 (Unix)` | 8.5.13 | `fpm-fcgi` | same entries, same order, in every report |
| `apache-fpm-8.6` | Apache with PHP-FPM | `Server version: Apache/2.4.71 (Unix)` | 8.6.0 | `fpm-fcgi` | same entries, same order, in every report |
| `apache-mod-php-8.5` | Apache with mod_php | `Server version: Apache/2.4.71 (Debian)` | 8.5.13 | `apache2handler` | same entries, same order, in every report |
| `apache-mod-php-8.6` | Apache with mod_php | `Server version: Apache/2.4.71 (Debian)` | 8.6.0 | `apache2handler` | same entries, same order, in every report |
| `frankenphp-classic-8.5` | FrankenPHP, classic mode | `FrankenPHP v1.14.1 PHP 8.5.13 Caddy v2.11.9 h1:bhZtcRKQOq0fuLvEgCdPYvUxXyGn9kzjG4lh2332DTE=` | 8.5.13 | `frankenphp` | same entries, same order, in every report |
| `frankenphp-classic-8.6` | FrankenPHP, classic mode | `FrankenPHP v1.14.1 PHP 8.6.0 Caddy v2.11.9 h1:bhZtcRKQOq0fuLvEgCdPYvUxXyGn9kzjG4lh2332DTE=` | 8.6.0 | `frankenphp` | same entries in every report, not always in the same order |
| `frankenphp-worker-8.5` | FrankenPHP, worker mode | `FrankenPHP v1.14.1 PHP 8.5.13 Caddy v2.11.9 h1:bhZtcRKQOq0fuLvEgCdPYvUxXyGn9kzjG4lh2332DTE=` | 8.5.13 | `frankenphp` | same entries in every report, not always in the same order |
| `frankenphp-worker-8.6` | FrankenPHP, worker mode | `FrankenPHP v1.14.1 PHP 8.6.0 Caddy v2.11.9 h1:bhZtcRKQOq0fuLvEgCdPYvUxXyGn9kzjG4lh2332DTE=` | 8.6.0 | `frankenphp` | same entries, same order, in every report |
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
| `query-names` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `query-plus` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `query-collision` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `query-none` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `form-names` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `form-collision` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `multipart-names` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `multipart-collision` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |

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

### Results for `query-names`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"a.b=dot&c%20d=space&%20e=leading-space&f%5Bg=open-bracket&h%5Bi.j%5D=dot-in-brackets"`<br>`$_GET` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"a.b=dot&c%20d=space&%20e=leading-space&f%5Bg=open-bracket&h%5Bi.j%5D=dot-in-brackets"`<br>`$_GET` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"a.b=dot&c%20d=space&%20e=leading-space&f%5Bg=open-bracket&h%5Bi.j%5D=dot-in-brackets"`<br>`$_GET` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"a.b=dot&c%20d=space&%20e=leading-space&f%5Bg=open-bracket&h%5Bi.j%5D=dot-in-brackets"`<br>`$_GET` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"a.b=dot&c%20d=space&%20e=leading-space&f%5Bg=open-bracket&h%5Bi.j%5D=dot-in-brackets"`<br>`$_GET` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"a.b=dot&c%20d=space&%20e=leading-space&f%5Bg=open-bracket&h%5Bi.j%5D=dot-in-brackets"`<br>`$_GET` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"a.b=dot&c%20d=space&%20e=leading-space&f%5Bg=open-bracket&h%5Bi.j%5D=dot-in-brackets"`<br>`$_GET` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"a.b=dot&c%20d=space&%20e=leading-space&f%5Bg=open-bracket&h%5Bi.j%5D=dot-in-brackets"`<br>`$_GET` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"a.b=dot&c%20d=space&%20e=leading-space&f%5Bg=open-bracket&h%5Bi.j%5D=dot-in-brackets"`<br>`$_GET` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"a.b=dot&c%20d=space&%20e=leading-space&f%5Bg=open-bracket&h%5Bi.j%5D=dot-in-brackets"`<br>`$_GET` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"a.b=dot&c%20d=space&%20e=leading-space&f%5Bg=open-bracket&h%5Bi.j%5D=dot-in-brackets"`<br>`$_GET` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"a.b=dot&c%20d=space&%20e=leading-space&f%5Bg=open-bracket&h%5Bi.j%5D=dot-in-brackets"`<br>`$_GET` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"a.b=dot&c%20d=space&%20e=leading-space&f%5Bg=open-bracket&h%5Bi.j%5D=dot-in-brackets"`<br>`$_GET` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"a.b=dot&c%20d=space&%20e=leading-space&f%5Bg=open-bracket&h%5Bi.j%5D=dot-in-brackets"`<br>`$_GET` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `$_GET` = `[]`<br>`payload raw_query` = `"a.b=dot&c%20d=space&%20e=leading-space&f%5Bg=open-bracket&h%5Bi.j%5D=dot-in-brackets"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `$_GET` = `[]`<br>`payload raw_query` = `"a.b=dot&c%20d=space&%20e=leading-space&f%5Bg=open-bracket&h%5Bi.j%5D=dot-in-brackets"` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_GET` = `[]`<br>`payload raw_query` = `"a.b=dot&c%20d=space&%20e=leading-space&f%5Bg=open-bracket&h%5Bi.j%5D=dot-in-brackets"` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_GET` = `[]`<br>`payload raw_query` = `"a.b=dot&c%20d=space&%20e=leading-space&f%5Bg=open-bracket&h%5Bi.j%5D=dot-in-brackets"` |

### Results for `query-plus`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"c+d=plus"`<br>`$_GET` = `{"c_d":"plus"}` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"c+d=plus"`<br>`$_GET` = `{"c_d":"plus"}` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"c+d=plus"`<br>`$_GET` = `{"c_d":"plus"}` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"c+d=plus"`<br>`$_GET` = `{"c_d":"plus"}` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"c+d=plus"`<br>`$_GET` = `{"c_d":"plus"}` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"c+d=plus"`<br>`$_GET` = `{"c_d":"plus"}` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"c+d=plus"`<br>`$_GET` = `{"c_d":"plus"}` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"c+d=plus"`<br>`$_GET` = `{"c_d":"plus"}` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"c+d=plus"`<br>`$_GET` = `{"c_d":"plus"}` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"c+d=plus"`<br>`$_GET` = `{"c_d":"plus"}` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"c+d=plus"`<br>`$_GET` = `{"c_d":"plus"}` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"c+d=plus"`<br>`$_GET` = `{"c_d":"plus"}` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"c+d=plus"`<br>`$_GET` = `{"c_d":"plus"}` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"c+d=plus"`<br>`$_GET` = `{"c_d":"plus"}` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `$_GET` = `[]`<br>`payload raw_query` = `"c+d=plus"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `$_GET` = `[]`<br>`payload raw_query` = `"c+d=plus"` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_GET` = `[]`<br>`payload raw_query` = `"c+d=plus"` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_GET` = `[]`<br>`payload raw_query` = `"c+d=plus"` |

### Results for `query-collision`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"m.n=dot&m_n=underscore&m%20n=space&m%5Bn=open-bracket"`<br>`$_GET` = `{"m_n":"open-bracket"}` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"m.n=dot&m_n=underscore&m%20n=space&m%5Bn=open-bracket"`<br>`$_GET` = `{"m_n":"open-bracket"}` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"m.n=dot&m_n=underscore&m%20n=space&m%5Bn=open-bracket"`<br>`$_GET` = `{"m_n":"open-bracket"}` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"m.n=dot&m_n=underscore&m%20n=space&m%5Bn=open-bracket"`<br>`$_GET` = `{"m_n":"open-bracket"}` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"m.n=dot&m_n=underscore&m%20n=space&m%5Bn=open-bracket"`<br>`$_GET` = `{"m_n":"open-bracket"}` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"m.n=dot&m_n=underscore&m%20n=space&m%5Bn=open-bracket"`<br>`$_GET` = `{"m_n":"open-bracket"}` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"m.n=dot&m_n=underscore&m%20n=space&m%5Bn=open-bracket"`<br>`$_GET` = `{"m_n":"open-bracket"}` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"m.n=dot&m_n=underscore&m%20n=space&m%5Bn=open-bracket"`<br>`$_GET` = `{"m_n":"open-bracket"}` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"m.n=dot&m_n=underscore&m%20n=space&m%5Bn=open-bracket"`<br>`$_GET` = `{"m_n":"open-bracket"}` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"m.n=dot&m_n=underscore&m%20n=space&m%5Bn=open-bracket"`<br>`$_GET` = `{"m_n":"open-bracket"}` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"m.n=dot&m_n=underscore&m%20n=space&m%5Bn=open-bracket"`<br>`$_GET` = `{"m_n":"open-bracket"}` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"m.n=dot&m_n=underscore&m%20n=space&m%5Bn=open-bracket"`<br>`$_GET` = `{"m_n":"open-bracket"}` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"m.n=dot&m_n=underscore&m%20n=space&m%5Bn=open-bracket"`<br>`$_GET` = `{"m_n":"open-bracket"}` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"m.n=dot&m_n=underscore&m%20n=space&m%5Bn=open-bracket"`<br>`$_GET` = `{"m_n":"open-bracket"}` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `$_GET` = `[]`<br>`payload raw_query` = `"m.n=dot&m_n=underscore&m%20n=space&m%5Bn=open-bracket"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `$_GET` = `[]`<br>`payload raw_query` = `"m.n=dot&m_n=underscore&m%20n=space&m%5Bn=open-bracket"` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_GET` = `[]`<br>`payload raw_query` = `"m.n=dot&m_n=underscore&m%20n=space&m%5Bn=open-bracket"` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_GET` = `[]`<br>`payload raw_query` = `"m.n=dot&m_n=underscore&m%20n=space&m%5Bn=open-bracket"` |

### Results for `query-none`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `""`<br>`$_GET` = `[]` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `""`<br>`$_GET` = `[]` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `""`<br>`$_GET` = `[]` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `""`<br>`$_GET` = `[]` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `""`<br>`$_GET` = `[]` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `""`<br>`$_GET` = `[]` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `""`<br>`$_GET` = `[]` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `""`<br>`$_GET` = `[]` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `""`<br>`$_GET` = `[]` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `""`<br>`$_GET` = `[]` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_GET` = `[]` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_GET` = `[]` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_GET` = `[]` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_GET` = `[]` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `$_GET` = `[]`<br>`payload raw_query` = `""` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `$_GET` = `[]`<br>`payload raw_query` = `""` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_GET` = `[]`<br>`payload raw_query` = `""` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_GET` = `[]`<br>`payload raw_query` = `""` |

### Results for `form-names`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}`<br>`php://input` = `"a.b=dot&c%20d=space&%20e=leading-space&f%5Bg=open-bracket&h%5Bi.j%5D=dot-in-brackets"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}`<br>`php://input` = `"a.b=dot&c%20d=space&%20e=leading-space&f%5Bg=open-bracket&h%5Bi.j%5D=dot-in-brackets"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}`<br>`php://input` = `"a.b=dot&c%20d=space&%20e=leading-space&f%5Bg=open-bracket&h%5Bi.j%5D=dot-in-brackets"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}`<br>`php://input` = `"a.b=dot&c%20d=space&%20e=leading-space&f%5Bg=open-bracket&h%5Bi.j%5D=dot-in-brackets"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}`<br>`php://input` = `"a.b=dot&c%20d=space&%20e=leading-space&f%5Bg=open-bracket&h%5Bi.j%5D=dot-in-brackets"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}`<br>`php://input` = `"a.b=dot&c%20d=space&%20e=leading-space&f%5Bg=open-bracket&h%5Bi.j%5D=dot-in-brackets"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}`<br>`php://input` = `"a.b=dot&c%20d=space&%20e=leading-space&f%5Bg=open-bracket&h%5Bi.j%5D=dot-in-brackets"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}`<br>`php://input` = `"a.b=dot&c%20d=space&%20e=leading-space&f%5Bg=open-bracket&h%5Bi.j%5D=dot-in-brackets"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}`<br>`php://input` = `"a.b=dot&c%20d=space&%20e=leading-space&f%5Bg=open-bracket&h%5Bi.j%5D=dot-in-brackets"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}`<br>`php://input` = `"a.b=dot&c%20d=space&%20e=leading-space&f%5Bg=open-bracket&h%5Bi.j%5D=dot-in-brackets"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}`<br>`php://input` = `"a.b=dot&c%20d=space&%20e=leading-space&f%5Bg=open-bracket&h%5Bi.j%5D=dot-in-brackets"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}`<br>`php://input` = `"a.b=dot&c%20d=space&%20e=leading-space&f%5Bg=open-bracket&h%5Bi.j%5D=dot-in-brackets"` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`php://input` = `"a.b=dot&c%20d=space&%20e=leading-space&f%5Bg=open-bracket&h%5Bi.j%5D=dot-in-brackets"` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`php://input` = `"a.b=dot&c%20d=space&%20e=leading-space&f%5Bg=open-bracket&h%5Bi.j%5D=dot-in-brackets"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`payload parsed` = `true`<br>`payload body` = `"{\"a.b\":\"dot\",\"cd\":\"space\",\"e\":\"leading-space\",\"f\":{\"g\":\"open-bracket\"},\"h\":{\"i.j\":\"dot-in-brackets\"}}"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`payload parsed` = `true`<br>`payload body` = `"{\"a.b\":\"dot\",\"cd\":\"space\",\"e\":\"leading-space\",\"f\":{\"g\":\"open-bracket\"},\"h\":{\"i.j\":\"dot-in-brackets\"}}"` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`payload parsed` = `false`<br>`payload body` = `"a.b=dot&c%20d=space&%20e=leading-space&f%5Bg=open-bracket&h%5Bi.j%5D=dot-in-brackets"` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`payload parsed` = `false`<br>`payload body` = `"a.b=dot&c%20d=space&%20e=leading-space&f%5Bg=open-bracket&h%5Bi.j%5D=dot-in-brackets"` |

### Results for `form-collision`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m_n":"open-bracket"}`<br>`php://input` = `"m.n=dot&m_n=underscore&m%20n=space&m%5Bn=open-bracket"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m_n":"open-bracket"}`<br>`php://input` = `"m.n=dot&m_n=underscore&m%20n=space&m%5Bn=open-bracket"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m_n":"open-bracket"}`<br>`php://input` = `"m.n=dot&m_n=underscore&m%20n=space&m%5Bn=open-bracket"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m_n":"open-bracket"}`<br>`php://input` = `"m.n=dot&m_n=underscore&m%20n=space&m%5Bn=open-bracket"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m_n":"open-bracket"}`<br>`php://input` = `"m.n=dot&m_n=underscore&m%20n=space&m%5Bn=open-bracket"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m_n":"open-bracket"}`<br>`php://input` = `"m.n=dot&m_n=underscore&m%20n=space&m%5Bn=open-bracket"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m_n":"open-bracket"}`<br>`php://input` = `"m.n=dot&m_n=underscore&m%20n=space&m%5Bn=open-bracket"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m_n":"open-bracket"}`<br>`php://input` = `"m.n=dot&m_n=underscore&m%20n=space&m%5Bn=open-bracket"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m_n":"open-bracket"}`<br>`php://input` = `"m.n=dot&m_n=underscore&m%20n=space&m%5Bn=open-bracket"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m_n":"open-bracket"}`<br>`php://input` = `"m.n=dot&m_n=underscore&m%20n=space&m%5Bn=open-bracket"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m_n":"open-bracket"}`<br>`php://input` = `"m.n=dot&m_n=underscore&m%20n=space&m%5Bn=open-bracket"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m_n":"open-bracket"}`<br>`php://input` = `"m.n=dot&m_n=underscore&m%20n=space&m%5Bn=open-bracket"` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`php://input` = `"m.n=dot&m_n=underscore&m%20n=space&m%5Bn=open-bracket"` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`php://input` = `"m.n=dot&m_n=underscore&m%20n=space&m%5Bn=open-bracket"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`payload parsed` = `true`<br>`payload body` = `"{\"m\":{\"n\":\"open-bracket\"},\"m.n\":\"dot\",\"m_n\":\"underscore\",\"mn\":\"space\"}"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`payload parsed` = `true`<br>`payload body` = `"{\"m\":{\"n\":\"open-bracket\"},\"m.n\":\"dot\",\"m_n\":\"underscore\",\"mn\":\"space\"}"` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`payload parsed` = `false`<br>`payload body` = `"m.n=dot&m_n=underscore&m%20n=space&m%5Bn=open-bracket"` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`payload parsed` = `false`<br>`payload body` = `"m.n=dot&m_n=underscore&m%20n=space&m%5Bn=open-bracket"` |

### Results for `multipart-names`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}`<br>`php://input` = `""` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}`<br>`php://input` = `""` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}`<br>`php://input` = `""` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}`<br>`php://input` = `""` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}`<br>`php://input` = `""` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}`<br>`php://input` = `""` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}`<br>`php://input` = `""` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}`<br>`php://input` = `""` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}`<br>`php://input` = `""` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}`<br>`php://input` = `""` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}`<br>`php://input` = `""` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}`<br>`php://input` = `""` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"a.b\"\r\n\r\ndot\r\n--research\r\nContent-Disposition: form-data; name=\"c d\"\r\n\r\nspace\r\n--research\r\nContent-Disposition: form-data; name=\" e\"\r\n\r\nleading-space\r\n--research\r\nContent-Disposition: form-data; name=\"f[g\"\r\n\r\nopen-bracket\r\n--research\r\nContent-Disposition: form-data; name=\"h[i.j]\"\r\n\r\ndot-in-brackets\r\n--research--\r\n"` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"a.b\"\r\n\r\ndot\r\n--research\r\nContent-Disposition: form-data; name=\"c d\"\r\n\r\nspace\r\n--research\r\nContent-Disposition: form-data; name=\" e\"\r\n\r\nleading-space\r\n--research\r\nContent-Disposition: form-data; name=\"f[g\"\r\n\r\nopen-bracket\r\n--research\r\nContent-Disposition: form-data; name=\"h[i.j]\"\r\n\r\ndot-in-brackets\r\n--research--\r\n"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`payload parsed` = `true`<br>`payload body` = `"{\"a.b\":\"dot\",\"cd\":\"space\",\"e\":\"leading-space\",\"f\":{\"g\":\"open-bracket\"},\"h\":{\"i.j\":\"dot-in-brackets\"}}"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`payload parsed` = `true`<br>`payload body` = `"{\"a.b\":\"dot\",\"cd\":\"space\",\"e\":\"leading-space\",\"f\":{\"g\":\"open-bracket\"},\"h\":{\"i.j\":\"dot-in-brackets\"}}"` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`payload parsed` = `false`<br>`payload body` = `"--research\r\nContent-Disposition: form-data; name=\"a.b\"\r\n\r\ndot\r\n--research\r\nContent-Disposition: form-data; name=\"c d\"\r\n\r\nspace\r\n--research\r\nContent-Disposition: form-data; name=\" e\"\r\n\r\nleading-space\r\n--research\r\nContent-Disposition: form-data; name=\"f[g\"\r\n\r\nopen-bracket\r\n--research\r\nContent-Disposition: form-data; name=\"h[i.j]\"\r\n\r\ndot-in-brackets\r\n--research--\r\n"` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`payload parsed` = `false`<br>`payload body` = `"--research\r\nContent-Disposition: form-data; name=\"a.b\"\r\n\r\ndot\r\n--research\r\nContent-Disposition: form-data; name=\"c d\"\r\n\r\nspace\r\n--research\r\nContent-Disposition: form-data; name=\" e\"\r\n\r\nleading-space\r\n--research\r\nContent-Disposition: form-data; name=\"f[g\"\r\n\r\nopen-bracket\r\n--research\r\nContent-Disposition: form-data; name=\"h[i.j]\"\r\n\r\ndot-in-brackets\r\n--research--\r\n"` |

### Results for `multipart-collision`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m_n":"open-bracket"}`<br>`php://input` = `""` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m_n":"open-bracket"}`<br>`php://input` = `""` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m_n":"open-bracket"}`<br>`php://input` = `""` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m_n":"open-bracket"}`<br>`php://input` = `""` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m_n":"open-bracket"}`<br>`php://input` = `""` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m_n":"open-bracket"}`<br>`php://input` = `""` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m_n":"open-bracket"}`<br>`php://input` = `""` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m_n":"open-bracket"}`<br>`php://input` = `""` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m_n":"open-bracket"}`<br>`php://input` = `""` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m_n":"open-bracket"}`<br>`php://input` = `""` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m_n":"open-bracket"}`<br>`php://input` = `""` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m_n":"open-bracket"}`<br>`php://input` = `""` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"m.n\"\r\n\r\ndot\r\n--research\r\nContent-Disposition: form-data; name=\"m_n\"\r\n\r\nunderscore\r\n--research\r\nContent-Disposition: form-data; name=\"m n\"\r\n\r\nspace\r\n--research\r\nContent-Disposition: form-data; name=\"m[n\"\r\n\r\nopen-bracket\r\n--research--\r\n"` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"m.n\"\r\n\r\ndot\r\n--research\r\nContent-Disposition: form-data; name=\"m_n\"\r\n\r\nunderscore\r\n--research\r\nContent-Disposition: form-data; name=\"m n\"\r\n\r\nspace\r\n--research\r\nContent-Disposition: form-data; name=\"m[n\"\r\n\r\nopen-bracket\r\n--research--\r\n"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`payload parsed` = `true`<br>`payload body` = `"{\"m\":{\"n\":\"open-bracket\"},\"m.n\":\"dot\",\"m_n\":\"underscore\",\"mn\":\"space\"}"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`payload parsed` = `true`<br>`payload body` = `"{\"m\":{\"n\":\"open-bracket\"},\"m.n\":\"dot\",\"m_n\":\"underscore\",\"mn\":\"space\"}"` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`payload parsed` = `false`<br>`payload body` = `"--research\r\nContent-Disposition: form-data; name=\"m.n\"\r\n\r\ndot\r\n--research\r\nContent-Disposition: form-data; name=\"m_n\"\r\n\r\nunderscore\r\n--research\r\nContent-Disposition: form-data; name=\"m n\"\r\n\r\nspace\r\n--research\r\nContent-Disposition: form-data; name=\"m[n\"\r\n\r\nopen-bracket\r\n--research--\r\n"` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`payload parsed` = `false`<br>`payload body` = `"--research\r\nContent-Disposition: form-data; name=\"m.n\"\r\n\r\ndot\r\n--research\r\nContent-Disposition: form-data; name=\"m_n\"\r\n\r\nunderscore\r\n--research\r\nContent-Disposition: form-data; name=\"m n\"\r\n\r\nspace\r\n--research\r\nContent-Disposition: form-data; name=\"m[n\"\r\n\r\nopen-bracket\r\n--research--\r\n"` |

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
| `frankenphp-worker-8.5` | 1384, 1385, 1386, 1387, 1388, 1389, 1390, 1391, 1392 | nothing |
| `frankenphp-worker-8.6` | 1384, 1385, 1386, 1387, 1388, 1389, 1390, 1391, 1392 | nothing |
| `nginx-fpm-8.5` | no worker script | `getallheaders()['Content-Length']` = `""`<br>`getallheaders()['Content-Type']` = `""` |
| `nginx-fpm-8.6` | no worker script | `getallheaders()['Content-Length']` = `""`<br>`getallheaders()['Content-Type']` = `""` |
| `php-builtin-8.5` | no worker script | nothing |
| `php-builtin-8.6` | no worker script | nothing |
| `php-builtin-raw-body-8.5` | no worker script | nothing |
| `php-builtin-raw-body-8.6` | no worker script | nothing |
| `roadrunner-8.5` | 904, 905, 906, 907, 908, 909, 910, 911, 912 | nothing |
| `roadrunner-8.6` | 904, 905, 906, 907, 908, 909, 910, 911, 912 | nothing |
| `roadrunner-raw-body-8.5` | 12, 13, 14, 15, 16, 17, 18, 19, 20 | nothing |
| `roadrunner-raw-body-8.6` | 12, 13, 14, 15, 16, 17, 18, 19, 20 | nothing |

<!-- /results -->

## What the results show

PHP 8.5 and PHP 8.6 gave the same results on every server.

**The six servers that fill the superglobals.** At their defaults, the built-in server, nginx with PHP-FPM, both
Apache setups and both FrankenPHP modes reported the same `$_GET`, `$_POST` and `php://input` as each other for
every request. They differed on `$_SERVER['QUERY_STRING']` when a request had no query string, which the
`query-none` request shows. The built-in server did not set it, and the other five set it to an empty string.
The rest of this section calls these six, at their defaults, the six servers.

**Names in `$_GET` and `$_POST`.** On the six servers a dot, a space and an opening bracket that is never closed
each became an underscore. `a.b` arrived as `a_b`, `c d` as `c_d`, and `f[g` as `f_g`. A space written as `+` in
a query string also became an underscore. A leading space was dropped, so ` e` arrived as `e`. A dot inside
brackets was kept, so `h[i.j]` arrived as an array `h` with the key `i.j`. The query string, the URL-encoded
form body and the multipart form body all gave the same names.

**Colliding names.** On the six servers `m.n`, `m_n`, `m n` and `m[n` arrived as one entry, `m_n`. It held the
value of the name sent last. The other three values are not in `$_GET` or `$_POST`.

**The names as sent.** On the six servers `$_SERVER['QUERY_STRING']` held the query string as sent, and
`php://input` held the URL-encoded form body as sent. For the multipart form body `php://input` was empty, and
nothing that the probe reported holds the names as sent.

**RoadRunner at its defaults.** RoadRunner handed PHP the query string as sent, in `raw_query`, and did not
parse it. It parsed both kinds of form body itself. `parsed` was true, and the body PHP was handed was JSON, not
the body as sent. In that JSON a dot was kept, so `a.b` arrived as `a.b`. A space was removed, so `c d` arrived
as `cd`. A leading space was dropped. An opening bracket that is never closed started a nested value, so `f[g`
arrived as `g` inside `f`. A dot inside brackets was kept. The four colliding names arrived as four entries,
`m.n`, `m_n`, `mn`, and `n` inside `m`. Nothing that the probe reported holds the form body as sent.

**With the body left unparsed.** With `enable_post_data_reading` off, the built-in server reported an empty
`$_POST` for all four form requests. `php://input` held each body as sent, the multipart bodies included. Its
`$_GET` and `QUERY_STRING` were the same as with the setting on. With `http.raw_body` on, RoadRunner reported
`parsed` as false and handed PHP each form body as sent, the multipart bodies included. Its `raw_query` was the
same as with the setting off.

**Carried over or added.** No worker reported query or form values on a request that carried none. On nginx with
PHP-FPM, `getallheaders()` reported `Content-Type` and `Content-Length` with empty values on the requests that
sent neither.

**For the decision.** At their defaults, on the six servers, `$_GET` and `$_POST` do not hold a name as sent
when it contains a dot, a space or an unclosed bracket, and names that differ only in those characters cannot be
told apart there. On those servers the names as sent can be read from `QUERY_STRING` and, for a URL-encoded form
body, from `php://input`. For a multipart form body they cannot be read from anything that the probe reports. On
RoadRunner at its defaults the query names as sent can be read from `raw_query`, and the form names as sent
cannot be read from anything that the probe reports. RoadRunner renames form fields by different rules from
PHP's. `a.b` stays `a.b` where PHP gives `a_b`, and `c d` becomes `cd` where PHP gives `c_d`.

With `enable_post_data_reading` off on the built-in server, and with `http.raw_body` on in RoadRunner, every
form body reached PHP as sent and unparsed, so the form names as sent can be read there. `$_POST` was then empty
on the built-in server. The other five servers were not run with `enable_post_data_reading` off.
