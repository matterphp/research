# parse-str

## The question

Does `parse_str()` give exactly what PHP puts in `$_GET` and `$_POST`?

## Why it matters

The design of the `matter/http` component has a way of reading parameters that is defined as what PHP's
superglobals would hold. The plan is to build it on `parse_str()`. The component would hold decoded name and
value pairs, encode each name and value with `rawurlencode()`, join them with `=` and `&`, and pass the string
to `parse_str()`. The answer shows whether that route gives what the superglobals hold.

## Method

`test.php` writes each request below to a TCP socket on every server. Every line shown ends with CRLF, and a
blank line follows the last header. A body, where there is one, follows the blank line. Each line of a multipart
body also ends with CRLF. [test.php](test.php) defines the requests, and the list below is generated from it. A
byte that is not printable ASCII is shown as `\xNN`.

[fields.php](fields.php) holds 16 groups of names. Twelve are the names of the `parameter-names`,
`repeated-parameters` and `array-names` cases. Four are new: `encoding`, `odd-pairs`, `nul-bytes` and
`invalid-utf8`. Each group is sent three ways: in a query string, in a URL-encoded form body and in a multipart
form body.

The probe makes each comparison inside the process that handled the request.

- **`parse_str()` of the input.** The probe passes `$_SERVER['QUERY_STRING']` to `parse_str()` and compares the
  result with `$_GET`. For a URL-encoded body it passes `php://input` and compares the result with `$_POST`.
- **The route.** The probe splits the same string on `&`, drops each empty piece, splits each piece at its first
  `=`, turns each `+` into a space and percent-decodes the name and the value. It keeps the decoded bytes as
  they are and does not decode them as UTF-8. It then encodes each name and value with `rawurlencode()`, joins
  them with `=` and `&`, passes the string to `parse_str()`, and compares the result with the superglobal.
- **The route for a multipart body.** PHP leaves `php://input` empty for a multipart `POST`. The request names
  its group in an `X-Group` header, and the probe starts the route from the pairs that `fields.php` holds for
  that group. Those are the pairs that `test.php` wrote into the body.

A result is reported as `same as $_GET` or `same as $_POST` when it is identical to the superglobal under `===`,
which compares the keys, the values, their types and their order. Otherwise the probe reports the array that
`parse_str()` gave. The probe also reports the superglobal. The tables print each value as JSON, so the
backslash of `\xNN` is doubled.

RoadRunner fills no superglobal. For a query string the probe reports the arrays that `parse_str()` and the
route gave for the `raw_query` field of the payload. For a form body under RoadRunner the probe compares
nothing.

<!-- requests -->

### `baseline`

A well-formed request, sent first. The PHP version and SAPI in the servers table are read from its report.

```http
GET /parse-str/probe.php HTTP/1.1
Host: research.test
X-Baseline: 1
Connection: close

```

### `query-names`

The five names of the `parameter-names` case: a dot, a space, a leading space, an opening bracket that is never closed, and a dot inside brackets. In a query string, with each name percent-encoded as `rawurlencode()` encodes it.

```http
GET /parse-str/probe.php?a.b=dot&c%20d=space&%20e=leading-space&f%5Bg=open-bracket&h%5Bi.j%5D=dot-in-brackets HTTP/1.1
Host: research.test
Connection: close

```

### `form-names`

The `names` group in a URL-encoded form body, encoded as in the query string.

```http
POST /parse-str/probe.php HTTP/1.1
Host: research.test
X-Group: names
Content-Type: application/x-www-form-urlencoded
Content-Length: 84
Connection: close

a.b=dot&c%20d=space&%20e=leading-space&f%5Bg=open-bracket&h%5Bi.j%5D=dot-in-brackets
```

### `multipart-names`

The `names` group in a multipart form body, each name and value as the bytes it holds.

```http
POST /parse-str/probe.php HTTP/1.1
Host: research.test
X-Group: names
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

### `query-collision`

The four names of the `parameter-names` case that PHP gives one key. In a query string, with each name percent-encoded as `rawurlencode()` encodes it.

```http
GET /parse-str/probe.php?m.n=dot&m_n=underscore&m%20n=space&m%5Bn=open-bracket HTTP/1.1
Host: research.test
Connection: close

```

### `form-collision`

The `collision` group in a URL-encoded form body, encoded as in the query string.

```http
POST /parse-str/probe.php HTTP/1.1
Host: research.test
X-Group: collision
Content-Type: application/x-www-form-urlencoded
Content-Length: 53
Connection: close

m.n=dot&m_n=underscore&m%20n=space&m%5Bn=open-bracket
```

### `multipart-collision`

The `collision` group in a multipart form body, each name and value as the bytes it holds.

```http
POST /parse-str/probe.php HTTP/1.1
Host: research.test
X-Group: collision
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

### `query-repeated`

The repeated names of the `repeated-parameters` case: a plain name, a name that ends in `[]` and a name with a key, each sent twice. In a query string, with each name percent-encoded as `rawurlencode()` encodes it.

```http
GET /parse-str/probe.php?r=one&r=two&s%5B%5D=one&s%5B%5D=two&t%5Bk%5D=one&t%5Bk%5D=two HTTP/1.1
Host: research.test
Connection: close

```

### `form-repeated`

The `repeated` group in a URL-encoded form body, encoded as in the query string.

```http
POST /parse-str/probe.php HTTP/1.1
Host: research.test
X-Group: repeated
Content-Type: application/x-www-form-urlencoded
Content-Length: 61
Connection: close

r=one&r=two&s%5B%5D=one&s%5B%5D=two&t%5Bk%5D=one&t%5Bk%5D=two
```

### `multipart-repeated`

The `repeated` group in a multipart form body, each name and value as the bytes it holds.

```http
POST /parse-str/probe.php HTTP/1.1
Host: research.test
X-Group: repeated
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

### `query-mixed`

The mixed names of the `repeated-parameters` case: a plain name then the same name with `[]`, and the reverse. In a query string, with each name percent-encoded as `rawurlencode()` encodes it.

```http
GET /parse-str/probe.php?u=one&u%5B%5D=two&v%5B%5D=one&v=two HTTP/1.1
Host: research.test
Connection: close

```

### `form-mixed`

The `mixed` group in a URL-encoded form body, encoded as in the query string.

```http
POST /parse-str/probe.php HTTP/1.1
Host: research.test
X-Group: mixed
Content-Type: application/x-www-form-urlencoded
Content-Length: 35
Connection: close

u=one&u%5B%5D=two&v%5B%5D=one&v=two
```

### `multipart-mixed`

The `mixed` group in a multipart form body, each name and value as the bytes it holds.

```http
POST /parse-str/probe.php HTTP/1.1
Host: research.test
X-Group: mixed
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

### `query-lists`

The `lists` names of the `array-names` case. In a query string, with each name percent-encoded as `rawurlencode()` encodes it.

```http
GET /parse-str/probe.php?s%5B%5D=one&s%5B%5D=two&r=one&r=two&r=three&l%5B%5D=one&l%5B%5D=two&l%5B%5D=three HTTP/1.1
Host: research.test
Connection: close

```

### `form-lists`

The `lists` group in a URL-encoded form body, encoded as in the query string.

```http
POST /parse-str/probe.php HTTP/1.1
Host: research.test
X-Group: lists
Content-Type: application/x-www-form-urlencoded
Content-Length: 81
Connection: close

s%5B%5D=one&s%5B%5D=two&r=one&r=two&r=three&l%5B%5D=one&l%5B%5D=two&l%5B%5D=three
```

### `multipart-lists`

The `lists` group in a multipart form body, each name and value as the bytes it holds.

```http
POST /parse-str/probe.php HTTP/1.1
Host: research.test
X-Group: lists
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

The `nested` names of the `array-names` case. In a query string, with each name percent-encoded as `rawurlencode()` encodes it.

```http
GET /parse-str/probe.php?a%5Bb%5D%5Bc%5D=two-deep&d%5Be%5D%5Bf%5D%5Bg%5D%5Bh%5D=four-deep HTTP/1.1
Host: research.test
Connection: close

```

### `form-nested`

The `nested` group in a URL-encoded form body, encoded as in the query string.

```http
POST /parse-str/probe.php HTTP/1.1
Host: research.test
X-Group: nested
Content-Type: application/x-www-form-urlencoded
Content-Length: 64
Connection: close

a%5Bb%5D%5Bc%5D=two-deep&d%5Be%5D%5Bf%5D%5Bg%5D%5Bh%5D=four-deep
```

### `multipart-nested`

The `nested` group in a multipart form body, each name and value as the bytes it holds.

```http
POST /parse-str/probe.php HTTP/1.1
Host: research.test
X-Group: nested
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

The `indexes` names of the `array-names` case. In a query string, with each name percent-encoded as `rawurlencode()` encodes it.

```http
GET /parse-str/probe.php?i%5B0%5D=zero&i%5B5%5D=five HTTP/1.1
Host: research.test
Connection: close

```

### `form-indexes`

The `indexes` group in a URL-encoded form body, encoded as in the query string.

```http
POST /parse-str/probe.php HTTP/1.1
Host: research.test
X-Group: indexes
Content-Type: application/x-www-form-urlencoded
Content-Length: 27
Connection: close

i%5B0%5D=zero&i%5B5%5D=five
```

### `multipart-indexes`

The `indexes` group in a multipart form body, each name and value as the bytes it holds.

```http
POST /parse-str/probe.php HTTP/1.1
Host: research.test
X-Group: indexes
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

The `index-then-empty` names of the `array-names` case. In a query string, with each name percent-encoded as `rawurlencode()` encodes it.

```http
GET /parse-str/probe.php?j%5B5%5D=five&j%5B%5D=next HTTP/1.1
Host: research.test
Connection: close

```

### `form-index-then-empty`

The `index-then-empty` group in a URL-encoded form body, encoded as in the query string.

```http
POST /parse-str/probe.php HTTP/1.1
Host: research.test
X-Group: index-then-empty
Content-Type: application/x-www-form-urlencoded
Content-Length: 26
Connection: close

j%5B5%5D=five&j%5B%5D=next
```

### `multipart-index-then-empty`

The `index-then-empty` group in a multipart form body, each name and value as the bytes it holds.

```http
POST /parse-str/probe.php HTTP/1.1
Host: research.test
X-Group: index-then-empty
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

The `keyed-lists` names of the `array-names` case. In a query string, with each name percent-encoded as `rawurlencode()` encodes it.

```http
GET /parse-str/probe.php?k%5B%5D%5Bb%5D=one&k%5B%5D%5Bb%5D=two HTTP/1.1
Host: research.test
Connection: close

```

### `form-keyed-lists`

The `keyed-lists` group in a URL-encoded form body, encoded as in the query string.

```http
POST /parse-str/probe.php HTTP/1.1
Host: research.test
X-Group: keyed-lists
Content-Type: application/x-www-form-urlencoded
Content-Length: 37
Connection: close

k%5B%5D%5Bb%5D=one&k%5B%5D%5Bb%5D=two
```

### `multipart-keyed-lists`

The `keyed-lists` group in a multipart form body, each name and value as the bytes it holds.

```http
POST /parse-str/probe.php HTTP/1.1
Host: research.test
X-Group: keyed-lists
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

The `value-then-array` names of the `array-names` case. In a query string, with each name percent-encoded as `rawurlencode()` encodes it.

```http
GET /parse-str/probe.php?w=one&w%5Bb%5D=two HTTP/1.1
Host: research.test
Connection: close

```

### `form-value-then-array`

The `value-then-array` group in a URL-encoded form body, encoded as in the query string.

```http
POST /parse-str/probe.php HTTP/1.1
Host: research.test
X-Group: value-then-array
Content-Type: application/x-www-form-urlencoded
Content-Length: 18
Connection: close

w=one&w%5Bb%5D=two
```

### `multipart-value-then-array`

The `value-then-array` group in a multipart form body, each name and value as the bytes it holds.

```http
POST /parse-str/probe.php HTTP/1.1
Host: research.test
X-Group: value-then-array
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

The `array-then-value` names of the `array-names` case. In a query string, with each name percent-encoded as `rawurlencode()` encodes it.

```http
GET /parse-str/probe.php?x%5Bb%5D=one&x=two HTTP/1.1
Host: research.test
Connection: close

```

### `form-array-then-value`

The `array-then-value` group in a URL-encoded form body, encoded as in the query string.

```http
POST /parse-str/probe.php HTTP/1.1
Host: research.test
X-Group: array-then-value
Content-Type: application/x-www-form-urlencoded
Content-Length: 18
Connection: close

x%5Bb%5D=one&x=two
```

### `multipart-array-then-value`

The `array-then-value` group in a multipart form body, each name and value as the bytes it holds.

```http
POST /parse-str/probe.php HTTP/1.1
Host: research.test
X-Group: array-then-value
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

The `malformed` names of the `array-names` case. In a query string, with each name percent-encoded as `rawurlencode()` encodes it.

```http
GET /parse-str/probe.php?m%5Dn%5B=one&%5Bo%5D=two&p%5Bq%5Dr=three&y%5B%5Bz%5D%5D=four HTTP/1.1
Host: research.test
Connection: close

```

### `form-malformed`

The `malformed` group in a URL-encoded form body, encoded as in the query string.

```http
POST /parse-str/probe.php HTTP/1.1
Host: research.test
X-Group: malformed
Content-Type: application/x-www-form-urlencoded
Content-Length: 60
Connection: close

m%5Dn%5B=one&%5Bo%5D=two&p%5Bq%5Dr=three&y%5B%5Bz%5D%5D=four
```

### `multipart-malformed`

The `malformed` group in a multipart form body, each name and value as the bytes it holds.

```http
POST /parse-str/probe.php HTTP/1.1
Host: research.test
X-Group: malformed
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

### `query-encoding`

Values and names that hold a space, a plus sign, an ampersand, an equals sign and a percent sign. The raw string sends a space as `+` and as `%20`, sends the others percent-encoded, sends an equals sign as itself inside a value, and has two percent signs that no hex digits follow. In a query string, as the raw string of the group.

```http
GET /parse-str/probe.php?plus=a+b&space=a%20b&encoded-plus=a%2Bb&ampersand=a%26b&equals=a%3Db&bare-equals=a=b&percent=a%2520b&cut-short=100%&not-hex=%zz&g+h=plus-in-name&i%2Bj=encoded-plus-in-name&k%26l=ampersand-in-name&o%3Dp=equals-in-name HTTP/1.1
Host: research.test
Connection: close

```

### `form-encoding`

The `encoding` group in a URL-encoded form body, encoded as in the query string.

```http
POST /parse-str/probe.php HTTP/1.1
Host: research.test
X-Group: encoding
Content-Type: application/x-www-form-urlencoded
Content-Length: 216
Connection: close

plus=a+b&space=a%20b&encoded-plus=a%2Bb&ampersand=a%26b&equals=a%3Db&bare-equals=a=b&percent=a%2520b&cut-short=100%&not-hex=%zz&g+h=plus-in-name&i%2Bj=encoded-plus-in-name&k%26l=ampersand-in-name&o%3Dp=equals-in-name
```

### `multipart-encoding`

The `encoding` group in a multipart form body, each name and value as the bytes it holds.

```http
POST /parse-str/probe.php HTTP/1.1
Host: research.test
X-Group: encoding
Content-Type: multipart/form-data; boundary=research
Content-Length: 930
Connection: close

--research
Content-Disposition: form-data; name="plus"

a b
--research
Content-Disposition: form-data; name="space"

a b
--research
Content-Disposition: form-data; name="encoded-plus"

a+b
--research
Content-Disposition: form-data; name="ampersand"

a&b
--research
Content-Disposition: form-data; name="equals"

a=b
--research
Content-Disposition: form-data; name="bare-equals"

a=b
--research
Content-Disposition: form-data; name="percent"

a%20b
--research
Content-Disposition: form-data; name="cut-short"

100%
--research
Content-Disposition: form-data; name="not-hex"

%zz
--research
Content-Disposition: form-data; name="g h"

plus-in-name
--research
Content-Disposition: form-data; name="i+j"

encoded-plus-in-name
--research
Content-Disposition: form-data; name="k&l"

ampersand-in-name
--research
Content-Disposition: form-data; name="o=p"

equals-in-name
--research--
```

### `query-odd-pairs`

A pair with no equals sign, a pair with an empty name, a pair with an empty value, and a last pair. The raw string also has two ampersands together and an ampersand at the end. In a query string, as the raw string of the group.

```http
GET /parse-str/probe.php?bare&=nameless&empty=&&last=one& HTTP/1.1
Host: research.test
Connection: close

```

### `form-odd-pairs`

The `odd-pairs` group in a URL-encoded form body, encoded as in the query string.

```http
POST /parse-str/probe.php HTTP/1.1
Host: research.test
X-Group: odd-pairs
Content-Type: application/x-www-form-urlencoded
Content-Length: 32
Connection: close

bare&=nameless&empty=&&last=one&
```

### `multipart-odd-pairs`

The `odd-pairs` group in a multipart form body, each name and value as the bytes it holds.

```http
POST /parse-str/probe.php HTTP/1.1
Host: research.test
X-Group: odd-pairs
Content-Type: multipart/form-data; boundary=research
Content-Length: 266
Connection: close

--research
Content-Disposition: form-data; name="bare"


--research
Content-Disposition: form-data; name=""

nameless
--research
Content-Disposition: form-data; name="empty"


--research
Content-Disposition: form-data; name="last"

one
--research--
```

### `query-nul-bytes`

A NUL byte inside a name and inside a value. In a query string, as the raw string of the group.

```http
GET /parse-str/probe.php?nu%00l=in-name&value=in%00value HTTP/1.1
Host: research.test
Connection: close

```

### `form-nul-bytes`

The `nul-bytes` group in a URL-encoded form body, encoded as in the query string.

```http
POST /parse-str/probe.php HTTP/1.1
Host: research.test
X-Group: nul-bytes
Content-Type: application/x-www-form-urlencoded
Content-Length: 31
Connection: close

nu%00l=in-name&value=in%00value
```

### `multipart-nul-bytes`

The `nul-bytes` group in a multipart form body, each name and value as the bytes it holds.

```http
POST /parse-str/probe.php HTTP/1.1
Host: research.test
X-Group: nul-bytes
Content-Type: multipart/form-data; boundary=research
Content-Length: 152
Connection: close

--research
Content-Disposition: form-data; name="nu\x00l"

in-name
--research
Content-Disposition: form-data; name="value"

in\x00value
--research--
```

### `query-invalid-utf8`

Bytes that are not valid UTF-8: `FF` at the start of a name, `FF` inside a value, and `C3 28` as a value. In a query string, as the raw string of the group.

```http
GET /parse-str/probe.php?%FFname=in-name&value=in%FFvalue&pair=%C3%28 HTTP/1.1
Host: research.test
Connection: close

```

### `form-invalid-utf8`

The `invalid-utf8` group in a URL-encoded form body, encoded as in the query string.

```http
POST /parse-str/probe.php HTTP/1.1
Host: research.test
X-Group: invalid-utf8
Content-Type: application/x-www-form-urlencoded
Content-Length: 44
Connection: close

%FFname=in-name&value=in%FFvalue&pair=%C3%28
```

### `multipart-invalid-utf8`

The `invalid-utf8` group in a multipart form body, each name and value as the bytes it holds.

```http
POST /parse-str/probe.php HTTP/1.1
Host: research.test
X-Group: invalid-utf8
Content-Type: multipart/form-data; boundary=research
Content-Length: 216
Connection: close

--research
Content-Disposition: form-data; name="\xFFname"

in-name
--research
Content-Disposition: form-data; name="value"

in\xFFvalue
--research
Content-Disposition: form-data; name="pair"

\xC3(
--research--
```

<!-- /requests -->

## Results

<!-- results -->

Run on 2026-12-07 23:08 UTC with `php parse-str/test.php`. Every report is in [results.json](results.json) in full.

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
| `query-names` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `form-names` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `multipart-names` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `query-collision` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `form-collision` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `multipart-collision` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `query-repeated` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `form-repeated` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `multipart-repeated` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `query-mixed` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `form-mixed` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `multipart-mixed` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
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
| `query-encoding` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `form-encoding` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | 400 | 400 |
| `multipart-encoding` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `query-odd-pairs` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `form-odd-pairs` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `multipart-odd-pairs` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `query-nul-bytes` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `form-nul-bytes` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `multipart-nul-bytes` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | 400 | 400 |
| `query-invalid-utf8` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `form-invalid-utf8` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | 500 | 500 |
| `multipart-invalid-utf8` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | 500 | 500 |

### Results for `baseline`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"`<br>`compared` = `"nothing"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"`<br>`compared` = `"nothing"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"`<br>`compared` = `"nothing"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"`<br>`compared` = `"nothing"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"`<br>`compared` = `"nothing"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"`<br>`compared` = `"nothing"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"`<br>`compared` = `"nothing"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"`<br>`compared` = `"nothing"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"`<br>`compared` = `"nothing"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"`<br>`compared` = `"nothing"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"`<br>`compared` = `"nothing"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"`<br>`compared` = `"nothing"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload header['X-Baseline']` = `["1"]`<br>`compared` = `"nothing"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload header['X-Baseline']` = `["1"]`<br>`compared` = `"nothing"` |

### Results for `query-names`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"a.b=dot&c%20d=space&%20e=leading-space&f%5Bg=open-bracket&h%5Bi.j%5D=dot-in-brackets"`<br>`$_GET` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"a.b=dot&c%20d=space&%20e=leading-space&f%5Bg=open-bracket&h%5Bi.j%5D=dot-in-brackets"`<br>`$_GET` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"a.b=dot&c%20d=space&%20e=leading-space&f%5Bg=open-bracket&h%5Bi.j%5D=dot-in-brackets"`<br>`$_GET` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"a.b=dot&c%20d=space&%20e=leading-space&f%5Bg=open-bracket&h%5Bi.j%5D=dot-in-brackets"`<br>`$_GET` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"a.b=dot&c%20d=space&%20e=leading-space&f%5Bg=open-bracket&h%5Bi.j%5D=dot-in-brackets"`<br>`$_GET` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"a.b=dot&c%20d=space&%20e=leading-space&f%5Bg=open-bracket&h%5Bi.j%5D=dot-in-brackets"`<br>`$_GET` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"a.b=dot&c%20d=space&%20e=leading-space&f%5Bg=open-bracket&h%5Bi.j%5D=dot-in-brackets"`<br>`$_GET` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"a.b=dot&c%20d=space&%20e=leading-space&f%5Bg=open-bracket&h%5Bi.j%5D=dot-in-brackets"`<br>`$_GET` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"a.b=dot&c%20d=space&%20e=leading-space&f%5Bg=open-bracket&h%5Bi.j%5D=dot-in-brackets"`<br>`$_GET` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"a.b=dot&c%20d=space&%20e=leading-space&f%5Bg=open-bracket&h%5Bi.j%5D=dot-in-brackets"`<br>`$_GET` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"a.b=dot&c%20d=space&%20e=leading-space&f%5Bg=open-bracket&h%5Bi.j%5D=dot-in-brackets"`<br>`$_GET` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"a.b=dot&c%20d=space&%20e=leading-space&f%5Bg=open-bracket&h%5Bi.j%5D=dot-in-brackets"`<br>`$_GET` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload raw_query` = `"a.b=dot&c%20d=space&%20e=leading-space&f%5Bg=open-bracket&h%5Bi.j%5D=dot-in-brackets"`<br>`parse_str() of the query string` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}`<br>`route from the query string` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload raw_query` = `"a.b=dot&c%20d=space&%20e=leading-space&f%5Bg=open-bracket&h%5Bi.j%5D=dot-in-brackets"`<br>`parse_str() of the query string` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}`<br>`route from the query string` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}` |

### Results for `form-names`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`compared` = `"nothing"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`compared` = `"nothing"` |

### Results for `multipart-names`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a_b":"dot","c_d":"space","e":"leading-space","f_g":"open-bracket","h":{"i.j":"dot-in-brackets"}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`compared` = `"nothing"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`compared` = `"nothing"` |

### Results for `query-collision`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"m.n=dot&m_n=underscore&m%20n=space&m%5Bn=open-bracket"`<br>`$_GET` = `{"m_n":"open-bracket"}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"m.n=dot&m_n=underscore&m%20n=space&m%5Bn=open-bracket"`<br>`$_GET` = `{"m_n":"open-bracket"}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"m.n=dot&m_n=underscore&m%20n=space&m%5Bn=open-bracket"`<br>`$_GET` = `{"m_n":"open-bracket"}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"m.n=dot&m_n=underscore&m%20n=space&m%5Bn=open-bracket"`<br>`$_GET` = `{"m_n":"open-bracket"}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"m.n=dot&m_n=underscore&m%20n=space&m%5Bn=open-bracket"`<br>`$_GET` = `{"m_n":"open-bracket"}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"m.n=dot&m_n=underscore&m%20n=space&m%5Bn=open-bracket"`<br>`$_GET` = `{"m_n":"open-bracket"}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"m.n=dot&m_n=underscore&m%20n=space&m%5Bn=open-bracket"`<br>`$_GET` = `{"m_n":"open-bracket"}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"m.n=dot&m_n=underscore&m%20n=space&m%5Bn=open-bracket"`<br>`$_GET` = `{"m_n":"open-bracket"}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"m.n=dot&m_n=underscore&m%20n=space&m%5Bn=open-bracket"`<br>`$_GET` = `{"m_n":"open-bracket"}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"m.n=dot&m_n=underscore&m%20n=space&m%5Bn=open-bracket"`<br>`$_GET` = `{"m_n":"open-bracket"}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"m.n=dot&m_n=underscore&m%20n=space&m%5Bn=open-bracket"`<br>`$_GET` = `{"m_n":"open-bracket"}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"m.n=dot&m_n=underscore&m%20n=space&m%5Bn=open-bracket"`<br>`$_GET` = `{"m_n":"open-bracket"}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload raw_query` = `"m.n=dot&m_n=underscore&m%20n=space&m%5Bn=open-bracket"`<br>`parse_str() of the query string` = `{"m_n":"open-bracket"}`<br>`route from the query string` = `{"m_n":"open-bracket"}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload raw_query` = `"m.n=dot&m_n=underscore&m%20n=space&m%5Bn=open-bracket"`<br>`parse_str() of the query string` = `{"m_n":"open-bracket"}`<br>`route from the query string` = `{"m_n":"open-bracket"}` |

### Results for `form-collision`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m_n":"open-bracket"}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m_n":"open-bracket"}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m_n":"open-bracket"}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m_n":"open-bracket"}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m_n":"open-bracket"}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m_n":"open-bracket"}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m_n":"open-bracket"}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m_n":"open-bracket"}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m_n":"open-bracket"}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m_n":"open-bracket"}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m_n":"open-bracket"}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m_n":"open-bracket"}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`compared` = `"nothing"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`compared` = `"nothing"` |

### Results for `multipart-collision`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m_n":"open-bracket"}`<br>`route from the fields sent` = `"same as $_POST"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m_n":"open-bracket"}`<br>`route from the fields sent` = `"same as $_POST"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m_n":"open-bracket"}`<br>`route from the fields sent` = `"same as $_POST"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m_n":"open-bracket"}`<br>`route from the fields sent` = `"same as $_POST"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m_n":"open-bracket"}`<br>`route from the fields sent` = `"same as $_POST"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m_n":"open-bracket"}`<br>`route from the fields sent` = `"same as $_POST"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m_n":"open-bracket"}`<br>`route from the fields sent` = `"same as $_POST"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m_n":"open-bracket"}`<br>`route from the fields sent` = `"same as $_POST"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m_n":"open-bracket"}`<br>`route from the fields sent` = `"same as $_POST"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m_n":"open-bracket"}`<br>`route from the fields sent` = `"same as $_POST"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m_n":"open-bracket"}`<br>`route from the fields sent` = `"same as $_POST"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m_n":"open-bracket"}`<br>`route from the fields sent` = `"same as $_POST"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`compared` = `"nothing"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`compared` = `"nothing"` |

### Results for `query-repeated`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"r=one&r=two&s%5B%5D=one&s%5B%5D=two&t%5Bk%5D=one&t%5Bk%5D=two"`<br>`$_GET` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"r=one&r=two&s%5B%5D=one&s%5B%5D=two&t%5Bk%5D=one&t%5Bk%5D=two"`<br>`$_GET` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"r=one&r=two&s%5B%5D=one&s%5B%5D=two&t%5Bk%5D=one&t%5Bk%5D=two"`<br>`$_GET` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"r=one&r=two&s%5B%5D=one&s%5B%5D=two&t%5Bk%5D=one&t%5Bk%5D=two"`<br>`$_GET` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"r=one&r=two&s%5B%5D=one&s%5B%5D=two&t%5Bk%5D=one&t%5Bk%5D=two"`<br>`$_GET` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"r=one&r=two&s%5B%5D=one&s%5B%5D=two&t%5Bk%5D=one&t%5Bk%5D=two"`<br>`$_GET` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"r=one&r=two&s%5B%5D=one&s%5B%5D=two&t%5Bk%5D=one&t%5Bk%5D=two"`<br>`$_GET` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"r=one&r=two&s%5B%5D=one&s%5B%5D=two&t%5Bk%5D=one&t%5Bk%5D=two"`<br>`$_GET` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"r=one&r=two&s%5B%5D=one&s%5B%5D=two&t%5Bk%5D=one&t%5Bk%5D=two"`<br>`$_GET` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"r=one&r=two&s%5B%5D=one&s%5B%5D=two&t%5Bk%5D=one&t%5Bk%5D=two"`<br>`$_GET` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"r=one&r=two&s%5B%5D=one&s%5B%5D=two&t%5Bk%5D=one&t%5Bk%5D=two"`<br>`$_GET` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"r=one&r=two&s%5B%5D=one&s%5B%5D=two&t%5Bk%5D=one&t%5Bk%5D=two"`<br>`$_GET` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload raw_query` = `"r=one&r=two&s%5B%5D=one&s%5B%5D=two&t%5Bk%5D=one&t%5Bk%5D=two"`<br>`parse_str() of the query string` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}`<br>`route from the query string` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload raw_query` = `"r=one&r=two&s%5B%5D=one&s%5B%5D=two&t%5Bk%5D=one&t%5Bk%5D=two"`<br>`parse_str() of the query string` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}`<br>`route from the query string` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}` |

### Results for `form-repeated`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`compared` = `"nothing"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`compared` = `"nothing"` |

### Results for `multipart-repeated`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"r":"two","s":["one","two"],"t":{"k":"two"}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`compared` = `"nothing"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`compared` = `"nothing"` |

### Results for `query-mixed`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"u=one&u%5B%5D=two&v%5B%5D=one&v=two"`<br>`$_GET` = `{"u":["two"],"v":"two"}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"u=one&u%5B%5D=two&v%5B%5D=one&v=two"`<br>`$_GET` = `{"u":["two"],"v":"two"}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"u=one&u%5B%5D=two&v%5B%5D=one&v=two"`<br>`$_GET` = `{"u":["two"],"v":"two"}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"u=one&u%5B%5D=two&v%5B%5D=one&v=two"`<br>`$_GET` = `{"u":["two"],"v":"two"}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"u=one&u%5B%5D=two&v%5B%5D=one&v=two"`<br>`$_GET` = `{"u":["two"],"v":"two"}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"u=one&u%5B%5D=two&v%5B%5D=one&v=two"`<br>`$_GET` = `{"u":["two"],"v":"two"}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"u=one&u%5B%5D=two&v%5B%5D=one&v=two"`<br>`$_GET` = `{"u":["two"],"v":"two"}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"u=one&u%5B%5D=two&v%5B%5D=one&v=two"`<br>`$_GET` = `{"u":["two"],"v":"two"}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"u=one&u%5B%5D=two&v%5B%5D=one&v=two"`<br>`$_GET` = `{"u":["two"],"v":"two"}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"u=one&u%5B%5D=two&v%5B%5D=one&v=two"`<br>`$_GET` = `{"u":["two"],"v":"two"}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"u=one&u%5B%5D=two&v%5B%5D=one&v=two"`<br>`$_GET` = `{"u":["two"],"v":"two"}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"u=one&u%5B%5D=two&v%5B%5D=one&v=two"`<br>`$_GET` = `{"u":["two"],"v":"two"}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload raw_query` = `"u=one&u%5B%5D=two&v%5B%5D=one&v=two"`<br>`parse_str() of the query string` = `{"u":["two"],"v":"two"}`<br>`route from the query string` = `{"u":["two"],"v":"two"}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload raw_query` = `"u=one&u%5B%5D=two&v%5B%5D=one&v=two"`<br>`parse_str() of the query string` = `{"u":["two"],"v":"two"}`<br>`route from the query string` = `{"u":["two"],"v":"two"}` |

### Results for `form-mixed`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"u":["two"],"v":"two"}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"u":["two"],"v":"two"}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"u":["two"],"v":"two"}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"u":["two"],"v":"two"}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"u":["two"],"v":"two"}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"u":["two"],"v":"two"}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"u":["two"],"v":"two"}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"u":["two"],"v":"two"}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"u":["two"],"v":"two"}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"u":["two"],"v":"two"}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"u":["two"],"v":"two"}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"u":["two"],"v":"two"}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`compared` = `"nothing"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`compared` = `"nothing"` |

### Results for `multipart-mixed`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"u":["two"],"v":"two"}`<br>`route from the fields sent` = `"same as $_POST"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"u":["two"],"v":"two"}`<br>`route from the fields sent` = `"same as $_POST"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"u":["two"],"v":"two"}`<br>`route from the fields sent` = `"same as $_POST"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"u":["two"],"v":"two"}`<br>`route from the fields sent` = `"same as $_POST"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"u":["two"],"v":"two"}`<br>`route from the fields sent` = `"same as $_POST"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"u":["two"],"v":"two"}`<br>`route from the fields sent` = `"same as $_POST"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"u":["two"],"v":"two"}`<br>`route from the fields sent` = `"same as $_POST"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"u":["two"],"v":"two"}`<br>`route from the fields sent` = `"same as $_POST"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"u":["two"],"v":"two"}`<br>`route from the fields sent` = `"same as $_POST"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"u":["two"],"v":"two"}`<br>`route from the fields sent` = `"same as $_POST"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"u":["two"],"v":"two"}`<br>`route from the fields sent` = `"same as $_POST"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"u":["two"],"v":"two"}`<br>`route from the fields sent` = `"same as $_POST"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`compared` = `"nothing"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`compared` = `"nothing"` |

### Results for `query-lists`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"s%5B%5D=one&s%5B%5D=two&r=one&r=two&r=three&l%5B%5D=one&l%5B%5D=two&l%5B%5D=three"`<br>`$_GET` = `{"s":["one","two"],"r":"three","l":["one","two","three"]}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"s%5B%5D=one&s%5B%5D=two&r=one&r=two&r=three&l%5B%5D=one&l%5B%5D=two&l%5B%5D=three"`<br>`$_GET` = `{"s":["one","two"],"r":"three","l":["one","two","three"]}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"s%5B%5D=one&s%5B%5D=two&r=one&r=two&r=three&l%5B%5D=one&l%5B%5D=two&l%5B%5D=three"`<br>`$_GET` = `{"s":["one","two"],"r":"three","l":["one","two","three"]}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"s%5B%5D=one&s%5B%5D=two&r=one&r=two&r=three&l%5B%5D=one&l%5B%5D=two&l%5B%5D=three"`<br>`$_GET` = `{"s":["one","two"],"r":"three","l":["one","two","three"]}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"s%5B%5D=one&s%5B%5D=two&r=one&r=two&r=three&l%5B%5D=one&l%5B%5D=two&l%5B%5D=three"`<br>`$_GET` = `{"s":["one","two"],"r":"three","l":["one","two","three"]}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"s%5B%5D=one&s%5B%5D=two&r=one&r=two&r=three&l%5B%5D=one&l%5B%5D=two&l%5B%5D=three"`<br>`$_GET` = `{"s":["one","two"],"r":"three","l":["one","two","three"]}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"s%5B%5D=one&s%5B%5D=two&r=one&r=two&r=three&l%5B%5D=one&l%5B%5D=two&l%5B%5D=three"`<br>`$_GET` = `{"s":["one","two"],"r":"three","l":["one","two","three"]}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"s%5B%5D=one&s%5B%5D=two&r=one&r=two&r=three&l%5B%5D=one&l%5B%5D=two&l%5B%5D=three"`<br>`$_GET` = `{"s":["one","two"],"r":"three","l":["one","two","three"]}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"s%5B%5D=one&s%5B%5D=two&r=one&r=two&r=three&l%5B%5D=one&l%5B%5D=two&l%5B%5D=three"`<br>`$_GET` = `{"s":["one","two"],"r":"three","l":["one","two","three"]}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"s%5B%5D=one&s%5B%5D=two&r=one&r=two&r=three&l%5B%5D=one&l%5B%5D=two&l%5B%5D=three"`<br>`$_GET` = `{"s":["one","two"],"r":"three","l":["one","two","three"]}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"s%5B%5D=one&s%5B%5D=two&r=one&r=two&r=three&l%5B%5D=one&l%5B%5D=two&l%5B%5D=three"`<br>`$_GET` = `{"s":["one","two"],"r":"three","l":["one","two","three"]}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"s%5B%5D=one&s%5B%5D=two&r=one&r=two&r=three&l%5B%5D=one&l%5B%5D=two&l%5B%5D=three"`<br>`$_GET` = `{"s":["one","two"],"r":"three","l":["one","two","three"]}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload raw_query` = `"s%5B%5D=one&s%5B%5D=two&r=one&r=two&r=three&l%5B%5D=one&l%5B%5D=two&l%5B%5D=three"`<br>`parse_str() of the query string` = `{"s":["one","two"],"r":"three","l":["one","two","three"]}`<br>`route from the query string` = `{"s":["one","two"],"r":"three","l":["one","two","three"]}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload raw_query` = `"s%5B%5D=one&s%5B%5D=two&r=one&r=two&r=three&l%5B%5D=one&l%5B%5D=two&l%5B%5D=three"`<br>`parse_str() of the query string` = `{"s":["one","two"],"r":"three","l":["one","two","three"]}`<br>`route from the query string` = `{"s":["one","two"],"r":"three","l":["one","two","three"]}` |

### Results for `form-lists`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"s":["one","two"],"r":"three","l":["one","two","three"]}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"s":["one","two"],"r":"three","l":["one","two","three"]}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"s":["one","two"],"r":"three","l":["one","two","three"]}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"s":["one","two"],"r":"three","l":["one","two","three"]}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"s":["one","two"],"r":"three","l":["one","two","three"]}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"s":["one","two"],"r":"three","l":["one","two","three"]}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"s":["one","two"],"r":"three","l":["one","two","three"]}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"s":["one","two"],"r":"three","l":["one","two","three"]}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"s":["one","two"],"r":"three","l":["one","two","three"]}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"s":["one","two"],"r":"three","l":["one","two","three"]}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"s":["one","two"],"r":"three","l":["one","two","three"]}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"s":["one","two"],"r":"three","l":["one","two","three"]}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`compared` = `"nothing"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`compared` = `"nothing"` |

### Results for `multipart-lists`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"s":["one","two"],"r":"three","l":["one","two","three"]}`<br>`route from the fields sent` = `"same as $_POST"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"s":["one","two"],"r":"three","l":["one","two","three"]}`<br>`route from the fields sent` = `"same as $_POST"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"s":["one","two"],"r":"three","l":["one","two","three"]}`<br>`route from the fields sent` = `"same as $_POST"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"s":["one","two"],"r":"three","l":["one","two","three"]}`<br>`route from the fields sent` = `"same as $_POST"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"s":["one","two"],"r":"three","l":["one","two","three"]}`<br>`route from the fields sent` = `"same as $_POST"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"s":["one","two"],"r":"three","l":["one","two","three"]}`<br>`route from the fields sent` = `"same as $_POST"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"s":["one","two"],"r":"three","l":["one","two","three"]}`<br>`route from the fields sent` = `"same as $_POST"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"s":["one","two"],"r":"three","l":["one","two","three"]}`<br>`route from the fields sent` = `"same as $_POST"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"s":["one","two"],"r":"three","l":["one","two","three"]}`<br>`route from the fields sent` = `"same as $_POST"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"s":["one","two"],"r":"three","l":["one","two","three"]}`<br>`route from the fields sent` = `"same as $_POST"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"s":["one","two"],"r":"three","l":["one","two","three"]}`<br>`route from the fields sent` = `"same as $_POST"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"s":["one","two"],"r":"three","l":["one","two","three"]}`<br>`route from the fields sent` = `"same as $_POST"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`compared` = `"nothing"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`compared` = `"nothing"` |

### Results for `query-nested`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"a%5Bb%5D%5Bc%5D=two-deep&d%5Be%5D%5Bf%5D%5Bg%5D%5Bh%5D=four-deep"`<br>`$_GET` = `{"a":{"b":{"c":"two-deep"}},"d":{"e":{"f":{"g":{"h":"four-deep"}}}}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"a%5Bb%5D%5Bc%5D=two-deep&d%5Be%5D%5Bf%5D%5Bg%5D%5Bh%5D=four-deep"`<br>`$_GET` = `{"a":{"b":{"c":"two-deep"}},"d":{"e":{"f":{"g":{"h":"four-deep"}}}}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"a%5Bb%5D%5Bc%5D=two-deep&d%5Be%5D%5Bf%5D%5Bg%5D%5Bh%5D=four-deep"`<br>`$_GET` = `{"a":{"b":{"c":"two-deep"}},"d":{"e":{"f":{"g":{"h":"four-deep"}}}}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"a%5Bb%5D%5Bc%5D=two-deep&d%5Be%5D%5Bf%5D%5Bg%5D%5Bh%5D=four-deep"`<br>`$_GET` = `{"a":{"b":{"c":"two-deep"}},"d":{"e":{"f":{"g":{"h":"four-deep"}}}}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"a%5Bb%5D%5Bc%5D=two-deep&d%5Be%5D%5Bf%5D%5Bg%5D%5Bh%5D=four-deep"`<br>`$_GET` = `{"a":{"b":{"c":"two-deep"}},"d":{"e":{"f":{"g":{"h":"four-deep"}}}}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"a%5Bb%5D%5Bc%5D=two-deep&d%5Be%5D%5Bf%5D%5Bg%5D%5Bh%5D=four-deep"`<br>`$_GET` = `{"a":{"b":{"c":"two-deep"}},"d":{"e":{"f":{"g":{"h":"four-deep"}}}}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"a%5Bb%5D%5Bc%5D=two-deep&d%5Be%5D%5Bf%5D%5Bg%5D%5Bh%5D=four-deep"`<br>`$_GET` = `{"a":{"b":{"c":"two-deep"}},"d":{"e":{"f":{"g":{"h":"four-deep"}}}}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"a%5Bb%5D%5Bc%5D=two-deep&d%5Be%5D%5Bf%5D%5Bg%5D%5Bh%5D=four-deep"`<br>`$_GET` = `{"a":{"b":{"c":"two-deep"}},"d":{"e":{"f":{"g":{"h":"four-deep"}}}}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"a%5Bb%5D%5Bc%5D=two-deep&d%5Be%5D%5Bf%5D%5Bg%5D%5Bh%5D=four-deep"`<br>`$_GET` = `{"a":{"b":{"c":"two-deep"}},"d":{"e":{"f":{"g":{"h":"four-deep"}}}}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"a%5Bb%5D%5Bc%5D=two-deep&d%5Be%5D%5Bf%5D%5Bg%5D%5Bh%5D=four-deep"`<br>`$_GET` = `{"a":{"b":{"c":"two-deep"}},"d":{"e":{"f":{"g":{"h":"four-deep"}}}}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"a%5Bb%5D%5Bc%5D=two-deep&d%5Be%5D%5Bf%5D%5Bg%5D%5Bh%5D=four-deep"`<br>`$_GET` = `{"a":{"b":{"c":"two-deep"}},"d":{"e":{"f":{"g":{"h":"four-deep"}}}}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"a%5Bb%5D%5Bc%5D=two-deep&d%5Be%5D%5Bf%5D%5Bg%5D%5Bh%5D=four-deep"`<br>`$_GET` = `{"a":{"b":{"c":"two-deep"}},"d":{"e":{"f":{"g":{"h":"four-deep"}}}}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload raw_query` = `"a%5Bb%5D%5Bc%5D=two-deep&d%5Be%5D%5Bf%5D%5Bg%5D%5Bh%5D=four-deep"`<br>`parse_str() of the query string` = `{"a":{"b":{"c":"two-deep"}},"d":{"e":{"f":{"g":{"h":"four-deep"}}}}}`<br>`route from the query string` = `{"a":{"b":{"c":"two-deep"}},"d":{"e":{"f":{"g":{"h":"four-deep"}}}}}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload raw_query` = `"a%5Bb%5D%5Bc%5D=two-deep&d%5Be%5D%5Bf%5D%5Bg%5D%5Bh%5D=four-deep"`<br>`parse_str() of the query string` = `{"a":{"b":{"c":"two-deep"}},"d":{"e":{"f":{"g":{"h":"four-deep"}}}}}`<br>`route from the query string` = `{"a":{"b":{"c":"two-deep"}},"d":{"e":{"f":{"g":{"h":"four-deep"}}}}}` |

### Results for `form-nested`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a":{"b":{"c":"two-deep"}},"d":{"e":{"f":{"g":{"h":"four-deep"}}}}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a":{"b":{"c":"two-deep"}},"d":{"e":{"f":{"g":{"h":"four-deep"}}}}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a":{"b":{"c":"two-deep"}},"d":{"e":{"f":{"g":{"h":"four-deep"}}}}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a":{"b":{"c":"two-deep"}},"d":{"e":{"f":{"g":{"h":"four-deep"}}}}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a":{"b":{"c":"two-deep"}},"d":{"e":{"f":{"g":{"h":"four-deep"}}}}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a":{"b":{"c":"two-deep"}},"d":{"e":{"f":{"g":{"h":"four-deep"}}}}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a":{"b":{"c":"two-deep"}},"d":{"e":{"f":{"g":{"h":"four-deep"}}}}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a":{"b":{"c":"two-deep"}},"d":{"e":{"f":{"g":{"h":"four-deep"}}}}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a":{"b":{"c":"two-deep"}},"d":{"e":{"f":{"g":{"h":"four-deep"}}}}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a":{"b":{"c":"two-deep"}},"d":{"e":{"f":{"g":{"h":"four-deep"}}}}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a":{"b":{"c":"two-deep"}},"d":{"e":{"f":{"g":{"h":"four-deep"}}}}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a":{"b":{"c":"two-deep"}},"d":{"e":{"f":{"g":{"h":"four-deep"}}}}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`compared` = `"nothing"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`compared` = `"nothing"` |

### Results for `multipart-nested`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a":{"b":{"c":"two-deep"}},"d":{"e":{"f":{"g":{"h":"four-deep"}}}}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a":{"b":{"c":"two-deep"}},"d":{"e":{"f":{"g":{"h":"four-deep"}}}}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a":{"b":{"c":"two-deep"}},"d":{"e":{"f":{"g":{"h":"four-deep"}}}}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a":{"b":{"c":"two-deep"}},"d":{"e":{"f":{"g":{"h":"four-deep"}}}}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a":{"b":{"c":"two-deep"}},"d":{"e":{"f":{"g":{"h":"four-deep"}}}}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a":{"b":{"c":"two-deep"}},"d":{"e":{"f":{"g":{"h":"four-deep"}}}}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a":{"b":{"c":"two-deep"}},"d":{"e":{"f":{"g":{"h":"four-deep"}}}}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a":{"b":{"c":"two-deep"}},"d":{"e":{"f":{"g":{"h":"four-deep"}}}}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a":{"b":{"c":"two-deep"}},"d":{"e":{"f":{"g":{"h":"four-deep"}}}}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a":{"b":{"c":"two-deep"}},"d":{"e":{"f":{"g":{"h":"four-deep"}}}}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a":{"b":{"c":"two-deep"}},"d":{"e":{"f":{"g":{"h":"four-deep"}}}}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"a":{"b":{"c":"two-deep"}},"d":{"e":{"f":{"g":{"h":"four-deep"}}}}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`compared` = `"nothing"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`compared` = `"nothing"` |

### Results for `query-indexes`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"i%5B0%5D=zero&i%5B5%5D=five"`<br>`$_GET` = `{"i":{"0":"zero","5":"five"}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"i%5B0%5D=zero&i%5B5%5D=five"`<br>`$_GET` = `{"i":{"0":"zero","5":"five"}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"i%5B0%5D=zero&i%5B5%5D=five"`<br>`$_GET` = `{"i":{"0":"zero","5":"five"}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"i%5B0%5D=zero&i%5B5%5D=five"`<br>`$_GET` = `{"i":{"0":"zero","5":"five"}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"i%5B0%5D=zero&i%5B5%5D=five"`<br>`$_GET` = `{"i":{"0":"zero","5":"five"}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"i%5B0%5D=zero&i%5B5%5D=five"`<br>`$_GET` = `{"i":{"0":"zero","5":"five"}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"i%5B0%5D=zero&i%5B5%5D=five"`<br>`$_GET` = `{"i":{"0":"zero","5":"five"}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"i%5B0%5D=zero&i%5B5%5D=five"`<br>`$_GET` = `{"i":{"0":"zero","5":"five"}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"i%5B0%5D=zero&i%5B5%5D=five"`<br>`$_GET` = `{"i":{"0":"zero","5":"five"}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"i%5B0%5D=zero&i%5B5%5D=five"`<br>`$_GET` = `{"i":{"0":"zero","5":"five"}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"i%5B0%5D=zero&i%5B5%5D=five"`<br>`$_GET` = `{"i":{"0":"zero","5":"five"}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"i%5B0%5D=zero&i%5B5%5D=five"`<br>`$_GET` = `{"i":{"0":"zero","5":"five"}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload raw_query` = `"i%5B0%5D=zero&i%5B5%5D=five"`<br>`parse_str() of the query string` = `{"i":{"0":"zero","5":"five"}}`<br>`route from the query string` = `{"i":{"0":"zero","5":"five"}}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload raw_query` = `"i%5B0%5D=zero&i%5B5%5D=five"`<br>`parse_str() of the query string` = `{"i":{"0":"zero","5":"five"}}`<br>`route from the query string` = `{"i":{"0":"zero","5":"five"}}` |

### Results for `form-indexes`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"i":{"0":"zero","5":"five"}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"i":{"0":"zero","5":"five"}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"i":{"0":"zero","5":"five"}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"i":{"0":"zero","5":"five"}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"i":{"0":"zero","5":"five"}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"i":{"0":"zero","5":"five"}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"i":{"0":"zero","5":"five"}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"i":{"0":"zero","5":"five"}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"i":{"0":"zero","5":"five"}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"i":{"0":"zero","5":"five"}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"i":{"0":"zero","5":"five"}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"i":{"0":"zero","5":"five"}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`compared` = `"nothing"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`compared` = `"nothing"` |

### Results for `multipart-indexes`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"i":{"0":"zero","5":"five"}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"i":{"0":"zero","5":"five"}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"i":{"0":"zero","5":"five"}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"i":{"0":"zero","5":"five"}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"i":{"0":"zero","5":"five"}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"i":{"0":"zero","5":"five"}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"i":{"0":"zero","5":"five"}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"i":{"0":"zero","5":"five"}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"i":{"0":"zero","5":"five"}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"i":{"0":"zero","5":"five"}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"i":{"0":"zero","5":"five"}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"i":{"0":"zero","5":"five"}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`compared` = `"nothing"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`compared` = `"nothing"` |

### Results for `query-index-then-empty`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"j%5B5%5D=five&j%5B%5D=next"`<br>`$_GET` = `{"j":{"5":"five","6":"next"}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"j%5B5%5D=five&j%5B%5D=next"`<br>`$_GET` = `{"j":{"5":"five","6":"next"}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"j%5B5%5D=five&j%5B%5D=next"`<br>`$_GET` = `{"j":{"5":"five","6":"next"}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"j%5B5%5D=five&j%5B%5D=next"`<br>`$_GET` = `{"j":{"5":"five","6":"next"}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"j%5B5%5D=five&j%5B%5D=next"`<br>`$_GET` = `{"j":{"5":"five","6":"next"}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"j%5B5%5D=five&j%5B%5D=next"`<br>`$_GET` = `{"j":{"5":"five","6":"next"}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"j%5B5%5D=five&j%5B%5D=next"`<br>`$_GET` = `{"j":{"5":"five","6":"next"}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"j%5B5%5D=five&j%5B%5D=next"`<br>`$_GET` = `{"j":{"5":"five","6":"next"}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"j%5B5%5D=five&j%5B%5D=next"`<br>`$_GET` = `{"j":{"5":"five","6":"next"}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"j%5B5%5D=five&j%5B%5D=next"`<br>`$_GET` = `{"j":{"5":"five","6":"next"}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"j%5B5%5D=five&j%5B%5D=next"`<br>`$_GET` = `{"j":{"5":"five","6":"next"}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"j%5B5%5D=five&j%5B%5D=next"`<br>`$_GET` = `{"j":{"5":"five","6":"next"}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload raw_query` = `"j%5B5%5D=five&j%5B%5D=next"`<br>`parse_str() of the query string` = `{"j":{"5":"five","6":"next"}}`<br>`route from the query string` = `{"j":{"5":"five","6":"next"}}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload raw_query` = `"j%5B5%5D=five&j%5B%5D=next"`<br>`parse_str() of the query string` = `{"j":{"5":"five","6":"next"}}`<br>`route from the query string` = `{"j":{"5":"five","6":"next"}}` |

### Results for `form-index-then-empty`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"j":{"5":"five","6":"next"}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"j":{"5":"five","6":"next"}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"j":{"5":"five","6":"next"}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"j":{"5":"five","6":"next"}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"j":{"5":"five","6":"next"}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"j":{"5":"five","6":"next"}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"j":{"5":"five","6":"next"}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"j":{"5":"five","6":"next"}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"j":{"5":"five","6":"next"}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"j":{"5":"five","6":"next"}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"j":{"5":"five","6":"next"}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"j":{"5":"five","6":"next"}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `roadrunner-8.5` | `HTTP/1.1 400 Bad Request` | no |  |
| `roadrunner-8.6` | `HTTP/1.1 400 Bad Request` | no |  |

### Results for `multipart-index-then-empty`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"j":{"5":"five","6":"next"}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"j":{"5":"five","6":"next"}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"j":{"5":"five","6":"next"}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"j":{"5":"five","6":"next"}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"j":{"5":"five","6":"next"}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"j":{"5":"five","6":"next"}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"j":{"5":"five","6":"next"}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"j":{"5":"five","6":"next"}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"j":{"5":"five","6":"next"}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"j":{"5":"five","6":"next"}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"j":{"5":"five","6":"next"}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"j":{"5":"five","6":"next"}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `roadrunner-8.5` | `HTTP/1.1 400 Bad Request` | no |  |
| `roadrunner-8.6` | `HTTP/1.1 400 Bad Request` | no |  |

### Results for `query-keyed-lists`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"k%5B%5D%5Bb%5D=one&k%5B%5D%5Bb%5D=two"`<br>`$_GET` = `{"k":[{"b":"one"},{"b":"two"}]}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"k%5B%5D%5Bb%5D=one&k%5B%5D%5Bb%5D=two"`<br>`$_GET` = `{"k":[{"b":"one"},{"b":"two"}]}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"k%5B%5D%5Bb%5D=one&k%5B%5D%5Bb%5D=two"`<br>`$_GET` = `{"k":[{"b":"one"},{"b":"two"}]}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"k%5B%5D%5Bb%5D=one&k%5B%5D%5Bb%5D=two"`<br>`$_GET` = `{"k":[{"b":"one"},{"b":"two"}]}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"k%5B%5D%5Bb%5D=one&k%5B%5D%5Bb%5D=two"`<br>`$_GET` = `{"k":[{"b":"one"},{"b":"two"}]}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"k%5B%5D%5Bb%5D=one&k%5B%5D%5Bb%5D=two"`<br>`$_GET` = `{"k":[{"b":"one"},{"b":"two"}]}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"k%5B%5D%5Bb%5D=one&k%5B%5D%5Bb%5D=two"`<br>`$_GET` = `{"k":[{"b":"one"},{"b":"two"}]}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"k%5B%5D%5Bb%5D=one&k%5B%5D%5Bb%5D=two"`<br>`$_GET` = `{"k":[{"b":"one"},{"b":"two"}]}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"k%5B%5D%5Bb%5D=one&k%5B%5D%5Bb%5D=two"`<br>`$_GET` = `{"k":[{"b":"one"},{"b":"two"}]}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"k%5B%5D%5Bb%5D=one&k%5B%5D%5Bb%5D=two"`<br>`$_GET` = `{"k":[{"b":"one"},{"b":"two"}]}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"k%5B%5D%5Bb%5D=one&k%5B%5D%5Bb%5D=two"`<br>`$_GET` = `{"k":[{"b":"one"},{"b":"two"}]}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"k%5B%5D%5Bb%5D=one&k%5B%5D%5Bb%5D=two"`<br>`$_GET` = `{"k":[{"b":"one"},{"b":"two"}]}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload raw_query` = `"k%5B%5D%5Bb%5D=one&k%5B%5D%5Bb%5D=two"`<br>`parse_str() of the query string` = `{"k":[{"b":"one"},{"b":"two"}]}`<br>`route from the query string` = `{"k":[{"b":"one"},{"b":"two"}]}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload raw_query` = `"k%5B%5D%5Bb%5D=one&k%5B%5D%5Bb%5D=two"`<br>`parse_str() of the query string` = `{"k":[{"b":"one"},{"b":"two"}]}`<br>`route from the query string` = `{"k":[{"b":"one"},{"b":"two"}]}` |

### Results for `form-keyed-lists`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"k":[{"b":"one"},{"b":"two"}]}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"k":[{"b":"one"},{"b":"two"}]}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"k":[{"b":"one"},{"b":"two"}]}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"k":[{"b":"one"},{"b":"two"}]}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"k":[{"b":"one"},{"b":"two"}]}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"k":[{"b":"one"},{"b":"two"}]}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"k":[{"b":"one"},{"b":"two"}]}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"k":[{"b":"one"},{"b":"two"}]}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"k":[{"b":"one"},{"b":"two"}]}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"k":[{"b":"one"},{"b":"two"}]}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"k":[{"b":"one"},{"b":"two"}]}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"k":[{"b":"one"},{"b":"two"}]}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`compared` = `"nothing"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`compared` = `"nothing"` |

### Results for `multipart-keyed-lists`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"k":[{"b":"one"},{"b":"two"}]}`<br>`route from the fields sent` = `"same as $_POST"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"k":[{"b":"one"},{"b":"two"}]}`<br>`route from the fields sent` = `"same as $_POST"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"k":[{"b":"one"},{"b":"two"}]}`<br>`route from the fields sent` = `"same as $_POST"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"k":[{"b":"one"},{"b":"two"}]}`<br>`route from the fields sent` = `"same as $_POST"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"k":[{"b":"one"},{"b":"two"}]}`<br>`route from the fields sent` = `"same as $_POST"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"k":[{"b":"one"},{"b":"two"}]}`<br>`route from the fields sent` = `"same as $_POST"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"k":[{"b":"one"},{"b":"two"}]}`<br>`route from the fields sent` = `"same as $_POST"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"k":[{"b":"one"},{"b":"two"}]}`<br>`route from the fields sent` = `"same as $_POST"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"k":[{"b":"one"},{"b":"two"}]}`<br>`route from the fields sent` = `"same as $_POST"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"k":[{"b":"one"},{"b":"two"}]}`<br>`route from the fields sent` = `"same as $_POST"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"k":[{"b":"one"},{"b":"two"}]}`<br>`route from the fields sent` = `"same as $_POST"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"k":[{"b":"one"},{"b":"two"}]}`<br>`route from the fields sent` = `"same as $_POST"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`compared` = `"nothing"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`compared` = `"nothing"` |

### Results for `query-value-then-array`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"w=one&w%5Bb%5D=two"`<br>`$_GET` = `{"w":{"b":"two"}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"w=one&w%5Bb%5D=two"`<br>`$_GET` = `{"w":{"b":"two"}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"w=one&w%5Bb%5D=two"`<br>`$_GET` = `{"w":{"b":"two"}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"w=one&w%5Bb%5D=two"`<br>`$_GET` = `{"w":{"b":"two"}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"w=one&w%5Bb%5D=two"`<br>`$_GET` = `{"w":{"b":"two"}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"w=one&w%5Bb%5D=two"`<br>`$_GET` = `{"w":{"b":"two"}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"w=one&w%5Bb%5D=two"`<br>`$_GET` = `{"w":{"b":"two"}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"w=one&w%5Bb%5D=two"`<br>`$_GET` = `{"w":{"b":"two"}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"w=one&w%5Bb%5D=two"`<br>`$_GET` = `{"w":{"b":"two"}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"w=one&w%5Bb%5D=two"`<br>`$_GET` = `{"w":{"b":"two"}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"w=one&w%5Bb%5D=two"`<br>`$_GET` = `{"w":{"b":"two"}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"w=one&w%5Bb%5D=two"`<br>`$_GET` = `{"w":{"b":"two"}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload raw_query` = `"w=one&w%5Bb%5D=two"`<br>`parse_str() of the query string` = `{"w":{"b":"two"}}`<br>`route from the query string` = `{"w":{"b":"two"}}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload raw_query` = `"w=one&w%5Bb%5D=two"`<br>`parse_str() of the query string` = `{"w":{"b":"two"}}`<br>`route from the query string` = `{"w":{"b":"two"}}` |

### Results for `form-value-then-array`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"w":{"b":"two"}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"w":{"b":"two"}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"w":{"b":"two"}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"w":{"b":"two"}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"w":{"b":"two"}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"w":{"b":"two"}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"w":{"b":"two"}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"w":{"b":"two"}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"w":{"b":"two"}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"w":{"b":"two"}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"w":{"b":"two"}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"w":{"b":"two"}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `roadrunner-8.5` | `HTTP/1.1 400 Bad Request` | no |  |
| `roadrunner-8.6` | `HTTP/1.1 400 Bad Request` | no |  |

### Results for `multipart-value-then-array`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"w":{"b":"two"}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"w":{"b":"two"}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"w":{"b":"two"}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"w":{"b":"two"}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"w":{"b":"two"}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"w":{"b":"two"}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"w":{"b":"two"}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"w":{"b":"two"}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"w":{"b":"two"}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"w":{"b":"two"}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"w":{"b":"two"}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"w":{"b":"two"}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `roadrunner-8.5` | `HTTP/1.1 400 Bad Request` | no |  |
| `roadrunner-8.6` | `HTTP/1.1 400 Bad Request` | no |  |

### Results for `query-array-then-value`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"x%5Bb%5D=one&x=two"`<br>`$_GET` = `{"x":"two"}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"x%5Bb%5D=one&x=two"`<br>`$_GET` = `{"x":"two"}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"x%5Bb%5D=one&x=two"`<br>`$_GET` = `{"x":"two"}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"x%5Bb%5D=one&x=two"`<br>`$_GET` = `{"x":"two"}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"x%5Bb%5D=one&x=two"`<br>`$_GET` = `{"x":"two"}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"x%5Bb%5D=one&x=two"`<br>`$_GET` = `{"x":"two"}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"x%5Bb%5D=one&x=two"`<br>`$_GET` = `{"x":"two"}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"x%5Bb%5D=one&x=two"`<br>`$_GET` = `{"x":"two"}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"x%5Bb%5D=one&x=two"`<br>`$_GET` = `{"x":"two"}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"x%5Bb%5D=one&x=two"`<br>`$_GET` = `{"x":"two"}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"x%5Bb%5D=one&x=two"`<br>`$_GET` = `{"x":"two"}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"x%5Bb%5D=one&x=two"`<br>`$_GET` = `{"x":"two"}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload raw_query` = `"x%5Bb%5D=one&x=two"`<br>`parse_str() of the query string` = `{"x":"two"}`<br>`route from the query string` = `{"x":"two"}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload raw_query` = `"x%5Bb%5D=one&x=two"`<br>`parse_str() of the query string` = `{"x":"two"}`<br>`route from the query string` = `{"x":"two"}` |

### Results for `form-array-then-value`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"x":"two"}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"x":"two"}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"x":"two"}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"x":"two"}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"x":"two"}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"x":"two"}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"x":"two"}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"x":"two"}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"x":"two"}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"x":"two"}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"x":"two"}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"x":"two"}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `roadrunner-8.5` | `HTTP/1.1 400 Bad Request` | no |  |
| `roadrunner-8.6` | `HTTP/1.1 400 Bad Request` | no |  |

### Results for `multipart-array-then-value`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"x":"two"}`<br>`route from the fields sent` = `"same as $_POST"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"x":"two"}`<br>`route from the fields sent` = `"same as $_POST"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"x":"two"}`<br>`route from the fields sent` = `"same as $_POST"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"x":"two"}`<br>`route from the fields sent` = `"same as $_POST"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"x":"two"}`<br>`route from the fields sent` = `"same as $_POST"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"x":"two"}`<br>`route from the fields sent` = `"same as $_POST"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"x":"two"}`<br>`route from the fields sent` = `"same as $_POST"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"x":"two"}`<br>`route from the fields sent` = `"same as $_POST"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"x":"two"}`<br>`route from the fields sent` = `"same as $_POST"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"x":"two"}`<br>`route from the fields sent` = `"same as $_POST"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"x":"two"}`<br>`route from the fields sent` = `"same as $_POST"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"x":"two"}`<br>`route from the fields sent` = `"same as $_POST"` |
| `roadrunner-8.5` | `HTTP/1.1 400 Bad Request` | no |  |
| `roadrunner-8.6` | `HTTP/1.1 400 Bad Request` | no |  |

### Results for `query-malformed`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"m%5Dn%5B=one&%5Bo%5D=two&p%5Bq%5Dr=three&y%5B%5Bz%5D%5D=four"`<br>`$_GET` = `{"m]n_":"one","p":{"q":"three"},"y":{"[z":"four"}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"m%5Dn%5B=one&%5Bo%5D=two&p%5Bq%5Dr=three&y%5B%5Bz%5D%5D=four"`<br>`$_GET` = `{"m]n_":"one","p":{"q":"three"},"y":{"[z":"four"}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"m%5Dn%5B=one&%5Bo%5D=two&p%5Bq%5Dr=three&y%5B%5Bz%5D%5D=four"`<br>`$_GET` = `{"m]n_":"one","p":{"q":"three"},"y":{"[z":"four"}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"m%5Dn%5B=one&%5Bo%5D=two&p%5Bq%5Dr=three&y%5B%5Bz%5D%5D=four"`<br>`$_GET` = `{"m]n_":"one","p":{"q":"three"},"y":{"[z":"four"}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"m%5Dn%5B=one&%5Bo%5D=two&p%5Bq%5Dr=three&y%5B%5Bz%5D%5D=four"`<br>`$_GET` = `{"m]n_":"one","p":{"q":"three"},"y":{"[z":"four"}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"m%5Dn%5B=one&%5Bo%5D=two&p%5Bq%5Dr=three&y%5B%5Bz%5D%5D=four"`<br>`$_GET` = `{"m]n_":"one","p":{"q":"three"},"y":{"[z":"four"}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"m%5Dn%5B=one&%5Bo%5D=two&p%5Bq%5Dr=three&y%5B%5Bz%5D%5D=four"`<br>`$_GET` = `{"m]n_":"one","p":{"q":"three"},"y":{"[z":"four"}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"m%5Dn%5B=one&%5Bo%5D=two&p%5Bq%5Dr=three&y%5B%5Bz%5D%5D=four"`<br>`$_GET` = `{"m]n_":"one","p":{"q":"three"},"y":{"[z":"four"}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"m%5Dn%5B=one&%5Bo%5D=two&p%5Bq%5Dr=three&y%5B%5Bz%5D%5D=four"`<br>`$_GET` = `{"m]n_":"one","p":{"q":"three"},"y":{"[z":"four"}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"m%5Dn%5B=one&%5Bo%5D=two&p%5Bq%5Dr=three&y%5B%5Bz%5D%5D=four"`<br>`$_GET` = `{"m]n_":"one","p":{"q":"three"},"y":{"[z":"four"}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"m%5Dn%5B=one&%5Bo%5D=two&p%5Bq%5Dr=three&y%5B%5Bz%5D%5D=four"`<br>`$_GET` = `{"m]n_":"one","p":{"q":"three"},"y":{"[z":"four"}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"m%5Dn%5B=one&%5Bo%5D=two&p%5Bq%5Dr=three&y%5B%5Bz%5D%5D=four"`<br>`$_GET` = `{"m]n_":"one","p":{"q":"three"},"y":{"[z":"four"}}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload raw_query` = `"m%5Dn%5B=one&%5Bo%5D=two&p%5Bq%5Dr=three&y%5B%5Bz%5D%5D=four"`<br>`parse_str() of the query string` = `{"m]n_":"one","p":{"q":"three"},"y":{"[z":"four"}}`<br>`route from the query string` = `{"m]n_":"one","p":{"q":"three"},"y":{"[z":"four"}}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload raw_query` = `"m%5Dn%5B=one&%5Bo%5D=two&p%5Bq%5Dr=three&y%5B%5Bz%5D%5D=four"`<br>`parse_str() of the query string` = `{"m]n_":"one","p":{"q":"three"},"y":{"[z":"four"}}`<br>`route from the query string` = `{"m]n_":"one","p":{"q":"three"},"y":{"[z":"four"}}` |

### Results for `form-malformed`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m]n_":"one","p":{"q":"three"},"y":{"[z":"four"}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m]n_":"one","p":{"q":"three"},"y":{"[z":"four"}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m]n_":"one","p":{"q":"three"},"y":{"[z":"four"}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m]n_":"one","p":{"q":"three"},"y":{"[z":"four"}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m]n_":"one","p":{"q":"three"},"y":{"[z":"four"}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m]n_":"one","p":{"q":"three"},"y":{"[z":"four"}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m]n_":"one","p":{"q":"three"},"y":{"[z":"four"}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m]n_":"one","p":{"q":"three"},"y":{"[z":"four"}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m]n_":"one","p":{"q":"three"},"y":{"[z":"four"}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m]n_":"one","p":{"q":"three"},"y":{"[z":"four"}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m]n_":"one","p":{"q":"three"},"y":{"[z":"four"}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m]n_":"one","p":{"q":"three"},"y":{"[z":"four"}}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`compared` = `"nothing"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`compared` = `"nothing"` |

### Results for `multipart-malformed`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m]n_":"one","p":{"q":"three"},"y":{"[z":"four"}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m]n_":"one","p":{"q":"three"},"y":{"[z":"four"}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m]n_":"one","p":{"q":"three"},"y":{"[z":"four"}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m]n_":"one","p":{"q":"three"},"y":{"[z":"four"}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m]n_":"one","p":{"q":"three"},"y":{"[z":"four"}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m]n_":"one","p":{"q":"three"},"y":{"[z":"four"}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m]n_":"one","p":{"q":"three"},"y":{"[z":"four"}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m]n_":"one","p":{"q":"three"},"y":{"[z":"four"}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m]n_":"one","p":{"q":"three"},"y":{"[z":"four"}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m]n_":"one","p":{"q":"three"},"y":{"[z":"four"}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m]n_":"one","p":{"q":"three"},"y":{"[z":"four"}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"m]n_":"one","p":{"q":"three"},"y":{"[z":"four"}}`<br>`route from the fields sent` = `"same as $_POST"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`compared` = `"nothing"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`compared` = `"nothing"` |

### Results for `query-encoding`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"plus=a+b&space=a%20b&encoded-plus=a%2Bb&ampersand=a%26b&equals=a%3Db&bare-equals=a=b&percent=a%2520b&cut-short=100%&not-hex=%zz&g+h=plus-in-name&i%2Bj=encoded-plus-in-name&k%26l=ampersand-in-name&o%3Dp=equals-in-name"`<br>`$_GET` = `{"plus":"a b","space":"a b","encoded-plus":"a+b","ampersand":"a&b","equals":"a=b","bare-equals":"a=b","percent":"a%20b","cut-short":"100%","not-hex":"%zz","g_h":"plus-in-name","i+j":"encoded-plus-in-name","k&l":"ampersand-in-name","o=p":"equals-in-name"}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"plus=a+b&space=a%20b&encoded-plus=a%2Bb&ampersand=a%26b&equals=a%3Db&bare-equals=a=b&percent=a%2520b&cut-short=100%&not-hex=%zz&g+h=plus-in-name&i%2Bj=encoded-plus-in-name&k%26l=ampersand-in-name&o%3Dp=equals-in-name"`<br>`$_GET` = `{"plus":"a b","space":"a b","encoded-plus":"a+b","ampersand":"a&b","equals":"a=b","bare-equals":"a=b","percent":"a%20b","cut-short":"100%","not-hex":"%zz","g_h":"plus-in-name","i+j":"encoded-plus-in-name","k&l":"ampersand-in-name","o=p":"equals-in-name"}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"plus=a+b&space=a%20b&encoded-plus=a%2Bb&ampersand=a%26b&equals=a%3Db&bare-equals=a=b&percent=a%2520b&cut-short=100%&not-hex=%zz&g+h=plus-in-name&i%2Bj=encoded-plus-in-name&k%26l=ampersand-in-name&o%3Dp=equals-in-name"`<br>`$_GET` = `{"plus":"a b","space":"a b","encoded-plus":"a+b","ampersand":"a&b","equals":"a=b","bare-equals":"a=b","percent":"a%20b","cut-short":"100%","not-hex":"%zz","g_h":"plus-in-name","i+j":"encoded-plus-in-name","k&l":"ampersand-in-name","o=p":"equals-in-name"}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"plus=a+b&space=a%20b&encoded-plus=a%2Bb&ampersand=a%26b&equals=a%3Db&bare-equals=a=b&percent=a%2520b&cut-short=100%&not-hex=%zz&g+h=plus-in-name&i%2Bj=encoded-plus-in-name&k%26l=ampersand-in-name&o%3Dp=equals-in-name"`<br>`$_GET` = `{"plus":"a b","space":"a b","encoded-plus":"a+b","ampersand":"a&b","equals":"a=b","bare-equals":"a=b","percent":"a%20b","cut-short":"100%","not-hex":"%zz","g_h":"plus-in-name","i+j":"encoded-plus-in-name","k&l":"ampersand-in-name","o=p":"equals-in-name"}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"plus=a+b&space=a%20b&encoded-plus=a%2Bb&ampersand=a%26b&equals=a%3Db&bare-equals=a=b&percent=a%2520b&cut-short=100%&not-hex=%zz&g+h=plus-in-name&i%2Bj=encoded-plus-in-name&k%26l=ampersand-in-name&o%3Dp=equals-in-name"`<br>`$_GET` = `{"plus":"a b","space":"a b","encoded-plus":"a+b","ampersand":"a&b","equals":"a=b","bare-equals":"a=b","percent":"a%20b","cut-short":"100%","not-hex":"%zz","g_h":"plus-in-name","i+j":"encoded-plus-in-name","k&l":"ampersand-in-name","o=p":"equals-in-name"}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"plus=a+b&space=a%20b&encoded-plus=a%2Bb&ampersand=a%26b&equals=a%3Db&bare-equals=a=b&percent=a%2520b&cut-short=100%&not-hex=%zz&g+h=plus-in-name&i%2Bj=encoded-plus-in-name&k%26l=ampersand-in-name&o%3Dp=equals-in-name"`<br>`$_GET` = `{"plus":"a b","space":"a b","encoded-plus":"a+b","ampersand":"a&b","equals":"a=b","bare-equals":"a=b","percent":"a%20b","cut-short":"100%","not-hex":"%zz","g_h":"plus-in-name","i+j":"encoded-plus-in-name","k&l":"ampersand-in-name","o=p":"equals-in-name"}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"plus=a+b&space=a%20b&encoded-plus=a%2Bb&ampersand=a%26b&equals=a%3Db&bare-equals=a=b&percent=a%2520b&cut-short=100%&not-hex=%zz&g+h=plus-in-name&i%2Bj=encoded-plus-in-name&k%26l=ampersand-in-name&o%3Dp=equals-in-name"`<br>`$_GET` = `{"plus":"a b","space":"a b","encoded-plus":"a+b","ampersand":"a&b","equals":"a=b","bare-equals":"a=b","percent":"a%20b","cut-short":"100%","not-hex":"%zz","g_h":"plus-in-name","i+j":"encoded-plus-in-name","k&l":"ampersand-in-name","o=p":"equals-in-name"}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"plus=a+b&space=a%20b&encoded-plus=a%2Bb&ampersand=a%26b&equals=a%3Db&bare-equals=a=b&percent=a%2520b&cut-short=100%&not-hex=%zz&g+h=plus-in-name&i%2Bj=encoded-plus-in-name&k%26l=ampersand-in-name&o%3Dp=equals-in-name"`<br>`$_GET` = `{"plus":"a b","space":"a b","encoded-plus":"a+b","ampersand":"a&b","equals":"a=b","bare-equals":"a=b","percent":"a%20b","cut-short":"100%","not-hex":"%zz","g_h":"plus-in-name","i+j":"encoded-plus-in-name","k&l":"ampersand-in-name","o=p":"equals-in-name"}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"plus=a+b&space=a%20b&encoded-plus=a%2Bb&ampersand=a%26b&equals=a%3Db&bare-equals=a=b&percent=a%2520b&cut-short=100%&not-hex=%zz&g+h=plus-in-name&i%2Bj=encoded-plus-in-name&k%26l=ampersand-in-name&o%3Dp=equals-in-name"`<br>`$_GET` = `{"plus":"a b","space":"a b","encoded-plus":"a+b","ampersand":"a&b","equals":"a=b","bare-equals":"a=b","percent":"a%20b","cut-short":"100%","not-hex":"%zz","g_h":"plus-in-name","i+j":"encoded-plus-in-name","k&l":"ampersand-in-name","o=p":"equals-in-name"}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"plus=a+b&space=a%20b&encoded-plus=a%2Bb&ampersand=a%26b&equals=a%3Db&bare-equals=a=b&percent=a%2520b&cut-short=100%&not-hex=%zz&g+h=plus-in-name&i%2Bj=encoded-plus-in-name&k%26l=ampersand-in-name&o%3Dp=equals-in-name"`<br>`$_GET` = `{"plus":"a b","space":"a b","encoded-plus":"a+b","ampersand":"a&b","equals":"a=b","bare-equals":"a=b","percent":"a%20b","cut-short":"100%","not-hex":"%zz","g_h":"plus-in-name","i+j":"encoded-plus-in-name","k&l":"ampersand-in-name","o=p":"equals-in-name"}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"plus=a+b&space=a%20b&encoded-plus=a%2Bb&ampersand=a%26b&equals=a%3Db&bare-equals=a=b&percent=a%2520b&cut-short=100%&not-hex=%zz&g+h=plus-in-name&i%2Bj=encoded-plus-in-name&k%26l=ampersand-in-name&o%3Dp=equals-in-name"`<br>`$_GET` = `{"plus":"a b","space":"a b","encoded-plus":"a+b","ampersand":"a&b","equals":"a=b","bare-equals":"a=b","percent":"a%20b","cut-short":"100%","not-hex":"%zz","g_h":"plus-in-name","i+j":"encoded-plus-in-name","k&l":"ampersand-in-name","o=p":"equals-in-name"}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"plus=a+b&space=a%20b&encoded-plus=a%2Bb&ampersand=a%26b&equals=a%3Db&bare-equals=a=b&percent=a%2520b&cut-short=100%&not-hex=%zz&g+h=plus-in-name&i%2Bj=encoded-plus-in-name&k%26l=ampersand-in-name&o%3Dp=equals-in-name"`<br>`$_GET` = `{"plus":"a b","space":"a b","encoded-plus":"a+b","ampersand":"a&b","equals":"a=b","bare-equals":"a=b","percent":"a%20b","cut-short":"100%","not-hex":"%zz","g_h":"plus-in-name","i+j":"encoded-plus-in-name","k&l":"ampersand-in-name","o=p":"equals-in-name"}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload raw_query` = `"plus=a+b&space=a%20b&encoded-plus=a%2Bb&ampersand=a%26b&equals=a%3Db&bare-equals=a=b&percent=a%2520b&cut-short=100%&not-hex=%zz&g+h=plus-in-name&i%2Bj=encoded-plus-in-name&k%26l=ampersand-in-name&o%3Dp=equals-in-name"`<br>`parse_str() of the query string` = `{"plus":"a b","space":"a b","encoded-plus":"a+b","ampersand":"a&b","equals":"a=b","bare-equals":"a=b","percent":"a%20b","cut-short":"100%","not-hex":"%zz","g_h":"plus-in-name","i+j":"encoded-plus-in-name","k&l":"ampersand-in-name","o=p":"equals-in-name"}`<br>`route from the query string` = `{"plus":"a b","space":"a b","encoded-plus":"a+b","ampersand":"a&b","equals":"a=b","bare-equals":"a=b","percent":"a%20b","cut-short":"100%","not-hex":"%zz","g_h":"plus-in-name","i+j":"encoded-plus-in-name","k&l":"ampersand-in-name","o=p":"equals-in-name"}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload raw_query` = `"plus=a+b&space=a%20b&encoded-plus=a%2Bb&ampersand=a%26b&equals=a%3Db&bare-equals=a=b&percent=a%2520b&cut-short=100%&not-hex=%zz&g+h=plus-in-name&i%2Bj=encoded-plus-in-name&k%26l=ampersand-in-name&o%3Dp=equals-in-name"`<br>`parse_str() of the query string` = `{"plus":"a b","space":"a b","encoded-plus":"a+b","ampersand":"a&b","equals":"a=b","bare-equals":"a=b","percent":"a%20b","cut-short":"100%","not-hex":"%zz","g_h":"plus-in-name","i+j":"encoded-plus-in-name","k&l":"ampersand-in-name","o=p":"equals-in-name"}`<br>`route from the query string` = `{"plus":"a b","space":"a b","encoded-plus":"a+b","ampersand":"a&b","equals":"a=b","bare-equals":"a=b","percent":"a%20b","cut-short":"100%","not-hex":"%zz","g_h":"plus-in-name","i+j":"encoded-plus-in-name","k&l":"ampersand-in-name","o=p":"equals-in-name"}` |

### Results for `form-encoding`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"plus":"a b","space":"a b","encoded-plus":"a+b","ampersand":"a&b","equals":"a=b","bare-equals":"a=b","percent":"a%20b","cut-short":"100%","not-hex":"%zz","g_h":"plus-in-name","i+j":"encoded-plus-in-name","k&l":"ampersand-in-name","o=p":"equals-in-name"}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"plus":"a b","space":"a b","encoded-plus":"a+b","ampersand":"a&b","equals":"a=b","bare-equals":"a=b","percent":"a%20b","cut-short":"100%","not-hex":"%zz","g_h":"plus-in-name","i+j":"encoded-plus-in-name","k&l":"ampersand-in-name","o=p":"equals-in-name"}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"plus":"a b","space":"a b","encoded-plus":"a+b","ampersand":"a&b","equals":"a=b","bare-equals":"a=b","percent":"a%20b","cut-short":"100%","not-hex":"%zz","g_h":"plus-in-name","i+j":"encoded-plus-in-name","k&l":"ampersand-in-name","o=p":"equals-in-name"}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"plus":"a b","space":"a b","encoded-plus":"a+b","ampersand":"a&b","equals":"a=b","bare-equals":"a=b","percent":"a%20b","cut-short":"100%","not-hex":"%zz","g_h":"plus-in-name","i+j":"encoded-plus-in-name","k&l":"ampersand-in-name","o=p":"equals-in-name"}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"plus":"a b","space":"a b","encoded-plus":"a+b","ampersand":"a&b","equals":"a=b","bare-equals":"a=b","percent":"a%20b","cut-short":"100%","not-hex":"%zz","g_h":"plus-in-name","i+j":"encoded-plus-in-name","k&l":"ampersand-in-name","o=p":"equals-in-name"}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"plus":"a b","space":"a b","encoded-plus":"a+b","ampersand":"a&b","equals":"a=b","bare-equals":"a=b","percent":"a%20b","cut-short":"100%","not-hex":"%zz","g_h":"plus-in-name","i+j":"encoded-plus-in-name","k&l":"ampersand-in-name","o=p":"equals-in-name"}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"plus":"a b","space":"a b","encoded-plus":"a+b","ampersand":"a&b","equals":"a=b","bare-equals":"a=b","percent":"a%20b","cut-short":"100%","not-hex":"%zz","g_h":"plus-in-name","i+j":"encoded-plus-in-name","k&l":"ampersand-in-name","o=p":"equals-in-name"}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"plus":"a b","space":"a b","encoded-plus":"a+b","ampersand":"a&b","equals":"a=b","bare-equals":"a=b","percent":"a%20b","cut-short":"100%","not-hex":"%zz","g_h":"plus-in-name","i+j":"encoded-plus-in-name","k&l":"ampersand-in-name","o=p":"equals-in-name"}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"plus":"a b","space":"a b","encoded-plus":"a+b","ampersand":"a&b","equals":"a=b","bare-equals":"a=b","percent":"a%20b","cut-short":"100%","not-hex":"%zz","g_h":"plus-in-name","i+j":"encoded-plus-in-name","k&l":"ampersand-in-name","o=p":"equals-in-name"}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"plus":"a b","space":"a b","encoded-plus":"a+b","ampersand":"a&b","equals":"a=b","bare-equals":"a=b","percent":"a%20b","cut-short":"100%","not-hex":"%zz","g_h":"plus-in-name","i+j":"encoded-plus-in-name","k&l":"ampersand-in-name","o=p":"equals-in-name"}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"plus":"a b","space":"a b","encoded-plus":"a+b","ampersand":"a&b","equals":"a=b","bare-equals":"a=b","percent":"a%20b","cut-short":"100%","not-hex":"%zz","g_h":"plus-in-name","i+j":"encoded-plus-in-name","k&l":"ampersand-in-name","o=p":"equals-in-name"}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"plus":"a b","space":"a b","encoded-plus":"a+b","ampersand":"a&b","equals":"a=b","bare-equals":"a=b","percent":"a%20b","cut-short":"100%","not-hex":"%zz","g_h":"plus-in-name","i+j":"encoded-plus-in-name","k&l":"ampersand-in-name","o=p":"equals-in-name"}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `roadrunner-8.5` | `HTTP/1.1 400 Bad Request` | no |  |
| `roadrunner-8.6` | `HTTP/1.1 400 Bad Request` | no |  |

### Results for `multipart-encoding`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"plus":"a b","space":"a b","encoded-plus":"a+b","ampersand":"a&b","equals":"a=b","bare-equals":"a=b","percent":"a%20b","cut-short":"100%","not-hex":"%zz","g_h":"plus-in-name","i+j":"encoded-plus-in-name","k&l":"ampersand-in-name","o=p":"equals-in-name"}`<br>`route from the fields sent` = `"same as $_POST"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"plus":"a b","space":"a b","encoded-plus":"a+b","ampersand":"a&b","equals":"a=b","bare-equals":"a=b","percent":"a%20b","cut-short":"100%","not-hex":"%zz","g_h":"plus-in-name","i+j":"encoded-plus-in-name","k&l":"ampersand-in-name","o=p":"equals-in-name"}`<br>`route from the fields sent` = `"same as $_POST"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"plus":"a b","space":"a b","encoded-plus":"a+b","ampersand":"a&b","equals":"a=b","bare-equals":"a=b","percent":"a%20b","cut-short":"100%","not-hex":"%zz","g_h":"plus-in-name","i+j":"encoded-plus-in-name","k&l":"ampersand-in-name","o=p":"equals-in-name"}`<br>`route from the fields sent` = `"same as $_POST"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"plus":"a b","space":"a b","encoded-plus":"a+b","ampersand":"a&b","equals":"a=b","bare-equals":"a=b","percent":"a%20b","cut-short":"100%","not-hex":"%zz","g_h":"plus-in-name","i+j":"encoded-plus-in-name","k&l":"ampersand-in-name","o=p":"equals-in-name"}`<br>`route from the fields sent` = `"same as $_POST"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"plus":"a b","space":"a b","encoded-plus":"a+b","ampersand":"a&b","equals":"a=b","bare-equals":"a=b","percent":"a%20b","cut-short":"100%","not-hex":"%zz","g_h":"plus-in-name","i+j":"encoded-plus-in-name","k&l":"ampersand-in-name","o=p":"equals-in-name"}`<br>`route from the fields sent` = `"same as $_POST"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"plus":"a b","space":"a b","encoded-plus":"a+b","ampersand":"a&b","equals":"a=b","bare-equals":"a=b","percent":"a%20b","cut-short":"100%","not-hex":"%zz","g_h":"plus-in-name","i+j":"encoded-plus-in-name","k&l":"ampersand-in-name","o=p":"equals-in-name"}`<br>`route from the fields sent` = `"same as $_POST"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"plus":"a b","space":"a b","encoded-plus":"a+b","ampersand":"a&b","equals":"a=b","bare-equals":"a=b","percent":"a%20b","cut-short":"100%","not-hex":"%zz","g_h":"plus-in-name","i+j":"encoded-plus-in-name","k&l":"ampersand-in-name","o=p":"equals-in-name"}`<br>`route from the fields sent` = `"same as $_POST"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"plus":"a b","space":"a b","encoded-plus":"a+b","ampersand":"a&b","equals":"a=b","bare-equals":"a=b","percent":"a%20b","cut-short":"100%","not-hex":"%zz","g_h":"plus-in-name","i+j":"encoded-plus-in-name","k&l":"ampersand-in-name","o=p":"equals-in-name"}`<br>`route from the fields sent` = `"same as $_POST"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"plus":"a b","space":"a b","encoded-plus":"a+b","ampersand":"a&b","equals":"a=b","bare-equals":"a=b","percent":"a%20b","cut-short":"100%","not-hex":"%zz","g_h":"plus-in-name","i+j":"encoded-plus-in-name","k&l":"ampersand-in-name","o=p":"equals-in-name"}`<br>`route from the fields sent` = `"same as $_POST"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"plus":"a b","space":"a b","encoded-plus":"a+b","ampersand":"a&b","equals":"a=b","bare-equals":"a=b","percent":"a%20b","cut-short":"100%","not-hex":"%zz","g_h":"plus-in-name","i+j":"encoded-plus-in-name","k&l":"ampersand-in-name","o=p":"equals-in-name"}`<br>`route from the fields sent` = `"same as $_POST"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"plus":"a b","space":"a b","encoded-plus":"a+b","ampersand":"a&b","equals":"a=b","bare-equals":"a=b","percent":"a%20b","cut-short":"100%","not-hex":"%zz","g_h":"plus-in-name","i+j":"encoded-plus-in-name","k&l":"ampersand-in-name","o=p":"equals-in-name"}`<br>`route from the fields sent` = `"same as $_POST"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"plus":"a b","space":"a b","encoded-plus":"a+b","ampersand":"a&b","equals":"a=b","bare-equals":"a=b","percent":"a%20b","cut-short":"100%","not-hex":"%zz","g_h":"plus-in-name","i+j":"encoded-plus-in-name","k&l":"ampersand-in-name","o=p":"equals-in-name"}`<br>`route from the fields sent` = `"same as $_POST"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`compared` = `"nothing"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`compared` = `"nothing"` |

### Results for `query-odd-pairs`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"bare&=nameless&empty=&&last=one&"`<br>`$_GET` = `{"bare":"","empty":"","last":"one"}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"bare&=nameless&empty=&&last=one&"`<br>`$_GET` = `{"bare":"","empty":"","last":"one"}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"bare&=nameless&empty=&&last=one&"`<br>`$_GET` = `{"bare":"","empty":"","last":"one"}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"bare&=nameless&empty=&&last=one&"`<br>`$_GET` = `{"bare":"","empty":"","last":"one"}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"bare&=nameless&empty=&&last=one&"`<br>`$_GET` = `{"bare":"","empty":"","last":"one"}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"bare&=nameless&empty=&&last=one&"`<br>`$_GET` = `{"bare":"","empty":"","last":"one"}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"bare&=nameless&empty=&&last=one&"`<br>`$_GET` = `{"bare":"","empty":"","last":"one"}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"bare&=nameless&empty=&&last=one&"`<br>`$_GET` = `{"bare":"","empty":"","last":"one"}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"bare&=nameless&empty=&&last=one&"`<br>`$_GET` = `{"bare":"","empty":"","last":"one"}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"bare&=nameless&empty=&&last=one&"`<br>`$_GET` = `{"bare":"","empty":"","last":"one"}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"bare&=nameless&empty=&&last=one&"`<br>`$_GET` = `{"bare":"","empty":"","last":"one"}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"bare&=nameless&empty=&&last=one&"`<br>`$_GET` = `{"bare":"","empty":"","last":"one"}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload raw_query` = `"bare&=nameless&empty=&&last=one&"`<br>`parse_str() of the query string` = `{"bare":"","empty":"","last":"one"}`<br>`route from the query string` = `{"bare":"","empty":"","last":"one"}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload raw_query` = `"bare&=nameless&empty=&&last=one&"`<br>`parse_str() of the query string` = `{"bare":"","empty":"","last":"one"}`<br>`route from the query string` = `{"bare":"","empty":"","last":"one"}` |

### Results for `form-odd-pairs`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"bare":"","empty":"","last":"one"}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"bare":"","empty":"","last":"one"}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"bare":"","empty":"","last":"one"}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"bare":"","empty":"","last":"one"}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"bare":"","empty":"","last":"one"}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"bare":"","empty":"","last":"one"}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"bare":"","empty":"","last":"one"}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"bare":"","empty":"","last":"one"}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"bare":"","empty":"","last":"one"}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"bare":"","empty":"","last":"one"}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"bare":"","empty":"","last":"one"}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"bare":"","empty":"","last":"one"}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`compared` = `"nothing"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`compared` = `"nothing"` |

### Results for `multipart-odd-pairs`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"bare":"","empty":"","last":"one"}`<br>`route from the fields sent` = `"same as $_POST"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"bare":"","empty":"","last":"one"}`<br>`route from the fields sent` = `"same as $_POST"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"bare":"","empty":"","last":"one"}`<br>`route from the fields sent` = `"same as $_POST"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"bare":"","empty":"","last":"one"}`<br>`route from the fields sent` = `"same as $_POST"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"bare":"","empty":"","last":"one"}`<br>`route from the fields sent` = `"same as $_POST"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"bare":"","empty":"","last":"one"}`<br>`route from the fields sent` = `"same as $_POST"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"bare":"","empty":"","last":"one"}`<br>`route from the fields sent` = `"same as $_POST"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"bare":"","empty":"","last":"one"}`<br>`route from the fields sent` = `"same as $_POST"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"bare":"","empty":"","last":"one"}`<br>`route from the fields sent` = `"same as $_POST"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"bare":"","empty":"","last":"one"}`<br>`route from the fields sent` = `"same as $_POST"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"bare":"","empty":"","last":"one"}`<br>`route from the fields sent` = `"same as $_POST"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"bare":"","empty":"","last":"one"}`<br>`route from the fields sent` = `"same as $_POST"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`compared` = `"nothing"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`compared` = `"nothing"` |

### Results for `query-nul-bytes`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"nu%00l=in-name&value=in%00value"`<br>`$_GET` = `{"nu":"in-name","value":"in\\x00value"}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"nu%00l=in-name&value=in%00value"`<br>`$_GET` = `{"nu":"in-name","value":"in\\x00value"}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"nu%00l=in-name&value=in%00value"`<br>`$_GET` = `{"nu":"in-name","value":"in\\x00value"}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"nu%00l=in-name&value=in%00value"`<br>`$_GET` = `{"nu":"in-name","value":"in\\x00value"}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"nu%00l=in-name&value=in%00value"`<br>`$_GET` = `{"nu":"in-name","value":"in\\x00value"}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"nu%00l=in-name&value=in%00value"`<br>`$_GET` = `{"nu":"in-name","value":"in\\x00value"}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"nu%00l=in-name&value=in%00value"`<br>`$_GET` = `{"nu":"in-name","value":"in\\x00value"}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"nu%00l=in-name&value=in%00value"`<br>`$_GET` = `{"nu":"in-name","value":"in\\x00value"}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"nu%00l=in-name&value=in%00value"`<br>`$_GET` = `{"nu":"in-name","value":"in\\x00value"}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"nu%00l=in-name&value=in%00value"`<br>`$_GET` = `{"nu":"in-name","value":"in\\x00value"}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"nu%00l=in-name&value=in%00value"`<br>`$_GET` = `{"nu":"in-name","value":"in\\x00value"}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"nu%00l=in-name&value=in%00value"`<br>`$_GET` = `{"nu":"in-name","value":"in\\x00value"}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload raw_query` = `"nu%00l=in-name&value=in%00value"`<br>`parse_str() of the query string` = `{"nu":"in-name","value":"in\\x00value"}`<br>`route from the query string` = `{"nu":"in-name","value":"in\\x00value"}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload raw_query` = `"nu%00l=in-name&value=in%00value"`<br>`parse_str() of the query string` = `{"nu":"in-name","value":"in\\x00value"}`<br>`route from the query string` = `{"nu":"in-name","value":"in\\x00value"}` |

### Results for `form-nul-bytes`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"nu":"in-name","value":"in\\x00value"}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"nu":"in-name","value":"in\\x00value"}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"nu":"in-name","value":"in\\x00value"}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"nu":"in-name","value":"in\\x00value"}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"nu":"in-name","value":"in\\x00value"}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"nu":"in-name","value":"in\\x00value"}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"nu":"in-name","value":"in\\x00value"}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"nu":"in-name","value":"in\\x00value"}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"nu":"in-name","value":"in\\x00value"}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"nu":"in-name","value":"in\\x00value"}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"nu":"in-name","value":"in\\x00value"}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"nu":"in-name","value":"in\\x00value"}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`compared` = `"nothing"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`compared` = `"nothing"` |

### Results for `multipart-nul-bytes`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"nu":"in-name","value":"in\\x00value"}`<br>`route from the fields sent` = `"same as $_POST"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"nu":"in-name","value":"in\\x00value"}`<br>`route from the fields sent` = `"same as $_POST"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"nu":"in-name","value":"in\\x00value"}`<br>`route from the fields sent` = `"same as $_POST"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"nu":"in-name","value":"in\\x00value"}`<br>`route from the fields sent` = `"same as $_POST"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"nu":"in-name","value":"in\\x00value"}`<br>`route from the fields sent` = `"same as $_POST"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"nu":"in-name","value":"in\\x00value"}`<br>`route from the fields sent` = `"same as $_POST"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"nu":"in-name","value":"in\\x00value"}`<br>`route from the fields sent` = `"same as $_POST"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"nu":"in-name","value":"in\\x00value"}`<br>`route from the fields sent` = `"same as $_POST"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"nu":"in-name","value":"in\\x00value"}`<br>`route from the fields sent` = `"same as $_POST"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"nu":"in-name","value":"in\\x00value"}`<br>`route from the fields sent` = `"same as $_POST"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"nu":"in-name","value":"in\\x00value"}`<br>`route from the fields sent` = `"same as $_POST"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"nu":"in-name","value":"in\\x00value"}`<br>`route from the fields sent` = `"same as $_POST"` |
| `roadrunner-8.5` | `HTTP/1.1 400 Bad Request` | no |  |
| `roadrunner-8.6` | `HTTP/1.1 400 Bad Request` | no |  |

### Results for `query-invalid-utf8`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"%FFname=in-name&value=in%FFvalue&pair=%C3%28"`<br>`$_GET` = `{"\\xFFname":"in-name","value":"in\\xFFvalue","pair":"\\xC3("}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"%FFname=in-name&value=in%FFvalue&pair=%C3%28"`<br>`$_GET` = `{"\\xFFname":"in-name","value":"in\\xFFvalue","pair":"\\xC3("}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"%FFname=in-name&value=in%FFvalue&pair=%C3%28"`<br>`$_GET` = `{"\\xFFname":"in-name","value":"in\\xFFvalue","pair":"\\xC3("}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"%FFname=in-name&value=in%FFvalue&pair=%C3%28"`<br>`$_GET` = `{"\\xFFname":"in-name","value":"in\\xFFvalue","pair":"\\xC3("}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"%FFname=in-name&value=in%FFvalue&pair=%C3%28"`<br>`$_GET` = `{"\\xFFname":"in-name","value":"in\\xFFvalue","pair":"\\xC3("}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"%FFname=in-name&value=in%FFvalue&pair=%C3%28"`<br>`$_GET` = `{"\\xFFname":"in-name","value":"in\\xFFvalue","pair":"\\xC3("}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"%FFname=in-name&value=in%FFvalue&pair=%C3%28"`<br>`$_GET` = `{"\\xFFname":"in-name","value":"in\\xFFvalue","pair":"\\xC3("}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"%FFname=in-name&value=in%FFvalue&pair=%C3%28"`<br>`$_GET` = `{"\\xFFname":"in-name","value":"in\\xFFvalue","pair":"\\xC3("}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"%FFname=in-name&value=in%FFvalue&pair=%C3%28"`<br>`$_GET` = `{"\\xFFname":"in-name","value":"in\\xFFvalue","pair":"\\xC3("}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"%FFname=in-name&value=in%FFvalue&pair=%C3%28"`<br>`$_GET` = `{"\\xFFname":"in-name","value":"in\\xFFvalue","pair":"\\xC3("}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"%FFname=in-name&value=in%FFvalue&pair=%C3%28"`<br>`$_GET` = `{"\\xFFname":"in-name","value":"in\\xFFvalue","pair":"\\xC3("}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['QUERY_STRING']` = `"%FFname=in-name&value=in%FFvalue&pair=%C3%28"`<br>`$_GET` = `{"\\xFFname":"in-name","value":"in\\xFFvalue","pair":"\\xC3("}`<br>`parse_str() of the query string` = `"same as $_GET"`<br>`route from the query string` = `"same as $_GET"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload raw_query` = `"%FFname=in-name&value=in%FFvalue&pair=%C3%28"`<br>`parse_str() of the query string` = `{"\\xFFname":"in-name","value":"in\\xFFvalue","pair":"\\xC3("}`<br>`route from the query string` = `{"\\xFFname":"in-name","value":"in\\xFFvalue","pair":"\\xC3("}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload raw_query` = `"%FFname=in-name&value=in%FFvalue&pair=%C3%28"`<br>`parse_str() of the query string` = `{"\\xFFname":"in-name","value":"in\\xFFvalue","pair":"\\xC3("}`<br>`route from the query string` = `{"\\xFFname":"in-name","value":"in\\xFFvalue","pair":"\\xC3("}` |

### Results for `form-invalid-utf8`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"\\xFFname":"in-name","value":"in\\xFFvalue","pair":"\\xC3("}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"\\xFFname":"in-name","value":"in\\xFFvalue","pair":"\\xC3("}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"\\xFFname":"in-name","value":"in\\xFFvalue","pair":"\\xC3("}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"\\xFFname":"in-name","value":"in\\xFFvalue","pair":"\\xC3("}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"\\xFFname":"in-name","value":"in\\xFFvalue","pair":"\\xC3("}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"\\xFFname":"in-name","value":"in\\xFFvalue","pair":"\\xC3("}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"\\xFFname":"in-name","value":"in\\xFFvalue","pair":"\\xC3("}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"\\xFFname":"in-name","value":"in\\xFFvalue","pair":"\\xC3("}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"\\xFFname":"in-name","value":"in\\xFFvalue","pair":"\\xC3("}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"\\xFFname":"in-name","value":"in\\xFFvalue","pair":"\\xC3("}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"\\xFFname":"in-name","value":"in\\xFFvalue","pair":"\\xC3("}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"\\xFFname":"in-name","value":"in\\xFFvalue","pair":"\\xC3("}`<br>`parse_str() of php://input` = `"same as $_POST"`<br>`route from php://input` = `"same as $_POST"` |
| `roadrunner-8.5` | `HTTP/1.1 500 Internal Server Error` | no |  |
| `roadrunner-8.6` | `HTTP/1.1 500 Internal Server Error` | no |  |

### Results for `multipart-invalid-utf8`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"\\xFFname":"in-name","value":"in\\xFFvalue","pair":"\\xC3("}`<br>`route from the fields sent` = `"same as $_POST"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"\\xFFname":"in-name","value":"in\\xFFvalue","pair":"\\xC3("}`<br>`route from the fields sent` = `"same as $_POST"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"\\xFFname":"in-name","value":"in\\xFFvalue","pair":"\\xC3("}`<br>`route from the fields sent` = `"same as $_POST"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"\\xFFname":"in-name","value":"in\\xFFvalue","pair":"\\xC3("}`<br>`route from the fields sent` = `"same as $_POST"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"\\xFFname":"in-name","value":"in\\xFFvalue","pair":"\\xC3("}`<br>`route from the fields sent` = `"same as $_POST"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"\\xFFname":"in-name","value":"in\\xFFvalue","pair":"\\xC3("}`<br>`route from the fields sent` = `"same as $_POST"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"\\xFFname":"in-name","value":"in\\xFFvalue","pair":"\\xC3("}`<br>`route from the fields sent` = `"same as $_POST"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"\\xFFname":"in-name","value":"in\\xFFvalue","pair":"\\xC3("}`<br>`route from the fields sent` = `"same as $_POST"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"\\xFFname":"in-name","value":"in\\xFFvalue","pair":"\\xC3("}`<br>`route from the fields sent` = `"same as $_POST"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"\\xFFname":"in-name","value":"in\\xFFvalue","pair":"\\xC3("}`<br>`route from the fields sent` = `"same as $_POST"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"\\xFFname":"in-name","value":"in\\xFFvalue","pair":"\\xC3("}`<br>`route from the fields sent` = `"same as $_POST"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_POST` = `{"\\xFFname":"in-name","value":"in\\xFFvalue","pair":"\\xC3("}`<br>`route from the fields sent` = `"same as $_POST"` |
| `roadrunner-8.5` | `HTTP/1.1 500 Internal Server Error` | no |  |
| `roadrunner-8.6` | `HTTP/1.1 500 Internal Server Error` | no |  |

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
| `frankenphp-worker-8.5` | 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20, 21, 22, 23, 24, 25, 26, 27, 28, 29, 30, 31, 32, 33, 34, 35, 36, 37, 38, 39, 40, 41, 42, 43, 44, 45, 46, 47, 48, 49 | nothing |
| `frankenphp-worker-8.6` | 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20, 21, 22, 23, 24, 25, 26, 27, 28, 29, 30, 31, 32, 33, 34, 35, 36, 37, 38, 39, 40, 41, 42, 43, 44, 45, 46, 47, 48, 49 | nothing |
| `nginx-fpm-8.5` | no worker script | `getallheaders()['Content-Length']` = `""`<br>`getallheaders()['Content-Type']` = `""` |
| `nginx-fpm-8.6` | no worker script | `getallheaders()['Content-Length']` = `""`<br>`getallheaders()['Content-Type']` = `""` |
| `php-builtin-8.5` | no worker script | nothing |
| `php-builtin-8.6` | no worker script | nothing |
| `roadrunner-8.5` | 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20, 21, 22, 23, 24, 25, 26, 27, 28, 29, 30, 31, 32, 33, 34, 35, 36, 37, 38, 39 | nothing |
| `roadrunner-8.6` | 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20, 21, 22, 23, 24, 25, 26, 27, 28, 29, 30, 31, 32, 33, 34, 35, 36, 37, 38, 39 | nothing |

<!-- /results -->

## What the results show

**No comparison found a difference.** On the built-in server, nginx with PHP-FPM, both Apache setups and both
FrankenPHP modes, every result of `parse_str()` was identical to the superglobal. That covers 960 comparisons.
Each of the 12 targets made 80: two for each of the 16 query strings, two for each of the 16 URL-encoded bodies
and one for each of the 16 multipart bodies. Of the 960, 384 gave `parse_str()` the input as it arrived and 576
took the route. The rest of this section calls these servers the six servers.

**One array for each group.** On the six servers the query string, the URL-encoded body and the multipart body
of a group gave the same array as each other, for all 16 groups. PHP 8.5 and PHP 8.6 gave the same results on
every server.

**The `encoding` group.** The superglobals and `parse_str()` both gave the following.

- `+` and `%20` each arrived as a space. `%2B` arrived as a plus sign.
- `%26` and `%3D` arrived as an ampersand and an equals sign, in a value and in a name. The names arrived as the
  keys `k&l` and `o=p`.
- A value kept an equals sign sent as itself. `bare-equals=a=b` arrived as `a=b`.
- `%2520` arrived as the text `%20`. A percent sign that no two hex digits follow arrived as sent, in `100%` and
  in `%zz`.
- `g+h` as a name arrived as the key `g_h`. `i%2Bj` arrived as the key `i+j`.

**The `odd-pairs` group.** A pair with no equals sign arrived with an empty string as its value. The pair with
an empty name did not arrive. The two ampersands together and the ampersand at the end added nothing.

**The `nul-bytes` group.** A name was cut at its NUL byte, so `nu%00l` arrived as the key `nu`. A value kept its
NUL byte.

**The `invalid-utf8` group.** The bytes arrived as sent, in the name and in both values.

**RoadRunner, query strings.** For all 16 query strings, `parse_str()` and the route each gave, from
`raw_query`, the array that `$_GET` held on the six servers.

**RoadRunner, form bodies.** RoadRunner answered ten of the 32 form requests itself, and PHP did not run.

- It answered `400 Bad Request` to both bodies of `index-then-empty`, `value-then-array` and `array-then-value`,
  as in the `array-names` case.
- It answered `400 Bad Request` to the URL-encoded body of `encoding`, with the body
  `serve_http: invalid URL escape "%"`, and to the multipart body of `nul-bytes`, with a body that starts
  `serve_http: malformed MIME header line`.
- It answered `500 Internal Server Error` with an empty body to both bodies of `invalid-utf8`.

**Carried over or added.** No worker reported query or form values that the request did not carry. On nginx with
PHP-FPM, `getallheaders()` reported `Content-Type` and `Content-Length` with empty values on the requests that
sent neither.

**For the decision.** On the six servers, `parse_str()` of pairs encoded with `rawurlencode()` gave what `$_GET`
and `$_POST` held for every group sent here, from a query string, a URL-encoded body and a multipart body. Under
RoadRunner the same route on `raw_query` gave the array that the six servers hold in `$_GET`.