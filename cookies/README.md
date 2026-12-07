# cookies

## The question

Does the `Cookie` header reach PHP as the client sent it on each server, and what does `$_COOKIE` hold by
comparison?

## Why it matters

The `matter/http` component will read the `Cookie` header itself and treat each value as opaque. The answer
shows whether the header arrives intact, and where `$_COOKIE` differs from what the header holds.

## Method

`test.php` writes each request below to a TCP socket on every server. Every line shown ends with CRLF, and a
blank line follows the last header. [test.php](test.php) defines the requests, and the list below is generated
from it.

For each request, the results list the `Cookie` header wherever PHP reported it, and `$_COOKIE` in full. For
RoadRunner they list the `Cookie` header of its payload and the `cookies` field of its payload, which RoadRunner
fills from its own parse of the header. The `cookies` field lists its names in a different order from one
request to the next.

<!-- requests -->

### `baseline`

A well-formed request, sent first. The PHP version and SAPI in the servers table are read from its report.

```http
GET /cookies/probe.php HTTP/1.1
Host: research.test
X-Baseline: 1
Connection: close

```

### `plain`

Two cookies with plain names and values, for comparison.

```http
GET /cookies/probe.php HTTP/1.1
Host: research.test
Cookie: first=1; last=2
Connection: close

```

### `names`

Names that hold a dot, a space, a key in brackets and an opening bracket that is never closed.

```http
GET /cookies/probe.php HTTP/1.1
Host: research.test
Cookie: a.b=dot; c d=space; e[f]=brackets; g[h=open-bracket
Connection: close

```

### `repeated`

One name twice, with two values.

```http
GET /cookies/probe.php HTTP/1.1
Host: research.test
Cookie: r=one; r=two
Connection: close

```

### `no-equals`

A pair with no equals sign, between two plain cookies.

```http
GET /cookies/probe.php HTTP/1.1
Host: research.test
Cookie: first=1; bare; last=2
Connection: close

```

### `empty-name`

A pair with an empty name, between two plain cookies.

```http
GET /cookies/probe.php HTTP/1.1
Host: research.test
Cookie: first=1; =nameless; last=2
Connection: close

```

### `empty-value`

A pair with an empty value, between two plain cookies.

```http
GET /cookies/probe.php HTTP/1.1
Host: research.test
Cookie: first=1; empty=; last=2
Connection: close

```

### `equals-in-value`

A value that holds an equals sign, between two plain cookies.

```http
GET /cookies/probe.php HTTP/1.1
Host: research.test
Cookie: first=1; eq=a=b; last=2
Connection: close

```

### `quoted`

A value wrapped in double quotes, between two plain cookies.

```http
GET /cookies/probe.php HTTP/1.1
Host: research.test
Cookie: first=1; q="in quotes"; last=2
Connection: close

```

### `encoded`

A value with a percent-encoded space, a value with a plus sign, a value with a percent-encoded plus sign, and a value with a percent-encoded semicolon.

```http
GET /cookies/probe.php HTTP/1.1
Host: research.test
Cookie: percent=a%20b; plus=a+b; encoded-plus=a%2Bb; semicolon=a%3Bb
Connection: close

```

### `no-space`

Three cookies with no space after each semicolon.

```http
GET /cookies/probe.php HTTP/1.1
Host: research.test
Cookie: a=1;b=2;c=3
Connection: close

```

### `extra-space`

Three cookies with two spaces after one semicolon and a space before another.

```http
GET /cookies/probe.php HTTP/1.1
Host: research.test
Cookie: a=1;  b=2 ; c=3
Connection: close

```

### `space-around-equals`

Three cookies with a space on both sides of the equals sign, after it, and before it.

```http
GET /cookies/probe.php HTTP/1.1
Host: research.test
Cookie: a = 1; b= 2; c =3
Connection: close

```

### `comma`

Two cookies separated by a comma and a space in place of a semicolon.

```http
GET /cookies/probe.php HTTP/1.1
Host: research.test
Cookie: a=1, b=2
Connection: close

```

### `two-headers`

Two `Cookie` header lines, each with two cookies.

```http
GET /cookies/probe.php HTTP/1.1
Host: research.test
Cookie: a=1; b=2
Cookie: c=3; d=4
Connection: close

```

<!-- /requests -->

## Results

<!-- results -->

Run on 2026-12-07 23:05 UTC with `php cookies/test.php`. Every report is in [results.json](results.json) in full.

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
| `plain` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `names` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `repeated` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `no-equals` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `empty-name` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `empty-value` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `equals-in-value` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `quoted` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `encoded` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `no-space` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `extra-space` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `space-around-equals` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `comma` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `two-headers` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |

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

### Results for `plain`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"first=1; last=2"`<br>`$_COOKIE` = `{"first":"1","last":"2"}`<br>`getallheaders()['Cookie']` = `"first=1; last=2"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"first=1; last=2"`<br>`$_COOKIE` = `{"first":"1","last":"2"}`<br>`getallheaders()['Cookie']` = `"first=1; last=2"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"first=1; last=2"`<br>`$_COOKIE` = `{"first":"1","last":"2"}`<br>`getallheaders()['Cookie']` = `"first=1; last=2"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"first=1; last=2"`<br>`$_COOKIE` = `{"first":"1","last":"2"}`<br>`getallheaders()['Cookie']` = `"first=1; last=2"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"first=1; last=2"`<br>`$_COOKIE` = `{"first":"1","last":"2"}`<br>`getallheaders()['Cookie']` = `"first=1; last=2"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"first=1; last=2"`<br>`$_COOKIE` = `{"first":"1","last":"2"}`<br>`getallheaders()['Cookie']` = `"first=1; last=2"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"first=1; last=2"`<br>`$_COOKIE` = `{"first":"1","last":"2"}`<br>`getallheaders()['Cookie']` = `"first=1; last=2"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"first=1; last=2"`<br>`$_COOKIE` = `{"first":"1","last":"2"}`<br>`getallheaders()['Cookie']` = `"first=1; last=2"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"first=1; last=2"`<br>`$_COOKIE` = `{"first":"1","last":"2"}`<br>`getallheaders()['Cookie']` = `"first=1; last=2"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"first=1; last=2"`<br>`$_COOKIE` = `{"first":"1","last":"2"}`<br>`getallheaders()['Cookie']` = `"first=1; last=2"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"first=1; last=2"`<br>`$_COOKIE` = `{"first":"1","last":"2"}`<br>`getallheaders()['Cookie']` = `"first=1; last=2"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"first=1; last=2"`<br>`$_COOKIE` = `{"first":"1","last":"2"}`<br>`getallheaders()['Cookie']` = `"first=1; last=2"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `$_COOKIE` = `[]`<br>`payload header['Cookie']` = `["first=1; last=2"]`<br>`payload cookies` = `{"first":["1"],"last":["2"]}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `$_COOKIE` = `[]`<br>`payload header['Cookie']` = `["first=1; last=2"]`<br>`payload cookies` = `{"first":["1"],"last":["2"]}` |

### Results for `names`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a.b=dot; c d=space; e[f]=brackets; g[h=open-bracket"`<br>`$_COOKIE` = `{"a_b":"dot","c_d":"space","e":{"f":"brackets"},"g_h":"open-bracket"}`<br>`getallheaders()['Cookie']` = `"a.b=dot; c d=space; e[f]=brackets; g[h=open-bracket"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a.b=dot; c d=space; e[f]=brackets; g[h=open-bracket"`<br>`$_COOKIE` = `{"a_b":"dot","c_d":"space","e":{"f":"brackets"},"g_h":"open-bracket"}`<br>`getallheaders()['Cookie']` = `"a.b=dot; c d=space; e[f]=brackets; g[h=open-bracket"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a.b=dot; c d=space; e[f]=brackets; g[h=open-bracket"`<br>`$_COOKIE` = `{"a_b":"dot","c_d":"space","e":{"f":"brackets"},"g_h":"open-bracket"}`<br>`getallheaders()['Cookie']` = `"a.b=dot; c d=space; e[f]=brackets; g[h=open-bracket"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a.b=dot; c d=space; e[f]=brackets; g[h=open-bracket"`<br>`$_COOKIE` = `{"a_b":"dot","c_d":"space","e":{"f":"brackets"},"g_h":"open-bracket"}`<br>`getallheaders()['Cookie']` = `"a.b=dot; c d=space; e[f]=brackets; g[h=open-bracket"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a.b=dot; c d=space; e[f]=brackets; g[h=open-bracket"`<br>`$_COOKIE` = `{"a_b":"dot","c_d":"space","e":{"f":"brackets"},"g_h":"open-bracket"}`<br>`getallheaders()['Cookie']` = `"a.b=dot; c d=space; e[f]=brackets; g[h=open-bracket"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a.b=dot; c d=space; e[f]=brackets; g[h=open-bracket"`<br>`$_COOKIE` = `{"a_b":"dot","c_d":"space","e":{"f":"brackets"},"g_h":"open-bracket"}`<br>`getallheaders()['Cookie']` = `"a.b=dot; c d=space; e[f]=brackets; g[h=open-bracket"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a.b=dot; c d=space; e[f]=brackets; g[h=open-bracket"`<br>`$_COOKIE` = `{"a_b":"dot","c_d":"space","e":{"f":"brackets"},"g_h":"open-bracket"}`<br>`getallheaders()['Cookie']` = `"a.b=dot; c d=space; e[f]=brackets; g[h=open-bracket"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a.b=dot; c d=space; e[f]=brackets; g[h=open-bracket"`<br>`$_COOKIE` = `{"a_b":"dot","c_d":"space","e":{"f":"brackets"},"g_h":"open-bracket"}`<br>`getallheaders()['Cookie']` = `"a.b=dot; c d=space; e[f]=brackets; g[h=open-bracket"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a.b=dot; c d=space; e[f]=brackets; g[h=open-bracket"`<br>`$_COOKIE` = `{"a_b":"dot","c_d":"space","e":{"f":"brackets"},"g_h":"open-bracket"}`<br>`getallheaders()['Cookie']` = `"a.b=dot; c d=space; e[f]=brackets; g[h=open-bracket"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a.b=dot; c d=space; e[f]=brackets; g[h=open-bracket"`<br>`$_COOKIE` = `{"a_b":"dot","c_d":"space","e":{"f":"brackets"},"g_h":"open-bracket"}`<br>`getallheaders()['Cookie']` = `"a.b=dot; c d=space; e[f]=brackets; g[h=open-bracket"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a.b=dot; c d=space; e[f]=brackets; g[h=open-bracket"`<br>`$_COOKIE` = `{"a_b":"dot","c_d":"space","e":{"f":"brackets"},"g_h":"open-bracket"}`<br>`getallheaders()['Cookie']` = `"a.b=dot; c d=space; e[f]=brackets; g[h=open-bracket"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a.b=dot; c d=space; e[f]=brackets; g[h=open-bracket"`<br>`$_COOKIE` = `{"a_b":"dot","c_d":"space","e":{"f":"brackets"},"g_h":"open-bracket"}`<br>`getallheaders()['Cookie']` = `"a.b=dot; c d=space; e[f]=brackets; g[h=open-bracket"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `$_COOKIE` = `[]`<br>`payload header['Cookie']` = `["a.b=dot; c d=space; e[f]=brackets; g[h=open-bracket"]`<br>`payload cookies` = `{"a.b":["dot"]}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `$_COOKIE` = `[]`<br>`payload header['Cookie']` = `["a.b=dot; c d=space; e[f]=brackets; g[h=open-bracket"]`<br>`payload cookies` = `{"a.b":["dot"]}` |

### Results for `repeated`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"r=one; r=two"`<br>`$_COOKIE` = `{"r":"one"}`<br>`getallheaders()['Cookie']` = `"r=one; r=two"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"r=one; r=two"`<br>`$_COOKIE` = `{"r":"one"}`<br>`getallheaders()['Cookie']` = `"r=one; r=two"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"r=one; r=two"`<br>`$_COOKIE` = `{"r":"one"}`<br>`getallheaders()['Cookie']` = `"r=one; r=two"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"r=one; r=two"`<br>`$_COOKIE` = `{"r":"one"}`<br>`getallheaders()['Cookie']` = `"r=one; r=two"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"r=one; r=two"`<br>`$_COOKIE` = `{"r":"one"}`<br>`getallheaders()['Cookie']` = `"r=one; r=two"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"r=one; r=two"`<br>`$_COOKIE` = `{"r":"one"}`<br>`getallheaders()['Cookie']` = `"r=one; r=two"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"r=one; r=two"`<br>`$_COOKIE` = `{"r":"one"}`<br>`getallheaders()['Cookie']` = `"r=one; r=two"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"r=one; r=two"`<br>`$_COOKIE` = `{"r":"one"}`<br>`getallheaders()['Cookie']` = `"r=one; r=two"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"r=one; r=two"`<br>`$_COOKIE` = `{"r":"one"}`<br>`getallheaders()['Cookie']` = `"r=one; r=two"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"r=one; r=two"`<br>`$_COOKIE` = `{"r":"one"}`<br>`getallheaders()['Cookie']` = `"r=one; r=two"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"r=one; r=two"`<br>`$_COOKIE` = `{"r":"one"}`<br>`getallheaders()['Cookie']` = `"r=one; r=two"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"r=one; r=two"`<br>`$_COOKIE` = `{"r":"one"}`<br>`getallheaders()['Cookie']` = `"r=one; r=two"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `$_COOKIE` = `[]`<br>`payload header['Cookie']` = `["r=one; r=two"]`<br>`payload cookies` = `{"r":["two"]}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `$_COOKIE` = `[]`<br>`payload header['Cookie']` = `["r=one; r=two"]`<br>`payload cookies` = `{"r":["two"]}` |

### Results for `no-equals`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"first=1; bare; last=2"`<br>`$_COOKIE` = `{"first":"1","bare":"","last":"2"}`<br>`getallheaders()['Cookie']` = `"first=1; bare; last=2"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"first=1; bare; last=2"`<br>`$_COOKIE` = `{"first":"1","bare":"","last":"2"}`<br>`getallheaders()['Cookie']` = `"first=1; bare; last=2"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"first=1; bare; last=2"`<br>`$_COOKIE` = `{"first":"1","bare":"","last":"2"}`<br>`getallheaders()['Cookie']` = `"first=1; bare; last=2"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"first=1; bare; last=2"`<br>`$_COOKIE` = `{"first":"1","bare":"","last":"2"}`<br>`getallheaders()['Cookie']` = `"first=1; bare; last=2"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"first=1; bare; last=2"`<br>`$_COOKIE` = `{"first":"1","bare":"","last":"2"}`<br>`getallheaders()['Cookie']` = `"first=1; bare; last=2"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"first=1; bare; last=2"`<br>`$_COOKIE` = `{"first":"1","bare":"","last":"2"}`<br>`getallheaders()['Cookie']` = `"first=1; bare; last=2"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"first=1; bare; last=2"`<br>`$_COOKIE` = `{"first":"1","bare":"","last":"2"}`<br>`getallheaders()['Cookie']` = `"first=1; bare; last=2"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"first=1; bare; last=2"`<br>`$_COOKIE` = `{"first":"1","bare":"","last":"2"}`<br>`getallheaders()['Cookie']` = `"first=1; bare; last=2"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"first=1; bare; last=2"`<br>`$_COOKIE` = `{"first":"1","bare":"","last":"2"}`<br>`getallheaders()['Cookie']` = `"first=1; bare; last=2"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"first=1; bare; last=2"`<br>`$_COOKIE` = `{"first":"1","bare":"","last":"2"}`<br>`getallheaders()['Cookie']` = `"first=1; bare; last=2"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"first=1; bare; last=2"`<br>`$_COOKIE` = `{"first":"1","bare":"","last":"2"}`<br>`getallheaders()['Cookie']` = `"first=1; bare; last=2"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"first=1; bare; last=2"`<br>`$_COOKIE` = `{"first":"1","bare":"","last":"2"}`<br>`getallheaders()['Cookie']` = `"first=1; bare; last=2"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `$_COOKIE` = `[]`<br>`payload header['Cookie']` = `["first=1; bare; last=2"]`<br>`payload cookies` = `{"first":["1"],"bare":[""],"last":["2"]}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `$_COOKIE` = `[]`<br>`payload header['Cookie']` = `["first=1; bare; last=2"]`<br>`payload cookies` = `{"bare":[""],"last":["2"],"first":["1"]}` |

### Results for `empty-name`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"first=1; =nameless; last=2"`<br>`$_COOKIE` = `{"first":"1","last":"2"}`<br>`getallheaders()['Cookie']` = `"first=1; =nameless; last=2"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"first=1; =nameless; last=2"`<br>`$_COOKIE` = `{"first":"1","last":"2"}`<br>`getallheaders()['Cookie']` = `"first=1; =nameless; last=2"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"first=1; =nameless; last=2"`<br>`$_COOKIE` = `{"first":"1","last":"2"}`<br>`getallheaders()['Cookie']` = `"first=1; =nameless; last=2"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"first=1; =nameless; last=2"`<br>`$_COOKIE` = `{"first":"1","last":"2"}`<br>`getallheaders()['Cookie']` = `"first=1; =nameless; last=2"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"first=1; =nameless; last=2"`<br>`$_COOKIE` = `{"first":"1","last":"2"}`<br>`getallheaders()['Cookie']` = `"first=1; =nameless; last=2"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"first=1; =nameless; last=2"`<br>`$_COOKIE` = `{"first":"1","last":"2"}`<br>`getallheaders()['Cookie']` = `"first=1; =nameless; last=2"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"first=1; =nameless; last=2"`<br>`$_COOKIE` = `{"first":"1","last":"2"}`<br>`getallheaders()['Cookie']` = `"first=1; =nameless; last=2"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"first=1; =nameless; last=2"`<br>`$_COOKIE` = `{"first":"1","last":"2"}`<br>`getallheaders()['Cookie']` = `"first=1; =nameless; last=2"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"first=1; =nameless; last=2"`<br>`$_COOKIE` = `{"first":"1","last":"2"}`<br>`getallheaders()['Cookie']` = `"first=1; =nameless; last=2"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"first=1; =nameless; last=2"`<br>`$_COOKIE` = `{"first":"1","last":"2"}`<br>`getallheaders()['Cookie']` = `"first=1; =nameless; last=2"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"first=1; =nameless; last=2"`<br>`$_COOKIE` = `{"first":"1","last":"2"}`<br>`getallheaders()['Cookie']` = `"first=1; =nameless; last=2"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"first=1; =nameless; last=2"`<br>`$_COOKIE` = `{"first":"1","last":"2"}`<br>`getallheaders()['Cookie']` = `"first=1; =nameless; last=2"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `$_COOKIE` = `[]`<br>`payload header['Cookie']` = `["first=1; =nameless; last=2"]`<br>`payload cookies` = `{"first":["1"],"last":["2"]}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `$_COOKIE` = `[]`<br>`payload header['Cookie']` = `["first=1; =nameless; last=2"]`<br>`payload cookies` = `{"first":["1"],"last":["2"]}` |

### Results for `empty-value`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"first=1; empty=; last=2"`<br>`$_COOKIE` = `{"first":"1","empty":"","last":"2"}`<br>`getallheaders()['Cookie']` = `"first=1; empty=; last=2"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"first=1; empty=; last=2"`<br>`$_COOKIE` = `{"first":"1","empty":"","last":"2"}`<br>`getallheaders()['Cookie']` = `"first=1; empty=; last=2"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"first=1; empty=; last=2"`<br>`$_COOKIE` = `{"first":"1","empty":"","last":"2"}`<br>`getallheaders()['Cookie']` = `"first=1; empty=; last=2"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"first=1; empty=; last=2"`<br>`$_COOKIE` = `{"first":"1","empty":"","last":"2"}`<br>`getallheaders()['Cookie']` = `"first=1; empty=; last=2"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"first=1; empty=; last=2"`<br>`$_COOKIE` = `{"first":"1","empty":"","last":"2"}`<br>`getallheaders()['Cookie']` = `"first=1; empty=; last=2"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"first=1; empty=; last=2"`<br>`$_COOKIE` = `{"first":"1","empty":"","last":"2"}`<br>`getallheaders()['Cookie']` = `"first=1; empty=; last=2"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"first=1; empty=; last=2"`<br>`$_COOKIE` = `{"first":"1","empty":"","last":"2"}`<br>`getallheaders()['Cookie']` = `"first=1; empty=; last=2"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"first=1; empty=; last=2"`<br>`$_COOKIE` = `{"first":"1","empty":"","last":"2"}`<br>`getallheaders()['Cookie']` = `"first=1; empty=; last=2"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"first=1; empty=; last=2"`<br>`$_COOKIE` = `{"first":"1","empty":"","last":"2"}`<br>`getallheaders()['Cookie']` = `"first=1; empty=; last=2"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"first=1; empty=; last=2"`<br>`$_COOKIE` = `{"first":"1","empty":"","last":"2"}`<br>`getallheaders()['Cookie']` = `"first=1; empty=; last=2"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"first=1; empty=; last=2"`<br>`$_COOKIE` = `{"first":"1","empty":"","last":"2"}`<br>`getallheaders()['Cookie']` = `"first=1; empty=; last=2"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"first=1; empty=; last=2"`<br>`$_COOKIE` = `{"first":"1","empty":"","last":"2"}`<br>`getallheaders()['Cookie']` = `"first=1; empty=; last=2"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `$_COOKIE` = `[]`<br>`payload header['Cookie']` = `["first=1; empty=; last=2"]`<br>`payload cookies` = `{"last":["2"],"first":["1"],"empty":[""]}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `$_COOKIE` = `[]`<br>`payload header['Cookie']` = `["first=1; empty=; last=2"]`<br>`payload cookies` = `{"first":["1"],"empty":[""],"last":["2"]}` |

### Results for `equals-in-value`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"first=1; eq=a=b; last=2"`<br>`$_COOKIE` = `{"first":"1","eq":"a=b","last":"2"}`<br>`getallheaders()['Cookie']` = `"first=1; eq=a=b; last=2"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"first=1; eq=a=b; last=2"`<br>`$_COOKIE` = `{"first":"1","eq":"a=b","last":"2"}`<br>`getallheaders()['Cookie']` = `"first=1; eq=a=b; last=2"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"first=1; eq=a=b; last=2"`<br>`$_COOKIE` = `{"first":"1","eq":"a=b","last":"2"}`<br>`getallheaders()['Cookie']` = `"first=1; eq=a=b; last=2"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"first=1; eq=a=b; last=2"`<br>`$_COOKIE` = `{"first":"1","eq":"a=b","last":"2"}`<br>`getallheaders()['Cookie']` = `"first=1; eq=a=b; last=2"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"first=1; eq=a=b; last=2"`<br>`$_COOKIE` = `{"first":"1","eq":"a=b","last":"2"}`<br>`getallheaders()['Cookie']` = `"first=1; eq=a=b; last=2"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"first=1; eq=a=b; last=2"`<br>`$_COOKIE` = `{"first":"1","eq":"a=b","last":"2"}`<br>`getallheaders()['Cookie']` = `"first=1; eq=a=b; last=2"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"first=1; eq=a=b; last=2"`<br>`$_COOKIE` = `{"first":"1","eq":"a=b","last":"2"}`<br>`getallheaders()['Cookie']` = `"first=1; eq=a=b; last=2"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"first=1; eq=a=b; last=2"`<br>`$_COOKIE` = `{"first":"1","eq":"a=b","last":"2"}`<br>`getallheaders()['Cookie']` = `"first=1; eq=a=b; last=2"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"first=1; eq=a=b; last=2"`<br>`$_COOKIE` = `{"first":"1","eq":"a=b","last":"2"}`<br>`getallheaders()['Cookie']` = `"first=1; eq=a=b; last=2"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"first=1; eq=a=b; last=2"`<br>`$_COOKIE` = `{"first":"1","eq":"a=b","last":"2"}`<br>`getallheaders()['Cookie']` = `"first=1; eq=a=b; last=2"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"first=1; eq=a=b; last=2"`<br>`$_COOKIE` = `{"first":"1","eq":"a=b","last":"2"}`<br>`getallheaders()['Cookie']` = `"first=1; eq=a=b; last=2"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"first=1; eq=a=b; last=2"`<br>`$_COOKIE` = `{"first":"1","eq":"a=b","last":"2"}`<br>`getallheaders()['Cookie']` = `"first=1; eq=a=b; last=2"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `$_COOKIE` = `[]`<br>`payload header['Cookie']` = `["first=1; eq=a=b; last=2"]`<br>`payload cookies` = `{"first":["1"],"eq":["a=b"],"last":["2"]}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `$_COOKIE` = `[]`<br>`payload header['Cookie']` = `["first=1; eq=a=b; last=2"]`<br>`payload cookies` = `{"last":["2"],"first":["1"],"eq":["a=b"]}` |

### Results for `quoted`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"first=1; q=\"in quotes\"; last=2"`<br>`$_COOKIE` = `{"first":"1","q":"\"in quotes\"","last":"2"}`<br>`getallheaders()['Cookie']` = `"first=1; q=\"in quotes\"; last=2"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"first=1; q=\"in quotes\"; last=2"`<br>`$_COOKIE` = `{"first":"1","q":"\"in quotes\"","last":"2"}`<br>`getallheaders()['Cookie']` = `"first=1; q=\"in quotes\"; last=2"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"first=1; q=\"in quotes\"; last=2"`<br>`$_COOKIE` = `{"first":"1","q":"\"in quotes\"","last":"2"}`<br>`getallheaders()['Cookie']` = `"first=1; q=\"in quotes\"; last=2"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"first=1; q=\"in quotes\"; last=2"`<br>`$_COOKIE` = `{"first":"1","q":"\"in quotes\"","last":"2"}`<br>`getallheaders()['Cookie']` = `"first=1; q=\"in quotes\"; last=2"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"first=1; q=\"in quotes\"; last=2"`<br>`$_COOKIE` = `{"first":"1","q":"\"in quotes\"","last":"2"}`<br>`getallheaders()['Cookie']` = `"first=1; q=\"in quotes\"; last=2"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"first=1; q=\"in quotes\"; last=2"`<br>`$_COOKIE` = `{"first":"1","q":"\"in quotes\"","last":"2"}`<br>`getallheaders()['Cookie']` = `"first=1; q=\"in quotes\"; last=2"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"first=1; q=\"in quotes\"; last=2"`<br>`$_COOKIE` = `{"first":"1","q":"\"in quotes\"","last":"2"}`<br>`getallheaders()['Cookie']` = `"first=1; q=\"in quotes\"; last=2"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"first=1; q=\"in quotes\"; last=2"`<br>`$_COOKIE` = `{"first":"1","q":"\"in quotes\"","last":"2"}`<br>`getallheaders()['Cookie']` = `"first=1; q=\"in quotes\"; last=2"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"first=1; q=\"in quotes\"; last=2"`<br>`$_COOKIE` = `{"first":"1","q":"\"in quotes\"","last":"2"}`<br>`getallheaders()['Cookie']` = `"first=1; q=\"in quotes\"; last=2"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"first=1; q=\"in quotes\"; last=2"`<br>`$_COOKIE` = `{"first":"1","q":"\"in quotes\"","last":"2"}`<br>`getallheaders()['Cookie']` = `"first=1; q=\"in quotes\"; last=2"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"first=1; q=\"in quotes\"; last=2"`<br>`$_COOKIE` = `{"first":"1","q":"\"in quotes\"","last":"2"}`<br>`getallheaders()['Cookie']` = `"first=1; q=\"in quotes\"; last=2"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"first=1; q=\"in quotes\"; last=2"`<br>`$_COOKIE` = `{"first":"1","q":"\"in quotes\"","last":"2"}`<br>`getallheaders()['Cookie']` = `"first=1; q=\"in quotes\"; last=2"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `$_COOKIE` = `[]`<br>`payload header['Cookie']` = `["first=1; q=\"in quotes\"; last=2"]`<br>`payload cookies` = `{"last":["2"],"first":["1"],"q":["in quotes"]}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `$_COOKIE` = `[]`<br>`payload header['Cookie']` = `["first=1; q=\"in quotes\"; last=2"]`<br>`payload cookies` = `{"q":["in quotes"],"last":["2"],"first":["1"]}` |

### Results for `encoded`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"percent=a%20b; plus=a+b; encoded-plus=a%2Bb; semicolon=a%3Bb"`<br>`$_COOKIE` = `{"percent":"a b","plus":"a+b","encoded-plus":"a+b","semicolon":"a;b"}`<br>`getallheaders()['Cookie']` = `"percent=a%20b; plus=a+b; encoded-plus=a%2Bb; semicolon=a%3Bb"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"percent=a%20b; plus=a+b; encoded-plus=a%2Bb; semicolon=a%3Bb"`<br>`$_COOKIE` = `{"percent":"a b","plus":"a+b","encoded-plus":"a+b","semicolon":"a;b"}`<br>`getallheaders()['Cookie']` = `"percent=a%20b; plus=a+b; encoded-plus=a%2Bb; semicolon=a%3Bb"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"percent=a%20b; plus=a+b; encoded-plus=a%2Bb; semicolon=a%3Bb"`<br>`$_COOKIE` = `{"percent":"a b","plus":"a+b","encoded-plus":"a+b","semicolon":"a;b"}`<br>`getallheaders()['Cookie']` = `"percent=a%20b; plus=a+b; encoded-plus=a%2Bb; semicolon=a%3Bb"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"percent=a%20b; plus=a+b; encoded-plus=a%2Bb; semicolon=a%3Bb"`<br>`$_COOKIE` = `{"percent":"a b","plus":"a+b","encoded-plus":"a+b","semicolon":"a;b"}`<br>`getallheaders()['Cookie']` = `"percent=a%20b; plus=a+b; encoded-plus=a%2Bb; semicolon=a%3Bb"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"percent=a%20b; plus=a+b; encoded-plus=a%2Bb; semicolon=a%3Bb"`<br>`$_COOKIE` = `{"percent":"a b","plus":"a+b","encoded-plus":"a+b","semicolon":"a;b"}`<br>`getallheaders()['Cookie']` = `"percent=a%20b; plus=a+b; encoded-plus=a%2Bb; semicolon=a%3Bb"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"percent=a%20b; plus=a+b; encoded-plus=a%2Bb; semicolon=a%3Bb"`<br>`$_COOKIE` = `{"percent":"a b","plus":"a+b","encoded-plus":"a+b","semicolon":"a;b"}`<br>`getallheaders()['Cookie']` = `"percent=a%20b; plus=a+b; encoded-plus=a%2Bb; semicolon=a%3Bb"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"percent=a%20b; plus=a+b; encoded-plus=a%2Bb; semicolon=a%3Bb"`<br>`$_COOKIE` = `{"percent":"a b","plus":"a+b","encoded-plus":"a+b","semicolon":"a;b"}`<br>`getallheaders()['Cookie']` = `"percent=a%20b; plus=a+b; encoded-plus=a%2Bb; semicolon=a%3Bb"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"percent=a%20b; plus=a+b; encoded-plus=a%2Bb; semicolon=a%3Bb"`<br>`$_COOKIE` = `{"percent":"a b","plus":"a+b","encoded-plus":"a+b","semicolon":"a;b"}`<br>`getallheaders()['Cookie']` = `"percent=a%20b; plus=a+b; encoded-plus=a%2Bb; semicolon=a%3Bb"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"percent=a%20b; plus=a+b; encoded-plus=a%2Bb; semicolon=a%3Bb"`<br>`$_COOKIE` = `{"percent":"a b","plus":"a+b","encoded-plus":"a+b","semicolon":"a;b"}`<br>`getallheaders()['Cookie']` = `"percent=a%20b; plus=a+b; encoded-plus=a%2Bb; semicolon=a%3Bb"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"percent=a%20b; plus=a+b; encoded-plus=a%2Bb; semicolon=a%3Bb"`<br>`$_COOKIE` = `{"percent":"a b","plus":"a+b","encoded-plus":"a+b","semicolon":"a;b"}`<br>`getallheaders()['Cookie']` = `"percent=a%20b; plus=a+b; encoded-plus=a%2Bb; semicolon=a%3Bb"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"percent=a%20b; plus=a+b; encoded-plus=a%2Bb; semicolon=a%3Bb"`<br>`$_COOKIE` = `{"percent":"a b","plus":"a+b","encoded-plus":"a+b","semicolon":"a;b"}`<br>`getallheaders()['Cookie']` = `"percent=a%20b; plus=a+b; encoded-plus=a%2Bb; semicolon=a%3Bb"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"percent=a%20b; plus=a+b; encoded-plus=a%2Bb; semicolon=a%3Bb"`<br>`$_COOKIE` = `{"percent":"a b","plus":"a+b","encoded-plus":"a+b","semicolon":"a;b"}`<br>`getallheaders()['Cookie']` = `"percent=a%20b; plus=a+b; encoded-plus=a%2Bb; semicolon=a%3Bb"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `$_COOKIE` = `[]`<br>`payload header['Cookie']` = `["percent=a%20b; plus=a+b; encoded-plus=a%2Bb; semicolon=a%3Bb"]`<br>`payload cookies` = `{"semicolon":["a;b"],"percent":["a b"],"plus":["a b"],"encoded-plus":["a+b"]}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `$_COOKIE` = `[]`<br>`payload header['Cookie']` = `["percent=a%20b; plus=a+b; encoded-plus=a%2Bb; semicolon=a%3Bb"]`<br>`payload cookies` = `{"encoded-plus":["a+b"],"semicolon":["a;b"],"percent":["a b"],"plus":["a b"]}` |

### Results for `no-space`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1;b=2;c=3"`<br>`$_COOKIE` = `{"a":"1","b":"2","c":"3"}`<br>`getallheaders()['Cookie']` = `"a=1;b=2;c=3"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1;b=2;c=3"`<br>`$_COOKIE` = `{"a":"1","b":"2","c":"3"}`<br>`getallheaders()['Cookie']` = `"a=1;b=2;c=3"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1;b=2;c=3"`<br>`$_COOKIE` = `{"a":"1","b":"2","c":"3"}`<br>`getallheaders()['Cookie']` = `"a=1;b=2;c=3"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1;b=2;c=3"`<br>`$_COOKIE` = `{"a":"1","b":"2","c":"3"}`<br>`getallheaders()['Cookie']` = `"a=1;b=2;c=3"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1;b=2;c=3"`<br>`$_COOKIE` = `{"a":"1","b":"2","c":"3"}`<br>`getallheaders()['Cookie']` = `"a=1;b=2;c=3"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1;b=2;c=3"`<br>`$_COOKIE` = `{"a":"1","b":"2","c":"3"}`<br>`getallheaders()['Cookie']` = `"a=1;b=2;c=3"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1;b=2;c=3"`<br>`$_COOKIE` = `{"a":"1","b":"2","c":"3"}`<br>`getallheaders()['Cookie']` = `"a=1;b=2;c=3"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1;b=2;c=3"`<br>`$_COOKIE` = `{"a":"1","b":"2","c":"3"}`<br>`getallheaders()['Cookie']` = `"a=1;b=2;c=3"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1;b=2;c=3"`<br>`$_COOKIE` = `{"a":"1","b":"2","c":"3"}`<br>`getallheaders()['Cookie']` = `"a=1;b=2;c=3"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1;b=2;c=3"`<br>`$_COOKIE` = `{"a":"1","b":"2","c":"3"}`<br>`getallheaders()['Cookie']` = `"a=1;b=2;c=3"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1;b=2;c=3"`<br>`$_COOKIE` = `{"a":"1","b":"2","c":"3"}`<br>`getallheaders()['Cookie']` = `"a=1;b=2;c=3"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1;b=2;c=3"`<br>`$_COOKIE` = `{"a":"1","b":"2","c":"3"}`<br>`getallheaders()['Cookie']` = `"a=1;b=2;c=3"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `$_COOKIE` = `[]`<br>`payload header['Cookie']` = `["a=1;b=2;c=3"]`<br>`payload cookies` = `{"a":["1"],"b":["2"],"c":["3"]}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `$_COOKIE` = `[]`<br>`payload header['Cookie']` = `["a=1;b=2;c=3"]`<br>`payload cookies` = `{"c":["3"],"a":["1"],"b":["2"]}` |

### Results for `extra-space`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1;  b=2 ; c=3"`<br>`$_COOKIE` = `{"a":"1","b":"2 ","c":"3"}`<br>`getallheaders()['Cookie']` = `"a=1;  b=2 ; c=3"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1;  b=2 ; c=3"`<br>`$_COOKIE` = `{"a":"1","b":"2 ","c":"3"}`<br>`getallheaders()['Cookie']` = `"a=1;  b=2 ; c=3"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1;  b=2 ; c=3"`<br>`$_COOKIE` = `{"a":"1","b":"2 ","c":"3"}`<br>`getallheaders()['Cookie']` = `"a=1;  b=2 ; c=3"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1;  b=2 ; c=3"`<br>`$_COOKIE` = `{"a":"1","b":"2 ","c":"3"}`<br>`getallheaders()['Cookie']` = `"a=1;  b=2 ; c=3"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1;  b=2 ; c=3"`<br>`$_COOKIE` = `{"a":"1","b":"2 ","c":"3"}`<br>`getallheaders()['Cookie']` = `"a=1;  b=2 ; c=3"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1;  b=2 ; c=3"`<br>`$_COOKIE` = `{"a":"1","b":"2 ","c":"3"}`<br>`getallheaders()['Cookie']` = `"a=1;  b=2 ; c=3"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1;  b=2 ; c=3"`<br>`$_COOKIE` = `{"a":"1","b":"2 ","c":"3"}`<br>`getallheaders()['Cookie']` = `"a=1;  b=2 ; c=3"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1;  b=2 ; c=3"`<br>`$_COOKIE` = `{"a":"1","b":"2 ","c":"3"}`<br>`getallheaders()['Cookie']` = `"a=1;  b=2 ; c=3"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1;  b=2 ; c=3"`<br>`$_COOKIE` = `{"a":"1","b":"2 ","c":"3"}`<br>`getallheaders()['Cookie']` = `"a=1;  b=2 ; c=3"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1;  b=2 ; c=3"`<br>`$_COOKIE` = `{"a":"1","b":"2 ","c":"3"}`<br>`getallheaders()['Cookie']` = `"a=1;  b=2 ; c=3"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1;  b=2 ; c=3"`<br>`$_COOKIE` = `{"a":"1","b":"2 ","c":"3"}`<br>`getallheaders()['Cookie']` = `"a=1;  b=2 ; c=3"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1;  b=2 ; c=3"`<br>`$_COOKIE` = `{"a":"1","b":"2 ","c":"3"}`<br>`getallheaders()['Cookie']` = `"a=1;  b=2 ; c=3"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `$_COOKIE` = `[]`<br>`payload header['Cookie']` = `["a=1;  b=2 ; c=3"]`<br>`payload cookies` = `{"b":["2"],"c":["3"],"a":["1"]}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `$_COOKIE` = `[]`<br>`payload header['Cookie']` = `["a=1;  b=2 ; c=3"]`<br>`payload cookies` = `{"b":["2"],"c":["3"],"a":["1"]}` |

### Results for `space-around-equals`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a = 1; b= 2; c =3"`<br>`$_COOKIE` = `{"a_":" 1","b":" 2","c_":"3"}`<br>`getallheaders()['Cookie']` = `"a = 1; b= 2; c =3"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a = 1; b= 2; c =3"`<br>`$_COOKIE` = `{"a_":" 1","b":" 2","c_":"3"}`<br>`getallheaders()['Cookie']` = `"a = 1; b= 2; c =3"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a = 1; b= 2; c =3"`<br>`$_COOKIE` = `{"a_":" 1","b":" 2","c_":"3"}`<br>`getallheaders()['Cookie']` = `"a = 1; b= 2; c =3"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a = 1; b= 2; c =3"`<br>`$_COOKIE` = `{"a_":" 1","b":" 2","c_":"3"}`<br>`getallheaders()['Cookie']` = `"a = 1; b= 2; c =3"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a = 1; b= 2; c =3"`<br>`$_COOKIE` = `{"a_":" 1","b":" 2","c_":"3"}`<br>`getallheaders()['Cookie']` = `"a = 1; b= 2; c =3"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a = 1; b= 2; c =3"`<br>`$_COOKIE` = `{"a_":" 1","b":" 2","c_":"3"}`<br>`getallheaders()['Cookie']` = `"a = 1; b= 2; c =3"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a = 1; b= 2; c =3"`<br>`$_COOKIE` = `{"a_":" 1","b":" 2","c_":"3"}`<br>`getallheaders()['Cookie']` = `"a = 1; b= 2; c =3"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a = 1; b= 2; c =3"`<br>`$_COOKIE` = `{"a_":" 1","b":" 2","c_":"3"}`<br>`getallheaders()['Cookie']` = `"a = 1; b= 2; c =3"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a = 1; b= 2; c =3"`<br>`$_COOKIE` = `{"a_":" 1","b":" 2","c_":"3"}`<br>`getallheaders()['Cookie']` = `"a = 1; b= 2; c =3"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a = 1; b= 2; c =3"`<br>`$_COOKIE` = `{"a_":" 1","b":" 2","c_":"3"}`<br>`getallheaders()['Cookie']` = `"a = 1; b= 2; c =3"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a = 1; b= 2; c =3"`<br>`$_COOKIE` = `{"a_":" 1","b":" 2","c_":"3"}`<br>`getallheaders()['Cookie']` = `"a = 1; b= 2; c =3"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a = 1; b= 2; c =3"`<br>`$_COOKIE` = `{"a_":" 1","b":" 2","c_":"3"}`<br>`getallheaders()['Cookie']` = `"a = 1; b= 2; c =3"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `$_COOKIE` = `[]`<br>`payload header['Cookie']` = `["a = 1; b= 2; c =3"]`<br>`payload cookies` = `{"b":[" 2"],"c":["3"],"a":[" 1"]}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `$_COOKIE` = `[]`<br>`payload header['Cookie']` = `["a = 1; b= 2; c =3"]`<br>`payload cookies` = `{"a":[" 1"],"b":[" 2"],"c":["3"]}` |

### Results for `comma`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1, b=2"`<br>`$_COOKIE` = `{"a":"1, b=2"}`<br>`getallheaders()['Cookie']` = `"a=1, b=2"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1, b=2"`<br>`$_COOKIE` = `{"a":"1, b=2"}`<br>`getallheaders()['Cookie']` = `"a=1, b=2"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1, b=2"`<br>`$_COOKIE` = `{"a":"1, b=2"}`<br>`getallheaders()['Cookie']` = `"a=1, b=2"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1, b=2"`<br>`$_COOKIE` = `{"a":"1, b=2"}`<br>`getallheaders()['Cookie']` = `"a=1, b=2"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1, b=2"`<br>`$_COOKIE` = `{"a":"1, b=2"}`<br>`getallheaders()['Cookie']` = `"a=1, b=2"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1, b=2"`<br>`$_COOKIE` = `{"a":"1, b=2"}`<br>`getallheaders()['Cookie']` = `"a=1, b=2"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1, b=2"`<br>`$_COOKIE` = `{"a":"1, b=2"}`<br>`getallheaders()['Cookie']` = `"a=1, b=2"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1, b=2"`<br>`$_COOKIE` = `{"a":"1, b=2"}`<br>`getallheaders()['Cookie']` = `"a=1, b=2"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1, b=2"`<br>`$_COOKIE` = `{"a":"1, b=2"}`<br>`getallheaders()['Cookie']` = `"a=1, b=2"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1, b=2"`<br>`$_COOKIE` = `{"a":"1, b=2"}`<br>`getallheaders()['Cookie']` = `"a=1, b=2"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1, b=2"`<br>`$_COOKIE` = `{"a":"1, b=2"}`<br>`getallheaders()['Cookie']` = `"a=1, b=2"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1, b=2"`<br>`$_COOKIE` = `{"a":"1, b=2"}`<br>`getallheaders()['Cookie']` = `"a=1, b=2"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `$_COOKIE` = `[]`<br>`payload header['Cookie']` = `["a=1, b=2"]`<br>`payload cookies` = `{"a":["1, b=2"]}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `$_COOKIE` = `[]`<br>`payload header['Cookie']` = `["a=1, b=2"]`<br>`payload cookies` = `{"a":["1, b=2"]}` |

### Results for `two-headers`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1; b=2, c=3; d=4"`<br>`$_COOKIE` = `{"a":"1","b":"2, c=3","d":"4"}`<br>`getallheaders()['Cookie']` = `"a=1; b=2, c=3; d=4"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1; b=2, c=3; d=4"`<br>`$_COOKIE` = `{"a":"1","b":"2, c=3","d":"4"}`<br>`getallheaders()['Cookie']` = `"a=1; b=2, c=3; d=4"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1; b=2, c=3; d=4"`<br>`$_COOKIE` = `{"a":"1","b":"2, c=3","d":"4"}`<br>`getallheaders()['Cookie']` = `"a=1; b=2, c=3; d=4"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1; b=2, c=3; d=4"`<br>`$_COOKIE` = `{"a":"1","b":"2, c=3","d":"4"}`<br>`getallheaders()['Cookie']` = `"a=1; b=2, c=3; d=4"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1; b=2, c=3; d=4"`<br>`$_COOKIE` = `{"a":"1","b":"2","c":"3","d":"4"}`<br>`getallheaders()['Cookie']` = `"a=1; b=2, c=3; d=4"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1; b=2, c=3; d=4"`<br>`$_COOKIE` = `{"a":"1","b":"2","c":"3","d":"4"}`<br>`getallheaders()['Cookie']` = `"a=1; b=2, c=3; d=4"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1; b=2, c=3; d=4"`<br>`$_COOKIE` = `{"a":"1","b":"2","c":"3","d":"4"}`<br>`getallheaders()['Cookie']` = `"a=1; b=2, c=3; d=4"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1; b=2, c=3; d=4"`<br>`$_COOKIE` = `{"a":"1","b":"2","c":"3","d":"4"}`<br>`getallheaders()['Cookie']` = `"a=1; b=2, c=3; d=4"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1; b=2; c=3; d=4"`<br>`$_COOKIE` = `{"a":"1","b":"2","c":"3","d":"4"}`<br>`getallheaders()['Cookie']` = `"a=1; b=2; c=3; d=4"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1; b=2; c=3; d=4"`<br>`$_COOKIE` = `{"a":"1","b":"2","c":"3","d":"4"}`<br>`getallheaders()['Cookie']` = `"a=1; b=2; c=3; d=4"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1; b=2, c=3; d=4"`<br>`$_COOKIE` = `{"a":"1","b":"2, c=3","d":"4"}`<br>`getallheaders()['Cookie']` = `"a=1; b=2, c=3; d=4"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_COOKIE']` = `"a=1; b=2, c=3; d=4"`<br>`$_COOKIE` = `{"a":"1","b":"2, c=3","d":"4"}`<br>`getallheaders()['Cookie']` = `"a=1; b=2, c=3; d=4"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `$_COOKIE` = `[]`<br>`payload header['Cookie']` = `["a=1; b=2","c=3; d=4"]`<br>`payload cookies` = `{"b":["2"],"c":["3"],"d":["4"],"a":["1"]}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `$_COOKIE` = `[]`<br>`payload header['Cookie']` = `["a=1; b=2","c=3; d=4"]`<br>`payload cookies` = `{"a":["1"],"b":["2"],"c":["3"],"d":["4"]}` |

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
| `frankenphp-worker-8.5` | 88, 89, 90, 91, 92, 93, 94, 95, 96, 97, 98, 99, 100, 101, 102 | nothing |
| `frankenphp-worker-8.6` | 88, 89, 90, 91, 92, 93, 94, 95, 96, 97, 98, 99, 100, 101, 102 | nothing |
| `nginx-fpm-8.5` | no worker script | `getallheaders()['Content-Length']` = `""`<br>`getallheaders()['Content-Type']` = `""` |
| `nginx-fpm-8.6` | no worker script | `getallheaders()['Content-Length']` = `""`<br>`getallheaders()['Content-Type']` = `""` |
| `php-builtin-8.5` | no worker script | nothing |
| `php-builtin-8.6` | no worker script | nothing |
| `roadrunner-8.5` | 100, 101, 102, 103, 104, 105, 106, 107, 108, 109, 110, 111, 112, 113, 114 | nothing |
| `roadrunner-8.6` | 100, 101, 102, 103, 104, 105, 106, 107, 108, 109, 110, 111, 112, 113, 114 | nothing |

<!-- /results -->

## What the results show

The built-in server, nginx with PHP-FPM, both Apache setups and both FrankenPHP modes are called the six servers
below. PHP 8.5 and PHP 8.6 gave the same results on every server. Every response was `200 OK`.

**One `Cookie` line arrives as sent.** For the 13 requests with one `Cookie` line, `$_SERVER['HTTP_COOKIE']` and
`getallheaders()` held the value as sent on the six servers. RoadRunner's payload held it as sent, as a list of
one value.

**What `$_COOKIE` holds, on the six servers.** The six servers gave the same `$_COOKIE` as each other for those
13 requests.

- Names are rewritten as parameter names are. `a.b` arrived as `a_b`, `c d` as `c_d` and `g[h` as `g_h`. `e[f]`
  arrived as an array `e` with the key `f`.
- A name sent twice kept its first value. `r=one; r=two` arrived as `one`.
- A pair with no equals sign arrived with an empty string as its value. The pair with an empty name did not
  arrive. An empty value arrived as an empty string.
- A value kept an equals sign, so `eq=a=b` arrived as `a=b`. A value kept its double quotes.
- A value was percent-decoded. `%20` arrived as a space, `%2B` as a plus sign and `%3B` as a semicolon. A plus
  sign arrived as a plus sign.
- Cookies with no space after the semicolon arrived as separate cookies. Spaces after a semicolon were dropped.
  A space before a semicolon stayed at the end of the value, so `b=2 ;` arrived as `2` followed by a space.
- A space before the equals sign became an underscore at the end of the name, so `a = 1` arrived under `a_`. A
  space after the equals sign stayed at the start of the value.
- A comma did not separate cookies. `a=1, b=2` arrived as one cookie `a` with the value `1, b=2`.

**Two `Cookie` lines.** The request sent `a=1; b=2` and `c=3; d=4`. The six servers gave three results.

| Server | The header as PHP reported it | `$_COOKIE` |
| --- | --- | --- |
| PHP's built-in server, Apache with mod_php, Apache with PHP-FPM | `a=1; b=2, c=3; d=4` | `a`, `b` and `d`, where `b` is `2, c=3` |
| FrankenPHP, both modes | `a=1; b=2, c=3; d=4` | `a`, `b`, `c` and `d`, each with its own value |
| nginx with PHP-FPM | `a=1; b=2; c=3; d=4` | `a`, `b`, `c` and `d`, each with its own value |

On the first three, the two lines were joined with a comma and a space, and the cookie `c` did not arrive in
`$_COOKIE`. FrankenPHP reported the same joined header and still gave all four cookies. nginx joined the lines
with a semicolon and a space. RoadRunner's payload held the two lines as a list of two values.

**RoadRunner's `cookies` field.** It differed from `$_COOKIE` on the six servers in these ways.

- Of the four names in `names`, only `a.b` arrived, under that name.
- A name sent twice kept its last value, `two`.
- The quoted value arrived without its quotes.
- A plus sign arrived as a space.
- The space before a semicolon was dropped, and so was the space before an equals sign. The names arrived as `a`
  and `c`.
- With two `Cookie` lines, all four cookies arrived.

For the other requests it held the names and values that `$_COOKIE` held on the six servers, each value in a
list of one.

**Carried over or added.** The `baseline` request sent no cookie, and no target reported one. On nginx with
PHP-FPM, `getallheaders()` reported `Content-Type` and `Content-Length` with empty values on every request,
since none sent either.

**For the decision.** A single `Cookie` line reaches PHP as sent on all seven servers, in `HTTP_COOKIE`, in
`getallheaders()` and in RoadRunner's payload. Two `Cookie` lines reach PHP as one string on the six servers,
joined with a comma on five of them and with a semicolon on nginx, and as two values under RoadRunner.
`$_COOKIE` is not the header's own content. It renames names, percent-decodes values, and keeps the first of a
repeated name. With two `Cookie` lines it lost one cookie on the built-in server and on both Apache setups.
RoadRunner's `cookies` field differs from both.