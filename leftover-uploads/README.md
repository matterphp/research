# leftover-uploads

## The question

Does `request_parse_body()` leave uploaded files behind in PHP's temporary directory, and does anything remove
them later?

## Why it matters

PHP writes each uploaded file to its temporary directory, and a script expects the file to be gone once the
request ends. The `matter/http` component could call `request_parse_body()` in place of a parser of its own. The
answer shows which calls leave a file behind, and whether anything removes the file later.

## Method

`test.php` writes each request below to a TCP socket on every server. Every line shown ends with CRLF, and a
blank line follows the last header. A body, where there is one, follows the blank line, and each of its lines
also ends with CRLF. [test.php](test.php) defines the requests, and the list below is generated from it. Where a
request repeats one byte 64 times or more, the list shows the byte and a count.

**Targets.** The case covers the six servers that fill PHP's superglobals. Each runs at its defaults and with
`enable_post_data_reading` off, and the Servers table says which is which. RoadRunner is outside this case,
because under RoadRunner `php://input` is the pipe its payloads arrive on. Its two default targets are in the
tables because the harness sends every case to them. The probe calls nothing there and reports
`request_parse_body()` as `not called`.

**Uploads.** Six requests each send a multipart body of a file and then a field. Each file has a length of its
own, so a length in a list of files names the request that sent the file.

| Request | Method | File | What the probe does |
| --- | --- | --- | --- |
| `put-once` | `PUT` | 101 bytes | Calls `request_parse_body()` once |
| `put-twice` | `PUT` | 202 bytes | Calls it twice |
| `put-limit` | `PUT` | 303 bytes | Calls it with `max_multipart_body_parts` at 1, which is one part fewer than the body has |
| `put-never` | `PUT` | 404 bytes | Does not call it |
| `post-never` | `POST` | 505 bytes | Does not call it |
| `post-once` | `POST` | 606 bytes | Calls it once |

**Lists.** Every report after `baseline` lists the size of each file in PHP's temporary directory whose name
starts with `php`, smallest first, except under RoadRunner. The probe takes the list last, so the list of an
upload request shows the files that exist while that request still runs. A request whose name starts with
`after-` follows each upload, and the probe only takes the list. A file that is left behind is in the list of
every later request too.

**The first request after `baseline`.** `clear` removes the files that earlier runs left in the directory and
reports their sizes.

**A call.** The probe reports a call as what it threw, or as the fields it returned and one line for each file.
The line gives the file's name, its size, its error code and whether its temporary file exists.

**The worker script and the process.** For `end-script` the probe calls `exit()` once it has sent its report. In
FrankenPHP's worker mode that ends the worker script, and FrankenPHP starts it again. On the other servers it
ends an ordinary request. Before `after-restart`, the harness runs `docker compose restart` on the container PHP
runs in, on every target. That stops the container's main process, kills it if it is still running after ten
seconds, and starts the container again with its files as they were.

<!-- requests -->

### `baseline`

A well-formed request, sent first. The PHP version and SAPI in the servers table are read from its report.

```http
GET /leftover-uploads/probe.php HTTP/1.1
Host: research.test
X-Baseline: 1
Connection: close

```

### `clear`

The probe removes the files that earlier runs left in the temporary directory, and reports their sizes.

```http
GET /leftover-uploads/probe.php?do=clear HTTP/1.1
Host: research.test
Connection: close

```

### `put-once`

A file of 101 bytes and a field, sent with `PUT`. The probe calls `request_parse_body()` once.

```http
PUT /leftover-uploads/probe.php?do=once HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 296
Connection: close

--research
Content-Disposition: form-data; name="upload"; filename="put-once.txt"
Content-Type: text/plain

x[101 times]
--research
Content-Disposition: form-data; name="field"

value
--research--
```

### `after-put-once`

The request after `put-once`. The probe lists the temporary directory.

```http
GET /leftover-uploads/probe.php?do=list HTTP/1.1
Host: research.test
Connection: close

```

### `put-twice`

A file of 202 bytes and a field, sent with `PUT`. The probe calls `request_parse_body()` twice.

```http
PUT /leftover-uploads/probe.php?do=twice HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 398
Connection: close

--research
Content-Disposition: form-data; name="upload"; filename="put-twice.txt"
Content-Type: text/plain

x[202 times]
--research
Content-Disposition: form-data; name="field"

value
--research--
```

### `after-put-twice`

The request after `put-twice`. The probe lists the temporary directory.

```http
GET /leftover-uploads/probe.php?do=list HTTP/1.1
Host: research.test
Connection: close

```

### `put-limit`

A file of 303 bytes and a field, sent with `PUT`. The probe calls `request_parse_body()` with `max_multipart_body_parts` at 1. The body has two parts, and the file is the first.

```http
PUT /leftover-uploads/probe.php?do=limit HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 499
Connection: close

--research
Content-Disposition: form-data; name="upload"; filename="put-limit.txt"
Content-Type: text/plain

x[303 times]
--research
Content-Disposition: form-data; name="field"

value
--research--
```

### `after-put-limit`

The request after `put-limit`. The probe lists the temporary directory.

```http
GET /leftover-uploads/probe.php?do=list HTTP/1.1
Host: research.test
Connection: close

```

### `put-never`

A file of 404 bytes and a field, sent with `PUT`. The probe does not call `request_parse_body()`.

```http
PUT /leftover-uploads/probe.php?do=list HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 600
Connection: close

--research
Content-Disposition: form-data; name="upload"; filename="put-never.txt"
Content-Type: text/plain

x[404 times]
--research
Content-Disposition: form-data; name="field"

value
--research--
```

### `after-put-never`

The request after `put-never`. The probe lists the temporary directory.

```http
GET /leftover-uploads/probe.php?do=list HTTP/1.1
Host: research.test
Connection: close

```

### `post-never`

A file of 505 bytes and a field, sent with `POST`. The probe does not call `request_parse_body()`.

```http
POST /leftover-uploads/probe.php?do=list HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 702
Connection: close

--research
Content-Disposition: form-data; name="upload"; filename="post-never.txt"
Content-Type: text/plain

x[505 times]
--research
Content-Disposition: form-data; name="field"

value
--research--
```

### `after-post-never`

The request after `post-never`. The probe lists the temporary directory.

```http
GET /leftover-uploads/probe.php?do=list HTTP/1.1
Host: research.test
Connection: close

```

### `post-once`

A file of 606 bytes and a field, sent with `POST`. The probe calls `request_parse_body()` once.

```http
POST /leftover-uploads/probe.php?do=once HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 802
Connection: close

--research
Content-Disposition: form-data; name="upload"; filename="post-once.txt"
Content-Type: text/plain

x[606 times]
--research
Content-Disposition: form-data; name="field"

value
--research--
```

### `after-post-once`

The request after `post-once`. The probe lists the temporary directory.

```http
GET /leftover-uploads/probe.php?do=list HTTP/1.1
Host: research.test
Connection: close

```

### `end-script`

The probe calls `exit()` once it has sent its report. That ends a worker script.

```http
GET /leftover-uploads/probe.php?do=exit HTTP/1.1
Host: research.test
Connection: close

```

### `after-end-script`

The request after `end-script`. The probe lists the temporary directory.

```http
GET /leftover-uploads/probe.php?do=list HTTP/1.1
Host: research.test
Connection: close

```

### `after-restart`

Sent once the container PHP runs in has been restarted on every target. The probe lists the temporary directory.

```http
GET /leftover-uploads/probe.php?do=list HTTP/1.1
Host: research.test
Connection: close

```

<!-- /requests -->

## Results

<!-- results -->

Run on 2026-12-09 11:57 UTC with `php leftover-uploads/test.php`. Every report is in [results.json](results.json) in full.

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

### Overview

Each cell is the status code of the response, or what happened in place of one. Bold marks a request that reached PHP.

| Request | `apache-fpm-8.5` | `apache-fpm-8.6` | `apache-fpm-raw-body-8.5` | `apache-fpm-raw-body-8.6` | `apache-mod-php-8.5` | `apache-mod-php-8.6` | `apache-mod-php-raw-body-8.5` | `apache-mod-php-raw-body-8.6` | `frankenphp-classic-8.5` | `frankenphp-classic-8.6` | `frankenphp-classic-raw-body-8.5` | `frankenphp-classic-raw-body-8.6` | `frankenphp-worker-8.5` | `frankenphp-worker-8.6` | `frankenphp-worker-raw-body-8.5` | `frankenphp-worker-raw-body-8.6` | `nginx-fpm-8.5` | `nginx-fpm-8.6` | `nginx-fpm-raw-body-8.5` | `nginx-fpm-raw-body-8.6` | `php-builtin-8.5` | `php-builtin-8.6` | `php-builtin-raw-body-8.5` | `php-builtin-raw-body-8.6` | `roadrunner-8.5` | `roadrunner-8.6` |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `baseline` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `clear` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `put-once` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `after-put-once` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `put-twice` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `after-put-twice` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `put-limit` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `after-put-limit` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `put-never` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `after-put-never` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `post-never` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `after-post-never` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `post-once` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `after-post-once` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `end-script` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `after-end-script` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `after-restart` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |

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
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload header['X-Baseline']` = `["1"]`<br>`request_parse_body()` = `"not called"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload header['X-Baseline']` = `["1"]`<br>`request_parse_body()` = `"not called"` |

### Results for `clear`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `removed` = `[202,606]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `removed` = `[202,606]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `removed` = `[202]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `removed` = `[202]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `removed` = `[202,606]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `removed` = `[202,606]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `removed` = `[202]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `removed` = `[202]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `removed` = `[202,606]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `removed` = `[202,606]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `removed` = `[202]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `removed` = `[202]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `removed` = `[202,606]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `removed` = `[202,606]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `removed` = `[202]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `removed` = `[202]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `removed` = `[202,606]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `removed` = `[202,606]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `removed` = `[202]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `removed` = `[202]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `removed` = `[202,606]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `removed` = `[202,606]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `removed` = `[202]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `removed` = `[202]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `request_parse_body()` = `"not called"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `request_parse_body()` = `"not called"` |

### Results for `put-once`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `call` = `{"fields":{"field":"value"},"files":{"upload":"put-once.txt, 101 bytes, error 0, temporary file exists"}}`<br>`$_FILES` = `[]`<br>`temporary files` = `[101]` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `call` = `{"fields":{"field":"value"},"files":{"upload":"put-once.txt, 101 bytes, error 0, temporary file exists"}}`<br>`$_FILES` = `[]`<br>`temporary files` = `[101]` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `call` = `{"fields":{"field":"value"},"files":{"upload":"put-once.txt, 101 bytes, error 0, temporary file exists"}}`<br>`$_FILES` = `[]`<br>`temporary files` = `[101]` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `call` = `{"fields":{"field":"value"},"files":{"upload":"put-once.txt, 101 bytes, error 0, temporary file exists"}}`<br>`$_FILES` = `[]`<br>`temporary files` = `[101]` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `call` = `{"fields":{"field":"value"},"files":{"upload":"put-once.txt, 101 bytes, error 0, temporary file exists"}}`<br>`$_FILES` = `[]`<br>`temporary files` = `[101]` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `call` = `{"fields":{"field":"value"},"files":{"upload":"put-once.txt, 101 bytes, error 0, temporary file exists"}}`<br>`$_FILES` = `[]`<br>`temporary files` = `[101]` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `call` = `{"fields":{"field":"value"},"files":{"upload":"put-once.txt, 101 bytes, error 0, temporary file exists"}}`<br>`$_FILES` = `[]`<br>`temporary files` = `[101]` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `call` = `{"fields":{"field":"value"},"files":{"upload":"put-once.txt, 101 bytes, error 0, temporary file exists"}}`<br>`$_FILES` = `[]`<br>`temporary files` = `[101]` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `call` = `{"fields":{"field":"value"},"files":{"upload":"put-once.txt, 101 bytes, error 0, temporary file exists"}}`<br>`$_FILES` = `[]`<br>`temporary files` = `[101]` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `call` = `{"fields":{"field":"value"},"files":{"upload":"put-once.txt, 101 bytes, error 0, temporary file exists"}}`<br>`$_FILES` = `[]`<br>`temporary files` = `[101]` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `call` = `{"fields":{"field":"value"},"files":{"upload":"put-once.txt, 101 bytes, error 0, temporary file exists"}}`<br>`$_FILES` = `[]`<br>`temporary files` = `[101]` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `call` = `{"fields":{"field":"value"},"files":{"upload":"put-once.txt, 101 bytes, error 0, temporary file exists"}}`<br>`$_FILES` = `[]`<br>`temporary files` = `[101]` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `call` = `{"fields":{"field":"value"},"files":{"upload":"put-once.txt, 101 bytes, error 0, temporary file exists"}}`<br>`$_FILES` = `[]`<br>`temporary files` = `[101]` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `call` = `{"fields":{"field":"value"},"files":{"upload":"put-once.txt, 101 bytes, error 0, temporary file exists"}}`<br>`$_FILES` = `[]`<br>`temporary files` = `[101]` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `call` = `{"fields":{"field":"value"},"files":{"upload":"put-once.txt, 101 bytes, error 0, temporary file exists"}}`<br>`$_FILES` = `[]`<br>`temporary files` = `[101]` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `call` = `{"fields":{"field":"value"},"files":{"upload":"put-once.txt, 101 bytes, error 0, temporary file exists"}}`<br>`$_FILES` = `[]`<br>`temporary files` = `[101]` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `call` = `{"fields":{"field":"value"},"files":{"upload":"put-once.txt, 101 bytes, error 0, temporary file exists"}}`<br>`$_FILES` = `[]`<br>`temporary files` = `[101]` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `call` = `{"fields":{"field":"value"},"files":{"upload":"put-once.txt, 101 bytes, error 0, temporary file exists"}}`<br>`$_FILES` = `[]`<br>`temporary files` = `[101]` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `call` = `{"fields":{"field":"value"},"files":{"upload":"put-once.txt, 101 bytes, error 0, temporary file exists"}}`<br>`$_FILES` = `[]`<br>`temporary files` = `[101]` |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `call` = `{"fields":{"field":"value"},"files":{"upload":"put-once.txt, 101 bytes, error 0, temporary file exists"}}`<br>`$_FILES` = `[]`<br>`temporary files` = `[101]` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `call` = `{"fields":{"field":"value"},"files":{"upload":"put-once.txt, 101 bytes, error 0, temporary file exists"}}`<br>`$_FILES` = `[]`<br>`temporary files` = `[101]` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `call` = `{"fields":{"field":"value"},"files":{"upload":"put-once.txt, 101 bytes, error 0, temporary file exists"}}`<br>`$_FILES` = `[]`<br>`temporary files` = `[101]` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `call` = `{"fields":{"field":"value"},"files":{"upload":"put-once.txt, 101 bytes, error 0, temporary file exists"}}`<br>`$_FILES` = `[]`<br>`temporary files` = `[101]` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `call` = `{"fields":{"field":"value"},"files":{"upload":"put-once.txt, 101 bytes, error 0, temporary file exists"}}`<br>`$_FILES` = `[]`<br>`temporary files` = `[101]` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `request_parse_body()` = `"not called"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `request_parse_body()` = `"not called"` |

### Results for `after-put-once`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[]` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[]` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[]` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[]` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[]` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[]` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[]` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[]` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[]` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[]` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[]` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[]` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[]` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[]` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[]` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[]` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[]` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[]` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[]` |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[]` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[]` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[]` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[]` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[]` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `request_parse_body()` = `"not called"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `request_parse_body()` = `"not called"` |

### Results for `put-twice`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `first call` = `{"fields":{"field":"value"},"files":{"upload":"put-twice.txt, 202 bytes, error 0, temporary file exists"}}`<br>`second call` = `{"fields":[],"files":[]}`<br>`$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `first call` = `{"fields":{"field":"value"},"files":{"upload":"put-twice.txt, 202 bytes, error 0, temporary file exists"}}`<br>`second call` = `{"fields":[],"files":[]}`<br>`$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `first call` = `{"fields":{"field":"value"},"files":{"upload":"put-twice.txt, 202 bytes, error 0, temporary file exists"}}`<br>`second call` = `{"fields":[],"files":[]}`<br>`$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `first call` = `{"fields":{"field":"value"},"files":{"upload":"put-twice.txt, 202 bytes, error 0, temporary file exists"}}`<br>`second call` = `{"fields":[],"files":[]}`<br>`$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `first call` = `{"fields":{"field":"value"},"files":{"upload":"put-twice.txt, 202 bytes, error 0, temporary file exists"}}`<br>`second call` = `{"fields":[],"files":[]}`<br>`$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `first call` = `{"fields":{"field":"value"},"files":{"upload":"put-twice.txt, 202 bytes, error 0, temporary file exists"}}`<br>`second call` = `{"fields":[],"files":[]}`<br>`$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `first call` = `{"fields":{"field":"value"},"files":{"upload":"put-twice.txt, 202 bytes, error 0, temporary file exists"}}`<br>`second call` = `{"fields":[],"files":[]}`<br>`$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `first call` = `{"fields":{"field":"value"},"files":{"upload":"put-twice.txt, 202 bytes, error 0, temporary file exists"}}`<br>`second call` = `{"fields":[],"files":[]}`<br>`$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `first call` = `{"fields":{"field":"value"},"files":{"upload":"put-twice.txt, 202 bytes, error 0, temporary file exists"}}`<br>`second call` = `{"fields":[],"files":[]}`<br>`$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `first call` = `{"fields":{"field":"value"},"files":{"upload":"put-twice.txt, 202 bytes, error 0, temporary file exists"}}`<br>`second call` = `{"fields":[],"files":[]}`<br>`$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `first call` = `{"fields":{"field":"value"},"files":{"upload":"put-twice.txt, 202 bytes, error 0, temporary file exists"}}`<br>`second call` = `{"fields":[],"files":[]}`<br>`$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `first call` = `{"fields":{"field":"value"},"files":{"upload":"put-twice.txt, 202 bytes, error 0, temporary file exists"}}`<br>`second call` = `{"fields":[],"files":[]}`<br>`$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `first call` = `{"fields":{"field":"value"},"files":{"upload":"put-twice.txt, 202 bytes, error 0, temporary file exists"}}`<br>`second call` = `{"fields":[],"files":[]}`<br>`$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `first call` = `{"fields":{"field":"value"},"files":{"upload":"put-twice.txt, 202 bytes, error 0, temporary file exists"}}`<br>`second call` = `{"fields":[],"files":[]}`<br>`$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `first call` = `{"fields":{"field":"value"},"files":{"upload":"put-twice.txt, 202 bytes, error 0, temporary file exists"}}`<br>`second call` = `{"fields":[],"files":[]}`<br>`$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `first call` = `{"fields":{"field":"value"},"files":{"upload":"put-twice.txt, 202 bytes, error 0, temporary file exists"}}`<br>`second call` = `{"fields":[],"files":[]}`<br>`$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `first call` = `{"fields":{"field":"value"},"files":{"upload":"put-twice.txt, 202 bytes, error 0, temporary file exists"}}`<br>`second call` = `{"fields":[],"files":[]}`<br>`$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `first call` = `{"fields":{"field":"value"},"files":{"upload":"put-twice.txt, 202 bytes, error 0, temporary file exists"}}`<br>`second call` = `{"fields":[],"files":[]}`<br>`$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `first call` = `{"fields":{"field":"value"},"files":{"upload":"put-twice.txt, 202 bytes, error 0, temporary file exists"}}`<br>`second call` = `{"fields":[],"files":[]}`<br>`$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `first call` = `{"fields":{"field":"value"},"files":{"upload":"put-twice.txt, 202 bytes, error 0, temporary file exists"}}`<br>`second call` = `{"fields":[],"files":[]}`<br>`$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `first call` = `{"fields":{"field":"value"},"files":{"upload":"put-twice.txt, 202 bytes, error 0, temporary file exists"}}`<br>`second call` = `{"fields":[],"files":[]}`<br>`$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `first call` = `{"fields":{"field":"value"},"files":{"upload":"put-twice.txt, 202 bytes, error 0, temporary file exists"}}`<br>`second call` = `{"fields":[],"files":[]}`<br>`$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `first call` = `{"fields":{"field":"value"},"files":{"upload":"put-twice.txt, 202 bytes, error 0, temporary file exists"}}`<br>`second call` = `{"fields":[],"files":[]}`<br>`$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `first call` = `{"fields":{"field":"value"},"files":{"upload":"put-twice.txt, 202 bytes, error 0, temporary file exists"}}`<br>`second call` = `{"fields":[],"files":[]}`<br>`$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `request_parse_body()` = `"not called"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `request_parse_body()` = `"not called"` |

### Results for `after-put-twice`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `request_parse_body()` = `"not called"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `request_parse_body()` = `"not called"` |

### Results for `put-limit`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `call` = `{"threw":"RequestParseBodyException","message":"Multipart body parts limit exceeded 1. To increase the limit change max_multipart_body_parts in php.ini."}`<br>`$_FILES` = `[]`<br>`temporary files` = `[202,303]` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `call` = `{"threw":"RequestParseBodyException","message":"Multipart body parts limit exceeded 1. To increase the limit change max_multipart_body_parts in php.ini."}`<br>`$_FILES` = `[]`<br>`temporary files` = `[202,303]` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `call` = `{"threw":"RequestParseBodyException","message":"Multipart body parts limit exceeded 1. To increase the limit change max_multipart_body_parts in php.ini."}`<br>`$_FILES` = `[]`<br>`temporary files` = `[202,303]` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `call` = `{"threw":"RequestParseBodyException","message":"Multipart body parts limit exceeded 1. To increase the limit change max_multipart_body_parts in php.ini."}`<br>`$_FILES` = `[]`<br>`temporary files` = `[202,303]` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `call` = `{"threw":"RequestParseBodyException","message":"Multipart body parts limit exceeded 1. To increase the limit change max_multipart_body_parts in php.ini."}`<br>`$_FILES` = `[]`<br>`temporary files` = `[202,303]` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `call` = `{"threw":"RequestParseBodyException","message":"Multipart body parts limit exceeded 1. To increase the limit change max_multipart_body_parts in php.ini."}`<br>`$_FILES` = `[]`<br>`temporary files` = `[202,303]` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `call` = `{"threw":"RequestParseBodyException","message":"Multipart body parts limit exceeded 1. To increase the limit change max_multipart_body_parts in php.ini."}`<br>`$_FILES` = `[]`<br>`temporary files` = `[202,303]` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `call` = `{"threw":"RequestParseBodyException","message":"Multipart body parts limit exceeded 1. To increase the limit change max_multipart_body_parts in php.ini."}`<br>`$_FILES` = `[]`<br>`temporary files` = `[202,303]` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `call` = `{"threw":"RequestParseBodyException","message":"Multipart body parts limit exceeded 1. To increase the limit change max_multipart_body_parts in php.ini."}`<br>`$_FILES` = `[]`<br>`temporary files` = `[202,303]` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `call` = `{"threw":"RequestParseBodyException","message":"Multipart body parts limit exceeded 1. To increase the limit change max_multipart_body_parts in php.ini."}`<br>`$_FILES` = `[]`<br>`temporary files` = `[202,303]` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `call` = `{"threw":"RequestParseBodyException","message":"Multipart body parts limit exceeded 1. To increase the limit change max_multipart_body_parts in php.ini."}`<br>`$_FILES` = `[]`<br>`temporary files` = `[202,303]` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `call` = `{"threw":"RequestParseBodyException","message":"Multipart body parts limit exceeded 1. To increase the limit change max_multipart_body_parts in php.ini."}`<br>`$_FILES` = `[]`<br>`temporary files` = `[202,303]` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `call` = `{"threw":"RequestParseBodyException","message":"Multipart body parts limit exceeded 1. To increase the limit change max_multipart_body_parts in php.ini."}`<br>`$_FILES` = `[]`<br>`temporary files` = `[202,303]` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `call` = `{"threw":"RequestParseBodyException","message":"Multipart body parts limit exceeded 1. To increase the limit change max_multipart_body_parts in php.ini."}`<br>`$_FILES` = `[]`<br>`temporary files` = `[202,303]` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `call` = `{"threw":"RequestParseBodyException","message":"Multipart body parts limit exceeded 1. To increase the limit change max_multipart_body_parts in php.ini."}`<br>`$_FILES` = `[]`<br>`temporary files` = `[202,303]` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `call` = `{"threw":"RequestParseBodyException","message":"Multipart body parts limit exceeded 1. To increase the limit change max_multipart_body_parts in php.ini."}`<br>`$_FILES` = `[]`<br>`temporary files` = `[202,303]` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `call` = `{"threw":"RequestParseBodyException","message":"Multipart body parts limit exceeded 1. To increase the limit change max_multipart_body_parts in php.ini."}`<br>`$_FILES` = `[]`<br>`temporary files` = `[202,303]` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `call` = `{"threw":"RequestParseBodyException","message":"Multipart body parts limit exceeded 1. To increase the limit change max_multipart_body_parts in php.ini."}`<br>`$_FILES` = `[]`<br>`temporary files` = `[202,303]` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `call` = `{"threw":"RequestParseBodyException","message":"Multipart body parts limit exceeded 1. To increase the limit change max_multipart_body_parts in php.ini."}`<br>`$_FILES` = `[]`<br>`temporary files` = `[202,303]` |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `call` = `{"threw":"RequestParseBodyException","message":"Multipart body parts limit exceeded 1. To increase the limit change max_multipart_body_parts in php.ini."}`<br>`$_FILES` = `[]`<br>`temporary files` = `[202,303]` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `call` = `{"threw":"RequestParseBodyException","message":"Multipart body parts limit exceeded 1. To increase the limit change max_multipart_body_parts in php.ini."}`<br>`$_FILES` = `[]`<br>`temporary files` = `[202,303]` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `call` = `{"threw":"RequestParseBodyException","message":"Multipart body parts limit exceeded 1. To increase the limit change max_multipart_body_parts in php.ini."}`<br>`$_FILES` = `[]`<br>`temporary files` = `[202,303]` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `call` = `{"threw":"RequestParseBodyException","message":"Multipart body parts limit exceeded 1. To increase the limit change max_multipart_body_parts in php.ini."}`<br>`$_FILES` = `[]`<br>`temporary files` = `[202,303]` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `call` = `{"threw":"RequestParseBodyException","message":"Multipart body parts limit exceeded 1. To increase the limit change max_multipart_body_parts in php.ini."}`<br>`$_FILES` = `[]`<br>`temporary files` = `[202,303]` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `request_parse_body()` = `"not called"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `request_parse_body()` = `"not called"` |

### Results for `after-put-limit`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `request_parse_body()` = `"not called"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `request_parse_body()` = `"not called"` |

### Results for `put-never`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `request_parse_body()` = `"not called"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `request_parse_body()` = `"not called"` |

### Results for `after-put-never`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `request_parse_body()` = `"not called"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `request_parse_body()` = `"not called"` |

### Results for `post-never`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `{"upload":"post-never.txt, 505 bytes, error 0"}`<br>`temporary files` = `[202,505]` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `{"upload":"post-never.txt, 505 bytes, error 0"}`<br>`temporary files` = `[202,505]` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `{"upload":"post-never.txt, 505 bytes, error 0"}`<br>`temporary files` = `[202,505]` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `{"upload":"post-never.txt, 505 bytes, error 0"}`<br>`temporary files` = `[202,505]` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `{"upload":"post-never.txt, 505 bytes, error 0"}`<br>`temporary files` = `[202,505]` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `{"upload":"post-never.txt, 505 bytes, error 0"}`<br>`temporary files` = `[202,505]` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `{"upload":"post-never.txt, 505 bytes, error 0"}`<br>`temporary files` = `[202,505]` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `{"upload":"post-never.txt, 505 bytes, error 0"}`<br>`temporary files` = `[202,505]` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `{"upload":"post-never.txt, 505 bytes, error 0"}`<br>`temporary files` = `[202,505]` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `{"upload":"post-never.txt, 505 bytes, error 0"}`<br>`temporary files` = `[202,505]` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `{"upload":"post-never.txt, 505 bytes, error 0"}`<br>`temporary files` = `[202,505]` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `{"upload":"post-never.txt, 505 bytes, error 0"}`<br>`temporary files` = `[202,505]` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `request_parse_body()` = `"not called"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `request_parse_body()` = `"not called"` |

### Results for `after-post-never`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `request_parse_body()` = `"not called"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `request_parse_body()` = `"not called"` |

### Results for `post-once`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `call` = `{"fields":[],"files":[]}`<br>`$_FILES` = `{"upload":"post-once.txt, 606 bytes, error 0"}`<br>`temporary files` = `[202,606]` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `call` = `{"fields":[],"files":[]}`<br>`$_FILES` = `{"upload":"post-once.txt, 606 bytes, error 0"}`<br>`temporary files` = `[202,606]` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `call` = `{"fields":{"field":"value"},"files":{"upload":"post-once.txt, 606 bytes, error 0, temporary file exists"}}`<br>`$_FILES` = `[]`<br>`temporary files` = `[202,606]` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `call` = `{"fields":{"field":"value"},"files":{"upload":"post-once.txt, 606 bytes, error 0, temporary file exists"}}`<br>`$_FILES` = `[]`<br>`temporary files` = `[202,606]` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `call` = `{"fields":[],"files":[]}`<br>`$_FILES` = `{"upload":"post-once.txt, 606 bytes, error 0"}`<br>`temporary files` = `[202,606]` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `call` = `{"fields":[],"files":[]}`<br>`$_FILES` = `{"upload":"post-once.txt, 606 bytes, error 0"}`<br>`temporary files` = `[202,606]` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `call` = `{"fields":{"field":"value"},"files":{"upload":"post-once.txt, 606 bytes, error 0, temporary file exists"}}`<br>`$_FILES` = `[]`<br>`temporary files` = `[202,606]` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `call` = `{"fields":{"field":"value"},"files":{"upload":"post-once.txt, 606 bytes, error 0, temporary file exists"}}`<br>`$_FILES` = `[]`<br>`temporary files` = `[202,606]` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `call` = `{"fields":[],"files":[]}`<br>`$_FILES` = `{"upload":"post-once.txt, 606 bytes, error 0"}`<br>`temporary files` = `[202,606]` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `call` = `{"fields":[],"files":[]}`<br>`$_FILES` = `{"upload":"post-once.txt, 606 bytes, error 0"}`<br>`temporary files` = `[202,606]` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `call` = `{"fields":{"field":"value"},"files":{"upload":"post-once.txt, 606 bytes, error 0, temporary file exists"}}`<br>`$_FILES` = `[]`<br>`temporary files` = `[202,606]` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `call` = `{"fields":{"field":"value"},"files":{"upload":"post-once.txt, 606 bytes, error 0, temporary file exists"}}`<br>`$_FILES` = `[]`<br>`temporary files` = `[202,606]` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `call` = `{"fields":[],"files":[]}`<br>`$_FILES` = `{"upload":"post-once.txt, 606 bytes, error 0"}`<br>`temporary files` = `[202,606]` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `call` = `{"fields":[],"files":[]}`<br>`$_FILES` = `{"upload":"post-once.txt, 606 bytes, error 0"}`<br>`temporary files` = `[202,606]` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `call` = `{"fields":{"field":"value"},"files":{"upload":"post-once.txt, 606 bytes, error 0, temporary file exists"}}`<br>`$_FILES` = `[]`<br>`temporary files` = `[202,606]` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `call` = `{"fields":{"field":"value"},"files":{"upload":"post-once.txt, 606 bytes, error 0, temporary file exists"}}`<br>`$_FILES` = `[]`<br>`temporary files` = `[202,606]` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `call` = `{"fields":[],"files":[]}`<br>`$_FILES` = `{"upload":"post-once.txt, 606 bytes, error 0"}`<br>`temporary files` = `[202,606]` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `call` = `{"fields":[],"files":[]}`<br>`$_FILES` = `{"upload":"post-once.txt, 606 bytes, error 0"}`<br>`temporary files` = `[202,606]` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `call` = `{"fields":{"field":"value"},"files":{"upload":"post-once.txt, 606 bytes, error 0, temporary file exists"}}`<br>`$_FILES` = `[]`<br>`temporary files` = `[202,606]` |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `call` = `{"fields":{"field":"value"},"files":{"upload":"post-once.txt, 606 bytes, error 0, temporary file exists"}}`<br>`$_FILES` = `[]`<br>`temporary files` = `[202,606]` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `call` = `{"fields":[],"files":[]}`<br>`$_FILES` = `{"upload":"post-once.txt, 606 bytes, error 0"}`<br>`temporary files` = `[202,606]` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `call` = `{"fields":[],"files":[]}`<br>`$_FILES` = `{"upload":"post-once.txt, 606 bytes, error 0"}`<br>`temporary files` = `[202,606]` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `call` = `{"fields":{"field":"value"},"files":{"upload":"post-once.txt, 606 bytes, error 0, temporary file exists"}}`<br>`$_FILES` = `[]`<br>`temporary files` = `[202,606]` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `call` = `{"fields":{"field":"value"},"files":{"upload":"post-once.txt, 606 bytes, error 0, temporary file exists"}}`<br>`$_FILES` = `[]`<br>`temporary files` = `[202,606]` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `request_parse_body()` = `"not called"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `request_parse_body()` = `"not called"` |

### Results for `after-post-once`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202,606]` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202,606]` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202,606]` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202,606]` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202,606]` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202,606]` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202,606]` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202,606]` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202,606]` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202,606]` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202,606]` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202,606]` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `request_parse_body()` = `"not called"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `request_parse_body()` = `"not called"` |

### Results for `end-script`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202,606]` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202,606]` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202,606]` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202,606]` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202,606]` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202,606]` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202,606]` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202,606]` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202,606]` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202,606]` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202,606]` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202,606]` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `request_parse_body()` = `"not called"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `request_parse_body()` = `"not called"` |

### Results for `after-end-script`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202,606]` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202,606]` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202,606]` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202,606]` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202,606]` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202,606]` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202,606]` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202,606]` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202,606]` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202,606]` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202,606]` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202,606]` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `request_parse_body()` = `"not called"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `request_parse_body()` = `"not called"` |

### Results for `after-restart`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202,606]` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202,606]` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202,606]` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202,606]` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202,606]` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202,606]` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202,606]` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202,606]` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202,606]` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202,606]` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202,606]` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202,606]` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_FILES` = `[]`<br>`temporary files` = `[202]` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `request_parse_body()` = `"not called"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `request_parse_body()` = `"not called"` |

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
| `frankenphp-worker-8.5` | 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 1, 1 | nothing |
| `frankenphp-worker-8.6` | 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 1, 1 | nothing |
| `frankenphp-worker-raw-body-8.5` | 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 1, 1 | nothing |
| `frankenphp-worker-raw-body-8.6` | 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 1, 1 | nothing |
| `nginx-fpm-8.5` | no worker script | `getallheaders()['Content-Length']` = `""`<br>`getallheaders()['Content-Type']` = `""` |
| `nginx-fpm-8.6` | no worker script | `getallheaders()['Content-Length']` = `""`<br>`getallheaders()['Content-Type']` = `""` |
| `nginx-fpm-raw-body-8.5` | no worker script | `getallheaders()['Content-Length']` = `""`<br>`getallheaders()['Content-Type']` = `""` |
| `nginx-fpm-raw-body-8.6` | no worker script | `getallheaders()['Content-Length']` = `""`<br>`getallheaders()['Content-Type']` = `""` |
| `php-builtin-8.5` | no worker script | nothing |
| `php-builtin-8.6` | no worker script | nothing |
| `php-builtin-raw-body-8.5` | no worker script | nothing |
| `php-builtin-raw-body-8.6` | no worker script | nothing |
| `roadrunner-8.5` | 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 1 | nothing |
| `roadrunner-8.6` | 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 1 | nothing |

<!-- /results -->

## What the results show

PHP 8.5 and PHP 8.6 gave the same results on every target, and the six servers gave the same results as each
other. FrankenPHP gave the same results in worker mode as in classic mode. The two `POST` requests differed by
`enable_post_data_reading`. So did the lists that followed `post-once`, and the files `clear` removed.

**One call.** In `put-once` the call returned the field and the file, and the temporary file existed. The file
was in the list of that request and in no later list. `post-once` gave the same with `enable_post_data_reading`
off.

**Two calls.** In `put-twice` the first call returned the field and the file, and the second returned two empty
arrays. The file of 202 bytes was in the list of every later request, to the end of the run, on all 24 targets.

**A call after PHP has parsed the body.** In `post-once` at the defaults, `$_FILES` held the file and the call
returned two empty arrays. The file of 606 bytes was in the list of every later request, to the end of the run.
In `post-never`, the same request without the call, the file of 505 bytes was gone by the next request.

**A call that throws.** In `put-limit` the call threw `RequestParseBodyException` with the message
`Multipart body parts limit exceeded 1. To increase the limit change max_multipart_body_parts in php.ini.` The
file of 303 bytes was in the list taken after the throw, and in no later list.

**No call.** In `put-never` no file of 404 bytes was in any list. In `post-never` with
`enable_post_data_reading` off, `$_FILES` was empty and no file of 505 bytes was in any list.

**Nothing removed a file that was left.**

- The file of 202 bytes on all 24 targets, and the file of 606 bytes on the 12 targets at the defaults, were
  still listed after `end-script` and after the restart.
- In FrankenPHP's worker mode the worker's count of requests went back to 1 after `end-script`, and the files
  were still listed by the worker script that started next.
- `clear`, at the start of this run, removed files of 202 and 606 bytes at the defaults, and of 202 bytes with
  `enable_post_data_reading` off. Those are the sizes a run of this case leaves behind.