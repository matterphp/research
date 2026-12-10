# form-body-methods

## The question

Which request methods have their form body parsed before PHP code runs on each server, and when can the body as
sent still be read?

## Why it matters

The `matter/http` component has to read a form body that arrives with any method. The `parameter-names` case
found that `php://input` is empty for a multipart body sent with `POST`, on the six servers that fill the
superglobals, at their defaults. The answer shows whether that holds for other methods, and what has to change
for the body as sent to reach PHP.

## Method

`test.php` writes each request below to a TCP socket on every server. Every line shown ends with CRLF, and a
blank line follows the last header. A body, where there is one, follows the blank line. Each line of a multipart
body also ends with CRLF. [test.php](test.php) defines the requests, and the list below is generated from it.

Two bodies are each sent with `POST`, `PUT`, `PATCH` and `DELETE`. One is a URL-encoded form body with one
field. The other is a multipart form body with the same field and one file.

For each request, the results list `$_POST` and `$_FILES` in full, the body from `php://input`, and the method
PHP was handed. For RoadRunner they list the `method`, `parsed` and `uploads` fields and the body of its
payload. The `parsed` field says whether RoadRunner parsed the body.

This case runs every server twice, once on its defaults and once with one setting changed. The targets whose
names contain `raw-body` have the setting changed. For the six servers that fill the superglobals, the setting
is PHP's `enable_post_data_reading`, turned off. For RoadRunner it is `http.raw_body`, turned on.

<!-- requests -->

### `baseline`

A well-formed request, sent first. The PHP version and SAPI in the servers table are read from its report.

```http
GET /form-body-methods/probe.php HTTP/1.1
Host: research.test
X-Baseline: 1
Connection: close

```

### `post-urlencoded`

A URL-encoded form body with one field, sent with `POST`.

```http
POST /form-body-methods/probe.php HTTP/1.1
Host: research.test
Content-Type: application/x-www-form-urlencoded
Content-Length: 11
Connection: close

field=value
```

### `put-urlencoded`

A URL-encoded form body with one field, sent with `PUT`.

```http
PUT /form-body-methods/probe.php HTTP/1.1
Host: research.test
Content-Type: application/x-www-form-urlencoded
Content-Length: 11
Connection: close

field=value
```

### `patch-urlencoded`

A URL-encoded form body with one field, sent with `PATCH`.

```http
PATCH /form-body-methods/probe.php HTTP/1.1
Host: research.test
Content-Type: application/x-www-form-urlencoded
Content-Length: 11
Connection: close

field=value
```

### `delete-urlencoded`

A URL-encoded form body with one field, sent with `DELETE`.

```http
DELETE /form-body-methods/probe.php HTTP/1.1
Host: research.test
Content-Type: application/x-www-form-urlencoded
Content-Length: 11
Connection: close

field=value
```

### `post-multipart`

A multipart form body with one field and one file, sent with `POST`.

```http
POST /form-body-methods/probe.php HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 203
Connection: close

--research
Content-Disposition: form-data; name="field"

value
--research
Content-Disposition: form-data; name="upload"; filename="note.txt"
Content-Type: text/plain

file content
--research--
```

### `put-multipart`

A multipart form body with one field and one file, sent with `PUT`.

```http
PUT /form-body-methods/probe.php HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 203
Connection: close

--research
Content-Disposition: form-data; name="field"

value
--research
Content-Disposition: form-data; name="upload"; filename="note.txt"
Content-Type: text/plain

file content
--research--
```

### `patch-multipart`

A multipart form body with one field and one file, sent with `PATCH`.

```http
PATCH /form-body-methods/probe.php HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 203
Connection: close

--research
Content-Disposition: form-data; name="field"

value
--research
Content-Disposition: form-data; name="upload"; filename="note.txt"
Content-Type: text/plain

file content
--research--
```

### `delete-multipart`

A multipart form body with one field and one file, sent with `DELETE`.

```http
DELETE /form-body-methods/probe.php HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 203
Connection: close

--research
Content-Disposition: form-data; name="field"

value
--research
Content-Disposition: form-data; name="upload"; filename="note.txt"
Content-Type: text/plain

file content
--research--
```

<!-- /requests -->

## Results

<!-- results -->

Run on 2026-12-07 22:17 UTC with `php form-body-methods/test.php`. Every report is in [results.json](results.json) in full.

### Servers

| Service | Server | Server version | PHP | SAPI | `getallheaders()` and `apache_request_headers()` |
| --- | --- | --- | --- | --- | --- |
| `apache-fpm-8.5` | Apache with PHP-FPM | `Server version: Apache/2.4.71 (Unix)` | 8.5.13 | `fpm-fcgi` | same entries, same order, in every report |
| `apache-fpm-8.6` | Apache with PHP-FPM | `Server version: Apache/2.4.71 (Unix)` | 8.6.0 | `fpm-fcgi` | same entries, same order, in every report |
| `apache-fpm-raw-body-8.5` | Apache with PHP-FPM, `enable_post_data_reading` off | `Server version: Apache/2.4.71 (Unix)` | 8.5.13 | `fpm-fcgi` | same entries, same order, in every report |
| `apache-fpm-raw-body-8.6` | Apache with PHP-FPM, `enable_post_data_reading` off | `Server version: Apache/2.4.71 (Unix)` | 8.6.0 | `fpm-fcgi` | same entries, same order, in every report |
| `apache-mod-php-8.5` | Apache with mod_php | `Server version: Apache/2.4.71 (Debian)` | 8.5.13 | `apache2handler` | same entries, same order, in every report |
| `apache-mod-php-8.6` | Apache with mod_php | `Server version: Apache/2.4.71 (Debian)` | 8.6.0 | `apache2handler` | same entries, same order, in every report |
| `apache-mod-php-raw-body-8.5` | Apache with mod_php, `enable_post_data_reading` off | `Server version: Apache/2.4.71 (Debian)` | 8.5.13 | `apache2handler` | same entries, same order, in every report |
| `apache-mod-php-raw-body-8.6` | Apache with mod_php, `enable_post_data_reading` off | `Server version: Apache/2.4.71 (Debian)` | 8.6.0 | `apache2handler` | same entries, same order, in every report |
| `frankenphp-classic-8.5` | FrankenPHP, classic mode | `FrankenPHP v1.14.1 PHP 8.5.13 Caddy v2.11.9 h1:bhZtcRKQOq0fuLvEgCdPYvUxXyGn9kzjG4lh2332DTE=` | 8.5.13 | `frankenphp` | same entries in every report, not always in the same order |
| `frankenphp-classic-8.6` | FrankenPHP, classic mode | `FrankenPHP v1.14.1 PHP 8.6.0 Caddy v2.11.9 h1:bhZtcRKQOq0fuLvEgCdPYvUxXyGn9kzjG4lh2332DTE=` | 8.6.0 | `frankenphp` | same entries in every report, not always in the same order |
| `frankenphp-classic-raw-body-8.5` | FrankenPHP, classic mode, `enable_post_data_reading` off | `FrankenPHP v1.14.1 PHP 8.5.13 Caddy v2.11.9 h1:bhZtcRKQOq0fuLvEgCdPYvUxXyGn9kzjG4lh2332DTE=` | 8.5.13 | `frankenphp` | same entries in every report, not always in the same order |
| `frankenphp-classic-raw-body-8.6` | FrankenPHP, classic mode, `enable_post_data_reading` off | `FrankenPHP v1.14.1 PHP 8.6.0 Caddy v2.11.9 h1:bhZtcRKQOq0fuLvEgCdPYvUxXyGn9kzjG4lh2332DTE=` | 8.6.0 | `frankenphp` | same entries in every report, not always in the same order |
| `frankenphp-worker-8.5` | FrankenPHP, worker mode | `FrankenPHP v1.14.1 PHP 8.5.13 Caddy v2.11.9 h1:bhZtcRKQOq0fuLvEgCdPYvUxXyGn9kzjG4lh2332DTE=` | 8.5.13 | `frankenphp` | same entries in every report, not always in the same order |
| `frankenphp-worker-8.6` | FrankenPHP, worker mode | `FrankenPHP v1.14.1 PHP 8.6.0 Caddy v2.11.9 h1:bhZtcRKQOq0fuLvEgCdPYvUxXyGn9kzjG4lh2332DTE=` | 8.6.0 | `frankenphp` | same entries in every report, not always in the same order |
| `frankenphp-worker-raw-body-8.5` | FrankenPHP, worker mode, `enable_post_data_reading` off | `FrankenPHP v1.14.1 PHP 8.5.13 Caddy v2.11.9 h1:bhZtcRKQOq0fuLvEgCdPYvUxXyGn9kzjG4lh2332DTE=` | 8.5.13 | `frankenphp` | same entries in every report, not always in the same order |
| `frankenphp-worker-raw-body-8.6` | FrankenPHP, worker mode, `enable_post_data_reading` off | `FrankenPHP v1.14.1 PHP 8.6.0 Caddy v2.11.9 h1:bhZtcRKQOq0fuLvEgCdPYvUxXyGn9kzjG4lh2332DTE=` | 8.6.0 | `frankenphp` | same entries in every report, not always in the same order |
| `nginx-fpm-8.5` | nginx with PHP-FPM | `nginx version: nginx/1.31.10` | 8.5.13 | `fpm-fcgi` | same entries, same order, in every report |
| `nginx-fpm-8.6` | nginx with PHP-FPM | `nginx version: nginx/1.31.10` | 8.6.0 | `fpm-fcgi` | same entries, same order, in every report |
| `nginx-fpm-raw-body-8.5` | nginx with PHP-FPM, `enable_post_data_reading` off | `nginx version: nginx/1.31.10` | 8.5.13 | `fpm-fcgi` | same entries, same order, in every report |
| `nginx-fpm-raw-body-8.6` | nginx with PHP-FPM, `enable_post_data_reading` off | `nginx version: nginx/1.31.10` | 8.6.0 | `fpm-fcgi` | same entries, same order, in every report |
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

| Request | `apache-fpm-8.5` | `apache-fpm-8.6` | `apache-fpm-raw-body-8.5` | `apache-fpm-raw-body-8.6` | `apache-mod-php-8.5` | `apache-mod-php-8.6` | `apache-mod-php-raw-body-8.5` | `apache-mod-php-raw-body-8.6` | `frankenphp-classic-8.5` | `frankenphp-classic-8.6` | `frankenphp-classic-raw-body-8.5` | `frankenphp-classic-raw-body-8.6` | `frankenphp-worker-8.5` | `frankenphp-worker-8.6` | `frankenphp-worker-raw-body-8.5` | `frankenphp-worker-raw-body-8.6` | `nginx-fpm-8.5` | `nginx-fpm-8.6` | `nginx-fpm-raw-body-8.5` | `nginx-fpm-raw-body-8.6` | `php-builtin-8.5` | `php-builtin-8.6` | `php-builtin-raw-body-8.5` | `php-builtin-raw-body-8.6` | `roadrunner-8.5` | `roadrunner-8.6` | `roadrunner-raw-body-8.5` | `roadrunner-raw-body-8.6` |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `baseline` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `post-urlencoded` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `put-urlencoded` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `patch-urlencoded` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `delete-urlencoded` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `post-multipart` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `put-multipart` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `patch-multipart` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `delete-multipart` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |

### Results for `baseline`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"` |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload header['X-Baseline']` = `["1"]` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload header['X-Baseline']` = `["1"]` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload header['X-Baseline']` = `["1"]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload header['X-Baseline']` = `["1"]` |

### Results for `post-urlencoded`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"POST"`<br>`$_POST` = `{"field":"value"}`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"POST"`<br>`$_POST` = `{"field":"value"}`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"POST"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"POST"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"POST"`<br>`$_POST` = `{"field":"value"}`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"POST"`<br>`$_POST` = `{"field":"value"}`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"POST"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"POST"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"POST"`<br>`$_POST` = `{"field":"value"}`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"POST"`<br>`$_POST` = `{"field":"value"}`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"POST"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"POST"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"POST"`<br>`$_POST` = `{"field":"value"}`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"POST"`<br>`$_POST` = `{"field":"value"}`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"POST"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"POST"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"POST"`<br>`$_POST` = `{"field":"value"}`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"POST"`<br>`$_POST` = `{"field":"value"}`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"POST"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"POST"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"POST"`<br>`$_POST` = `{"field":"value"}`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"POST"`<br>`$_POST` = `{"field":"value"}`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"POST"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"POST"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`$_FILES` = `[]`<br>`payload method` = `"POST"`<br>`payload parsed` = `true`<br>`payload uploads` = `""`<br>`payload body` = `"{\"field\":\"value\"}"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`$_FILES` = `[]`<br>`payload method` = `"POST"`<br>`payload parsed` = `true`<br>`payload uploads` = `""`<br>`payload body` = `"{\"field\":\"value\"}"` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`$_FILES` = `[]`<br>`payload method` = `"POST"`<br>`payload parsed` = `false`<br>`payload uploads` = `""`<br>`payload body` = `"field=value"` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`$_FILES` = `[]`<br>`payload method` = `"POST"`<br>`payload parsed` = `false`<br>`payload uploads` = `""`<br>`payload body` = `"field=value"` |

### Results for `put-urlencoded`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PUT"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PUT"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PUT"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PUT"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PUT"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PUT"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PUT"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PUT"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PUT"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PUT"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PUT"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PUT"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PUT"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PUT"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PUT"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PUT"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PUT"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PUT"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PUT"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PUT"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PUT"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PUT"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PUT"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PUT"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`$_FILES` = `[]`<br>`payload method` = `"PUT"`<br>`payload parsed` = `true`<br>`payload uploads` = `""`<br>`payload body` = `"{\"field\":\"value\"}"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`$_FILES` = `[]`<br>`payload method` = `"PUT"`<br>`payload parsed` = `true`<br>`payload uploads` = `""`<br>`payload body` = `"{\"field\":\"value\"}"` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`$_FILES` = `[]`<br>`payload method` = `"PUT"`<br>`payload parsed` = `false`<br>`payload uploads` = `""`<br>`payload body` = `"field=value"` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`$_FILES` = `[]`<br>`payload method` = `"PUT"`<br>`payload parsed` = `false`<br>`payload uploads` = `""`<br>`payload body` = `"field=value"` |

### Results for `patch-urlencoded`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PATCH"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PATCH"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PATCH"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PATCH"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PATCH"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PATCH"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PATCH"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PATCH"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PATCH"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PATCH"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PATCH"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PATCH"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PATCH"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PATCH"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PATCH"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PATCH"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PATCH"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PATCH"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PATCH"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PATCH"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PATCH"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PATCH"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PATCH"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PATCH"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`$_FILES` = `[]`<br>`payload method` = `"PATCH"`<br>`payload parsed` = `true`<br>`payload uploads` = `""`<br>`payload body` = `"{\"field\":\"value\"}"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`$_FILES` = `[]`<br>`payload method` = `"PATCH"`<br>`payload parsed` = `true`<br>`payload uploads` = `""`<br>`payload body` = `"{\"field\":\"value\"}"` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`$_FILES` = `[]`<br>`payload method` = `"PATCH"`<br>`payload parsed` = `false`<br>`payload uploads` = `""`<br>`payload body` = `"field=value"` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`$_FILES` = `[]`<br>`payload method` = `"PATCH"`<br>`payload parsed` = `false`<br>`payload uploads` = `""`<br>`payload body` = `"field=value"` |

### Results for `delete-urlencoded`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"DELETE"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"DELETE"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"DELETE"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"DELETE"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"DELETE"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"DELETE"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"DELETE"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"DELETE"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"DELETE"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"DELETE"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"DELETE"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"DELETE"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"DELETE"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"DELETE"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"DELETE"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"DELETE"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"DELETE"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"DELETE"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"DELETE"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"DELETE"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"DELETE"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"DELETE"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"DELETE"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"DELETE"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"field=value"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`$_FILES` = `[]`<br>`payload method` = `"DELETE"`<br>`payload parsed` = `true`<br>`payload uploads` = `""`<br>`payload body` = `""` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`$_FILES` = `[]`<br>`payload method` = `"DELETE"`<br>`payload parsed` = `true`<br>`payload uploads` = `""`<br>`payload body` = `""` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`$_FILES` = `[]`<br>`payload method` = `"DELETE"`<br>`payload parsed` = `false`<br>`payload uploads` = `""`<br>`payload body` = `"field=value"` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`$_FILES` = `[]`<br>`payload method` = `"DELETE"`<br>`payload parsed` = `false`<br>`payload uploads` = `""`<br>`payload body` = `"field=value"` |

### Results for `post-multipart`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"POST"`<br>`$_POST` = `{"field":"value"}`<br>`$_FILES` = `{"upload":{"name":"note.txt","full_path":"note.txt","type":"text/plain","tmp_name":"/tmp/php13tl9hque0ig5WPdq5v","error":0,"size":12}}`<br>`php://input` = `""` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"POST"`<br>`$_POST` = `{"field":"value"}`<br>`$_FILES` = `{"upload":{"name":"note.txt","full_path":"note.txt","type":"text/plain","tmp_name":"/tmp/phphm804ntjflkm53UVyqV","error":0,"size":12}}`<br>`php://input` = `""` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"POST"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"POST"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"POST"`<br>`$_POST` = `{"field":"value"}`<br>`$_FILES` = `{"upload":{"name":"note.txt","full_path":"note.txt","type":"text/plain","tmp_name":"/tmp/php267hktpeijgj5Cwday8","error":0,"size":12}}`<br>`php://input` = `""` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"POST"`<br>`$_POST` = `{"field":"value"}`<br>`$_FILES` = `{"upload":{"name":"note.txt","full_path":"note.txt","type":"text/plain","tmp_name":"/tmp/phpemvmv5gme4che1apXgO","error":0,"size":12}}`<br>`php://input` = `""` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"POST"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"POST"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"POST"`<br>`$_POST` = `{"field":"value"}`<br>`$_FILES` = `{"upload":{"name":"note.txt","full_path":"note.txt","type":"text/plain","tmp_name":"/tmp/phpuj0bg3sclqbfb1ioM93","error":0,"size":12}}`<br>`php://input` = `""` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"POST"`<br>`$_POST` = `{"field":"value"}`<br>`$_FILES` = `{"upload":{"name":"note.txt","full_path":"note.txt","type":"text/plain","tmp_name":"/tmp/phpv73da1tiu4umaoVbLug","error":0,"size":12}}`<br>`php://input` = `""` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"POST"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"POST"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"POST"`<br>`$_POST` = `{"field":"value"}`<br>`$_FILES` = `{"upload":{"name":"note.txt","full_path":"note.txt","type":"text/plain","tmp_name":"/tmp/phptil4v3ofc8ic1xxMduT","error":0,"size":12}}`<br>`php://input` = `""` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"POST"`<br>`$_POST` = `{"field":"value"}`<br>`$_FILES` = `{"upload":{"name":"note.txt","full_path":"note.txt","type":"text/plain","tmp_name":"/tmp/phpfkbogfoimgfb3WDkMTj","error":0,"size":12}}`<br>`php://input` = `""` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"POST"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"POST"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"POST"`<br>`$_POST` = `{"field":"value"}`<br>`$_FILES` = `{"upload":{"name":"note.txt","full_path":"note.txt","type":"text/plain","tmp_name":"/tmp/phpmot0snid5m2p73ZQsfj","error":0,"size":12}}`<br>`php://input` = `""` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"POST"`<br>`$_POST` = `{"field":"value"}`<br>`$_FILES` = `{"upload":{"name":"note.txt","full_path":"note.txt","type":"text/plain","tmp_name":"/tmp/phphtfpvlrfkmaucudRvPl","error":0,"size":12}}`<br>`php://input` = `""` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"POST"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"POST"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"POST"`<br>`$_POST` = `{"field":"value"}`<br>`$_FILES` = `{"upload":{"name":"note.txt","full_path":"note.txt","type":"text/plain","tmp_name":"/tmp/phpjlg4n48bum7adia5WqS","error":0,"size":12}}`<br>`php://input` = `""` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"POST"`<br>`$_POST` = `{"field":"value"}`<br>`$_FILES` = `{"upload":{"name":"note.txt","full_path":"note.txt","type":"text/plain","tmp_name":"/tmp/phpuqfq2o5b2c04ePhO1e2","error":0,"size":12}}`<br>`php://input` = `""` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"POST"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"POST"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`$_FILES` = `[]`<br>`payload method` = `"POST"`<br>`payload parsed` = `true`<br>`payload uploads` = `"{\"upload\":{\"name\":\"note.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload2569409690\"}}"`<br>`payload body` = `"{\"field\":\"value\"}"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`$_FILES` = `[]`<br>`payload method` = `"POST"`<br>`payload parsed` = `true`<br>`payload uploads` = `"{\"upload\":{\"name\":\"note.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload2279402320\"}}"`<br>`payload body` = `"{\"field\":\"value\"}"` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`$_FILES` = `[]`<br>`payload method` = `"POST"`<br>`payload parsed` = `false`<br>`payload uploads` = `""`<br>`payload body` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`$_FILES` = `[]`<br>`payload method` = `"POST"`<br>`payload parsed` = `false`<br>`payload uploads` = `""`<br>`payload body` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |

### Results for `put-multipart`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PUT"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PUT"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PUT"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PUT"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PUT"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PUT"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PUT"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PUT"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PUT"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PUT"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PUT"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PUT"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PUT"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PUT"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PUT"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PUT"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PUT"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PUT"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PUT"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PUT"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PUT"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PUT"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PUT"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PUT"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`$_FILES` = `[]`<br>`payload method` = `"PUT"`<br>`payload parsed` = `true`<br>`payload uploads` = `"{\"upload\":{\"name\":\"note.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload2260428979\"}}"`<br>`payload body` = `"{\"field\":\"value\"}"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`$_FILES` = `[]`<br>`payload method` = `"PUT"`<br>`payload parsed` = `true`<br>`payload uploads` = `"{\"upload\":{\"name\":\"note.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload915892141\"}}"`<br>`payload body` = `"{\"field\":\"value\"}"` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`$_FILES` = `[]`<br>`payload method` = `"PUT"`<br>`payload parsed` = `false`<br>`payload uploads` = `""`<br>`payload body` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`$_FILES` = `[]`<br>`payload method` = `"PUT"`<br>`payload parsed` = `false`<br>`payload uploads` = `""`<br>`payload body` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |

### Results for `patch-multipart`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PATCH"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PATCH"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PATCH"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PATCH"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PATCH"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PATCH"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PATCH"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PATCH"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PATCH"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PATCH"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PATCH"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PATCH"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PATCH"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PATCH"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PATCH"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PATCH"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PATCH"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PATCH"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PATCH"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PATCH"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PATCH"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PATCH"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PATCH"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"PATCH"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`$_FILES` = `[]`<br>`payload method` = `"PATCH"`<br>`payload parsed` = `true`<br>`payload uploads` = `"{\"upload\":{\"name\":\"note.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload997858617\"}}"`<br>`payload body` = `"{\"field\":\"value\"}"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`$_FILES` = `[]`<br>`payload method` = `"PATCH"`<br>`payload parsed` = `true`<br>`payload uploads` = `"{\"upload\":{\"name\":\"note.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload181924664\"}}"`<br>`payload body` = `"{\"field\":\"value\"}"` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`$_FILES` = `[]`<br>`payload method` = `"PATCH"`<br>`payload parsed` = `false`<br>`payload uploads` = `""`<br>`payload body` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`$_FILES` = `[]`<br>`payload method` = `"PATCH"`<br>`payload parsed` = `false`<br>`payload uploads` = `""`<br>`payload body` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |

### Results for `delete-multipart`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"DELETE"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"DELETE"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"DELETE"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"DELETE"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"DELETE"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"DELETE"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"DELETE"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"DELETE"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"DELETE"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"DELETE"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"DELETE"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"DELETE"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"DELETE"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"DELETE"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"DELETE"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"DELETE"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"DELETE"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"DELETE"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"DELETE"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"DELETE"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"DELETE"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"DELETE"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"DELETE"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REQUEST_METHOD']` = `"DELETE"`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`php://input` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`$_FILES` = `[]`<br>`payload method` = `"DELETE"`<br>`payload parsed` = `true`<br>`payload uploads` = `"{\"upload\":{\"name\":\"note.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload3890165189\"}}"`<br>`payload body` = `"{\"field\":\"value\"}"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`$_FILES` = `[]`<br>`payload method` = `"DELETE"`<br>`payload parsed` = `true`<br>`payload uploads` = `"{\"upload\":{\"name\":\"note.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload4254997192\"}}"`<br>`payload body` = `"{\"field\":\"value\"}"` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`$_FILES` = `[]`<br>`payload method` = `"DELETE"`<br>`payload parsed` = `false`<br>`payload uploads` = `""`<br>`payload body` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`$_FILES` = `[]`<br>`payload method` = `"DELETE"`<br>`payload parsed` = `false`<br>`payload uploads` = `""`<br>`payload body` = `"--research\r\nContent-Disposition: form-data; name=\"field\"\r\n\r\nvalue\r\n--research\r\nContent-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\nContent-Type: text/plain\r\n\r\nfile content\r\n--research--\r\n"` |

### Carried over or added

The second column is the worker script's own count of requests handled, for each request of this case in order. The third column lists every header PHP reported under a name the request did not contain, every body reported for a request sent without one, and any query, form, file or cookie values reported for a request that carried none. For headers, names are compared and values are not.

| Service | Worker request numbers | Reported but not sent |
| --- | --- | --- |
| `apache-fpm-8.5` | no worker script | nothing |
| `apache-fpm-8.6` | no worker script | nothing |
| `apache-fpm-raw-body-8.5` | no worker script | nothing |
| `apache-fpm-raw-body-8.6` | no worker script | nothing |
| `apache-mod-php-8.5` | no worker script | nothing |
| `apache-mod-php-8.6` | no worker script | nothing |
| `apache-mod-php-raw-body-8.5` | no worker script | nothing |
| `apache-mod-php-raw-body-8.6` | no worker script | nothing |
| `frankenphp-classic-8.5` | no worker script | nothing |
| `frankenphp-classic-8.6` | no worker script | nothing |
| `frankenphp-classic-raw-body-8.5` | no worker script | nothing |
| `frankenphp-classic-raw-body-8.6` | no worker script | nothing |
| `frankenphp-worker-8.5` | 1458, 1459, 1460, 1461, 1462, 1463, 1464, 1465, 1466 | nothing |
| `frankenphp-worker-8.6` | 1458, 1459, 1460, 1461, 1462, 1463, 1464, 1465, 1466 | nothing |
| `frankenphp-worker-raw-body-8.5` | 12, 13, 14, 15, 16, 17, 18, 19, 20 | nothing |
| `frankenphp-worker-raw-body-8.6` | 12, 13, 14, 15, 16, 17, 18, 19, 20 | nothing |
| `nginx-fpm-8.5` | no worker script | `getallheaders()['Content-Length']` = `""`<br>`getallheaders()['Content-Type']` = `""` |
| `nginx-fpm-8.6` | no worker script | `getallheaders()['Content-Length']` = `""`<br>`getallheaders()['Content-Type']` = `""` |
| `nginx-fpm-raw-body-8.5` | no worker script | `getallheaders()['Content-Length']` = `""`<br>`getallheaders()['Content-Type']` = `""` |
| `nginx-fpm-raw-body-8.6` | no worker script | `getallheaders()['Content-Length']` = `""`<br>`getallheaders()['Content-Type']` = `""` |
| `php-builtin-8.5` | no worker script | nothing |
| `php-builtin-8.6` | no worker script | nothing |
| `php-builtin-raw-body-8.5` | no worker script | nothing |
| `php-builtin-raw-body-8.6` | no worker script | nothing |
| `roadrunner-8.5` | 978, 979, 980, 981, 982, 983, 984, 985, 986 | nothing |
| `roadrunner-8.6` | 978, 979, 980, 981, 982, 983, 984, 985, 986 | nothing |
| `roadrunner-raw-body-8.5` | 86, 87, 88, 89, 90, 91, 92, 93, 94 | nothing |
| `roadrunner-raw-body-8.6` | 86, 87, 88, 89, 90, 91, 92, 93, 94 | nothing |

<!-- /results -->

## What the results show

Every target answered `200` to every request, and every method reached PHP as sent. PHP 8.5 and PHP 8.6 gave the
same results on every server, apart from the temporary file names given to the uploaded file.

**The six servers at their defaults.** The built-in server, nginx with PHP-FPM, both Apache setups and both
FrankenPHP modes gave the same results as each other. The one difference is the temporary file name in
`$_FILES`, which is new for each upload. For `POST` with the URL-encoded body, `$_POST` held the field and
`php://input` held the body as sent. For `POST` with the multipart body, `$_POST` held the field, `$_FILES` held
the file, and `php://input` was empty. For `PUT`, `PATCH` and `DELETE`, `$_POST` and `$_FILES` were empty for
both bodies, and `php://input` held the body as sent.

**The six servers with `enable_post_data_reading` off.** All six gave the same results as each other. `$_POST`
and `$_FILES` were empty for every request, and `php://input` held every body as sent. That includes the
multipart body sent with `POST`. The results for `PUT`, `PATCH` and `DELETE` were the same as at the defaults.

**RoadRunner at its defaults.** RoadRunner reported `parsed` as true for all eight requests, and no request
handed PHP the body as sent. For the multipart body it handed PHP JSON that held the field, and `uploads`
described the file, for all four methods. For the URL-encoded body it handed PHP JSON that held the field for
`POST`, `PUT` and `PATCH`. For `DELETE` the body it handed PHP was empty, and the field is in nothing that the
results list.

**RoadRunner with `http.raw_body` on.** RoadRunner reported `parsed` as false for all eight requests and handed
PHP each body as sent. `uploads` was empty.

**Carried over or added.** No worker reported a body, form values or files that the request did not carry. On
nginx with PHP-FPM, with either setting, `getallheaders()` reported `Content-Type` and `Content-Length` with
empty values on the `baseline` request, which sent neither.

**For the decision.** At their defaults, on the six servers, PHP parsed a form body only for `POST`. For `PUT`,
`PATCH` and `DELETE` the body as sent can be read from `php://input` at the defaults, for both kinds of body. At
the defaults, the multipart body sent with `POST` is the one request on these servers whose body as sent cannot
be read. With `enable_post_data_reading` off it can be read on all six servers, and `$_POST` and `$_FILES` are
then empty for `POST` as well.

RoadRunner at its defaults parsed the form body for every method, and the body as sent cannot be read for any of
them. For `DELETE` with the URL-encoded body it handed PHP nothing of the body at all. With `http.raw_body` on,
the body as sent can be read for every method.
