# split-cookies

## The question

When a client sends its cookies over HTTP/2 as separate `cookie` fields, what does each server hand to PHP?

## Why it matters

The `matter/http` component will read the `Cookie` header itself. The `cookies` case showed that two `Cookie`
lines over HTTP/1.1 reach PHP joined with a comma on five of six servers, which damages the cookie at the join.
Over HTTP/2 a client may send each cookie as a field of its own, and RFC 9113 section 8.2.3 says the fields must
be joined with a semicolon and a space before they are passed to anything that is not HTTP/2. The answer shows
whether each server does that, and so whether the component's cookie reader needs a rule for a value joined
another way.

## Method

**The targets.** The case runs on the 14 default targets and on 10 targets that each change what their server
needs to accept HTTP/2 on its cleartext port. Each of the 10 exists once for PHP 8.5 and once for PHP 8.6.

| Service | Server | What is changed |
| --- | --- | --- |
| `nginx-fpm-h2-*` | nginx with PHP-FPM | `http2 on` in the server block |
| `apache-fpm-h2-*` | Apache with PHP-FPM | `mod_http2` loaded, and `Protocols h2c http/1.1` |
| `apache-mod-php-h2-*` | Apache with mod_php | `mod_http2` enabled, and `Protocols h2c http/1.1` |
| `apache-mod-php-h2-no-stack-limit-*` | Apache with mod_php | The same, and `zend.max_allowed_stack_size` set to -1 |
| `roadrunner-h2-*` | RoadRunner | `http.http2.h2c` on |

Every target was reached in cleartext on its port 80. No target has TLS. FrankenPHP has no target of its own
here, because its default targets answered HTTP/2. The fourth target exists because PHP 8.5 stopped with a fatal
error on the third.

**The requests.** The `baseline` and `http1-two` requests are written to a TCP socket as HTTP/1.1, as in every
other case. The other five are sent over HTTP/2 by libcurl, through PHP's curl extension, with
`CURL_HTTP_VERSION_2_PRIOR_KNOWLEDGE`. The client opens the connection with HTTP/2 and sends no HTTP/1.1 request
first. The results state the libcurl version.

For an HTTP/2 request, the list below shows the request line and one line for each header field. libcurl sends
the method as `:method`, the path as `:path`, the `Host` line as `:authority`, and `:scheme` as `http`. It sends
each other line as one field, with its name in lower case. [test.php](test.php) defines the requests, and the
list below is generated from it.

**That the cookies left as separate fields.** libcurl logs each field it puts on a stream. The harness reads
that log for every HTTP/2 request it sends. It stops the run unless the fields logged are the fields listed, in
the same order and with none joined, dropped or added. `results.json` holds the logged fields of every send
under `sent`. For the `several` request they are these.

```text
:method: GET
:scheme: http
:authority: research.test
:path: /split-cookies/probe.php
cookie: a=1
cookie: b=2
cookie: c=3
cookie: d=4
```

The log is libcurl's own account. As a check from the receiving side, the harness's sending function was pointed
once at `nghttpd` 1.64.0 from Debian trixie's `nghttp2-server` package, started with `nghttpd -v --no-tls 8080`,
which logs the frames it receives. A request with three `Cookie` lines, `a=1,2`, `b=3` and `c=4`, arrived as
three fields in one HEADERS frame.

```text
recv (stream_id=1) :method: GET
recv (stream_id=1) :scheme: http
recv (stream_id=1) :authority: research.test
recv (stream_id=1) :path: /split-cookies/probe.php
recv (stream_id=1, sensitive) cookie: a=1,2
recv (stream_id=1, sensitive) cookie: b=3
recv (stream_id=1, sensitive) cookie: c=4
recv HEADERS frame <length=51, flags=0x05, stream_id=1>
```

That check is not part of `test.php`, and `results.json` does not hold it.

**What is recorded.** For each request, the results list `$_SERVER['SERVER_PROTOCOL']`, the `Cookie` header
wherever PHP reported it, and `$_COOKIE` in full. For RoadRunner they list the `Cookie` header, the `cookies`
field and the `protocol` field of its payload. The `cookies` field lists its names in a different order from one
request to the next. Where libcurl got no HTTP/2 response, the Response column quotes its error.

<!-- requests -->

### `baseline`

A well-formed request, sent first. The PHP version and SAPI in the servers table are read from its report.

```http
GET /split-cookies/probe.php HTTP/1.1
Host: research.test
X-Baseline: 1
Connection: close

```

### `single`

Four cookies in one `cookie` field, over HTTP/2, for comparison.

```http
GET /split-cookies/probe.php HTTP/2
Host: research.test
Cookie: a=1; b=2; c=3; d=4

```

### `two`

The same four cookies in two `cookie` fields, over HTTP/2.

```http
GET /split-cookies/probe.php HTTP/2
Host: research.test
Cookie: a=1; b=2
Cookie: c=3; d=4

```

### `several`

The same four cookies in four `cookie` fields, over HTTP/2.

```http
GET /split-cookies/probe.php HTTP/2
Host: research.test
Cookie: a=1
Cookie: b=2
Cookie: c=3
Cookie: d=4

```

### `comma`

Two `cookie` fields over HTTP/2. The value in the first holds a comma.

```http
GET /split-cookies/probe.php HTTP/2
Host: research.test
Cookie: a=1,2
Cookie: b=3

```

### `spaces`

Two `cookie` fields over HTTP/2. The value in the first holds spaces.

```http
GET /split-cookies/probe.php HTTP/2
Host: research.test
Cookie: a=one two three
Cookie: b=4

```

### `http1-two`

The four cookies in two `Cookie` header lines, over HTTP/1.1, for comparison.

```http
GET /split-cookies/probe.php HTTP/1.1
Host: research.test
Cookie: a=1; b=2
Cookie: c=3; d=4
Connection: close

```

<!-- /requests -->

## Results

<!-- results -->

Run on 2026-12-08 10:23 UTC with `php split-cookies/test.php`. Every report is in [results.json](results.json) in full. The HTTP/2 requests were sent with libcurl 8.23.0, through the curl extension of PHP 8.5.13.

### Servers

| Service | Server | Server version | PHP | SAPI | `getallheaders()` and `apache_request_headers()` |
| --- | --- | --- | --- | --- | --- |
| `apache-fpm-8.5` | Apache with PHP-FPM | `Server version: Apache/2.4.71 (Unix)` | 8.5.13 | `fpm-fcgi` | same entries, same order, in every report |
| `apache-fpm-8.6` | Apache with PHP-FPM | `Server version: Apache/2.4.71 (Unix)` | 8.6.0 | `fpm-fcgi` | same entries, same order, in every report |
| `apache-fpm-h2-8.5` | Apache with PHP-FPM, mod_http2 and `Protocols h2c http/1.1` | `Server version: Apache/2.4.71 (Unix)` | 8.5.13 | `fpm-fcgi` | same entries, same order, in every report |
| `apache-fpm-h2-8.6` | Apache with PHP-FPM, mod_http2 and `Protocols h2c http/1.1` | `Server version: Apache/2.4.71 (Unix)` | 8.6.0 | `fpm-fcgi` | same entries, same order, in every report |
| `apache-mod-php-8.5` | Apache with mod_php | `Server version: Apache/2.4.71 (Debian)` | 8.5.13 | `apache2handler` | same entries, same order, in every report |
| `apache-mod-php-8.6` | Apache with mod_php | `Server version: Apache/2.4.71 (Debian)` | 8.6.0 | `apache2handler` | same entries, same order, in every report |
| `apache-mod-php-h2-8.5` | Apache with mod_php, mod_http2 and `Protocols h2c http/1.1` | `Server version: Apache/2.4.71 (Debian)` | 8.5.13 | `apache2handler` | same entries, same order, in every report |
| `apache-mod-php-h2-8.6` | Apache with mod_php, mod_http2 and `Protocols h2c http/1.1` | `Server version: Apache/2.4.71 (Debian)` | 8.6.0 | `apache2handler` | same entries, same order, in every report |
| `apache-mod-php-h2-no-stack-limit-8.5` | Apache with mod_php, mod_http2, `Protocols h2c http/1.1` and `zend.max_allowed_stack_size` -1 | `Server version: Apache/2.4.71 (Debian)` | 8.5.13 | `apache2handler` | same entries, same order, in every report |
| `apache-mod-php-h2-no-stack-limit-8.6` | Apache with mod_php, mod_http2, `Protocols h2c http/1.1` and `zend.max_allowed_stack_size` -1 | `Server version: Apache/2.4.71 (Debian)` | 8.6.0 | `apache2handler` | same entries, same order, in every report |
| `frankenphp-classic-8.5` | FrankenPHP, classic mode | `FrankenPHP v1.14.1 PHP 8.5.13 Caddy v2.11.9 h1:bhZtcRKQOq0fuLvEgCdPYvUxXyGn9kzjG4lh2332DTE=` | 8.5.13 | `frankenphp` | same entries in every report, not always in the same order |
| `frankenphp-classic-8.6` | FrankenPHP, classic mode | `FrankenPHP v1.14.1 PHP 8.6.0 Caddy v2.11.9 h1:bhZtcRKQOq0fuLvEgCdPYvUxXyGn9kzjG4lh2332DTE=` | 8.6.0 | `frankenphp` | same entries in every report, not always in the same order |
| `frankenphp-worker-8.5` | FrankenPHP, worker mode | `FrankenPHP v1.14.1 PHP 8.5.13 Caddy v2.11.9 h1:bhZtcRKQOq0fuLvEgCdPYvUxXyGn9kzjG4lh2332DTE=` | 8.5.13 | `frankenphp` | same entries, same order, in every report |
| `frankenphp-worker-8.6` | FrankenPHP, worker mode | `FrankenPHP v1.14.1 PHP 8.6.0 Caddy v2.11.9 h1:bhZtcRKQOq0fuLvEgCdPYvUxXyGn9kzjG4lh2332DTE=` | 8.6.0 | `frankenphp` | same entries in every report, not always in the same order |
| `nginx-fpm-8.5` | nginx with PHP-FPM | `nginx version: nginx/1.31.10` | 8.5.13 | `fpm-fcgi` | same entries, same order, in every report |
| `nginx-fpm-8.6` | nginx with PHP-FPM | `nginx version: nginx/1.31.10` | 8.6.0 | `fpm-fcgi` | same entries, same order, in every report |
| `nginx-fpm-h2-8.5` | nginx with PHP-FPM, `http2 on` | `nginx version: nginx/1.31.10` | 8.5.13 | `fpm-fcgi` | same entries, same order, in every report |
| `nginx-fpm-h2-8.6` | nginx with PHP-FPM, `http2 on` | `nginx version: nginx/1.31.10` | 8.6.0 | `fpm-fcgi` | same entries, same order, in every report |
| `php-builtin-8.5` | PHP built-in server | `PHP 8.5.13` | 8.5.13 | `cli-server` | same entries, same order, in every report |
| `php-builtin-8.6` | PHP built-in server | `PHP 8.6.0` | 8.6.0 | `cli-server` | same entries, same order, in every report |
| `roadrunner-8.5` | RoadRunner | `rr version 3.3.2 (build time: 2026-12-03T05:52:16+0000, go1.27.4), OS: linux, arch: arm64` | 8.5.13 | `cli` | neither exists |
| `roadrunner-8.6` | RoadRunner | `rr version 3.3.2 (build time: 2026-12-03T05:52:16+0000, go1.27.4), OS: linux, arch: arm64` | 8.6.0 | `cli` | neither exists |
| `roadrunner-h2-8.5` | RoadRunner, `http.http2.h2c` on | `rr version 3.3.2 (build time: 2026-12-03T05:52:16+0000, go1.27.4), OS: linux, arch: arm64` | 8.5.13 | `cli` | neither exists |
| `roadrunner-h2-8.6` | RoadRunner, `http.http2.h2c` on | `rr version 3.3.2 (build time: 2026-12-03T05:52:16+0000, go1.27.4), OS: linux, arch: arm64` | 8.6.0 | `cli` | neither exists |

### Overview

Each cell is the status code of the response, or what happened in place of one. Bold marks a request that reached PHP.

| Request | `apache-fpm-8.5` | `apache-fpm-8.6` | `apache-fpm-h2-8.5` | `apache-fpm-h2-8.6` | `apache-mod-php-8.5` | `apache-mod-php-8.6` | `apache-mod-php-h2-8.5` | `apache-mod-php-h2-8.6` | `apache-mod-php-h2-no-stack-limit-8.5` | `apache-mod-php-h2-no-stack-limit-8.6` | `frankenphp-classic-8.5` | `frankenphp-classic-8.6` | `frankenphp-worker-8.5` | `frankenphp-worker-8.6` | `nginx-fpm-8.5` | `nginx-fpm-8.6` | `nginx-fpm-h2-8.5` | `nginx-fpm-h2-8.6` | `php-builtin-8.5` | `php-builtin-8.6` | `roadrunner-8.5` | `roadrunner-8.6` | `roadrunner-h2-8.5` | `roadrunner-h2-8.6` |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `baseline` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `single` | closed | closed | **200** | **200** | closed | closed | 200 | **200** | **200** | **200** | **200** | **200** | **200** | **200** | closed | closed | **200** | **200** | closed | closed | closed | closed | **200** | **200** |
| `two` | closed | closed | **200** | **200** | closed | closed | 200 | **200** | **200** | **200** | **200** | **200** | **200** | **200** | closed | closed | **200** | **200** | closed | closed | closed | closed | **200** | **200** |
| `several` | closed | closed | **200** | **200** | closed | closed | 200 | **200** | **200** | **200** | **200** | **200** | **200** | **200** | closed | closed | **200** | **200** | closed | closed | closed | closed | **200** | **200** |
| `comma` | closed | closed | **200** | **200** | closed | closed | 200 | **200** | **200** | **200** | **200** | **200** | **200** | **200** | closed | closed | **200** | **200** | closed | closed | closed | closed | **200** | **200** |
| `spaces` | closed | closed | **200** | **200** | closed | closed | 200 | **200** | **200** | **200** | **200** | **200** | **200** | **200** | closed | closed | **200** | **200** | closed | closed | closed | closed | **200** | **200** |
| `http1-two` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |

### Results for `baseline`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"` |
| `apache-fpm-h2-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"` |
| `apache-fpm-h2-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"` |
| `apache-mod-php-h2-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"` |
| `apache-mod-php-h2-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"` |
| `apache-mod-php-h2-no-stack-limit-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"` |
| `apache-mod-php-h2-no-stack-limit-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"` |
| `nginx-fpm-h2-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"` |
| `nginx-fpm-h2-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload header['X-Baseline']` = `["1"]` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload header['X-Baseline']` = `["1"]` |
| `roadrunner-h2-8.5` | `HTTP/1.1 200 OK` | yes | `payload header['X-Baseline']` = `["1"]` |
| `roadrunner-h2-8.6` | `HTTP/1.1 200 OK` | yes | `payload header['X-Baseline']` = `["1"]` |

### Results for `single`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | no response, `libcurl: Remote peer returned unexpected data while we expected SETTINGS frame. Perhaps, peer does not support HTTP/2 properly.` | no |  |
| `apache-fpm-8.6` | no response, `libcurl: Remote peer returned unexpected data while we expected SETTINGS frame. Perhaps, peer does not support HTTP/2 properly.` | no |  |
| `apache-fpm-h2-8.5` | `HTTP/2 200` | yes | `$_SERVER['SERVER_PROTOCOL']` = `"HTTP/2.0"`<br>`$_SERVER['HTTP_COOKIE']` = `"a=1; b=2; c=3; d=4"`<br>`$_COOKIE` = `{"a":"1","b":"2","c":"3","d":"4"}`<br>`getallheaders()['Cookie']` = `"a=1; b=2; c=3; d=4"` |
| `apache-fpm-h2-8.6` | `HTTP/2 200` | yes | `$_SERVER['SERVER_PROTOCOL']` = `"HTTP/2.0"`<br>`$_SERVER['HTTP_COOKIE']` = `"a=1; b=2; c=3; d=4"`<br>`$_COOKIE` = `{"a":"1","b":"2","c":"3","d":"4"}`<br>`getallheaders()['Cookie']` = `"a=1; b=2; c=3; d=4"` |
| `apache-mod-php-8.5` | no response, `libcurl: Remote peer returned unexpected data while we expected SETTINGS frame. Perhaps, peer does not support HTTP/2 properly.` | no |  |
| `apache-mod-php-8.6` | no response, `libcurl: Remote peer returned unexpected data while we expected SETTINGS frame. Perhaps, peer does not support HTTP/2 properly.` | no |  |
| `apache-mod-php-h2-8.5` | `HTTP/2 200`, with `Fatal error: Uncaught Error: Maximum call stack size of 8339456 bytes (zend.max_allowed_stack_size - zend.reserved_stack_size) reached. Infinite recursion? in /var/www/html/split-cookies/probe.php:7 S` as the body | no |  |
| `apache-mod-php-h2-8.6` | `HTTP/2 200` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1; b=2; c=3; d=4"`<br>`$_SERVER['SERVER_PROTOCOL']` = `"HTTP/2.0"`<br>`$_COOKIE` = `{"a":"1","b":"2","c":"3","d":"4"}`<br>`getallheaders()['Cookie']` = `"a=1; b=2; c=3; d=4"` |
| `apache-mod-php-h2-no-stack-limit-8.5` | `HTTP/2 200` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1; b=2; c=3; d=4"`<br>`$_SERVER['SERVER_PROTOCOL']` = `"HTTP/2.0"`<br>`$_COOKIE` = `{"a":"1","b":"2","c":"3","d":"4"}`<br>`getallheaders()['Cookie']` = `"a=1; b=2; c=3; d=4"` |
| `apache-mod-php-h2-no-stack-limit-8.6` | `HTTP/2 200` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1; b=2; c=3; d=4"`<br>`$_SERVER['SERVER_PROTOCOL']` = `"HTTP/2.0"`<br>`$_COOKIE` = `{"a":"1","b":"2","c":"3","d":"4"}`<br>`getallheaders()['Cookie']` = `"a=1; b=2; c=3; d=4"` |
| `frankenphp-classic-8.5` | `HTTP/2 200` | yes | `$_SERVER['SERVER_PROTOCOL']` = `"HTTP/2.0"`<br>`$_SERVER['HTTP_COOKIE']` = `"a=1; b=2; c=3; d=4"`<br>`$_COOKIE` = `{"a":"1","b":"2","c":"3","d":"4"}`<br>`getallheaders()['Cookie']` = `"a=1; b=2; c=3; d=4"` |
| `frankenphp-classic-8.6` | `HTTP/2 200` | yes | `$_SERVER['SERVER_PROTOCOL']` = `"HTTP/2.0"`<br>`$_SERVER['HTTP_COOKIE']` = `"a=1; b=2; c=3; d=4"`<br>`$_COOKIE` = `{"a":"1","b":"2","c":"3","d":"4"}`<br>`getallheaders()['Cookie']` = `"a=1; b=2; c=3; d=4"` |
| `frankenphp-worker-8.5` | `HTTP/2 200` | yes | `$_SERVER['SERVER_PROTOCOL']` = `"HTTP/2.0"`<br>`$_SERVER['HTTP_COOKIE']` = `"a=1; b=2; c=3; d=4"`<br>`$_COOKIE` = `{"a":"1","b":"2","c":"3","d":"4"}`<br>`getallheaders()['Cookie']` = `"a=1; b=2; c=3; d=4"` |
| `frankenphp-worker-8.6` | `HTTP/2 200` | yes | `$_SERVER['SERVER_PROTOCOL']` = `"HTTP/2.0"`<br>`$_SERVER['HTTP_COOKIE']` = `"a=1; b=2; c=3; d=4"`<br>`$_COOKIE` = `{"a":"1","b":"2","c":"3","d":"4"}`<br>`getallheaders()['Cookie']` = `"a=1; b=2; c=3; d=4"` |
| `nginx-fpm-8.5` | no response, `libcurl: Remote peer returned unexpected data while we expected SETTINGS frame. Perhaps, peer does not support HTTP/2 properly.` | no |  |
| `nginx-fpm-8.6` | no response, `libcurl: Remote peer returned unexpected data while we expected SETTINGS frame. Perhaps, peer does not support HTTP/2 properly.` | no |  |
| `nginx-fpm-h2-8.5` | `HTTP/2 200` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1; b=2; c=3; d=4"`<br>`$_SERVER['SERVER_PROTOCOL']` = `"HTTP/2.0"`<br>`$_COOKIE` = `{"a":"1","b":"2","c":"3","d":"4"}`<br>`getallheaders()['Cookie']` = `"a=1; b=2; c=3; d=4"` |
| `nginx-fpm-h2-8.6` | `HTTP/2 200` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1; b=2; c=3; d=4"`<br>`$_SERVER['SERVER_PROTOCOL']` = `"HTTP/2.0"`<br>`$_COOKIE` = `{"a":"1","b":"2","c":"3","d":"4"}`<br>`getallheaders()['Cookie']` = `"a=1; b=2; c=3; d=4"` |
| `php-builtin-8.5` | no response, `libcurl: Error in the HTTP2 framing layer` | no |  |
| `php-builtin-8.6` | no response, `libcurl: Error in the HTTP2 framing layer` | no |  |
| `roadrunner-8.5` | no response, `libcurl: Remote peer returned unexpected data while we expected SETTINGS frame. Perhaps, peer does not support HTTP/2 properly.` | no |  |
| `roadrunner-8.6` | no response, `libcurl: Remote peer returned unexpected data while we expected SETTINGS frame. Perhaps, peer does not support HTTP/2 properly.` | no |  |
| `roadrunner-h2-8.5` | `HTTP/2 200` | yes | `$_COOKIE` = `[]`<br>`payload header['Cookie']` = `["a=1; b=2; c=3; d=4"]`<br>`payload cookies` = `{"c":["3"],"d":["4"],"a":["1"],"b":["2"]}`<br>`payload protocol` = `"HTTP/2.0"` |
| `roadrunner-h2-8.6` | `HTTP/2 200` | yes | `$_COOKIE` = `[]`<br>`payload header['Cookie']` = `["a=1; b=2; c=3; d=4"]`<br>`payload cookies` = `{"c":["3"],"d":["4"],"a":["1"],"b":["2"]}`<br>`payload protocol` = `"HTTP/2.0"` |

### Results for `two`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | no response, `libcurl: Remote peer returned unexpected data while we expected SETTINGS frame. Perhaps, peer does not support HTTP/2 properly.` | no |  |
| `apache-fpm-8.6` | no response, `libcurl: Remote peer returned unexpected data while we expected SETTINGS frame. Perhaps, peer does not support HTTP/2 properly.` | no |  |
| `apache-fpm-h2-8.5` | `HTTP/2 200` | yes | `$_SERVER['SERVER_PROTOCOL']` = `"HTTP/2.0"`<br>`$_SERVER['HTTP_COOKIE']` = `"a=1; b=2; c=3; d=4"`<br>`$_COOKIE` = `{"a":"1","b":"2","c":"3","d":"4"}`<br>`getallheaders()['Cookie']` = `"a=1; b=2; c=3; d=4"` |
| `apache-fpm-h2-8.6` | `HTTP/2 200` | yes | `$_SERVER['SERVER_PROTOCOL']` = `"HTTP/2.0"`<br>`$_SERVER['HTTP_COOKIE']` = `"a=1; b=2; c=3; d=4"`<br>`$_COOKIE` = `{"a":"1","b":"2","c":"3","d":"4"}`<br>`getallheaders()['Cookie']` = `"a=1; b=2; c=3; d=4"` |
| `apache-mod-php-8.5` | no response, `libcurl: Remote peer returned unexpected data while we expected SETTINGS frame. Perhaps, peer does not support HTTP/2 properly.` | no |  |
| `apache-mod-php-8.6` | no response, `libcurl: Remote peer returned unexpected data while we expected SETTINGS frame. Perhaps, peer does not support HTTP/2 properly.` | no |  |
| `apache-mod-php-h2-8.5` | `HTTP/2 200`, with `Fatal error: Uncaught Error: Maximum call stack size of 8339456 bytes (zend.max_allowed_stack_size - zend.reserved_stack_size) reached. Infinite recursion? in /var/www/html/split-cookies/probe.php:7 S` as the body | no |  |
| `apache-mod-php-h2-8.6` | `HTTP/2 200` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1; b=2; c=3; d=4"`<br>`$_SERVER['SERVER_PROTOCOL']` = `"HTTP/2.0"`<br>`$_COOKIE` = `{"a":"1","b":"2","c":"3","d":"4"}`<br>`getallheaders()['Cookie']` = `"a=1; b=2; c=3; d=4"` |
| `apache-mod-php-h2-no-stack-limit-8.5` | `HTTP/2 200` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1; b=2; c=3; d=4"`<br>`$_SERVER['SERVER_PROTOCOL']` = `"HTTP/2.0"`<br>`$_COOKIE` = `{"a":"1","b":"2","c":"3","d":"4"}`<br>`getallheaders()['Cookie']` = `"a=1; b=2; c=3; d=4"` |
| `apache-mod-php-h2-no-stack-limit-8.6` | `HTTP/2 200` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1; b=2; c=3; d=4"`<br>`$_SERVER['SERVER_PROTOCOL']` = `"HTTP/2.0"`<br>`$_COOKIE` = `{"a":"1","b":"2","c":"3","d":"4"}`<br>`getallheaders()['Cookie']` = `"a=1; b=2; c=3; d=4"` |
| `frankenphp-classic-8.5` | `HTTP/2 200` | yes | `$_SERVER['SERVER_PROTOCOL']` = `"HTTP/2.0"`<br>`$_SERVER['HTTP_COOKIE']` = `"a=1; b=2; c=3; d=4"`<br>`$_COOKIE` = `{"a":"1","b":"2","c":"3","d":"4"}`<br>`getallheaders()['Cookie']` = `"a=1; b=2; c=3; d=4"` |
| `frankenphp-classic-8.6` | `HTTP/2 200` | yes | `$_SERVER['SERVER_PROTOCOL']` = `"HTTP/2.0"`<br>`$_SERVER['HTTP_COOKIE']` = `"a=1; b=2; c=3; d=4"`<br>`$_COOKIE` = `{"a":"1","b":"2","c":"3","d":"4"}`<br>`getallheaders()['Cookie']` = `"a=1; b=2; c=3; d=4"` |
| `frankenphp-worker-8.5` | `HTTP/2 200` | yes | `$_SERVER['SERVER_PROTOCOL']` = `"HTTP/2.0"`<br>`$_SERVER['HTTP_COOKIE']` = `"a=1; b=2; c=3; d=4"`<br>`$_COOKIE` = `{"a":"1","b":"2","c":"3","d":"4"}`<br>`getallheaders()['Cookie']` = `"a=1; b=2; c=3; d=4"` |
| `frankenphp-worker-8.6` | `HTTP/2 200` | yes | `$_SERVER['SERVER_PROTOCOL']` = `"HTTP/2.0"`<br>`$_SERVER['HTTP_COOKIE']` = `"a=1; b=2; c=3; d=4"`<br>`$_COOKIE` = `{"a":"1","b":"2","c":"3","d":"4"}`<br>`getallheaders()['Cookie']` = `"a=1; b=2; c=3; d=4"` |
| `nginx-fpm-8.5` | no response, `libcurl: Remote peer returned unexpected data while we expected SETTINGS frame. Perhaps, peer does not support HTTP/2 properly.` | no |  |
| `nginx-fpm-8.6` | no response, `libcurl: Remote peer returned unexpected data while we expected SETTINGS frame. Perhaps, peer does not support HTTP/2 properly.` | no |  |
| `nginx-fpm-h2-8.5` | `HTTP/2 200` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1; b=2; c=3; d=4"`<br>`$_SERVER['SERVER_PROTOCOL']` = `"HTTP/2.0"`<br>`$_COOKIE` = `{"a":"1","b":"2","c":"3","d":"4"}`<br>`getallheaders()['Cookie']` = `"a=1; b=2; c=3; d=4"` |
| `nginx-fpm-h2-8.6` | `HTTP/2 200` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1; b=2; c=3; d=4"`<br>`$_SERVER['SERVER_PROTOCOL']` = `"HTTP/2.0"`<br>`$_COOKIE` = `{"a":"1","b":"2","c":"3","d":"4"}`<br>`getallheaders()['Cookie']` = `"a=1; b=2; c=3; d=4"` |
| `php-builtin-8.5` | no response, `libcurl: Error in the HTTP2 framing layer` | no |  |
| `php-builtin-8.6` | no response, `libcurl: Error in the HTTP2 framing layer` | no |  |
| `roadrunner-8.5` | no response, `libcurl: Remote peer returned unexpected data while we expected SETTINGS frame. Perhaps, peer does not support HTTP/2 properly.` | no |  |
| `roadrunner-8.6` | no response, `libcurl: Remote peer returned unexpected data while we expected SETTINGS frame. Perhaps, peer does not support HTTP/2 properly.` | no |  |
| `roadrunner-h2-8.5` | `HTTP/2 200` | yes | `$_COOKIE` = `[]`<br>`payload header['Cookie']` = `["a=1; b=2; c=3; d=4"]`<br>`payload cookies` = `{"b":["2"],"c":["3"],"d":["4"],"a":["1"]}`<br>`payload protocol` = `"HTTP/2.0"` |
| `roadrunner-h2-8.6` | `HTTP/2 200` | yes | `$_COOKIE` = `[]`<br>`payload header['Cookie']` = `["a=1; b=2; c=3; d=4"]`<br>`payload cookies` = `{"c":["3"],"d":["4"],"a":["1"],"b":["2"]}`<br>`payload protocol` = `"HTTP/2.0"` |

### Results for `several`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | no response, `libcurl: Remote peer returned unexpected data while we expected SETTINGS frame. Perhaps, peer does not support HTTP/2 properly.` | no |  |
| `apache-fpm-8.6` | no response, `libcurl: Remote peer returned unexpected data while we expected SETTINGS frame. Perhaps, peer does not support HTTP/2 properly.` | no |  |
| `apache-fpm-h2-8.5` | `HTTP/2 200` | yes | `$_SERVER['SERVER_PROTOCOL']` = `"HTTP/2.0"`<br>`$_SERVER['HTTP_COOKIE']` = `"a=1; b=2; c=3; d=4"`<br>`$_COOKIE` = `{"a":"1","b":"2","c":"3","d":"4"}`<br>`getallheaders()['Cookie']` = `"a=1; b=2; c=3; d=4"` |
| `apache-fpm-h2-8.6` | `HTTP/2 200` | yes | `$_SERVER['SERVER_PROTOCOL']` = `"HTTP/2.0"`<br>`$_SERVER['HTTP_COOKIE']` = `"a=1; b=2; c=3; d=4"`<br>`$_COOKIE` = `{"a":"1","b":"2","c":"3","d":"4"}`<br>`getallheaders()['Cookie']` = `"a=1; b=2; c=3; d=4"` |
| `apache-mod-php-8.5` | no response, `libcurl: Remote peer returned unexpected data while we expected SETTINGS frame. Perhaps, peer does not support HTTP/2 properly.` | no |  |
| `apache-mod-php-8.6` | no response, `libcurl: Remote peer returned unexpected data while we expected SETTINGS frame. Perhaps, peer does not support HTTP/2 properly.` | no |  |
| `apache-mod-php-h2-8.5` | `HTTP/2 200`, with `Fatal error: Uncaught Error: Maximum call stack size of 8339456 bytes (zend.max_allowed_stack_size - zend.reserved_stack_size) reached. Infinite recursion? in /var/www/html/split-cookies/probe.php:7 S` as the body | no |  |
| `apache-mod-php-h2-8.6` | `HTTP/2 200` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1; b=2; c=3; d=4"`<br>`$_SERVER['SERVER_PROTOCOL']` = `"HTTP/2.0"`<br>`$_COOKIE` = `{"a":"1","b":"2","c":"3","d":"4"}`<br>`getallheaders()['Cookie']` = `"a=1; b=2; c=3; d=4"` |
| `apache-mod-php-h2-no-stack-limit-8.5` | `HTTP/2 200` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1; b=2; c=3; d=4"`<br>`$_SERVER['SERVER_PROTOCOL']` = `"HTTP/2.0"`<br>`$_COOKIE` = `{"a":"1","b":"2","c":"3","d":"4"}`<br>`getallheaders()['Cookie']` = `"a=1; b=2; c=3; d=4"` |
| `apache-mod-php-h2-no-stack-limit-8.6` | `HTTP/2 200` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1; b=2; c=3; d=4"`<br>`$_SERVER['SERVER_PROTOCOL']` = `"HTTP/2.0"`<br>`$_COOKIE` = `{"a":"1","b":"2","c":"3","d":"4"}`<br>`getallheaders()['Cookie']` = `"a=1; b=2; c=3; d=4"` |
| `frankenphp-classic-8.5` | `HTTP/2 200` | yes | `$_SERVER['SERVER_PROTOCOL']` = `"HTTP/2.0"`<br>`$_SERVER['HTTP_COOKIE']` = `"a=1; b=2; c=3; d=4"`<br>`$_COOKIE` = `{"a":"1","b":"2","c":"3","d":"4"}`<br>`getallheaders()['Cookie']` = `"a=1; b=2; c=3; d=4"` |
| `frankenphp-classic-8.6` | `HTTP/2 200` | yes | `$_SERVER['SERVER_PROTOCOL']` = `"HTTP/2.0"`<br>`$_SERVER['HTTP_COOKIE']` = `"a=1; b=2; c=3; d=4"`<br>`$_COOKIE` = `{"a":"1","b":"2","c":"3","d":"4"}`<br>`getallheaders()['Cookie']` = `"a=1; b=2; c=3; d=4"` |
| `frankenphp-worker-8.5` | `HTTP/2 200` | yes | `$_SERVER['SERVER_PROTOCOL']` = `"HTTP/2.0"`<br>`$_SERVER['HTTP_COOKIE']` = `"a=1; b=2; c=3; d=4"`<br>`$_COOKIE` = `{"a":"1","b":"2","c":"3","d":"4"}`<br>`getallheaders()['Cookie']` = `"a=1; b=2; c=3; d=4"` |
| `frankenphp-worker-8.6` | `HTTP/2 200` | yes | `$_SERVER['SERVER_PROTOCOL']` = `"HTTP/2.0"`<br>`$_SERVER['HTTP_COOKIE']` = `"a=1; b=2; c=3; d=4"`<br>`$_COOKIE` = `{"a":"1","b":"2","c":"3","d":"4"}`<br>`getallheaders()['Cookie']` = `"a=1; b=2; c=3; d=4"` |
| `nginx-fpm-8.5` | no response, `libcurl: Remote peer returned unexpected data while we expected SETTINGS frame. Perhaps, peer does not support HTTP/2 properly.` | no |  |
| `nginx-fpm-8.6` | no response, `libcurl: Remote peer returned unexpected data while we expected SETTINGS frame. Perhaps, peer does not support HTTP/2 properly.` | no |  |
| `nginx-fpm-h2-8.5` | `HTTP/2 200` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1; b=2; c=3; d=4"`<br>`$_SERVER['SERVER_PROTOCOL']` = `"HTTP/2.0"`<br>`$_COOKIE` = `{"a":"1","b":"2","c":"3","d":"4"}`<br>`getallheaders()['Cookie']` = `"a=1; b=2; c=3; d=4"` |
| `nginx-fpm-h2-8.6` | `HTTP/2 200` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1; b=2; c=3; d=4"`<br>`$_SERVER['SERVER_PROTOCOL']` = `"HTTP/2.0"`<br>`$_COOKIE` = `{"a":"1","b":"2","c":"3","d":"4"}`<br>`getallheaders()['Cookie']` = `"a=1; b=2; c=3; d=4"` |
| `php-builtin-8.5` | no response, `libcurl: Error in the HTTP2 framing layer` | no |  |
| `php-builtin-8.6` | no response, `libcurl: Error in the HTTP2 framing layer` | no |  |
| `roadrunner-8.5` | no response, `libcurl: Remote peer returned unexpected data while we expected SETTINGS frame. Perhaps, peer does not support HTTP/2 properly.` | no |  |
| `roadrunner-8.6` | no response, `libcurl: Remote peer returned unexpected data while we expected SETTINGS frame. Perhaps, peer does not support HTTP/2 properly.` | no |  |
| `roadrunner-h2-8.5` | `HTTP/2 200` | yes | `$_COOKIE` = `[]`<br>`payload header['Cookie']` = `["a=1; b=2; c=3; d=4"]`<br>`payload cookies` = `{"a":["1"],"b":["2"],"c":["3"],"d":["4"]}`<br>`payload protocol` = `"HTTP/2.0"` |
| `roadrunner-h2-8.6` | `HTTP/2 200` | yes | `$_COOKIE` = `[]`<br>`payload header['Cookie']` = `["a=1; b=2; c=3; d=4"]`<br>`payload cookies` = `{"a":["1"],"b":["2"],"c":["3"],"d":["4"]}`<br>`payload protocol` = `"HTTP/2.0"` |

### Results for `comma`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | no response, `libcurl: Remote peer returned unexpected data while we expected SETTINGS frame. Perhaps, peer does not support HTTP/2 properly.` | no |  |
| `apache-fpm-8.6` | no response, `libcurl: Remote peer returned unexpected data while we expected SETTINGS frame. Perhaps, peer does not support HTTP/2 properly.` | no |  |
| `apache-fpm-h2-8.5` | `HTTP/2 200` | yes | `$_SERVER['SERVER_PROTOCOL']` = `"HTTP/2.0"`<br>`$_SERVER['HTTP_COOKIE']` = `"a=1,2; b=3"`<br>`$_COOKIE` = `{"a":"1,2","b":"3"}`<br>`getallheaders()['Cookie']` = `"a=1,2; b=3"` |
| `apache-fpm-h2-8.6` | `HTTP/2 200` | yes | `$_SERVER['SERVER_PROTOCOL']` = `"HTTP/2.0"`<br>`$_SERVER['HTTP_COOKIE']` = `"a=1,2; b=3"`<br>`$_COOKIE` = `{"a":"1,2","b":"3"}`<br>`getallheaders()['Cookie']` = `"a=1,2; b=3"` |
| `apache-mod-php-8.5` | no response, `libcurl: Remote peer returned unexpected data while we expected SETTINGS frame. Perhaps, peer does not support HTTP/2 properly.` | no |  |
| `apache-mod-php-8.6` | no response, `libcurl: Remote peer returned unexpected data while we expected SETTINGS frame. Perhaps, peer does not support HTTP/2 properly.` | no |  |
| `apache-mod-php-h2-8.5` | `HTTP/2 200`, with `Fatal error: Uncaught Error: Maximum call stack size of 8339456 bytes (zend.max_allowed_stack_size - zend.reserved_stack_size) reached. Infinite recursion? in /var/www/html/split-cookies/probe.php:7 S` as the body | no |  |
| `apache-mod-php-h2-8.6` | `HTTP/2 200` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1,2; b=3"`<br>`$_SERVER['SERVER_PROTOCOL']` = `"HTTP/2.0"`<br>`$_COOKIE` = `{"a":"1,2","b":"3"}`<br>`getallheaders()['Cookie']` = `"a=1,2; b=3"` |
| `apache-mod-php-h2-no-stack-limit-8.5` | `HTTP/2 200` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1,2; b=3"`<br>`$_SERVER['SERVER_PROTOCOL']` = `"HTTP/2.0"`<br>`$_COOKIE` = `{"a":"1,2","b":"3"}`<br>`getallheaders()['Cookie']` = `"a=1,2; b=3"` |
| `apache-mod-php-h2-no-stack-limit-8.6` | `HTTP/2 200` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1,2; b=3"`<br>`$_SERVER['SERVER_PROTOCOL']` = `"HTTP/2.0"`<br>`$_COOKIE` = `{"a":"1,2","b":"3"}`<br>`getallheaders()['Cookie']` = `"a=1,2; b=3"` |
| `frankenphp-classic-8.5` | `HTTP/2 200` | yes | `$_SERVER['SERVER_PROTOCOL']` = `"HTTP/2.0"`<br>`$_SERVER['HTTP_COOKIE']` = `"a=1,2; b=3"`<br>`$_COOKIE` = `{"a":"1,2","b":"3"}`<br>`getallheaders()['Cookie']` = `"a=1,2; b=3"` |
| `frankenphp-classic-8.6` | `HTTP/2 200` | yes | `$_SERVER['SERVER_PROTOCOL']` = `"HTTP/2.0"`<br>`$_SERVER['HTTP_COOKIE']` = `"a=1,2; b=3"`<br>`$_COOKIE` = `{"a":"1,2","b":"3"}`<br>`getallheaders()['Cookie']` = `"a=1,2; b=3"` |
| `frankenphp-worker-8.5` | `HTTP/2 200` | yes | `$_SERVER['SERVER_PROTOCOL']` = `"HTTP/2.0"`<br>`$_SERVER['HTTP_COOKIE']` = `"a=1,2; b=3"`<br>`$_COOKIE` = `{"a":"1,2","b":"3"}`<br>`getallheaders()['Cookie']` = `"a=1,2; b=3"` |
| `frankenphp-worker-8.6` | `HTTP/2 200` | yes | `$_SERVER['SERVER_PROTOCOL']` = `"HTTP/2.0"`<br>`$_SERVER['HTTP_COOKIE']` = `"a=1,2; b=3"`<br>`$_COOKIE` = `{"a":"1,2","b":"3"}`<br>`getallheaders()['Cookie']` = `"a=1,2; b=3"` |
| `nginx-fpm-8.5` | no response, `libcurl: Remote peer returned unexpected data while we expected SETTINGS frame. Perhaps, peer does not support HTTP/2 properly.` | no |  |
| `nginx-fpm-8.6` | no response, `libcurl: Remote peer returned unexpected data while we expected SETTINGS frame. Perhaps, peer does not support HTTP/2 properly.` | no |  |
| `nginx-fpm-h2-8.5` | `HTTP/2 200` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1,2; b=3"`<br>`$_SERVER['SERVER_PROTOCOL']` = `"HTTP/2.0"`<br>`$_COOKIE` = `{"a":"1,2","b":"3"}`<br>`getallheaders()['Cookie']` = `"a=1,2; b=3"` |
| `nginx-fpm-h2-8.6` | `HTTP/2 200` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1,2; b=3"`<br>`$_SERVER['SERVER_PROTOCOL']` = `"HTTP/2.0"`<br>`$_COOKIE` = `{"a":"1,2","b":"3"}`<br>`getallheaders()['Cookie']` = `"a=1,2; b=3"` |
| `php-builtin-8.5` | no response, `libcurl: Error in the HTTP2 framing layer` | no |  |
| `php-builtin-8.6` | no response, `libcurl: Error in the HTTP2 framing layer` | no |  |
| `roadrunner-8.5` | no response, `libcurl: Remote peer returned unexpected data while we expected SETTINGS frame. Perhaps, peer does not support HTTP/2 properly.` | no |  |
| `roadrunner-8.6` | no response, `libcurl: Remote peer returned unexpected data while we expected SETTINGS frame. Perhaps, peer does not support HTTP/2 properly.` | no |  |
| `roadrunner-h2-8.5` | `HTTP/2 200` | yes | `$_COOKIE` = `[]`<br>`payload header['Cookie']` = `["a=1,2; b=3"]`<br>`payload cookies` = `{"a":["1,2"],"b":["3"]}`<br>`payload protocol` = `"HTTP/2.0"` |
| `roadrunner-h2-8.6` | `HTTP/2 200` | yes | `$_COOKIE` = `[]`<br>`payload header['Cookie']` = `["a=1,2; b=3"]`<br>`payload cookies` = `{"b":["3"],"a":["1,2"]}`<br>`payload protocol` = `"HTTP/2.0"` |

### Results for `spaces`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | no response, `libcurl: Remote peer returned unexpected data while we expected SETTINGS frame. Perhaps, peer does not support HTTP/2 properly.` | no |  |
| `apache-fpm-8.6` | no response, `libcurl: Remote peer returned unexpected data while we expected SETTINGS frame. Perhaps, peer does not support HTTP/2 properly.` | no |  |
| `apache-fpm-h2-8.5` | `HTTP/2 200` | yes | `$_SERVER['SERVER_PROTOCOL']` = `"HTTP/2.0"`<br>`$_SERVER['HTTP_COOKIE']` = `"a=one two three; b=4"`<br>`$_COOKIE` = `{"a":"one two three","b":"4"}`<br>`getallheaders()['Cookie']` = `"a=one two three; b=4"` |
| `apache-fpm-h2-8.6` | `HTTP/2 200` | yes | `$_SERVER['SERVER_PROTOCOL']` = `"HTTP/2.0"`<br>`$_SERVER['HTTP_COOKIE']` = `"a=one two three; b=4"`<br>`$_COOKIE` = `{"a":"one two three","b":"4"}`<br>`getallheaders()['Cookie']` = `"a=one two three; b=4"` |
| `apache-mod-php-8.5` | no response, `libcurl: Remote peer returned unexpected data while we expected SETTINGS frame. Perhaps, peer does not support HTTP/2 properly.` | no |  |
| `apache-mod-php-8.6` | no response, `libcurl: Remote peer returned unexpected data while we expected SETTINGS frame. Perhaps, peer does not support HTTP/2 properly.` | no |  |
| `apache-mod-php-h2-8.5` | `HTTP/2 200`, with `Fatal error: Uncaught Error: Maximum call stack size of 8339456 bytes (zend.max_allowed_stack_size - zend.reserved_stack_size) reached. Infinite recursion? in /var/www/html/split-cookies/probe.php:7 S` as the body | no |  |
| `apache-mod-php-h2-8.6` | `HTTP/2 200` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=one two three; b=4"`<br>`$_SERVER['SERVER_PROTOCOL']` = `"HTTP/2.0"`<br>`$_COOKIE` = `{"a":"one two three","b":"4"}`<br>`getallheaders()['Cookie']` = `"a=one two three; b=4"` |
| `apache-mod-php-h2-no-stack-limit-8.5` | `HTTP/2 200` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=one two three; b=4"`<br>`$_SERVER['SERVER_PROTOCOL']` = `"HTTP/2.0"`<br>`$_COOKIE` = `{"a":"one two three","b":"4"}`<br>`getallheaders()['Cookie']` = `"a=one two three; b=4"` |
| `apache-mod-php-h2-no-stack-limit-8.6` | `HTTP/2 200` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=one two three; b=4"`<br>`$_SERVER['SERVER_PROTOCOL']` = `"HTTP/2.0"`<br>`$_COOKIE` = `{"a":"one two three","b":"4"}`<br>`getallheaders()['Cookie']` = `"a=one two three; b=4"` |
| `frankenphp-classic-8.5` | `HTTP/2 200` | yes | `$_SERVER['SERVER_PROTOCOL']` = `"HTTP/2.0"`<br>`$_SERVER['HTTP_COOKIE']` = `"a=one two three; b=4"`<br>`$_COOKIE` = `{"a":"one two three","b":"4"}`<br>`getallheaders()['Cookie']` = `"a=one two three; b=4"` |
| `frankenphp-classic-8.6` | `HTTP/2 200` | yes | `$_SERVER['SERVER_PROTOCOL']` = `"HTTP/2.0"`<br>`$_SERVER['HTTP_COOKIE']` = `"a=one two three; b=4"`<br>`$_COOKIE` = `{"a":"one two three","b":"4"}`<br>`getallheaders()['Cookie']` = `"a=one two three; b=4"` |
| `frankenphp-worker-8.5` | `HTTP/2 200` | yes | `$_SERVER['SERVER_PROTOCOL']` = `"HTTP/2.0"`<br>`$_SERVER['HTTP_COOKIE']` = `"a=one two three; b=4"`<br>`$_COOKIE` = `{"a":"one two three","b":"4"}`<br>`getallheaders()['Cookie']` = `"a=one two three; b=4"` |
| `frankenphp-worker-8.6` | `HTTP/2 200` | yes | `$_SERVER['SERVER_PROTOCOL']` = `"HTTP/2.0"`<br>`$_SERVER['HTTP_COOKIE']` = `"a=one two three; b=4"`<br>`$_COOKIE` = `{"a":"one two three","b":"4"}`<br>`getallheaders()['Cookie']` = `"a=one two three; b=4"` |
| `nginx-fpm-8.5` | no response, `libcurl: Remote peer returned unexpected data while we expected SETTINGS frame. Perhaps, peer does not support HTTP/2 properly.` | no |  |
| `nginx-fpm-8.6` | no response, `libcurl: Remote peer returned unexpected data while we expected SETTINGS frame. Perhaps, peer does not support HTTP/2 properly.` | no |  |
| `nginx-fpm-h2-8.5` | `HTTP/2 200` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=one two three; b=4"`<br>`$_SERVER['SERVER_PROTOCOL']` = `"HTTP/2.0"`<br>`$_COOKIE` = `{"a":"one two three","b":"4"}`<br>`getallheaders()['Cookie']` = `"a=one two three; b=4"` |
| `nginx-fpm-h2-8.6` | `HTTP/2 200` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=one two three; b=4"`<br>`$_SERVER['SERVER_PROTOCOL']` = `"HTTP/2.0"`<br>`$_COOKIE` = `{"a":"one two three","b":"4"}`<br>`getallheaders()['Cookie']` = `"a=one two three; b=4"` |
| `php-builtin-8.5` | no response, `libcurl: Error in the HTTP2 framing layer` | no |  |
| `php-builtin-8.6` | no response, `libcurl: Error in the HTTP2 framing layer` | no |  |
| `roadrunner-8.5` | no response, `libcurl: Remote peer returned unexpected data while we expected SETTINGS frame. Perhaps, peer does not support HTTP/2 properly.` | no |  |
| `roadrunner-8.6` | no response, `libcurl: Remote peer returned unexpected data while we expected SETTINGS frame. Perhaps, peer does not support HTTP/2 properly.` | no |  |
| `roadrunner-h2-8.5` | `HTTP/2 200` | yes | `$_COOKIE` = `[]`<br>`payload header['Cookie']` = `["a=one two three; b=4"]`<br>`payload cookies` = `{"a":["one two three"],"b":["4"]}`<br>`payload protocol` = `"HTTP/2.0"` |
| `roadrunner-h2-8.6` | `HTTP/2 200` | yes | `$_COOKIE` = `[]`<br>`payload header['Cookie']` = `["a=one two three; b=4"]`<br>`payload cookies` = `{"a":["one two three"],"b":["4"]}`<br>`payload protocol` = `"HTTP/2.0"` |

### Results for `http1-two`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['SERVER_PROTOCOL']` = `"HTTP/1.1"`<br>`$_SERVER['HTTP_COOKIE']` = `"a=1; b=2, c=3; d=4"`<br>`$_COOKIE` = `{"a":"1","b":"2, c=3","d":"4"}`<br>`getallheaders()['Cookie']` = `"a=1; b=2, c=3; d=4"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['SERVER_PROTOCOL']` = `"HTTP/1.1"`<br>`$_SERVER['HTTP_COOKIE']` = `"a=1; b=2, c=3; d=4"`<br>`$_COOKIE` = `{"a":"1","b":"2, c=3","d":"4"}`<br>`getallheaders()['Cookie']` = `"a=1; b=2, c=3; d=4"` |
| `apache-fpm-h2-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['SERVER_PROTOCOL']` = `"HTTP/1.1"`<br>`$_SERVER['HTTP_COOKIE']` = `"a=1; b=2, c=3; d=4"`<br>`$_COOKIE` = `{"a":"1","b":"2, c=3","d":"4"}`<br>`getallheaders()['Cookie']` = `"a=1; b=2, c=3; d=4"` |
| `apache-fpm-h2-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['SERVER_PROTOCOL']` = `"HTTP/1.1"`<br>`$_SERVER['HTTP_COOKIE']` = `"a=1; b=2, c=3; d=4"`<br>`$_COOKIE` = `{"a":"1","b":"2, c=3","d":"4"}`<br>`getallheaders()['Cookie']` = `"a=1; b=2, c=3; d=4"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1; b=2, c=3; d=4"`<br>`$_SERVER['SERVER_PROTOCOL']` = `"HTTP/1.1"`<br>`$_COOKIE` = `{"a":"1","b":"2, c=3","d":"4"}`<br>`getallheaders()['Cookie']` = `"a=1; b=2, c=3; d=4"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1; b=2, c=3; d=4"`<br>`$_SERVER['SERVER_PROTOCOL']` = `"HTTP/1.1"`<br>`$_COOKIE` = `{"a":"1","b":"2, c=3","d":"4"}`<br>`getallheaders()['Cookie']` = `"a=1; b=2, c=3; d=4"` |
| `apache-mod-php-h2-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1; b=2, c=3; d=4"`<br>`$_SERVER['SERVER_PROTOCOL']` = `"HTTP/1.1"`<br>`$_COOKIE` = `{"a":"1","b":"2, c=3","d":"4"}`<br>`getallheaders()['Cookie']` = `"a=1; b=2, c=3; d=4"` |
| `apache-mod-php-h2-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1; b=2, c=3; d=4"`<br>`$_SERVER['SERVER_PROTOCOL']` = `"HTTP/1.1"`<br>`$_COOKIE` = `{"a":"1","b":"2, c=3","d":"4"}`<br>`getallheaders()['Cookie']` = `"a=1; b=2, c=3; d=4"` |
| `apache-mod-php-h2-no-stack-limit-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1; b=2, c=3; d=4"`<br>`$_SERVER['SERVER_PROTOCOL']` = `"HTTP/1.1"`<br>`$_COOKIE` = `{"a":"1","b":"2, c=3","d":"4"}`<br>`getallheaders()['Cookie']` = `"a=1; b=2, c=3; d=4"` |
| `apache-mod-php-h2-no-stack-limit-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1; b=2, c=3; d=4"`<br>`$_SERVER['SERVER_PROTOCOL']` = `"HTTP/1.1"`<br>`$_COOKIE` = `{"a":"1","b":"2, c=3","d":"4"}`<br>`getallheaders()['Cookie']` = `"a=1; b=2, c=3; d=4"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['SERVER_PROTOCOL']` = `"HTTP/1.1"`<br>`$_SERVER['HTTP_COOKIE']` = `"a=1; b=2, c=3; d=4"`<br>`$_COOKIE` = `{"a":"1","b":"2","c":"3","d":"4"}`<br>`getallheaders()['Cookie']` = `"a=1; b=2, c=3; d=4"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['SERVER_PROTOCOL']` = `"HTTP/1.1"`<br>`$_SERVER['HTTP_COOKIE']` = `"a=1; b=2, c=3; d=4"`<br>`$_COOKIE` = `{"a":"1","b":"2","c":"3","d":"4"}`<br>`getallheaders()['Cookie']` = `"a=1; b=2, c=3; d=4"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['SERVER_PROTOCOL']` = `"HTTP/1.1"`<br>`$_SERVER['HTTP_COOKIE']` = `"a=1; b=2, c=3; d=4"`<br>`$_COOKIE` = `{"a":"1","b":"2","c":"3","d":"4"}`<br>`getallheaders()['Cookie']` = `"a=1; b=2, c=3; d=4"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['SERVER_PROTOCOL']` = `"HTTP/1.1"`<br>`$_SERVER['HTTP_COOKIE']` = `"a=1; b=2, c=3; d=4"`<br>`$_COOKIE` = `{"a":"1","b":"2","c":"3","d":"4"}`<br>`getallheaders()['Cookie']` = `"a=1; b=2, c=3; d=4"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1; b=2; c=3; d=4"`<br>`$_SERVER['SERVER_PROTOCOL']` = `"HTTP/1.1"`<br>`$_COOKIE` = `{"a":"1","b":"2","c":"3","d":"4"}`<br>`getallheaders()['Cookie']` = `"a=1; b=2; c=3; d=4"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1; b=2; c=3; d=4"`<br>`$_SERVER['SERVER_PROTOCOL']` = `"HTTP/1.1"`<br>`$_COOKIE` = `{"a":"1","b":"2","c":"3","d":"4"}`<br>`getallheaders()['Cookie']` = `"a=1; b=2; c=3; d=4"` |
| `nginx-fpm-h2-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1; b=2; c=3; d=4"`<br>`$_SERVER['SERVER_PROTOCOL']` = `"HTTP/1.1"`<br>`$_COOKIE` = `{"a":"1","b":"2","c":"3","d":"4"}`<br>`getallheaders()['Cookie']` = `"a=1; b=2; c=3; d=4"` |
| `nginx-fpm-h2-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1; b=2; c=3; d=4"`<br>`$_SERVER['SERVER_PROTOCOL']` = `"HTTP/1.1"`<br>`$_COOKIE` = `{"a":"1","b":"2","c":"3","d":"4"}`<br>`getallheaders()['Cookie']` = `"a=1; b=2; c=3; d=4"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['SERVER_PROTOCOL']` = `"HTTP/1.1"`<br>`$_SERVER['HTTP_COOKIE']` = `"a=1; b=2, c=3; d=4"`<br>`$_COOKIE` = `{"a":"1","b":"2, c=3","d":"4"}`<br>`getallheaders()['Cookie']` = `"a=1; b=2, c=3; d=4"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['SERVER_PROTOCOL']` = `"HTTP/1.1"`<br>`$_SERVER['HTTP_COOKIE']` = `"a=1; b=2, c=3; d=4"`<br>`$_COOKIE` = `{"a":"1","b":"2, c=3","d":"4"}`<br>`getallheaders()['Cookie']` = `"a=1; b=2, c=3; d=4"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `$_COOKIE` = `[]`<br>`payload header['Cookie']` = `["a=1; b=2","c=3; d=4"]`<br>`payload cookies` = `{"c":["3"],"d":["4"],"a":["1"],"b":["2"]}`<br>`payload protocol` = `"HTTP/1.1"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `$_COOKIE` = `[]`<br>`payload header['Cookie']` = `["a=1; b=2","c=3; d=4"]`<br>`payload cookies` = `{"a":["1"],"b":["2"],"c":["3"],"d":["4"]}`<br>`payload protocol` = `"HTTP/1.1"` |
| `roadrunner-h2-8.5` | `HTTP/1.1 200 OK` | yes | `$_COOKIE` = `[]`<br>`payload header['Cookie']` = `["a=1; b=2","c=3; d=4"]`<br>`payload cookies` = `{"c":["3"],"d":["4"],"a":["1"],"b":["2"]}`<br>`payload protocol` = `"HTTP/1.1"` |
| `roadrunner-h2-8.6` | `HTTP/1.1 200 OK` | yes | `$_COOKIE` = `[]`<br>`payload header['Cookie']` = `["a=1; b=2","c=3; d=4"]`<br>`payload cookies` = `{"a":["1"],"b":["2"],"c":["3"],"d":["4"]}`<br>`payload protocol` = `"HTTP/1.1"` |

### Carried over or added

The second column is the worker script's own count of requests handled, for each request of this case in order. The third column lists every header PHP reported under a name the request did not contain, every body reported for a request sent without one, and any query, form, file or cookie values reported for a request that carried none. For headers, names are compared and values are not.

| Service | Worker request numbers | Reported but not sent |
| --- | --- | --- |
| `apache-fpm-8.5` | no worker script | nothing |
| `apache-fpm-8.6` | no worker script | nothing |
| `apache-fpm-h2-8.5` | no worker script | nothing |
| `apache-fpm-h2-8.6` | no worker script | nothing |
| `apache-mod-php-8.5` | no worker script | nothing |
| `apache-mod-php-8.6` | no worker script | nothing |
| `apache-mod-php-h2-8.5` | no worker script | nothing |
| `apache-mod-php-h2-8.6` | no worker script | nothing |
| `apache-mod-php-h2-no-stack-limit-8.5` | no worker script | nothing |
| `apache-mod-php-h2-no-stack-limit-8.6` | no worker script | nothing |
| `frankenphp-classic-8.5` | no worker script | nothing |
| `frankenphp-classic-8.6` | no worker script | nothing |
| `frankenphp-worker-8.5` | 289, 290, 291, 292, 293, 294, 295 | nothing |
| `frankenphp-worker-8.6` | 288, 289, 290, 291, 292, 293, 294 | nothing |
| `nginx-fpm-8.5` | no worker script | `getallheaders()['Content-Length']` = `""`<br>`getallheaders()['Content-Type']` = `""` |
| `nginx-fpm-8.6` | no worker script | `getallheaders()['Content-Length']` = `""`<br>`getallheaders()['Content-Type']` = `""` |
| `nginx-fpm-h2-8.5` | no worker script | `getallheaders()['Content-Length']` = `""`<br>`getallheaders()['Content-Type']` = `""` |
| `nginx-fpm-h2-8.6` | no worker script | `getallheaders()['Content-Length']` = `""`<br>`getallheaders()['Content-Type']` = `""` |
| `php-builtin-8.5` | no worker script | nothing |
| `php-builtin-8.6` | no worker script | nothing |
| `roadrunner-8.5` | 245, 251 | nothing |
| `roadrunner-8.6` | 244, 250 | nothing |
| `roadrunner-h2-8.5` | 9, 10, 11, 12, 13, 14, 15 | nothing |
| `roadrunner-h2-8.6` | 8, 9, 10, 11, 12, 13, 14 | nothing |

<!-- /results -->

## What the results show

PHP 8.5 and PHP 8.6 gave the same results on every target but one, `apache-mod-php-h2`.

**Which servers answered HTTP/2 in cleartext.**

- FrankenPHP answered it on its default targets, in classic mode and in worker mode.
- nginx, Apache with PHP-FPM and RoadRunner did not answer it on their default targets. Each answered it on its
  target with the changes listed above.
- PHP's built-in server did not answer it. libcurl reported `Error in the HTTP2 framing layer`.
- For nginx, both Apache setups and RoadRunner at their defaults, libcurl reported
  `Remote peer returned unexpected data while we expected SETTINGS frame. Perhaps, peer does not support HTTP/2 properly.`
- Apache with mod_php answered HTTP/2 once `mod_http2` was enabled. With PHP 8.6 the probe ran. With PHP 8.5
  every HTTP/2 request got `200` with a fatal error as its body,
  `Uncaught Error: Maximum call stack size of 8339456 bytes (zend.max_allowed_stack_size - zend.reserved_stack_size) reached. Infinite recursion?`.
  The two HTTP/1.1 requests ran on the same target. With `zend.max_allowed_stack_size` set to -1 the probe ran
  over HTTP/2 on both PHP versions.

**What PHP was handed over HTTP/2.** These statements cover the 13 targets where the probe ran over HTTP/2: the
four FrankenPHP targets, both `nginx-fpm-h2`, both `apache-fpm-h2`, `apache-mod-php-h2-8.6`, both
`apache-mod-php-h2-no-stack-limit` and both `roadrunner-h2`.

- Separate `cookie` fields reached PHP as one value, joined with a semicolon and a space, on every one of them.
  No target joined them with a comma.
- Four cookies gave `a=1; b=2; c=3; d=4` whether they were sent in one field, in two or in four.
- `a=1,2` and `b=3` gave `a=1,2; b=3`. `a=one two three` and `b=4` gave `a=one two three; b=4`.
- On the 11 targets that are not RoadRunner, `$_SERVER['HTTP_COOKIE']` and `getallheaders()['Cookie']` held that
  value, `$_COOKIE` held every cookie sent with its value whole, and `$_SERVER['SERVER_PROTOCOL']` was
  `HTTP/2.0`.
- RoadRunner's payload held the `Cookie` header as a list of one value, the joined one. Its `protocol` field was
  `HTTP/2.0`, and its `cookies` field held every cookie sent.

**The same cookies in two `Cookie` lines over HTTP/1.1.** Every target answered as its server did in the
`cookies` case, the HTTP/2 targets included.

| Targets | `HTTP_COOKIE` | `$_COOKIE` |
| --- | --- | --- |
| PHP's built-in server and all ten Apache targets | `a=1; b=2, c=3; d=4` | `a`, `d`, and `b` as `2, c=3` |
| The four FrankenPHP targets | `a=1; b=2, c=3; d=4` | all four |
| The four nginx targets | `a=1; b=2; c=3; d=4` | all four |

RoadRunner's payload held a list of two values on its four targets. On the four FrankenPHP targets and on the
five Apache targets where the probe ran over HTTP/2, the same target joined the same two fields with a comma
over HTTP/1.1 and with a semicolon over HTTP/2.

**Carried over or added.** No worker reported a cookie that the request did not carry. On the four nginx
targets, `getallheaders()` reported `Content-Type` and `Content-Length` with empty values for requests that sent
neither, over HTTP/2 as over HTTP/1.1 and as in the other cases. No other target reported a header over HTTP/2
under a name the request did not contain.

**For the decision.**

- Every server tested that speaks HTTP/2 joins separate `cookie` fields with a semicolon and a space before PHP
  sees them. A cookie reader that splits on the semicolon reads the values sent here correctly on all of them.
- The comma join seen in the `cookies` case belongs to HTTP/1.1 with more than one `Cookie` line. It did not
  appear over HTTP/2.
- None of the servers that answered HTTP/2 needed TLS. FrankenPHP answered in cleartext as configured for the
  other cases. nginx and RoadRunner each needed one setting. Apache needed `mod_http2` and a `Protocols` line,
  and Apache with mod_php on PHP 8.5 also needed `zend.max_allowed_stack_size` at -1. PHP's built-in server did
  not answer HTTP/2.