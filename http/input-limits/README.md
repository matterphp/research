# input-limits

## The question

What do each server and PHP do when a request passes one of PHP's input limits, and can PHP code tell that input
was dropped?

## Why it matters

The `matter/http` component has to record what a client sent. PHP drops input past `max_input_vars`,
`max_input_nesting_level` and `post_max_size`, and a server can refuse a request before PHP runs. The answer
shows what is left in each case, and what a script can check to learn that something is missing.

## Method

`test.php` writes each request below to a TCP socket on every server. Every line shown ends with CRLF, and a
blank line follows the last header. A body, where there is one, follows the blank line. Each line of a multipart
body also ends with CRLF. [test.php](test.php) defines the requests, and the list below is generated from it.
Where a request repeats one byte 64 times or more, the list shows the byte and a count. Where it holds 1,005
names, the list shows the first two and the last two.

A server can answer and close the connection before it has read a large request, and the close can discard the
answer before the client reads it. A request over 64 KiB that got nothing back was sent up to three more times.
A result of nothing sent is the result of all four sends.

No limit was changed. The `baseline` results list the settings each target ran with. Every target had
`max_input_vars` at 1000, `max_input_nesting_level` at 64, `post_max_size` at 8M, `display_errors` on and
`log_errors` off. Half of the targets run with `enable_post_data_reading` off, or with `http.raw_body` on for
RoadRunner. The Servers table marks them.

The requests are in four sets.

- **`vars`.** 1,005 names, `n0` to `n1004`, in a query string, a URL-encoded body and a multipart body. One
  request sends 1,000 names for comparison.
- **`nesting`.** Three names with 63, 64 and 65 keys in brackets, then a plain name.
- **`query`.** A query string of one name and one value, at twelve lengths from 1,024 bytes to 2,097,152 bytes,
  each twice the one before.
- **`body`.** A form body of 2 MiB and of 9 MiB, URL-encoded and multipart. nginx refuses a body over 1 MiB by
  default, and 9 MiB is over `post_max_size`.

The probe reports a summary of each superglobal, because a request here can hold a thousand names or megabytes.
An array of more than eight entries is reported as its count and its last name. A value of more than 64 bytes is
reported as its length. An array inside an array is reported as its depth.

The probe reports these signs that a script can see.

- **`error_get_last() at the start`.** The message of the last error, read before the probe does anything else.
- **Text before the report.** With `display_errors` on, PHP writes a warning into the response. The Response
  column quotes any text that came before the probe's report.

The probe also gives the same input to `parse_str()`: the query string, and `php://input` for a URL-encoded
`POST`. For `PUT` it calls `request_parse_body()` and leaves `php://input` unread. For each call it reports what
the call gave, the message of `error_get_last()` after it, and what the call printed.

RoadRunner fills no superglobal. For a query string the probe gives the `raw_query` field of the payload to
`parse_str()`. For a body it reports the length of the payload body. Where RoadRunner parsed the body, the probe
decodes the JSON and reports a summary of it. RoadRunner's JSON lists names in sorted order, so the last name of
1,005 is `n999`. With `http.raw_body` on, the probe gives a URL-encoded payload body to `parse_str()`.

<!-- requests -->

### `baseline`

A well-formed request, sent first. The PHP version and SAPI in the servers table are read from its report.

```http
GET /input-limits/probe.php HTTP/1.1
Host: research.test
X-Baseline: 1
Connection: close

```

### `vars-query-1000`

A query string with 1,000 names, `n0` to `n999`, each with an empty value. That is the default value of `max_input_vars`.

```http
GET /input-limits/probe.php?n0=&n1=&[n2 to n997, each in the same form]&n998=&n999= HTTP/1.1
Host: research.test
Connection: close

```

### `vars-query`

A query string with 1,005 names, `n0` to `n1004`, each with an empty value.

```http
GET /input-limits/probe.php?n0=&n1=&[n2 to n1002, each in the same form]&n1003=&n1004= HTTP/1.1
Host: research.test
Connection: close

```

### `vars-form`

The 1,005 names in a URL-encoded form body.

```http
POST /input-limits/probe.php HTTP/1.1
Host: research.test
Content-Type: application/x-www-form-urlencoded
Content-Length: 5924
Connection: close

n0=&n1=&[n2 to n1002, each in the same form]&n1003=&n1004=
```

### `vars-multipart`

The 1,005 names in a multipart form body, one part for each.

```http
POST /input-limits/probe.php HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 61214
Connection: close

--research
Content-Disposition: form-data; name="n0"


--research
Content-Disposition: form-data; name="n1"


[n2 to n1002, each in the same form]
--research
Content-Disposition: form-data; name="n1003"


--research
Content-Disposition: form-data; name="n1004"


--research--
```

### `vars-put-form`

The URL-encoded body of 1,005 names sent with `PUT`, where the probe calls `request_parse_body()`.

```http
PUT /input-limits/probe.php HTTP/1.1
Host: research.test
Content-Type: application/x-www-form-urlencoded
Content-Length: 5924
Connection: close

n0=&n1=&[n2 to n1002, each in the same form]&n1003=&n1004=
```

### `vars-put-multipart`

The multipart body of 1,005 names sent with `PUT`, where the probe calls `request_parse_body()`.

```http
PUT /input-limits/probe.php HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 61214
Connection: close

--research
Content-Disposition: form-data; name="n0"


--research
Content-Disposition: form-data; name="n1"


[n2 to n1002, each in the same form]
--research
Content-Disposition: form-data; name="n1003"


--research
Content-Disposition: form-data; name="n1004"


--research--
```

### `nesting-query`

Three names with 63, 64 and 65 keys in brackets, then a plain name, in a query string. The default value of `max_input_nesting_level` is 64.

```http
GET /input-limits/probe.php?x63[k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k]=keys-63&x64[k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k]=keys-64&x65[k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k]=keys-65&after=plain HTTP/1.1
Host: research.test
Connection: close

```

### `nesting-form`

The same four names in a URL-encoded form body.

```http
POST /input-limits/probe.php HTTP/1.1
Host: research.test
Content-Type: application/x-www-form-urlencoded
Content-Length: 623
Connection: close

x63[k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k]=keys-63&x64[k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k]=keys-64&x65[k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k]=keys-65&after=plain
```

### `nesting-multipart`

The same four names in a multipart form body.

```http
POST /input-limits/probe.php HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 858
Connection: close

--research
Content-Disposition: form-data; name="x63[k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k]"

keys-63
--research
Content-Disposition: form-data; name="x64[k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k]"

keys-64
--research
Content-Disposition: form-data; name="x65[k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k][k]"

keys-65
--research
Content-Disposition: form-data; name="after"

plain
--research--
```

### `query-1024`

A query string of 1,024 bytes: the name `q` and one value.

```http
GET /input-limits/probe.php?q=a[1022 times] HTTP/1.1
Host: research.test
Connection: close

```

### `query-2048`

A query string of 2,048 bytes: the name `q` and one value.

```http
GET /input-limits/probe.php?q=a[2046 times] HTTP/1.1
Host: research.test
Connection: close

```

### `query-4096`

A query string of 4,096 bytes: the name `q` and one value.

```http
GET /input-limits/probe.php?q=a[4094 times] HTTP/1.1
Host: research.test
Connection: close

```

### `query-8192`

A query string of 8,192 bytes: the name `q` and one value.

```http
GET /input-limits/probe.php?q=a[8190 times] HTTP/1.1
Host: research.test
Connection: close

```

### `query-16384`

A query string of 16,384 bytes: the name `q` and one value.

```http
GET /input-limits/probe.php?q=a[16382 times] HTTP/1.1
Host: research.test
Connection: close

```

### `query-32768`

A query string of 32,768 bytes: the name `q` and one value.

```http
GET /input-limits/probe.php?q=a[32766 times] HTTP/1.1
Host: research.test
Connection: close

```

### `query-65536`

A query string of 65,536 bytes: the name `q` and one value.

```http
GET /input-limits/probe.php?q=a[65534 times] HTTP/1.1
Host: research.test
Connection: close

```

### `query-131072`

A query string of 131,072 bytes: the name `q` and one value.

```http
GET /input-limits/probe.php?q=a[131070 times] HTTP/1.1
Host: research.test
Connection: close

```

### `query-262144`

A query string of 262,144 bytes: the name `q` and one value.

```http
GET /input-limits/probe.php?q=a[262142 times] HTTP/1.1
Host: research.test
Connection: close

```

### `query-524288`

A query string of 524,288 bytes: the name `q` and one value.

```http
GET /input-limits/probe.php?q=a[524286 times] HTTP/1.1
Host: research.test
Connection: close

```

### `query-1048576`

A query string of 1,048,576 bytes: the name `q` and one value.

```http
GET /input-limits/probe.php?q=a[1048574 times] HTTP/1.1
Host: research.test
Connection: close

```

### `query-2097152`

A query string of 2,097,152 bytes: the name `q` and one value.

```http
GET /input-limits/probe.php?q=a[2097150 times] HTTP/1.1
Host: research.test
Connection: close

```

### `body-form-2mib`

A URL-encoded form body of 2 MiB: the name `f` and one value.

```http
POST /input-limits/probe.php HTTP/1.1
Host: research.test
Content-Type: application/x-www-form-urlencoded
Content-Length: 2097152
Connection: close

f=a[2097150 times]
```

### `body-multipart-2mib`

A multipart form body of 2 MiB: one part with the name `f`.

```http
POST /input-limits/probe.php HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 2097152
Connection: close

--research
Content-Disposition: form-data; name="f"

a[2097080 times]
--research--
```

### `body-form-9mib`

A URL-encoded form body of 9 MiB: the name `f` and one value.

```http
POST /input-limits/probe.php HTTP/1.1
Host: research.test
Content-Type: application/x-www-form-urlencoded
Content-Length: 9437184
Connection: close

f=a[9437182 times]
```

### `body-multipart-9mib`

A multipart form body of 9 MiB: one part with the name `f`.

```http
POST /input-limits/probe.php HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 9437184
Connection: close

--research
Content-Disposition: form-data; name="f"

a[9437112 times]
--research--
```

<!-- /requests -->

## Results

<!-- results -->

Run on 2026-12-07 23:17 UTC with `php input-limits/test.php`. Every report is in [results.json](results.json) in full.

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
| `vars-query-1000` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `vars-query` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `vars-form` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `vars-multipart` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | 400 | 400 | **200** | **200** |
| `vars-put-form` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `vars-put-multipart` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | 400 | 400 | **200** | **200** |
| `nesting-query` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `nesting-form` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `nesting-multipart` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `query-1024` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `query-2048` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `query-4096` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `query-8192` | 414 | 414 | 414 | 414 | 414 | 414 | 414 | 414 | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | 414 | 414 | 414 | 414 | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `query-16384` | 414 | 414 | 414 | 414 | 414 | 414 | 414 | 414 | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | 414 | 414 | 414 | 414 | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `query-32768` | 414 | 414 | 414 | 414 | 414 | 414 | 414 | 414 | 431 | 431 | 431 | 431 | 431 | 431 | 431 | 431 | 414 | 414 | 414 | 414 | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `query-65536` | 414 | 414 | 414 | 414 | 414 | 414 | 414 | 414 | 431 | 431 | 431 | 431 | 431 | 431 | 431 | 431 | 414 | 414 | 414 | 414 | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `query-131072` | 414 | 414 | 414 | 414 | 414 | 414 | 414 | 414 | 431 | 431 | 431 | 431 | 431 | 431 | 431 | 431 | 414 | 414 | 414 | 414 | closed | closed | closed | closed | **200** | **200** | **200** | **200** |
| `query-262144` | 414 | 414 | 414 | 414 | 414 | 414 | 414 | 414 | 431 | 431 | 431 | 431 | 431 | 431 | 431 | 431 | 414 | 414 | 414 | 414 | closed | closed | closed | closed | **200** | **200** | **200** | **200** |
| `query-524288` | 414 | 414 | 414 | 414 | 414 | 414 | 414 | 414 | 431 | 431 | 431 | 431 | 431 | 431 | 431 | 431 | 414 | 414 | 414 | 414 | closed | closed | closed | closed | **200** | **200** | **200** | **200** |
| `query-1048576` | 414 | 414 | 414 | 414 | 414 | 414 | 414 | 414 | 431 | 431 | 431 | 431 | 431 | 431 | 431 | 431 | 414 | 414 | 414 | 414 | closed | closed | closed | closed | **200** | **200** | **200** | **200** |
| `query-2097152` | 414 | 414 | 414 | 414 | 414 | 414 | 414 | 414 | 431 | 431 | 431 | 431 | 431 | 431 | 431 | 431 | 414 | 414 | 414 | 414 | closed | closed | closed | closed | 431 | 431 | 431 | 431 |
| `body-form-2mib` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | 413 | 413 | 413 | 413 | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `body-multipart-2mib` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | 413 | 413 | 413 | 413 | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `body-form-9mib` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | 413 | 413 | 413 | 413 | **200** | 413 | **200** | 413 | **200** | **200** | **200** | **200** |
| `body-multipart-9mib` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | 413 | 413 | 413 | 413 | **200** | 413 | **200** | 413 | **200** | **200** | **200** | **200** |

### Results for `baseline`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"`<br>`error_get_last() at the start` = `null`<br>`settings` = `{"max_input_vars":"1000","max_input_nesting_level":"64","post_max_size":"8M","enable_post_data_reading":"1","display_errors":"1","log_errors":"0","error_log":""}` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"`<br>`error_get_last() at the start` = `null`<br>`settings` = `{"max_input_vars":"1000","max_input_nesting_level":"64","post_max_size":"8M","enable_post_data_reading":"1","display_errors":"1","log_errors":"0","error_log":""}` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"`<br>`error_get_last() at the start` = `null`<br>`settings` = `{"max_input_vars":"1000","max_input_nesting_level":"64","post_max_size":"8M","enable_post_data_reading":"0","display_errors":"1","log_errors":"0","error_log":""}` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"`<br>`error_get_last() at the start` = `null`<br>`settings` = `{"max_input_vars":"1000","max_input_nesting_level":"64","post_max_size":"8M","enable_post_data_reading":"0","display_errors":"1","log_errors":"0","error_log":""}` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"`<br>`error_get_last() at the start` = `null`<br>`settings` = `{"max_input_vars":"1000","max_input_nesting_level":"64","post_max_size":"8M","enable_post_data_reading":"1","display_errors":"1","log_errors":"0","error_log":""}` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"`<br>`error_get_last() at the start` = `null`<br>`settings` = `{"max_input_vars":"1000","max_input_nesting_level":"64","post_max_size":"8M","enable_post_data_reading":"1","display_errors":"1","log_errors":"0","error_log":""}` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"`<br>`error_get_last() at the start` = `null`<br>`settings` = `{"max_input_vars":"1000","max_input_nesting_level":"64","post_max_size":"8M","enable_post_data_reading":"0","display_errors":"1","log_errors":"0","error_log":""}` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"`<br>`error_get_last() at the start` = `null`<br>`settings` = `{"max_input_vars":"1000","max_input_nesting_level":"64","post_max_size":"8M","enable_post_data_reading":"0","display_errors":"1","log_errors":"0","error_log":""}` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"`<br>`error_get_last() at the start` = `null`<br>`settings` = `{"max_input_vars":"1000","max_input_nesting_level":"64","post_max_size":"8M","enable_post_data_reading":"1","display_errors":"1","log_errors":"0","error_log":""}` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"`<br>`error_get_last() at the start` = `null`<br>`settings` = `{"max_input_vars":"1000","max_input_nesting_level":"64","post_max_size":"8M","enable_post_data_reading":"1","display_errors":"1","log_errors":"0","error_log":""}` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"`<br>`error_get_last() at the start` = `null`<br>`settings` = `{"max_input_vars":"1000","max_input_nesting_level":"64","post_max_size":"8M","enable_post_data_reading":"0","display_errors":"1","log_errors":"0","error_log":""}` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"`<br>`error_get_last() at the start` = `null`<br>`settings` = `{"max_input_vars":"1000","max_input_nesting_level":"64","post_max_size":"8M","enable_post_data_reading":"0","display_errors":"1","log_errors":"0","error_log":""}` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"`<br>`error_get_last() at the start` = `null`<br>`settings` = `{"max_input_vars":"1000","max_input_nesting_level":"64","post_max_size":"8M","enable_post_data_reading":"1","display_errors":"1","log_errors":"0","error_log":""}` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"`<br>`error_get_last() at the start` = `null`<br>`settings` = `{"max_input_vars":"1000","max_input_nesting_level":"64","post_max_size":"8M","enable_post_data_reading":"1","display_errors":"1","log_errors":"0","error_log":""}` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"`<br>`error_get_last() at the start` = `null`<br>`settings` = `{"max_input_vars":"1000","max_input_nesting_level":"64","post_max_size":"8M","enable_post_data_reading":"0","display_errors":"1","log_errors":"0","error_log":""}` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"`<br>`error_get_last() at the start` = `null`<br>`settings` = `{"max_input_vars":"1000","max_input_nesting_level":"64","post_max_size":"8M","enable_post_data_reading":"0","display_errors":"1","log_errors":"0","error_log":""}` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"`<br>`error_get_last() at the start` = `null`<br>`settings` = `{"max_input_vars":"1000","max_input_nesting_level":"64","post_max_size":"8M","enable_post_data_reading":"1","display_errors":"1","log_errors":"0","error_log":""}` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"`<br>`error_get_last() at the start` = `null`<br>`settings` = `{"max_input_vars":"1000","max_input_nesting_level":"64","post_max_size":"8M","enable_post_data_reading":"1","display_errors":"1","log_errors":"0","error_log":""}` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"`<br>`error_get_last() at the start` = `null`<br>`settings` = `{"max_input_vars":"1000","max_input_nesting_level":"64","post_max_size":"8M","enable_post_data_reading":"0","display_errors":"1","log_errors":"0","error_log":""}` |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"`<br>`error_get_last() at the start` = `null`<br>`settings` = `{"max_input_vars":"1000","max_input_nesting_level":"64","post_max_size":"8M","enable_post_data_reading":"0","display_errors":"1","log_errors":"0","error_log":""}` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"`<br>`error_get_last() at the start` = `null`<br>`settings` = `{"max_input_vars":"1000","max_input_nesting_level":"64","post_max_size":"8M","enable_post_data_reading":"1","display_errors":"1","log_errors":"0","error_log":""}` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"`<br>`error_get_last() at the start` = `null`<br>`settings` = `{"max_input_vars":"1000","max_input_nesting_level":"64","post_max_size":"8M","enable_post_data_reading":"1","display_errors":"1","log_errors":"0","error_log":""}` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"`<br>`error_get_last() at the start` = `null`<br>`settings` = `{"max_input_vars":"1000","max_input_nesting_level":"64","post_max_size":"8M","enable_post_data_reading":"0","display_errors":"1","log_errors":"0","error_log":""}` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"`<br>`error_get_last() at the start` = `null`<br>`settings` = `{"max_input_vars":"1000","max_input_nesting_level":"64","post_max_size":"8M","enable_post_data_reading":"0","display_errors":"1","log_errors":"0","error_log":""}` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload header['X-Baseline']` = `["1"]`<br>`error_get_last() at the start` = `null`<br>`settings` = `{"max_input_vars":"1000","max_input_nesting_level":"64","post_max_size":"8M","enable_post_data_reading":"1","display_errors":"1","log_errors":"0","error_log":""}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload header['X-Baseline']` = `["1"]`<br>`error_get_last() at the start` = `null`<br>`settings` = `{"max_input_vars":"1000","max_input_nesting_level":"64","post_max_size":"8M","enable_post_data_reading":"1","display_errors":"1","log_errors":"0","error_log":""}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload header['X-Baseline']` = `["1"]`<br>`error_get_last() at the start` = `null`<br>`settings` = `{"max_input_vars":"1000","max_input_nesting_level":"64","post_max_size":"8M","enable_post_data_reading":"1","display_errors":"1","log_errors":"0","error_log":""}` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload header['X-Baseline']` = `["1"]`<br>`error_get_last() at the start` = `null`<br>`settings` = `{"max_input_vars":"1000","max_input_nesting_level":"64","post_max_size":"8M","enable_post_data_reading":"1","display_errors":"1","log_errors":"0","error_log":""}` |

### Results for `vars-query-1000`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `"1000 entries, the last is n999"`<br>`parse_str() of the query string` = `{"gave":"1000 entries, the last is n999","error_get_last()":null,"printed":""}` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `"1000 entries, the last is n999"`<br>`parse_str() of the query string` = `{"gave":"1000 entries, the last is n999","error_get_last()":null,"printed":""}` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `"1000 entries, the last is n999"`<br>`parse_str() of the query string` = `{"gave":"1000 entries, the last is n999","error_get_last()":null,"printed":""}` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `"1000 entries, the last is n999"`<br>`parse_str() of the query string` = `{"gave":"1000 entries, the last is n999","error_get_last()":null,"printed":""}` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `"1000 entries, the last is n999"`<br>`parse_str() of the query string` = `{"gave":"1000 entries, the last is n999","error_get_last()":null,"printed":""}` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `"1000 entries, the last is n999"`<br>`parse_str() of the query string` = `{"gave":"1000 entries, the last is n999","error_get_last()":null,"printed":""}` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `"1000 entries, the last is n999"`<br>`parse_str() of the query string` = `{"gave":"1000 entries, the last is n999","error_get_last()":null,"printed":""}` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `"1000 entries, the last is n999"`<br>`parse_str() of the query string` = `{"gave":"1000 entries, the last is n999","error_get_last()":null,"printed":""}` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `"1000 entries, the last is n999"`<br>`parse_str() of the query string` = `{"gave":"1000 entries, the last is n999","error_get_last()":null,"printed":""}` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `"1000 entries, the last is n999"`<br>`parse_str() of the query string` = `{"gave":"1000 entries, the last is n999","error_get_last()":null,"printed":""}` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `"1000 entries, the last is n999"`<br>`parse_str() of the query string` = `{"gave":"1000 entries, the last is n999","error_get_last()":null,"printed":""}` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `"1000 entries, the last is n999"`<br>`parse_str() of the query string` = `{"gave":"1000 entries, the last is n999","error_get_last()":null,"printed":""}` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `"1000 entries, the last is n999"`<br>`parse_str() of the query string` = `{"gave":"1000 entries, the last is n999","error_get_last()":null,"printed":""}` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `"1000 entries, the last is n999"`<br>`parse_str() of the query string` = `{"gave":"1000 entries, the last is n999","error_get_last()":null,"printed":""}` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `"1000 entries, the last is n999"`<br>`parse_str() of the query string` = `{"gave":"1000 entries, the last is n999","error_get_last()":null,"printed":""}` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `"1000 entries, the last is n999"`<br>`parse_str() of the query string` = `{"gave":"1000 entries, the last is n999","error_get_last()":null,"printed":""}` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `"1000 entries, the last is n999"`<br>`parse_str() of the query string` = `{"gave":"1000 entries, the last is n999","error_get_last()":null,"printed":""}` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `"1000 entries, the last is n999"`<br>`parse_str() of the query string` = `{"gave":"1000 entries, the last is n999","error_get_last()":null,"printed":""}` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `"1000 entries, the last is n999"`<br>`parse_str() of the query string` = `{"gave":"1000 entries, the last is n999","error_get_last()":null,"printed":""}` |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `"1000 entries, the last is n999"`<br>`parse_str() of the query string` = `{"gave":"1000 entries, the last is n999","error_get_last()":null,"printed":""}` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `"1000 entries, the last is n999"`<br>`parse_str() of the query string` = `{"gave":"1000 entries, the last is n999","error_get_last()":null,"printed":""}` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `"1000 entries, the last is n999"`<br>`parse_str() of the query string` = `{"gave":"1000 entries, the last is n999","error_get_last()":null,"printed":""}` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `"1000 entries, the last is n999"`<br>`parse_str() of the query string` = `{"gave":"1000 entries, the last is n999","error_get_last()":null,"printed":""}` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `"1000 entries, the last is n999"`<br>`parse_str() of the query string` = `{"gave":"1000 entries, the last is n999","error_get_last()":null,"printed":""}` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`parse_str() of the query string` = `{"gave":"1000 entries, the last is n999","error_get_last()":null,"printed":""}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`parse_str() of the query string` = `{"gave":"1000 entries, the last is n999","error_get_last()":null,"printed":""}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`parse_str() of the query string` = `{"gave":"1000 entries, the last is n999","error_get_last()":null,"printed":""}` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`parse_str() of the query string` = `{"gave":"1000 entries, the last is n999","error_get_last()":null,"printed":""}` |

### Results for `vars-query`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini. in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."`<br>`$_GET` = `"1000 entries, the last is n999"`<br>`parse_str() of the query string` = `{"gave":"1000 entries, the last is n999","error_get_last()":"parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini. in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."`<br>`$_GET` = `"1000 entries, the last is n999"`<br>`parse_str() of the query string` = `{"gave":"1000 entries, the last is n999","error_get_last()":"parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini. in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."`<br>`$_GET` = `"1000 entries, the last is n999"`<br>`parse_str() of the query string` = `{"gave":"1000 entries, the last is n999","error_get_last()":"parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini. in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."`<br>`$_GET` = `"1000 entries, the last is n999"`<br>`parse_str() of the query string` = `{"gave":"1000 entries, the last is n999","error_get_last()":"parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini. in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."`<br>`$_GET` = `"1000 entries, the last is n999"`<br>`parse_str() of the query string` = `{"gave":"1000 entries, the last is n999","error_get_last()":"parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini. in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."`<br>`$_GET` = `"1000 entries, the last is n999"`<br>`parse_str() of the query string` = `{"gave":"1000 entries, the last is n999","error_get_last()":"parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini. in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."`<br>`$_GET` = `"1000 entries, the last is n999"`<br>`parse_str() of the query string` = `{"gave":"1000 entries, the last is n999","error_get_last()":"parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini. in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."`<br>`$_GET` = `"1000 entries, the last is n999"`<br>`parse_str() of the query string` = `{"gave":"1000 entries, the last is n999","error_get_last()":"parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini. in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."`<br>`$_GET` = `"1000 entries, the last is n999"`<br>`parse_str() of the query string` = `{"gave":"1000 entries, the last is n999","error_get_last()":"parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini. in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."`<br>`$_GET` = `"1000 entries, the last is n999"`<br>`parse_str() of the query string` = `{"gave":"1000 entries, the last is n999","error_get_last()":"parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini. in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."`<br>`$_GET` = `"1000 entries, the last is n999"`<br>`parse_str() of the query string` = `{"gave":"1000 entries, the last is n999","error_get_last()":"parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini. in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."`<br>`$_GET` = `"1000 entries, the last is n999"`<br>`parse_str() of the query string` = `{"gave":"1000 entries, the last is n999","error_get_last()":"parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK`, with `Warning: frankenphp_handle_request(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini. in /app/servers/frankenphp-worker/worker.php on line 24` before the report | yes | `error_get_last() at the start` = `"frankenphp_handle_request(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."`<br>`$_GET` = `"1000 entries, the last is n999"`<br>`parse_str() of the query string` = `{"gave":"1000 entries, the last is n999","error_get_last()":"parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK`, with `Warning: frankenphp_handle_request(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini. in /app/servers/frankenphp-worker/worker.php on line 24` before the report | yes | `error_get_last() at the start` = `"frankenphp_handle_request(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."`<br>`$_GET` = `"1000 entries, the last is n999"`<br>`parse_str() of the query string` = `{"gave":"1000 entries, the last is n999","error_get_last()":"parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK`, with `Warning: frankenphp_handle_request(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini. in /app/servers/frankenphp-worker/worker.php on line 24` before the report | yes | `error_get_last() at the start` = `"frankenphp_handle_request(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."`<br>`$_GET` = `"1000 entries, the last is n999"`<br>`parse_str() of the query string` = `{"gave":"1000 entries, the last is n999","error_get_last()":"parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK`, with `Warning: frankenphp_handle_request(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini. in /app/servers/frankenphp-worker/worker.php on line 24` before the report | yes | `error_get_last() at the start` = `"frankenphp_handle_request(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."`<br>`$_GET` = `"1000 entries, the last is n999"`<br>`parse_str() of the query string` = `{"gave":"1000 entries, the last is n999","error_get_last()":"parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini. in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."`<br>`$_GET` = `"1000 entries, the last is n999"`<br>`parse_str() of the query string` = `{"gave":"1000 entries, the last is n999","error_get_last()":"parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini. in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."`<br>`$_GET` = `"1000 entries, the last is n999"`<br>`parse_str() of the query string` = `{"gave":"1000 entries, the last is n999","error_get_last()":"parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini. in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."`<br>`$_GET` = `"1000 entries, the last is n999"`<br>`parse_str() of the query string` = `{"gave":"1000 entries, the last is n999","error_get_last()":"parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini. in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."`<br>`$_GET` = `"1000 entries, the last is n999"`<br>`parse_str() of the query string` = `{"gave":"1000 entries, the last is n999","error_get_last()":"parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini. in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."`<br>`$_GET` = `"1000 entries, the last is n999"`<br>`parse_str() of the query string` = `{"gave":"1000 entries, the last is n999","error_get_last()":"parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini. in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."`<br>`$_GET` = `"1000 entries, the last is n999"`<br>`parse_str() of the query string` = `{"gave":"1000 entries, the last is n999","error_get_last()":"parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini. in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."`<br>`$_GET` = `"1000 entries, the last is n999"`<br>`parse_str() of the query string` = `{"gave":"1000 entries, the last is n999","error_get_last()":"parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini. in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."`<br>`$_GET` = `"1000 entries, the last is n999"`<br>`parse_str() of the query string` = `{"gave":"1000 entries, the last is n999","error_get_last()":"parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`parse_str() of the query string` = `{"gave":"1000 entries, the last is n999","error_get_last()":"parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`parse_str() of the query string` = `{"gave":"1000 entries, the last is n999","error_get_last()":"parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`parse_str() of the query string` = `{"gave":"1000 entries, the last is n999","error_get_last()":"parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`parse_str() of the query string` = `{"gave":"1000 entries, the last is n999","error_get_last()":"parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |

### Results for `vars-form`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini. in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."`<br>`$_POST` = `"1001 entries, the last is n1000"`<br>`php://input` = `"5924 bytes"`<br>`parse_str() of php://input` = `{"gave":"1000 entries, the last is n999","error_get_last()":"parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini. in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."`<br>`$_POST` = `"1001 entries, the last is n1000"`<br>`php://input` = `"5924 bytes"`<br>`parse_str() of php://input` = `{"gave":"1000 entries, the last is n999","error_get_last()":"parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"5924 bytes"`<br>`parse_str() of php://input` = `{"gave":"1000 entries, the last is n999","error_get_last()":"parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"5924 bytes"`<br>`parse_str() of php://input` = `{"gave":"1000 entries, the last is n999","error_get_last()":"parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini. in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."`<br>`$_POST` = `"1001 entries, the last is n1000"`<br>`php://input` = `"5924 bytes"`<br>`parse_str() of php://input` = `{"gave":"1000 entries, the last is n999","error_get_last()":"parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini. in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."`<br>`$_POST` = `"1001 entries, the last is n1000"`<br>`php://input` = `"5924 bytes"`<br>`parse_str() of php://input` = `{"gave":"1000 entries, the last is n999","error_get_last()":"parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"5924 bytes"`<br>`parse_str() of php://input` = `{"gave":"1000 entries, the last is n999","error_get_last()":"parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"5924 bytes"`<br>`parse_str() of php://input` = `{"gave":"1000 entries, the last is n999","error_get_last()":"parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini. in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."`<br>`$_POST` = `"1001 entries, the last is n1000"`<br>`php://input` = `"5924 bytes"`<br>`parse_str() of php://input` = `{"gave":"1000 entries, the last is n999","error_get_last()":"parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini. in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."`<br>`$_POST` = `"1001 entries, the last is n1000"`<br>`php://input` = `"5924 bytes"`<br>`parse_str() of php://input` = `{"gave":"1000 entries, the last is n999","error_get_last()":"parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"5924 bytes"`<br>`parse_str() of php://input` = `{"gave":"1000 entries, the last is n999","error_get_last()":"parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"5924 bytes"`<br>`parse_str() of php://input` = `{"gave":"1000 entries, the last is n999","error_get_last()":"parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK`, with `Warning: frankenphp_handle_request(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini. in /app/servers/frankenphp-worker/worker.php on line 24` before the report | yes | `error_get_last() at the start` = `"frankenphp_handle_request(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."`<br>`$_POST` = `"1001 entries, the last is n1000"`<br>`php://input` = `"5924 bytes"`<br>`parse_str() of php://input` = `{"gave":"1000 entries, the last is n999","error_get_last()":"parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK`, with `Warning: frankenphp_handle_request(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini. in /app/servers/frankenphp-worker/worker.php on line 24` before the report | yes | `error_get_last() at the start` = `"frankenphp_handle_request(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."`<br>`$_POST` = `"1001 entries, the last is n1000"`<br>`php://input` = `"5924 bytes"`<br>`parse_str() of php://input` = `{"gave":"1000 entries, the last is n999","error_get_last()":"parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"5924 bytes"`<br>`parse_str() of php://input` = `{"gave":"1000 entries, the last is n999","error_get_last()":"parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"5924 bytes"`<br>`parse_str() of php://input` = `{"gave":"1000 entries, the last is n999","error_get_last()":"parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini. in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."`<br>`$_POST` = `"1001 entries, the last is n1000"`<br>`php://input` = `"5924 bytes"`<br>`parse_str() of php://input` = `{"gave":"1000 entries, the last is n999","error_get_last()":"parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini. in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."`<br>`$_POST` = `"1001 entries, the last is n1000"`<br>`php://input` = `"5924 bytes"`<br>`parse_str() of php://input` = `{"gave":"1000 entries, the last is n999","error_get_last()":"parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"5924 bytes"`<br>`parse_str() of php://input` = `{"gave":"1000 entries, the last is n999","error_get_last()":"parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"5924 bytes"`<br>`parse_str() of php://input` = `{"gave":"1000 entries, the last is n999","error_get_last()":"parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini. in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."`<br>`$_POST` = `"1001 entries, the last is n1000"`<br>`php://input` = `"5924 bytes"`<br>`parse_str() of php://input` = `{"gave":"1000 entries, the last is n999","error_get_last()":"parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini. in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."`<br>`$_POST` = `"1001 entries, the last is n1000"`<br>`php://input` = `"5924 bytes"`<br>`parse_str() of php://input` = `{"gave":"1000 entries, the last is n999","error_get_last()":"parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"5924 bytes"`<br>`parse_str() of php://input` = `{"gave":"1000 entries, the last is n999","error_get_last()":"parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"5924 bytes"`<br>`parse_str() of php://input` = `{"gave":"1000 entries, the last is n999","error_get_last()":"parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`error_get_last() at the start` = `null`<br>`payload body` = `"9946 bytes"`<br>`payload body, decoded` = `"1005 entries, the last is n999"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`error_get_last() at the start` = `null`<br>`payload body` = `"9946 bytes"`<br>`payload body, decoded` = `"1005 entries, the last is n999"` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`error_get_last() at the start` = `null`<br>`payload body` = `"5924 bytes"`<br>`parse_str() of the payload body` = `{"gave":"1000 entries, the last is n999","error_get_last()":"parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`error_get_last() at the start` = `null`<br>`payload body` = `"5924 bytes"`<br>`parse_str() of the payload body` = `{"gave":"1000 entries, the last is n999","error_get_last()":"parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |

### Results for `vars-multipart`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini. in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."`<br>`$_POST` = `"1000 entries, the last is n999"`<br>`php://input` = `"0 bytes"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini. in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."`<br>`$_POST` = `"1000 entries, the last is n999"`<br>`php://input` = `"0 bytes"` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"61214 bytes"` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"61214 bytes"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini. in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."`<br>`$_POST` = `"1000 entries, the last is n999"`<br>`php://input` = `"0 bytes"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini. in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."`<br>`$_POST` = `"1000 entries, the last is n999"`<br>`php://input` = `"0 bytes"` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"61214 bytes"` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"61214 bytes"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini. in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."`<br>`$_POST` = `"1000 entries, the last is n999"`<br>`php://input` = `"0 bytes"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini. in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."`<br>`$_POST` = `"1000 entries, the last is n999"`<br>`php://input` = `"0 bytes"` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"61214 bytes"` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"61214 bytes"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK`, with `Warning: frankenphp_handle_request(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini. in /app/servers/frankenphp-worker/worker.php on line 24` before the report | yes | `error_get_last() at the start` = `"frankenphp_handle_request(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."`<br>`$_POST` = `"1000 entries, the last is n999"`<br>`php://input` = `"0 bytes"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK`, with `Warning: frankenphp_handle_request(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini. in /app/servers/frankenphp-worker/worker.php on line 24` before the report | yes | `error_get_last() at the start` = `"frankenphp_handle_request(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."`<br>`$_POST` = `"1000 entries, the last is n999"`<br>`php://input` = `"0 bytes"` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"61214 bytes"` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"61214 bytes"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini. in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."`<br>`$_POST` = `"1000 entries, the last is n999"`<br>`php://input` = `"0 bytes"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini. in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."`<br>`$_POST` = `"1000 entries, the last is n999"`<br>`php://input` = `"0 bytes"` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"61214 bytes"` |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"61214 bytes"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini. in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."`<br>`$_POST` = `"1000 entries, the last is n999"`<br>`php://input` = `"0 bytes"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini. in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."`<br>`$_POST` = `"1000 entries, the last is n999"`<br>`php://input` = `"0 bytes"` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"61214 bytes"` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"61214 bytes"` |
| `roadrunner-8.5` | `HTTP/1.1 400 Bad Request` | no |  |
| `roadrunner-8.6` | `HTTP/1.1 400 Bad Request` | no |  |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`error_get_last() at the start` = `null`<br>`payload body` = `"61214 bytes"` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`error_get_last() at the start` = `null`<br>`payload body` = `"61214 bytes"` |

### Results for `vars-put-form`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`request_parse_body()` = `{"gave":"1001 entries, the last is n1000","error_get_last()":"request_parse_body(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: request_parse_body(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`request_parse_body()` = `{"gave":"1001 entries, the last is n1000","error_get_last()":"request_parse_body(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: request_parse_body(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`request_parse_body()` = `{"gave":"1001 entries, the last is n1000","error_get_last()":"request_parse_body(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: request_parse_body(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`request_parse_body()` = `{"gave":"1001 entries, the last is n1000","error_get_last()":"request_parse_body(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: request_parse_body(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`request_parse_body()` = `{"gave":"1001 entries, the last is n1000","error_get_last()":"request_parse_body(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: request_parse_body(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`request_parse_body()` = `{"gave":"1001 entries, the last is n1000","error_get_last()":"request_parse_body(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: request_parse_body(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`request_parse_body()` = `{"gave":"1001 entries, the last is n1000","error_get_last()":"request_parse_body(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: request_parse_body(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`request_parse_body()` = `{"gave":"1001 entries, the last is n1000","error_get_last()":"request_parse_body(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: request_parse_body(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`request_parse_body()` = `{"gave":"1001 entries, the last is n1000","error_get_last()":"request_parse_body(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: request_parse_body(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`request_parse_body()` = `{"gave":"1001 entries, the last is n1000","error_get_last()":"request_parse_body(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: request_parse_body(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`request_parse_body()` = `{"gave":"1001 entries, the last is n1000","error_get_last()":"request_parse_body(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: request_parse_body(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`request_parse_body()` = `{"gave":"1001 entries, the last is n1000","error_get_last()":"request_parse_body(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: request_parse_body(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`request_parse_body()` = `{"gave":"1001 entries, the last is n1000","error_get_last()":"request_parse_body(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: request_parse_body(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`request_parse_body()` = `{"gave":"1001 entries, the last is n1000","error_get_last()":"request_parse_body(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: request_parse_body(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`request_parse_body()` = `{"gave":"1001 entries, the last is n1000","error_get_last()":"request_parse_body(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: request_parse_body(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`request_parse_body()` = `{"gave":"1001 entries, the last is n1000","error_get_last()":"request_parse_body(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: request_parse_body(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`request_parse_body()` = `{"gave":"1001 entries, the last is n1000","error_get_last()":"request_parse_body(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: request_parse_body(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`request_parse_body()` = `{"gave":"1001 entries, the last is n1000","error_get_last()":"request_parse_body(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: request_parse_body(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`request_parse_body()` = `{"gave":"1001 entries, the last is n1000","error_get_last()":"request_parse_body(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: request_parse_body(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`request_parse_body()` = `{"gave":"1001 entries, the last is n1000","error_get_last()":"request_parse_body(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: request_parse_body(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`request_parse_body()` = `{"gave":"1001 entries, the last is n1000","error_get_last()":"request_parse_body(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: request_parse_body(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`request_parse_body()` = `{"gave":"1001 entries, the last is n1000","error_get_last()":"request_parse_body(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: request_parse_body(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`request_parse_body()` = `{"gave":"1001 entries, the last is n1000","error_get_last()":"request_parse_body(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: request_parse_body(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`request_parse_body()` = `{"gave":"1001 entries, the last is n1000","error_get_last()":"request_parse_body(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: request_parse_body(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`error_get_last() at the start` = `null`<br>`payload body` = `"9946 bytes"`<br>`payload body, decoded` = `"1005 entries, the last is n999"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`error_get_last() at the start` = `null`<br>`payload body` = `"9946 bytes"`<br>`payload body, decoded` = `"1005 entries, the last is n999"` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`error_get_last() at the start` = `null`<br>`payload body` = `"5924 bytes"`<br>`parse_str() of the payload body` = `{"gave":"1000 entries, the last is n999","error_get_last()":"parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`error_get_last() at the start` = `null`<br>`payload body` = `"5924 bytes"`<br>`parse_str() of the payload body` = `{"gave":"1000 entries, the last is n999","error_get_last()":"parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.","printed":"Warning: parse_str(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."}` |

### Results for `vars-put-multipart`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`request_parse_body()` = `{"gave":{"threw":"RequestParseBodyException","message":"Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."},"error_get_last()":null,"printed":""}` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`request_parse_body()` = `{"gave":{"threw":"RequestParseBodyException","message":"Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."},"error_get_last()":null,"printed":""}` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`request_parse_body()` = `{"gave":{"threw":"RequestParseBodyException","message":"Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."},"error_get_last()":null,"printed":""}` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`request_parse_body()` = `{"gave":{"threw":"RequestParseBodyException","message":"Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."},"error_get_last()":null,"printed":""}` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`request_parse_body()` = `{"gave":{"threw":"RequestParseBodyException","message":"Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."},"error_get_last()":null,"printed":""}` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`request_parse_body()` = `{"gave":{"threw":"RequestParseBodyException","message":"Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."},"error_get_last()":null,"printed":""}` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`request_parse_body()` = `{"gave":{"threw":"RequestParseBodyException","message":"Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."},"error_get_last()":null,"printed":""}` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`request_parse_body()` = `{"gave":{"threw":"RequestParseBodyException","message":"Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."},"error_get_last()":null,"printed":""}` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`request_parse_body()` = `{"gave":{"threw":"RequestParseBodyException","message":"Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."},"error_get_last()":null,"printed":""}` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`request_parse_body()` = `{"gave":{"threw":"RequestParseBodyException","message":"Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."},"error_get_last()":null,"printed":""}` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`request_parse_body()` = `{"gave":{"threw":"RequestParseBodyException","message":"Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."},"error_get_last()":null,"printed":""}` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`request_parse_body()` = `{"gave":{"threw":"RequestParseBodyException","message":"Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."},"error_get_last()":null,"printed":""}` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`request_parse_body()` = `{"gave":{"threw":"RequestParseBodyException","message":"Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."},"error_get_last()":null,"printed":""}` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`request_parse_body()` = `{"gave":{"threw":"RequestParseBodyException","message":"Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."},"error_get_last()":null,"printed":""}` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`request_parse_body()` = `{"gave":{"threw":"RequestParseBodyException","message":"Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."},"error_get_last()":null,"printed":""}` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`request_parse_body()` = `{"gave":{"threw":"RequestParseBodyException","message":"Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."},"error_get_last()":null,"printed":""}` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`request_parse_body()` = `{"gave":{"threw":"RequestParseBodyException","message":"Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."},"error_get_last()":null,"printed":""}` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`request_parse_body()` = `{"gave":{"threw":"RequestParseBodyException","message":"Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."},"error_get_last()":null,"printed":""}` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`request_parse_body()` = `{"gave":{"threw":"RequestParseBodyException","message":"Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."},"error_get_last()":null,"printed":""}` |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`request_parse_body()` = `{"gave":{"threw":"RequestParseBodyException","message":"Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."},"error_get_last()":null,"printed":""}` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`request_parse_body()` = `{"gave":{"threw":"RequestParseBodyException","message":"Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."},"error_get_last()":null,"printed":""}` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`request_parse_body()` = `{"gave":{"threw":"RequestParseBodyException","message":"Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."},"error_get_last()":null,"printed":""}` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`request_parse_body()` = `{"gave":{"threw":"RequestParseBodyException","message":"Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."},"error_get_last()":null,"printed":""}` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`request_parse_body()` = `{"gave":{"threw":"RequestParseBodyException","message":"Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini."},"error_get_last()":null,"printed":""}` |
| `roadrunner-8.5` | `HTTP/1.1 400 Bad Request` | no |  |
| `roadrunner-8.6` | `HTTP/1.1 400 Bad Request` | no |  |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`error_get_last() at the start` = `null`<br>`payload body` = `"61214 bytes"` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`error_get_last() at the start` = `null`<br>`payload body` = `"61214 bytes"` |

### Results for `nesting-query`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"}`<br>`parse_str() of the query string` = `{"gave":{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"},"error_get_last()":null,"printed":""}` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"}`<br>`parse_str() of the query string` = `{"gave":{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"},"error_get_last()":null,"printed":""}` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"}`<br>`parse_str() of the query string` = `{"gave":{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"},"error_get_last()":null,"printed":""}` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"}`<br>`parse_str() of the query string` = `{"gave":{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"},"error_get_last()":null,"printed":""}` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"}`<br>`parse_str() of the query string` = `{"gave":{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"},"error_get_last()":null,"printed":""}` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"}`<br>`parse_str() of the query string` = `{"gave":{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"},"error_get_last()":null,"printed":""}` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"}`<br>`parse_str() of the query string` = `{"gave":{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"},"error_get_last()":null,"printed":""}` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"}`<br>`parse_str() of the query string` = `{"gave":{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"},"error_get_last()":null,"printed":""}` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"}`<br>`parse_str() of the query string` = `{"gave":{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"},"error_get_last()":null,"printed":""}` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"}`<br>`parse_str() of the query string` = `{"gave":{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"},"error_get_last()":null,"printed":""}` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"}`<br>`parse_str() of the query string` = `{"gave":{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"},"error_get_last()":null,"printed":""}` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"}`<br>`parse_str() of the query string` = `{"gave":{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"},"error_get_last()":null,"printed":""}` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"}`<br>`parse_str() of the query string` = `{"gave":{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"},"error_get_last()":null,"printed":""}` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"}`<br>`parse_str() of the query string` = `{"gave":{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"},"error_get_last()":null,"printed":""}` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"}`<br>`parse_str() of the query string` = `{"gave":{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"},"error_get_last()":null,"printed":""}` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"}`<br>`parse_str() of the query string` = `{"gave":{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"},"error_get_last()":null,"printed":""}` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"}`<br>`parse_str() of the query string` = `{"gave":{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"},"error_get_last()":null,"printed":""}` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"}`<br>`parse_str() of the query string` = `{"gave":{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"},"error_get_last()":null,"printed":""}` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"}`<br>`parse_str() of the query string` = `{"gave":{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"},"error_get_last()":null,"printed":""}` |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"}`<br>`parse_str() of the query string` = `{"gave":{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"},"error_get_last()":null,"printed":""}` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"}`<br>`parse_str() of the query string` = `{"gave":{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"},"error_get_last()":null,"printed":""}` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"}`<br>`parse_str() of the query string` = `{"gave":{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"},"error_get_last()":null,"printed":""}` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"}`<br>`parse_str() of the query string` = `{"gave":{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"},"error_get_last()":null,"printed":""}` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"}`<br>`parse_str() of the query string` = `{"gave":{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"},"error_get_last()":null,"printed":""}` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`parse_str() of the query string` = `{"gave":{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"},"error_get_last()":null,"printed":""}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`parse_str() of the query string` = `{"gave":{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"},"error_get_last()":null,"printed":""}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`parse_str() of the query string` = `{"gave":{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"},"error_get_last()":null,"printed":""}` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`parse_str() of the query string` = `{"gave":{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"},"error_get_last()":null,"printed":""}` |

### Results for `nesting-form`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"}`<br>`php://input` = `"623 bytes"`<br>`parse_str() of php://input` = `{"gave":{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"},"error_get_last()":null,"printed":""}` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"}`<br>`php://input` = `"623 bytes"`<br>`parse_str() of php://input` = `{"gave":{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"},"error_get_last()":null,"printed":""}` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"623 bytes"`<br>`parse_str() of php://input` = `{"gave":{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"},"error_get_last()":null,"printed":""}` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"623 bytes"`<br>`parse_str() of php://input` = `{"gave":{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"},"error_get_last()":null,"printed":""}` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"}`<br>`php://input` = `"623 bytes"`<br>`parse_str() of php://input` = `{"gave":{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"},"error_get_last()":null,"printed":""}` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"}`<br>`php://input` = `"623 bytes"`<br>`parse_str() of php://input` = `{"gave":{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"},"error_get_last()":null,"printed":""}` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"623 bytes"`<br>`parse_str() of php://input` = `{"gave":{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"},"error_get_last()":null,"printed":""}` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"623 bytes"`<br>`parse_str() of php://input` = `{"gave":{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"},"error_get_last()":null,"printed":""}` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"}`<br>`php://input` = `"623 bytes"`<br>`parse_str() of php://input` = `{"gave":{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"},"error_get_last()":null,"printed":""}` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"}`<br>`php://input` = `"623 bytes"`<br>`parse_str() of php://input` = `{"gave":{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"},"error_get_last()":null,"printed":""}` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"623 bytes"`<br>`parse_str() of php://input` = `{"gave":{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"},"error_get_last()":null,"printed":""}` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"623 bytes"`<br>`parse_str() of php://input` = `{"gave":{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"},"error_get_last()":null,"printed":""}` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"}`<br>`php://input` = `"623 bytes"`<br>`parse_str() of php://input` = `{"gave":{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"},"error_get_last()":null,"printed":""}` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"}`<br>`php://input` = `"623 bytes"`<br>`parse_str() of php://input` = `{"gave":{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"},"error_get_last()":null,"printed":""}` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"623 bytes"`<br>`parse_str() of php://input` = `{"gave":{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"},"error_get_last()":null,"printed":""}` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"623 bytes"`<br>`parse_str() of php://input` = `{"gave":{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"},"error_get_last()":null,"printed":""}` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"}`<br>`php://input` = `"623 bytes"`<br>`parse_str() of php://input` = `{"gave":{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"},"error_get_last()":null,"printed":""}` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"}`<br>`php://input` = `"623 bytes"`<br>`parse_str() of php://input` = `{"gave":{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"},"error_get_last()":null,"printed":""}` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"623 bytes"`<br>`parse_str() of php://input` = `{"gave":{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"},"error_get_last()":null,"printed":""}` |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"623 bytes"`<br>`parse_str() of php://input` = `{"gave":{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"},"error_get_last()":null,"printed":""}` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"}`<br>`php://input` = `"623 bytes"`<br>`parse_str() of php://input` = `{"gave":{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"},"error_get_last()":null,"printed":""}` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"}`<br>`php://input` = `"623 bytes"`<br>`parse_str() of php://input` = `{"gave":{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"},"error_get_last()":null,"printed":""}` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"623 bytes"`<br>`parse_str() of php://input` = `{"gave":{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"},"error_get_last()":null,"printed":""}` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"623 bytes"`<br>`parse_str() of php://input` = `{"gave":{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"},"error_get_last()":null,"printed":""}` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`error_get_last() at the start` = `null`<br>`payload body` = `"1217 bytes"`<br>`payload body, decoded` = `{"after":"plain","x63":"array, 63 deep","x64":"array, 64 deep","x65":"array, 65 deep"}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`error_get_last() at the start` = `null`<br>`payload body` = `"1217 bytes"`<br>`payload body, decoded` = `{"after":"plain","x63":"array, 63 deep","x64":"array, 64 deep","x65":"array, 65 deep"}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`error_get_last() at the start` = `null`<br>`payload body` = `"623 bytes"`<br>`parse_str() of the payload body` = `{"gave":{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"},"error_get_last()":null,"printed":""}` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`error_get_last() at the start` = `null`<br>`payload body` = `"623 bytes"`<br>`parse_str() of the payload body` = `{"gave":{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"},"error_get_last()":null,"printed":""}` |

### Results for `nesting-multipart`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"}`<br>`php://input` = `"0 bytes"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"}`<br>`php://input` = `"0 bytes"` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"858 bytes"` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"858 bytes"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"}`<br>`php://input` = `"0 bytes"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"}`<br>`php://input` = `"0 bytes"` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"858 bytes"` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"858 bytes"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"}`<br>`php://input` = `"0 bytes"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"}`<br>`php://input` = `"0 bytes"` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"858 bytes"` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"858 bytes"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"}`<br>`php://input` = `"0 bytes"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"}`<br>`php://input` = `"0 bytes"` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"858 bytes"` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"858 bytes"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"}`<br>`php://input` = `"0 bytes"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"}`<br>`php://input` = `"0 bytes"` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"858 bytes"` |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"858 bytes"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"}`<br>`php://input` = `"0 bytes"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `{"x63":"array, 63 deep","x64":"array, 64 deep","after":"plain"}`<br>`php://input` = `"0 bytes"` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"858 bytes"` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"858 bytes"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`error_get_last() at the start` = `null`<br>`payload body` = `"1217 bytes"`<br>`payload body, decoded` = `{"after":"plain","x63":"array, 63 deep","x64":"array, 64 deep","x65":"array, 65 deep"}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`error_get_last() at the start` = `null`<br>`payload body` = `"1217 bytes"`<br>`payload body, decoded` = `{"after":"plain","x63":"array, 63 deep","x64":"array, 64 deep","x65":"array, 65 deep"}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`error_get_last() at the start` = `null`<br>`payload body` = `"858 bytes"` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`error_get_last() at the start` = `null`<br>`payload body` = `"858 bytes"` |

### Results for `query-1024`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"1022 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"1022 bytes"},"error_get_last()":null,"printed":""}` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"1022 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"1022 bytes"},"error_get_last()":null,"printed":""}` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"1022 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"1022 bytes"},"error_get_last()":null,"printed":""}` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"1022 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"1022 bytes"},"error_get_last()":null,"printed":""}` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"1022 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"1022 bytes"},"error_get_last()":null,"printed":""}` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"1022 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"1022 bytes"},"error_get_last()":null,"printed":""}` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"1022 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"1022 bytes"},"error_get_last()":null,"printed":""}` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"1022 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"1022 bytes"},"error_get_last()":null,"printed":""}` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"1022 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"1022 bytes"},"error_get_last()":null,"printed":""}` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"1022 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"1022 bytes"},"error_get_last()":null,"printed":""}` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"1022 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"1022 bytes"},"error_get_last()":null,"printed":""}` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"1022 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"1022 bytes"},"error_get_last()":null,"printed":""}` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"1022 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"1022 bytes"},"error_get_last()":null,"printed":""}` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"1022 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"1022 bytes"},"error_get_last()":null,"printed":""}` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"1022 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"1022 bytes"},"error_get_last()":null,"printed":""}` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"1022 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"1022 bytes"},"error_get_last()":null,"printed":""}` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"1022 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"1022 bytes"},"error_get_last()":null,"printed":""}` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"1022 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"1022 bytes"},"error_get_last()":null,"printed":""}` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"1022 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"1022 bytes"},"error_get_last()":null,"printed":""}` |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"1022 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"1022 bytes"},"error_get_last()":null,"printed":""}` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"1022 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"1022 bytes"},"error_get_last()":null,"printed":""}` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"1022 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"1022 bytes"},"error_get_last()":null,"printed":""}` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"1022 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"1022 bytes"},"error_get_last()":null,"printed":""}` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"1022 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"1022 bytes"},"error_get_last()":null,"printed":""}` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`parse_str() of the query string` = `{"gave":{"q":"1022 bytes"},"error_get_last()":null,"printed":""}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`parse_str() of the query string` = `{"gave":{"q":"1022 bytes"},"error_get_last()":null,"printed":""}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`parse_str() of the query string` = `{"gave":{"q":"1022 bytes"},"error_get_last()":null,"printed":""}` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`parse_str() of the query string` = `{"gave":{"q":"1022 bytes"},"error_get_last()":null,"printed":""}` |

### Results for `query-2048`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"2046 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"2046 bytes"},"error_get_last()":null,"printed":""}` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"2046 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"2046 bytes"},"error_get_last()":null,"printed":""}` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"2046 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"2046 bytes"},"error_get_last()":null,"printed":""}` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"2046 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"2046 bytes"},"error_get_last()":null,"printed":""}` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"2046 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"2046 bytes"},"error_get_last()":null,"printed":""}` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"2046 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"2046 bytes"},"error_get_last()":null,"printed":""}` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"2046 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"2046 bytes"},"error_get_last()":null,"printed":""}` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"2046 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"2046 bytes"},"error_get_last()":null,"printed":""}` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"2046 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"2046 bytes"},"error_get_last()":null,"printed":""}` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"2046 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"2046 bytes"},"error_get_last()":null,"printed":""}` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"2046 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"2046 bytes"},"error_get_last()":null,"printed":""}` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"2046 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"2046 bytes"},"error_get_last()":null,"printed":""}` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"2046 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"2046 bytes"},"error_get_last()":null,"printed":""}` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"2046 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"2046 bytes"},"error_get_last()":null,"printed":""}` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"2046 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"2046 bytes"},"error_get_last()":null,"printed":""}` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"2046 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"2046 bytes"},"error_get_last()":null,"printed":""}` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"2046 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"2046 bytes"},"error_get_last()":null,"printed":""}` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"2046 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"2046 bytes"},"error_get_last()":null,"printed":""}` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"2046 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"2046 bytes"},"error_get_last()":null,"printed":""}` |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"2046 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"2046 bytes"},"error_get_last()":null,"printed":""}` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"2046 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"2046 bytes"},"error_get_last()":null,"printed":""}` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"2046 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"2046 bytes"},"error_get_last()":null,"printed":""}` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"2046 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"2046 bytes"},"error_get_last()":null,"printed":""}` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"2046 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"2046 bytes"},"error_get_last()":null,"printed":""}` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`parse_str() of the query string` = `{"gave":{"q":"2046 bytes"},"error_get_last()":null,"printed":""}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`parse_str() of the query string` = `{"gave":{"q":"2046 bytes"},"error_get_last()":null,"printed":""}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`parse_str() of the query string` = `{"gave":{"q":"2046 bytes"},"error_get_last()":null,"printed":""}` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`parse_str() of the query string` = `{"gave":{"q":"2046 bytes"},"error_get_last()":null,"printed":""}` |

### Results for `query-4096`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"4094 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"4094 bytes"},"error_get_last()":null,"printed":""}` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"4094 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"4094 bytes"},"error_get_last()":null,"printed":""}` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"4094 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"4094 bytes"},"error_get_last()":null,"printed":""}` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"4094 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"4094 bytes"},"error_get_last()":null,"printed":""}` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"4094 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"4094 bytes"},"error_get_last()":null,"printed":""}` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"4094 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"4094 bytes"},"error_get_last()":null,"printed":""}` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"4094 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"4094 bytes"},"error_get_last()":null,"printed":""}` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"4094 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"4094 bytes"},"error_get_last()":null,"printed":""}` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"4094 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"4094 bytes"},"error_get_last()":null,"printed":""}` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"4094 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"4094 bytes"},"error_get_last()":null,"printed":""}` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"4094 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"4094 bytes"},"error_get_last()":null,"printed":""}` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"4094 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"4094 bytes"},"error_get_last()":null,"printed":""}` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"4094 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"4094 bytes"},"error_get_last()":null,"printed":""}` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"4094 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"4094 bytes"},"error_get_last()":null,"printed":""}` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"4094 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"4094 bytes"},"error_get_last()":null,"printed":""}` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"4094 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"4094 bytes"},"error_get_last()":null,"printed":""}` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"4094 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"4094 bytes"},"error_get_last()":null,"printed":""}` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"4094 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"4094 bytes"},"error_get_last()":null,"printed":""}` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"4094 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"4094 bytes"},"error_get_last()":null,"printed":""}` |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"4094 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"4094 bytes"},"error_get_last()":null,"printed":""}` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"4094 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"4094 bytes"},"error_get_last()":null,"printed":""}` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"4094 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"4094 bytes"},"error_get_last()":null,"printed":""}` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"4094 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"4094 bytes"},"error_get_last()":null,"printed":""}` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"4094 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"4094 bytes"},"error_get_last()":null,"printed":""}` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`parse_str() of the query string` = `{"gave":{"q":"4094 bytes"},"error_get_last()":null,"printed":""}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`parse_str() of the query string` = `{"gave":{"q":"4094 bytes"},"error_get_last()":null,"printed":""}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`parse_str() of the query string` = `{"gave":{"q":"4094 bytes"},"error_get_last()":null,"printed":""}` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`parse_str() of the query string` = `{"gave":{"q":"4094 bytes"},"error_get_last()":null,"printed":""}` |

### Results for `query-8192`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 414 Request-URI Too Long` | no |  |
| `apache-fpm-8.6` | `HTTP/1.1 414 Request-URI Too Long` | no |  |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 414 Request-URI Too Long` | no |  |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 414 Request-URI Too Long` | no |  |
| `apache-mod-php-8.5` | `HTTP/1.1 414 Request-URI Too Long` | no |  |
| `apache-mod-php-8.6` | `HTTP/1.1 414 Request-URI Too Long` | no |  |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 414 Request-URI Too Long` | no |  |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 414 Request-URI Too Long` | no |  |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"8190 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"8190 bytes"},"error_get_last()":null,"printed":""}` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"8190 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"8190 bytes"},"error_get_last()":null,"printed":""}` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"8190 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"8190 bytes"},"error_get_last()":null,"printed":""}` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"8190 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"8190 bytes"},"error_get_last()":null,"printed":""}` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"8190 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"8190 bytes"},"error_get_last()":null,"printed":""}` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"8190 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"8190 bytes"},"error_get_last()":null,"printed":""}` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"8190 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"8190 bytes"},"error_get_last()":null,"printed":""}` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"8190 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"8190 bytes"},"error_get_last()":null,"printed":""}` |
| `nginx-fpm-8.5` | `HTTP/1.1 414 Request-URI Too Large` | no |  |
| `nginx-fpm-8.6` | `HTTP/1.1 414 Request-URI Too Large` | no |  |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 414 Request-URI Too Large` | no |  |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 414 Request-URI Too Large` | no |  |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"8190 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"8190 bytes"},"error_get_last()":null,"printed":""}` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"8190 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"8190 bytes"},"error_get_last()":null,"printed":""}` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"8190 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"8190 bytes"},"error_get_last()":null,"printed":""}` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"8190 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"8190 bytes"},"error_get_last()":null,"printed":""}` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`parse_str() of the query string` = `{"gave":{"q":"8190 bytes"},"error_get_last()":null,"printed":""}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`parse_str() of the query string` = `{"gave":{"q":"8190 bytes"},"error_get_last()":null,"printed":""}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`parse_str() of the query string` = `{"gave":{"q":"8190 bytes"},"error_get_last()":null,"printed":""}` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`parse_str() of the query string` = `{"gave":{"q":"8190 bytes"},"error_get_last()":null,"printed":""}` |

### Results for `query-16384`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 414 Request-URI Too Long` | no |  |
| `apache-fpm-8.6` | `HTTP/1.1 414 Request-URI Too Long` | no |  |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 414 Request-URI Too Long` | no |  |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 414 Request-URI Too Long` | no |  |
| `apache-mod-php-8.5` | `HTTP/1.1 414 Request-URI Too Long` | no |  |
| `apache-mod-php-8.6` | `HTTP/1.1 414 Request-URI Too Long` | no |  |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 414 Request-URI Too Long` | no |  |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 414 Request-URI Too Long` | no |  |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"16382 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"16382 bytes"},"error_get_last()":null,"printed":""}` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"16382 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"16382 bytes"},"error_get_last()":null,"printed":""}` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"16382 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"16382 bytes"},"error_get_last()":null,"printed":""}` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"16382 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"16382 bytes"},"error_get_last()":null,"printed":""}` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"16382 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"16382 bytes"},"error_get_last()":null,"printed":""}` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"16382 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"16382 bytes"},"error_get_last()":null,"printed":""}` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"16382 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"16382 bytes"},"error_get_last()":null,"printed":""}` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"16382 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"16382 bytes"},"error_get_last()":null,"printed":""}` |
| `nginx-fpm-8.5` | `HTTP/1.1 414 Request-URI Too Large` | no |  |
| `nginx-fpm-8.6` | `HTTP/1.1 414 Request-URI Too Large` | no |  |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 414 Request-URI Too Large` | no |  |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 414 Request-URI Too Large` | no |  |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"16382 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"16382 bytes"},"error_get_last()":null,"printed":""}` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"16382 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"16382 bytes"},"error_get_last()":null,"printed":""}` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"16382 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"16382 bytes"},"error_get_last()":null,"printed":""}` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"16382 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"16382 bytes"},"error_get_last()":null,"printed":""}` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`parse_str() of the query string` = `{"gave":{"q":"16382 bytes"},"error_get_last()":null,"printed":""}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`parse_str() of the query string` = `{"gave":{"q":"16382 bytes"},"error_get_last()":null,"printed":""}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`parse_str() of the query string` = `{"gave":{"q":"16382 bytes"},"error_get_last()":null,"printed":""}` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`parse_str() of the query string` = `{"gave":{"q":"16382 bytes"},"error_get_last()":null,"printed":""}` |

### Results for `query-32768`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 414 Request-URI Too Long` | no |  |
| `apache-fpm-8.6` | `HTTP/1.1 414 Request-URI Too Long` | no |  |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 414 Request-URI Too Long` | no |  |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 414 Request-URI Too Long` | no |  |
| `apache-mod-php-8.5` | `HTTP/1.1 414 Request-URI Too Long` | no |  |
| `apache-mod-php-8.6` | `HTTP/1.1 414 Request-URI Too Long` | no |  |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 414 Request-URI Too Long` | no |  |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 414 Request-URI Too Long` | no |  |
| `frankenphp-classic-8.5` | `HTTP/1.1 431 Request Header Fields Too Large` | no |  |
| `frankenphp-classic-8.6` | `HTTP/1.1 431 Request Header Fields Too Large` | no |  |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 431 Request Header Fields Too Large` | no |  |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 431 Request Header Fields Too Large` | no |  |
| `frankenphp-worker-8.5` | `HTTP/1.1 431 Request Header Fields Too Large` | no |  |
| `frankenphp-worker-8.6` | `HTTP/1.1 431 Request Header Fields Too Large` | no |  |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 431 Request Header Fields Too Large` | no |  |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 431 Request Header Fields Too Large` | no |  |
| `nginx-fpm-8.5` | `HTTP/1.1 414 Request-URI Too Large` | no |  |
| `nginx-fpm-8.6` | `HTTP/1.1 414 Request-URI Too Large` | no |  |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 414 Request-URI Too Large` | no |  |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 414 Request-URI Too Large` | no |  |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"32766 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"32766 bytes"},"error_get_last()":null,"printed":""}` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"32766 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"32766 bytes"},"error_get_last()":null,"printed":""}` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"32766 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"32766 bytes"},"error_get_last()":null,"printed":""}` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"32766 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"32766 bytes"},"error_get_last()":null,"printed":""}` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`parse_str() of the query string` = `{"gave":{"q":"32766 bytes"},"error_get_last()":null,"printed":""}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`parse_str() of the query string` = `{"gave":{"q":"32766 bytes"},"error_get_last()":null,"printed":""}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`parse_str() of the query string` = `{"gave":{"q":"32766 bytes"},"error_get_last()":null,"printed":""}` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`parse_str() of the query string` = `{"gave":{"q":"32766 bytes"},"error_get_last()":null,"printed":""}` |

### Results for `query-65536`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 414 Request-URI Too Long` | no |  |
| `apache-fpm-8.6` | `HTTP/1.1 414 Request-URI Too Long` | no |  |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 414 Request-URI Too Long` | no |  |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 414 Request-URI Too Long` | no |  |
| `apache-mod-php-8.5` | `HTTP/1.1 414 Request-URI Too Long` | no |  |
| `apache-mod-php-8.6` | `HTTP/1.1 414 Request-URI Too Long` | no |  |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 414 Request-URI Too Long` | no |  |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 414 Request-URI Too Long` | no |  |
| `frankenphp-classic-8.5` | `HTTP/1.1 431 Request Header Fields Too Large` | no |  |
| `frankenphp-classic-8.6` | `HTTP/1.1 431 Request Header Fields Too Large` | no |  |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 431 Request Header Fields Too Large` | no |  |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 431 Request Header Fields Too Large` | no |  |
| `frankenphp-worker-8.5` | `HTTP/1.1 431 Request Header Fields Too Large` | no |  |
| `frankenphp-worker-8.6` | `HTTP/1.1 431 Request Header Fields Too Large` | no |  |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 431 Request Header Fields Too Large` | no |  |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 431 Request Header Fields Too Large` | no |  |
| `nginx-fpm-8.5` | `HTTP/1.1 414 Request-URI Too Large` | no |  |
| `nginx-fpm-8.6` | `HTTP/1.1 414 Request-URI Too Large` | no |  |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 414 Request-URI Too Large` | no |  |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 414 Request-URI Too Large` | no |  |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"65534 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"65534 bytes"},"error_get_last()":null,"printed":""}` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"65534 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"65534 bytes"},"error_get_last()":null,"printed":""}` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"65534 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"65534 bytes"},"error_get_last()":null,"printed":""}` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_GET` = `{"q":"65534 bytes"}`<br>`parse_str() of the query string` = `{"gave":{"q":"65534 bytes"},"error_get_last()":null,"printed":""}` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`parse_str() of the query string` = `{"gave":{"q":"65534 bytes"},"error_get_last()":null,"printed":""}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`parse_str() of the query string` = `{"gave":{"q":"65534 bytes"},"error_get_last()":null,"printed":""}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`parse_str() of the query string` = `{"gave":{"q":"65534 bytes"},"error_get_last()":null,"printed":""}` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`parse_str() of the query string` = `{"gave":{"q":"65534 bytes"},"error_get_last()":null,"printed":""}` |

### Results for `query-131072`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 414 Request-URI Too Long` | no |  |
| `apache-fpm-8.6` | `HTTP/1.1 414 Request-URI Too Long` | no |  |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 414 Request-URI Too Long` | no |  |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 414 Request-URI Too Long` | no |  |
| `apache-mod-php-8.5` | `HTTP/1.1 414 Request-URI Too Long` | no |  |
| `apache-mod-php-8.6` | `HTTP/1.1 414 Request-URI Too Long` | no |  |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 414 Request-URI Too Long` | no |  |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 414 Request-URI Too Long` | no |  |
| `frankenphp-classic-8.5` | `HTTP/1.1 431 Request Header Fields Too Large` | no |  |
| `frankenphp-classic-8.6` | `HTTP/1.1 431 Request Header Fields Too Large` | no |  |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 431 Request Header Fields Too Large` | no |  |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 431 Request Header Fields Too Large` | no |  |
| `frankenphp-worker-8.5` | `HTTP/1.1 431 Request Header Fields Too Large` | no |  |
| `frankenphp-worker-8.6` | `HTTP/1.1 431 Request Header Fields Too Large` | no |  |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 431 Request Header Fields Too Large` | no |  |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 431 Request Header Fields Too Large` | no |  |
| `nginx-fpm-8.5` | `HTTP/1.1 414 Request-URI Too Large` | no |  |
| `nginx-fpm-8.6` | `HTTP/1.1 414 Request-URI Too Large` | no |  |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 414 Request-URI Too Large` | no |  |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 414 Request-URI Too Large` | no |  |
| `php-builtin-8.5` | connection closed, nothing sent | no |  |
| `php-builtin-8.6` | connection closed, nothing sent | no |  |
| `php-builtin-raw-body-8.5` | connection closed, nothing sent | no |  |
| `php-builtin-raw-body-8.6` | connection closed, nothing sent | no |  |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`parse_str() of the query string` = `{"gave":{"q":"131070 bytes"},"error_get_last()":null,"printed":""}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`parse_str() of the query string` = `{"gave":{"q":"131070 bytes"},"error_get_last()":null,"printed":""}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`parse_str() of the query string` = `{"gave":{"q":"131070 bytes"},"error_get_last()":null,"printed":""}` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`parse_str() of the query string` = `{"gave":{"q":"131070 bytes"},"error_get_last()":null,"printed":""}` |

### Results for `query-262144`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 414 Request-URI Too Long` | no |  |
| `apache-fpm-8.6` | `HTTP/1.1 414 Request-URI Too Long` | no |  |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 414 Request-URI Too Long` | no |  |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 414 Request-URI Too Long` | no |  |
| `apache-mod-php-8.5` | `HTTP/1.1 414 Request-URI Too Long` | no |  |
| `apache-mod-php-8.6` | `HTTP/1.1 414 Request-URI Too Long` | no |  |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 414 Request-URI Too Long` | no |  |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 414 Request-URI Too Long` | no |  |
| `frankenphp-classic-8.5` | `HTTP/1.1 431 Request Header Fields Too Large` | no |  |
| `frankenphp-classic-8.6` | `HTTP/1.1 431 Request Header Fields Too Large` | no |  |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 431 Request Header Fields Too Large` | no |  |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 431 Request Header Fields Too Large` | no |  |
| `frankenphp-worker-8.5` | `HTTP/1.1 431 Request Header Fields Too Large` | no |  |
| `frankenphp-worker-8.6` | `HTTP/1.1 431 Request Header Fields Too Large` | no |  |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 431 Request Header Fields Too Large` | no |  |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 431 Request Header Fields Too Large` | no |  |
| `nginx-fpm-8.5` | `HTTP/1.1 414 Request-URI Too Large` | no |  |
| `nginx-fpm-8.6` | `HTTP/1.1 414 Request-URI Too Large` | no |  |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 414 Request-URI Too Large` | no |  |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 414 Request-URI Too Large` | no |  |
| `php-builtin-8.5` | connection closed, nothing sent | no |  |
| `php-builtin-8.6` | connection closed, nothing sent | no |  |
| `php-builtin-raw-body-8.5` | connection closed, nothing sent | no |  |
| `php-builtin-raw-body-8.6` | connection closed, nothing sent | no |  |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`parse_str() of the query string` = `{"gave":{"q":"262142 bytes"},"error_get_last()":null,"printed":""}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`parse_str() of the query string` = `{"gave":{"q":"262142 bytes"},"error_get_last()":null,"printed":""}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`parse_str() of the query string` = `{"gave":{"q":"262142 bytes"},"error_get_last()":null,"printed":""}` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`parse_str() of the query string` = `{"gave":{"q":"262142 bytes"},"error_get_last()":null,"printed":""}` |

### Results for `query-524288`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 414 Request-URI Too Long` | no |  |
| `apache-fpm-8.6` | `HTTP/1.1 414 Request-URI Too Long` | no |  |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 414 Request-URI Too Long` | no |  |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 414 Request-URI Too Long` | no |  |
| `apache-mod-php-8.5` | `HTTP/1.1 414 Request-URI Too Long` | no |  |
| `apache-mod-php-8.6` | `HTTP/1.1 414 Request-URI Too Long` | no |  |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 414 Request-URI Too Long` | no |  |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 414 Request-URI Too Long` | no |  |
| `frankenphp-classic-8.5` | `HTTP/1.1 431 Request Header Fields Too Large` | no |  |
| `frankenphp-classic-8.6` | `HTTP/1.1 431 Request Header Fields Too Large` | no |  |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 431 Request Header Fields Too Large` | no |  |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 431 Request Header Fields Too Large` | no |  |
| `frankenphp-worker-8.5` | `HTTP/1.1 431 Request Header Fields Too Large` | no |  |
| `frankenphp-worker-8.6` | `HTTP/1.1 431 Request Header Fields Too Large` | no |  |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 431 Request Header Fields Too Large` | no |  |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 431 Request Header Fields Too Large` | no |  |
| `nginx-fpm-8.5` | `HTTP/1.1 414 Request-URI Too Large` | no |  |
| `nginx-fpm-8.6` | `HTTP/1.1 414 Request-URI Too Large` | no |  |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 414 Request-URI Too Large` | no |  |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 414 Request-URI Too Large` | no |  |
| `php-builtin-8.5` | connection closed, nothing sent | no |  |
| `php-builtin-8.6` | connection closed, nothing sent | no |  |
| `php-builtin-raw-body-8.5` | connection closed, nothing sent | no |  |
| `php-builtin-raw-body-8.6` | connection closed, nothing sent | no |  |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`parse_str() of the query string` = `{"gave":{"q":"524286 bytes"},"error_get_last()":null,"printed":""}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`parse_str() of the query string` = `{"gave":{"q":"524286 bytes"},"error_get_last()":null,"printed":""}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`parse_str() of the query string` = `{"gave":{"q":"524286 bytes"},"error_get_last()":null,"printed":""}` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`parse_str() of the query string` = `{"gave":{"q":"524286 bytes"},"error_get_last()":null,"printed":""}` |

### Results for `query-1048576`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 414 Request-URI Too Long` | no |  |
| `apache-fpm-8.6` | `HTTP/1.1 414 Request-URI Too Long` | no |  |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 414 Request-URI Too Long` | no |  |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 414 Request-URI Too Long` | no |  |
| `apache-mod-php-8.5` | `HTTP/1.1 414 Request-URI Too Long` | no |  |
| `apache-mod-php-8.6` | `HTTP/1.1 414 Request-URI Too Long` | no |  |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 414 Request-URI Too Long` | no |  |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 414 Request-URI Too Long` | no |  |
| `frankenphp-classic-8.5` | `HTTP/1.1 431 Request Header Fields Too Large` | no |  |
| `frankenphp-classic-8.6` | `HTTP/1.1 431 Request Header Fields Too Large` | no |  |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 431 Request Header Fields Too Large` | no |  |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 431 Request Header Fields Too Large` | no |  |
| `frankenphp-worker-8.5` | `HTTP/1.1 431 Request Header Fields Too Large` | no |  |
| `frankenphp-worker-8.6` | `HTTP/1.1 431 Request Header Fields Too Large` | no |  |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 431 Request Header Fields Too Large` | no |  |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 431 Request Header Fields Too Large` | no |  |
| `nginx-fpm-8.5` | `HTTP/1.1 414 Request-URI Too Large` | no |  |
| `nginx-fpm-8.6` | `HTTP/1.1 414 Request-URI Too Large` | no |  |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 414 Request-URI Too Large` | no |  |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 414 Request-URI Too Large` | no |  |
| `php-builtin-8.5` | connection closed, nothing sent | no |  |
| `php-builtin-8.6` | connection closed, nothing sent | no |  |
| `php-builtin-raw-body-8.5` | connection closed, nothing sent | no |  |
| `php-builtin-raw-body-8.6` | connection closed, nothing sent | no |  |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`parse_str() of the query string` = `{"gave":{"q":"1048574 bytes"},"error_get_last()":null,"printed":""}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`parse_str() of the query string` = `{"gave":{"q":"1048574 bytes"},"error_get_last()":null,"printed":""}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`parse_str() of the query string` = `{"gave":{"q":"1048574 bytes"},"error_get_last()":null,"printed":""}` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`parse_str() of the query string` = `{"gave":{"q":"1048574 bytes"},"error_get_last()":null,"printed":""}` |

### Results for `query-2097152`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 414 Request-URI Too Long` | no |  |
| `apache-fpm-8.6` | `HTTP/1.1 414 Request-URI Too Long` | no |  |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 414 Request-URI Too Long` | no |  |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 414 Request-URI Too Long` | no |  |
| `apache-mod-php-8.5` | `HTTP/1.1 414 Request-URI Too Long` | no |  |
| `apache-mod-php-8.6` | `HTTP/1.1 414 Request-URI Too Long` | no |  |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 414 Request-URI Too Long` | no |  |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 414 Request-URI Too Long` | no |  |
| `frankenphp-classic-8.5` | `HTTP/1.1 431 Request Header Fields Too Large` | no |  |
| `frankenphp-classic-8.6` | `HTTP/1.1 431 Request Header Fields Too Large` | no |  |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 431 Request Header Fields Too Large` | no |  |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 431 Request Header Fields Too Large` | no |  |
| `frankenphp-worker-8.5` | `HTTP/1.1 431 Request Header Fields Too Large` | no |  |
| `frankenphp-worker-8.6` | `HTTP/1.1 431 Request Header Fields Too Large` | no |  |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 431 Request Header Fields Too Large` | no |  |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 431 Request Header Fields Too Large` | no |  |
| `nginx-fpm-8.5` | `HTTP/1.1 414 Request-URI Too Large` | no |  |
| `nginx-fpm-8.6` | `HTTP/1.1 414 Request-URI Too Large` | no |  |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 414 Request-URI Too Large` | no |  |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 414 Request-URI Too Large` | no |  |
| `php-builtin-8.5` | connection closed, nothing sent | no |  |
| `php-builtin-8.6` | connection closed, nothing sent | no |  |
| `php-builtin-raw-body-8.5` | connection closed, nothing sent | no |  |
| `php-builtin-raw-body-8.6` | connection closed, nothing sent | no |  |
| `roadrunner-8.5` | `HTTP/1.1 431 Request Header Fields Too Large` | no |  |
| `roadrunner-8.6` | `HTTP/1.1 431 Request Header Fields Too Large` | no |  |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 431 Request Header Fields Too Large` | no |  |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 431 Request Header Fields Too Large` | no |  |

### Results for `body-form-2mib`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `{"f":"2097150 bytes"}`<br>`php://input` = `"2097152 bytes"`<br>`parse_str() of php://input` = `{"gave":{"f":"2097150 bytes"},"error_get_last()":null,"printed":""}` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `{"f":"2097150 bytes"}`<br>`php://input` = `"2097152 bytes"`<br>`parse_str() of php://input` = `{"gave":{"f":"2097150 bytes"},"error_get_last()":null,"printed":""}` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"2097152 bytes"`<br>`parse_str() of php://input` = `{"gave":{"f":"2097150 bytes"},"error_get_last()":null,"printed":""}` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"2097152 bytes"`<br>`parse_str() of php://input` = `{"gave":{"f":"2097150 bytes"},"error_get_last()":null,"printed":""}` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `{"f":"2097150 bytes"}`<br>`php://input` = `"2097152 bytes"`<br>`parse_str() of php://input` = `{"gave":{"f":"2097150 bytes"},"error_get_last()":null,"printed":""}` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `{"f":"2097150 bytes"}`<br>`php://input` = `"2097152 bytes"`<br>`parse_str() of php://input` = `{"gave":{"f":"2097150 bytes"},"error_get_last()":null,"printed":""}` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"2097152 bytes"`<br>`parse_str() of php://input` = `{"gave":{"f":"2097150 bytes"},"error_get_last()":null,"printed":""}` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"2097152 bytes"`<br>`parse_str() of php://input` = `{"gave":{"f":"2097150 bytes"},"error_get_last()":null,"printed":""}` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `{"f":"2097150 bytes"}`<br>`php://input` = `"2097152 bytes"`<br>`parse_str() of php://input` = `{"gave":{"f":"2097150 bytes"},"error_get_last()":null,"printed":""}` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `{"f":"2097150 bytes"}`<br>`php://input` = `"2097152 bytes"`<br>`parse_str() of php://input` = `{"gave":{"f":"2097150 bytes"},"error_get_last()":null,"printed":""}` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"2097152 bytes"`<br>`parse_str() of php://input` = `{"gave":{"f":"2097150 bytes"},"error_get_last()":null,"printed":""}` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"2097152 bytes"`<br>`parse_str() of php://input` = `{"gave":{"f":"2097150 bytes"},"error_get_last()":null,"printed":""}` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `{"f":"2097150 bytes"}`<br>`php://input` = `"2097152 bytes"`<br>`parse_str() of php://input` = `{"gave":{"f":"2097150 bytes"},"error_get_last()":null,"printed":""}` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `{"f":"2097150 bytes"}`<br>`php://input` = `"2097152 bytes"`<br>`parse_str() of php://input` = `{"gave":{"f":"2097150 bytes"},"error_get_last()":null,"printed":""}` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"2097152 bytes"`<br>`parse_str() of php://input` = `{"gave":{"f":"2097150 bytes"},"error_get_last()":null,"printed":""}` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"2097152 bytes"`<br>`parse_str() of php://input` = `{"gave":{"f":"2097150 bytes"},"error_get_last()":null,"printed":""}` |
| `nginx-fpm-8.5` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `nginx-fpm-8.6` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `{"f":"2097150 bytes"}`<br>`php://input` = `"2097152 bytes"`<br>`parse_str() of php://input` = `{"gave":{"f":"2097150 bytes"},"error_get_last()":null,"printed":""}` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `{"f":"2097150 bytes"}`<br>`php://input` = `"2097152 bytes"`<br>`parse_str() of php://input` = `{"gave":{"f":"2097150 bytes"},"error_get_last()":null,"printed":""}` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"2097152 bytes"`<br>`parse_str() of php://input` = `{"gave":{"f":"2097150 bytes"},"error_get_last()":null,"printed":""}` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"2097152 bytes"`<br>`parse_str() of php://input` = `{"gave":{"f":"2097150 bytes"},"error_get_last()":null,"printed":""}` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`error_get_last() at the start` = `null`<br>`payload body` = `"2097158 bytes"`<br>`payload body, decoded` = `{"f":"2097150 bytes"}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`error_get_last() at the start` = `null`<br>`payload body` = `"2097158 bytes"`<br>`payload body, decoded` = `{"f":"2097150 bytes"}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`error_get_last() at the start` = `null`<br>`payload body` = `"2097152 bytes"`<br>`parse_str() of the payload body` = `{"gave":{"f":"2097150 bytes"},"error_get_last()":null,"printed":""}` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`error_get_last() at the start` = `null`<br>`payload body` = `"2097152 bytes"`<br>`parse_str() of the payload body` = `{"gave":{"f":"2097150 bytes"},"error_get_last()":null,"printed":""}` |

### Results for `body-multipart-2mib`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `{"f":"2097080 bytes"}`<br>`php://input` = `"0 bytes"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `{"f":"2097080 bytes"}`<br>`php://input` = `"0 bytes"` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"2097152 bytes"` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"2097152 bytes"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `{"f":"2097080 bytes"}`<br>`php://input` = `"0 bytes"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `{"f":"2097080 bytes"}`<br>`php://input` = `"0 bytes"` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"2097152 bytes"` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"2097152 bytes"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `{"f":"2097080 bytes"}`<br>`php://input` = `"0 bytes"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `{"f":"2097080 bytes"}`<br>`php://input` = `"0 bytes"` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"2097152 bytes"` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"2097152 bytes"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `{"f":"2097080 bytes"}`<br>`php://input` = `"0 bytes"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `{"f":"2097080 bytes"}`<br>`php://input` = `"0 bytes"` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"2097152 bytes"` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"2097152 bytes"` |
| `nginx-fpm-8.5` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `nginx-fpm-8.6` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `{"f":"2097080 bytes"}`<br>`php://input` = `"0 bytes"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `{"f":"2097080 bytes"}`<br>`php://input` = `"0 bytes"` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"2097152 bytes"` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"2097152 bytes"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`error_get_last() at the start` = `null`<br>`payload body` = `"2097088 bytes"`<br>`payload body, decoded` = `{"f":"2097080 bytes"}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`error_get_last() at the start` = `null`<br>`payload body` = `"2097088 bytes"`<br>`payload body, decoded` = `{"f":"2097080 bytes"}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`error_get_last() at the start` = `null`<br>`payload body` = `"2097152 bytes"` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`error_get_last() at the start` = `null`<br>`payload body` = `"2097152 bytes"` |

### Results for `body-form-9mib`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: POST Content-Length of 9437184 bytes exceeds the limit of 8388608 bytes in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: POST Content-Length of 9437184 bytes exceeds the limit of 8388608 bytes"`<br>`$_POST` = `[]`<br>`php://input` = `"9437184 bytes"`<br>`parse_str() of php://input` = `{"gave":{"f":"9437182 bytes"},"error_get_last()":null,"printed":""}` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: POST Content-Length of 9437184 bytes exceeds the limit of 8388608 bytes in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: POST Content-Length of 9437184 bytes exceeds the limit of 8388608 bytes"`<br>`$_POST` = `[]`<br>`php://input` = `"9437184 bytes"`<br>`parse_str() of php://input` = `{"gave":{"f":"9437182 bytes"},"error_get_last()":null,"printed":""}` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"9437184 bytes"`<br>`parse_str() of php://input` = `{"gave":{"f":"9437182 bytes"},"error_get_last()":null,"printed":""}` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"9437184 bytes"`<br>`parse_str() of php://input` = `{"gave":{"f":"9437182 bytes"},"error_get_last()":null,"printed":""}` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: POST Content-Length of 9437184 bytes exceeds the limit of 8388608 bytes in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: POST Content-Length of 9437184 bytes exceeds the limit of 8388608 bytes"`<br>`$_POST` = `[]`<br>`php://input` = `"9437184 bytes"`<br>`parse_str() of php://input` = `{"gave":{"f":"9437182 bytes"},"error_get_last()":null,"printed":""}` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: POST Content-Length of 9437184 bytes exceeds the limit of 8388608 bytes in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: POST Content-Length of 9437184 bytes exceeds the limit of 8388608 bytes"`<br>`$_POST` = `[]`<br>`php://input` = `"9437184 bytes"`<br>`parse_str() of php://input` = `{"gave":{"f":"9437182 bytes"},"error_get_last()":null,"printed":""}` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"9437184 bytes"`<br>`parse_str() of php://input` = `{"gave":{"f":"9437182 bytes"},"error_get_last()":null,"printed":""}` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"9437184 bytes"`<br>`parse_str() of php://input` = `{"gave":{"f":"9437182 bytes"},"error_get_last()":null,"printed":""}` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: POST Content-Length of 9437184 bytes exceeds the limit of 8388608 bytes in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: POST Content-Length of 9437184 bytes exceeds the limit of 8388608 bytes"`<br>`$_POST` = `[]`<br>`php://input` = `"9437184 bytes"`<br>`parse_str() of php://input` = `{"gave":{"f":"9437182 bytes"},"error_get_last()":null,"printed":""}` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: POST Content-Length of 9437184 bytes exceeds the limit of 8388608 bytes in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: POST Content-Length of 9437184 bytes exceeds the limit of 8388608 bytes"`<br>`$_POST` = `[]`<br>`php://input` = `"9437184 bytes"`<br>`parse_str() of php://input` = `{"gave":{"f":"9437182 bytes"},"error_get_last()":null,"printed":""}` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"9437184 bytes"`<br>`parse_str() of php://input` = `{"gave":{"f":"9437182 bytes"},"error_get_last()":null,"printed":""}` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"9437184 bytes"`<br>`parse_str() of php://input` = `{"gave":{"f":"9437182 bytes"},"error_get_last()":null,"printed":""}` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK`, with `Warning: frankenphp_handle_request(): POST Content-Length of 9437184 bytes exceeds the limit of 8388608 bytes in /app/servers/frankenphp-worker/worker.php on line 24 Warning: Cannot modify header info` before the report | yes | `error_get_last() at the start` = `"Cannot modify header information - headers already sent by (output started at /app/servers/frankenphp-worker/worker.php:24)"`<br>`$_POST` = `[]`<br>`php://input` = `"9437184 bytes"`<br>`parse_str() of php://input` = `{"gave":{"f":"9437182 bytes"},"error_get_last()":null,"printed":""}` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK`, with `Warning: frankenphp_handle_request(): POST Content-Length of 9437184 bytes exceeds the limit of 8388608 bytes in /app/servers/frankenphp-worker/worker.php on line 24 Warning: Cannot modify header info` before the report | yes | `error_get_last() at the start` = `"Cannot modify header information - headers already sent by (output started at /app/servers/frankenphp-worker/worker.php:24)"`<br>`$_POST` = `[]`<br>`php://input` = `"9437184 bytes"`<br>`parse_str() of php://input` = `{"gave":{"f":"9437182 bytes"},"error_get_last()":null,"printed":""}` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"9437184 bytes"`<br>`parse_str() of php://input` = `{"gave":{"f":"9437182 bytes"},"error_get_last()":null,"printed":""}` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"9437184 bytes"`<br>`parse_str() of php://input` = `{"gave":{"f":"9437182 bytes"},"error_get_last()":null,"printed":""}` |
| `nginx-fpm-8.5` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `nginx-fpm-8.6` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `php-builtin-8.5` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: POST Content-Length of 9437184 bytes exceeds the limit of 8388608 bytes in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: POST Content-Length of 9437184 bytes exceeds the limit of 8388608 bytes"`<br>`$_POST` = `[]`<br>`php://input` = `"9437184 bytes"`<br>`parse_str() of php://input` = `{"gave":{"f":"9437182 bytes"},"error_get_last()":null,"printed":""}` |
| `php-builtin-8.6` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"9437184 bytes"`<br>`parse_str() of php://input` = `{"gave":{"f":"9437182 bytes"},"error_get_last()":null,"printed":""}` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`error_get_last() at the start` = `null`<br>`payload body` = `"9437190 bytes"`<br>`payload body, decoded` = `{"f":"9437182 bytes"}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`error_get_last() at the start` = `null`<br>`payload body` = `"9437190 bytes"`<br>`payload body, decoded` = `{"f":"9437182 bytes"}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`error_get_last() at the start` = `null`<br>`payload body` = `"9437184 bytes"`<br>`parse_str() of the payload body` = `{"gave":{"f":"9437182 bytes"},"error_get_last()":null,"printed":""}` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`error_get_last() at the start` = `null`<br>`payload body` = `"9437184 bytes"`<br>`parse_str() of the payload body` = `{"gave":{"f":"9437182 bytes"},"error_get_last()":null,"printed":""}` |

### Results for `body-multipart-9mib`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: POST Content-Length of 9437184 bytes exceeds the limit of 8388608 bytes in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: POST Content-Length of 9437184 bytes exceeds the limit of 8388608 bytes"`<br>`$_POST` = `[]`<br>`php://input` = `"9437184 bytes"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: POST Content-Length of 9437184 bytes exceeds the limit of 8388608 bytes in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: POST Content-Length of 9437184 bytes exceeds the limit of 8388608 bytes"`<br>`$_POST` = `[]`<br>`php://input` = `"9437184 bytes"` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"9437184 bytes"` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"9437184 bytes"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: POST Content-Length of 9437184 bytes exceeds the limit of 8388608 bytes in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: POST Content-Length of 9437184 bytes exceeds the limit of 8388608 bytes"`<br>`$_POST` = `[]`<br>`php://input` = `"9437184 bytes"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: POST Content-Length of 9437184 bytes exceeds the limit of 8388608 bytes in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: POST Content-Length of 9437184 bytes exceeds the limit of 8388608 bytes"`<br>`$_POST` = `[]`<br>`php://input` = `"9437184 bytes"` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"9437184 bytes"` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"9437184 bytes"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: POST Content-Length of 9437184 bytes exceeds the limit of 8388608 bytes in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: POST Content-Length of 9437184 bytes exceeds the limit of 8388608 bytes"`<br>`$_POST` = `[]`<br>`php://input` = `"9437184 bytes"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: POST Content-Length of 9437184 bytes exceeds the limit of 8388608 bytes in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: POST Content-Length of 9437184 bytes exceeds the limit of 8388608 bytes"`<br>`$_POST` = `[]`<br>`php://input` = `"9437184 bytes"` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"9437184 bytes"` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"9437184 bytes"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK`, with `Warning: frankenphp_handle_request(): POST Content-Length of 9437184 bytes exceeds the limit of 8388608 bytes in /app/servers/frankenphp-worker/worker.php on line 24` before the report | yes | `error_get_last() at the start` = `"frankenphp_handle_request(): POST Content-Length of 9437184 bytes exceeds the limit of 8388608 bytes"`<br>`$_POST` = `[]`<br>`php://input` = `"9437184 bytes"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK`, with `Warning: frankenphp_handle_request(): POST Content-Length of 9437184 bytes exceeds the limit of 8388608 bytes in /app/servers/frankenphp-worker/worker.php on line 24` before the report | yes | `error_get_last() at the start` = `"frankenphp_handle_request(): POST Content-Length of 9437184 bytes exceeds the limit of 8388608 bytes"`<br>`$_POST` = `[]`<br>`php://input` = `"9437184 bytes"` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"9437184 bytes"` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"9437184 bytes"` |
| `nginx-fpm-8.5` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `nginx-fpm-8.6` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `php-builtin-8.5` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: POST Content-Length of 9437184 bytes exceeds the limit of 8388608 bytes in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: POST Content-Length of 9437184 bytes exceeds the limit of 8388608 bytes"`<br>`$_POST` = `[]`<br>`php://input` = `"9437184 bytes"` |
| `php-builtin-8.6` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`$_POST` = `[]`<br>`php://input` = `"9437184 bytes"` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`error_get_last() at the start` = `null`<br>`payload body` = `"9437120 bytes"`<br>`payload body, decoded` = `{"f":"9437112 bytes"}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`error_get_last() at the start` = `null`<br>`payload body` = `"9437120 bytes"`<br>`payload body, decoded` = `{"f":"9437112 bytes"}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`error_get_last() at the start` = `null`<br>`payload body` = `"9437184 bytes"` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`error_get_last() at the start` = `null`<br>`payload body` = `"9437184 bytes"` |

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
| `frankenphp-worker-8.5` | 88, 89, 90, 91, 92, 93, 94, 95, 96, 97, 98, 99, 100, 101, 102, 103, 104, 105, 106 | nothing |
| `frankenphp-worker-8.6` | 88, 89, 90, 91, 92, 93, 94, 95, 96, 97, 98, 99, 100, 101, 102, 103, 104, 105, 106 | nothing |
| `frankenphp-worker-raw-body-8.5` | 20, 21, 22, 23, 24, 25, 26, 27, 28, 29, 30, 31, 32, 33, 34, 35, 36, 37, 38 | nothing |
| `frankenphp-worker-raw-body-8.6` | 20, 21, 22, 23, 24, 25, 26, 27, 28, 29, 30, 31, 32, 33, 34, 35, 36, 37, 38 | nothing |
| `nginx-fpm-8.5` | no worker script | `getallheaders()['Content-Length']` = `""`<br>`getallheaders()['Content-Type']` = `""` |
| `nginx-fpm-8.6` | no worker script | `getallheaders()['Content-Length']` = `""`<br>`getallheaders()['Content-Type']` = `""` |
| `nginx-fpm-raw-body-8.5` | no worker script | `getallheaders()['Content-Length']` = `""`<br>`getallheaders()['Content-Type']` = `""` |
| `nginx-fpm-raw-body-8.6` | no worker script | `getallheaders()['Content-Length']` = `""`<br>`getallheaders()['Content-Type']` = `""` |
| `php-builtin-8.5` | no worker script | nothing |
| `php-builtin-8.6` | no worker script | nothing |
| `php-builtin-raw-body-8.5` | no worker script | nothing |
| `php-builtin-raw-body-8.6` | no worker script | nothing |
| `roadrunner-8.5` | 72, 73, 74, 75, 76, 77, 78, 79, 80, 81, 82, 83, 84, 85, 86, 87, 88, 89, 90, 91, 92, 93, 94 | nothing |
| `roadrunner-8.6` | 72, 73, 74, 75, 76, 77, 78, 79, 80, 81, 82, 83, 84, 85, 86, 87, 88, 89, 90, 91, 92, 93, 94 | nothing |
| `roadrunner-raw-body-8.5` | 88, 89, 90, 91, 92, 93, 94, 95, 96, 97, 98, 99, 100, 101, 102, 103, 104, 105, 106, 107, 108, 109, 110, 111, 112 | nothing |
| `roadrunner-raw-body-8.6` | 88, 89, 90, 91, 92, 93, 94, 95, 96, 97, 98, 99, 100, 101, 102, 103, 104, 105, 106, 107, 108, 109, 110, 111, 112 | nothing |

<!-- /results -->

## What the results show

The built-in server, nginx with PHP-FPM, both Apache setups and both FrankenPHP modes are called the six servers
below. PHP 8.5 and PHP 8.6 gave the same results except where the `body` paragraphs say otherwise.

**More names than `max_input_vars`, at the defaults.** On the six servers the response was `200 OK` and PHP kept
the first names only.

- From the query string, `$_GET` held 1,000 names, `n0` to `n999`.
- From the URL-encoded `POST` body, `$_POST` held 1,001 names, `n0` to `n1000`.
- From the multipart `POST` body, `$_POST` held 1,000 names, `n0` to `n999`.

With 1,000 names in the query string, `$_GET` held all of them and no error was reported.

**The signs of it.** For all three requests, `error_get_last()` at the start of the script held the message
`Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.` The message began with
`PHP Request Startup:` on five servers and with `frankenphp_handle_request():` on FrankenPHP in worker mode. PHP
wrote the same warning into the response before the script's own output.

**`parse_str()` past the limit.** Given the 1,005 names, `parse_str()` gave 1,000 names, `n0` to `n999`, on
every target, RoadRunner included. It raised a warning with the same message, which `error_get_last()` held
after the call, and it printed the warning. For the URL-encoded body `parse_str()` gave one name fewer than
`$_POST` held.

**`request_parse_body()` past the limit.** On the six servers, with either setting:

- For the URL-encoded `PUT` body the function returned 1,001 names, `n0` to `n1000`. It raised and printed the
  warning and threw nothing.
- For the multipart `PUT` body the function threw `RequestParseBodyException` with the same message and returned
  nothing.

**With `enable_post_data_reading` off.** On the six servers `$_POST` was empty for the two `POST` bodies of
1,005 names. PHP reported no error and printed nothing before the script ran. `php://input` held the whole body,
5,924 bytes URL-encoded and 61,214 bytes multipart.

**Nesting.** On the six servers the names with 63 and 64 keys arrived, as arrays 63 and 64 deep. The name with
65 keys did not arrive. The plain name sent after it did. That held for the query string with either setting,
for the URL-encoded body and the multipart body at the defaults, and for `parse_str()` on every target. No error
was reported and nothing was printed, by PHP or by `parse_str()`.

**A long query string.** Each server answered `200 OK` up to one length and refused every longer one. PHP did
not run for a refused request. Where the request was answered, `$_GET` and `parse_str()` held the whole value.

| Server | Longest answered | Shortest refused | The refusal |
| --- | --- | --- | --- |
| Apache with mod_php, Apache with PHP-FPM | 4,096 | 8,192 | `414 Request-URI Too Long` |
| nginx with PHP-FPM | 4,096 | 8,192 | `414 Request-URI Too Large` |
| FrankenPHP, both modes | 16,384 | 32,768 | `431 Request Header Fields Too Large` |
| PHP's built-in server | 65,536 | 131,072 | the connection closed with nothing sent |
| RoadRunner | 1,048,576 | 2,097,152 | `431 Request Header Fields Too Large` |

**A body of 2 MiB.** nginx answered `413 Request Entity Too Large` and PHP did not run. On the other five of the
six servers the response was `200 OK` and no error was reported. At the defaults `$_POST` held the whole value.
With `enable_post_data_reading` off, `$_POST` was empty and `php://input` held the whole body.

**A body of 9 MiB, at the defaults.** nginx answered `413 Request Entity Too Large`. So did the built-in server
on PHP 8.6, and PHP did not run. On both Apache setups, both FrankenPHP modes and the built-in server on PHP
8.5:

- The response was `200 OK` and `$_POST` was empty.
- PHP wrote the warning `POST Content-Length of 9437184 bytes exceeds the limit of 8388608 bytes` into the
  response, with the same prefix as above.
- `error_get_last()` at the start held that message. The exception was FrankenPHP in worker mode for the
  URL-encoded body, where it held `Cannot modify header information - headers already sent`.
- `php://input` held the whole body, 9,437,184 bytes, for the URL-encoded body and for the multipart body.
  `parse_str()` of the URL-encoded body gave the whole value.

**A body of 9 MiB, with `enable_post_data_reading` off.** nginx and the built-in server on PHP 8.6 answered
`413 Request Entity Too Large`. On the others the response was `200 OK`, no error was reported, `$_POST` was
empty and `php://input` held the whole body.

**RoadRunner at its defaults.**

- The URL-encoded body of 1,005 names arrived as JSON that held all 1,005, for `POST` and for `PUT`.
- RoadRunner answered `400 Bad Request` to the multipart body of 1,005 parts, with the body
  `serve_http: multipart: message too large`, and PHP did not run.
- For the `nesting` bodies the JSON held all four names, the one with 65 keys included.
- The bodies of 2 MiB and 9 MiB arrived as JSON that held the whole value.

**RoadRunner with `http.raw_body` on.** Every body arrived as sent, at every size. `parse_str()` of the
URL-encoded bodies gave what it gave on the six servers.

**Carried over or added.** No worker reported query or form values that the request did not carry. On nginx with
PHP-FPM, `getallheaders()` reported `Content-Type` and `Content-Length` with empty values on the requests that
sent neither.

**For the decision.** Where PHP ran, it dropped input past a limit and the response was still `200 OK`. nginx,
and the built-in server on PHP 8.6, refused a body before PHP ran.

- Past `max_input_vars` and `post_max_size`, a script can tell from `error_get_last()` before it does anything
  else. On FrankenPHP in worker mode the message was a different one for one request.
- Past `max_input_nesting_level` nothing tells the script. The parameter is absent.
- `$_POST` from a URL-encoded body, `$_POST` from a multipart body and `parse_str()` do not keep the same number
  of names past `max_input_vars`.
- Where PHP ran past `post_max_size`, the whole body was still in `php://input`, for a multipart body too.
- With `enable_post_data_reading` off, PHP did not parse the body before the script ran, so it applied neither
  `max_input_vars` nor `post_max_size` then. `request_parse_body()` still applied `max_input_vars`, and the
  built-in server on PHP 8.6 still refused 9 MiB.