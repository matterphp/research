# array-names

## The question

What does each server hand PHP for query and form parameter names that use brackets?

## Why it matters

The `matter/http` component has to record the query and form parameters that a client sent. PHP turns a name
with brackets into an array. The answer shows which bracket forms give which arrays on each server, and where
the servers differ.

## Method

`test.php` writes each request below to a TCP socket on every server. Every line shown ends with CRLF, and a
blank line follows the last header. A body, where there is one, follows the blank line. Each line of a multipart
body also ends with CRLF. [test.php](test.php) defines the requests, and the list below is generated from it.

Eight groups of names are each sent three ways: in a query string, in a URL-encoded form body and in a multipart
form body. The values tell the names of a group apart.

Each form request is sent 30 times to each target, because the `repeated-parameters` case found that RoadRunner
does not parse every form body the same way each time. The results count the sends that gave each result.

For each request, the results list `$_GET` or `$_POST` in full. For RoadRunner they list the `raw_query` field
of its payload for a query string, and the `parsed` field and the body of its payload for a form body.

<!-- requests -->

### `baseline`

A well-formed request, sent first. The PHP version and SAPI in the servers table are read from its report.

```http
GET /array-names/probe.php HTTP/1.1
Host: research.test
X-Baseline: 1
Connection: close

```

### `query-lists`

Two values under a name that ends in `[]`, then three values under a plain name and three under a name that ends in `[]`. In a query string, percent-encoded as `rawurlencode()` encodes each name.

```http
GET /array-names/probe.php?s%5B%5D=one&s%5B%5D=two&r=one&r=two&r=three&l%5B%5D=one&l%5B%5D=two&l%5B%5D=three HTTP/1.1
Host: research.test
Connection: close

```

### `form-lists`

The `lists` names in a URL-encoded form body. Sent 30 times to each target.

```http
POST /array-names/probe.php HTTP/1.1
Host: research.test
Content-Type: application/x-www-form-urlencoded
Content-Length: 81
Connection: close

s%5B%5D=one&s%5B%5D=two&r=one&r=two&r=three&l%5B%5D=one&l%5B%5D=two&l%5B%5D=three
```

### `multipart-lists`

The `lists` names in a multipart form body. Sent 30 times to each target.

```http
POST /array-names/probe.php HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 516
Connection: close

--research
Content-Disposition: form-data; name="s[]"

one
--research
Content-Disposition: form-data; name="s[]"

two
--research
Content-Disposition: form-data; name="r"

one
--research
Content-Disposition: form-data; name="r"

two
--research
Content-Disposition: form-data; name="r"

three
--research
Content-Disposition: form-data; name="l[]"

one
--research
Content-Disposition: form-data; name="l[]"

two
--research
Content-Disposition: form-data; name="l[]"

three
--research--
```

### `query-nested`

A name with two keys in brackets, and a name with four. In a query string, percent-encoded as `rawurlencode()` encodes each name.

```http
GET /array-names/probe.php?a%5Bb%5D%5Bc%5D=two-deep&d%5Be%5D%5Bf%5D%5Bg%5D%5Bh%5D=four-deep HTTP/1.1
Host: research.test
Connection: close

```

### `form-nested`

The `nested` names in a URL-encoded form body. Sent 30 times to each target.

```http
POST /array-names/probe.php HTTP/1.1
Host: research.test
Content-Type: application/x-www-form-urlencoded
Content-Length: 64
Connection: close

a%5Bb%5D%5Bc%5D=two-deep&d%5Be%5D%5Bf%5D%5Bg%5D%5Bh%5D=four-deep
```

### `multipart-nested`

The `nested` names in a multipart form body. Sent 30 times to each target.

```http
POST /array-names/probe.php HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 165
Connection: close

--research
Content-Disposition: form-data; name="a[b][c]"

two-deep
--research
Content-Disposition: form-data; name="d[e][f][g][h]"

four-deep
--research--
```

### `query-indexes`

A name with the indexes `0` and `5`. In a query string, percent-encoded as `rawurlencode()` encodes each name.

```http
GET /array-names/probe.php?i%5B0%5D=zero&i%5B5%5D=five HTTP/1.1
Host: research.test
Connection: close

```

### `form-indexes`

The `indexes` names in a URL-encoded form body. Sent 30 times to each target.

```http
POST /array-names/probe.php HTTP/1.1
Host: research.test
Content-Type: application/x-www-form-urlencoded
Content-Length: 27
Connection: close

i%5B0%5D=zero&i%5B5%5D=five
```

### `multipart-indexes`

The `indexes` names in a multipart form body. Sent 30 times to each target.

```http
POST /array-names/probe.php HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 144
Connection: close

--research
Content-Disposition: form-data; name="i[0]"

zero
--research
Content-Disposition: form-data; name="i[5]"

five
--research--
```

### `query-index-then-empty`

A name with the index `5`, then the same name with `[]`. In a query string, percent-encoded as `rawurlencode()` encodes each name.

```http
GET /array-names/probe.php?j%5B5%5D=five&j%5B%5D=next HTTP/1.1
Host: research.test
Connection: close

```

### `form-index-then-empty`

The `index-then-empty` names in a URL-encoded form body. Sent 30 times to each target.

```http
POST /array-names/probe.php HTTP/1.1
Host: research.test
Content-Type: application/x-www-form-urlencoded
Content-Length: 26
Connection: close

j%5B5%5D=five&j%5B%5D=next
```

### `multipart-index-then-empty`

The `index-then-empty` names in a multipart form body. Sent 30 times to each target.

```http
POST /array-names/probe.php HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 143
Connection: close

--research
Content-Disposition: form-data; name="j[5]"

five
--research
Content-Disposition: form-data; name="j[]"

next
--research--
```

### `query-keyed-lists`

A name with `[]` followed by a key, sent twice. In a query string, percent-encoded as `rawurlencode()` encodes each name.

```http
GET /array-names/probe.php?k%5B%5D%5Bb%5D=one&k%5B%5D%5Bb%5D=two HTTP/1.1
Host: research.test
Connection: close

```

### `form-keyed-lists`

The `keyed-lists` names in a URL-encoded form body. Sent 30 times to each target.

```http
POST /array-names/probe.php HTTP/1.1
Host: research.test
Content-Type: application/x-www-form-urlencoded
Content-Length: 37
Connection: close

k%5B%5D%5Bb%5D=one&k%5B%5D%5Bb%5D=two
```

### `multipart-keyed-lists`

The `keyed-lists` names in a multipart form body. Sent 30 times to each target.

```http
POST /array-names/probe.php HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 146
Connection: close

--research
Content-Disposition: form-data; name="k[][b]"

one
--research
Content-Disposition: form-data; name="k[][b]"

two
--research--
```

### `query-value-then-array`

A name sent as a value, then with a key. In a query string, percent-encoded as `rawurlencode()` encodes each name.

```http
GET /array-names/probe.php?w=one&w%5Bb%5D=two HTTP/1.1
Host: research.test
Connection: close

```

### `form-value-then-array`

The `value-then-array` names in a URL-encoded form body. Sent 30 times to each target.

```http
POST /array-names/probe.php HTTP/1.1
Host: research.test
Content-Type: application/x-www-form-urlencoded
Content-Length: 18
Connection: close

w=one&w%5Bb%5D=two
```

### `multipart-value-then-array`

The `value-then-array` names in a multipart form body. Sent 30 times to each target.

```http
POST /array-names/probe.php HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 139
Connection: close

--research
Content-Disposition: form-data; name="w"

one
--research
Content-Disposition: form-data; name="w[b]"

two
--research--
```

### `query-array-then-value`

A name sent with a key, then as a value. In a query string, percent-encoded as `rawurlencode()` encodes each name.

```http
GET /array-names/probe.php?x%5Bb%5D=one&x=two HTTP/1.1
Host: research.test
Connection: close

```

### `form-array-then-value`

The `array-then-value` names in a URL-encoded form body. Sent 30 times to each target.

```http
POST /array-names/probe.php HTTP/1.1
Host: research.test
Content-Type: application/x-www-form-urlencoded
Content-Length: 18
Connection: close

x%5Bb%5D=one&x=two
```

### `multipart-array-then-value`

The `array-then-value` names in a multipart form body. Sent 30 times to each target.

```http
POST /array-names/probe.php HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 139
Connection: close

--research
Content-Disposition: form-data; name="x[b]"

one
--research
Content-Disposition: form-data; name="x"

two
--research--
```

### `query-malformed`

Four names whose brackets are out of place: closed before opened, at the start, followed by more text, and doubled. In a query string, percent-encoded as `rawurlencode()` encodes each name.

```http
GET /array-names/probe.php?m%5Dn%5B=one&%5Bo%5D=two&p%5Bq%5Dr=three&y%5B%5Bz%5D%5D=four HTTP/1.1
Host: research.test
Connection: close

```

### `form-malformed`

The `malformed` names in a URL-encoded form body. Sent 30 times to each target.

```http
POST /array-names/probe.php HTTP/1.1
Host: research.test
Content-Type: application/x-www-form-urlencoded
Content-Length: 60
Connection: close

m%5Dn%5B=one&%5Bo%5D=two&p%5Bq%5Dr=three&y%5B%5Bz%5D%5D=four
```

### `multipart-malformed`

The `malformed` names in a multipart form body. Sent 30 times to each target.

```http
POST /array-names/probe.php HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 275
Connection: close

--research
Content-Disposition: form-data; name="m]n["

one
--research
Content-Disposition: form-data; name="[o]"

two
--research
Content-Disposition: form-data; name="p[q]r"

three
--research
Content-Disposition: form-data; name="y[[z]]"

four
--research--
```

<!-- /requests -->

## Results

<!-- results -->

Run on 2026-12-07 22:16 UTC with `php array-names/test.php`. Every report is in [results.json](results.json) in full.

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
| `query-lists` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `form-lists` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `multipart-lists` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `query-nested` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `form-nested` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `multipart-nested` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `query-indexes` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `form-indexes` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `multipart-indexes` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `query-index-then-empty` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `form-index-then-empty` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | 400 | 400 |
| `multipart-index-then-empty` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | 400 | 400 |
| `query-keyed-lists` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `form-keyed-lists` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `multipart-keyed-lists` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `query-value-then-array` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `form-value-then-array` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | 400 | 400 |
| `multipart-value-then-array` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | 400 | 400 |
| `query-array-then-value` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `form-array-then-value` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | 400 | 400 |
| `multipart-array-then-value` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | 400 | 400 |
| `query-malformed` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `form-malformed` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `multipart-malformed` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |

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

### Results for `query-lists`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"s%5B%5D=one&s%5B%5D=two&r=one&r=two&r=three&l%5B%5D=one&l%5B%5D=two&l%5B%5D=three"`<br>`$_GET` = `{"s":["one","two"],"r":"three","l":["one","two","three"]}` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"s%5B%5D=one&s%5B%5D=two&r=one&r=two&r=three&l%5B%5D=one&l%5B%5D=two&l%5B%5D=three"`<br>`$_GET` = `{"s":["one","two"],"r":"three","l":["one","two","three"]}` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"s%5B%5D=one&s%5B%5D=two&r=one&r=two&r=three&l%5B%5D=one&l%5B%5D=two&l%5B%5D=three"`<br>`$_GET` = `{"s":["one","two"],"r":"three","l":["one","two","three"]}` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"s%5B%5D=one&s%5B%5D=two&r=one&r=two&r=three&l%5B%5D=one&l%5B%5D=two&l%5B%5D=three"`<br>`$_GET` = `{"s":["one","two"],"r":"three","l":["one","two","three"]}` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"s%5B%5D=one&s%5B%5D=two&r=one&r=two&r=three&l%5B%5D=one&l%5B%5D=two&l%5B%5D=three"`<br>`$_GET` = `{"s":["one","two"],"r":"three","l":["one","two","three"]}` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"s%5B%5D=one&s%5B%5D=two&r=one&r=two&r=three&l%5B%5D=one&l%5B%5D=two&l%5B%5D=three"`<br>`$_GET` = `{"s":["one","two"],"r":"three","l":["one","two","three"]}` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"s%5B%5D=one&s%5B%5D=two&r=one&r=two&r=three&l%5B%5D=one&l%5B%5D=two&l%5B%5D=three"`<br>`$_GET` = `{"s":["one","two"],"r":"three","l":["one","two","three"]}` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"s%5B%5D=one&s%5B%5D=two&r=one&r=two&r=three&l%5B%5D=one&l%5B%5D=two&l%5B%5D=three"`<br>`$_GET` = `{"s":["one","two"],"r":"three","l":["one","two","three"]}` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"s%5B%5D=one&s%5B%5D=two&r=one&r=two&r=three&l%5B%5D=one&l%5B%5D=two&l%5B%5D=three"`<br>`$_GET` = `{"s":["one","two"],"r":"three","l":["one","two","three"]}` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"s%5B%5D=one&s%5B%5D=two&r=one&r=two&r=three&l%5B%5D=one&l%5B%5D=two&l%5B%5D=three"`<br>`$_GET` = `{"s":["one","two"],"r":"three","l":["one","two","three"]}` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"s%5B%5D=one&s%5B%5D=two&r=one&r=two&r=three&l%5B%5D=one&l%5B%5D=two&l%5B%5D=three"`<br>`$_GET` = `{"s":["one","two"],"r":"three","l":["one","two","three"]}` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"s%5B%5D=one&s%5B%5D=two&r=one&r=two&r=three&l%5B%5D=one&l%5B%5D=two&l%5B%5D=three"`<br>`$_GET` = `{"s":["one","two"],"r":"three","l":["one","two","three"]}` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `$_GET` = `[]`<br>`payload raw_query` = `"s%5B%5D=one&s%5B%5D=two&r=one&r=two&r=three&l%5B%5D=one&l%5B%5D=two&l%5B%5D=three"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `$_GET` = `[]`<br>`payload raw_query` = `"s%5B%5D=one&s%5B%5D=two&r=one&r=two&r=three&l%5B%5D=one&l%5B%5D=two&l%5B%5D=three"` |

### Results for `form-lists`

| Service | Sends | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- | --- |
| `apache-fpm-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"s":["one","two"],"r":"three","l":["one","two","three"]}`<br>`php://input` = `"s%5B%5D=one&s%5B%5D=two&r=one&r=two&r=three&l%5B%5D=one&l%5B%5D=two&l%5B%5D=three"` |
| `apache-fpm-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"s":["one","two"],"r":"three","l":["one","two","three"]}`<br>`php://input` = `"s%5B%5D=one&s%5B%5D=two&r=one&r=two&r=three&l%5B%5D=one&l%5B%5D=two&l%5B%5D=three"` |
| `apache-mod-php-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"s":["one","two"],"r":"three","l":["one","two","three"]}`<br>`php://input` = `"s%5B%5D=one&s%5B%5D=two&r=one&r=two&r=three&l%5B%5D=one&l%5B%5D=two&l%5B%5D=three"` |
| `apache-mod-php-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"s":["one","two"],"r":"three","l":["one","two","three"]}`<br>`php://input` = `"s%5B%5D=one&s%5B%5D=two&r=one&r=two&r=three&l%5B%5D=one&l%5B%5D=two&l%5B%5D=three"` |
| `frankenphp-classic-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"s":["one","two"],"r":"three","l":["one","two","three"]}`<br>`php://input` = `"s%5B%5D=one&s%5B%5D=two&r=one&r=two&r=three&l%5B%5D=one&l%5B%5D=two&l%5B%5D=three"` |
| `frankenphp-classic-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"s":["one","two"],"r":"three","l":["one","two","three"]}`<br>`php://input` = `"s%5B%5D=one&s%5B%5D=two&r=one&r=two&r=three&l%5B%5D=one&l%5B%5D=two&l%5B%5D=three"` |
| `frankenphp-worker-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"s":["one","two"],"r":"three","l":["one","two","three"]}`<br>`php://input` = `"s%5B%5D=one&s%5B%5D=two&r=one&r=two&r=three&l%5B%5D=one&l%5B%5D=two&l%5B%5D=three"` |
| `frankenphp-worker-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"s":["one","two"],"r":"three","l":["one","two","three"]}`<br>`php://input` = `"s%5B%5D=one&s%5B%5D=two&r=one&r=two&r=three&l%5B%5D=one&l%5B%5D=two&l%5B%5D=three"` |
| `nginx-fpm-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"s":["one","two"],"r":"three","l":["one","two","three"]}`<br>`php://input` = `"s%5B%5D=one&s%5B%5D=two&r=one&r=two&r=three&l%5B%5D=one&l%5B%5D=two&l%5B%5D=three"` |
| `nginx-fpm-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"s":["one","two"],"r":"three","l":["one","two","three"]}`<br>`php://input` = `"s%5B%5D=one&s%5B%5D=two&r=one&r=two&r=three&l%5B%5D=one&l%5B%5D=two&l%5B%5D=three"` |
| `php-builtin-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"s":["one","two"],"r":"three","l":["one","two","three"]}`<br>`php://input` = `"s%5B%5D=one&s%5B%5D=two&r=one&r=two&r=three&l%5B%5D=one&l%5B%5D=two&l%5B%5D=three"` |
| `php-builtin-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"s":["one","two"],"r":"three","l":["one","two","three"]}`<br>`php://input` = `"s%5B%5D=one&s%5B%5D=two&r=one&r=two&r=three&l%5B%5D=one&l%5B%5D=two&l%5B%5D=three"` |
| `roadrunner-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`payload parsed` = `true`<br>`payload body` = `"{\"l\":[\"one\",\"two\",\"three\"],\"r\":\"three\",\"s\":[\"one\",\"two\"]}"` |
| `roadrunner-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`payload parsed` = `true`<br>`payload body` = `"{\"l\":[\"one\",\"two\",\"three\"],\"r\":\"three\",\"s\":[\"one\",\"two\"]}"` |

### Results for `multipart-lists`

| Service | Sends | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- | --- |
| `apache-fpm-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"s":["one","two"],"r":"three","l":["one","two","three"]}`<br>`php://input` = `""` |
| `apache-fpm-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"s":["one","two"],"r":"three","l":["one","two","three"]}`<br>`php://input` = `""` |
| `apache-mod-php-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"s":["one","two"],"r":"three","l":["one","two","three"]}`<br>`php://input` = `""` |
| `apache-mod-php-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"s":["one","two"],"r":"three","l":["one","two","three"]}`<br>`php://input` = `""` |
| `frankenphp-classic-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"s":["one","two"],"r":"three","l":["one","two","three"]}`<br>`php://input` = `""` |
| `frankenphp-classic-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"s":["one","two"],"r":"three","l":["one","two","three"]}`<br>`php://input` = `""` |
| `frankenphp-worker-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"s":["one","two"],"r":"three","l":["one","two","three"]}`<br>`php://input` = `""` |
| `frankenphp-worker-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"s":["one","two"],"r":"three","l":["one","two","three"]}`<br>`php://input` = `""` |
| `nginx-fpm-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"s":["one","two"],"r":"three","l":["one","two","three"]}`<br>`php://input` = `""` |
| `nginx-fpm-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"s":["one","two"],"r":"three","l":["one","two","three"]}`<br>`php://input` = `""` |
| `php-builtin-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"s":["one","two"],"r":"three","l":["one","two","three"]}`<br>`php://input` = `""` |
| `php-builtin-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"s":["one","two"],"r":"three","l":["one","two","three"]}`<br>`php://input` = `""` |
| `roadrunner-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`payload parsed` = `true`<br>`payload body` = `"{\"l\":[\"one\",\"two\",\"three\"],\"r\":\"three\",\"s\":[\"one\",\"two\"]}"` |
| `roadrunner-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`payload parsed` = `true`<br>`payload body` = `"{\"l\":[\"one\",\"two\",\"three\"],\"r\":\"three\",\"s\":[\"one\",\"two\"]}"` |

### Results for `query-nested`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"a%5Bb%5D%5Bc%5D=two-deep&d%5Be%5D%5Bf%5D%5Bg%5D%5Bh%5D=four-deep"`<br>`$_GET` = `{"a":{"b":{"c":"two-deep"}},"d":{"e":{"f":{"g":{"h":"four-deep"}}}}}` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"a%5Bb%5D%5Bc%5D=two-deep&d%5Be%5D%5Bf%5D%5Bg%5D%5Bh%5D=four-deep"`<br>`$_GET` = `{"a":{"b":{"c":"two-deep"}},"d":{"e":{"f":{"g":{"h":"four-deep"}}}}}` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"a%5Bb%5D%5Bc%5D=two-deep&d%5Be%5D%5Bf%5D%5Bg%5D%5Bh%5D=four-deep"`<br>`$_GET` = `{"a":{"b":{"c":"two-deep"}},"d":{"e":{"f":{"g":{"h":"four-deep"}}}}}` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"a%5Bb%5D%5Bc%5D=two-deep&d%5Be%5D%5Bf%5D%5Bg%5D%5Bh%5D=four-deep"`<br>`$_GET` = `{"a":{"b":{"c":"two-deep"}},"d":{"e":{"f":{"g":{"h":"four-deep"}}}}}` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"a%5Bb%5D%5Bc%5D=two-deep&d%5Be%5D%5Bf%5D%5Bg%5D%5Bh%5D=four-deep"`<br>`$_GET` = `{"a":{"b":{"c":"two-deep"}},"d":{"e":{"f":{"g":{"h":"four-deep"}}}}}` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"a%5Bb%5D%5Bc%5D=two-deep&d%5Be%5D%5Bf%5D%5Bg%5D%5Bh%5D=four-deep"`<br>`$_GET` = `{"a":{"b":{"c":"two-deep"}},"d":{"e":{"f":{"g":{"h":"four-deep"}}}}}` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"a%5Bb%5D%5Bc%5D=two-deep&d%5Be%5D%5Bf%5D%5Bg%5D%5Bh%5D=four-deep"`<br>`$_GET` = `{"a":{"b":{"c":"two-deep"}},"d":{"e":{"f":{"g":{"h":"four-deep"}}}}}` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"a%5Bb%5D%5Bc%5D=two-deep&d%5Be%5D%5Bf%5D%5Bg%5D%5Bh%5D=four-deep"`<br>`$_GET` = `{"a":{"b":{"c":"two-deep"}},"d":{"e":{"f":{"g":{"h":"four-deep"}}}}}` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"a%5Bb%5D%5Bc%5D=two-deep&d%5Be%5D%5Bf%5D%5Bg%5D%5Bh%5D=four-deep"`<br>`$_GET` = `{"a":{"b":{"c":"two-deep"}},"d":{"e":{"f":{"g":{"h":"four-deep"}}}}}` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"a%5Bb%5D%5Bc%5D=two-deep&d%5Be%5D%5Bf%5D%5Bg%5D%5Bh%5D=four-deep"`<br>`$_GET` = `{"a":{"b":{"c":"two-deep"}},"d":{"e":{"f":{"g":{"h":"four-deep"}}}}}` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"a%5Bb%5D%5Bc%5D=two-deep&d%5Be%5D%5Bf%5D%5Bg%5D%5Bh%5D=four-deep"`<br>`$_GET` = `{"a":{"b":{"c":"two-deep"}},"d":{"e":{"f":{"g":{"h":"four-deep"}}}}}` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"a%5Bb%5D%5Bc%5D=two-deep&d%5Be%5D%5Bf%5D%5Bg%5D%5Bh%5D=four-deep"`<br>`$_GET` = `{"a":{"b":{"c":"two-deep"}},"d":{"e":{"f":{"g":{"h":"four-deep"}}}}}` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `$_GET` = `[]`<br>`payload raw_query` = `"a%5Bb%5D%5Bc%5D=two-deep&d%5Be%5D%5Bf%5D%5Bg%5D%5Bh%5D=four-deep"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `$_GET` = `[]`<br>`payload raw_query` = `"a%5Bb%5D%5Bc%5D=two-deep&d%5Be%5D%5Bf%5D%5Bg%5D%5Bh%5D=four-deep"` |

### Results for `form-nested`

| Service | Sends | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- | --- |
| `apache-fpm-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a":{"b":{"c":"two-deep"}},"d":{"e":{"f":{"g":{"h":"four-deep"}}}}}`<br>`php://input` = `"a%5Bb%5D%5Bc%5D=two-deep&d%5Be%5D%5Bf%5D%5Bg%5D%5Bh%5D=four-deep"` |
| `apache-fpm-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a":{"b":{"c":"two-deep"}},"d":{"e":{"f":{"g":{"h":"four-deep"}}}}}`<br>`php://input` = `"a%5Bb%5D%5Bc%5D=two-deep&d%5Be%5D%5Bf%5D%5Bg%5D%5Bh%5D=four-deep"` |
| `apache-mod-php-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a":{"b":{"c":"two-deep"}},"d":{"e":{"f":{"g":{"h":"four-deep"}}}}}`<br>`php://input` = `"a%5Bb%5D%5Bc%5D=two-deep&d%5Be%5D%5Bf%5D%5Bg%5D%5Bh%5D=four-deep"` |
| `apache-mod-php-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a":{"b":{"c":"two-deep"}},"d":{"e":{"f":{"g":{"h":"four-deep"}}}}}`<br>`php://input` = `"a%5Bb%5D%5Bc%5D=two-deep&d%5Be%5D%5Bf%5D%5Bg%5D%5Bh%5D=four-deep"` |
| `frankenphp-classic-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a":{"b":{"c":"two-deep"}},"d":{"e":{"f":{"g":{"h":"four-deep"}}}}}`<br>`php://input` = `"a%5Bb%5D%5Bc%5D=two-deep&d%5Be%5D%5Bf%5D%5Bg%5D%5Bh%5D=four-deep"` |
| `frankenphp-classic-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a":{"b":{"c":"two-deep"}},"d":{"e":{"f":{"g":{"h":"four-deep"}}}}}`<br>`php://input` = `"a%5Bb%5D%5Bc%5D=two-deep&d%5Be%5D%5Bf%5D%5Bg%5D%5Bh%5D=four-deep"` |
| `frankenphp-worker-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a":{"b":{"c":"two-deep"}},"d":{"e":{"f":{"g":{"h":"four-deep"}}}}}`<br>`php://input` = `"a%5Bb%5D%5Bc%5D=two-deep&d%5Be%5D%5Bf%5D%5Bg%5D%5Bh%5D=four-deep"` |
| `frankenphp-worker-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a":{"b":{"c":"two-deep"}},"d":{"e":{"f":{"g":{"h":"four-deep"}}}}}`<br>`php://input` = `"a%5Bb%5D%5Bc%5D=two-deep&d%5Be%5D%5Bf%5D%5Bg%5D%5Bh%5D=four-deep"` |
| `nginx-fpm-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a":{"b":{"c":"two-deep"}},"d":{"e":{"f":{"g":{"h":"four-deep"}}}}}`<br>`php://input` = `"a%5Bb%5D%5Bc%5D=two-deep&d%5Be%5D%5Bf%5D%5Bg%5D%5Bh%5D=four-deep"` |
| `nginx-fpm-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a":{"b":{"c":"two-deep"}},"d":{"e":{"f":{"g":{"h":"four-deep"}}}}}`<br>`php://input` = `"a%5Bb%5D%5Bc%5D=two-deep&d%5Be%5D%5Bf%5D%5Bg%5D%5Bh%5D=four-deep"` |
| `php-builtin-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a":{"b":{"c":"two-deep"}},"d":{"e":{"f":{"g":{"h":"four-deep"}}}}}`<br>`php://input` = `"a%5Bb%5D%5Bc%5D=two-deep&d%5Be%5D%5Bf%5D%5Bg%5D%5Bh%5D=four-deep"` |
| `php-builtin-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a":{"b":{"c":"two-deep"}},"d":{"e":{"f":{"g":{"h":"four-deep"}}}}}`<br>`php://input` = `"a%5Bb%5D%5Bc%5D=two-deep&d%5Be%5D%5Bf%5D%5Bg%5D%5Bh%5D=four-deep"` |
| `roadrunner-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`payload parsed` = `true`<br>`payload body` = `"{\"a\":{\"b\":{\"c\":\"two-deep\"}},\"d\":{\"e\":{\"f\":{\"g\":{\"h\":\"four-deep\"}}}}}"` |
| `roadrunner-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`payload parsed` = `true`<br>`payload body` = `"{\"a\":{\"b\":{\"c\":\"two-deep\"}},\"d\":{\"e\":{\"f\":{\"g\":{\"h\":\"four-deep\"}}}}}"` |

### Results for `multipart-nested`

| Service | Sends | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- | --- |
| `apache-fpm-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a":{"b":{"c":"two-deep"}},"d":{"e":{"f":{"g":{"h":"four-deep"}}}}}`<br>`php://input` = `""` |
| `apache-fpm-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a":{"b":{"c":"two-deep"}},"d":{"e":{"f":{"g":{"h":"four-deep"}}}}}`<br>`php://input` = `""` |
| `apache-mod-php-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a":{"b":{"c":"two-deep"}},"d":{"e":{"f":{"g":{"h":"four-deep"}}}}}`<br>`php://input` = `""` |
| `apache-mod-php-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a":{"b":{"c":"two-deep"}},"d":{"e":{"f":{"g":{"h":"four-deep"}}}}}`<br>`php://input` = `""` |
| `frankenphp-classic-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a":{"b":{"c":"two-deep"}},"d":{"e":{"f":{"g":{"h":"four-deep"}}}}}`<br>`php://input` = `""` |
| `frankenphp-classic-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a":{"b":{"c":"two-deep"}},"d":{"e":{"f":{"g":{"h":"four-deep"}}}}}`<br>`php://input` = `""` |
| `frankenphp-worker-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a":{"b":{"c":"two-deep"}},"d":{"e":{"f":{"g":{"h":"four-deep"}}}}}`<br>`php://input` = `""` |
| `frankenphp-worker-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a":{"b":{"c":"two-deep"}},"d":{"e":{"f":{"g":{"h":"four-deep"}}}}}`<br>`php://input` = `""` |
| `nginx-fpm-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a":{"b":{"c":"two-deep"}},"d":{"e":{"f":{"g":{"h":"four-deep"}}}}}`<br>`php://input` = `""` |
| `nginx-fpm-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a":{"b":{"c":"two-deep"}},"d":{"e":{"f":{"g":{"h":"four-deep"}}}}}`<br>`php://input` = `""` |
| `php-builtin-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a":{"b":{"c":"two-deep"}},"d":{"e":{"f":{"g":{"h":"four-deep"}}}}}`<br>`php://input` = `""` |
| `php-builtin-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a":{"b":{"c":"two-deep"}},"d":{"e":{"f":{"g":{"h":"four-deep"}}}}}`<br>`php://input` = `""` |
| `roadrunner-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`payload parsed` = `true`<br>`payload body` = `"{\"a\":{\"b\":{\"c\":\"two-deep\"}},\"d\":{\"e\":{\"f\":{\"g\":{\"h\":\"four-deep\"}}}}}"` |
| `roadrunner-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`payload parsed` = `true`<br>`payload body` = `"{\"a\":{\"b\":{\"c\":\"two-deep\"}},\"d\":{\"e\":{\"f\":{\"g\":{\"h\":\"four-deep\"}}}}}"` |

### Results for `query-indexes`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"i%5B0%5D=zero&i%5B5%5D=five"`<br>`$_GET` = `{"i":{"0":"zero","5":"five"}}` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"i%5B0%5D=zero&i%5B5%5D=five"`<br>`$_GET` = `{"i":{"0":"zero","5":"five"}}` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"i%5B0%5D=zero&i%5B5%5D=five"`<br>`$_GET` = `{"i":{"0":"zero","5":"five"}}` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"i%5B0%5D=zero&i%5B5%5D=five"`<br>`$_GET` = `{"i":{"0":"zero","5":"five"}}` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"i%5B0%5D=zero&i%5B5%5D=five"`<br>`$_GET` = `{"i":{"0":"zero","5":"five"}}` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"i%5B0%5D=zero&i%5B5%5D=five"`<br>`$_GET` = `{"i":{"0":"zero","5":"five"}}` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"i%5B0%5D=zero&i%5B5%5D=five"`<br>`$_GET` = `{"i":{"0":"zero","5":"five"}}` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"i%5B0%5D=zero&i%5B5%5D=five"`<br>`$_GET` = `{"i":{"0":"zero","5":"five"}}` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"i%5B0%5D=zero&i%5B5%5D=five"`<br>`$_GET` = `{"i":{"0":"zero","5":"five"}}` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"i%5B0%5D=zero&i%5B5%5D=five"`<br>`$_GET` = `{"i":{"0":"zero","5":"five"}}` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"i%5B0%5D=zero&i%5B5%5D=five"`<br>`$_GET` = `{"i":{"0":"zero","5":"five"}}` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"i%5B0%5D=zero&i%5B5%5D=five"`<br>`$_GET` = `{"i":{"0":"zero","5":"five"}}` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `$_GET` = `[]`<br>`payload raw_query` = `"i%5B0%5D=zero&i%5B5%5D=five"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `$_GET` = `[]`<br>`payload raw_query` = `"i%5B0%5D=zero&i%5B5%5D=five"` |

### Results for `form-indexes`

| Service | Sends | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- | --- |
| `apache-fpm-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"i":{"0":"zero","5":"five"}}`<br>`php://input` = `"i%5B0%5D=zero&i%5B5%5D=five"` |
| `apache-fpm-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"i":{"0":"zero","5":"five"}}`<br>`php://input` = `"i%5B0%5D=zero&i%5B5%5D=five"` |
| `apache-mod-php-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"i":{"0":"zero","5":"five"}}`<br>`php://input` = `"i%5B0%5D=zero&i%5B5%5D=five"` |
| `apache-mod-php-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"i":{"0":"zero","5":"five"}}`<br>`php://input` = `"i%5B0%5D=zero&i%5B5%5D=five"` |
| `frankenphp-classic-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"i":{"0":"zero","5":"five"}}`<br>`php://input` = `"i%5B0%5D=zero&i%5B5%5D=five"` |
| `frankenphp-classic-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"i":{"0":"zero","5":"five"}}`<br>`php://input` = `"i%5B0%5D=zero&i%5B5%5D=five"` |
| `frankenphp-worker-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"i":{"0":"zero","5":"five"}}`<br>`php://input` = `"i%5B0%5D=zero&i%5B5%5D=five"` |
| `frankenphp-worker-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"i":{"0":"zero","5":"five"}}`<br>`php://input` = `"i%5B0%5D=zero&i%5B5%5D=five"` |
| `nginx-fpm-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"i":{"0":"zero","5":"five"}}`<br>`php://input` = `"i%5B0%5D=zero&i%5B5%5D=five"` |
| `nginx-fpm-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"i":{"0":"zero","5":"five"}}`<br>`php://input` = `"i%5B0%5D=zero&i%5B5%5D=five"` |
| `php-builtin-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"i":{"0":"zero","5":"five"}}`<br>`php://input` = `"i%5B0%5D=zero&i%5B5%5D=five"` |
| `php-builtin-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"i":{"0":"zero","5":"five"}}`<br>`php://input` = `"i%5B0%5D=zero&i%5B5%5D=five"` |
| `roadrunner-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`payload parsed` = `true`<br>`payload body` = `"{\"i\":{\"0\":\"zero\",\"5\":\"five\"}}"` |
| `roadrunner-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`payload parsed` = `true`<br>`payload body` = `"{\"i\":{\"0\":\"zero\",\"5\":\"five\"}}"` |

### Results for `multipart-indexes`

| Service | Sends | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- | --- |
| `apache-fpm-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"i":{"0":"zero","5":"five"}}`<br>`php://input` = `""` |
| `apache-fpm-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"i":{"0":"zero","5":"five"}}`<br>`php://input` = `""` |
| `apache-mod-php-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"i":{"0":"zero","5":"five"}}`<br>`php://input` = `""` |
| `apache-mod-php-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"i":{"0":"zero","5":"five"}}`<br>`php://input` = `""` |
| `frankenphp-classic-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"i":{"0":"zero","5":"five"}}`<br>`php://input` = `""` |
| `frankenphp-classic-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"i":{"0":"zero","5":"five"}}`<br>`php://input` = `""` |
| `frankenphp-worker-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"i":{"0":"zero","5":"five"}}`<br>`php://input` = `""` |
| `frankenphp-worker-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"i":{"0":"zero","5":"five"}}`<br>`php://input` = `""` |
| `nginx-fpm-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"i":{"0":"zero","5":"five"}}`<br>`php://input` = `""` |
| `nginx-fpm-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"i":{"0":"zero","5":"five"}}`<br>`php://input` = `""` |
| `php-builtin-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"i":{"0":"zero","5":"five"}}`<br>`php://input` = `""` |
| `php-builtin-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"i":{"0":"zero","5":"five"}}`<br>`php://input` = `""` |
| `roadrunner-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`payload parsed` = `true`<br>`payload body` = `"{\"i\":{\"0\":\"zero\",\"5\":\"five\"}}"` |
| `roadrunner-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`payload parsed` = `true`<br>`payload body` = `"{\"i\":{\"0\":\"zero\",\"5\":\"five\"}}"` |

### Results for `query-index-then-empty`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"j%5B5%5D=five&j%5B%5D=next"`<br>`$_GET` = `{"j":{"5":"five","6":"next"}}` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"j%5B5%5D=five&j%5B%5D=next"`<br>`$_GET` = `{"j":{"5":"five","6":"next"}}` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"j%5B5%5D=five&j%5B%5D=next"`<br>`$_GET` = `{"j":{"5":"five","6":"next"}}` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"j%5B5%5D=five&j%5B%5D=next"`<br>`$_GET` = `{"j":{"5":"five","6":"next"}}` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"j%5B5%5D=five&j%5B%5D=next"`<br>`$_GET` = `{"j":{"5":"five","6":"next"}}` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"j%5B5%5D=five&j%5B%5D=next"`<br>`$_GET` = `{"j":{"5":"five","6":"next"}}` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"j%5B5%5D=five&j%5B%5D=next"`<br>`$_GET` = `{"j":{"5":"five","6":"next"}}` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"j%5B5%5D=five&j%5B%5D=next"`<br>`$_GET` = `{"j":{"5":"five","6":"next"}}` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"j%5B5%5D=five&j%5B%5D=next"`<br>`$_GET` = `{"j":{"5":"five","6":"next"}}` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"j%5B5%5D=five&j%5B%5D=next"`<br>`$_GET` = `{"j":{"5":"five","6":"next"}}` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"j%5B5%5D=five&j%5B%5D=next"`<br>`$_GET` = `{"j":{"5":"five","6":"next"}}` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"j%5B5%5D=five&j%5B%5D=next"`<br>`$_GET` = `{"j":{"5":"five","6":"next"}}` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `$_GET` = `[]`<br>`payload raw_query` = `"j%5B5%5D=five&j%5B%5D=next"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `$_GET` = `[]`<br>`payload raw_query` = `"j%5B5%5D=five&j%5B%5D=next"` |

### Results for `form-index-then-empty`

| Service | Sends | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- | --- |
| `apache-fpm-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"j":{"5":"five","6":"next"}}`<br>`php://input` = `"j%5B5%5D=five&j%5B%5D=next"` |
| `apache-fpm-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"j":{"5":"five","6":"next"}}`<br>`php://input` = `"j%5B5%5D=five&j%5B%5D=next"` |
| `apache-mod-php-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"j":{"5":"five","6":"next"}}`<br>`php://input` = `"j%5B5%5D=five&j%5B%5D=next"` |
| `apache-mod-php-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"j":{"5":"five","6":"next"}}`<br>`php://input` = `"j%5B5%5D=five&j%5B%5D=next"` |
| `frankenphp-classic-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"j":{"5":"five","6":"next"}}`<br>`php://input` = `"j%5B5%5D=five&j%5B%5D=next"` |
| `frankenphp-classic-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"j":{"5":"five","6":"next"}}`<br>`php://input` = `"j%5B5%5D=five&j%5B%5D=next"` |
| `frankenphp-worker-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"j":{"5":"five","6":"next"}}`<br>`php://input` = `"j%5B5%5D=five&j%5B%5D=next"` |
| `frankenphp-worker-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"j":{"5":"five","6":"next"}}`<br>`php://input` = `"j%5B5%5D=five&j%5B%5D=next"` |
| `nginx-fpm-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"j":{"5":"five","6":"next"}}`<br>`php://input` = `"j%5B5%5D=five&j%5B%5D=next"` |
| `nginx-fpm-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"j":{"5":"five","6":"next"}}`<br>`php://input` = `"j%5B5%5D=five&j%5B%5D=next"` |
| `php-builtin-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"j":{"5":"five","6":"next"}}`<br>`php://input` = `"j%5B5%5D=five&j%5B%5D=next"` |
| `php-builtin-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"j":{"5":"five","6":"next"}}`<br>`php://input` = `"j%5B5%5D=five&j%5B%5D=next"` |
| `roadrunner-8.5` | 30 of 30 | `HTTP/1.1 400 Bad Request` | no |  |
| `roadrunner-8.6` | 30 of 30 | `HTTP/1.1 400 Bad Request` | no |  |

### Results for `multipart-index-then-empty`

| Service | Sends | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- | --- |
| `apache-fpm-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"j":{"5":"five","6":"next"}}`<br>`php://input` = `""` |
| `apache-fpm-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"j":{"5":"five","6":"next"}}`<br>`php://input` = `""` |
| `apache-mod-php-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"j":{"5":"five","6":"next"}}`<br>`php://input` = `""` |
| `apache-mod-php-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"j":{"5":"five","6":"next"}}`<br>`php://input` = `""` |
| `frankenphp-classic-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"j":{"5":"five","6":"next"}}`<br>`php://input` = `""` |
| `frankenphp-classic-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"j":{"5":"five","6":"next"}}`<br>`php://input` = `""` |
| `frankenphp-worker-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"j":{"5":"five","6":"next"}}`<br>`php://input` = `""` |
| `frankenphp-worker-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"j":{"5":"five","6":"next"}}`<br>`php://input` = `""` |
| `nginx-fpm-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"j":{"5":"five","6":"next"}}`<br>`php://input` = `""` |
| `nginx-fpm-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"j":{"5":"five","6":"next"}}`<br>`php://input` = `""` |
| `php-builtin-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"j":{"5":"five","6":"next"}}`<br>`php://input` = `""` |
| `php-builtin-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"j":{"5":"five","6":"next"}}`<br>`php://input` = `""` |
| `roadrunner-8.5` | 30 of 30 | `HTTP/1.1 400 Bad Request` | no |  |
| `roadrunner-8.6` | 30 of 30 | `HTTP/1.1 400 Bad Request` | no |  |

### Results for `query-keyed-lists`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"k%5B%5D%5Bb%5D=one&k%5B%5D%5Bb%5D=two"`<br>`$_GET` = `{"k":[{"b":"one"},{"b":"two"}]}` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"k%5B%5D%5Bb%5D=one&k%5B%5D%5Bb%5D=two"`<br>`$_GET` = `{"k":[{"b":"one"},{"b":"two"}]}` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"k%5B%5D%5Bb%5D=one&k%5B%5D%5Bb%5D=two"`<br>`$_GET` = `{"k":[{"b":"one"},{"b":"two"}]}` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"k%5B%5D%5Bb%5D=one&k%5B%5D%5Bb%5D=two"`<br>`$_GET` = `{"k":[{"b":"one"},{"b":"two"}]}` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"k%5B%5D%5Bb%5D=one&k%5B%5D%5Bb%5D=two"`<br>`$_GET` = `{"k":[{"b":"one"},{"b":"two"}]}` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"k%5B%5D%5Bb%5D=one&k%5B%5D%5Bb%5D=two"`<br>`$_GET` = `{"k":[{"b":"one"},{"b":"two"}]}` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"k%5B%5D%5Bb%5D=one&k%5B%5D%5Bb%5D=two"`<br>`$_GET` = `{"k":[{"b":"one"},{"b":"two"}]}` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"k%5B%5D%5Bb%5D=one&k%5B%5D%5Bb%5D=two"`<br>`$_GET` = `{"k":[{"b":"one"},{"b":"two"}]}` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"k%5B%5D%5Bb%5D=one&k%5B%5D%5Bb%5D=two"`<br>`$_GET` = `{"k":[{"b":"one"},{"b":"two"}]}` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"k%5B%5D%5Bb%5D=one&k%5B%5D%5Bb%5D=two"`<br>`$_GET` = `{"k":[{"b":"one"},{"b":"two"}]}` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"k%5B%5D%5Bb%5D=one&k%5B%5D%5Bb%5D=two"`<br>`$_GET` = `{"k":[{"b":"one"},{"b":"two"}]}` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"k%5B%5D%5Bb%5D=one&k%5B%5D%5Bb%5D=two"`<br>`$_GET` = `{"k":[{"b":"one"},{"b":"two"}]}` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `$_GET` = `[]`<br>`payload raw_query` = `"k%5B%5D%5Bb%5D=one&k%5B%5D%5Bb%5D=two"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `$_GET` = `[]`<br>`payload raw_query` = `"k%5B%5D%5Bb%5D=one&k%5B%5D%5Bb%5D=two"` |

### Results for `form-keyed-lists`

| Service | Sends | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- | --- |
| `apache-fpm-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"k":[{"b":"one"},{"b":"two"}]}`<br>`php://input` = `"k%5B%5D%5Bb%5D=one&k%5B%5D%5Bb%5D=two"` |
| `apache-fpm-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"k":[{"b":"one"},{"b":"two"}]}`<br>`php://input` = `"k%5B%5D%5Bb%5D=one&k%5B%5D%5Bb%5D=two"` |
| `apache-mod-php-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"k":[{"b":"one"},{"b":"two"}]}`<br>`php://input` = `"k%5B%5D%5Bb%5D=one&k%5B%5D%5Bb%5D=two"` |
| `apache-mod-php-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"k":[{"b":"one"},{"b":"two"}]}`<br>`php://input` = `"k%5B%5D%5Bb%5D=one&k%5B%5D%5Bb%5D=two"` |
| `frankenphp-classic-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"k":[{"b":"one"},{"b":"two"}]}`<br>`php://input` = `"k%5B%5D%5Bb%5D=one&k%5B%5D%5Bb%5D=two"` |
| `frankenphp-classic-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"k":[{"b":"one"},{"b":"two"}]}`<br>`php://input` = `"k%5B%5D%5Bb%5D=one&k%5B%5D%5Bb%5D=two"` |
| `frankenphp-worker-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"k":[{"b":"one"},{"b":"two"}]}`<br>`php://input` = `"k%5B%5D%5Bb%5D=one&k%5B%5D%5Bb%5D=two"` |
| `frankenphp-worker-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"k":[{"b":"one"},{"b":"two"}]}`<br>`php://input` = `"k%5B%5D%5Bb%5D=one&k%5B%5D%5Bb%5D=two"` |
| `nginx-fpm-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"k":[{"b":"one"},{"b":"two"}]}`<br>`php://input` = `"k%5B%5D%5Bb%5D=one&k%5B%5D%5Bb%5D=two"` |
| `nginx-fpm-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"k":[{"b":"one"},{"b":"two"}]}`<br>`php://input` = `"k%5B%5D%5Bb%5D=one&k%5B%5D%5Bb%5D=two"` |
| `php-builtin-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"k":[{"b":"one"},{"b":"two"}]}`<br>`php://input` = `"k%5B%5D%5Bb%5D=one&k%5B%5D%5Bb%5D=two"` |
| `php-builtin-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"k":[{"b":"one"},{"b":"two"}]}`<br>`php://input` = `"k%5B%5D%5Bb%5D=one&k%5B%5D%5Bb%5D=two"` |
| `roadrunner-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`payload parsed` = `true`<br>`payload body` = `"{\"k\":{\"\":{\"b\":\"two\"}}}"` |
| `roadrunner-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`payload parsed` = `true`<br>`payload body` = `"{\"k\":{\"\":{\"b\":\"two\"}}}"` |

### Results for `multipart-keyed-lists`

| Service | Sends | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- | --- |
| `apache-fpm-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"k":[{"b":"one"},{"b":"two"}]}`<br>`php://input` = `""` |
| `apache-fpm-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"k":[{"b":"one"},{"b":"two"}]}`<br>`php://input` = `""` |
| `apache-mod-php-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"k":[{"b":"one"},{"b":"two"}]}`<br>`php://input` = `""` |
| `apache-mod-php-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"k":[{"b":"one"},{"b":"two"}]}`<br>`php://input` = `""` |
| `frankenphp-classic-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"k":[{"b":"one"},{"b":"two"}]}`<br>`php://input` = `""` |
| `frankenphp-classic-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"k":[{"b":"one"},{"b":"two"}]}`<br>`php://input` = `""` |
| `frankenphp-worker-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"k":[{"b":"one"},{"b":"two"}]}`<br>`php://input` = `""` |
| `frankenphp-worker-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"k":[{"b":"one"},{"b":"two"}]}`<br>`php://input` = `""` |
| `nginx-fpm-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"k":[{"b":"one"},{"b":"two"}]}`<br>`php://input` = `""` |
| `nginx-fpm-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"k":[{"b":"one"},{"b":"two"}]}`<br>`php://input` = `""` |
| `php-builtin-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"k":[{"b":"one"},{"b":"two"}]}`<br>`php://input` = `""` |
| `php-builtin-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"k":[{"b":"one"},{"b":"two"}]}`<br>`php://input` = `""` |
| `roadrunner-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`payload parsed` = `true`<br>`payload body` = `"{\"k\":{\"\":{\"b\":\"two\"}}}"` |
| `roadrunner-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`payload parsed` = `true`<br>`payload body` = `"{\"k\":{\"\":{\"b\":\"two\"}}}"` |

### Results for `query-value-then-array`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"w=one&w%5Bb%5D=two"`<br>`$_GET` = `{"w":{"b":"two"}}` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"w=one&w%5Bb%5D=two"`<br>`$_GET` = `{"w":{"b":"two"}}` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"w=one&w%5Bb%5D=two"`<br>`$_GET` = `{"w":{"b":"two"}}` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"w=one&w%5Bb%5D=two"`<br>`$_GET` = `{"w":{"b":"two"}}` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"w=one&w%5Bb%5D=two"`<br>`$_GET` = `{"w":{"b":"two"}}` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"w=one&w%5Bb%5D=two"`<br>`$_GET` = `{"w":{"b":"two"}}` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"w=one&w%5Bb%5D=two"`<br>`$_GET` = `{"w":{"b":"two"}}` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"w=one&w%5Bb%5D=two"`<br>`$_GET` = `{"w":{"b":"two"}}` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"w=one&w%5Bb%5D=two"`<br>`$_GET` = `{"w":{"b":"two"}}` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"w=one&w%5Bb%5D=two"`<br>`$_GET` = `{"w":{"b":"two"}}` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"w=one&w%5Bb%5D=two"`<br>`$_GET` = `{"w":{"b":"two"}}` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"w=one&w%5Bb%5D=two"`<br>`$_GET` = `{"w":{"b":"two"}}` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `$_GET` = `[]`<br>`payload raw_query` = `"w=one&w%5Bb%5D=two"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `$_GET` = `[]`<br>`payload raw_query` = `"w=one&w%5Bb%5D=two"` |

### Results for `form-value-then-array`

| Service | Sends | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- | --- |
| `apache-fpm-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"w":{"b":"two"}}`<br>`php://input` = `"w=one&w%5Bb%5D=two"` |
| `apache-fpm-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"w":{"b":"two"}}`<br>`php://input` = `"w=one&w%5Bb%5D=two"` |
| `apache-mod-php-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"w":{"b":"two"}}`<br>`php://input` = `"w=one&w%5Bb%5D=two"` |
| `apache-mod-php-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"w":{"b":"two"}}`<br>`php://input` = `"w=one&w%5Bb%5D=two"` |
| `frankenphp-classic-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"w":{"b":"two"}}`<br>`php://input` = `"w=one&w%5Bb%5D=two"` |
| `frankenphp-classic-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"w":{"b":"two"}}`<br>`php://input` = `"w=one&w%5Bb%5D=two"` |
| `frankenphp-worker-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"w":{"b":"two"}}`<br>`php://input` = `"w=one&w%5Bb%5D=two"` |
| `frankenphp-worker-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"w":{"b":"two"}}`<br>`php://input` = `"w=one&w%5Bb%5D=two"` |
| `nginx-fpm-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"w":{"b":"two"}}`<br>`php://input` = `"w=one&w%5Bb%5D=two"` |
| `nginx-fpm-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"w":{"b":"two"}}`<br>`php://input` = `"w=one&w%5Bb%5D=two"` |
| `php-builtin-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"w":{"b":"two"}}`<br>`php://input` = `"w=one&w%5Bb%5D=two"` |
| `php-builtin-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"w":{"b":"two"}}`<br>`php://input` = `"w=one&w%5Bb%5D=two"` |
| `roadrunner-8.5` | 30 of 30 | `HTTP/1.1 400 Bad Request` | no |  |
| `roadrunner-8.6` | 30 of 30 | `HTTP/1.1 400 Bad Request` | no |  |

### Results for `multipart-value-then-array`

| Service | Sends | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- | --- |
| `apache-fpm-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"w":{"b":"two"}}`<br>`php://input` = `""` |
| `apache-fpm-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"w":{"b":"two"}}`<br>`php://input` = `""` |
| `apache-mod-php-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"w":{"b":"two"}}`<br>`php://input` = `""` |
| `apache-mod-php-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"w":{"b":"two"}}`<br>`php://input` = `""` |
| `frankenphp-classic-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"w":{"b":"two"}}`<br>`php://input` = `""` |
| `frankenphp-classic-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"w":{"b":"two"}}`<br>`php://input` = `""` |
| `frankenphp-worker-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"w":{"b":"two"}}`<br>`php://input` = `""` |
| `frankenphp-worker-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"w":{"b":"two"}}`<br>`php://input` = `""` |
| `nginx-fpm-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"w":{"b":"two"}}`<br>`php://input` = `""` |
| `nginx-fpm-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"w":{"b":"two"}}`<br>`php://input` = `""` |
| `php-builtin-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"w":{"b":"two"}}`<br>`php://input` = `""` |
| `php-builtin-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"w":{"b":"two"}}`<br>`php://input` = `""` |
| `roadrunner-8.5` | 30 of 30 | `HTTP/1.1 400 Bad Request` | no |  |
| `roadrunner-8.6` | 30 of 30 | `HTTP/1.1 400 Bad Request` | no |  |

### Results for `query-array-then-value`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"x%5Bb%5D=one&x=two"`<br>`$_GET` = `{"x":"two"}` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"x%5Bb%5D=one&x=two"`<br>`$_GET` = `{"x":"two"}` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"x%5Bb%5D=one&x=two"`<br>`$_GET` = `{"x":"two"}` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"x%5Bb%5D=one&x=two"`<br>`$_GET` = `{"x":"two"}` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"x%5Bb%5D=one&x=two"`<br>`$_GET` = `{"x":"two"}` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"x%5Bb%5D=one&x=two"`<br>`$_GET` = `{"x":"two"}` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"x%5Bb%5D=one&x=two"`<br>`$_GET` = `{"x":"two"}` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"x%5Bb%5D=one&x=two"`<br>`$_GET` = `{"x":"two"}` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"x%5Bb%5D=one&x=two"`<br>`$_GET` = `{"x":"two"}` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"x%5Bb%5D=one&x=two"`<br>`$_GET` = `{"x":"two"}` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"x%5Bb%5D=one&x=two"`<br>`$_GET` = `{"x":"two"}` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"x%5Bb%5D=one&x=two"`<br>`$_GET` = `{"x":"two"}` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `$_GET` = `[]`<br>`payload raw_query` = `"x%5Bb%5D=one&x=two"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `$_GET` = `[]`<br>`payload raw_query` = `"x%5Bb%5D=one&x=two"` |

### Results for `form-array-then-value`

| Service | Sends | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- | --- |
| `apache-fpm-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"x":"two"}`<br>`php://input` = `"x%5Bb%5D=one&x=two"` |
| `apache-fpm-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"x":"two"}`<br>`php://input` = `"x%5Bb%5D=one&x=two"` |
| `apache-mod-php-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"x":"two"}`<br>`php://input` = `"x%5Bb%5D=one&x=two"` |
| `apache-mod-php-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"x":"two"}`<br>`php://input` = `"x%5Bb%5D=one&x=two"` |
| `frankenphp-classic-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"x":"two"}`<br>`php://input` = `"x%5Bb%5D=one&x=two"` |
| `frankenphp-classic-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"x":"two"}`<br>`php://input` = `"x%5Bb%5D=one&x=two"` |
| `frankenphp-worker-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"x":"two"}`<br>`php://input` = `"x%5Bb%5D=one&x=two"` |
| `frankenphp-worker-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"x":"two"}`<br>`php://input` = `"x%5Bb%5D=one&x=two"` |
| `nginx-fpm-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"x":"two"}`<br>`php://input` = `"x%5Bb%5D=one&x=two"` |
| `nginx-fpm-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"x":"two"}`<br>`php://input` = `"x%5Bb%5D=one&x=two"` |
| `php-builtin-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"x":"two"}`<br>`php://input` = `"x%5Bb%5D=one&x=two"` |
| `php-builtin-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"x":"two"}`<br>`php://input` = `"x%5Bb%5D=one&x=two"` |
| `roadrunner-8.5` | 30 of 30 | `HTTP/1.1 400 Bad Request` | no |  |
| `roadrunner-8.6` | 30 of 30 | `HTTP/1.1 400 Bad Request` | no |  |

### Results for `multipart-array-then-value`

| Service | Sends | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- | --- |
| `apache-fpm-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"x":"two"}`<br>`php://input` = `""` |
| `apache-fpm-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"x":"two"}`<br>`php://input` = `""` |
| `apache-mod-php-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"x":"two"}`<br>`php://input` = `""` |
| `apache-mod-php-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"x":"two"}`<br>`php://input` = `""` |
| `frankenphp-classic-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"x":"two"}`<br>`php://input` = `""` |
| `frankenphp-classic-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"x":"two"}`<br>`php://input` = `""` |
| `frankenphp-worker-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"x":"two"}`<br>`php://input` = `""` |
| `frankenphp-worker-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"x":"two"}`<br>`php://input` = `""` |
| `nginx-fpm-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"x":"two"}`<br>`php://input` = `""` |
| `nginx-fpm-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"x":"two"}`<br>`php://input` = `""` |
| `php-builtin-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"x":"two"}`<br>`php://input` = `""` |
| `php-builtin-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"x":"two"}`<br>`php://input` = `""` |
| `roadrunner-8.5` | 30 of 30 | `HTTP/1.1 400 Bad Request` | no |  |
| `roadrunner-8.6` | 30 of 30 | `HTTP/1.1 400 Bad Request` | no |  |

### Results for `query-malformed`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"m%5Dn%5B=one&%5Bo%5D=two&p%5Bq%5Dr=three&y%5B%5Bz%5D%5D=four"`<br>`$_GET` = `{"m]n_":"one","p":{"q":"three"},"y":{"[z":"four"}}` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"m%5Dn%5B=one&%5Bo%5D=two&p%5Bq%5Dr=three&y%5B%5Bz%5D%5D=four"`<br>`$_GET` = `{"m]n_":"one","p":{"q":"three"},"y":{"[z":"four"}}` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"m%5Dn%5B=one&%5Bo%5D=two&p%5Bq%5Dr=three&y%5B%5Bz%5D%5D=four"`<br>`$_GET` = `{"m]n_":"one","p":{"q":"three"},"y":{"[z":"four"}}` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"m%5Dn%5B=one&%5Bo%5D=two&p%5Bq%5Dr=three&y%5B%5Bz%5D%5D=four"`<br>`$_GET` = `{"m]n_":"one","p":{"q":"three"},"y":{"[z":"four"}}` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"m%5Dn%5B=one&%5Bo%5D=two&p%5Bq%5Dr=three&y%5B%5Bz%5D%5D=four"`<br>`$_GET` = `{"m]n_":"one","p":{"q":"three"},"y":{"[z":"four"}}` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"m%5Dn%5B=one&%5Bo%5D=two&p%5Bq%5Dr=three&y%5B%5Bz%5D%5D=four"`<br>`$_GET` = `{"m]n_":"one","p":{"q":"three"},"y":{"[z":"four"}}` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"m%5Dn%5B=one&%5Bo%5D=two&p%5Bq%5Dr=three&y%5B%5Bz%5D%5D=four"`<br>`$_GET` = `{"m]n_":"one","p":{"q":"three"},"y":{"[z":"four"}}` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"m%5Dn%5B=one&%5Bo%5D=two&p%5Bq%5Dr=three&y%5B%5Bz%5D%5D=four"`<br>`$_GET` = `{"m]n_":"one","p":{"q":"three"},"y":{"[z":"four"}}` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"m%5Dn%5B=one&%5Bo%5D=two&p%5Bq%5Dr=three&y%5B%5Bz%5D%5D=four"`<br>`$_GET` = `{"m]n_":"one","p":{"q":"three"},"y":{"[z":"four"}}` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"m%5Dn%5B=one&%5Bo%5D=two&p%5Bq%5Dr=three&y%5B%5Bz%5D%5D=four"`<br>`$_GET` = `{"m]n_":"one","p":{"q":"three"},"y":{"[z":"four"}}` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"m%5Dn%5B=one&%5Bo%5D=two&p%5Bq%5Dr=three&y%5B%5Bz%5D%5D=four"`<br>`$_GET` = `{"m]n_":"one","p":{"q":"three"},"y":{"[z":"four"}}` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"m%5Dn%5B=one&%5Bo%5D=two&p%5Bq%5Dr=three&y%5B%5Bz%5D%5D=four"`<br>`$_GET` = `{"m]n_":"one","p":{"q":"three"},"y":{"[z":"four"}}` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `$_GET` = `[]`<br>`payload raw_query` = `"m%5Dn%5B=one&%5Bo%5D=two&p%5Bq%5Dr=three&y%5B%5Bz%5D%5D=four"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `$_GET` = `[]`<br>`payload raw_query` = `"m%5Dn%5B=one&%5Bo%5D=two&p%5Bq%5Dr=three&y%5B%5Bz%5D%5D=four"` |

### Results for `form-malformed`

| Service | Sends | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- | --- |
| `apache-fpm-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m]n_":"one","p":{"q":"three"},"y":{"[z":"four"}}`<br>`php://input` = `"m%5Dn%5B=one&%5Bo%5D=two&p%5Bq%5Dr=three&y%5B%5Bz%5D%5D=four"` |
| `apache-fpm-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m]n_":"one","p":{"q":"three"},"y":{"[z":"four"}}`<br>`php://input` = `"m%5Dn%5B=one&%5Bo%5D=two&p%5Bq%5Dr=three&y%5B%5Bz%5D%5D=four"` |
| `apache-mod-php-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m]n_":"one","p":{"q":"three"},"y":{"[z":"four"}}`<br>`php://input` = `"m%5Dn%5B=one&%5Bo%5D=two&p%5Bq%5Dr=three&y%5B%5Bz%5D%5D=four"` |
| `apache-mod-php-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m]n_":"one","p":{"q":"three"},"y":{"[z":"four"}}`<br>`php://input` = `"m%5Dn%5B=one&%5Bo%5D=two&p%5Bq%5Dr=three&y%5B%5Bz%5D%5D=four"` |
| `frankenphp-classic-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m]n_":"one","p":{"q":"three"},"y":{"[z":"four"}}`<br>`php://input` = `"m%5Dn%5B=one&%5Bo%5D=two&p%5Bq%5Dr=three&y%5B%5Bz%5D%5D=four"` |
| `frankenphp-classic-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m]n_":"one","p":{"q":"three"},"y":{"[z":"four"}}`<br>`php://input` = `"m%5Dn%5B=one&%5Bo%5D=two&p%5Bq%5Dr=three&y%5B%5Bz%5D%5D=four"` |
| `frankenphp-worker-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m]n_":"one","p":{"q":"three"},"y":{"[z":"four"}}`<br>`php://input` = `"m%5Dn%5B=one&%5Bo%5D=two&p%5Bq%5Dr=three&y%5B%5Bz%5D%5D=four"` |
| `frankenphp-worker-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m]n_":"one","p":{"q":"three"},"y":{"[z":"four"}}`<br>`php://input` = `"m%5Dn%5B=one&%5Bo%5D=two&p%5Bq%5Dr=three&y%5B%5Bz%5D%5D=four"` |
| `nginx-fpm-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m]n_":"one","p":{"q":"three"},"y":{"[z":"four"}}`<br>`php://input` = `"m%5Dn%5B=one&%5Bo%5D=two&p%5Bq%5Dr=three&y%5B%5Bz%5D%5D=four"` |
| `nginx-fpm-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m]n_":"one","p":{"q":"three"},"y":{"[z":"four"}}`<br>`php://input` = `"m%5Dn%5B=one&%5Bo%5D=two&p%5Bq%5Dr=three&y%5B%5Bz%5D%5D=four"` |
| `php-builtin-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m]n_":"one","p":{"q":"three"},"y":{"[z":"four"}}`<br>`php://input` = `"m%5Dn%5B=one&%5Bo%5D=two&p%5Bq%5Dr=three&y%5B%5Bz%5D%5D=four"` |
| `php-builtin-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m]n_":"one","p":{"q":"three"},"y":{"[z":"four"}}`<br>`php://input` = `"m%5Dn%5B=one&%5Bo%5D=two&p%5Bq%5Dr=three&y%5B%5Bz%5D%5D=four"` |
| `roadrunner-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`payload parsed` = `true`<br>`payload body` = `"{\"\":{\"o\":\"two\"},\"m\":{\"n\":\"one\"},\"p\":{\"q\":{\"r\":\"three\"}},\"y\":{\"z\":[\"four\"]}}"` |
| `roadrunner-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`payload parsed` = `true`<br>`payload body` = `"{\"\":{\"o\":\"two\"},\"m\":{\"n\":\"one\"},\"p\":{\"q\":{\"r\":\"three\"}},\"y\":{\"z\":[\"four\"]}}"` |

### Results for `multipart-malformed`

| Service | Sends | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- | --- |
| `apache-fpm-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m]n_":"one","p":{"q":"three"},"y":{"[z":"four"}}`<br>`php://input` = `""` |
| `apache-fpm-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m]n_":"one","p":{"q":"three"},"y":{"[z":"four"}}`<br>`php://input` = `""` |
| `apache-mod-php-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m]n_":"one","p":{"q":"three"},"y":{"[z":"four"}}`<br>`php://input` = `""` |
| `apache-mod-php-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m]n_":"one","p":{"q":"three"},"y":{"[z":"four"}}`<br>`php://input` = `""` |
| `frankenphp-classic-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m]n_":"one","p":{"q":"three"},"y":{"[z":"four"}}`<br>`php://input` = `""` |
| `frankenphp-classic-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m]n_":"one","p":{"q":"three"},"y":{"[z":"four"}}`<br>`php://input` = `""` |
| `frankenphp-worker-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m]n_":"one","p":{"q":"three"},"y":{"[z":"four"}}`<br>`php://input` = `""` |
| `frankenphp-worker-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m]n_":"one","p":{"q":"three"},"y":{"[z":"four"}}`<br>`php://input` = `""` |
| `nginx-fpm-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m]n_":"one","p":{"q":"three"},"y":{"[z":"four"}}`<br>`php://input` = `""` |
| `nginx-fpm-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m]n_":"one","p":{"q":"three"},"y":{"[z":"four"}}`<br>`php://input` = `""` |
| `php-builtin-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m]n_":"one","p":{"q":"three"},"y":{"[z":"four"}}`<br>`php://input` = `""` |
| `php-builtin-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m]n_":"one","p":{"q":"three"},"y":{"[z":"four"}}`<br>`php://input` = `""` |
| `roadrunner-8.5` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`payload parsed` = `true`<br>`payload body` = `"{\"\":{\"o\":\"two\"},\"m\":{\"n\":\"one\"},\"p\":{\"q\":{\"r\":\"three\"}},\"y\":{\"z\":[\"four\"]}}"` |
| `roadrunner-8.6` | 30 of 30 | `HTTP/1.1 200 OK` | yes | `$_POST` = `[]`<br>`payload parsed` = `true`<br>`payload body` = `"{\"\":{\"o\":\"two\"},\"m\":{\"n\":\"one\"},\"p\":{\"q\":{\"r\":\"three\"}},\"y\":{\"z\":[\"four\"]}}"` |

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
| `frankenphp-worker-8.5` | 868, 869, 870, 900, 930, 931, 961, 991, 992, 1022, 1052, 1053, 1083, 1113, 1114, 1144, 1174, 1175, 1205, 1235, 1236, 1266, 1296, 1297, 1327 | nothing |
| `frankenphp-worker-8.6` | 868, 869, 870, 900, 930, 931, 961, 991, 992, 1022, 1052, 1053, 1083, 1113, 1114, 1144, 1174, 1175, 1205, 1235, 1236, 1266, 1296, 1297, 1327 | nothing |
| `nginx-fpm-8.5` | no worker script | `getallheaders()['Content-Length']` = `""`<br>`getallheaders()['Content-Type']` = `""` |
| `nginx-fpm-8.6` | no worker script | `getallheaders()['Content-Length']` = `""`<br>`getallheaders()['Content-Type']` = `""` |
| `php-builtin-8.5` | no worker script | nothing |
| `php-builtin-8.6` | no worker script | nothing |
| `roadrunner-8.5` | 568, 569, 570, 600, 630, 631, 661, 691, 692, 722, 752, 753, 754, 784, 814, 815, 816, 817, 847 | nothing |
| `roadrunner-8.6` | 568, 569, 570, 600, 630, 631, 661, 691, 692, 722, 752, 753, 754, 784, 814, 815, 816, 817, 847 | nothing |

<!-- /results -->

## What the results show

**A name that ends in `[]` keeps every value.** `s[]=one&s[]=two` arrived as a list `s` that held both values,
in the order sent. It did not keep only the last value. That holds on the six servers that fill the
superglobals, in all three encodings, and in RoadRunner's parse of both form bodies. The same holds for three
values: `l[]` sent three times arrived as a list of all three. A plain name sent three times, `r`, kept only the
third. This repeats the result of the `repeated-parameters` case.

PHP 8.5 and PHP 8.6 gave the same results on every server. Every target gave one result on all 30 sends of every
form request.

**The six servers that fill the superglobals.** The built-in server, nginx with PHP-FPM, both Apache setups and
both FrankenPHP modes gave the same results as each other for every request. The query string, the URL-encoded
form body and the multipart form body all gave the same result. The rest of this section calls them the six
servers.

**Nested names.** On the six servers `a[b][c]` arrived as an array inside an array, and `d[e][f][g][h]` arrived
four arrays deep.

**Indexes.** On the six servers `i[0]` and `i[5]` arrived as an array `i` with the keys `0` and `5`. `j[5]`
followed by `j[]` arrived as an array `j` with the keys `5` and `6`.

**Empty brackets followed by a key.** On the six servers `k[][b]` sent twice arrived as a list of two arrays,
each with the key `b`.

**A name as a value and as an array.** On the six servers the later form replaced the earlier one. `w` then
`w[b]` arrived as an array `w` with the key `b`. `x[b]` then `x` arrived as the value sent second.

**Malformed brackets.** On the six servers `m]n[` arrived as `m]n_`. `[o]` did not arrive at all. `p[q]r`
arrived as an array `p` with the key `q`, and the `r` was dropped. `y[[z]]` arrived as an array `y` with the key
`[z`.

**RoadRunner.** RoadRunner handed PHP every query string as sent, in `raw_query`, and did not parse it. For the
`lists`, `nested` and `indexes` form bodies, the JSON it handed PHP held the same arrays as the six servers
reported. For the rest it differed.

- For `index-then-empty`, `value-then-array` and `array-then-value`, RoadRunner answered `400 Bad Request` and
  PHP did not run.
- For `keyed-lists`, `k` arrived as an array with one entry under an empty key, which held only the second
  value.
- For `malformed`, all four names arrived. `m]n[` arrived as `n` inside `m`, `[o]` as `o` inside an empty key,
  `p[q]r` as `r` inside `q` inside `p`, and `y[[z]]` as a list inside `z` inside `y`.

**Carried over or added.** On the first send of each request, no worker reported query or form values that the
request did not carry. On nginx with PHP-FPM, `getallheaders()` reported `Content-Type` and `Content-Length`
with empty values on the requests that sent neither.

**For the decision.** On the six servers a bracket form decides the shape of what PHP hands over, and a
malformed one is rewritten or dropped without an error. `[o]` leaves nothing in `$_GET` or `$_POST`.
RoadRunner's own parse of a form body agrees with PHP's for lists, nested names and explicit indexes, and
differs for the other five groups. For three of them it refuses the request before PHP runs.
