# multipart-parts

## The question

What do PHP and each server make of the parts of a multipart body, and what does `$_FILES` hold?

## Why it matters

The `matter/http` component will have its own multipart reader, and its results have to match PHP's where PHP
has already parsed the form. The design for uploaded files rests on what `$_FILES` holds, and it places each
file by running PHP's naming rules over the file's field name with `parse_str()`. The answer shows how PHP
classifies a part, how it names and places a file, what it does with a filename and a temporary file, and what
happens at its limits and with a malformed body.

## Method

`test.php` writes each request below to a TCP socket on every server. Every line shown ends with CRLF, and a
blank line follows the last header. The body follows the blank line, and each of its lines ends with CRLF.
[test.php](test.php) defines the requests, and the list below is generated from it. A byte that is not printable
ASCII is shown as `\xNN`. Where a request repeats one byte 64 times or more, the list shows the byte and a
count. Where it holds many parts of one form, the list shows the first two and the last two.

The case runs on the 14 default targets and on RoadRunner with `http.raw_body` on. It sends 43 bodies, each with
`POST` and with `PUT`.

For `POST` the probe reports `$_POST` and `$_FILES`. For `PUT` it calls `request_parse_body()` and reports the
fields and the files that the call returned, or the exception it threw. It reports a string of more than 200
bytes as its length, and an array of more than 30 entries as its count and its last name.

The probe reports these signs that a script can see.

- **`error_get_last() at the start`.** The message of the last error, read before the probe does anything else.
- **Text before the report.** With `display_errors` on, PHP writes a warning into the response. The Response
  column quotes any text that came before the probe's report.

For each temporary file the probe reports whether the file exists, what `is_uploaded_file()` says, and its
length. It also leaves the paths in a file. The next request reads that file and reports whether each temporary
file of the request before still exists.

[names.php](names.php) holds 19 groups of field names. A request for a group sends each name twice, as a text
field and then as a file. Both carry the position of the name in the group: the field as its value, and the file
as its filename, such as `2.txt`. The probe turns the files into a tree with one entry for each file, whose
value is that number. It compares the tree with the text fields under `===`, and with what `parse_str()` gives
for the same names and numbers. Where `parse_str()` gives something other than the tree, the probe reports what
it gave.

RoadRunner fills no superglobal. The results list the `parsed` and `uploads` fields of its payload, and the
probe reports the payload body where RoadRunner parsed it and it is 300 bytes or less, and its length otherwise.
RoadRunner's JSON lists names in sorted order.

<!-- requests -->

### `baseline`

A well-formed request, sent first. The PHP version and SAPI in the servers table are read from its report.

```http
GET /multipart-parts/probe.php HTTP/1.1
Host: research.test
X-Baseline: 1
Connection: close

```

### `post-kinds`

A part with a name only, a part with a filename, and a part with a name only that carries its own `Content-Type`. Sent with `POST`.

```http
POST /multipart-parts/probe.php HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 317
Connection: close

--research
Content-Disposition: form-data; name="title"

plain
--research
Content-Disposition: form-data; name="upload"; filename="note.txt"
Content-Type: text/plain

file content
--research
Content-Disposition: form-data; name="typed"
Content-Type: text/plain; charset=utf-8

typed value
--research--
```

### `post-empty-filename`

A part with an empty filename and no content, as a browser sends for a file input with no file chosen. A plain field follows. Sent with `POST`.

```http
POST /multipart-parts/probe.php HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 197
Connection: close

--research
Content-Disposition: form-data; name="upload"; filename=""
Content-Type: application/octet-stream


--research
Content-Disposition: form-data; name="after"

plain
--research--
```

### `post-empty-file`

A part with a filename and no content. A plain field follows. Sent with `POST`.

```http
POST /multipart-parts/probe.php HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 192
Connection: close

--research
Content-Disposition: form-data; name="upload"; filename="empty.txt"
Content-Type: text/plain


--research
Content-Disposition: form-data; name="after"

plain
--research--
```

### `post-no-name-field`

A part with no name and no filename. A plain field follows. Sent with `POST`.

```http
POST /multipart-parts/probe.php HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 137
Connection: close

--research
Content-Disposition: form-data

nameless
--research
Content-Disposition: form-data; name="after"

plain
--research--
```

### `post-no-name-file`

A part with a filename and no name. A plain field follows. Sent with `POST`.

```http
POST /multipart-parts/probe.php HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 190
Connection: close

--research
Content-Disposition: form-data; filename="orphan.txt"
Content-Type: text/plain

file content
--research
Content-Disposition: form-data; name="after"

plain
--research--
```

### `post-field-and-file`

One name used for a text field and then for a file. Sent with `POST`.

```http
POST /multipart-parts/probe.php HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 190
Connection: close

--research
Content-Disposition: form-data; name="x"

text
--research
Content-Disposition: form-data; name="x"; filename="x.txt"
Content-Type: text/plain

file content
--research--
```

### `post-repeated`

The names of the `repeated` group of [names.php](names.php). Each is sent as a text field and then as a file, and both carry the position of the name in the group. Sent with `POST`.

```http
POST /multipart-parts/probe.php HTTP/1.1
Host: research.test
X-Group: repeated
Content-Type: multipart/form-data; boundary=research
Content-Length: 360
Connection: close

--research
Content-Disposition: form-data; name="r"

1
--research
Content-Disposition: form-data; name="r"; filename="1.txt"
Content-Type: text/plain

file content
--research
Content-Disposition: form-data; name="r"

2
--research
Content-Disposition: form-data; name="r"; filename="2.txt"
Content-Type: text/plain

file content
--research--
```

### `post-list-two`

The names of the `list-two` group of [names.php](names.php). Each is sent as a text field and then as a file, and both carry the position of the name in the group. Sent with `POST`.

```http
POST /multipart-parts/probe.php HTTP/1.1
Host: research.test
X-Group: list-two
Content-Type: multipart/form-data; boundary=research
Content-Length: 388
Connection: close

--research
Content-Disposition: form-data; name="photos[]"

1
--research
Content-Disposition: form-data; name="photos[]"; filename="1.txt"
Content-Type: text/plain

file content
--research
Content-Disposition: form-data; name="photos[]"

2
--research
Content-Disposition: form-data; name="photos[]"; filename="2.txt"
Content-Type: text/plain

file content
--research--
```

### `post-list-three`

The names of the `list-three` group of [names.php](names.php). Each is sent as a text field and then as a file, and both carry the position of the name in the group. Sent with `POST`.

```http
POST /multipart-parts/probe.php HTTP/1.1
Host: research.test
X-Group: list-three
Content-Type: multipart/form-data; boundary=research
Content-Length: 575
Connection: close

--research
Content-Disposition: form-data; name="photos[]"

1
--research
Content-Disposition: form-data; name="photos[]"; filename="1.txt"
Content-Type: text/plain

file content
--research
Content-Disposition: form-data; name="photos[]"

2
--research
Content-Disposition: form-data; name="photos[]"; filename="2.txt"
Content-Type: text/plain

file content
--research
Content-Disposition: form-data; name="photos[]"

3
--research
Content-Disposition: form-data; name="photos[]"; filename="3.txt"
Content-Type: text/plain

file content
--research--
```

### `post-nested`

The names of the `nested` group of [names.php](names.php). Each is sent as a text field and then as a file, and both carry the position of the name in the group. Sent with `POST`.

```http
POST /multipart-parts/probe.php HTTP/1.1
Host: research.test
X-Group: nested
Content-Type: multipart/form-data; boundary=research
Content-Length: 400
Connection: close

--research
Content-Disposition: form-data; name="doc[a][b]"

1
--research
Content-Disposition: form-data; name="doc[a][b]"; filename="1.txt"
Content-Type: text/plain

file content
--research
Content-Disposition: form-data; name="d[e][f][g][h]"

2
--research
Content-Disposition: form-data; name="d[e][f][g][h]"; filename="2.txt"
Content-Type: text/plain

file content
--research--
```

### `post-indexes`

The names of the `indexes` group of [names.php](names.php). Each is sent as a text field and then as a file, and both carry the position of the name in the group. Sent with `POST`.

```http
POST /multipart-parts/probe.php HTTP/1.1
Host: research.test
X-Group: indexes
Content-Type: multipart/form-data; boundary=research
Content-Length: 372
Connection: close

--research
Content-Disposition: form-data; name="i[0]"

1
--research
Content-Disposition: form-data; name="i[0]"; filename="1.txt"
Content-Type: text/plain

file content
--research
Content-Disposition: form-data; name="i[5]"

2
--research
Content-Disposition: form-data; name="i[5]"; filename="2.txt"
Content-Type: text/plain

file content
--research--
```

### `post-index-then-empty`

The names of the `index-then-empty` group of [names.php](names.php). Each is sent as a text field and then as a file, and both carry the position of the name in the group. Sent with `POST`.

```http
POST /multipart-parts/probe.php HTTP/1.1
Host: research.test
X-Group: index-then-empty
Content-Type: multipart/form-data; boundary=research
Content-Length: 370
Connection: close

--research
Content-Disposition: form-data; name="j[5]"

1
--research
Content-Disposition: form-data; name="j[5]"; filename="1.txt"
Content-Type: text/plain

file content
--research
Content-Disposition: form-data; name="j[]"

2
--research
Content-Disposition: form-data; name="j[]"; filename="2.txt"
Content-Type: text/plain

file content
--research--
```

### `post-keyed-lists`

The names of the `keyed-lists` group of [names.php](names.php). Each is sent as a text field and then as a file, and both carry the position of the name in the group. Sent with `POST`.

```http
POST /multipart-parts/probe.php HTTP/1.1
Host: research.test
X-Group: keyed-lists
Content-Type: multipart/form-data; boundary=research
Content-Length: 380
Connection: close

--research
Content-Disposition: form-data; name="k[][b]"

1
--research
Content-Disposition: form-data; name="k[][b]"; filename="1.txt"
Content-Type: text/plain

file content
--research
Content-Disposition: form-data; name="k[][b]"

2
--research
Content-Disposition: form-data; name="k[][b]"; filename="2.txt"
Content-Type: text/plain

file content
--research--
```

### `post-value-then-array`

The names of the `value-then-array` group of [names.php](names.php). Each is sent as a text field and then as a file, and both carry the position of the name in the group. Sent with `POST`.

```http
POST /multipart-parts/probe.php HTTP/1.1
Host: research.test
X-Group: value-then-array
Content-Type: multipart/form-data; boundary=research
Content-Length: 366
Connection: close

--research
Content-Disposition: form-data; name="w"

1
--research
Content-Disposition: form-data; name="w"; filename="1.txt"
Content-Type: text/plain

file content
--research
Content-Disposition: form-data; name="w[b]"

2
--research
Content-Disposition: form-data; name="w[b]"; filename="2.txt"
Content-Type: text/plain

file content
--research--
```

### `post-array-then-value`

The names of the `array-then-value` group of [names.php](names.php). Each is sent as a text field and then as a file, and both carry the position of the name in the group. Sent with `POST`.

```http
POST /multipart-parts/probe.php HTTP/1.1
Host: research.test
X-Group: array-then-value
Content-Type: multipart/form-data; boundary=research
Content-Length: 366
Connection: close

--research
Content-Disposition: form-data; name="x[b]"

1
--research
Content-Disposition: form-data; name="x[b]"; filename="1.txt"
Content-Type: text/plain

file content
--research
Content-Disposition: form-data; name="x"

2
--research
Content-Disposition: form-data; name="x"; filename="2.txt"
Content-Type: text/plain

file content
--research--
```

### `post-names`

The names of the `names` group of [names.php](names.php). Each is sent as a text field and then as a file, and both carry the position of the name in the group. Sent with `POST`.

```http
POST /multipart-parts/probe.php HTTP/1.1
Host: research.test
X-Group: names
Content-Type: multipart/form-data; boundary=research
Content-Length: 903
Connection: close

--research
Content-Disposition: form-data; name="a.b"

1
--research
Content-Disposition: form-data; name="a.b"; filename="1.txt"
Content-Type: text/plain

file content
--research
Content-Disposition: form-data; name="c d"

2
--research
Content-Disposition: form-data; name="c d"; filename="2.txt"
Content-Type: text/plain

file content
--research
Content-Disposition: form-data; name=" e"

3
--research
Content-Disposition: form-data; name=" e"; filename="3.txt"
Content-Type: text/plain

file content
--research
Content-Disposition: form-data; name="f[g"

4
--research
Content-Disposition: form-data; name="f[g"; filename="4.txt"
Content-Type: text/plain

file content
--research
Content-Disposition: form-data; name="h[i.j]"

5
--research
Content-Disposition: form-data; name="h[i.j]"; filename="5.txt"
Content-Type: text/plain

file content
--research--
```

### `post-collision`

The names of the `collision` group of [names.php](names.php). Each is sent as a text field and then as a file, and both carry the position of the name in the group. Sent with `POST`.

```http
POST /multipart-parts/probe.php HTTP/1.1
Host: research.test
X-Group: collision
Content-Type: multipart/form-data; boundary=research
Content-Length: 722
Connection: close

--research
Content-Disposition: form-data; name="m.n"

1
--research
Content-Disposition: form-data; name="m.n"; filename="1.txt"
Content-Type: text/plain

file content
--research
Content-Disposition: form-data; name="m_n"

2
--research
Content-Disposition: form-data; name="m_n"; filename="2.txt"
Content-Type: text/plain

file content
--research
Content-Disposition: form-data; name="m n"

3
--research
Content-Disposition: form-data; name="m n"; filename="3.txt"
Content-Type: text/plain

file content
--research
Content-Disposition: form-data; name="m[n"

4
--research
Content-Disposition: form-data; name="m[n"; filename="4.txt"
Content-Type: text/plain

file content
--research--
```

### `post-malformed`

The names of the `malformed` group of [names.php](names.php). Each is sent as a text field and then as a file, and both carry the position of the name in the group. Sent with `POST`.

```http
POST /multipart-parts/probe.php HTTP/1.1
Host: research.test
X-Group: malformed
Content-Type: multipart/form-data; boundary=research
Content-Length: 734
Connection: close

--research
Content-Disposition: form-data; name="m]n["

1
--research
Content-Disposition: form-data; name="m]n["; filename="1.txt"
Content-Type: text/plain

file content
--research
Content-Disposition: form-data; name="[o]"

2
--research
Content-Disposition: form-data; name="[o]"; filename="2.txt"
Content-Type: text/plain

file content
--research
Content-Disposition: form-data; name="p[q]r"

3
--research
Content-Disposition: form-data; name="p[q]r"; filename="3.txt"
Content-Type: text/plain

file content
--research
Content-Disposition: form-data; name="y[[z]]"

4
--research
Content-Disposition: form-data; name="y[[z]]"; filename="4.txt"
Content-Type: text/plain

file content
--research--
```

### `post-alone-open-bracket`

The names of the `alone-open-bracket` group of [names.php](names.php). Each is sent as a text field and then as a file, and both carry the position of the name in the group. Sent with `POST`.

```http
POST /multipart-parts/probe.php HTTP/1.1
Host: research.test
X-Group: alone-open-bracket
Content-Type: multipart/form-data; boundary=research
Content-Length: 191
Connection: close

--research
Content-Disposition: form-data; name="f[g"

1
--research
Content-Disposition: form-data; name="f[g"; filename="1.txt"
Content-Type: text/plain

file content
--research--
```

### `post-alone-dot-in-brackets`

The names of the `alone-dot-in-brackets` group of [names.php](names.php). Each is sent as a text field and then as a file, and both carry the position of the name in the group. Sent with `POST`.

```http
POST /multipart-parts/probe.php HTTP/1.1
Host: research.test
X-Group: alone-dot-in-brackets
Content-Type: multipart/form-data; boundary=research
Content-Length: 197
Connection: close

--research
Content-Disposition: form-data; name="h[i.j]"

1
--research
Content-Disposition: form-data; name="h[i.j]"; filename="1.txt"
Content-Type: text/plain

file content
--research--
```

### `post-alone-close-first`

The names of the `alone-close-first` group of [names.php](names.php). Each is sent as a text field and then as a file, and both carry the position of the name in the group. Sent with `POST`.

```http
POST /multipart-parts/probe.php HTTP/1.1
Host: research.test
X-Group: alone-close-first
Content-Type: multipart/form-data; boundary=research
Content-Length: 193
Connection: close

--research
Content-Disposition: form-data; name="m]n["

1
--research
Content-Disposition: form-data; name="m]n["; filename="1.txt"
Content-Type: text/plain

file content
--research--
```

### `post-alone-leading-bracket`

The names of the `alone-leading-bracket` group of [names.php](names.php). Each is sent as a text field and then as a file, and both carry the position of the name in the group. Sent with `POST`.

```http
POST /multipart-parts/probe.php HTTP/1.1
Host: research.test
X-Group: alone-leading-bracket
Content-Type: multipart/form-data; boundary=research
Content-Length: 191
Connection: close

--research
Content-Disposition: form-data; name="[o]"

1
--research
Content-Disposition: form-data; name="[o]"; filename="1.txt"
Content-Type: text/plain

file content
--research--
```

### `post-alone-text-after-bracket`

The names of the `alone-text-after-bracket` group of [names.php](names.php). Each is sent as a text field and then as a file, and both carry the position of the name in the group. Sent with `POST`.

```http
POST /multipart-parts/probe.php HTTP/1.1
Host: research.test
X-Group: alone-text-after-bracket
Content-Type: multipart/form-data; boundary=research
Content-Length: 195
Connection: close

--research
Content-Disposition: form-data; name="p[q]r"

1
--research
Content-Disposition: form-data; name="p[q]r"; filename="1.txt"
Content-Type: text/plain

file content
--research--
```

### `post-alone-doubled-brackets`

The names of the `alone-doubled-brackets` group of [names.php](names.php). Each is sent as a text field and then as a file, and both carry the position of the name in the group. Sent with `POST`.

```http
POST /multipart-parts/probe.php HTTP/1.1
Host: research.test
X-Group: alone-doubled-brackets
Content-Type: multipart/form-data; boundary=research
Content-Length: 197
Connection: close

--research
Content-Disposition: form-data; name="y[[z]]"

1
--research
Content-Disposition: form-data; name="y[[z]]"; filename="1.txt"
Content-Type: text/plain

file content
--research--
```

### `post-open-bracket-then-plain`

The names of the `open-bracket-then-plain` group of [names.php](names.php). Each is sent as a text field and then as a file, and both carry the position of the name in the group. Sent with `POST`.

```http
POST /multipart-parts/probe.php HTTP/1.1
Host: research.test
X-Group: open-bracket-then-plain
Content-Type: multipart/form-data; boundary=research
Content-Length: 366
Connection: close

--research
Content-Disposition: form-data; name="f[g"

1
--research
Content-Disposition: form-data; name="f[g"; filename="1.txt"
Content-Type: text/plain

file content
--research
Content-Disposition: form-data; name="ok"

2
--research
Content-Disposition: form-data; name="ok"; filename="2.txt"
Content-Type: text/plain

file content
--research--
```

### `post-filename-parent`

A file with a filename that starts with `../`. A plain field follows. Sent with `POST`.

```http
POST /multipart-parts/probe.php HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 203
Connection: close

--research
Content-Disposition: form-data; name="upload"; filename="../x.txt"
Content-Type: text/plain

file content
--research
Content-Disposition: form-data; name="after"

plain
--research--
```

### `post-filename-windows`

A file with a filename that is a Windows path. A plain field follows. Sent with `POST`.

```http
POST /multipart-parts/probe.php HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 207
Connection: close

--research
Content-Disposition: form-data; name="upload"; filename="C:\dir\x.txt"
Content-Type: text/plain

file content
--research
Content-Disposition: form-data; name="after"

plain
--research--
```

### `post-filename-escaped-quote`

A file with a filename with a double quote, escaped with a backslash. A plain field follows. Sent with `POST`.

```http
POST /multipart-parts/probe.php HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 206
Connection: close

--research
Content-Disposition: form-data; name="upload"; filename="quo\"te.txt"
Content-Type: text/plain

file content
--research
Content-Disposition: form-data; name="after"

plain
--research--
```

### `post-filename-backslash`

A file with a filename with a backslash, escaped with a backslash. A plain field follows. Sent with `POST`.

```http
POST /multipart-parts/probe.php HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 210
Connection: close

--research
Content-Disposition: form-data; name="upload"; filename="back\\slash.txt"
Content-Type: text/plain

file content
--research
Content-Disposition: form-data; name="after"

plain
--research--
```

### `post-filename-percent-quote`

A file with a filename with a double quote, sent as `%22`. A plain field follows. Sent with `POST`.

```http
POST /multipart-parts/probe.php HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 210
Connection: close

--research
Content-Disposition: form-data; name="upload"; filename="pct%22quote.txt"
Content-Type: text/plain

file content
--research
Content-Disposition: form-data; name="after"

plain
--research--
```

### `post-filename-utf8`

A file with a filename with the UTF-8 bytes `C3 A9`. A plain field follows. Sent with `POST`.

```http
POST /multipart-parts/probe.php HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 201
Connection: close

--research
Content-Disposition: form-data; name="upload"; filename="\xC3\xA9.txt"
Content-Type: text/plain

file content
--research
Content-Disposition: form-data; name="after"

plain
--research--
```

### `post-filename-latin1`

A file with a filename with the byte `E9`, which is not valid UTF-8. A plain field follows. Sent with `POST`.

```http
POST /multipart-parts/probe.php HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 200
Connection: close

--research
Content-Disposition: form-data; name="upload"; filename="\xE9.txt"
Content-Type: text/plain

file content
--research
Content-Disposition: form-data; name="after"

plain
--research--
```

### `post-filename-star`

A file whose part has `filename*` and no `filename`. A plain field follows. Sent with `POST`.

```http
POST /multipart-parts/probe.php HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 216
Connection: close

--research
Content-Disposition: form-data; name="upload"; filename*=UTF-8''star%20name.txt
Content-Type: text/plain

file content
--research
Content-Disposition: form-data; name="after"

plain
--research--
```

### `post-filename-both`

A file whose part has `filename` and then `filename*`, with different names. A plain field follows. Sent with `POST`.

```http
POST /multipart-parts/probe.php HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 231
Connection: close

--research
Content-Disposition: form-data; name="upload"; filename="plain.txt"; filename*=UTF-8''star.txt
Content-Type: text/plain

file content
--research
Content-Disposition: form-data; name="after"

plain
--research--
```

### `post-many-files`

Twenty-two files, `u0` to `u21`. The default value of `max_file_uploads` is 20. Sent with `POST`.

```http
POST /multipart-parts/probe.php HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 2348
Connection: close

--research
Content-Disposition: form-data; name="u0"; filename="u0.txt"
Content-Type: text/plain

x
--research
Content-Disposition: form-data; name="u1"; filename="u1.txt"
Content-Type: text/plain

x
[u2 to u19, each in the same form]
--research
Content-Disposition: form-data; name="u20"; filename="u20.txt"
Content-Type: text/plain

x
--research
Content-Disposition: form-data; name="u21"; filename="u21.txt"
Content-Type: text/plain

x
--research--
```

### `post-many-parts`

A body of 1,030 parts, the text fields `n0` to `n1029`. `max_multipart_body_parts` is -1 by default, which PHP documents as the sum of `max_input_vars` and `max_file_uploads`, 1,020 here. Sent with `POST`.

```http
POST /multipart-parts/probe.php HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 62764
Connection: close

--research
Content-Disposition: form-data; name="n0"


--research
Content-Disposition: form-data; name="n1"


[n2 to n1027, each in the same form]
--research
Content-Disposition: form-data; name="n1028"


--research
Content-Disposition: form-data; name="n1029"


--research--
```

### `post-large-file`

One file of 2,098,176 bytes, which is 1 KiB over the default value of `upload_max_filesize`, 2M. A plain field follows. Sent with `POST`.

```http
POST /multipart-parts/probe.php HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 2098368
Connection: close

--research
Content-Disposition: form-data; name="upload"; filename="large.txt"
Content-Type: text/plain

a[2098176 times]
--research
Content-Disposition: form-data; name="after"

plain
--research--
```

### `post-large-field`

One text field of 3 MiB, which is over `upload_max_filesize` and under `post_max_size`. A plain field follows. Sent with `POST`.

```http
POST /multipart-parts/probe.php HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 3145871
Connection: close

--research
Content-Disposition: form-data; name="large"

a[3145728 times]
--research
Content-Disposition: form-data; name="after"

plain
--research--
```

### `post-max-file-size`

A `MAX_FILE_SIZE` field with the value 10, then a file of 100 bytes and a file of 5 bytes. Sent with `POST`.

```http
POST /multipart-parts/probe.php HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 407
Connection: close

--research
Content-Disposition: form-data; name="MAX_FILE_SIZE"

10
--research
Content-Disposition: form-data; name="big"; filename="big.txt"
Content-Type: text/plain

b[100 times]
--research
Content-Disposition: form-data; name="small"; filename="small.txt"
Content-Type: text/plain

small
--research--
```

### `post-no-final-boundary`

A text field and a file, with no final boundary after them. Sent with `POST`.

```http
POST /multipart-parts/probe.php HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 189
Connection: close

--research
Content-Disposition: form-data; name="title"

plain
--research
Content-Disposition: form-data; name="upload"; filename="note.txt"
Content-Type: text/plain

file content
```

### `post-wrong-boundary`

A text field and a file in a body whose boundary is `other`, where the header says `research`. Sent with `POST`.

```http
POST /multipart-parts/probe.php HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 194
Connection: close

--other
Content-Disposition: form-data; name="title"

plain
--other
Content-Disposition: form-data; name="upload"; filename="note.txt"
Content-Type: text/plain

file content
--other--
```

### `post-no-disposition`

A part with a `Content-Type` and no `Content-Disposition`, between two plain fields. Sent with `POST`.

```http
POST /multipart-parts/probe.php HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 197
Connection: close

--research
Content-Disposition: form-data; name="before"

plain
--research
Content-Type: text/plain

orphan
--research
Content-Disposition: form-data; name="after"

plain
--research--
```

### `post-no-boundary-parameter`

A text field and a file, where the `Content-Type` header names no boundary. Sent with `POST`.

```http
POST /multipart-parts/probe.php HTTP/1.1
Host: research.test
Content-Type: multipart/form-data
Content-Length: 203
Connection: close

--research
Content-Disposition: form-data; name="title"

plain
--research
Content-Disposition: form-data; name="upload"; filename="note.txt"
Content-Type: text/plain

file content
--research--
```

### `put-kinds`

A part with a name only, a part with a filename, and a part with a name only that carries its own `Content-Type`. Sent with `PUT`, where the probe calls `request_parse_body()`.

```http
PUT /multipart-parts/probe.php HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 317
Connection: close

--research
Content-Disposition: form-data; name="title"

plain
--research
Content-Disposition: form-data; name="upload"; filename="note.txt"
Content-Type: text/plain

file content
--research
Content-Disposition: form-data; name="typed"
Content-Type: text/plain; charset=utf-8

typed value
--research--
```

### `put-empty-filename`

A part with an empty filename and no content, as a browser sends for a file input with no file chosen. A plain field follows. Sent with `PUT`, where the probe calls `request_parse_body()`.

```http
PUT /multipart-parts/probe.php HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 197
Connection: close

--research
Content-Disposition: form-data; name="upload"; filename=""
Content-Type: application/octet-stream


--research
Content-Disposition: form-data; name="after"

plain
--research--
```

### `put-empty-file`

A part with a filename and no content. A plain field follows. Sent with `PUT`, where the probe calls `request_parse_body()`.

```http
PUT /multipart-parts/probe.php HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 192
Connection: close

--research
Content-Disposition: form-data; name="upload"; filename="empty.txt"
Content-Type: text/plain


--research
Content-Disposition: form-data; name="after"

plain
--research--
```

### `put-no-name-field`

A part with no name and no filename. A plain field follows. Sent with `PUT`, where the probe calls `request_parse_body()`.

```http
PUT /multipart-parts/probe.php HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 137
Connection: close

--research
Content-Disposition: form-data

nameless
--research
Content-Disposition: form-data; name="after"

plain
--research--
```

### `put-no-name-file`

A part with a filename and no name. A plain field follows. Sent with `PUT`, where the probe calls `request_parse_body()`.

```http
PUT /multipart-parts/probe.php HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 190
Connection: close

--research
Content-Disposition: form-data; filename="orphan.txt"
Content-Type: text/plain

file content
--research
Content-Disposition: form-data; name="after"

plain
--research--
```

### `put-field-and-file`

One name used for a text field and then for a file. Sent with `PUT`, where the probe calls `request_parse_body()`.

```http
PUT /multipart-parts/probe.php HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 190
Connection: close

--research
Content-Disposition: form-data; name="x"

text
--research
Content-Disposition: form-data; name="x"; filename="x.txt"
Content-Type: text/plain

file content
--research--
```

### `put-repeated`

The names of the `repeated` group of [names.php](names.php). Each is sent as a text field and then as a file, and both carry the position of the name in the group. Sent with `PUT`, where the probe calls `request_parse_body()`.

```http
PUT /multipart-parts/probe.php HTTP/1.1
Host: research.test
X-Group: repeated
Content-Type: multipart/form-data; boundary=research
Content-Length: 360
Connection: close

--research
Content-Disposition: form-data; name="r"

1
--research
Content-Disposition: form-data; name="r"; filename="1.txt"
Content-Type: text/plain

file content
--research
Content-Disposition: form-data; name="r"

2
--research
Content-Disposition: form-data; name="r"; filename="2.txt"
Content-Type: text/plain

file content
--research--
```

### `put-list-two`

The names of the `list-two` group of [names.php](names.php). Each is sent as a text field and then as a file, and both carry the position of the name in the group. Sent with `PUT`, where the probe calls `request_parse_body()`.

```http
PUT /multipart-parts/probe.php HTTP/1.1
Host: research.test
X-Group: list-two
Content-Type: multipart/form-data; boundary=research
Content-Length: 388
Connection: close

--research
Content-Disposition: form-data; name="photos[]"

1
--research
Content-Disposition: form-data; name="photos[]"; filename="1.txt"
Content-Type: text/plain

file content
--research
Content-Disposition: form-data; name="photos[]"

2
--research
Content-Disposition: form-data; name="photos[]"; filename="2.txt"
Content-Type: text/plain

file content
--research--
```

### `put-list-three`

The names of the `list-three` group of [names.php](names.php). Each is sent as a text field and then as a file, and both carry the position of the name in the group. Sent with `PUT`, where the probe calls `request_parse_body()`.

```http
PUT /multipart-parts/probe.php HTTP/1.1
Host: research.test
X-Group: list-three
Content-Type: multipart/form-data; boundary=research
Content-Length: 575
Connection: close

--research
Content-Disposition: form-data; name="photos[]"

1
--research
Content-Disposition: form-data; name="photos[]"; filename="1.txt"
Content-Type: text/plain

file content
--research
Content-Disposition: form-data; name="photos[]"

2
--research
Content-Disposition: form-data; name="photos[]"; filename="2.txt"
Content-Type: text/plain

file content
--research
Content-Disposition: form-data; name="photos[]"

3
--research
Content-Disposition: form-data; name="photos[]"; filename="3.txt"
Content-Type: text/plain

file content
--research--
```

### `put-nested`

The names of the `nested` group of [names.php](names.php). Each is sent as a text field and then as a file, and both carry the position of the name in the group. Sent with `PUT`, where the probe calls `request_parse_body()`.

```http
PUT /multipart-parts/probe.php HTTP/1.1
Host: research.test
X-Group: nested
Content-Type: multipart/form-data; boundary=research
Content-Length: 400
Connection: close

--research
Content-Disposition: form-data; name="doc[a][b]"

1
--research
Content-Disposition: form-data; name="doc[a][b]"; filename="1.txt"
Content-Type: text/plain

file content
--research
Content-Disposition: form-data; name="d[e][f][g][h]"

2
--research
Content-Disposition: form-data; name="d[e][f][g][h]"; filename="2.txt"
Content-Type: text/plain

file content
--research--
```

### `put-indexes`

The names of the `indexes` group of [names.php](names.php). Each is sent as a text field and then as a file, and both carry the position of the name in the group. Sent with `PUT`, where the probe calls `request_parse_body()`.

```http
PUT /multipart-parts/probe.php HTTP/1.1
Host: research.test
X-Group: indexes
Content-Type: multipart/form-data; boundary=research
Content-Length: 372
Connection: close

--research
Content-Disposition: form-data; name="i[0]"

1
--research
Content-Disposition: form-data; name="i[0]"; filename="1.txt"
Content-Type: text/plain

file content
--research
Content-Disposition: form-data; name="i[5]"

2
--research
Content-Disposition: form-data; name="i[5]"; filename="2.txt"
Content-Type: text/plain

file content
--research--
```

### `put-index-then-empty`

The names of the `index-then-empty` group of [names.php](names.php). Each is sent as a text field and then as a file, and both carry the position of the name in the group. Sent with `PUT`, where the probe calls `request_parse_body()`.

```http
PUT /multipart-parts/probe.php HTTP/1.1
Host: research.test
X-Group: index-then-empty
Content-Type: multipart/form-data; boundary=research
Content-Length: 370
Connection: close

--research
Content-Disposition: form-data; name="j[5]"

1
--research
Content-Disposition: form-data; name="j[5]"; filename="1.txt"
Content-Type: text/plain

file content
--research
Content-Disposition: form-data; name="j[]"

2
--research
Content-Disposition: form-data; name="j[]"; filename="2.txt"
Content-Type: text/plain

file content
--research--
```

### `put-keyed-lists`

The names of the `keyed-lists` group of [names.php](names.php). Each is sent as a text field and then as a file, and both carry the position of the name in the group. Sent with `PUT`, where the probe calls `request_parse_body()`.

```http
PUT /multipart-parts/probe.php HTTP/1.1
Host: research.test
X-Group: keyed-lists
Content-Type: multipart/form-data; boundary=research
Content-Length: 380
Connection: close

--research
Content-Disposition: form-data; name="k[][b]"

1
--research
Content-Disposition: form-data; name="k[][b]"; filename="1.txt"
Content-Type: text/plain

file content
--research
Content-Disposition: form-data; name="k[][b]"

2
--research
Content-Disposition: form-data; name="k[][b]"; filename="2.txt"
Content-Type: text/plain

file content
--research--
```

### `put-value-then-array`

The names of the `value-then-array` group of [names.php](names.php). Each is sent as a text field and then as a file, and both carry the position of the name in the group. Sent with `PUT`, where the probe calls `request_parse_body()`.

```http
PUT /multipart-parts/probe.php HTTP/1.1
Host: research.test
X-Group: value-then-array
Content-Type: multipart/form-data; boundary=research
Content-Length: 366
Connection: close

--research
Content-Disposition: form-data; name="w"

1
--research
Content-Disposition: form-data; name="w"; filename="1.txt"
Content-Type: text/plain

file content
--research
Content-Disposition: form-data; name="w[b]"

2
--research
Content-Disposition: form-data; name="w[b]"; filename="2.txt"
Content-Type: text/plain

file content
--research--
```

### `put-array-then-value`

The names of the `array-then-value` group of [names.php](names.php). Each is sent as a text field and then as a file, and both carry the position of the name in the group. Sent with `PUT`, where the probe calls `request_parse_body()`.

```http
PUT /multipart-parts/probe.php HTTP/1.1
Host: research.test
X-Group: array-then-value
Content-Type: multipart/form-data; boundary=research
Content-Length: 366
Connection: close

--research
Content-Disposition: form-data; name="x[b]"

1
--research
Content-Disposition: form-data; name="x[b]"; filename="1.txt"
Content-Type: text/plain

file content
--research
Content-Disposition: form-data; name="x"

2
--research
Content-Disposition: form-data; name="x"; filename="2.txt"
Content-Type: text/plain

file content
--research--
```

### `put-names`

The names of the `names` group of [names.php](names.php). Each is sent as a text field and then as a file, and both carry the position of the name in the group. Sent with `PUT`, where the probe calls `request_parse_body()`.

```http
PUT /multipart-parts/probe.php HTTP/1.1
Host: research.test
X-Group: names
Content-Type: multipart/form-data; boundary=research
Content-Length: 903
Connection: close

--research
Content-Disposition: form-data; name="a.b"

1
--research
Content-Disposition: form-data; name="a.b"; filename="1.txt"
Content-Type: text/plain

file content
--research
Content-Disposition: form-data; name="c d"

2
--research
Content-Disposition: form-data; name="c d"; filename="2.txt"
Content-Type: text/plain

file content
--research
Content-Disposition: form-data; name=" e"

3
--research
Content-Disposition: form-data; name=" e"; filename="3.txt"
Content-Type: text/plain

file content
--research
Content-Disposition: form-data; name="f[g"

4
--research
Content-Disposition: form-data; name="f[g"; filename="4.txt"
Content-Type: text/plain

file content
--research
Content-Disposition: form-data; name="h[i.j]"

5
--research
Content-Disposition: form-data; name="h[i.j]"; filename="5.txt"
Content-Type: text/plain

file content
--research--
```

### `put-collision`

The names of the `collision` group of [names.php](names.php). Each is sent as a text field and then as a file, and both carry the position of the name in the group. Sent with `PUT`, where the probe calls `request_parse_body()`.

```http
PUT /multipart-parts/probe.php HTTP/1.1
Host: research.test
X-Group: collision
Content-Type: multipart/form-data; boundary=research
Content-Length: 722
Connection: close

--research
Content-Disposition: form-data; name="m.n"

1
--research
Content-Disposition: form-data; name="m.n"; filename="1.txt"
Content-Type: text/plain

file content
--research
Content-Disposition: form-data; name="m_n"

2
--research
Content-Disposition: form-data; name="m_n"; filename="2.txt"
Content-Type: text/plain

file content
--research
Content-Disposition: form-data; name="m n"

3
--research
Content-Disposition: form-data; name="m n"; filename="3.txt"
Content-Type: text/plain

file content
--research
Content-Disposition: form-data; name="m[n"

4
--research
Content-Disposition: form-data; name="m[n"; filename="4.txt"
Content-Type: text/plain

file content
--research--
```

### `put-malformed`

The names of the `malformed` group of [names.php](names.php). Each is sent as a text field and then as a file, and both carry the position of the name in the group. Sent with `PUT`, where the probe calls `request_parse_body()`.

```http
PUT /multipart-parts/probe.php HTTP/1.1
Host: research.test
X-Group: malformed
Content-Type: multipart/form-data; boundary=research
Content-Length: 734
Connection: close

--research
Content-Disposition: form-data; name="m]n["

1
--research
Content-Disposition: form-data; name="m]n["; filename="1.txt"
Content-Type: text/plain

file content
--research
Content-Disposition: form-data; name="[o]"

2
--research
Content-Disposition: form-data; name="[o]"; filename="2.txt"
Content-Type: text/plain

file content
--research
Content-Disposition: form-data; name="p[q]r"

3
--research
Content-Disposition: form-data; name="p[q]r"; filename="3.txt"
Content-Type: text/plain

file content
--research
Content-Disposition: form-data; name="y[[z]]"

4
--research
Content-Disposition: form-data; name="y[[z]]"; filename="4.txt"
Content-Type: text/plain

file content
--research--
```

### `put-alone-open-bracket`

The names of the `alone-open-bracket` group of [names.php](names.php). Each is sent as a text field and then as a file, and both carry the position of the name in the group. Sent with `PUT`, where the probe calls `request_parse_body()`.

```http
PUT /multipart-parts/probe.php HTTP/1.1
Host: research.test
X-Group: alone-open-bracket
Content-Type: multipart/form-data; boundary=research
Content-Length: 191
Connection: close

--research
Content-Disposition: form-data; name="f[g"

1
--research
Content-Disposition: form-data; name="f[g"; filename="1.txt"
Content-Type: text/plain

file content
--research--
```

### `put-alone-dot-in-brackets`

The names of the `alone-dot-in-brackets` group of [names.php](names.php). Each is sent as a text field and then as a file, and both carry the position of the name in the group. Sent with `PUT`, where the probe calls `request_parse_body()`.

```http
PUT /multipart-parts/probe.php HTTP/1.1
Host: research.test
X-Group: alone-dot-in-brackets
Content-Type: multipart/form-data; boundary=research
Content-Length: 197
Connection: close

--research
Content-Disposition: form-data; name="h[i.j]"

1
--research
Content-Disposition: form-data; name="h[i.j]"; filename="1.txt"
Content-Type: text/plain

file content
--research--
```

### `put-alone-close-first`

The names of the `alone-close-first` group of [names.php](names.php). Each is sent as a text field and then as a file, and both carry the position of the name in the group. Sent with `PUT`, where the probe calls `request_parse_body()`.

```http
PUT /multipart-parts/probe.php HTTP/1.1
Host: research.test
X-Group: alone-close-first
Content-Type: multipart/form-data; boundary=research
Content-Length: 193
Connection: close

--research
Content-Disposition: form-data; name="m]n["

1
--research
Content-Disposition: form-data; name="m]n["; filename="1.txt"
Content-Type: text/plain

file content
--research--
```

### `put-alone-leading-bracket`

The names of the `alone-leading-bracket` group of [names.php](names.php). Each is sent as a text field and then as a file, and both carry the position of the name in the group. Sent with `PUT`, where the probe calls `request_parse_body()`.

```http
PUT /multipart-parts/probe.php HTTP/1.1
Host: research.test
X-Group: alone-leading-bracket
Content-Type: multipart/form-data; boundary=research
Content-Length: 191
Connection: close

--research
Content-Disposition: form-data; name="[o]"

1
--research
Content-Disposition: form-data; name="[o]"; filename="1.txt"
Content-Type: text/plain

file content
--research--
```

### `put-alone-text-after-bracket`

The names of the `alone-text-after-bracket` group of [names.php](names.php). Each is sent as a text field and then as a file, and both carry the position of the name in the group. Sent with `PUT`, where the probe calls `request_parse_body()`.

```http
PUT /multipart-parts/probe.php HTTP/1.1
Host: research.test
X-Group: alone-text-after-bracket
Content-Type: multipart/form-data; boundary=research
Content-Length: 195
Connection: close

--research
Content-Disposition: form-data; name="p[q]r"

1
--research
Content-Disposition: form-data; name="p[q]r"; filename="1.txt"
Content-Type: text/plain

file content
--research--
```

### `put-alone-doubled-brackets`

The names of the `alone-doubled-brackets` group of [names.php](names.php). Each is sent as a text field and then as a file, and both carry the position of the name in the group. Sent with `PUT`, where the probe calls `request_parse_body()`.

```http
PUT /multipart-parts/probe.php HTTP/1.1
Host: research.test
X-Group: alone-doubled-brackets
Content-Type: multipart/form-data; boundary=research
Content-Length: 197
Connection: close

--research
Content-Disposition: form-data; name="y[[z]]"

1
--research
Content-Disposition: form-data; name="y[[z]]"; filename="1.txt"
Content-Type: text/plain

file content
--research--
```

### `put-open-bracket-then-plain`

The names of the `open-bracket-then-plain` group of [names.php](names.php). Each is sent as a text field and then as a file, and both carry the position of the name in the group. Sent with `PUT`, where the probe calls `request_parse_body()`.

```http
PUT /multipart-parts/probe.php HTTP/1.1
Host: research.test
X-Group: open-bracket-then-plain
Content-Type: multipart/form-data; boundary=research
Content-Length: 366
Connection: close

--research
Content-Disposition: form-data; name="f[g"

1
--research
Content-Disposition: form-data; name="f[g"; filename="1.txt"
Content-Type: text/plain

file content
--research
Content-Disposition: form-data; name="ok"

2
--research
Content-Disposition: form-data; name="ok"; filename="2.txt"
Content-Type: text/plain

file content
--research--
```

### `put-filename-parent`

A file with a filename that starts with `../`. A plain field follows. Sent with `PUT`, where the probe calls `request_parse_body()`.

```http
PUT /multipart-parts/probe.php HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 203
Connection: close

--research
Content-Disposition: form-data; name="upload"; filename="../x.txt"
Content-Type: text/plain

file content
--research
Content-Disposition: form-data; name="after"

plain
--research--
```

### `put-filename-windows`

A file with a filename that is a Windows path. A plain field follows. Sent with `PUT`, where the probe calls `request_parse_body()`.

```http
PUT /multipart-parts/probe.php HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 207
Connection: close

--research
Content-Disposition: form-data; name="upload"; filename="C:\dir\x.txt"
Content-Type: text/plain

file content
--research
Content-Disposition: form-data; name="after"

plain
--research--
```

### `put-filename-escaped-quote`

A file with a filename with a double quote, escaped with a backslash. A plain field follows. Sent with `PUT`, where the probe calls `request_parse_body()`.

```http
PUT /multipart-parts/probe.php HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 206
Connection: close

--research
Content-Disposition: form-data; name="upload"; filename="quo\"te.txt"
Content-Type: text/plain

file content
--research
Content-Disposition: form-data; name="after"

plain
--research--
```

### `put-filename-backslash`

A file with a filename with a backslash, escaped with a backslash. A plain field follows. Sent with `PUT`, where the probe calls `request_parse_body()`.

```http
PUT /multipart-parts/probe.php HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 210
Connection: close

--research
Content-Disposition: form-data; name="upload"; filename="back\\slash.txt"
Content-Type: text/plain

file content
--research
Content-Disposition: form-data; name="after"

plain
--research--
```

### `put-filename-percent-quote`

A file with a filename with a double quote, sent as `%22`. A plain field follows. Sent with `PUT`, where the probe calls `request_parse_body()`.

```http
PUT /multipart-parts/probe.php HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 210
Connection: close

--research
Content-Disposition: form-data; name="upload"; filename="pct%22quote.txt"
Content-Type: text/plain

file content
--research
Content-Disposition: form-data; name="after"

plain
--research--
```

### `put-filename-utf8`

A file with a filename with the UTF-8 bytes `C3 A9`. A plain field follows. Sent with `PUT`, where the probe calls `request_parse_body()`.

```http
PUT /multipart-parts/probe.php HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 201
Connection: close

--research
Content-Disposition: form-data; name="upload"; filename="\xC3\xA9.txt"
Content-Type: text/plain

file content
--research
Content-Disposition: form-data; name="after"

plain
--research--
```

### `put-filename-latin1`

A file with a filename with the byte `E9`, which is not valid UTF-8. A plain field follows. Sent with `PUT`, where the probe calls `request_parse_body()`.

```http
PUT /multipart-parts/probe.php HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 200
Connection: close

--research
Content-Disposition: form-data; name="upload"; filename="\xE9.txt"
Content-Type: text/plain

file content
--research
Content-Disposition: form-data; name="after"

plain
--research--
```

### `put-filename-star`

A file whose part has `filename*` and no `filename`. A plain field follows. Sent with `PUT`, where the probe calls `request_parse_body()`.

```http
PUT /multipart-parts/probe.php HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 216
Connection: close

--research
Content-Disposition: form-data; name="upload"; filename*=UTF-8''star%20name.txt
Content-Type: text/plain

file content
--research
Content-Disposition: form-data; name="after"

plain
--research--
```

### `put-filename-both`

A file whose part has `filename` and then `filename*`, with different names. A plain field follows. Sent with `PUT`, where the probe calls `request_parse_body()`.

```http
PUT /multipart-parts/probe.php HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 231
Connection: close

--research
Content-Disposition: form-data; name="upload"; filename="plain.txt"; filename*=UTF-8''star.txt
Content-Type: text/plain

file content
--research
Content-Disposition: form-data; name="after"

plain
--research--
```

### `put-many-files`

Twenty-two files, `u0` to `u21`. The default value of `max_file_uploads` is 20. Sent with `PUT`, where the probe calls `request_parse_body()`.

```http
PUT /multipart-parts/probe.php HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 2348
Connection: close

--research
Content-Disposition: form-data; name="u0"; filename="u0.txt"
Content-Type: text/plain

x
--research
Content-Disposition: form-data; name="u1"; filename="u1.txt"
Content-Type: text/plain

x
[u2 to u19, each in the same form]
--research
Content-Disposition: form-data; name="u20"; filename="u20.txt"
Content-Type: text/plain

x
--research
Content-Disposition: form-data; name="u21"; filename="u21.txt"
Content-Type: text/plain

x
--research--
```

### `put-many-parts`

A body of 1,030 parts, the text fields `n0` to `n1029`. `max_multipart_body_parts` is -1 by default, which PHP documents as the sum of `max_input_vars` and `max_file_uploads`, 1,020 here. Sent with `PUT`, where the probe calls `request_parse_body()`.

```http
PUT /multipart-parts/probe.php HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 62764
Connection: close

--research
Content-Disposition: form-data; name="n0"


--research
Content-Disposition: form-data; name="n1"


[n2 to n1027, each in the same form]
--research
Content-Disposition: form-data; name="n1028"


--research
Content-Disposition: form-data; name="n1029"


--research--
```

### `put-large-file`

One file of 2,098,176 bytes, which is 1 KiB over the default value of `upload_max_filesize`, 2M. A plain field follows. Sent with `PUT`, where the probe calls `request_parse_body()`.

```http
PUT /multipart-parts/probe.php HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 2098368
Connection: close

--research
Content-Disposition: form-data; name="upload"; filename="large.txt"
Content-Type: text/plain

a[2098176 times]
--research
Content-Disposition: form-data; name="after"

plain
--research--
```

### `put-large-field`

One text field of 3 MiB, which is over `upload_max_filesize` and under `post_max_size`. A plain field follows. Sent with `PUT`, where the probe calls `request_parse_body()`.

```http
PUT /multipart-parts/probe.php HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 3145871
Connection: close

--research
Content-Disposition: form-data; name="large"

a[3145728 times]
--research
Content-Disposition: form-data; name="after"

plain
--research--
```

### `put-max-file-size`

A `MAX_FILE_SIZE` field with the value 10, then a file of 100 bytes and a file of 5 bytes. Sent with `PUT`, where the probe calls `request_parse_body()`.

```http
PUT /multipart-parts/probe.php HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 407
Connection: close

--research
Content-Disposition: form-data; name="MAX_FILE_SIZE"

10
--research
Content-Disposition: form-data; name="big"; filename="big.txt"
Content-Type: text/plain

b[100 times]
--research
Content-Disposition: form-data; name="small"; filename="small.txt"
Content-Type: text/plain

small
--research--
```

### `put-no-final-boundary`

A text field and a file, with no final boundary after them. Sent with `PUT`, where the probe calls `request_parse_body()`.

```http
PUT /multipart-parts/probe.php HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 189
Connection: close

--research
Content-Disposition: form-data; name="title"

plain
--research
Content-Disposition: form-data; name="upload"; filename="note.txt"
Content-Type: text/plain

file content
```

### `put-wrong-boundary`

A text field and a file in a body whose boundary is `other`, where the header says `research`. Sent with `PUT`, where the probe calls `request_parse_body()`.

```http
PUT /multipart-parts/probe.php HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 194
Connection: close

--other
Content-Disposition: form-data; name="title"

plain
--other
Content-Disposition: form-data; name="upload"; filename="note.txt"
Content-Type: text/plain

file content
--other--
```

### `put-no-disposition`

A part with a `Content-Type` and no `Content-Disposition`, between two plain fields. Sent with `PUT`, where the probe calls `request_parse_body()`.

```http
PUT /multipart-parts/probe.php HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 197
Connection: close

--research
Content-Disposition: form-data; name="before"

plain
--research
Content-Type: text/plain

orphan
--research
Content-Disposition: form-data; name="after"

plain
--research--
```

### `put-no-boundary-parameter`

A text field and a file, where the `Content-Type` header names no boundary. Sent with `PUT`, where the probe calls `request_parse_body()`.

```http
PUT /multipart-parts/probe.php HTTP/1.1
Host: research.test
Content-Type: multipart/form-data
Content-Length: 203
Connection: close

--research
Content-Disposition: form-data; name="title"

plain
--research
Content-Disposition: form-data; name="upload"; filename="note.txt"
Content-Type: text/plain

file content
--research--
```

<!-- /requests -->

## Results

<!-- results -->

Run on 2026-12-07 23:19 UTC with `php multipart-parts/test.php`. Every report is in [results.json](results.json) in full.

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
| `roadrunner-raw-body-8.5` | RoadRunner, `http.raw_body` on | `rr version 3.3.2 (build time: 2026-12-03T05:52:16+0000, go1.27.4), OS: linux, arch: arm64` | 8.5.13 | `cli` | neither exists |
| `roadrunner-raw-body-8.6` | RoadRunner, `http.raw_body` on | `rr version 3.3.2 (build time: 2026-12-03T05:52:16+0000, go1.27.4), OS: linux, arch: arm64` | 8.6.0 | `cli` | neither exists |

### Overview

Each cell is the status code of the response, or what happened in place of one. Bold marks a request that reached PHP.

| Request | `apache-fpm-8.5` | `apache-fpm-8.6` | `apache-mod-php-8.5` | `apache-mod-php-8.6` | `frankenphp-classic-8.5` | `frankenphp-classic-8.6` | `frankenphp-worker-8.5` | `frankenphp-worker-8.6` | `nginx-fpm-8.5` | `nginx-fpm-8.6` | `php-builtin-8.5` | `php-builtin-8.6` | `roadrunner-8.5` | `roadrunner-8.6` | `roadrunner-raw-body-8.5` | `roadrunner-raw-body-8.6` |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `baseline` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `post-kinds` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `post-empty-filename` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `post-empty-file` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `post-no-name-field` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `post-no-name-file` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `post-field-and-file` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `post-repeated` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `post-list-two` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `post-list-three` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `post-nested` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `post-indexes` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `post-index-then-empty` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | 400 | 400 | **200** | **200** |
| `post-keyed-lists` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `post-value-then-array` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | 400 | 400 | **200** | **200** |
| `post-array-then-value` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | 400 | 400 | **200** | **200** |
| `post-names` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `post-collision` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `post-malformed` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `post-alone-open-bracket` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `post-alone-dot-in-brackets` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `post-alone-close-first` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `post-alone-leading-bracket` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `post-alone-text-after-bracket` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `post-alone-doubled-brackets` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `post-open-bracket-then-plain` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `post-filename-parent` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `post-filename-windows` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `post-filename-escaped-quote` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `post-filename-backslash` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `post-filename-percent-quote` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `post-filename-utf8` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `post-filename-latin1` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | 500 | 500 | **200** | **200** |
| `post-filename-star` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `post-filename-both` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `post-many-files` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `post-many-parts` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | 400 | 400 | **200** | **200** |
| `post-large-file` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | 413 | 413 | **200** | **200** | **200** | **200** | **200** | **200** |
| `post-large-field` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | 413 | 413 | **200** | **200** | **200** | **200** | **200** | **200** |
| `post-max-file-size` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `post-no-final-boundary` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | 400 | 400 | **200** | **200** |
| `post-wrong-boundary` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | 400 | 400 | **200** | **200** |
| `post-no-disposition` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `post-no-boundary-parameter` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | 400 | 400 | **200** | **200** |
| `put-kinds` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `put-empty-filename` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `put-empty-file` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `put-no-name-field` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `put-no-name-file` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `put-field-and-file` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `put-repeated` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `put-list-two` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `put-list-three` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `put-nested` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `put-indexes` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `put-index-then-empty` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | 400 | 400 | **200** | **200** |
| `put-keyed-lists` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `put-value-then-array` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | 400 | 400 | **200** | **200** |
| `put-array-then-value` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | 400 | 400 | **200** | **200** |
| `put-names` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `put-collision` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `put-malformed` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `put-alone-open-bracket` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `put-alone-dot-in-brackets` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `put-alone-close-first` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `put-alone-leading-bracket` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `put-alone-text-after-bracket` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `put-alone-doubled-brackets` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `put-open-bracket-then-plain` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `put-filename-parent` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `put-filename-windows` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `put-filename-escaped-quote` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `put-filename-backslash` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `put-filename-percent-quote` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `put-filename-utf8` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `put-filename-latin1` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | 500 | 500 | **200** | **200** |
| `put-filename-star` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `put-filename-both` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `put-many-files` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `put-many-parts` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | 400 | 400 | **200** | **200** |
| `put-large-file` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | 413 | 413 | **200** | **200** | **200** | **200** | **200** | **200** |
| `put-large-field` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | 413 | 413 | **200** | **200** | **200** | **200** | **200** | **200** |
| `put-max-file-size` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `put-no-final-boundary` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | 400 | 400 | **200** | **200** |
| `put-wrong-boundary` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | 400 | 400 | **200** | **200** |
| `put-no-disposition` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `put-no-boundary-parameter` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | 400 | 400 | **200** | **200** |

### Results for `baseline`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload header['X-Baseline']` = `["1"]`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"0 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload header['X-Baseline']` = `["1"]`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"0 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload header['X-Baseline']` = `["1"]`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"0 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload header['X-Baseline']` = `["1"]`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"0 bytes"`<br>`temporary files` = `[]` |

### Results for `post-kinds`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"title":"plain","typed":"typed value"}`<br>`$_FILES` = `{"upload":{"name":"note.txt","full_path":"note.txt","type":"text/plain","tmp_name":"/tmp/php4ijc9o4k0hln0Y6cU4p","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/php4ijc9o4k0hln0Y6cU4p":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"title":"plain","typed":"typed value"}`<br>`$_FILES` = `{"upload":{"name":"note.txt","full_path":"note.txt","type":"text/plain","tmp_name":"/tmp/php2u10b0sq65rja7PCVLv","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/php2u10b0sq65rja7PCVLv":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"title":"plain","typed":"typed value"}`<br>`$_FILES` = `{"upload":{"name":"note.txt","full_path":"note.txt","type":"text/plain","tmp_name":"/tmp/phpf5072e9cpn025AZnR9F","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpf5072e9cpn025AZnR9F":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"title":"plain","typed":"typed value"}`<br>`$_FILES` = `{"upload":{"name":"note.txt","full_path":"note.txt","type":"text/plain","tmp_name":"/tmp/php2ul8kribf6v5fHCAW9s","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/php2ul8kribf6v5fHCAW9s":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"title":"plain","typed":"typed value"}`<br>`$_FILES` = `{"upload":{"name":"note.txt","full_path":"note.txt","type":"text/plain","tmp_name":"/tmp/php6v7j5dsue7009BBIp8n","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/php6v7j5dsue7009BBIp8n":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"title":"plain","typed":"typed value"}`<br>`$_FILES` = `{"upload":{"name":"note.txt","full_path":"note.txt","type":"text/plain","tmp_name":"/tmp/phpjcu26o0e8jmscaSCJzz","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpjcu26o0e8jmscaSCJzz":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"title":"plain","typed":"typed value"}`<br>`$_FILES` = `{"upload":{"name":"note.txt","full_path":"note.txt","type":"text/plain","tmp_name":"/tmp/phphqmehiidrhbl2GgcZYt","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phphqmehiidrhbl2GgcZYt":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"title":"plain","typed":"typed value"}`<br>`$_FILES` = `{"upload":{"name":"note.txt","full_path":"note.txt","type":"text/plain","tmp_name":"/tmp/phpnplp001j599p4dUn84N","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpnplp001j599p4dUn84N":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"title":"plain","typed":"typed value"}`<br>`$_FILES` = `{"upload":{"name":"note.txt","full_path":"note.txt","type":"text/plain","tmp_name":"/tmp/phpctm0mppfsb0088E8y6L","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpctm0mppfsb0088E8y6L":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"title":"plain","typed":"typed value"}`<br>`$_FILES` = `{"upload":{"name":"note.txt","full_path":"note.txt","type":"text/plain","tmp_name":"/tmp/phppl1k5dkrgg99fOTTrTx","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phppl1k5dkrgg99fOTTrTx":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"title":"plain","typed":"typed value"}`<br>`$_FILES` = `{"upload":{"name":"note.txt","full_path":"note.txt","type":"text/plain","tmp_name":"/tmp/php6vubsbvkd2hgbiZBGkN","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/php6vubsbvkd2hgbiZBGkN":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"title":"plain","typed":"typed value"}`<br>`$_FILES` = `{"upload":{"name":"note.txt","full_path":"note.txt","type":"text/plain","tmp_name":"/tmp/phpqhodkph8hbs15ev6nk6","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpqhodkph8hbs15ev6nk6":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"upload\":{\"name\":\"note.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload2114165144\"}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"{\"title\":\"plain\",\"typed\":\"typed value\"}"`<br>`temporary files` = `{"/tmp/upload2114165144":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"upload\":{\"name\":\"note.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload3090282684\"}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"{\"title\":\"plain\",\"typed\":\"typed value\"}"`<br>`temporary files` = `{"/tmp/upload3090282684":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"317 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"317 bytes"`<br>`temporary files` = `[]` |

### Results for `post-empty-filename`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php4ijc9o4k0hln0Y6cU4p":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"","full_path":"","type":"","tmp_name":"","error":4,"size":0}}`<br>`temporary files` = `[]` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php2u10b0sq65rja7PCVLv":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"","full_path":"","type":"","tmp_name":"","error":4,"size":0}}`<br>`temporary files` = `[]` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpf5072e9cpn025AZnR9F":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"","full_path":"","type":"","tmp_name":"","error":4,"size":0}}`<br>`temporary files` = `[]` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php2ul8kribf6v5fHCAW9s":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"","full_path":"","type":"","tmp_name":"","error":4,"size":0}}`<br>`temporary files` = `[]` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php6v7j5dsue7009BBIp8n":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"","full_path":"","type":"","tmp_name":"","error":4,"size":0}}`<br>`temporary files` = `[]` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpjcu26o0e8jmscaSCJzz":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"","full_path":"","type":"","tmp_name":"","error":4,"size":0}}`<br>`temporary files` = `[]` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phphqmehiidrhbl2GgcZYt":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"","full_path":"","type":"","tmp_name":"","error":4,"size":0}}`<br>`temporary files` = `[]` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpnplp001j599p4dUn84N":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"","full_path":"","type":"","tmp_name":"","error":4,"size":0}}`<br>`temporary files` = `[]` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpctm0mppfsb0088E8y6L":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"","full_path":"","type":"","tmp_name":"","error":4,"size":0}}`<br>`temporary files` = `[]` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phppl1k5dkrgg99fOTTrTx":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"","full_path":"","type":"","tmp_name":"","error":4,"size":0}}`<br>`temporary files` = `[]` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php6vubsbvkd2hgbiZBGkN":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"","full_path":"","type":"","tmp_name":"","error":4,"size":0}}`<br>`temporary files` = `[]` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpqhodkph8hbs15ev6nk6":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"","full_path":"","type":"","tmp_name":"","error":4,"size":0}}`<br>`temporary files` = `[]` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload2114165144":"gone"}`<br>`payload body` = `"{\"after\":\"plain\",\"upload\":\"\"}"`<br>`temporary files` = `[]` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload3090282684":"gone"}`<br>`payload body` = `"{\"after\":\"plain\",\"upload\":\"\"}"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"197 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"197 bytes"`<br>`temporary files` = `[]` |

### Results for `post-empty-file`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"empty.txt","full_path":"empty.txt","type":"text/plain","tmp_name":"/tmp/phpo9pvmeo5obr25jGtQuI","error":0,"size":0}}`<br>`temporary files` = `{"/tmp/phpo9pvmeo5obr25jGtQuI":{"exists":true,"is_uploaded_file()":true,"bytes":0}}` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"empty.txt","full_path":"empty.txt","type":"text/plain","tmp_name":"/tmp/phpn910akan3tjm92qBphR","error":0,"size":0}}`<br>`temporary files` = `{"/tmp/phpn910akan3tjm92qBphR":{"exists":true,"is_uploaded_file()":true,"bytes":0}}` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"empty.txt","full_path":"empty.txt","type":"text/plain","tmp_name":"/tmp/php4s8d5pmi3gp65SXJV9E","error":0,"size":0}}`<br>`temporary files` = `{"/tmp/php4s8d5pmi3gp65SXJV9E":{"exists":true,"is_uploaded_file()":true,"bytes":0}}` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"empty.txt","full_path":"empty.txt","type":"text/plain","tmp_name":"/tmp/phpkhrp1ej9gvjvdEqAETO","error":0,"size":0}}`<br>`temporary files` = `{"/tmp/phpkhrp1ej9gvjvdEqAETO":{"exists":true,"is_uploaded_file()":true,"bytes":0}}` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"empty.txt","full_path":"empty.txt","type":"text/plain","tmp_name":"/tmp/phpnlqhoft497ar5pMcIE6","error":0,"size":0}}`<br>`temporary files` = `{"/tmp/phpnlqhoft497ar5pMcIE6":{"exists":true,"is_uploaded_file()":true,"bytes":0}}` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"empty.txt","full_path":"empty.txt","type":"text/plain","tmp_name":"/tmp/phpjo3b3qge9j67dyEa1JA","error":0,"size":0}}`<br>`temporary files` = `{"/tmp/phpjo3b3qge9j67dyEa1JA":{"exists":true,"is_uploaded_file()":true,"bytes":0}}` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"empty.txt","full_path":"empty.txt","type":"text/plain","tmp_name":"/tmp/phpj2156c2jnl5p1lhvGU9","error":0,"size":0}}`<br>`temporary files` = `{"/tmp/phpj2156c2jnl5p1lhvGU9":{"exists":true,"is_uploaded_file()":true,"bytes":0}}` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"empty.txt","full_path":"empty.txt","type":"text/plain","tmp_name":"/tmp/phphrnn9etanma38JgyMeX","error":0,"size":0}}`<br>`temporary files` = `{"/tmp/phphrnn9etanma38JgyMeX":{"exists":true,"is_uploaded_file()":true,"bytes":0}}` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"empty.txt","full_path":"empty.txt","type":"text/plain","tmp_name":"/tmp/phpmmsdbgb4urlkfIuDOFG","error":0,"size":0}}`<br>`temporary files` = `{"/tmp/phpmmsdbgb4urlkfIuDOFG":{"exists":true,"is_uploaded_file()":true,"bytes":0}}` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"empty.txt","full_path":"empty.txt","type":"text/plain","tmp_name":"/tmp/php9o7ovv77c32b3bD33zn","error":0,"size":0}}`<br>`temporary files` = `{"/tmp/php9o7ovv77c32b3bD33zn":{"exists":true,"is_uploaded_file()":true,"bytes":0}}` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"empty.txt","full_path":"empty.txt","type":"text/plain","tmp_name":"/tmp/phpgcn0lciid8b73lGmBXZ","error":0,"size":0}}`<br>`temporary files` = `{"/tmp/phpgcn0lciid8b73lGmBXZ":{"exists":true,"is_uploaded_file()":true,"bytes":0}}` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"empty.txt","full_path":"empty.txt","type":"text/plain","tmp_name":"/tmp/phpmqj9b235f9udfcuEVOh","error":0,"size":0}}`<br>`temporary files` = `{"/tmp/phpmqj9b235f9udfcuEVOh":{"exists":true,"is_uploaded_file()":true,"bytes":0}}` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"upload\":{\"name\":\"empty.txt\",\"mime\":\"text/plain\",\"size\":0,\"error\":0,\"tmpName\":\"/tmp/upload1833720282\"}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"{\"after\":\"plain\"}"`<br>`temporary files` = `{"/tmp/upload1833720282":{"exists":true,"is_uploaded_file()":false,"bytes":0}}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"upload\":{\"name\":\"empty.txt\",\"mime\":\"text/plain\",\"size\":0,\"error\":0,\"tmpName\":\"/tmp/upload4094242543\"}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"{\"after\":\"plain\"}"`<br>`temporary files` = `{"/tmp/upload4094242543":{"exists":true,"is_uploaded_file()":false,"bytes":0}}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"192 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"192 bytes"`<br>`temporary files` = `[]` |

### Results for `post-no-name-field`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: File Upload Mime headers garbled in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: File Upload Mime headers garbled"`<br>`temporary files of the request before` = `{"/tmp/phpo9pvmeo5obr25jGtQuI":"gone"}`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: File Upload Mime headers garbled in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: File Upload Mime headers garbled"`<br>`temporary files of the request before` = `{"/tmp/phpn910akan3tjm92qBphR":"gone"}`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: File Upload Mime headers garbled in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: File Upload Mime headers garbled"`<br>`temporary files of the request before` = `{"/tmp/php4s8d5pmi3gp65SXJV9E":"gone"}`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: File Upload Mime headers garbled in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: File Upload Mime headers garbled"`<br>`temporary files of the request before` = `{"/tmp/phpkhrp1ej9gvjvdEqAETO":"gone"}`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: File Upload Mime headers garbled in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: File Upload Mime headers garbled"`<br>`temporary files of the request before` = `{"/tmp/phpnlqhoft497ar5pMcIE6":"gone"}`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: File Upload Mime headers garbled in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: File Upload Mime headers garbled"`<br>`temporary files of the request before` = `{"/tmp/phpjo3b3qge9j67dyEa1JA":"gone"}`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK`, with `Warning: frankenphp_handle_request(): File Upload Mime headers garbled in /app/servers/frankenphp-worker/worker.php on line 24` before the report | yes | `error_get_last() at the start` = `"frankenphp_handle_request(): File Upload Mime headers garbled"`<br>`temporary files of the request before` = `{"/tmp/phpj2156c2jnl5p1lhvGU9":"gone"}`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK`, with `Warning: frankenphp_handle_request(): File Upload Mime headers garbled in /app/servers/frankenphp-worker/worker.php on line 24` before the report | yes | `error_get_last() at the start` = `"frankenphp_handle_request(): File Upload Mime headers garbled"`<br>`temporary files of the request before` = `{"/tmp/phphrnn9etanma38JgyMeX":"gone"}`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: File Upload Mime headers garbled in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: File Upload Mime headers garbled"`<br>`temporary files of the request before` = `{"/tmp/phpmmsdbgb4urlkfIuDOFG":"gone"}`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: File Upload Mime headers garbled in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: File Upload Mime headers garbled"`<br>`temporary files of the request before` = `{"/tmp/php9o7ovv77c32b3bD33zn":"gone"}`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: File Upload Mime headers garbled in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: File Upload Mime headers garbled"`<br>`temporary files of the request before` = `{"/tmp/phpgcn0lciid8b73lGmBXZ":"gone"}`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: File Upload Mime headers garbled in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: File Upload Mime headers garbled"`<br>`temporary files of the request before` = `{"/tmp/phpmqj9b235f9udfcuEVOh":"gone"}`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload1833720282":"gone"}`<br>`payload body` = `"{\"after\":\"plain\"}"`<br>`temporary files` = `[]` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload4094242543":"gone"}`<br>`payload body` = `"{\"after\":\"plain\"}"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"137 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"137 bytes"`<br>`temporary files` = `[]` |

### Results for `post-no-name-file`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `[{"name":"orphan.txt","full_path":"orphan.txt","type":"text/plain","tmp_name":"/tmp/phpsvlfmpnor7p3bygbZEv","error":0,"size":12}]`<br>`temporary files` = `{"/tmp/phpsvlfmpnor7p3bygbZEv":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `[{"name":"orphan.txt","full_path":"orphan.txt","type":"text/plain","tmp_name":"/tmp/phpd4cg59lc5pknbsPVhpG","error":0,"size":12}]`<br>`temporary files` = `{"/tmp/phpd4cg59lc5pknbsPVhpG":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `[{"name":"orphan.txt","full_path":"orphan.txt","type":"text/plain","tmp_name":"/tmp/phpegh5ka70fudi99lt2sP","error":0,"size":12}]`<br>`temporary files` = `{"/tmp/phpegh5ka70fudi99lt2sP":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `[{"name":"orphan.txt","full_path":"orphan.txt","type":"text/plain","tmp_name":"/tmp/phpm0fpg3ics6rj9agPYOL","error":0,"size":12}]`<br>`temporary files` = `{"/tmp/phpm0fpg3ics6rj9agPYOL":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `[{"name":"orphan.txt","full_path":"orphan.txt","type":"text/plain","tmp_name":"/tmp/phpjnd9ve74vqvg39weTeM","error":0,"size":12}]`<br>`temporary files` = `{"/tmp/phpjnd9ve74vqvg39weTeM":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `[{"name":"orphan.txt","full_path":"orphan.txt","type":"text/plain","tmp_name":"/tmp/php9ocjclcci79n1Yf58ng","error":0,"size":12}]`<br>`temporary files` = `{"/tmp/php9ocjclcci79n1Yf58ng":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `[{"name":"orphan.txt","full_path":"orphan.txt","type":"text/plain","tmp_name":"/tmp/phpakoin5bfa0mn4r68MJG","error":0,"size":12}]`<br>`temporary files` = `{"/tmp/phpakoin5bfa0mn4r68MJG":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `[{"name":"orphan.txt","full_path":"orphan.txt","type":"text/plain","tmp_name":"/tmp/php4taghl2b7d1gcdEQc8S","error":0,"size":12}]`<br>`temporary files` = `{"/tmp/php4taghl2b7d1gcdEQc8S":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `[{"name":"orphan.txt","full_path":"orphan.txt","type":"text/plain","tmp_name":"/tmp/phpoa4p80fdtb8a1CMDqOV","error":0,"size":12}]`<br>`temporary files` = `{"/tmp/phpoa4p80fdtb8a1CMDqOV":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `[{"name":"orphan.txt","full_path":"orphan.txt","type":"text/plain","tmp_name":"/tmp/phpr471i6pu82d8dQ6IOnc","error":0,"size":12}]`<br>`temporary files` = `{"/tmp/phpr471i6pu82d8dQ6IOnc":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `[{"name":"orphan.txt","full_path":"orphan.txt","type":"text/plain","tmp_name":"/tmp/phpiqrlkuvjdb9c0xYzqqF","error":0,"size":12}]`<br>`temporary files` = `{"/tmp/phpiqrlkuvjdb9c0xYzqqF":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `[{"name":"orphan.txt","full_path":"orphan.txt","type":"text/plain","tmp_name":"/tmp/php6kptf7lemj6gfb3C5ZX","error":0,"size":12}]`<br>`temporary files` = `{"/tmp/php6kptf7lemj6gfb3C5ZX":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"{\"after\":\"plain\"}"`<br>`temporary files` = `[]` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"{\"after\":\"plain\"}"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"190 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"190 bytes"`<br>`temporary files` = `[]` |

### Results for `post-field-and-file`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpsvlfmpnor7p3bygbZEv":"gone"}`<br>`$_POST` = `{"x":"text"}`<br>`$_FILES` = `{"x":{"name":"x.txt","full_path":"x.txt","type":"text/plain","tmp_name":"/tmp/phpeup11v86pp0jemKh17L","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpeup11v86pp0jemKh17L":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpd4cg59lc5pknbsPVhpG":"gone"}`<br>`$_POST` = `{"x":"text"}`<br>`$_FILES` = `{"x":{"name":"x.txt","full_path":"x.txt","type":"text/plain","tmp_name":"/tmp/php957cmc39p3rt8h9lXkZ","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/php957cmc39p3rt8h9lXkZ":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpegh5ka70fudi99lt2sP":"gone"}`<br>`$_POST` = `{"x":"text"}`<br>`$_FILES` = `{"x":{"name":"x.txt","full_path":"x.txt","type":"text/plain","tmp_name":"/tmp/phpqvdpq89n9hug7Y6uxK5","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpqvdpq89n9hug7Y6uxK5":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpm0fpg3ics6rj9agPYOL":"gone"}`<br>`$_POST` = `{"x":"text"}`<br>`$_FILES` = `{"x":{"name":"x.txt","full_path":"x.txt","type":"text/plain","tmp_name":"/tmp/phpp039bkog03qg9ddk0KY","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpp039bkog03qg9ddk0KY":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpjnd9ve74vqvg39weTeM":"gone"}`<br>`$_POST` = `{"x":"text"}`<br>`$_FILES` = `{"x":{"name":"x.txt","full_path":"x.txt","type":"text/plain","tmp_name":"/tmp/phpc5qivr11k7gjd8U5okS","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpc5qivr11k7gjd8U5okS":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php9ocjclcci79n1Yf58ng":"gone"}`<br>`$_POST` = `{"x":"text"}`<br>`$_FILES` = `{"x":{"name":"x.txt","full_path":"x.txt","type":"text/plain","tmp_name":"/tmp/php24baa1kiard00fjbenm","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/php24baa1kiard00fjbenm":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpakoin5bfa0mn4r68MJG":"gone"}`<br>`$_POST` = `{"x":"text"}`<br>`$_FILES` = `{"x":{"name":"x.txt","full_path":"x.txt","type":"text/plain","tmp_name":"/tmp/phpt3b2lpoukemubL5f3yF","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpt3b2lpoukemubL5f3yF":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php4taghl2b7d1gcdEQc8S":"gone"}`<br>`$_POST` = `{"x":"text"}`<br>`$_FILES` = `{"x":{"name":"x.txt","full_path":"x.txt","type":"text/plain","tmp_name":"/tmp/php02o91m2q4fb551tr5Bx","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/php02o91m2q4fb551tr5Bx":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpoa4p80fdtb8a1CMDqOV":"gone"}`<br>`$_POST` = `{"x":"text"}`<br>`$_FILES` = `{"x":{"name":"x.txt","full_path":"x.txt","type":"text/plain","tmp_name":"/tmp/phppqbc959be9h73LwUM9I","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phppqbc959be9h73LwUM9I":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpr471i6pu82d8dQ6IOnc":"gone"}`<br>`$_POST` = `{"x":"text"}`<br>`$_FILES` = `{"x":{"name":"x.txt","full_path":"x.txt","type":"text/plain","tmp_name":"/tmp/phpvied4902c15o6EBboAj","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpvied4902c15o6EBboAj":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpiqrlkuvjdb9c0xYzqqF":"gone"}`<br>`$_POST` = `{"x":"text"}`<br>`$_FILES` = `{"x":{"name":"x.txt","full_path":"x.txt","type":"text/plain","tmp_name":"/tmp/phpa8tfrde0062r7w2t94T","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpa8tfrde0062r7w2t94T":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php6kptf7lemj6gfb3C5ZX":"gone"}`<br>`$_POST` = `{"x":"text"}`<br>`$_FILES` = `{"x":{"name":"x.txt","full_path":"x.txt","type":"text/plain","tmp_name":"/tmp/phpf1685ba8dpm35AGSXmT","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpf1685ba8dpm35AGSXmT":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"x\":{\"name\":\"x.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload2035333971\"}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"{\"x\":\"text\"}"`<br>`temporary files` = `{"/tmp/upload2035333971":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"x\":{\"name\":\"x.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload1685157294\"}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"{\"x\":\"text\"}"`<br>`temporary files` = `{"/tmp/upload1685157294":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"190 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"190 bytes"`<br>`temporary files` = `[]` |

### Results for `post-repeated`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpeup11v86pp0jemKh17L":"gone"}`<br>`$_POST` = `{"r":"2"}`<br>`$_FILES` = `{"r":{"name":"2.txt","full_path":"2.txt","type":"text/plain","tmp_name":"/tmp/phpgjuidcv26ncc7fIAsxN","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpgjuidcv26ncc7fIAsxN":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"r":"2"}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php957cmc39p3rt8h9lXkZ":"gone"}`<br>`$_POST` = `{"r":"2"}`<br>`$_FILES` = `{"r":{"name":"2.txt","full_path":"2.txt","type":"text/plain","tmp_name":"/tmp/phpiemil4it7crc544AWba","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpiemil4it7crc544AWba":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"r":"2"}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpqvdpq89n9hug7Y6uxK5":"gone"}`<br>`$_POST` = `{"r":"2"}`<br>`$_FILES` = `{"r":{"name":"2.txt","full_path":"2.txt","type":"text/plain","tmp_name":"/tmp/phpoc65k3eo9cbc2rm3gZR","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpoc65k3eo9cbc2rm3gZR":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"r":"2"}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpp039bkog03qg9ddk0KY":"gone"}`<br>`$_POST` = `{"r":"2"}`<br>`$_FILES` = `{"r":{"name":"2.txt","full_path":"2.txt","type":"text/plain","tmp_name":"/tmp/php9m4achtahi036SvV3HY","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/php9m4achtahi036SvV3HY":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"r":"2"}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpc5qivr11k7gjd8U5okS":"gone"}`<br>`$_POST` = `{"r":"2"}`<br>`$_FILES` = `{"r":{"name":"2.txt","full_path":"2.txt","type":"text/plain","tmp_name":"/tmp/phpqobibv0vnpvjakp7HTk","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpqobibv0vnpvjakp7HTk":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"r":"2"}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php24baa1kiard00fjbenm":"gone"}`<br>`$_POST` = `{"r":"2"}`<br>`$_FILES` = `{"r":{"name":"2.txt","full_path":"2.txt","type":"text/plain","tmp_name":"/tmp/phpimf38a5mr2s83CdzU6M","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpimf38a5mr2s83CdzU6M":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"r":"2"}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpt3b2lpoukemubL5f3yF":"gone"}`<br>`$_POST` = `{"r":"2"}`<br>`$_FILES` = `{"r":{"name":"2.txt","full_path":"2.txt","type":"text/plain","tmp_name":"/tmp/php1bpgpefmnis1849mKta","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/php1bpgpefmnis1849mKta":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"r":"2"}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php02o91m2q4fb551tr5Bx":"gone"}`<br>`$_POST` = `{"r":"2"}`<br>`$_FILES` = `{"r":{"name":"2.txt","full_path":"2.txt","type":"text/plain","tmp_name":"/tmp/phpm787btfcmr8e3GYGhsv","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpm787btfcmr8e3GYGhsv":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"r":"2"}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phppqbc959be9h73LwUM9I":"gone"}`<br>`$_POST` = `{"r":"2"}`<br>`$_FILES` = `{"r":{"name":"2.txt","full_path":"2.txt","type":"text/plain","tmp_name":"/tmp/phpthgc5tekkec64U8G8mE","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpthgc5tekkec64U8G8mE":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"r":"2"}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpvied4902c15o6EBboAj":"gone"}`<br>`$_POST` = `{"r":"2"}`<br>`$_FILES` = `{"r":{"name":"2.txt","full_path":"2.txt","type":"text/plain","tmp_name":"/tmp/phprq7oppp2797v7EspovU","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phprq7oppp2797v7EspovU":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"r":"2"}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpa8tfrde0062r7w2t94T":"gone"}`<br>`$_POST` = `{"r":"2"}`<br>`$_FILES` = `{"r":{"name":"2.txt","full_path":"2.txt","type":"text/plain","tmp_name":"/tmp/phpr85e56pr774h5GeMgH9","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpr85e56pr774h5GeMgH9":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"r":"2"}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpf1685ba8dpm35AGSXmT":"gone"}`<br>`$_POST` = `{"r":"2"}`<br>`$_FILES` = `{"r":{"name":"2.txt","full_path":"2.txt","type":"text/plain","tmp_name":"/tmp/phpjbcg2r6j4fp8czDsS8h","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpjbcg2r6j4fp8czDsS8h":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"r":"2"}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"r\":{\"name\":\"1.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload3023860686\"}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload2035333971":"gone"}`<br>`payload body` = `"{\"r\":\"2\"}"`<br>`temporary files` = `{"/tmp/upload3023860686":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"r\":{\"name\":\"1.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload2399625247\"}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload1685157294":"gone"}`<br>`payload body` = `"{\"r\":\"2\"}"`<br>`temporary files` = `{"/tmp/upload2399625247":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"360 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"360 bytes"`<br>`temporary files` = `[]` |

### Results for `post-list-two`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpgjuidcv26ncc7fIAsxN":"gone"}`<br>`$_POST` = `{"photos":["1","2"]}`<br>`$_FILES` = `{"photos":{"name":["1.txt","2.txt"],"full_path":["1.txt","2.txt"],"type":["text/plain","text/plain"],"tmp_name":["/tmp/phprk2rk9q0cl5l60BfyrJ","/tmp/phpcf1d233p2tjscZNRFbt"],"error":[0,0],"size":[12,12]}}`<br>`temporary files` = `{"/tmp/phprk2rk9q0cl5l60BfyrJ":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpcf1d233p2tjscZNRFbt":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"photos":["1","2"]}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpiemil4it7crc544AWba":"gone"}`<br>`$_POST` = `{"photos":["1","2"]}`<br>`$_FILES` = `{"photos":{"name":["1.txt","2.txt"],"full_path":["1.txt","2.txt"],"type":["text/plain","text/plain"],"tmp_name":["/tmp/phpounv1gu45ilp2125LMy","/tmp/phpcju646f8lc0l2r0OlIz"],"error":[0,0],"size":[12,12]}}`<br>`temporary files` = `{"/tmp/phpounv1gu45ilp2125LMy":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpcju646f8lc0l2r0OlIz":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"photos":["1","2"]}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpoc65k3eo9cbc2rm3gZR":"gone"}`<br>`$_POST` = `{"photos":["1","2"]}`<br>`$_FILES` = `{"photos":{"name":["1.txt","2.txt"],"full_path":["1.txt","2.txt"],"type":["text/plain","text/plain"],"tmp_name":["/tmp/php89a327beocgg7Z17Tdg","/tmp/phpc61o9tin85s070FA1Qt"],"error":[0,0],"size":[12,12]}}`<br>`temporary files` = `{"/tmp/php89a327beocgg7Z17Tdg":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpc61o9tin85s070FA1Qt":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"photos":["1","2"]}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php9m4achtahi036SvV3HY":"gone"}`<br>`$_POST` = `{"photos":["1","2"]}`<br>`$_FILES` = `{"photos":{"name":["1.txt","2.txt"],"full_path":["1.txt","2.txt"],"type":["text/plain","text/plain"],"tmp_name":["/tmp/php6eldrtfhls6jajOKlAR","/tmp/phphmbcvtk234cnbYzPGCw"],"error":[0,0],"size":[12,12]}}`<br>`temporary files` = `{"/tmp/php6eldrtfhls6jajOKlAR":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phphmbcvtk234cnbYzPGCw":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"photos":["1","2"]}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpqobibv0vnpvjakp7HTk":"gone"}`<br>`$_POST` = `{"photos":["1","2"]}`<br>`$_FILES` = `{"photos":{"name":["1.txt","2.txt"],"full_path":["1.txt","2.txt"],"type":["text/plain","text/plain"],"tmp_name":["/tmp/phpaicadjvjombc8VJ85HN","/tmp/phpn185mc1n351t9k5Rxof"],"error":[0,0],"size":[12,12]}}`<br>`temporary files` = `{"/tmp/phpaicadjvjombc8VJ85HN":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpn185mc1n351t9k5Rxof":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"photos":["1","2"]}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpimf38a5mr2s83CdzU6M":"gone"}`<br>`$_POST` = `{"photos":["1","2"]}`<br>`$_FILES` = `{"photos":{"name":["1.txt","2.txt"],"full_path":["1.txt","2.txt"],"type":["text/plain","text/plain"],"tmp_name":["/tmp/phprj80ao49godiaIVxHtN","/tmp/phplv8ulesli8sl5F3FGqV"],"error":[0,0],"size":[12,12]}}`<br>`temporary files` = `{"/tmp/phprj80ao49godiaIVxHtN":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phplv8ulesli8sl5F3FGqV":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"photos":["1","2"]}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php1bpgpefmnis1849mKta":"gone"}`<br>`$_POST` = `{"photos":["1","2"]}`<br>`$_FILES` = `{"photos":{"name":["1.txt","2.txt"],"full_path":["1.txt","2.txt"],"type":["text/plain","text/plain"],"tmp_name":["/tmp/phppnougp3cls7c6oI0BJp","/tmp/phpiuu7rs5d8nuj8z9IRUD"],"error":[0,0],"size":[12,12]}}`<br>`temporary files` = `{"/tmp/phppnougp3cls7c6oI0BJp":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpiuu7rs5d8nuj8z9IRUD":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"photos":["1","2"]}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpm787btfcmr8e3GYGhsv":"gone"}`<br>`$_POST` = `{"photos":["1","2"]}`<br>`$_FILES` = `{"photos":{"name":["1.txt","2.txt"],"full_path":["1.txt","2.txt"],"type":["text/plain","text/plain"],"tmp_name":["/tmp/phpma42m2ce7mpn0wLIHCg","/tmp/phpucqkevbf16r9d6NGWkF"],"error":[0,0],"size":[12,12]}}`<br>`temporary files` = `{"/tmp/phpma42m2ce7mpn0wLIHCg":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpucqkevbf16r9d6NGWkF":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"photos":["1","2"]}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpthgc5tekkec64U8G8mE":"gone"}`<br>`$_POST` = `{"photos":["1","2"]}`<br>`$_FILES` = `{"photos":{"name":["1.txt","2.txt"],"full_path":["1.txt","2.txt"],"type":["text/plain","text/plain"],"tmp_name":["/tmp/phppu19fi2ppsqu0mSfaxf","/tmp/phptn3u1tq8bpo31rKwxPl"],"error":[0,0],"size":[12,12]}}`<br>`temporary files` = `{"/tmp/phppu19fi2ppsqu0mSfaxf":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phptn3u1tq8bpo31rKwxPl":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"photos":["1","2"]}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phprq7oppp2797v7EspovU":"gone"}`<br>`$_POST` = `{"photos":["1","2"]}`<br>`$_FILES` = `{"photos":{"name":["1.txt","2.txt"],"full_path":["1.txt","2.txt"],"type":["text/plain","text/plain"],"tmp_name":["/tmp/phpcsnf7ilv8p2pemu8iDR","/tmp/phpe8dh0q591jic0Oj46hr"],"error":[0,0],"size":[12,12]}}`<br>`temporary files` = `{"/tmp/phpcsnf7ilv8p2pemu8iDR":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpe8dh0q591jic0Oj46hr":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"photos":["1","2"]}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpr85e56pr774h5GeMgH9":"gone"}`<br>`$_POST` = `{"photos":["1","2"]}`<br>`$_FILES` = `{"photos":{"name":["1.txt","2.txt"],"full_path":["1.txt","2.txt"],"type":["text/plain","text/plain"],"tmp_name":["/tmp/phphf6o3bta4nrca09eDeO","/tmp/phpsnp2jnrsr1ua1LgrTj2"],"error":[0,0],"size":[12,12]}}`<br>`temporary files` = `{"/tmp/phphf6o3bta4nrca09eDeO":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpsnp2jnrsr1ua1LgrTj2":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"photos":["1","2"]}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpjbcg2r6j4fp8czDsS8h":"gone"}`<br>`$_POST` = `{"photos":["1","2"]}`<br>`$_FILES` = `{"photos":{"name":["1.txt","2.txt"],"full_path":["1.txt","2.txt"],"type":["text/plain","text/plain"],"tmp_name":["/tmp/phptgm125td11d8dgvBCD3","/tmp/phpllvnj3ho0ter1XeWfLt"],"error":[0,0],"size":[12,12]}}`<br>`temporary files` = `{"/tmp/phptgm125td11d8dgvBCD3":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpllvnj3ho0ter1XeWfLt":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"photos":["1","2"]}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"photos\":[{\"name\":\"1.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload3467383686\"},{\"name\":\"2.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload3120980075\"}]}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload3023860686":"gone"}`<br>`payload body` = `"{\"photos\":[\"1\",\"2\"]}"`<br>`temporary files` = `{"/tmp/upload3467383686":{"exists":true,"is_uploaded_file()":false,"bytes":12},"/tmp/upload3120980075":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"photos\":[{\"name\":\"1.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload3674515637\"},{\"name\":\"2.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload3777247033\"}]}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload2399625247":"gone"}`<br>`payload body` = `"{\"photos\":[\"1\",\"2\"]}"`<br>`temporary files` = `{"/tmp/upload3674515637":{"exists":true,"is_uploaded_file()":false,"bytes":12},"/tmp/upload3777247033":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"388 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"388 bytes"`<br>`temporary files` = `[]` |

### Results for `post-list-three`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phprk2rk9q0cl5l60BfyrJ":"gone","/tmp/phpcf1d233p2tjscZNRFbt":"gone"}`<br>`$_POST` = `{"photos":["1","2","3"]}`<br>`$_FILES` = `{"photos":{"name":["1.txt","2.txt","3.txt"],"full_path":["1.txt","2.txt","3.txt"],"type":["text/plain","text/plain","text/plain"],"tmp_name":["/tmp/php8racj9evjfjffWNjYIQ","/tmp/phpsgldj1u0ukt90Ex5tyf","/tmp/phpvf6nh2emujr5fUGwqbj"],"error":[0,0,0],"size":[12,12,12]}}`<br>`temporary files` = `{"/tmp/php8racj9evjfjffWNjYIQ":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpsgldj1u0ukt90Ex5tyf":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpvf6nh2emujr5fUGwqbj":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"photos":["1","2","3"]}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpounv1gu45ilp2125LMy":"gone","/tmp/phpcju646f8lc0l2r0OlIz":"gone"}`<br>`$_POST` = `{"photos":["1","2","3"]}`<br>`$_FILES` = `{"photos":{"name":["1.txt","2.txt","3.txt"],"full_path":["1.txt","2.txt","3.txt"],"type":["text/plain","text/plain","text/plain"],"tmp_name":["/tmp/phpls0u9jc3pffk8hZw12m","/tmp/phpo0nc1lmsct0175pxq2t","/tmp/phpjmejmhtvp2k59FP1r1m"],"error":[0,0,0],"size":[12,12,12]}}`<br>`temporary files` = `{"/tmp/phpls0u9jc3pffk8hZw12m":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpo0nc1lmsct0175pxq2t":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpjmejmhtvp2k59FP1r1m":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"photos":["1","2","3"]}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php89a327beocgg7Z17Tdg":"gone","/tmp/phpc61o9tin85s070FA1Qt":"gone"}`<br>`$_POST` = `{"photos":["1","2","3"]}`<br>`$_FILES` = `{"photos":{"name":["1.txt","2.txt","3.txt"],"full_path":["1.txt","2.txt","3.txt"],"type":["text/plain","text/plain","text/plain"],"tmp_name":["/tmp/php383jv3oi0vo93wfDNKP","/tmp/phper3tckktkcsj8dv7A06","/tmp/phpdug28qhe89c34n07wlB"],"error":[0,0,0],"size":[12,12,12]}}`<br>`temporary files` = `{"/tmp/php383jv3oi0vo93wfDNKP":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phper3tckktkcsj8dv7A06":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpdug28qhe89c34n07wlB":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"photos":["1","2","3"]}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php6eldrtfhls6jajOKlAR":"gone","/tmp/phphmbcvtk234cnbYzPGCw":"gone"}`<br>`$_POST` = `{"photos":["1","2","3"]}`<br>`$_FILES` = `{"photos":{"name":["1.txt","2.txt","3.txt"],"full_path":["1.txt","2.txt","3.txt"],"type":["text/plain","text/plain","text/plain"],"tmp_name":["/tmp/phpp63jfslsrru70r7dQ3u","/tmp/phpjr6hhgje5hpgaiztggp","/tmp/php8b7jlv5qp89r6IuMTy1"],"error":[0,0,0],"size":[12,12,12]}}`<br>`temporary files` = `{"/tmp/phpp63jfslsrru70r7dQ3u":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpjr6hhgje5hpgaiztggp":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/php8b7jlv5qp89r6IuMTy1":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"photos":["1","2","3"]}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpaicadjvjombc8VJ85HN":"gone","/tmp/phpn185mc1n351t9k5Rxof":"gone"}`<br>`$_POST` = `{"photos":["1","2","3"]}`<br>`$_FILES` = `{"photos":{"name":["1.txt","2.txt","3.txt"],"full_path":["1.txt","2.txt","3.txt"],"type":["text/plain","text/plain","text/plain"],"tmp_name":["/tmp/phpomsu1r217jm9dIK1ZWh","/tmp/php1u351l0kr4g43vYOBt2","/tmp/phpoluajkii63q2a4u7e9j"],"error":[0,0,0],"size":[12,12,12]}}`<br>`temporary files` = `{"/tmp/phpomsu1r217jm9dIK1ZWh":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/php1u351l0kr4g43vYOBt2":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpoluajkii63q2a4u7e9j":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"photos":["1","2","3"]}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phprj80ao49godiaIVxHtN":"gone","/tmp/phplv8ulesli8sl5F3FGqV":"gone"}`<br>`$_POST` = `{"photos":["1","2","3"]}`<br>`$_FILES` = `{"photos":{"name":["1.txt","2.txt","3.txt"],"full_path":["1.txt","2.txt","3.txt"],"type":["text/plain","text/plain","text/plain"],"tmp_name":["/tmp/phptotrpun7q18l56pszpf","/tmp/php0vv4vd9avj7t46dwQlP","/tmp/php897t3bl65oc10acheXr"],"error":[0,0,0],"size":[12,12,12]}}`<br>`temporary files` = `{"/tmp/phptotrpun7q18l56pszpf":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/php0vv4vd9avj7t46dwQlP":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/php897t3bl65oc10acheXr":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"photos":["1","2","3"]}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phppnougp3cls7c6oI0BJp":"gone","/tmp/phpiuu7rs5d8nuj8z9IRUD":"gone"}`<br>`$_POST` = `{"photos":["1","2","3"]}`<br>`$_FILES` = `{"photos":{"name":["1.txt","2.txt","3.txt"],"full_path":["1.txt","2.txt","3.txt"],"type":["text/plain","text/plain","text/plain"],"tmp_name":["/tmp/phpst6tqm63mk272xNgjrU","/tmp/phpjjfim11lmjmh7jYo715","/tmp/phphvp2e09n2ufeeFpdOYl"],"error":[0,0,0],"size":[12,12,12]}}`<br>`temporary files` = `{"/tmp/phpst6tqm63mk272xNgjrU":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpjjfim11lmjmh7jYo715":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phphvp2e09n2ufeeFpdOYl":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"photos":["1","2","3"]}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpma42m2ce7mpn0wLIHCg":"gone","/tmp/phpucqkevbf16r9d6NGWkF":"gone"}`<br>`$_POST` = `{"photos":["1","2","3"]}`<br>`$_FILES` = `{"photos":{"name":["1.txt","2.txt","3.txt"],"full_path":["1.txt","2.txt","3.txt"],"type":["text/plain","text/plain","text/plain"],"tmp_name":["/tmp/php4pv3rtvr5soja2dRs1y","/tmp/php1uu4tqa28cji2zz9KiO","/tmp/phpq2fbbdkcioehfTiePNm"],"error":[0,0,0],"size":[12,12,12]}}`<br>`temporary files` = `{"/tmp/php4pv3rtvr5soja2dRs1y":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/php1uu4tqa28cji2zz9KiO":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpq2fbbdkcioehfTiePNm":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"photos":["1","2","3"]}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phppu19fi2ppsqu0mSfaxf":"gone","/tmp/phptn3u1tq8bpo31rKwxPl":"gone"}`<br>`$_POST` = `{"photos":["1","2","3"]}`<br>`$_FILES` = `{"photos":{"name":["1.txt","2.txt","3.txt"],"full_path":["1.txt","2.txt","3.txt"],"type":["text/plain","text/plain","text/plain"],"tmp_name":["/tmp/php9vpb94ri2f7ieJdRXaW","/tmp/php2gjpml6et8lt4bw4S4A","/tmp/phposi31s07v96cbqT3inn"],"error":[0,0,0],"size":[12,12,12]}}`<br>`temporary files` = `{"/tmp/php9vpb94ri2f7ieJdRXaW":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/php2gjpml6et8lt4bw4S4A":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phposi31s07v96cbqT3inn":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"photos":["1","2","3"]}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpcsnf7ilv8p2pemu8iDR":"gone","/tmp/phpe8dh0q591jic0Oj46hr":"gone"}`<br>`$_POST` = `{"photos":["1","2","3"]}`<br>`$_FILES` = `{"photos":{"name":["1.txt","2.txt","3.txt"],"full_path":["1.txt","2.txt","3.txt"],"type":["text/plain","text/plain","text/plain"],"tmp_name":["/tmp/phpmu57ak48c5vnfUdyTMj","/tmp/phpol4vtnfdkhfv7JUPiPn","/tmp/phpv9iacpkcjuj75mebHYD"],"error":[0,0,0],"size":[12,12,12]}}`<br>`temporary files` = `{"/tmp/phpmu57ak48c5vnfUdyTMj":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpol4vtnfdkhfv7JUPiPn":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpv9iacpkcjuj75mebHYD":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"photos":["1","2","3"]}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phphf6o3bta4nrca09eDeO":"gone","/tmp/phpsnp2jnrsr1ua1LgrTj2":"gone"}`<br>`$_POST` = `{"photos":["1","2","3"]}`<br>`$_FILES` = `{"photos":{"name":["1.txt","2.txt","3.txt"],"full_path":["1.txt","2.txt","3.txt"],"type":["text/plain","text/plain","text/plain"],"tmp_name":["/tmp/phpoan12ian6li17KZBuSz","/tmp/phpipsmbgd27rkn1f017XW","/tmp/phpemh4bq01malv46GdB2W"],"error":[0,0,0],"size":[12,12,12]}}`<br>`temporary files` = `{"/tmp/phpoan12ian6li17KZBuSz":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpipsmbgd27rkn1f017XW":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpemh4bq01malv46GdB2W":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"photos":["1","2","3"]}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phptgm125td11d8dgvBCD3":"gone","/tmp/phpllvnj3ho0ter1XeWfLt":"gone"}`<br>`$_POST` = `{"photos":["1","2","3"]}`<br>`$_FILES` = `{"photos":{"name":["1.txt","2.txt","3.txt"],"full_path":["1.txt","2.txt","3.txt"],"type":["text/plain","text/plain","text/plain"],"tmp_name":["/tmp/php8oj9cps7h1884j7cnqV","/tmp/php2g0v8uiq3iu78aMcQ6i","/tmp/php56kakmdnfrc4dL0pt2j"],"error":[0,0,0],"size":[12,12,12]}}`<br>`temporary files` = `{"/tmp/php8oj9cps7h1884j7cnqV":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/php2g0v8uiq3iu78aMcQ6i":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/php56kakmdnfrc4dL0pt2j":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"photos":["1","2","3"]}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"photos\":[{\"name\":\"1.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload3680369243\"},{\"name\":\"2.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload2950756196\"},{\"name\":\"3.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload4152368884\"}]}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload3467383686":"gone","/tmp/upload3120980075":"gone"}`<br>`payload body` = `"{\"photos\":[\"1\",\"2\",\"3\"]}"`<br>`temporary files` = `{"/tmp/upload3680369243":{"exists":true,"is_uploaded_file()":false,"bytes":12},"/tmp/upload2950756196":{"exists":true,"is_uploaded_file()":false,"bytes":12},"/tmp/upload4152368884":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"photos\":[{\"name\":\"1.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload375340841\"},{\"name\":\"2.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload1948401023\"},{\"name\":\"3.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload4172153512\"}]}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload3674515637":"gone","/tmp/upload3777247033":"gone"}`<br>`payload body` = `"{\"photos\":[\"1\",\"2\",\"3\"]}"`<br>`temporary files` = `{"/tmp/upload375340841":{"exists":true,"is_uploaded_file()":false,"bytes":12},"/tmp/upload1948401023":{"exists":true,"is_uploaded_file()":false,"bytes":12},"/tmp/upload4172153512":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"575 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"575 bytes"`<br>`temporary files` = `[]` |

### Results for `post-nested`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php8racj9evjfjffWNjYIQ":"gone","/tmp/phpsgldj1u0ukt90Ex5tyf":"gone","/tmp/phpvf6nh2emujr5fUGwqbj":"gone"}`<br>`$_POST` = `{"doc":{"a":{"b":"1"}},"d":{"e":{"f":{"g":{"h":"2"}}}}}`<br>`$_FILES` = `{"doc":{"name":{"a":{"b":"1.txt"}},"full_path":{"a":{"b":"1.txt"}},"type":{"a":{"b":"text/plain"}},"tmp_name":{"a":{"b":"/tmp/phpghde67udco0bctYL2fa"}},"error":{"a":{"b":0}},"size":{"a":{"b":12}}},"d":{"name":{"e":{"f":{"g":{"h":"2.txt"}}}},"full_path":{"e":{"f":{"g":{"h":"2.txt"}}}},"type":{"e":{"f":{"g":{"h":"text/plain"}}}},"tmp_name":{"e":{"f":{"g":{"h":"/tmp/phpgf72qp2dmacmcDd9vOE"}}}},"error":{"e":{"f":{"g":{"h":0}}}},"size":{"e":{"f":{"g":{"h":12}}}}}}`<br>`temporary files` = `{"/tmp/phpghde67udco0bctYL2fa":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpgf72qp2dmacmcDd9vOE":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"doc":{"a":{"b":"1"}},"d":{"e":{"f":{"g":{"h":"2"}}}}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpls0u9jc3pffk8hZw12m":"gone","/tmp/phpo0nc1lmsct0175pxq2t":"gone","/tmp/phpjmejmhtvp2k59FP1r1m":"gone"}`<br>`$_POST` = `{"doc":{"a":{"b":"1"}},"d":{"e":{"f":{"g":{"h":"2"}}}}}`<br>`$_FILES` = `{"doc":{"name":{"a":{"b":"1.txt"}},"full_path":{"a":{"b":"1.txt"}},"type":{"a":{"b":"text/plain"}},"tmp_name":{"a":{"b":"/tmp/php794d4j0hup603OTFfU1"}},"error":{"a":{"b":0}},"size":{"a":{"b":12}}},"d":{"name":{"e":{"f":{"g":{"h":"2.txt"}}}},"full_path":{"e":{"f":{"g":{"h":"2.txt"}}}},"type":{"e":{"f":{"g":{"h":"text/plain"}}}},"tmp_name":{"e":{"f":{"g":{"h":"/tmp/phpbn72j5su7249bQOLvXU"}}}},"error":{"e":{"f":{"g":{"h":0}}}},"size":{"e":{"f":{"g":{"h":12}}}}}}`<br>`temporary files` = `{"/tmp/php794d4j0hup603OTFfU1":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpbn72j5su7249bQOLvXU":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"doc":{"a":{"b":"1"}},"d":{"e":{"f":{"g":{"h":"2"}}}}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php383jv3oi0vo93wfDNKP":"gone","/tmp/phper3tckktkcsj8dv7A06":"gone","/tmp/phpdug28qhe89c34n07wlB":"gone"}`<br>`$_POST` = `{"doc":{"a":{"b":"1"}},"d":{"e":{"f":{"g":{"h":"2"}}}}}`<br>`$_FILES` = `{"doc":{"name":{"a":{"b":"1.txt"}},"full_path":{"a":{"b":"1.txt"}},"type":{"a":{"b":"text/plain"}},"tmp_name":{"a":{"b":"/tmp/phpsaclsii2h5ab3d7iEm0"}},"error":{"a":{"b":0}},"size":{"a":{"b":12}}},"d":{"name":{"e":{"f":{"g":{"h":"2.txt"}}}},"full_path":{"e":{"f":{"g":{"h":"2.txt"}}}},"type":{"e":{"f":{"g":{"h":"text/plain"}}}},"tmp_name":{"e":{"f":{"g":{"h":"/tmp/phpkf4sa7umogd37hOaS3t"}}}},"error":{"e":{"f":{"g":{"h":0}}}},"size":{"e":{"f":{"g":{"h":12}}}}}}`<br>`temporary files` = `{"/tmp/phpsaclsii2h5ab3d7iEm0":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpkf4sa7umogd37hOaS3t":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"doc":{"a":{"b":"1"}},"d":{"e":{"f":{"g":{"h":"2"}}}}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpp63jfslsrru70r7dQ3u":"gone","/tmp/phpjr6hhgje5hpgaiztggp":"gone","/tmp/php8b7jlv5qp89r6IuMTy1":"gone"}`<br>`$_POST` = `{"doc":{"a":{"b":"1"}},"d":{"e":{"f":{"g":{"h":"2"}}}}}`<br>`$_FILES` = `{"doc":{"name":{"a":{"b":"1.txt"}},"full_path":{"a":{"b":"1.txt"}},"type":{"a":{"b":"text/plain"}},"tmp_name":{"a":{"b":"/tmp/phpgcjkb02p0um8ccZcym1"}},"error":{"a":{"b":0}},"size":{"a":{"b":12}}},"d":{"name":{"e":{"f":{"g":{"h":"2.txt"}}}},"full_path":{"e":{"f":{"g":{"h":"2.txt"}}}},"type":{"e":{"f":{"g":{"h":"text/plain"}}}},"tmp_name":{"e":{"f":{"g":{"h":"/tmp/phph4bvd393vmk81BvqmZ9"}}}},"error":{"e":{"f":{"g":{"h":0}}}},"size":{"e":{"f":{"g":{"h":12}}}}}}`<br>`temporary files` = `{"/tmp/phpgcjkb02p0um8ccZcym1":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phph4bvd393vmk81BvqmZ9":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"doc":{"a":{"b":"1"}},"d":{"e":{"f":{"g":{"h":"2"}}}}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpomsu1r217jm9dIK1ZWh":"gone","/tmp/php1u351l0kr4g43vYOBt2":"gone","/tmp/phpoluajkii63q2a4u7e9j":"gone"}`<br>`$_POST` = `{"doc":{"a":{"b":"1"}},"d":{"e":{"f":{"g":{"h":"2"}}}}}`<br>`$_FILES` = `{"doc":{"name":{"a":{"b":"1.txt"}},"full_path":{"a":{"b":"1.txt"}},"type":{"a":{"b":"text/plain"}},"tmp_name":{"a":{"b":"/tmp/phpv3ikbsloq0hraCrhvH2"}},"error":{"a":{"b":0}},"size":{"a":{"b":12}}},"d":{"name":{"e":{"f":{"g":{"h":"2.txt"}}}},"full_path":{"e":{"f":{"g":{"h":"2.txt"}}}},"type":{"e":{"f":{"g":{"h":"text/plain"}}}},"tmp_name":{"e":{"f":{"g":{"h":"/tmp/phpldpbkao3qv105WE9OjR"}}}},"error":{"e":{"f":{"g":{"h":0}}}},"size":{"e":{"f":{"g":{"h":12}}}}}}`<br>`temporary files` = `{"/tmp/phpv3ikbsloq0hraCrhvH2":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpldpbkao3qv105WE9OjR":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"doc":{"a":{"b":"1"}},"d":{"e":{"f":{"g":{"h":"2"}}}}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phptotrpun7q18l56pszpf":"gone","/tmp/php0vv4vd9avj7t46dwQlP":"gone","/tmp/php897t3bl65oc10acheXr":"gone"}`<br>`$_POST` = `{"doc":{"a":{"b":"1"}},"d":{"e":{"f":{"g":{"h":"2"}}}}}`<br>`$_FILES` = `{"doc":{"name":{"a":{"b":"1.txt"}},"full_path":{"a":{"b":"1.txt"}},"type":{"a":{"b":"text/plain"}},"tmp_name":{"a":{"b":"/tmp/phpk12m6pi9lso39a8NRwW"}},"error":{"a":{"b":0}},"size":{"a":{"b":12}}},"d":{"name":{"e":{"f":{"g":{"h":"2.txt"}}}},"full_path":{"e":{"f":{"g":{"h":"2.txt"}}}},"type":{"e":{"f":{"g":{"h":"text/plain"}}}},"tmp_name":{"e":{"f":{"g":{"h":"/tmp/php432baug8dbt07tNqvG8"}}}},"error":{"e":{"f":{"g":{"h":0}}}},"size":{"e":{"f":{"g":{"h":12}}}}}}`<br>`temporary files` = `{"/tmp/phpk12m6pi9lso39a8NRwW":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/php432baug8dbt07tNqvG8":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"doc":{"a":{"b":"1"}},"d":{"e":{"f":{"g":{"h":"2"}}}}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpst6tqm63mk272xNgjrU":"gone","/tmp/phpjjfim11lmjmh7jYo715":"gone","/tmp/phphvp2e09n2ufeeFpdOYl":"gone"}`<br>`$_POST` = `{"doc":{"a":{"b":"1"}},"d":{"e":{"f":{"g":{"h":"2"}}}}}`<br>`$_FILES` = `{"doc":{"name":{"a":{"b":"1.txt"}},"full_path":{"a":{"b":"1.txt"}},"type":{"a":{"b":"text/plain"}},"tmp_name":{"a":{"b":"/tmp/phpev4qpp18e2qt76BMmqf"}},"error":{"a":{"b":0}},"size":{"a":{"b":12}}},"d":{"name":{"e":{"f":{"g":{"h":"2.txt"}}}},"full_path":{"e":{"f":{"g":{"h":"2.txt"}}}},"type":{"e":{"f":{"g":{"h":"text/plain"}}}},"tmp_name":{"e":{"f":{"g":{"h":"/tmp/phpdtl03874v8j9dy1nSOm"}}}},"error":{"e":{"f":{"g":{"h":0}}}},"size":{"e":{"f":{"g":{"h":12}}}}}}`<br>`temporary files` = `{"/tmp/phpev4qpp18e2qt76BMmqf":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpdtl03874v8j9dy1nSOm":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"doc":{"a":{"b":"1"}},"d":{"e":{"f":{"g":{"h":"2"}}}}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php4pv3rtvr5soja2dRs1y":"gone","/tmp/php1uu4tqa28cji2zz9KiO":"gone","/tmp/phpq2fbbdkcioehfTiePNm":"gone"}`<br>`$_POST` = `{"doc":{"a":{"b":"1"}},"d":{"e":{"f":{"g":{"h":"2"}}}}}`<br>`$_FILES` = `{"doc":{"name":{"a":{"b":"1.txt"}},"full_path":{"a":{"b":"1.txt"}},"type":{"a":{"b":"text/plain"}},"tmp_name":{"a":{"b":"/tmp/phpqhfrh7smhlb68njJH9Y"}},"error":{"a":{"b":0}},"size":{"a":{"b":12}}},"d":{"name":{"e":{"f":{"g":{"h":"2.txt"}}}},"full_path":{"e":{"f":{"g":{"h":"2.txt"}}}},"type":{"e":{"f":{"g":{"h":"text/plain"}}}},"tmp_name":{"e":{"f":{"g":{"h":"/tmp/phpkoep23bh6clfcYqmYer"}}}},"error":{"e":{"f":{"g":{"h":0}}}},"size":{"e":{"f":{"g":{"h":12}}}}}}`<br>`temporary files` = `{"/tmp/phpqhfrh7smhlb68njJH9Y":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpkoep23bh6clfcYqmYer":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"doc":{"a":{"b":"1"}},"d":{"e":{"f":{"g":{"h":"2"}}}}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php9vpb94ri2f7ieJdRXaW":"gone","/tmp/php2gjpml6et8lt4bw4S4A":"gone","/tmp/phposi31s07v96cbqT3inn":"gone"}`<br>`$_POST` = `{"doc":{"a":{"b":"1"}},"d":{"e":{"f":{"g":{"h":"2"}}}}}`<br>`$_FILES` = `{"doc":{"name":{"a":{"b":"1.txt"}},"full_path":{"a":{"b":"1.txt"}},"type":{"a":{"b":"text/plain"}},"tmp_name":{"a":{"b":"/tmp/phpma28uiis2br37NqLq8I"}},"error":{"a":{"b":0}},"size":{"a":{"b":12}}},"d":{"name":{"e":{"f":{"g":{"h":"2.txt"}}}},"full_path":{"e":{"f":{"g":{"h":"2.txt"}}}},"type":{"e":{"f":{"g":{"h":"text/plain"}}}},"tmp_name":{"e":{"f":{"g":{"h":"/tmp/phpd5dvsrapu60c7Xc2Qdt"}}}},"error":{"e":{"f":{"g":{"h":0}}}},"size":{"e":{"f":{"g":{"h":12}}}}}}`<br>`temporary files` = `{"/tmp/phpma28uiis2br37NqLq8I":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpd5dvsrapu60c7Xc2Qdt":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"doc":{"a":{"b":"1"}},"d":{"e":{"f":{"g":{"h":"2"}}}}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpmu57ak48c5vnfUdyTMj":"gone","/tmp/phpol4vtnfdkhfv7JUPiPn":"gone","/tmp/phpv9iacpkcjuj75mebHYD":"gone"}`<br>`$_POST` = `{"doc":{"a":{"b":"1"}},"d":{"e":{"f":{"g":{"h":"2"}}}}}`<br>`$_FILES` = `{"doc":{"name":{"a":{"b":"1.txt"}},"full_path":{"a":{"b":"1.txt"}},"type":{"a":{"b":"text/plain"}},"tmp_name":{"a":{"b":"/tmp/phpbc31gqu1pqn6crWSfX6"}},"error":{"a":{"b":0}},"size":{"a":{"b":12}}},"d":{"name":{"e":{"f":{"g":{"h":"2.txt"}}}},"full_path":{"e":{"f":{"g":{"h":"2.txt"}}}},"type":{"e":{"f":{"g":{"h":"text/plain"}}}},"tmp_name":{"e":{"f":{"g":{"h":"/tmp/phpmvgutkqagghf8baY24Y"}}}},"error":{"e":{"f":{"g":{"h":0}}}},"size":{"e":{"f":{"g":{"h":12}}}}}}`<br>`temporary files` = `{"/tmp/phpbc31gqu1pqn6crWSfX6":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpmvgutkqagghf8baY24Y":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"doc":{"a":{"b":"1"}},"d":{"e":{"f":{"g":{"h":"2"}}}}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpoan12ian6li17KZBuSz":"gone","/tmp/phpipsmbgd27rkn1f017XW":"gone","/tmp/phpemh4bq01malv46GdB2W":"gone"}`<br>`$_POST` = `{"doc":{"a":{"b":"1"}},"d":{"e":{"f":{"g":{"h":"2"}}}}}`<br>`$_FILES` = `{"doc":{"name":{"a":{"b":"1.txt"}},"full_path":{"a":{"b":"1.txt"}},"type":{"a":{"b":"text/plain"}},"tmp_name":{"a":{"b":"/tmp/phpsqn2pnh22ve9b3pFKP3"}},"error":{"a":{"b":0}},"size":{"a":{"b":12}}},"d":{"name":{"e":{"f":{"g":{"h":"2.txt"}}}},"full_path":{"e":{"f":{"g":{"h":"2.txt"}}}},"type":{"e":{"f":{"g":{"h":"text/plain"}}}},"tmp_name":{"e":{"f":{"g":{"h":"/tmp/php3jkm0s7prrf6bMZNfVo"}}}},"error":{"e":{"f":{"g":{"h":0}}}},"size":{"e":{"f":{"g":{"h":12}}}}}}`<br>`temporary files` = `{"/tmp/phpsqn2pnh22ve9b3pFKP3":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/php3jkm0s7prrf6bMZNfVo":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"doc":{"a":{"b":"1"}},"d":{"e":{"f":{"g":{"h":"2"}}}}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php8oj9cps7h1884j7cnqV":"gone","/tmp/php2g0v8uiq3iu78aMcQ6i":"gone","/tmp/php56kakmdnfrc4dL0pt2j":"gone"}`<br>`$_POST` = `{"doc":{"a":{"b":"1"}},"d":{"e":{"f":{"g":{"h":"2"}}}}}`<br>`$_FILES` = `{"doc":{"name":{"a":{"b":"1.txt"}},"full_path":{"a":{"b":"1.txt"}},"type":{"a":{"b":"text/plain"}},"tmp_name":{"a":{"b":"/tmp/phpebmal9orsfjj3xqPLAz"}},"error":{"a":{"b":0}},"size":{"a":{"b":12}}},"d":{"name":{"e":{"f":{"g":{"h":"2.txt"}}}},"full_path":{"e":{"f":{"g":{"h":"2.txt"}}}},"type":{"e":{"f":{"g":{"h":"text/plain"}}}},"tmp_name":{"e":{"f":{"g":{"h":"/tmp/php3291jntt79lq7JzPPLF"}}}},"error":{"e":{"f":{"g":{"h":0}}}},"size":{"e":{"f":{"g":{"h":12}}}}}}`<br>`temporary files` = `{"/tmp/phpebmal9orsfjj3xqPLAz":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/php3291jntt79lq7JzPPLF":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"doc":{"a":{"b":"1"}},"d":{"e":{"f":{"g":{"h":"2"}}}}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"d\":{\"e\":{\"f\":{\"g\":{\"h\":{\"name\":\"2.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload3787668968\"}}}}},\"doc\":{\"a\":{\"b\":{\"name\":\"1.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload417466716\"}}}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload3680369243":"gone","/tmp/upload2950756196":"gone","/tmp/upload4152368884":"gone"}`<br>`payload body` = `"{\"d\":{\"e\":{\"f\":{\"g\":{\"h\":\"2\"}}}},\"doc\":{\"a\":{\"b\":\"1\"}}}"`<br>`temporary files` = `{"/tmp/upload3787668968":{"exists":true,"is_uploaded_file()":false,"bytes":12},"/tmp/upload417466716":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"d\":{\"e\":{\"f\":{\"g\":{\"h\":{\"name\":\"2.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload4007628119\"}}}}},\"doc\":{\"a\":{\"b\":{\"name\":\"1.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload440242327\"}}}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload375340841":"gone","/tmp/upload1948401023":"gone","/tmp/upload4172153512":"gone"}`<br>`payload body` = `"{\"d\":{\"e\":{\"f\":{\"g\":{\"h\":\"2\"}}}},\"doc\":{\"a\":{\"b\":\"1\"}}}"`<br>`temporary files` = `{"/tmp/upload4007628119":{"exists":true,"is_uploaded_file()":false,"bytes":12},"/tmp/upload440242327":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"400 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"400 bytes"`<br>`temporary files` = `[]` |

### Results for `post-indexes`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpghde67udco0bctYL2fa":"gone","/tmp/phpgf72qp2dmacmcDd9vOE":"gone"}`<br>`$_POST` = `{"i":{"0":"1","5":"2"}}`<br>`$_FILES` = `{"i":{"name":{"0":"1.txt","5":"2.txt"},"full_path":{"0":"1.txt","5":"2.txt"},"type":{"0":"text/plain","5":"text/plain"},"tmp_name":{"0":"/tmp/phprr8ta0hsfb0b1zQaBoV","5":"/tmp/phprdc6ar0cl2hb2WCbEp1"},"error":{"0":0,"5":0},"size":{"0":12,"5":12}}}`<br>`temporary files` = `{"/tmp/phprr8ta0hsfb0b1zQaBoV":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phprdc6ar0cl2hb2WCbEp1":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"i":{"0":"1","5":"2"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php794d4j0hup603OTFfU1":"gone","/tmp/phpbn72j5su7249bQOLvXU":"gone"}`<br>`$_POST` = `{"i":{"0":"1","5":"2"}}`<br>`$_FILES` = `{"i":{"name":{"0":"1.txt","5":"2.txt"},"full_path":{"0":"1.txt","5":"2.txt"},"type":{"0":"text/plain","5":"text/plain"},"tmp_name":{"0":"/tmp/phpg241i9pp9audfodpxgn","5":"/tmp/phpkc8581ge5b68fJ0EQq6"},"error":{"0":0,"5":0},"size":{"0":12,"5":12}}}`<br>`temporary files` = `{"/tmp/phpg241i9pp9audfodpxgn":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpkc8581ge5b68fJ0EQq6":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"i":{"0":"1","5":"2"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpsaclsii2h5ab3d7iEm0":"gone","/tmp/phpkf4sa7umogd37hOaS3t":"gone"}`<br>`$_POST` = `{"i":{"0":"1","5":"2"}}`<br>`$_FILES` = `{"i":{"name":{"0":"1.txt","5":"2.txt"},"full_path":{"0":"1.txt","5":"2.txt"},"type":{"0":"text/plain","5":"text/plain"},"tmp_name":{"0":"/tmp/phpmc4rc2k7s6k46BUdgXK","5":"/tmp/php4oqsgmj2heur9KWnSGO"},"error":{"0":0,"5":0},"size":{"0":12,"5":12}}}`<br>`temporary files` = `{"/tmp/phpmc4rc2k7s6k46BUdgXK":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/php4oqsgmj2heur9KWnSGO":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"i":{"0":"1","5":"2"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpgcjkb02p0um8ccZcym1":"gone","/tmp/phph4bvd393vmk81BvqmZ9":"gone"}`<br>`$_POST` = `{"i":{"0":"1","5":"2"}}`<br>`$_FILES` = `{"i":{"name":{"0":"1.txt","5":"2.txt"},"full_path":{"0":"1.txt","5":"2.txt"},"type":{"0":"text/plain","5":"text/plain"},"tmp_name":{"0":"/tmp/phpjiajr9caa1gr112lI4P","5":"/tmp/phpe9kj3fekaa0pb5XEuNO"},"error":{"0":0,"5":0},"size":{"0":12,"5":12}}}`<br>`temporary files` = `{"/tmp/phpjiajr9caa1gr112lI4P":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpe9kj3fekaa0pb5XEuNO":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"i":{"0":"1","5":"2"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpv3ikbsloq0hraCrhvH2":"gone","/tmp/phpldpbkao3qv105WE9OjR":"gone"}`<br>`$_POST` = `{"i":{"0":"1","5":"2"}}`<br>`$_FILES` = `{"i":{"name":{"0":"1.txt","5":"2.txt"},"full_path":{"0":"1.txt","5":"2.txt"},"type":{"0":"text/plain","5":"text/plain"},"tmp_name":{"0":"/tmp/php2q7mce6qfc6g5OU8uSH","5":"/tmp/phpecl6v0973ha9dYPqzcx"},"error":{"0":0,"5":0},"size":{"0":12,"5":12}}}`<br>`temporary files` = `{"/tmp/php2q7mce6qfc6g5OU8uSH":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpecl6v0973ha9dYPqzcx":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"i":{"0":"1","5":"2"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpk12m6pi9lso39a8NRwW":"gone","/tmp/php432baug8dbt07tNqvG8":"gone"}`<br>`$_POST` = `{"i":{"0":"1","5":"2"}}`<br>`$_FILES` = `{"i":{"name":{"0":"1.txt","5":"2.txt"},"full_path":{"0":"1.txt","5":"2.txt"},"type":{"0":"text/plain","5":"text/plain"},"tmp_name":{"0":"/tmp/phpi8i49dbqqkkbfimNp9Q","5":"/tmp/phprcof6qp4o2t61uMA32S"},"error":{"0":0,"5":0},"size":{"0":12,"5":12}}}`<br>`temporary files` = `{"/tmp/phpi8i49dbqqkkbfimNp9Q":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phprcof6qp4o2t61uMA32S":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"i":{"0":"1","5":"2"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpev4qpp18e2qt76BMmqf":"gone","/tmp/phpdtl03874v8j9dy1nSOm":"gone"}`<br>`$_POST` = `{"i":{"0":"1","5":"2"}}`<br>`$_FILES` = `{"i":{"name":{"0":"1.txt","5":"2.txt"},"full_path":{"0":"1.txt","5":"2.txt"},"type":{"0":"text/plain","5":"text/plain"},"tmp_name":{"0":"/tmp/phpslkgv4478o3e9Q6Fvpy","5":"/tmp/php9htj2mcftv9qb98xiaF"},"error":{"0":0,"5":0},"size":{"0":12,"5":12}}}`<br>`temporary files` = `{"/tmp/phpslkgv4478o3e9Q6Fvpy":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/php9htj2mcftv9qb98xiaF":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"i":{"0":"1","5":"2"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpqhfrh7smhlb68njJH9Y":"gone","/tmp/phpkoep23bh6clfcYqmYer":"gone"}`<br>`$_POST` = `{"i":{"0":"1","5":"2"}}`<br>`$_FILES` = `{"i":{"name":{"0":"1.txt","5":"2.txt"},"full_path":{"0":"1.txt","5":"2.txt"},"type":{"0":"text/plain","5":"text/plain"},"tmp_name":{"0":"/tmp/php625h585tu2u05v91PdS","5":"/tmp/phphk2mh53kfpbq8f3UGkf"},"error":{"0":0,"5":0},"size":{"0":12,"5":12}}}`<br>`temporary files` = `{"/tmp/php625h585tu2u05v91PdS":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phphk2mh53kfpbq8f3UGkf":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"i":{"0":"1","5":"2"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpma28uiis2br37NqLq8I":"gone","/tmp/phpd5dvsrapu60c7Xc2Qdt":"gone"}`<br>`$_POST` = `{"i":{"0":"1","5":"2"}}`<br>`$_FILES` = `{"i":{"name":{"0":"1.txt","5":"2.txt"},"full_path":{"0":"1.txt","5":"2.txt"},"type":{"0":"text/plain","5":"text/plain"},"tmp_name":{"0":"/tmp/php46ab5am9g5584QxJs86","5":"/tmp/phpu1rblsp4qgr2dpl1KMH"},"error":{"0":0,"5":0},"size":{"0":12,"5":12}}}`<br>`temporary files` = `{"/tmp/php46ab5am9g5584QxJs86":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpu1rblsp4qgr2dpl1KMH":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"i":{"0":"1","5":"2"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpbc31gqu1pqn6crWSfX6":"gone","/tmp/phpmvgutkqagghf8baY24Y":"gone"}`<br>`$_POST` = `{"i":{"0":"1","5":"2"}}`<br>`$_FILES` = `{"i":{"name":{"0":"1.txt","5":"2.txt"},"full_path":{"0":"1.txt","5":"2.txt"},"type":{"0":"text/plain","5":"text/plain"},"tmp_name":{"0":"/tmp/phppo29fd9spatv2FOA7ZZ","5":"/tmp/phpl2pdd8d7e4vr1XIkBZH"},"error":{"0":0,"5":0},"size":{"0":12,"5":12}}}`<br>`temporary files` = `{"/tmp/phppo29fd9spatv2FOA7ZZ":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpl2pdd8d7e4vr1XIkBZH":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"i":{"0":"1","5":"2"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpsqn2pnh22ve9b3pFKP3":"gone","/tmp/php3jkm0s7prrf6bMZNfVo":"gone"}`<br>`$_POST` = `{"i":{"0":"1","5":"2"}}`<br>`$_FILES` = `{"i":{"name":{"0":"1.txt","5":"2.txt"},"full_path":{"0":"1.txt","5":"2.txt"},"type":{"0":"text/plain","5":"text/plain"},"tmp_name":{"0":"/tmp/php9e78o50gt3su1jmNgjZ","5":"/tmp/php1vv16nlnks069QGpMAG"},"error":{"0":0,"5":0},"size":{"0":12,"5":12}}}`<br>`temporary files` = `{"/tmp/php9e78o50gt3su1jmNgjZ":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/php1vv16nlnks069QGpMAG":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"i":{"0":"1","5":"2"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpebmal9orsfjj3xqPLAz":"gone","/tmp/php3291jntt79lq7JzPPLF":"gone"}`<br>`$_POST` = `{"i":{"0":"1","5":"2"}}`<br>`$_FILES` = `{"i":{"name":{"0":"1.txt","5":"2.txt"},"full_path":{"0":"1.txt","5":"2.txt"},"type":{"0":"text/plain","5":"text/plain"},"tmp_name":{"0":"/tmp/php02mt8o04hkqd4wg5fuM","5":"/tmp/phppb6v678prln8dWGVg4V"},"error":{"0":0,"5":0},"size":{"0":12,"5":12}}}`<br>`temporary files` = `{"/tmp/php02mt8o04hkqd4wg5fuM":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phppb6v678prln8dWGVg4V":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"i":{"0":"1","5":"2"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"i\":{\"0\":{\"name\":\"1.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload3850830372\"},\"5\":{\"name\":\"2.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload2265117944\"}}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload3787668968":"gone","/tmp/upload417466716":"gone"}`<br>`payload body` = `"{\"i\":{\"0\":\"1\",\"5\":\"2\"}}"`<br>`temporary files` = `{"/tmp/upload3850830372":{"exists":true,"is_uploaded_file()":false,"bytes":12},"/tmp/upload2265117944":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"i\":{\"0\":{\"name\":\"1.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload1769280247\"},\"5\":{\"name\":\"2.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload853050465\"}}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload4007628119":"gone","/tmp/upload440242327":"gone"}`<br>`payload body` = `"{\"i\":{\"0\":\"1\",\"5\":\"2\"}}"`<br>`temporary files` = `{"/tmp/upload1769280247":{"exists":true,"is_uploaded_file()":false,"bytes":12},"/tmp/upload853050465":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"372 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"372 bytes"`<br>`temporary files` = `[]` |

### Results for `post-index-then-empty`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phprr8ta0hsfb0b1zQaBoV":"gone","/tmp/phprdc6ar0cl2hb2WCbEp1":"gone"}`<br>`$_POST` = `{"j":{"5":"1","6":"2"}}`<br>`$_FILES` = `{"j":{"name":{"5":"1.txt","6":"2.txt"},"full_path":{"5":"1.txt","6":"2.txt"},"type":{"5":"text/plain","6":"text/plain"},"tmp_name":{"5":"/tmp/phpts83o09m08d769uMSbY","6":"/tmp/phpmvedhbn2r0ap3Z4viPL"},"error":{"5":0,"6":0},"size":{"5":12,"6":12}}}`<br>`temporary files` = `{"/tmp/phpts83o09m08d769uMSbY":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpmvedhbn2r0ap3Z4viPL":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"j":{"5":"1","6":"2"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpg241i9pp9audfodpxgn":"gone","/tmp/phpkc8581ge5b68fJ0EQq6":"gone"}`<br>`$_POST` = `{"j":{"5":"1","6":"2"}}`<br>`$_FILES` = `{"j":{"name":{"5":"1.txt","6":"2.txt"},"full_path":{"5":"1.txt","6":"2.txt"},"type":{"5":"text/plain","6":"text/plain"},"tmp_name":{"5":"/tmp/phpeenb36fi0n9o04rQdOH","6":"/tmp/phpqrgks2hft6et8GZXISe"},"error":{"5":0,"6":0},"size":{"5":12,"6":12}}}`<br>`temporary files` = `{"/tmp/phpeenb36fi0n9o04rQdOH":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpqrgks2hft6et8GZXISe":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"j":{"5":"1","6":"2"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpmc4rc2k7s6k46BUdgXK":"gone","/tmp/php4oqsgmj2heur9KWnSGO":"gone"}`<br>`$_POST` = `{"j":{"5":"1","6":"2"}}`<br>`$_FILES` = `{"j":{"name":{"5":"1.txt","6":"2.txt"},"full_path":{"5":"1.txt","6":"2.txt"},"type":{"5":"text/plain","6":"text/plain"},"tmp_name":{"5":"/tmp/phpvhbqh235sjkmfSTHskX","6":"/tmp/php6i1t73c1c51c4VmYn2v"},"error":{"5":0,"6":0},"size":{"5":12,"6":12}}}`<br>`temporary files` = `{"/tmp/phpvhbqh235sjkmfSTHskX":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/php6i1t73c1c51c4VmYn2v":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"j":{"5":"1","6":"2"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpjiajr9caa1gr112lI4P":"gone","/tmp/phpe9kj3fekaa0pb5XEuNO":"gone"}`<br>`$_POST` = `{"j":{"5":"1","6":"2"}}`<br>`$_FILES` = `{"j":{"name":{"5":"1.txt","6":"2.txt"},"full_path":{"5":"1.txt","6":"2.txt"},"type":{"5":"text/plain","6":"text/plain"},"tmp_name":{"5":"/tmp/phpjhug0n5apgp4b5pjBbh","6":"/tmp/phpf6g18esnad1sd4O40zz"},"error":{"5":0,"6":0},"size":{"5":12,"6":12}}}`<br>`temporary files` = `{"/tmp/phpjhug0n5apgp4b5pjBbh":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpf6g18esnad1sd4O40zz":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"j":{"5":"1","6":"2"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php2q7mce6qfc6g5OU8uSH":"gone","/tmp/phpecl6v0973ha9dYPqzcx":"gone"}`<br>`$_POST` = `{"j":{"5":"1","6":"2"}}`<br>`$_FILES` = `{"j":{"name":{"5":"1.txt","6":"2.txt"},"full_path":{"5":"1.txt","6":"2.txt"},"type":{"5":"text/plain","6":"text/plain"},"tmp_name":{"5":"/tmp/phpds3q61ou5hbteo2NuU0","6":"/tmp/phpjq91f2vt8hfrdQ8vnGK"},"error":{"5":0,"6":0},"size":{"5":12,"6":12}}}`<br>`temporary files` = `{"/tmp/phpds3q61ou5hbteo2NuU0":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpjq91f2vt8hfrdQ8vnGK":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"j":{"5":"1","6":"2"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpi8i49dbqqkkbfimNp9Q":"gone","/tmp/phprcof6qp4o2t61uMA32S":"gone"}`<br>`$_POST` = `{"j":{"5":"1","6":"2"}}`<br>`$_FILES` = `{"j":{"name":{"5":"1.txt","6":"2.txt"},"full_path":{"5":"1.txt","6":"2.txt"},"type":{"5":"text/plain","6":"text/plain"},"tmp_name":{"5":"/tmp/php5j1sbpa2ovfv3Uspo84","6":"/tmp/phpp3toupu9ugba6xmYbAn"},"error":{"5":0,"6":0},"size":{"5":12,"6":12}}}`<br>`temporary files` = `{"/tmp/php5j1sbpa2ovfv3Uspo84":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpp3toupu9ugba6xmYbAn":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"j":{"5":"1","6":"2"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpslkgv4478o3e9Q6Fvpy":"gone","/tmp/php9htj2mcftv9qb98xiaF":"gone"}`<br>`$_POST` = `{"j":{"5":"1","6":"2"}}`<br>`$_FILES` = `{"j":{"name":{"5":"1.txt","6":"2.txt"},"full_path":{"5":"1.txt","6":"2.txt"},"type":{"5":"text/plain","6":"text/plain"},"tmp_name":{"5":"/tmp/phpqokbefru5pob47fxfPA","6":"/tmp/php7e8v2qje8v0p1r1RdrA"},"error":{"5":0,"6":0},"size":{"5":12,"6":12}}}`<br>`temporary files` = `{"/tmp/phpqokbefru5pob47fxfPA":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/php7e8v2qje8v0p1r1RdrA":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"j":{"5":"1","6":"2"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php625h585tu2u05v91PdS":"gone","/tmp/phphk2mh53kfpbq8f3UGkf":"gone"}`<br>`$_POST` = `{"j":{"5":"1","6":"2"}}`<br>`$_FILES` = `{"j":{"name":{"5":"1.txt","6":"2.txt"},"full_path":{"5":"1.txt","6":"2.txt"},"type":{"5":"text/plain","6":"text/plain"},"tmp_name":{"5":"/tmp/php63tnf41qbo3p1yG7Lde","6":"/tmp/phps531a3pfaubf69Gdk9h"},"error":{"5":0,"6":0},"size":{"5":12,"6":12}}}`<br>`temporary files` = `{"/tmp/php63tnf41qbo3p1yG7Lde":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phps531a3pfaubf69Gdk9h":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"j":{"5":"1","6":"2"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php46ab5am9g5584QxJs86":"gone","/tmp/phpu1rblsp4qgr2dpl1KMH":"gone"}`<br>`$_POST` = `{"j":{"5":"1","6":"2"}}`<br>`$_FILES` = `{"j":{"name":{"5":"1.txt","6":"2.txt"},"full_path":{"5":"1.txt","6":"2.txt"},"type":{"5":"text/plain","6":"text/plain"},"tmp_name":{"5":"/tmp/phpstmveavil6e01hW6JQo","6":"/tmp/phplqjr5mvj1gtc1aVbFdg"},"error":{"5":0,"6":0},"size":{"5":12,"6":12}}}`<br>`temporary files` = `{"/tmp/phpstmveavil6e01hW6JQo":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phplqjr5mvj1gtc1aVbFdg":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"j":{"5":"1","6":"2"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phppo29fd9spatv2FOA7ZZ":"gone","/tmp/phpl2pdd8d7e4vr1XIkBZH":"gone"}`<br>`$_POST` = `{"j":{"5":"1","6":"2"}}`<br>`$_FILES` = `{"j":{"name":{"5":"1.txt","6":"2.txt"},"full_path":{"5":"1.txt","6":"2.txt"},"type":{"5":"text/plain","6":"text/plain"},"tmp_name":{"5":"/tmp/php6fqo7fm6178215tnb2I","6":"/tmp/phpitdm608fns2ufifiq0T"},"error":{"5":0,"6":0},"size":{"5":12,"6":12}}}`<br>`temporary files` = `{"/tmp/php6fqo7fm6178215tnb2I":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpitdm608fns2ufifiq0T":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"j":{"5":"1","6":"2"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php9e78o50gt3su1jmNgjZ":"gone","/tmp/php1vv16nlnks069QGpMAG":"gone"}`<br>`$_POST` = `{"j":{"5":"1","6":"2"}}`<br>`$_FILES` = `{"j":{"name":{"5":"1.txt","6":"2.txt"},"full_path":{"5":"1.txt","6":"2.txt"},"type":{"5":"text/plain","6":"text/plain"},"tmp_name":{"5":"/tmp/php1p66905g6jrd9I9vaKq","6":"/tmp/php1drbkp8dutfrfHoO601"},"error":{"5":0,"6":0},"size":{"5":12,"6":12}}}`<br>`temporary files` = `{"/tmp/php1p66905g6jrd9I9vaKq":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/php1drbkp8dutfrfHoO601":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"j":{"5":"1","6":"2"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php02mt8o04hkqd4wg5fuM":"gone","/tmp/phppb6v678prln8dWGVg4V":"gone"}`<br>`$_POST` = `{"j":{"5":"1","6":"2"}}`<br>`$_FILES` = `{"j":{"name":{"5":"1.txt","6":"2.txt"},"full_path":{"5":"1.txt","6":"2.txt"},"type":{"5":"text/plain","6":"text/plain"},"tmp_name":{"5":"/tmp/php6kecpss9etqc972TsaK","6":"/tmp/phphufvlm42633v4IRneiz"},"error":{"5":0,"6":0},"size":{"5":12,"6":12}}}`<br>`temporary files` = `{"/tmp/php6kecpss9etqc972TsaK":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phphufvlm42633v4IRneiz":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"j":{"5":"1","6":"2"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `roadrunner-8.5` | `HTTP/1.1 400 Bad Request` | no |  |
| `roadrunner-8.6` | `HTTP/1.1 400 Bad Request` | no |  |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"370 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"370 bytes"`<br>`temporary files` = `[]` |

### Results for `post-keyed-lists`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpts83o09m08d769uMSbY":"gone","/tmp/phpmvedhbn2r0ap3Z4viPL":"gone"}`<br>`$_POST` = `{"k":[{"b":"1"},{"b":"2"}]}`<br>`$_FILES` = `{"k":{"name":[{"b":"1.txt"},{"b":"2.txt"}],"full_path":[{"b":"1.txt"},{"b":"2.txt"}],"type":[{"b":"text/plain"},{"b":"text/plain"}],"tmp_name":[{"b":"/tmp/phpvpmeq1791k1eadACaHg"},{"b":"/tmp/phpdv1a7ccsbjf5dFviFil"}],"error":[{"b":0},{"b":0}],"size":[{"b":12},{"b":12}]}}`<br>`temporary files` = `{"/tmp/phpvpmeq1791k1eadACaHg":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpdv1a7ccsbjf5dFviFil":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"k":[{"b":"1"},{"b":"2"}]}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpeenb36fi0n9o04rQdOH":"gone","/tmp/phpqrgks2hft6et8GZXISe":"gone"}`<br>`$_POST` = `{"k":[{"b":"1"},{"b":"2"}]}`<br>`$_FILES` = `{"k":{"name":[{"b":"1.txt"},{"b":"2.txt"}],"full_path":[{"b":"1.txt"},{"b":"2.txt"}],"type":[{"b":"text/plain"},{"b":"text/plain"}],"tmp_name":[{"b":"/tmp/phpa0t4jraaokqc3xtmpDZ"},{"b":"/tmp/phpv3a0if9003bi5hNBtHZ"}],"error":[{"b":0},{"b":0}],"size":[{"b":12},{"b":12}]}}`<br>`temporary files` = `{"/tmp/phpa0t4jraaokqc3xtmpDZ":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpv3a0if9003bi5hNBtHZ":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"k":[{"b":"1"},{"b":"2"}]}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpvhbqh235sjkmfSTHskX":"gone","/tmp/php6i1t73c1c51c4VmYn2v":"gone"}`<br>`$_POST` = `{"k":[{"b":"1"},{"b":"2"}]}`<br>`$_FILES` = `{"k":{"name":[{"b":"1.txt"},{"b":"2.txt"}],"full_path":[{"b":"1.txt"},{"b":"2.txt"}],"type":[{"b":"text/plain"},{"b":"text/plain"}],"tmp_name":[{"b":"/tmp/phpl01139fs19hidUEilfO"},{"b":"/tmp/php7bb71v3ulre9eP3o7gh"}],"error":[{"b":0},{"b":0}],"size":[{"b":12},{"b":12}]}}`<br>`temporary files` = `{"/tmp/phpl01139fs19hidUEilfO":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/php7bb71v3ulre9eP3o7gh":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"k":[{"b":"1"},{"b":"2"}]}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpjhug0n5apgp4b5pjBbh":"gone","/tmp/phpf6g18esnad1sd4O40zz":"gone"}`<br>`$_POST` = `{"k":[{"b":"1"},{"b":"2"}]}`<br>`$_FILES` = `{"k":{"name":[{"b":"1.txt"},{"b":"2.txt"}],"full_path":[{"b":"1.txt"},{"b":"2.txt"}],"type":[{"b":"text/plain"},{"b":"text/plain"}],"tmp_name":[{"b":"/tmp/phpi16929j12d8gfAhRJNa"},{"b":"/tmp/phpes4hioo4dgjv8EfeJlP"}],"error":[{"b":0},{"b":0}],"size":[{"b":12},{"b":12}]}}`<br>`temporary files` = `{"/tmp/phpi16929j12d8gfAhRJNa":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpes4hioo4dgjv8EfeJlP":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"k":[{"b":"1"},{"b":"2"}]}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpds3q61ou5hbteo2NuU0":"gone","/tmp/phpjq91f2vt8hfrdQ8vnGK":"gone"}`<br>`$_POST` = `{"k":[{"b":"1"},{"b":"2"}]}`<br>`$_FILES` = `{"k":{"name":[{"b":"1.txt"},{"b":"2.txt"}],"full_path":[{"b":"1.txt"},{"b":"2.txt"}],"type":[{"b":"text/plain"},{"b":"text/plain"}],"tmp_name":[{"b":"/tmp/phpcalm7mosk5gqeUj12r5"},{"b":"/tmp/phpnejqg4llb1d8eExB4ax"}],"error":[{"b":0},{"b":0}],"size":[{"b":12},{"b":12}]}}`<br>`temporary files` = `{"/tmp/phpcalm7mosk5gqeUj12r5":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpnejqg4llb1d8eExB4ax":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"k":[{"b":"1"},{"b":"2"}]}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php5j1sbpa2ovfv3Uspo84":"gone","/tmp/phpp3toupu9ugba6xmYbAn":"gone"}`<br>`$_POST` = `{"k":[{"b":"1"},{"b":"2"}]}`<br>`$_FILES` = `{"k":{"name":[{"b":"1.txt"},{"b":"2.txt"}],"full_path":[{"b":"1.txt"},{"b":"2.txt"}],"type":[{"b":"text/plain"},{"b":"text/plain"}],"tmp_name":[{"b":"/tmp/phpt8m1tkbi4qg4e4IdHCp"},{"b":"/tmp/phpmqcbjr11a1quaUQwfWx"}],"error":[{"b":0},{"b":0}],"size":[{"b":12},{"b":12}]}}`<br>`temporary files` = `{"/tmp/phpt8m1tkbi4qg4e4IdHCp":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpmqcbjr11a1quaUQwfWx":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"k":[{"b":"1"},{"b":"2"}]}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpqokbefru5pob47fxfPA":"gone","/tmp/php7e8v2qje8v0p1r1RdrA":"gone"}`<br>`$_POST` = `{"k":[{"b":"1"},{"b":"2"}]}`<br>`$_FILES` = `{"k":{"name":[{"b":"1.txt"},{"b":"2.txt"}],"full_path":[{"b":"1.txt"},{"b":"2.txt"}],"type":[{"b":"text/plain"},{"b":"text/plain"}],"tmp_name":[{"b":"/tmp/phpcg2mmcro7shae3Xn0fX"},{"b":"/tmp/phpm029pvioiq9mdb5S0b2"}],"error":[{"b":0},{"b":0}],"size":[{"b":12},{"b":12}]}}`<br>`temporary files` = `{"/tmp/phpcg2mmcro7shae3Xn0fX":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpm029pvioiq9mdb5S0b2":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"k":[{"b":"1"},{"b":"2"}]}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php63tnf41qbo3p1yG7Lde":"gone","/tmp/phps531a3pfaubf69Gdk9h":"gone"}`<br>`$_POST` = `{"k":[{"b":"1"},{"b":"2"}]}`<br>`$_FILES` = `{"k":{"name":[{"b":"1.txt"},{"b":"2.txt"}],"full_path":[{"b":"1.txt"},{"b":"2.txt"}],"type":[{"b":"text/plain"},{"b":"text/plain"}],"tmp_name":[{"b":"/tmp/phpqrgq3jq1fa805jeveM1"},{"b":"/tmp/phpv2i920dqi78kfP1LT31"}],"error":[{"b":0},{"b":0}],"size":[{"b":12},{"b":12}]}}`<br>`temporary files` = `{"/tmp/phpqrgq3jq1fa805jeveM1":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpv2i920dqi78kfP1LT31":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"k":[{"b":"1"},{"b":"2"}]}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpstmveavil6e01hW6JQo":"gone","/tmp/phplqjr5mvj1gtc1aVbFdg":"gone"}`<br>`$_POST` = `{"k":[{"b":"1"},{"b":"2"}]}`<br>`$_FILES` = `{"k":{"name":[{"b":"1.txt"},{"b":"2.txt"}],"full_path":[{"b":"1.txt"},{"b":"2.txt"}],"type":[{"b":"text/plain"},{"b":"text/plain"}],"tmp_name":[{"b":"/tmp/phpmqco9iq4krmj0ko6Zb7"},{"b":"/tmp/phpgea9ufd3bodm61s1pM6"}],"error":[{"b":0},{"b":0}],"size":[{"b":12},{"b":12}]}}`<br>`temporary files` = `{"/tmp/phpmqco9iq4krmj0ko6Zb7":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpgea9ufd3bodm61s1pM6":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"k":[{"b":"1"},{"b":"2"}]}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php6fqo7fm6178215tnb2I":"gone","/tmp/phpitdm608fns2ufifiq0T":"gone"}`<br>`$_POST` = `{"k":[{"b":"1"},{"b":"2"}]}`<br>`$_FILES` = `{"k":{"name":[{"b":"1.txt"},{"b":"2.txt"}],"full_path":[{"b":"1.txt"},{"b":"2.txt"}],"type":[{"b":"text/plain"},{"b":"text/plain"}],"tmp_name":[{"b":"/tmp/phpvq8nbu8a3mve4pacYCr"},{"b":"/tmp/php85q4vjbeojs8aqaaWNX"}],"error":[{"b":0},{"b":0}],"size":[{"b":12},{"b":12}]}}`<br>`temporary files` = `{"/tmp/phpvq8nbu8a3mve4pacYCr":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/php85q4vjbeojs8aqaaWNX":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"k":[{"b":"1"},{"b":"2"}]}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php1p66905g6jrd9I9vaKq":"gone","/tmp/php1drbkp8dutfrfHoO601":"gone"}`<br>`$_POST` = `{"k":[{"b":"1"},{"b":"2"}]}`<br>`$_FILES` = `{"k":{"name":[{"b":"1.txt"},{"b":"2.txt"}],"full_path":[{"b":"1.txt"},{"b":"2.txt"}],"type":[{"b":"text/plain"},{"b":"text/plain"}],"tmp_name":[{"b":"/tmp/phphsjglq4m4p3v1GqnC34"},{"b":"/tmp/phplpp1it0np0f9celLEz0"}],"error":[{"b":0},{"b":0}],"size":[{"b":12},{"b":12}]}}`<br>`temporary files` = `{"/tmp/phphsjglq4m4p3v1GqnC34":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phplpp1it0np0f9celLEz0":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"k":[{"b":"1"},{"b":"2"}]}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php6kecpss9etqc972TsaK":"gone","/tmp/phphufvlm42633v4IRneiz":"gone"}`<br>`$_POST` = `{"k":[{"b":"1"},{"b":"2"}]}`<br>`$_FILES` = `{"k":{"name":[{"b":"1.txt"},{"b":"2.txt"}],"full_path":[{"b":"1.txt"},{"b":"2.txt"}],"type":[{"b":"text/plain"},{"b":"text/plain"}],"tmp_name":[{"b":"/tmp/phprjf493nm6n7q6kkyNVO"},{"b":"/tmp/phpluf0k4f1hhuc1WuSRhe"}],"error":[{"b":0},{"b":0}],"size":[{"b":12},{"b":12}]}}`<br>`temporary files` = `{"/tmp/phprjf493nm6n7q6kkyNVO":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpluf0k4f1hhuc1WuSRhe":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"k":[{"b":"1"},{"b":"2"}]}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"k\":{\"\":{\"b\":{\"name\":\"1.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload1456890861\"}}}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload3850830372":"gone","/tmp/upload2265117944":"gone"}`<br>`payload body` = `"{\"k\":{\"\":{\"b\":\"2\"}}}"`<br>`temporary files` = `{"/tmp/upload1456890861":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"k\":{\"\":{\"b\":{\"name\":\"1.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload3858015123\"}}}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload1769280247":"gone","/tmp/upload853050465":"gone"}`<br>`payload body` = `"{\"k\":{\"\":{\"b\":\"2\"}}}"`<br>`temporary files` = `{"/tmp/upload3858015123":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"380 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"380 bytes"`<br>`temporary files` = `[]` |

### Results for `post-value-then-array`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpvpmeq1791k1eadACaHg":"gone","/tmp/phpdv1a7ccsbjf5dFviFil":"gone"}`<br>`$_POST` = `{"w":{"b":"2"}}`<br>`$_FILES` = `{"w":{"name":{"b":"2.txt"},"full_path":{"b":"2.txt"},"type":{"b":"text/plain"},"tmp_name":{"b":"/tmp/phpab2mfjv0cv90bfblD3V"},"error":{"b":0},"size":{"b":12}}}`<br>`temporary files` = `{"/tmp/phpab2mfjv0cv90bfblD3V":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"w":{"b":"2"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpa0t4jraaokqc3xtmpDZ":"gone","/tmp/phpv3a0if9003bi5hNBtHZ":"gone"}`<br>`$_POST` = `{"w":{"b":"2"}}`<br>`$_FILES` = `{"w":{"name":{"b":"2.txt"},"full_path":{"b":"2.txt"},"type":{"b":"text/plain"},"tmp_name":{"b":"/tmp/phpkk2khoaeuj490pitU8u"},"error":{"b":0},"size":{"b":12}}}`<br>`temporary files` = `{"/tmp/phpkk2khoaeuj490pitU8u":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"w":{"b":"2"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpl01139fs19hidUEilfO":"gone","/tmp/php7bb71v3ulre9eP3o7gh":"gone"}`<br>`$_POST` = `{"w":{"b":"2"}}`<br>`$_FILES` = `{"w":{"name":{"b":"2.txt"},"full_path":{"b":"2.txt"},"type":{"b":"text/plain"},"tmp_name":{"b":"/tmp/phpog7e1e16pme54ZwImxE"},"error":{"b":0},"size":{"b":12}}}`<br>`temporary files` = `{"/tmp/phpog7e1e16pme54ZwImxE":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"w":{"b":"2"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpi16929j12d8gfAhRJNa":"gone","/tmp/phpes4hioo4dgjv8EfeJlP":"gone"}`<br>`$_POST` = `{"w":{"b":"2"}}`<br>`$_FILES` = `{"w":{"name":{"b":"2.txt"},"full_path":{"b":"2.txt"},"type":{"b":"text/plain"},"tmp_name":{"b":"/tmp/phpvbflale9drk74pURv9U"},"error":{"b":0},"size":{"b":12}}}`<br>`temporary files` = `{"/tmp/phpvbflale9drk74pURv9U":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"w":{"b":"2"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpcalm7mosk5gqeUj12r5":"gone","/tmp/phpnejqg4llb1d8eExB4ax":"gone"}`<br>`$_POST` = `{"w":{"b":"2"}}`<br>`$_FILES` = `{"w":{"name":{"b":"2.txt"},"full_path":{"b":"2.txt"},"type":{"b":"text/plain"},"tmp_name":{"b":"/tmp/php0et6tg4f1j3k1C6WDQL"},"error":{"b":0},"size":{"b":12}}}`<br>`temporary files` = `{"/tmp/php0et6tg4f1j3k1C6WDQL":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"w":{"b":"2"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpt8m1tkbi4qg4e4IdHCp":"gone","/tmp/phpmqcbjr11a1quaUQwfWx":"gone"}`<br>`$_POST` = `{"w":{"b":"2"}}`<br>`$_FILES` = `{"w":{"name":{"b":"2.txt"},"full_path":{"b":"2.txt"},"type":{"b":"text/plain"},"tmp_name":{"b":"/tmp/phpoihktjl80i729WReCZ6"},"error":{"b":0},"size":{"b":12}}}`<br>`temporary files` = `{"/tmp/phpoihktjl80i729WReCZ6":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"w":{"b":"2"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpcg2mmcro7shae3Xn0fX":"gone","/tmp/phpm029pvioiq9mdb5S0b2":"gone"}`<br>`$_POST` = `{"w":{"b":"2"}}`<br>`$_FILES` = `{"w":{"name":{"b":"2.txt"},"full_path":{"b":"2.txt"},"type":{"b":"text/plain"},"tmp_name":{"b":"/tmp/phpdb3rg59jm0ucbQkmI83"},"error":{"b":0},"size":{"b":12}}}`<br>`temporary files` = `{"/tmp/phpdb3rg59jm0ucbQkmI83":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"w":{"b":"2"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpqrgq3jq1fa805jeveM1":"gone","/tmp/phpv2i920dqi78kfP1LT31":"gone"}`<br>`$_POST` = `{"w":{"b":"2"}}`<br>`$_FILES` = `{"w":{"name":{"b":"2.txt"},"full_path":{"b":"2.txt"},"type":{"b":"text/plain"},"tmp_name":{"b":"/tmp/phpotr4lba5fi7jb1A1xaI"},"error":{"b":0},"size":{"b":12}}}`<br>`temporary files` = `{"/tmp/phpotr4lba5fi7jb1A1xaI":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"w":{"b":"2"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpmqco9iq4krmj0ko6Zb7":"gone","/tmp/phpgea9ufd3bodm61s1pM6":"gone"}`<br>`$_POST` = `{"w":{"b":"2"}}`<br>`$_FILES` = `{"w":{"name":{"b":"2.txt"},"full_path":{"b":"2.txt"},"type":{"b":"text/plain"},"tmp_name":{"b":"/tmp/phpb03f6mcv3ato4cKDw4F"},"error":{"b":0},"size":{"b":12}}}`<br>`temporary files` = `{"/tmp/phpb03f6mcv3ato4cKDw4F":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"w":{"b":"2"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpvq8nbu8a3mve4pacYCr":"gone","/tmp/php85q4vjbeojs8aqaaWNX":"gone"}`<br>`$_POST` = `{"w":{"b":"2"}}`<br>`$_FILES` = `{"w":{"name":{"b":"2.txt"},"full_path":{"b":"2.txt"},"type":{"b":"text/plain"},"tmp_name":{"b":"/tmp/phphdmhbc7slvv35FVvNXc"},"error":{"b":0},"size":{"b":12}}}`<br>`temporary files` = `{"/tmp/phphdmhbc7slvv35FVvNXc":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"w":{"b":"2"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phphsjglq4m4p3v1GqnC34":"gone","/tmp/phplpp1it0np0f9celLEz0":"gone"}`<br>`$_POST` = `{"w":{"b":"2"}}`<br>`$_FILES` = `{"w":{"name":{"b":"2.txt"},"full_path":{"b":"2.txt"},"type":{"b":"text/plain"},"tmp_name":{"b":"/tmp/phpbr414dcl057k1cTIJiq"},"error":{"b":0},"size":{"b":12}}}`<br>`temporary files` = `{"/tmp/phpbr414dcl057k1cTIJiq":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"w":{"b":"2"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phprjf493nm6n7q6kkyNVO":"gone","/tmp/phpluf0k4f1hhuc1WuSRhe":"gone"}`<br>`$_POST` = `{"w":{"b":"2"}}`<br>`$_FILES` = `{"w":{"name":{"b":"2.txt"},"full_path":{"b":"2.txt"},"type":{"b":"text/plain"},"tmp_name":{"b":"/tmp/phpvpvkdg3k3g5v78hObYR"},"error":{"b":0},"size":{"b":12}}}`<br>`temporary files` = `{"/tmp/phpvpvkdg3k3g5v78hObYR":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"w":{"b":"2"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `roadrunner-8.5` | `HTTP/1.1 400 Bad Request` | no |  |
| `roadrunner-8.6` | `HTTP/1.1 400 Bad Request` | no |  |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"366 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"366 bytes"`<br>`temporary files` = `[]` |

### Results for `post-array-then-value`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpab2mfjv0cv90bfblD3V":"gone"}`<br>`$_POST` = `{"x":"2"}`<br>`$_FILES` = `{"x":{"name":"2.txt","full_path":"2.txt","type":"text/plain","tmp_name":"/tmp/php6g8ombnhr5jm8gBm1Nq","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/php6g8ombnhr5jm8gBm1Nq":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"x":"2"}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpkk2khoaeuj490pitU8u":"gone"}`<br>`$_POST` = `{"x":"2"}`<br>`$_FILES` = `{"x":{"name":"2.txt","full_path":"2.txt","type":"text/plain","tmp_name":"/tmp/phpd4faooi4kr9b5Jjk5nx","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpd4faooi4kr9b5Jjk5nx":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"x":"2"}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpog7e1e16pme54ZwImxE":"gone"}`<br>`$_POST` = `{"x":"2"}`<br>`$_FILES` = `{"x":{"name":"2.txt","full_path":"2.txt","type":"text/plain","tmp_name":"/tmp/php10m42pa4un6hdWoX2wK","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/php10m42pa4un6hdWoX2wK":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"x":"2"}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpvbflale9drk74pURv9U":"gone"}`<br>`$_POST` = `{"x":"2"}`<br>`$_FILES` = `{"x":{"name":"2.txt","full_path":"2.txt","type":"text/plain","tmp_name":"/tmp/phpjo073frge3782F9hRTM","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpjo073frge3782F9hRTM":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"x":"2"}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php0et6tg4f1j3k1C6WDQL":"gone"}`<br>`$_POST` = `{"x":"2"}`<br>`$_FILES` = `{"x":{"name":"2.txt","full_path":"2.txt","type":"text/plain","tmp_name":"/tmp/php519iki9kscr2aya1c8Q","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/php519iki9kscr2aya1c8Q":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"x":"2"}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpoihktjl80i729WReCZ6":"gone"}`<br>`$_POST` = `{"x":"2"}`<br>`$_FILES` = `{"x":{"name":"2.txt","full_path":"2.txt","type":"text/plain","tmp_name":"/tmp/php9as7oe6r0019b70IRar","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/php9as7oe6r0019b70IRar":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"x":"2"}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpdb3rg59jm0ucbQkmI83":"gone"}`<br>`$_POST` = `{"x":"2"}`<br>`$_FILES` = `{"x":{"name":"2.txt","full_path":"2.txt","type":"text/plain","tmp_name":"/tmp/php9hvj8rq4j09c76eAqt5","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/php9hvj8rq4j09c76eAqt5":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"x":"2"}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpotr4lba5fi7jb1A1xaI":"gone"}`<br>`$_POST` = `{"x":"2"}`<br>`$_FILES` = `{"x":{"name":"2.txt","full_path":"2.txt","type":"text/plain","tmp_name":"/tmp/phppuvpr8stmad58PAuxGU","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phppuvpr8stmad58PAuxGU":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"x":"2"}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpb03f6mcv3ato4cKDw4F":"gone"}`<br>`$_POST` = `{"x":"2"}`<br>`$_FILES` = `{"x":{"name":"2.txt","full_path":"2.txt","type":"text/plain","tmp_name":"/tmp/php47seqf889n5neYqsBKw","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/php47seqf889n5neYqsBKw":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"x":"2"}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phphdmhbc7slvv35FVvNXc":"gone"}`<br>`$_POST` = `{"x":"2"}`<br>`$_FILES` = `{"x":{"name":"2.txt","full_path":"2.txt","type":"text/plain","tmp_name":"/tmp/php79iop94pa6k1e15l37b","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/php79iop94pa6k1e15l37b":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"x":"2"}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpbr414dcl057k1cTIJiq":"gone"}`<br>`$_POST` = `{"x":"2"}`<br>`$_FILES` = `{"x":{"name":"2.txt","full_path":"2.txt","type":"text/plain","tmp_name":"/tmp/phpdbre3dpti8am6gfkAzo","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpdbre3dpti8am6gfkAzo":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"x":"2"}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpvpvkdg3k3g5v78hObYR":"gone"}`<br>`$_POST` = `{"x":"2"}`<br>`$_FILES` = `{"x":{"name":"2.txt","full_path":"2.txt","type":"text/plain","tmp_name":"/tmp/php6i01m1nq7kb64Xhx3CA","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/php6i01m1nq7kb64Xhx3CA":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"x":"2"}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `roadrunner-8.5` | `HTTP/1.1 400 Bad Request` | no |  |
| `roadrunner-8.6` | `HTTP/1.1 400 Bad Request` | no |  |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"366 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"366 bytes"`<br>`temporary files` = `[]` |

### Results for `post-names`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php6g8ombnhr5jm8gBm1Nq":"gone"}`<br>`$_POST` = `{"a_b":"1","c_d":"2","e":"3","f_g":"4","h":{"i.j":"5"}}`<br>`$_FILES` = `{"a_b":{"name":"1.txt","full_path":"1.txt","type":"text/plain","tmp_name":"/tmp/php0l4un641i6v09pd8keX","error":0,"size":12},"c_d":{"name":"2.txt","full_path":"2.txt","type":"text/plain","tmp_name":"/tmp/phpbrgs7h73qmdc8RBiZsT","error":0,"size":12},"e":{"name":"3.txt","full_path":"3.txt","type":"text/plain","tmp_name":"/tmp/phphkfc890u36jp8qkPivX","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/php0l4un641i6v09pd8keX":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpbrgs7h73qmdc8RBiZsT":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phphkfc890u36jp8qkPivX":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"a_b":"1","c_d":"2","e":"3"}`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"a_b":"1","c_d":"2","e":"3","f_g":"4","h":{"i.j":"5"}}` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpd4faooi4kr9b5Jjk5nx":"gone"}`<br>`$_POST` = `{"a_b":"1","c_d":"2","e":"3","f_g":"4","h":{"i.j":"5"}}`<br>`$_FILES` = `{"a_b":{"name":"1.txt","full_path":"1.txt","type":"text/plain","tmp_name":"/tmp/phps2n90tlp4jhi17HfkM6","error":0,"size":12},"c_d":{"name":"2.txt","full_path":"2.txt","type":"text/plain","tmp_name":"/tmp/phpef6ee1s7jr6lcPkog4Z","error":0,"size":12},"e":{"name":"3.txt","full_path":"3.txt","type":"text/plain","tmp_name":"/tmp/phpufg5pstccen30pBnZkv","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phps2n90tlp4jhi17HfkM6":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpef6ee1s7jr6lcPkog4Z":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpufg5pstccen30pBnZkv":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"a_b":"1","c_d":"2","e":"3"}`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"a_b":"1","c_d":"2","e":"3","f_g":"4","h":{"i.j":"5"}}` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php10m42pa4un6hdWoX2wK":"gone"}`<br>`$_POST` = `{"a_b":"1","c_d":"2","e":"3","f_g":"4","h":{"i.j":"5"}}`<br>`$_FILES` = `{"a_b":{"name":"1.txt","full_path":"1.txt","type":"text/plain","tmp_name":"/tmp/phpnv0n8v6923sqcFpGlJu","error":0,"size":12},"c_d":{"name":"2.txt","full_path":"2.txt","type":"text/plain","tmp_name":"/tmp/phpmpikhqtu18de8gDvh8u","error":0,"size":12},"e":{"name":"3.txt","full_path":"3.txt","type":"text/plain","tmp_name":"/tmp/php9rpo0mj146pifraI7XO","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpnv0n8v6923sqcFpGlJu":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpmpikhqtu18de8gDvh8u":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/php9rpo0mj146pifraI7XO":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"a_b":"1","c_d":"2","e":"3"}`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"a_b":"1","c_d":"2","e":"3","f_g":"4","h":{"i.j":"5"}}` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpjo073frge3782F9hRTM":"gone"}`<br>`$_POST` = `{"a_b":"1","c_d":"2","e":"3","f_g":"4","h":{"i.j":"5"}}`<br>`$_FILES` = `{"a_b":{"name":"1.txt","full_path":"1.txt","type":"text/plain","tmp_name":"/tmp/phpn0ek8kpnb5sn4ZkyQWN","error":0,"size":12},"c_d":{"name":"2.txt","full_path":"2.txt","type":"text/plain","tmp_name":"/tmp/phptv1um4nq0kurcMJ6ykG","error":0,"size":12},"e":{"name":"3.txt","full_path":"3.txt","type":"text/plain","tmp_name":"/tmp/php3iinihmsc00q8jdNzCm","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpn0ek8kpnb5sn4ZkyQWN":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phptv1um4nq0kurcMJ6ykG":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/php3iinihmsc00q8jdNzCm":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"a_b":"1","c_d":"2","e":"3"}`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"a_b":"1","c_d":"2","e":"3","f_g":"4","h":{"i.j":"5"}}` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php519iki9kscr2aya1c8Q":"gone"}`<br>`$_POST` = `{"a_b":"1","c_d":"2","e":"3","f_g":"4","h":{"i.j":"5"}}`<br>`$_FILES` = `{"a_b":{"name":"1.txt","full_path":"1.txt","type":"text/plain","tmp_name":"/tmp/php02ueval49avc94SqPrN","error":0,"size":12},"c_d":{"name":"2.txt","full_path":"2.txt","type":"text/plain","tmp_name":"/tmp/php916mt6c24ksbcxMSdX6","error":0,"size":12},"e":{"name":"3.txt","full_path":"3.txt","type":"text/plain","tmp_name":"/tmp/phpt3013se6r34j0P4lywG","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/php02ueval49avc94SqPrN":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/php916mt6c24ksbcxMSdX6":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpt3013se6r34j0P4lywG":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"a_b":"1","c_d":"2","e":"3"}`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"a_b":"1","c_d":"2","e":"3","f_g":"4","h":{"i.j":"5"}}` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php9as7oe6r0019b70IRar":"gone"}`<br>`$_POST` = `{"a_b":"1","c_d":"2","e":"3","f_g":"4","h":{"i.j":"5"}}`<br>`$_FILES` = `{"a_b":{"name":"1.txt","full_path":"1.txt","type":"text/plain","tmp_name":"/tmp/phpj45nj4j0oo4la1ufvnq","error":0,"size":12},"c_d":{"name":"2.txt","full_path":"2.txt","type":"text/plain","tmp_name":"/tmp/phpbl7c9hnjbq6mdn7leKh","error":0,"size":12},"e":{"name":"3.txt","full_path":"3.txt","type":"text/plain","tmp_name":"/tmp/php2ni2p3ll45gc5MS39Tw","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpj45nj4j0oo4la1ufvnq":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpbl7c9hnjbq6mdn7leKh":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/php2ni2p3ll45gc5MS39Tw":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"a_b":"1","c_d":"2","e":"3"}`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"a_b":"1","c_d":"2","e":"3","f_g":"4","h":{"i.j":"5"}}` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php9hvj8rq4j09c76eAqt5":"gone"}`<br>`$_POST` = `{"a_b":"1","c_d":"2","e":"3","f_g":"4","h":{"i.j":"5"}}`<br>`$_FILES` = `{"a_b":{"name":"1.txt","full_path":"1.txt","type":"text/plain","tmp_name":"/tmp/php9ueoj6bak7ooemtWLP5","error":0,"size":12},"c_d":{"name":"2.txt","full_path":"2.txt","type":"text/plain","tmp_name":"/tmp/php2hj5i0q5551q49T4jEf","error":0,"size":12},"e":{"name":"3.txt","full_path":"3.txt","type":"text/plain","tmp_name":"/tmp/phpalu7fst2qdsrfiVKc8F","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/php9ueoj6bak7ooemtWLP5":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/php2hj5i0q5551q49T4jEf":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpalu7fst2qdsrfiVKc8F":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"a_b":"1","c_d":"2","e":"3"}`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"a_b":"1","c_d":"2","e":"3","f_g":"4","h":{"i.j":"5"}}` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phppuvpr8stmad58PAuxGU":"gone"}`<br>`$_POST` = `{"a_b":"1","c_d":"2","e":"3","f_g":"4","h":{"i.j":"5"}}`<br>`$_FILES` = `{"a_b":{"name":"1.txt","full_path":"1.txt","type":"text/plain","tmp_name":"/tmp/phpqkl7cq9mk7026zyoygc","error":0,"size":12},"c_d":{"name":"2.txt","full_path":"2.txt","type":"text/plain","tmp_name":"/tmp/php9cglcvkek7hn47jmh1V","error":0,"size":12},"e":{"name":"3.txt","full_path":"3.txt","type":"text/plain","tmp_name":"/tmp/phptq9dp5u2667u9sGMK1R","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpqkl7cq9mk7026zyoygc":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/php9cglcvkek7hn47jmh1V":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phptq9dp5u2667u9sGMK1R":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"a_b":"1","c_d":"2","e":"3"}`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"a_b":"1","c_d":"2","e":"3","f_g":"4","h":{"i.j":"5"}}` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php47seqf889n5neYqsBKw":"gone"}`<br>`$_POST` = `{"a_b":"1","c_d":"2","e":"3","f_g":"4","h":{"i.j":"5"}}`<br>`$_FILES` = `{"a_b":{"name":"1.txt","full_path":"1.txt","type":"text/plain","tmp_name":"/tmp/php2uf1dg8h672icqCAHUc","error":0,"size":12},"c_d":{"name":"2.txt","full_path":"2.txt","type":"text/plain","tmp_name":"/tmp/php7guil444v02ncqncRhe","error":0,"size":12},"e":{"name":"3.txt","full_path":"3.txt","type":"text/plain","tmp_name":"/tmp/phpmghoss2tksc0bNk0HOF","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/php2uf1dg8h672icqCAHUc":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/php7guil444v02ncqncRhe":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpmghoss2tksc0bNk0HOF":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"a_b":"1","c_d":"2","e":"3"}`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"a_b":"1","c_d":"2","e":"3","f_g":"4","h":{"i.j":"5"}}` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php79iop94pa6k1e15l37b":"gone"}`<br>`$_POST` = `{"a_b":"1","c_d":"2","e":"3","f_g":"4","h":{"i.j":"5"}}`<br>`$_FILES` = `{"a_b":{"name":"1.txt","full_path":"1.txt","type":"text/plain","tmp_name":"/tmp/php3fn9di4g0pg43Mf8q9J","error":0,"size":12},"c_d":{"name":"2.txt","full_path":"2.txt","type":"text/plain","tmp_name":"/tmp/php0e0rf7sr0v182zQ4GKY","error":0,"size":12},"e":{"name":"3.txt","full_path":"3.txt","type":"text/plain","tmp_name":"/tmp/phpqkrh422fbu095Gqj6We","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/php3fn9di4g0pg43Mf8q9J":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/php0e0rf7sr0v182zQ4GKY":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpqkrh422fbu095Gqj6We":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"a_b":"1","c_d":"2","e":"3"}`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"a_b":"1","c_d":"2","e":"3","f_g":"4","h":{"i.j":"5"}}` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpdbre3dpti8am6gfkAzo":"gone"}`<br>`$_POST` = `{"a_b":"1","c_d":"2","e":"3","f_g":"4","h":{"i.j":"5"}}`<br>`$_FILES` = `{"a_b":{"name":"1.txt","full_path":"1.txt","type":"text/plain","tmp_name":"/tmp/phpsmvic8d434mt0YIoWL1","error":0,"size":12},"c_d":{"name":"2.txt","full_path":"2.txt","type":"text/plain","tmp_name":"/tmp/phpjlnjle0u4tb7cbvilRK","error":0,"size":12},"e":{"name":"3.txt","full_path":"3.txt","type":"text/plain","tmp_name":"/tmp/phpopg096rqas2v8p2aJWl","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpsmvic8d434mt0YIoWL1":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpjlnjle0u4tb7cbvilRK":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpopg096rqas2v8p2aJWl":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"a_b":"1","c_d":"2","e":"3"}`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"a_b":"1","c_d":"2","e":"3","f_g":"4","h":{"i.j":"5"}}` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php6i01m1nq7kb64Xhx3CA":"gone"}`<br>`$_POST` = `{"a_b":"1","c_d":"2","e":"3","f_g":"4","h":{"i.j":"5"}}`<br>`$_FILES` = `{"a_b":{"name":"1.txt","full_path":"1.txt","type":"text/plain","tmp_name":"/tmp/phpaig01an2uf7a9AfUB0Q","error":0,"size":12},"c_d":{"name":"2.txt","full_path":"2.txt","type":"text/plain","tmp_name":"/tmp/phpplnc1n81fbau2bo1jyD","error":0,"size":12},"e":{"name":"3.txt","full_path":"3.txt","type":"text/plain","tmp_name":"/tmp/phpo1ktuqcreik80QBEsON","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpaig01an2uf7a9AfUB0Q":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpplnc1n81fbau2bo1jyD":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpo1ktuqcreik80QBEsON":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"a_b":"1","c_d":"2","e":"3"}`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"a_b":"1","c_d":"2","e":"3","f_g":"4","h":{"i.j":"5"}}` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"a.b\":{\"name\":\"1.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload1011885112\"},\"cd\":{\"name\":\"2.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload1248881020\"},\"e\":{\"name\":\"3.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload100821041\"},\"f\":{\"g\":{\"name\":\"4.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload3698661848\"}},\"h\":{\"i.j\":{\"name\":\"5.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload3484448045\"}}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload1456890861":"gone"}`<br>`payload body` = `"{\"a.b\":\"1\",\"cd\":\"2\",\"e\":\"3\",\"f\":{\"g\":\"4\"},\"h\":{\"i.j\":\"5\"}}"`<br>`temporary files` = `{"/tmp/upload1011885112":{"exists":true,"is_uploaded_file()":false,"bytes":12},"/tmp/upload1248881020":{"exists":true,"is_uploaded_file()":false,"bytes":12},"/tmp/upload100821041":{"exists":true,"is_uploaded_file()":false,"bytes":12},"/tmp/upload3698661848":{"exists":true,"is_uploaded_file()":false,"bytes":12},"/tmp/upload3484448045":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"a.b\":{\"name\":\"1.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload1466262793\"},\"cd\":{\"name\":\"2.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload3754319453\"},\"e\":{\"name\":\"3.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload1547472196\"},\"f\":{\"g\":{\"name\":\"4.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload3796804046\"}},\"h\":{\"i.j\":{\"name\":\"5.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload2307366036\"}}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload3858015123":"gone"}`<br>`payload body` = `"{\"a.b\":\"1\",\"cd\":\"2\",\"e\":\"3\",\"f\":{\"g\":\"4\"},\"h\":{\"i.j\":\"5\"}}"`<br>`temporary files` = `{"/tmp/upload1466262793":{"exists":true,"is_uploaded_file()":false,"bytes":12},"/tmp/upload3754319453":{"exists":true,"is_uploaded_file()":false,"bytes":12},"/tmp/upload1547472196":{"exists":true,"is_uploaded_file()":false,"bytes":12},"/tmp/upload3796804046":{"exists":true,"is_uploaded_file()":false,"bytes":12},"/tmp/upload2307366036":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"903 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"903 bytes"`<br>`temporary files` = `[]` |

### Results for `post-collision`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php0l4un641i6v09pd8keX":"gone","/tmp/phpbrgs7h73qmdc8RBiZsT":"gone","/tmp/phphkfc890u36jp8qkPivX":"gone"}`<br>`$_POST` = `{"m_n":"4"}`<br>`$_FILES` = `{"m_n":{"name":"3.txt","full_path":"3.txt","type":"text/plain","tmp_name":"/tmp/php8klmcg9pc8hr7q0Jeli","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/php8klmcg9pc8hr7q0Jeli":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"m_n":"3"}`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"m_n":"4"}` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phps2n90tlp4jhi17HfkM6":"gone","/tmp/phpef6ee1s7jr6lcPkog4Z":"gone","/tmp/phpufg5pstccen30pBnZkv":"gone"}`<br>`$_POST` = `{"m_n":"4"}`<br>`$_FILES` = `{"m_n":{"name":"3.txt","full_path":"3.txt","type":"text/plain","tmp_name":"/tmp/phpa6ts81j2plaqePMzobk","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpa6ts81j2plaqePMzobk":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"m_n":"3"}`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"m_n":"4"}` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpnv0n8v6923sqcFpGlJu":"gone","/tmp/phpmpikhqtu18de8gDvh8u":"gone","/tmp/php9rpo0mj146pifraI7XO":"gone"}`<br>`$_POST` = `{"m_n":"4"}`<br>`$_FILES` = `{"m_n":{"name":"3.txt","full_path":"3.txt","type":"text/plain","tmp_name":"/tmp/phpc725ip7to6ac2fkI0Sa","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpc725ip7to6ac2fkI0Sa":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"m_n":"3"}`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"m_n":"4"}` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpn0ek8kpnb5sn4ZkyQWN":"gone","/tmp/phptv1um4nq0kurcMJ6ykG":"gone","/tmp/php3iinihmsc00q8jdNzCm":"gone"}`<br>`$_POST` = `{"m_n":"4"}`<br>`$_FILES` = `{"m_n":{"name":"3.txt","full_path":"3.txt","type":"text/plain","tmp_name":"/tmp/php9a2lomom3om527A0OrN","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/php9a2lomom3om527A0OrN":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"m_n":"3"}`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"m_n":"4"}` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php02ueval49avc94SqPrN":"gone","/tmp/php916mt6c24ksbcxMSdX6":"gone","/tmp/phpt3013se6r34j0P4lywG":"gone"}`<br>`$_POST` = `{"m_n":"4"}`<br>`$_FILES` = `{"m_n":{"name":"3.txt","full_path":"3.txt","type":"text/plain","tmp_name":"/tmp/php6qt4pdsj4uk6fz4WYcW","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/php6qt4pdsj4uk6fz4WYcW":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"m_n":"3"}`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"m_n":"4"}` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpj45nj4j0oo4la1ufvnq":"gone","/tmp/phpbl7c9hnjbq6mdn7leKh":"gone","/tmp/php2ni2p3ll45gc5MS39Tw":"gone"}`<br>`$_POST` = `{"m_n":"4"}`<br>`$_FILES` = `{"m_n":{"name":"3.txt","full_path":"3.txt","type":"text/plain","tmp_name":"/tmp/php5medfkuhh6hk19PQ9DC","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/php5medfkuhh6hk19PQ9DC":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"m_n":"3"}`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"m_n":"4"}` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php9ueoj6bak7ooemtWLP5":"gone","/tmp/php2hj5i0q5551q49T4jEf":"gone","/tmp/phpalu7fst2qdsrfiVKc8F":"gone"}`<br>`$_POST` = `{"m_n":"4"}`<br>`$_FILES` = `{"m_n":{"name":"3.txt","full_path":"3.txt","type":"text/plain","tmp_name":"/tmp/phpsgmuhe8ihaccf2GD1VP","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpsgmuhe8ihaccf2GD1VP":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"m_n":"3"}`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"m_n":"4"}` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpqkl7cq9mk7026zyoygc":"gone","/tmp/php9cglcvkek7hn47jmh1V":"gone","/tmp/phptq9dp5u2667u9sGMK1R":"gone"}`<br>`$_POST` = `{"m_n":"4"}`<br>`$_FILES` = `{"m_n":{"name":"3.txt","full_path":"3.txt","type":"text/plain","tmp_name":"/tmp/phpf3qdatl4qekjaa0Xcnf","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpf3qdatl4qekjaa0Xcnf":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"m_n":"3"}`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"m_n":"4"}` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php2uf1dg8h672icqCAHUc":"gone","/tmp/php7guil444v02ncqncRhe":"gone","/tmp/phpmghoss2tksc0bNk0HOF":"gone"}`<br>`$_POST` = `{"m_n":"4"}`<br>`$_FILES` = `{"m_n":{"name":"3.txt","full_path":"3.txt","type":"text/plain","tmp_name":"/tmp/phpgq5s34ndomej44Ud10l","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpgq5s34ndomej44Ud10l":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"m_n":"3"}`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"m_n":"4"}` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php3fn9di4g0pg43Mf8q9J":"gone","/tmp/php0e0rf7sr0v182zQ4GKY":"gone","/tmp/phpqkrh422fbu095Gqj6We":"gone"}`<br>`$_POST` = `{"m_n":"4"}`<br>`$_FILES` = `{"m_n":{"name":"3.txt","full_path":"3.txt","type":"text/plain","tmp_name":"/tmp/phprgd343f7rn6ifrbHokg","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phprgd343f7rn6ifrbHokg":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"m_n":"3"}`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"m_n":"4"}` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpsmvic8d434mt0YIoWL1":"gone","/tmp/phpjlnjle0u4tb7cbvilRK":"gone","/tmp/phpopg096rqas2v8p2aJWl":"gone"}`<br>`$_POST` = `{"m_n":"4"}`<br>`$_FILES` = `{"m_n":{"name":"3.txt","full_path":"3.txt","type":"text/plain","tmp_name":"/tmp/php53da99bu9n8heteK5fI","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/php53da99bu9n8heteK5fI":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"m_n":"3"}`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"m_n":"4"}` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpaig01an2uf7a9AfUB0Q":"gone","/tmp/phpplnc1n81fbau2bo1jyD":"gone","/tmp/phpo1ktuqcreik80QBEsON":"gone"}`<br>`$_POST` = `{"m_n":"4"}`<br>`$_FILES` = `{"m_n":{"name":"3.txt","full_path":"3.txt","type":"text/plain","tmp_name":"/tmp/php3p790rjm3utv06UZ5FV","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/php3p790rjm3utv06UZ5FV":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"m_n":"3"}`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"m_n":"4"}` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"m\":{\"n\":{\"name\":\"4.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload1119921276\"}},\"m.n\":{\"name\":\"1.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload120641304\"},\"m_n\":{\"name\":\"2.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload597835180\"},\"mn\":{\"name\":\"3.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload3740162218\"}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload1011885112":"gone","/tmp/upload1248881020":"gone","/tmp/upload100821041":"gone","/tmp/upload3698661848":"gone","/tmp/upload3484448045":"gone"}`<br>`payload body` = `"{\"m\":{\"n\":\"4\"},\"m.n\":\"1\",\"m_n\":\"2\",\"mn\":\"3\"}"`<br>`temporary files` = `{"/tmp/upload1119921276":{"exists":true,"is_uploaded_file()":false,"bytes":12},"/tmp/upload120641304":{"exists":true,"is_uploaded_file()":false,"bytes":12},"/tmp/upload597835180":{"exists":true,"is_uploaded_file()":false,"bytes":12},"/tmp/upload3740162218":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"m\":{\"n\":{\"name\":\"4.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload1414603830\"}},\"m.n\":{\"name\":\"1.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload1039200381\"},\"m_n\":{\"name\":\"2.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload241521517\"},\"mn\":{\"name\":\"3.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload805116121\"}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload1466262793":"gone","/tmp/upload3754319453":"gone","/tmp/upload1547472196":"gone","/tmp/upload3796804046":"gone","/tmp/upload2307366036":"gone"}`<br>`payload body` = `"{\"m\":{\"n\":\"4\"},\"m.n\":\"1\",\"m_n\":\"2\",\"mn\":\"3\"}"`<br>`temporary files` = `{"/tmp/upload1414603830":{"exists":true,"is_uploaded_file()":false,"bytes":12},"/tmp/upload1039200381":{"exists":true,"is_uploaded_file()":false,"bytes":12},"/tmp/upload241521517":{"exists":true,"is_uploaded_file()":false,"bytes":12},"/tmp/upload805116121":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"722 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"722 bytes"`<br>`temporary files` = `[]` |

### Results for `post-malformed`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php8klmcg9pc8hr7q0Jeli":"gone"}`<br>`$_POST` = `{"m]n_":"1","p":{"q":"3"},"y":{"[z":"4"}}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"m]n_":"1","p":{"q":"3"},"y":{"[z":"4"}}` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpa6ts81j2plaqePMzobk":"gone"}`<br>`$_POST` = `{"m]n_":"1","p":{"q":"3"},"y":{"[z":"4"}}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"m]n_":"1","p":{"q":"3"},"y":{"[z":"4"}}` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpc725ip7to6ac2fkI0Sa":"gone"}`<br>`$_POST` = `{"m]n_":"1","p":{"q":"3"},"y":{"[z":"4"}}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"m]n_":"1","p":{"q":"3"},"y":{"[z":"4"}}` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php9a2lomom3om527A0OrN":"gone"}`<br>`$_POST` = `{"m]n_":"1","p":{"q":"3"},"y":{"[z":"4"}}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"m]n_":"1","p":{"q":"3"},"y":{"[z":"4"}}` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php6qt4pdsj4uk6fz4WYcW":"gone"}`<br>`$_POST` = `{"m]n_":"1","p":{"q":"3"},"y":{"[z":"4"}}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"m]n_":"1","p":{"q":"3"},"y":{"[z":"4"}}` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php5medfkuhh6hk19PQ9DC":"gone"}`<br>`$_POST` = `{"m]n_":"1","p":{"q":"3"},"y":{"[z":"4"}}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"m]n_":"1","p":{"q":"3"},"y":{"[z":"4"}}` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpsgmuhe8ihaccf2GD1VP":"gone"}`<br>`$_POST` = `{"m]n_":"1","p":{"q":"3"},"y":{"[z":"4"}}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"m]n_":"1","p":{"q":"3"},"y":{"[z":"4"}}` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpf3qdatl4qekjaa0Xcnf":"gone"}`<br>`$_POST` = `{"m]n_":"1","p":{"q":"3"},"y":{"[z":"4"}}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"m]n_":"1","p":{"q":"3"},"y":{"[z":"4"}}` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpgq5s34ndomej44Ud10l":"gone"}`<br>`$_POST` = `{"m]n_":"1","p":{"q":"3"},"y":{"[z":"4"}}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"m]n_":"1","p":{"q":"3"},"y":{"[z":"4"}}` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phprgd343f7rn6ifrbHokg":"gone"}`<br>`$_POST` = `{"m]n_":"1","p":{"q":"3"},"y":{"[z":"4"}}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"m]n_":"1","p":{"q":"3"},"y":{"[z":"4"}}` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php53da99bu9n8heteK5fI":"gone"}`<br>`$_POST` = `{"m]n_":"1","p":{"q":"3"},"y":{"[z":"4"}}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"m]n_":"1","p":{"q":"3"},"y":{"[z":"4"}}` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php3p790rjm3utv06UZ5FV":"gone"}`<br>`$_POST` = `{"m]n_":"1","p":{"q":"3"},"y":{"[z":"4"}}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"m]n_":"1","p":{"q":"3"},"y":{"[z":"4"}}` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"\":{\"o\":{\"name\":\"2.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload3026100071\"}},\"m\":{\"n\":{\"name\":\"1.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload1001695166\"}},\"p\":{\"q\":{\"r\":{\"name\":\"3.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload1898011253\"}}},\"y\":{\"z\":[{\"name\":\"4.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload547328591\"}]}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload1119921276":"gone","/tmp/upload120641304":"gone","/tmp/upload597835180":"gone","/tmp/upload3740162218":"gone"}`<br>`payload body` = `"{\"\":{\"o\":\"2\"},\"m\":{\"n\":\"1\"},\"p\":{\"q\":{\"r\":\"3\"}},\"y\":{\"z\":[\"4\"]}}"`<br>`temporary files` = `{"/tmp/upload3026100071":{"exists":true,"is_uploaded_file()":false,"bytes":12},"/tmp/upload1001695166":{"exists":true,"is_uploaded_file()":false,"bytes":12},"/tmp/upload1898011253":{"exists":true,"is_uploaded_file()":false,"bytes":12},"/tmp/upload547328591":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"\":{\"o\":{\"name\":\"2.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload1924244042\"}},\"m\":{\"n\":{\"name\":\"1.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload763826190\"}},\"p\":{\"q\":{\"r\":{\"name\":\"3.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload812346540\"}}},\"y\":{\"z\":[{\"name\":\"4.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload334491120\"}]}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload1414603830":"gone","/tmp/upload1039200381":"gone","/tmp/upload241521517":"gone","/tmp/upload805116121":"gone"}`<br>`payload body` = `"{\"\":{\"o\":\"2\"},\"m\":{\"n\":\"1\"},\"p\":{\"q\":{\"r\":\"3\"}},\"y\":{\"z\":[\"4\"]}}"`<br>`temporary files` = `{"/tmp/upload1924244042":{"exists":true,"is_uploaded_file()":false,"bytes":12},"/tmp/upload763826190":{"exists":true,"is_uploaded_file()":false,"bytes":12},"/tmp/upload812346540":{"exists":true,"is_uploaded_file()":false,"bytes":12},"/tmp/upload334491120":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"734 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"734 bytes"`<br>`temporary files` = `[]` |

### Results for `post-alone-open-bracket`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"f_g":"1"}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"f_g":"1"}` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"f_g":"1"}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"f_g":"1"}` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"f_g":"1"}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"f_g":"1"}` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"f_g":"1"}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"f_g":"1"}` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"f_g":"1"}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"f_g":"1"}` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"f_g":"1"}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"f_g":"1"}` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"f_g":"1"}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"f_g":"1"}` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"f_g":"1"}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"f_g":"1"}` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"f_g":"1"}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"f_g":"1"}` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"f_g":"1"}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"f_g":"1"}` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"f_g":"1"}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"f_g":"1"}` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"f_g":"1"}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"f_g":"1"}` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"f\":{\"g\":{\"name\":\"1.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload3578412650\"}}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload3026100071":"gone","/tmp/upload1001695166":"gone","/tmp/upload1898011253":"gone","/tmp/upload547328591":"gone"}`<br>`payload body` = `"{\"f\":{\"g\":\"1\"}}"`<br>`temporary files` = `{"/tmp/upload3578412650":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"f\":{\"g\":{\"name\":\"1.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload3255712212\"}}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload1924244042":"gone","/tmp/upload763826190":"gone","/tmp/upload812346540":"gone","/tmp/upload334491120":"gone"}`<br>`payload body` = `"{\"f\":{\"g\":\"1\"}}"`<br>`temporary files` = `{"/tmp/upload3255712212":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"191 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"191 bytes"`<br>`temporary files` = `[]` |

### Results for `post-alone-dot-in-brackets`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"h":{"i.j":"1"}}`<br>`$_FILES` = `{"h":{"name":{"i.j":"1.txt"},"full_path":{"i.j":"1.txt"},"type":{"i.j":"text/plain"},"tmp_name":{"i.j":"/tmp/phpj2clqoli5148fkxVBI5"},"error":{"i.j":0},"size":{"i.j":12}}}`<br>`temporary files` = `{"/tmp/phpj2clqoli5148fkxVBI5":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"h":{"i.j":"1"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"h":{"i.j":"1"}}`<br>`$_FILES` = `{"h":{"name":{"i.j":"1.txt"},"full_path":{"i.j":"1.txt"},"type":{"i.j":"text/plain"},"tmp_name":{"i.j":"/tmp/php6i54gmi7vte58ZF7zEg"},"error":{"i.j":0},"size":{"i.j":12}}}`<br>`temporary files` = `{"/tmp/php6i54gmi7vte58ZF7zEg":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"h":{"i.j":"1"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"h":{"i.j":"1"}}`<br>`$_FILES` = `{"h":{"name":{"i.j":"1.txt"},"full_path":{"i.j":"1.txt"},"type":{"i.j":"text/plain"},"tmp_name":{"i.j":"/tmp/phpl8vbsre1skc18ovzhxL"},"error":{"i.j":0},"size":{"i.j":12}}}`<br>`temporary files` = `{"/tmp/phpl8vbsre1skc18ovzhxL":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"h":{"i.j":"1"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"h":{"i.j":"1"}}`<br>`$_FILES` = `{"h":{"name":{"i.j":"1.txt"},"full_path":{"i.j":"1.txt"},"type":{"i.j":"text/plain"},"tmp_name":{"i.j":"/tmp/phpece45qto4h450T9Jlmf"},"error":{"i.j":0},"size":{"i.j":12}}}`<br>`temporary files` = `{"/tmp/phpece45qto4h450T9Jlmf":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"h":{"i.j":"1"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"h":{"i.j":"1"}}`<br>`$_FILES` = `{"h":{"name":{"i.j":"1.txt"},"full_path":{"i.j":"1.txt"},"type":{"i.j":"text/plain"},"tmp_name":{"i.j":"/tmp/phpd67am1pds1jq5Z5cGwW"},"error":{"i.j":0},"size":{"i.j":12}}}`<br>`temporary files` = `{"/tmp/phpd67am1pds1jq5Z5cGwW":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"h":{"i.j":"1"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"h":{"i.j":"1"}}`<br>`$_FILES` = `{"h":{"name":{"i.j":"1.txt"},"full_path":{"i.j":"1.txt"},"type":{"i.j":"text/plain"},"tmp_name":{"i.j":"/tmp/php1spqdbnctourasef4cV"},"error":{"i.j":0},"size":{"i.j":12}}}`<br>`temporary files` = `{"/tmp/php1spqdbnctourasef4cV":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"h":{"i.j":"1"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"h":{"i.j":"1"}}`<br>`$_FILES` = `{"h":{"name":{"i.j":"1.txt"},"full_path":{"i.j":"1.txt"},"type":{"i.j":"text/plain"},"tmp_name":{"i.j":"/tmp/phpejfjltk4vh5cbEctTCX"},"error":{"i.j":0},"size":{"i.j":12}}}`<br>`temporary files` = `{"/tmp/phpejfjltk4vh5cbEctTCX":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"h":{"i.j":"1"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"h":{"i.j":"1"}}`<br>`$_FILES` = `{"h":{"name":{"i.j":"1.txt"},"full_path":{"i.j":"1.txt"},"type":{"i.j":"text/plain"},"tmp_name":{"i.j":"/tmp/php2eac4cv8qdqscd2UdRF"},"error":{"i.j":0},"size":{"i.j":12}}}`<br>`temporary files` = `{"/tmp/php2eac4cv8qdqscd2UdRF":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"h":{"i.j":"1"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"h":{"i.j":"1"}}`<br>`$_FILES` = `{"h":{"name":{"i.j":"1.txt"},"full_path":{"i.j":"1.txt"},"type":{"i.j":"text/plain"},"tmp_name":{"i.j":"/tmp/phpn71juou4hf8cbvarF1Z"},"error":{"i.j":0},"size":{"i.j":12}}}`<br>`temporary files` = `{"/tmp/phpn71juou4hf8cbvarF1Z":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"h":{"i.j":"1"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"h":{"i.j":"1"}}`<br>`$_FILES` = `{"h":{"name":{"i.j":"1.txt"},"full_path":{"i.j":"1.txt"},"type":{"i.j":"text/plain"},"tmp_name":{"i.j":"/tmp/phpnjqeu9r3js6naZ1XhGC"},"error":{"i.j":0},"size":{"i.j":12}}}`<br>`temporary files` = `{"/tmp/phpnjqeu9r3js6naZ1XhGC":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"h":{"i.j":"1"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"h":{"i.j":"1"}}`<br>`$_FILES` = `{"h":{"name":{"i.j":"1.txt"},"full_path":{"i.j":"1.txt"},"type":{"i.j":"text/plain"},"tmp_name":{"i.j":"/tmp/phpq0gkimgmc3jc7b1CzGr"},"error":{"i.j":0},"size":{"i.j":12}}}`<br>`temporary files` = `{"/tmp/phpq0gkimgmc3jc7b1CzGr":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"h":{"i.j":"1"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"h":{"i.j":"1"}}`<br>`$_FILES` = `{"h":{"name":{"i.j":"1.txt"},"full_path":{"i.j":"1.txt"},"type":{"i.j":"text/plain"},"tmp_name":{"i.j":"/tmp/phpv4vgr29pn6v5eD3qvoL"},"error":{"i.j":0},"size":{"i.j":12}}}`<br>`temporary files` = `{"/tmp/phpv4vgr29pn6v5eD3qvoL":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"h":{"i.j":"1"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"h\":{\"i.j\":{\"name\":\"1.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload1776338750\"}}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload3578412650":"gone"}`<br>`payload body` = `"{\"h\":{\"i.j\":\"1\"}}"`<br>`temporary files` = `{"/tmp/upload1776338750":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"h\":{\"i.j\":{\"name\":\"1.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload1737383451\"}}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload3255712212":"gone"}`<br>`payload body` = `"{\"h\":{\"i.j\":\"1\"}}"`<br>`temporary files` = `{"/tmp/upload1737383451":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"197 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"197 bytes"`<br>`temporary files` = `[]` |

### Results for `post-alone-close-first`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpj2clqoli5148fkxVBI5":"gone"}`<br>`$_POST` = `{"m]n_":"1"}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"m]n_":"1"}` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php6i54gmi7vte58ZF7zEg":"gone"}`<br>`$_POST` = `{"m]n_":"1"}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"m]n_":"1"}` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpl8vbsre1skc18ovzhxL":"gone"}`<br>`$_POST` = `{"m]n_":"1"}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"m]n_":"1"}` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpece45qto4h450T9Jlmf":"gone"}`<br>`$_POST` = `{"m]n_":"1"}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"m]n_":"1"}` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpd67am1pds1jq5Z5cGwW":"gone"}`<br>`$_POST` = `{"m]n_":"1"}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"m]n_":"1"}` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php1spqdbnctourasef4cV":"gone"}`<br>`$_POST` = `{"m]n_":"1"}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"m]n_":"1"}` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpejfjltk4vh5cbEctTCX":"gone"}`<br>`$_POST` = `{"m]n_":"1"}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"m]n_":"1"}` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php2eac4cv8qdqscd2UdRF":"gone"}`<br>`$_POST` = `{"m]n_":"1"}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"m]n_":"1"}` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpn71juou4hf8cbvarF1Z":"gone"}`<br>`$_POST` = `{"m]n_":"1"}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"m]n_":"1"}` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpnjqeu9r3js6naZ1XhGC":"gone"}`<br>`$_POST` = `{"m]n_":"1"}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"m]n_":"1"}` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpq0gkimgmc3jc7b1CzGr":"gone"}`<br>`$_POST` = `{"m]n_":"1"}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"m]n_":"1"}` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpv4vgr29pn6v5eD3qvoL":"gone"}`<br>`$_POST` = `{"m]n_":"1"}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"m]n_":"1"}` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"m\":{\"n\":{\"name\":\"1.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload1989962600\"}}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload1776338750":"gone"}`<br>`payload body` = `"{\"m\":{\"n\":\"1\"}}"`<br>`temporary files` = `{"/tmp/upload1989962600":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"m\":{\"n\":{\"name\":\"1.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload313831286\"}}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload1737383451":"gone"}`<br>`payload body` = `"{\"m\":{\"n\":\"1\"}}"`<br>`temporary files` = `{"/tmp/upload313831286":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"193 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"193 bytes"`<br>`temporary files` = `[]` |

### Results for `post-alone-leading-bracket`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"\":{\"o\":{\"name\":\"1.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload3974217582\"}}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload1989962600":"gone"}`<br>`payload body` = `"{\"\":{\"o\":\"1\"}}"`<br>`temporary files` = `{"/tmp/upload3974217582":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"\":{\"o\":{\"name\":\"1.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload387547842\"}}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload313831286":"gone"}`<br>`payload body` = `"{\"\":{\"o\":\"1\"}}"`<br>`temporary files` = `{"/tmp/upload387547842":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"191 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"191 bytes"`<br>`temporary files` = `[]` |

### Results for `post-alone-text-after-bracket`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"p":{"q":"1"}}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"p":{"q":"1"}}` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"p":{"q":"1"}}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"p":{"q":"1"}}` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"p":{"q":"1"}}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"p":{"q":"1"}}` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"p":{"q":"1"}}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"p":{"q":"1"}}` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"p":{"q":"1"}}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"p":{"q":"1"}}` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"p":{"q":"1"}}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"p":{"q":"1"}}` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"p":{"q":"1"}}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"p":{"q":"1"}}` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"p":{"q":"1"}}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"p":{"q":"1"}}` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"p":{"q":"1"}}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"p":{"q":"1"}}` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"p":{"q":"1"}}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"p":{"q":"1"}}` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"p":{"q":"1"}}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"p":{"q":"1"}}` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"p":{"q":"1"}}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"p":{"q":"1"}}` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"p\":{\"q\":{\"r\":{\"name\":\"1.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload2220488812\"}}}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload3974217582":"gone"}`<br>`payload body` = `"{\"p\":{\"q\":{\"r\":\"1\"}}}"`<br>`temporary files` = `{"/tmp/upload2220488812":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"p\":{\"q\":{\"r\":{\"name\":\"1.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload2646486594\"}}}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload387547842":"gone"}`<br>`payload body` = `"{\"p\":{\"q\":{\"r\":\"1\"}}}"`<br>`temporary files` = `{"/tmp/upload2646486594":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"195 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"195 bytes"`<br>`temporary files` = `[]` |

### Results for `post-alone-doubled-brackets`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"y":{"[z":"1"}}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"y":{"[z":"1"}}` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"y":{"[z":"1"}}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"y":{"[z":"1"}}` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"y":{"[z":"1"}}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"y":{"[z":"1"}}` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"y":{"[z":"1"}}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"y":{"[z":"1"}}` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"y":{"[z":"1"}}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"y":{"[z":"1"}}` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"y":{"[z":"1"}}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"y":{"[z":"1"}}` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"y":{"[z":"1"}}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"y":{"[z":"1"}}` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"y":{"[z":"1"}}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"y":{"[z":"1"}}` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"y":{"[z":"1"}}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"y":{"[z":"1"}}` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"y":{"[z":"1"}}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"y":{"[z":"1"}}` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"y":{"[z":"1"}}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"y":{"[z":"1"}}` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"y":{"[z":"1"}}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"y":{"[z":"1"}}` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"y\":{\"z\":[{\"name\":\"1.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload644802626\"}]}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload2220488812":"gone"}`<br>`payload body` = `"{\"y\":{\"z\":[\"1\"]}}"`<br>`temporary files` = `{"/tmp/upload644802626":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"y\":{\"z\":[{\"name\":\"1.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload257510360\"}]}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload2646486594":"gone"}`<br>`payload body` = `"{\"y\":{\"z\":[\"1\"]}}"`<br>`temporary files` = `{"/tmp/upload257510360":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"197 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"197 bytes"`<br>`temporary files` = `[]` |

### Results for `post-open-bracket-then-plain`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"f_g":"1","ok":"2"}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"f_g":"1","ok":"2"}` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"f_g":"1","ok":"2"}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"f_g":"1","ok":"2"}` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"f_g":"1","ok":"2"}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"f_g":"1","ok":"2"}` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"f_g":"1","ok":"2"}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"f_g":"1","ok":"2"}` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"f_g":"1","ok":"2"}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"f_g":"1","ok":"2"}` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"f_g":"1","ok":"2"}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"f_g":"1","ok":"2"}` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"f_g":"1","ok":"2"}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"f_g":"1","ok":"2"}` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"f_g":"1","ok":"2"}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"f_g":"1","ok":"2"}` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"f_g":"1","ok":"2"}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"f_g":"1","ok":"2"}` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"f_g":"1","ok":"2"}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"f_g":"1","ok":"2"}` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"f_g":"1","ok":"2"}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"f_g":"1","ok":"2"}` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"f_g":"1","ok":"2"}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"f_g":"1","ok":"2"}` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"f\":{\"g\":{\"name\":\"1.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload2960343383\"}},\"ok\":{\"name\":\"2.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload502011871\"}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload644802626":"gone"}`<br>`payload body` = `"{\"f\":{\"g\":\"1\"},\"ok\":\"2\"}"`<br>`temporary files` = `{"/tmp/upload2960343383":{"exists":true,"is_uploaded_file()":false,"bytes":12},"/tmp/upload502011871":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"f\":{\"g\":{\"name\":\"1.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload4114688124\"}},\"ok\":{\"name\":\"2.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload2774201277\"}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload257510360":"gone"}`<br>`payload body` = `"{\"f\":{\"g\":\"1\"},\"ok\":\"2\"}"`<br>`temporary files` = `{"/tmp/upload4114688124":{"exists":true,"is_uploaded_file()":false,"bytes":12},"/tmp/upload2774201277":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"366 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"366 bytes"`<br>`temporary files` = `[]` |

### Results for `post-filename-parent`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"x.txt","full_path":"../x.txt","type":"text/plain","tmp_name":"/tmp/php2ktmeemk9chi0P7GvLk","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/php2ktmeemk9chi0P7GvLk":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"x.txt","full_path":"../x.txt","type":"text/plain","tmp_name":"/tmp/phpg9peepgtm48qbk9RSQ9","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpg9peepgtm48qbk9RSQ9":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"x.txt","full_path":"../x.txt","type":"text/plain","tmp_name":"/tmp/phptrdp9n913q0a9rAL10e","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phptrdp9n913q0a9rAL10e":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"x.txt","full_path":"../x.txt","type":"text/plain","tmp_name":"/tmp/phpom022b4a131i0rq4MUp","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpom022b4a131i0rq4MUp":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"x.txt","full_path":"../x.txt","type":"text/plain","tmp_name":"/tmp/php1hl5oaufo973cpfGV4P","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/php1hl5oaufo973cpfGV4P":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"x.txt","full_path":"../x.txt","type":"text/plain","tmp_name":"/tmp/phpdfr1og6913eodwvbuvC","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpdfr1og6913eodwvbuvC":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"x.txt","full_path":"../x.txt","type":"text/plain","tmp_name":"/tmp/phpiicbo8nqn6rf3PJCSNP","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpiicbo8nqn6rf3PJCSNP":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"x.txt","full_path":"../x.txt","type":"text/plain","tmp_name":"/tmp/phpc1a83drq24q29czjNbY","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpc1a83drq24q29czjNbY":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"x.txt","full_path":"../x.txt","type":"text/plain","tmp_name":"/tmp/php64la1a30scfn17HJ3VQ","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/php64la1a30scfn17HJ3VQ":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"x.txt","full_path":"../x.txt","type":"text/plain","tmp_name":"/tmp/phpvvc2m4jpt7eg9xbRlo4","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpvvc2m4jpt7eg9xbRlo4":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"x.txt","full_path":"../x.txt","type":"text/plain","tmp_name":"/tmp/php5lcr3167risfdEo0vYa","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/php5lcr3167risfdEo0vYa":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"x.txt","full_path":"../x.txt","type":"text/plain","tmp_name":"/tmp/phpivu24nhqln7t1k4CMTV","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpivu24nhqln7t1k4CMTV":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"upload\":{\"name\":\"x.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload3755180015\"}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload2960343383":"gone","/tmp/upload502011871":"gone"}`<br>`payload body` = `"{\"after\":\"plain\"}"`<br>`temporary files` = `{"/tmp/upload3755180015":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"upload\":{\"name\":\"x.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload4246728516\"}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload4114688124":"gone","/tmp/upload2774201277":"gone"}`<br>`payload body` = `"{\"after\":\"plain\"}"`<br>`temporary files` = `{"/tmp/upload4246728516":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"203 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"203 bytes"`<br>`temporary files` = `[]` |

### Results for `post-filename-windows`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php2ktmeemk9chi0P7GvLk":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"x.txt","full_path":"C:\\dir\\x.txt","type":"text/plain","tmp_name":"/tmp/phpe90nudpcklv78mq8mms","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpe90nudpcklv78mq8mms":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpg9peepgtm48qbk9RSQ9":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"x.txt","full_path":"C:\\dir\\x.txt","type":"text/plain","tmp_name":"/tmp/php6v2rokj2ostdebCiUWs","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/php6v2rokj2ostdebCiUWs":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phptrdp9n913q0a9rAL10e":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"x.txt","full_path":"C:\\dir\\x.txt","type":"text/plain","tmp_name":"/tmp/php14u6n7llith20WMgbkk","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/php14u6n7llith20WMgbkk":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpom022b4a131i0rq4MUp":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"x.txt","full_path":"C:\\dir\\x.txt","type":"text/plain","tmp_name":"/tmp/phpfnjef1haj62qcHQ3JKE","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpfnjef1haj62qcHQ3JKE":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php1hl5oaufo973cpfGV4P":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"x.txt","full_path":"C:\\dir\\x.txt","type":"text/plain","tmp_name":"/tmp/phpks76pq630aae2rGlqfp","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpks76pq630aae2rGlqfp":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpdfr1og6913eodwvbuvC":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"x.txt","full_path":"C:\\dir\\x.txt","type":"text/plain","tmp_name":"/tmp/phpthmju6gmkhob4sK8OJD","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpthmju6gmkhob4sK8OJD":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpiicbo8nqn6rf3PJCSNP":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"x.txt","full_path":"C:\\dir\\x.txt","type":"text/plain","tmp_name":"/tmp/phphnq7p1e8jenoaZbbCFo","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phphnq7p1e8jenoaZbbCFo":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpc1a83drq24q29czjNbY":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"x.txt","full_path":"C:\\dir\\x.txt","type":"text/plain","tmp_name":"/tmp/phpgqbmkcg2vhm1aGIKxRU","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpgqbmkcg2vhm1aGIKxRU":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php64la1a30scfn17HJ3VQ":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"x.txt","full_path":"C:\\dir\\x.txt","type":"text/plain","tmp_name":"/tmp/phpiuikdc9hid4b3SGXjOO","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpiuikdc9hid4b3SGXjOO":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpvvc2m4jpt7eg9xbRlo4":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"x.txt","full_path":"C:\\dir\\x.txt","type":"text/plain","tmp_name":"/tmp/phpc04cbk9hp5c6bqua9mb","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpc04cbk9hp5c6bqua9mb":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php5lcr3167risfdEo0vYa":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"x.txt","full_path":"C:\\dir\\x.txt","type":"text/plain","tmp_name":"/tmp/phpvs82qec5jkhoeQK6A6e","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpvs82qec5jkhoeQK6A6e":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpivu24nhqln7t1k4CMTV":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"x.txt","full_path":"C:\\dir\\x.txt","type":"text/plain","tmp_name":"/tmp/phpep0jc9j27f6q5OkAx5E","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpep0jc9j27f6q5OkAx5E":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"upload\":{\"name\":\"C:\\\\dir\\\\x.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload1220164680\"}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload3755180015":"gone"}`<br>`payload body` = `"{\"after\":\"plain\"}"`<br>`temporary files` = `{"/tmp/upload1220164680":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"upload\":{\"name\":\"C:\\\\dir\\\\x.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload3908906988\"}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload4246728516":"gone"}`<br>`payload body` = `"{\"after\":\"plain\"}"`<br>`temporary files` = `{"/tmp/upload3908906988":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"207 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"207 bytes"`<br>`temporary files` = `[]` |

### Results for `post-filename-escaped-quote`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpe90nudpcklv78mq8mms":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"quo\"te.txt","full_path":"quo\"te.txt","type":"text/plain","tmp_name":"/tmp/php4427ibfuqspt1vRFNiW","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/php4427ibfuqspt1vRFNiW":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php6v2rokj2ostdebCiUWs":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"quo\"te.txt","full_path":"quo\"te.txt","type":"text/plain","tmp_name":"/tmp/phphqbknioq6g959lx2ke9","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phphqbknioq6g959lx2ke9":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php14u6n7llith20WMgbkk":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"quo\"te.txt","full_path":"quo\"te.txt","type":"text/plain","tmp_name":"/tmp/php1upj5e5qa0ssdtAGuSw","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/php1upj5e5qa0ssdtAGuSw":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpfnjef1haj62qcHQ3JKE":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"quo\"te.txt","full_path":"quo\"te.txt","type":"text/plain","tmp_name":"/tmp/phppq1v7rm05nlpfUFRFVU","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phppq1v7rm05nlpfUFRFVU":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpks76pq630aae2rGlqfp":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"quo\"te.txt","full_path":"quo\"te.txt","type":"text/plain","tmp_name":"/tmp/php8dbt9n3k4bb9dvtz2XY","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/php8dbt9n3k4bb9dvtz2XY":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpthmju6gmkhob4sK8OJD":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"quo\"te.txt","full_path":"quo\"te.txt","type":"text/plain","tmp_name":"/tmp/phpldnqv0sd29ab0l9ZBZA","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpldnqv0sd29ab0l9ZBZA":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phphnq7p1e8jenoaZbbCFo":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"quo\"te.txt","full_path":"quo\"te.txt","type":"text/plain","tmp_name":"/tmp/phpov15e2tgk0dvajr4laa","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpov15e2tgk0dvajr4laa":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpgqbmkcg2vhm1aGIKxRU":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"quo\"te.txt","full_path":"quo\"te.txt","type":"text/plain","tmp_name":"/tmp/php4tusts2p25cfagD6geX","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/php4tusts2p25cfagD6geX":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpiuikdc9hid4b3SGXjOO":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"quo\"te.txt","full_path":"quo\"te.txt","type":"text/plain","tmp_name":"/tmp/phpjt15ttmospu80PTgl2n","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpjt15ttmospu80PTgl2n":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpc04cbk9hp5c6bqua9mb":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"quo\"te.txt","full_path":"quo\"te.txt","type":"text/plain","tmp_name":"/tmp/phpl2gv0jols8439ZJWgFc","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpl2gv0jols8439ZJWgFc":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpvs82qec5jkhoeQK6A6e":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"quo\"te.txt","full_path":"quo\"te.txt","type":"text/plain","tmp_name":"/tmp/phpd2suh8monm6a3tU02PL","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpd2suh8monm6a3tU02PL":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpep0jc9j27f6q5OkAx5E":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"quo\"te.txt","full_path":"quo\"te.txt","type":"text/plain","tmp_name":"/tmp/phpebfkngmiq0g36Ptf5EB","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpebfkngmiq0g36Ptf5EB":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"upload\":{\"name\":\"quo\\\"te.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload1931259477\"}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload1220164680":"gone"}`<br>`payload body` = `"{\"after\":\"plain\"}"`<br>`temporary files` = `{"/tmp/upload1931259477":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"upload\":{\"name\":\"quo\\\"te.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload2357366323\"}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload3908906988":"gone"}`<br>`payload body` = `"{\"after\":\"plain\"}"`<br>`temporary files` = `{"/tmp/upload2357366323":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"206 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"206 bytes"`<br>`temporary files` = `[]` |

### Results for `post-filename-backslash`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php4427ibfuqspt1vRFNiW":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"slash.txt","full_path":"back\\slash.txt","type":"text/plain","tmp_name":"/tmp/phpoi1lt93vt3e7455zCl1","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpoi1lt93vt3e7455zCl1":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phphqbknioq6g959lx2ke9":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"slash.txt","full_path":"back\\slash.txt","type":"text/plain","tmp_name":"/tmp/php9dn68k1tpqura0sCuHW","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/php9dn68k1tpqura0sCuHW":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php1upj5e5qa0ssdtAGuSw":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"slash.txt","full_path":"back\\slash.txt","type":"text/plain","tmp_name":"/tmp/php27jh1g3unud17hWmCqo","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/php27jh1g3unud17hWmCqo":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phppq1v7rm05nlpfUFRFVU":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"slash.txt","full_path":"back\\slash.txt","type":"text/plain","tmp_name":"/tmp/php3htbed6dunk16MukOyE","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/php3htbed6dunk16MukOyE":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php8dbt9n3k4bb9dvtz2XY":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"slash.txt","full_path":"back\\slash.txt","type":"text/plain","tmp_name":"/tmp/phpbkdhr7er90nlfbwu6X5","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpbkdhr7er90nlfbwu6X5":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpldnqv0sd29ab0l9ZBZA":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"slash.txt","full_path":"back\\slash.txt","type":"text/plain","tmp_name":"/tmp/phpo34d0p8ov77m69updZ9","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpo34d0p8ov77m69updZ9":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpov15e2tgk0dvajr4laa":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"slash.txt","full_path":"back\\slash.txt","type":"text/plain","tmp_name":"/tmp/php3a1rnsodabvg6RPoP3j","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/php3a1rnsodabvg6RPoP3j":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php4tusts2p25cfagD6geX":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"slash.txt","full_path":"back\\slash.txt","type":"text/plain","tmp_name":"/tmp/phpdr0qdvk9hnh836jOBiN","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpdr0qdvk9hnh836jOBiN":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpjt15ttmospu80PTgl2n":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"slash.txt","full_path":"back\\slash.txt","type":"text/plain","tmp_name":"/tmp/phpjhprveh5l74dcXoCu9s","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpjhprveh5l74dcXoCu9s":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpl2gv0jols8439ZJWgFc":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"slash.txt","full_path":"back\\slash.txt","type":"text/plain","tmp_name":"/tmp/phpqbl737o82ostft2NgrV","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpqbl737o82ostft2NgrV":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpd2suh8monm6a3tU02PL":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"slash.txt","full_path":"back\\slash.txt","type":"text/plain","tmp_name":"/tmp/phpvej5ptttl3j18Q2QCQl","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpvej5ptttl3j18Q2QCQl":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpebfkngmiq0g36Ptf5EB":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"slash.txt","full_path":"back\\slash.txt","type":"text/plain","tmp_name":"/tmp/phpbqe6g5ccsklhdyIy7xX","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpbqe6g5ccsklhdyIy7xX":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"upload\":{\"name\":\"back\\\\slash.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload1245663942\"}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload1931259477":"gone"}`<br>`payload body` = `"{\"after\":\"plain\"}"`<br>`temporary files` = `{"/tmp/upload1245663942":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"upload\":{\"name\":\"back\\\\slash.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload2724590847\"}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload2357366323":"gone"}`<br>`payload body` = `"{\"after\":\"plain\"}"`<br>`temporary files` = `{"/tmp/upload2724590847":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"210 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"210 bytes"`<br>`temporary files` = `[]` |

### Results for `post-filename-percent-quote`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpoi1lt93vt3e7455zCl1":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"pct%22quote.txt","full_path":"pct%22quote.txt","type":"text/plain","tmp_name":"/tmp/phpbpjpacf9th438Ucrhta","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpbpjpacf9th438Ucrhta":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php9dn68k1tpqura0sCuHW":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"pct%22quote.txt","full_path":"pct%22quote.txt","type":"text/plain","tmp_name":"/tmp/phpicp9ap256buu9LUIWEW","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpicp9ap256buu9LUIWEW":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php27jh1g3unud17hWmCqo":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"pct%22quote.txt","full_path":"pct%22quote.txt","type":"text/plain","tmp_name":"/tmp/php3qouhutp6p6n0ufatQl","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/php3qouhutp6p6n0ufatQl":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php3htbed6dunk16MukOyE":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"pct%22quote.txt","full_path":"pct%22quote.txt","type":"text/plain","tmp_name":"/tmp/phphbbb5p8s04ibfjOWnBl","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phphbbb5p8s04ibfjOWnBl":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpbkdhr7er90nlfbwu6X5":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"pct%22quote.txt","full_path":"pct%22quote.txt","type":"text/plain","tmp_name":"/tmp/php08paf97jt80f6Osxce3","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/php08paf97jt80f6Osxce3":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpo34d0p8ov77m69updZ9":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"pct%22quote.txt","full_path":"pct%22quote.txt","type":"text/plain","tmp_name":"/tmp/php10qva2fm844f5KQ485n","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/php10qva2fm844f5KQ485n":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php3a1rnsodabvg6RPoP3j":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"pct%22quote.txt","full_path":"pct%22quote.txt","type":"text/plain","tmp_name":"/tmp/phpbipc0j43ov5g9S8T6T1","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpbipc0j43ov5g9S8T6T1":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpdr0qdvk9hnh836jOBiN":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"pct%22quote.txt","full_path":"pct%22quote.txt","type":"text/plain","tmp_name":"/tmp/php0du5jom6lrdrer2GOgW","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/php0du5jom6lrdrer2GOgW":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpjhprveh5l74dcXoCu9s":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"pct%22quote.txt","full_path":"pct%22quote.txt","type":"text/plain","tmp_name":"/tmp/php1pqk90poegqhd8bhF7O","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/php1pqk90poegqhd8bhF7O":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpqbl737o82ostft2NgrV":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"pct%22quote.txt","full_path":"pct%22quote.txt","type":"text/plain","tmp_name":"/tmp/phpe3npcq6j6nh7fx1qhg2","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpe3npcq6j6nh7fx1qhg2":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpvej5ptttl3j18Q2QCQl":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"pct%22quote.txt","full_path":"pct%22quote.txt","type":"text/plain","tmp_name":"/tmp/php0rj1h9hv3ckq6S81Mob","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/php0rj1h9hv3ckq6S81Mob":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpbqe6g5ccsklhdyIy7xX":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"pct%22quote.txt","full_path":"pct%22quote.txt","type":"text/plain","tmp_name":"/tmp/phpi5radbhjk653ahdix39","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpi5radbhjk653ahdix39":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"upload\":{\"name\":\"pct%22quote.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload1144405972\"}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload1245663942":"gone"}`<br>`payload body` = `"{\"after\":\"plain\"}"`<br>`temporary files` = `{"/tmp/upload1144405972":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"upload\":{\"name\":\"pct%22quote.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload3014879641\"}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload2724590847":"gone"}`<br>`payload body` = `"{\"after\":\"plain\"}"`<br>`temporary files` = `{"/tmp/upload3014879641":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"210 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"210 bytes"`<br>`temporary files` = `[]` |

### Results for `post-filename-utf8`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpbpjpacf9th438Ucrhta":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"\\xC3\\xA9.txt","full_path":"\\xC3\\xA9.txt","type":"text/plain","tmp_name":"/tmp/php1knoq3ofji2pdQxmlzY","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/php1knoq3ofji2pdQxmlzY":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpicp9ap256buu9LUIWEW":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"\\xC3\\xA9.txt","full_path":"\\xC3\\xA9.txt","type":"text/plain","tmp_name":"/tmp/phpfllmos2vc5lgahRHtkY","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpfllmos2vc5lgahRHtkY":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php3qouhutp6p6n0ufatQl":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"\\xC3\\xA9.txt","full_path":"\\xC3\\xA9.txt","type":"text/plain","tmp_name":"/tmp/phpdlaa2i0jnoih6fXIeEz","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpdlaa2i0jnoih6fXIeEz":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phphbbb5p8s04ibfjOWnBl":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"\\xC3\\xA9.txt","full_path":"\\xC3\\xA9.txt","type":"text/plain","tmp_name":"/tmp/phpjb2421ftdmes0lMduoJ","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpjb2421ftdmes0lMduoJ":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php08paf97jt80f6Osxce3":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"\\xC3\\xA9.txt","full_path":"\\xC3\\xA9.txt","type":"text/plain","tmp_name":"/tmp/php7j951dn31ljg04HtYuh","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/php7j951dn31ljg04HtYuh":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php10qva2fm844f5KQ485n":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"\\xC3\\xA9.txt","full_path":"\\xC3\\xA9.txt","type":"text/plain","tmp_name":"/tmp/phplqt3oic2ro3s6nxiiRx","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phplqt3oic2ro3s6nxiiRx":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpbipc0j43ov5g9S8T6T1":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"\\xC3\\xA9.txt","full_path":"\\xC3\\xA9.txt","type":"text/plain","tmp_name":"/tmp/phpgj0f6b2vatbd1tzoryj","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpgj0f6b2vatbd1tzoryj":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php0du5jom6lrdrer2GOgW":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"\\xC3\\xA9.txt","full_path":"\\xC3\\xA9.txt","type":"text/plain","tmp_name":"/tmp/php1dhg7g81fqmj6sHrpLs","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/php1dhg7g81fqmj6sHrpLs":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php1pqk90poegqhd8bhF7O":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"\\xC3\\xA9.txt","full_path":"\\xC3\\xA9.txt","type":"text/plain","tmp_name":"/tmp/php4t7atd9l41b48e32Qgw","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/php4t7atd9l41b48e32Qgw":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpe3npcq6j6nh7fx1qhg2":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"\\xC3\\xA9.txt","full_path":"\\xC3\\xA9.txt","type":"text/plain","tmp_name":"/tmp/phpovjbfpvr045na9bSXPR","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpovjbfpvr045na9bSXPR":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php0rj1h9hv3ckq6S81Mob":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"\\xC3\\xA9.txt","full_path":"\\xC3\\xA9.txt","type":"text/plain","tmp_name":"/tmp/phpv1legaueij5c4gfqrwN","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpv1legaueij5c4gfqrwN":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpi5radbhjk653ahdix39":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"\\xC3\\xA9.txt","full_path":"\\xC3\\xA9.txt","type":"text/plain","tmp_name":"/tmp/php0hjrtoesu5045xTlpbL","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/php0hjrtoesu5045xTlpbL":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"upload\":{\"name\":\"\u00e9.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload2919176421\"}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload1144405972":"gone"}`<br>`payload body` = `"{\"after\":\"plain\"}"`<br>`temporary files` = `{"/tmp/upload2919176421":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"upload\":{\"name\":\"\u00e9.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload1030891506\"}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload3014879641":"gone"}`<br>`payload body` = `"{\"after\":\"plain\"}"`<br>`temporary files` = `{"/tmp/upload1030891506":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"201 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"201 bytes"`<br>`temporary files` = `[]` |

### Results for `post-filename-latin1`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php1knoq3ofji2pdQxmlzY":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"\\xE9.txt","full_path":"\\xE9.txt","type":"text/plain","tmp_name":"/tmp/php12rol22h7bmkfbqoacJ","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/php12rol22h7bmkfbqoacJ":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpfllmos2vc5lgahRHtkY":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"\\xE9.txt","full_path":"\\xE9.txt","type":"text/plain","tmp_name":"/tmp/phpl6nuff7uc7727iqyN2j","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpl6nuff7uc7727iqyN2j":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpdlaa2i0jnoih6fXIeEz":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"\\xE9.txt","full_path":"\\xE9.txt","type":"text/plain","tmp_name":"/tmp/phpievsb5r3s6g36exPuO3","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpievsb5r3s6g36exPuO3":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpjb2421ftdmes0lMduoJ":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"\\xE9.txt","full_path":"\\xE9.txt","type":"text/plain","tmp_name":"/tmp/php3bc9v64t6d1t7U4DESi","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/php3bc9v64t6d1t7U4DESi":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php7j951dn31ljg04HtYuh":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"\\xE9.txt","full_path":"\\xE9.txt","type":"text/plain","tmp_name":"/tmp/phpjfo8i6jtg6tc6XZOmXd","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpjfo8i6jtg6tc6XZOmXd":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phplqt3oic2ro3s6nxiiRx":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"\\xE9.txt","full_path":"\\xE9.txt","type":"text/plain","tmp_name":"/tmp/phpuricspqpn2o6a3CBJ9C","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpuricspqpn2o6a3CBJ9C":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpgj0f6b2vatbd1tzoryj":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"\\xE9.txt","full_path":"\\xE9.txt","type":"text/plain","tmp_name":"/tmp/phpdve7oe5aol3d3FVjoxb","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpdve7oe5aol3d3FVjoxb":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php1dhg7g81fqmj6sHrpLs":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"\\xE9.txt","full_path":"\\xE9.txt","type":"text/plain","tmp_name":"/tmp/phpht37k5jbj3j633ixrOw","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpht37k5jbj3j633ixrOw":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php4t7atd9l41b48e32Qgw":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"\\xE9.txt","full_path":"\\xE9.txt","type":"text/plain","tmp_name":"/tmp/phpktg1200ol0n63GBCcjk","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpktg1200ol0n63GBCcjk":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpovjbfpvr045na9bSXPR":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"\\xE9.txt","full_path":"\\xE9.txt","type":"text/plain","tmp_name":"/tmp/phpheqieijj60h58Kgpoza","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpheqieijj60h58Kgpoza":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpv1legaueij5c4gfqrwN":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"\\xE9.txt","full_path":"\\xE9.txt","type":"text/plain","tmp_name":"/tmp/phpuih7569qab0nbR1lP9W","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpuih7569qab0nbR1lP9W":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php0hjrtoesu5045xTlpbL":"gone"}`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"\\xE9.txt","full_path":"\\xE9.txt","type":"text/plain","tmp_name":"/tmp/php3q8dhbhe2espamsqs5R","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/php3q8dhbhe2espamsqs5R":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `roadrunner-8.5` | `HTTP/1.1 500 Internal Server Error` | no |  |
| `roadrunner-8.6` | `HTTP/1.1 500 Internal Server Error` | no |  |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"200 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"200 bytes"`<br>`temporary files` = `[]` |

### Results for `post-filename-star`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php12rol22h7bmkfbqoacJ":"gone"}`<br>`$_POST` = `{"upload":"file content","after":"plain"}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpl6nuff7uc7727iqyN2j":"gone"}`<br>`$_POST` = `{"upload":"file content","after":"plain"}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpievsb5r3s6g36exPuO3":"gone"}`<br>`$_POST` = `{"upload":"file content","after":"plain"}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php3bc9v64t6d1t7U4DESi":"gone"}`<br>`$_POST` = `{"upload":"file content","after":"plain"}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpjfo8i6jtg6tc6XZOmXd":"gone"}`<br>`$_POST` = `{"upload":"file content","after":"plain"}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpuricspqpn2o6a3CBJ9C":"gone"}`<br>`$_POST` = `{"upload":"file content","after":"plain"}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpdve7oe5aol3d3FVjoxb":"gone"}`<br>`$_POST` = `{"upload":"file content","after":"plain"}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpht37k5jbj3j633ixrOw":"gone"}`<br>`$_POST` = `{"upload":"file content","after":"plain"}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpktg1200ol0n63GBCcjk":"gone"}`<br>`$_POST` = `{"upload":"file content","after":"plain"}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpheqieijj60h58Kgpoza":"gone"}`<br>`$_POST` = `{"upload":"file content","after":"plain"}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpuih7569qab0nbR1lP9W":"gone"}`<br>`$_POST` = `{"upload":"file content","after":"plain"}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php3q8dhbhe2espamsqs5R":"gone"}`<br>`$_POST` = `{"upload":"file content","after":"plain"}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"upload\":{\"name\":\"star name.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload3263584389\"}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload2919176421":"gone"}`<br>`payload body` = `"{\"after\":\"plain\"}"`<br>`temporary files` = `{"/tmp/upload3263584389":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"upload\":{\"name\":\"star name.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload3317018759\"}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload1030891506":"gone"}`<br>`payload body` = `"{\"after\":\"plain\"}"`<br>`temporary files` = `{"/tmp/upload3317018759":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"216 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"216 bytes"`<br>`temporary files` = `[]` |

### Results for `post-filename-both`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"plain.txt","full_path":"plain.txt","type":"text/plain","tmp_name":"/tmp/phpuffqkdan915f8HD1Fbh","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpuffqkdan915f8HD1Fbh":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"plain.txt","full_path":"plain.txt","type":"text/plain","tmp_name":"/tmp/phpufi53c56e3m6beUSchX","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpufi53c56e3m6beUSchX":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"plain.txt","full_path":"plain.txt","type":"text/plain","tmp_name":"/tmp/phpuaam8ge2d30l5HBd7sm","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpuaam8ge2d30l5HBd7sm":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"plain.txt","full_path":"plain.txt","type":"text/plain","tmp_name":"/tmp/php588t77c5bd3p4i9QCJ1","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/php588t77c5bd3p4i9QCJ1":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"plain.txt","full_path":"plain.txt","type":"text/plain","tmp_name":"/tmp/php34a7jqe1eqkc1c9EV2z","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/php34a7jqe1eqkc1c9EV2z":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"plain.txt","full_path":"plain.txt","type":"text/plain","tmp_name":"/tmp/phpd6lp554qbmpbeHAt1uY","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpd6lp554qbmpbeHAt1uY":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"plain.txt","full_path":"plain.txt","type":"text/plain","tmp_name":"/tmp/phpkuurblv2s0a01aazOAo","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpkuurblv2s0a01aazOAo":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"plain.txt","full_path":"plain.txt","type":"text/plain","tmp_name":"/tmp/phpfu46e9bt9p9n5uUEvyI","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpfu46e9bt9p9n5uUEvyI":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"plain.txt","full_path":"plain.txt","type":"text/plain","tmp_name":"/tmp/phpij6c8nllqh9j9Gg3Dtr","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpij6c8nllqh9j9Gg3Dtr":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"plain.txt","full_path":"plain.txt","type":"text/plain","tmp_name":"/tmp/php8f38qakagu54f38OJic","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/php8f38qakagu54f38OJic":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"plain.txt","full_path":"plain.txt","type":"text/plain","tmp_name":"/tmp/php3q0eod5sr51t0Xf4yVZ","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/php3q0eod5sr51t0Xf4yVZ":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"plain.txt","full_path":"plain.txt","type":"text/plain","tmp_name":"/tmp/phpn0thtlusa5it2QBGGBT","error":0,"size":12}}`<br>`temporary files` = `{"/tmp/phpn0thtlusa5it2QBGGBT":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"upload\":{\"name\":\"star.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload3426692339\"}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload3263584389":"gone"}`<br>`payload body` = `"{\"after\":\"plain\"}"`<br>`temporary files` = `{"/tmp/upload3426692339":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"upload\":{\"name\":\"star.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload2089051975\"}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload3317018759":"gone"}`<br>`payload body` = `"{\"after\":\"plain\"}"`<br>`temporary files` = `{"/tmp/upload2089051975":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"231 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"231 bytes"`<br>`temporary files` = `[]` |

### Results for `post-many-files`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: Maximum number of allowable file uploads has been exceeded in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: Maximum number of allowable file uploads has been exceeded"`<br>`temporary files of the request before` = `{"/tmp/phpuffqkdan915f8HD1Fbh":"gone"}`<br>`$_POST` = `[]`<br>`$_FILES` = `{"u0":{"name":"u0.txt","full_path":"u0.txt","type":"text/plain","tmp_name":"/tmp/phpqr3fi0i46ci3bzZW6i0","error":0,"size":1},"u1":{"name":"u1.txt","full_path":"u1.txt","type":"text/plain","tmp_name":"/tmp/phpm2ebsomlrn1k4rE7hqc","error":0,"size":1},"u2":{"name":"u2.txt","full_path":"u2.txt","type":"text/plain","tmp_name":"/tmp/phpc1gaf6dgh20uaK8uatD","error":0,"size":1},"u3":{"name":"u3.txt","full_path":"u3.txt","type":"text/plain","tmp_name":"/tmp/php9u8qjhgff8p39rstwpm","error":0,"size":1},"u4":{"name":"u4.txt","full_path":"u4.txt","type":"text/plain","tmp_name":"/tmp/phpsjcng95is4u53PxXBTj","error":0,"size":1},"u5":{"name":"u5.txt","full_path":"u5.txt","type":"text/plain","tmp_name":"/tmp/php53jvt1t4gm4453j4ulV","error":0,"size":1},"u6":{"name":"u6.txt","full_path":"u6.txt","type":"text/plain","tmp_name":"/tmp/php8e8f0j22946caoDuDDJ","error":0,"size":1},"u7":{"name":"u7.txt","full_path":"u7.txt","type":"text/plain","tmp_name":"/tmp/php4msg5fofnk669ekyfAI","error":0,"size":1},"u8":{"name":"u8.txt","full_path":"u8.txt","type":"text/plain","tmp_name":"/tmp/php2qo8kf4rff8rcNpHyJ4","error":0,"size":1},"u9":{"name":"u9.txt","full_path":"u9.txt","type":"text/plain","tmp_name":"/tmp/phpp7ntltaldsg27sToOG9","error":0,"size":1},"u10":{"name":"u10.txt","full_path":"u10.txt","type":"text/plain","tmp_name":"/tmp/phpbpcfei9r8f8vd8cCab0","error":0,"size":1},"u11":{"name":"u11.txt","full_path":"u11.txt","type":"text/plain","tmp_name":"/tmp/phpl65rlegm5pe5egSZLAn","error":0,"size":1},"u12":{"name":"u12.txt","full_path":"u12.txt","type":"text/plain","tmp_name":"/tmp/php5pnc4mrn4hv65YgCOn5","error":0,"size":1},"u13":{"name":"u13.txt","full_path":"u13.txt","type":"text/plain","tmp_name":"/tmp/php9t20f9u7ckapb24IU2x","error":0,"size":1},"u14":{"name":"u14.txt","full_path":"u14.txt","type":"text/plain","tmp_name":"/tmp/phpdiiie2efvl140OS8ich","error":0,"size":1},"u15":{"name":"u15.txt","full_path":"u15.txt","type":"text/plain","tmp_name":"/tmp/phpm6hbfasgtpeo2F9hBcW","error":0,"size":1},"u16":{"name":"u16.txt","full_path":"u16.txt","type":"text/plain","tmp_name":"/tmp/phpee2mmeq6vtiu3PIrDpt","error":0,"size":1},"u17":{"name":"u17.txt","full_path":"u17.txt","type":"text/plain","tmp_name":"/tmp/phpg6ra2pml4ukg41kNO7M","error":0,"size":1},"u18":{"name":"u18.txt","full_path":"u18.txt","type":"text/plain","tmp_name":"/tmp/phpfflt8bh4oevv4rnHwdp","error":0,"size":1},"u19":{"name":"u19.txt","full_path":"u19.txt","type":"text/plain","tmp_name":"/tmp/phpbko16fri05de5m0cX2r","error":0,"size":1}}`<br>`temporary files` = `{"/tmp/phpqr3fi0i46ci3bzZW6i0":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpm2ebsomlrn1k4rE7hqc":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpc1gaf6dgh20uaK8uatD":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php9u8qjhgff8p39rstwpm":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpsjcng95is4u53PxXBTj":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php53jvt1t4gm4453j4ulV":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php8e8f0j22946caoDuDDJ":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php4msg5fofnk669ekyfAI":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php2qo8kf4rff8rcNpHyJ4":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpp7ntltaldsg27sToOG9":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpbpcfei9r8f8vd8cCab0":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpl65rlegm5pe5egSZLAn":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php5pnc4mrn4hv65YgCOn5":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php9t20f9u7ckapb24IU2x":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpdiiie2efvl140OS8ich":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpm6hbfasgtpeo2F9hBcW":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpee2mmeq6vtiu3PIrDpt":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpg6ra2pml4ukg41kNO7M":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpfflt8bh4oevv4rnHwdp":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpbko16fri05de5m0cX2r":{"exists":true,"is_uploaded_file()":true,"bytes":1}}` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: Maximum number of allowable file uploads has been exceeded in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: Maximum number of allowable file uploads has been exceeded"`<br>`temporary files of the request before` = `{"/tmp/phpufi53c56e3m6beUSchX":"gone"}`<br>`$_POST` = `[]`<br>`$_FILES` = `{"u0":{"name":"u0.txt","full_path":"u0.txt","type":"text/plain","tmp_name":"/tmp/php5dt0r3ckb1e96b7wIJJ","error":0,"size":1},"u1":{"name":"u1.txt","full_path":"u1.txt","type":"text/plain","tmp_name":"/tmp/php75aop8ca960bbS7kUhY","error":0,"size":1},"u2":{"name":"u2.txt","full_path":"u2.txt","type":"text/plain","tmp_name":"/tmp/phpatnc5qbj9vuf3JvV88o","error":0,"size":1},"u3":{"name":"u3.txt","full_path":"u3.txt","type":"text/plain","tmp_name":"/tmp/phpo38ev721149t6lz5RSh","error":0,"size":1},"u4":{"name":"u4.txt","full_path":"u4.txt","type":"text/plain","tmp_name":"/tmp/phpmsms71l9e3mn6iw4mBm","error":0,"size":1},"u5":{"name":"u5.txt","full_path":"u5.txt","type":"text/plain","tmp_name":"/tmp/phpvh417vsuamn9eFznDEA","error":0,"size":1},"u6":{"name":"u6.txt","full_path":"u6.txt","type":"text/plain","tmp_name":"/tmp/phpup8bh25spcrk6f8yjrO","error":0,"size":1},"u7":{"name":"u7.txt","full_path":"u7.txt","type":"text/plain","tmp_name":"/tmp/phpaldk8cm9qsit43mxBhg","error":0,"size":1},"u8":{"name":"u8.txt","full_path":"u8.txt","type":"text/plain","tmp_name":"/tmp/phpg94281u6eees6GD7E0C","error":0,"size":1},"u9":{"name":"u9.txt","full_path":"u9.txt","type":"text/plain","tmp_name":"/tmp/php14qmnhagpjnh5VLqaCj","error":0,"size":1},"u10":{"name":"u10.txt","full_path":"u10.txt","type":"text/plain","tmp_name":"/tmp/phpvvqhek1lrrji2Ib1Ny1","error":0,"size":1},"u11":{"name":"u11.txt","full_path":"u11.txt","type":"text/plain","tmp_name":"/tmp/phpqkthfiqkfio21mhH4lG","error":0,"size":1},"u12":{"name":"u12.txt","full_path":"u12.txt","type":"text/plain","tmp_name":"/tmp/php7q67nr4n55qv2s3OG3f","error":0,"size":1},"u13":{"name":"u13.txt","full_path":"u13.txt","type":"text/plain","tmp_name":"/tmp/phpj0mjjfkaana783yU7do","error":0,"size":1},"u14":{"name":"u14.txt","full_path":"u14.txt","type":"text/plain","tmp_name":"/tmp/phpvbo0q28po0steIul0mP","error":0,"size":1},"u15":{"name":"u15.txt","full_path":"u15.txt","type":"text/plain","tmp_name":"/tmp/php4hhdvmovruj2dgJ5Tx0","error":0,"size":1},"u16":{"name":"u16.txt","full_path":"u16.txt","type":"text/plain","tmp_name":"/tmp/phprl21novk5gsn90IJNTH","error":0,"size":1},"u17":{"name":"u17.txt","full_path":"u17.txt","type":"text/plain","tmp_name":"/tmp/phpksca26216t9tekal2Wj","error":0,"size":1},"u18":{"name":"u18.txt","full_path":"u18.txt","type":"text/plain","tmp_name":"/tmp/phpog3qmtd9nm431ebJmiz","error":0,"size":1},"u19":{"name":"u19.txt","full_path":"u19.txt","type":"text/plain","tmp_name":"/tmp/phpu7t33cv68rnq9Tbs5Ku","error":0,"size":1}}`<br>`temporary files` = `{"/tmp/php5dt0r3ckb1e96b7wIJJ":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php75aop8ca960bbS7kUhY":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpatnc5qbj9vuf3JvV88o":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpo38ev721149t6lz5RSh":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpmsms71l9e3mn6iw4mBm":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpvh417vsuamn9eFznDEA":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpup8bh25spcrk6f8yjrO":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpaldk8cm9qsit43mxBhg":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpg94281u6eees6GD7E0C":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php14qmnhagpjnh5VLqaCj":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpvvqhek1lrrji2Ib1Ny1":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpqkthfiqkfio21mhH4lG":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php7q67nr4n55qv2s3OG3f":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpj0mjjfkaana783yU7do":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpvbo0q28po0steIul0mP":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php4hhdvmovruj2dgJ5Tx0":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phprl21novk5gsn90IJNTH":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpksca26216t9tekal2Wj":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpog3qmtd9nm431ebJmiz":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpu7t33cv68rnq9Tbs5Ku":{"exists":true,"is_uploaded_file()":true,"bytes":1}}` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: Maximum number of allowable file uploads has been exceeded in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: Maximum number of allowable file uploads has been exceeded"`<br>`temporary files of the request before` = `{"/tmp/phpuaam8ge2d30l5HBd7sm":"gone"}`<br>`$_POST` = `[]`<br>`$_FILES` = `{"u0":{"name":"u0.txt","full_path":"u0.txt","type":"text/plain","tmp_name":"/tmp/phpgchbp471ma9u8pzXdpN","error":0,"size":1},"u1":{"name":"u1.txt","full_path":"u1.txt","type":"text/plain","tmp_name":"/tmp/phpnaddc6upgpf59WQ5TVB","error":0,"size":1},"u2":{"name":"u2.txt","full_path":"u2.txt","type":"text/plain","tmp_name":"/tmp/phpbh69m8s28rcmeqQp9zX","error":0,"size":1},"u3":{"name":"u3.txt","full_path":"u3.txt","type":"text/plain","tmp_name":"/tmp/phpfmnifhll20mc3nqZEyM","error":0,"size":1},"u4":{"name":"u4.txt","full_path":"u4.txt","type":"text/plain","tmp_name":"/tmp/phpk0dabagt3afs0xBNzof","error":0,"size":1},"u5":{"name":"u5.txt","full_path":"u5.txt","type":"text/plain","tmp_name":"/tmp/phpudqba4lpo4bl7DBxBOp","error":0,"size":1},"u6":{"name":"u6.txt","full_path":"u6.txt","type":"text/plain","tmp_name":"/tmp/php7ddto4ja2h6ofm124Qq","error":0,"size":1},"u7":{"name":"u7.txt","full_path":"u7.txt","type":"text/plain","tmp_name":"/tmp/phpcq9a7cd7f5341gm8Uf7","error":0,"size":1},"u8":{"name":"u8.txt","full_path":"u8.txt","type":"text/plain","tmp_name":"/tmp/php32vjg65e3ahnbprSMNS","error":0,"size":1},"u9":{"name":"u9.txt","full_path":"u9.txt","type":"text/plain","tmp_name":"/tmp/php3j4rbhjumpc95DyGr9m","error":0,"size":1},"u10":{"name":"u10.txt","full_path":"u10.txt","type":"text/plain","tmp_name":"/tmp/phpnu6sqkqqgb111f6kYPo","error":0,"size":1},"u11":{"name":"u11.txt","full_path":"u11.txt","type":"text/plain","tmp_name":"/tmp/php6dkjbnq9dq69bJnAlEv","error":0,"size":1},"u12":{"name":"u12.txt","full_path":"u12.txt","type":"text/plain","tmp_name":"/tmp/phpb8hknm8ggi13evOgITX","error":0,"size":1},"u13":{"name":"u13.txt","full_path":"u13.txt","type":"text/plain","tmp_name":"/tmp/php34j54mv9i43a4i3Fc7r","error":0,"size":1},"u14":{"name":"u14.txt","full_path":"u14.txt","type":"text/plain","tmp_name":"/tmp/phpia95qel7tdkfbxy3oqh","error":0,"size":1},"u15":{"name":"u15.txt","full_path":"u15.txt","type":"text/plain","tmp_name":"/tmp/phpsf0lbpt622jldyAanhI","error":0,"size":1},"u16":{"name":"u16.txt","full_path":"u16.txt","type":"text/plain","tmp_name":"/tmp/php63kovfbpog868iGRJqH","error":0,"size":1},"u17":{"name":"u17.txt","full_path":"u17.txt","type":"text/plain","tmp_name":"/tmp/phpiuno93pfhfkh9YuEHxt","error":0,"size":1},"u18":{"name":"u18.txt","full_path":"u18.txt","type":"text/plain","tmp_name":"/tmp/php70lnlnmhejabfzFxtqo","error":0,"size":1},"u19":{"name":"u19.txt","full_path":"u19.txt","type":"text/plain","tmp_name":"/tmp/phpke11nm6fsrhc6pHunMl","error":0,"size":1}}`<br>`temporary files` = `{"/tmp/phpgchbp471ma9u8pzXdpN":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpnaddc6upgpf59WQ5TVB":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpbh69m8s28rcmeqQp9zX":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpfmnifhll20mc3nqZEyM":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpk0dabagt3afs0xBNzof":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpudqba4lpo4bl7DBxBOp":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php7ddto4ja2h6ofm124Qq":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpcq9a7cd7f5341gm8Uf7":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php32vjg65e3ahnbprSMNS":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php3j4rbhjumpc95DyGr9m":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpnu6sqkqqgb111f6kYPo":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php6dkjbnq9dq69bJnAlEv":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpb8hknm8ggi13evOgITX":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php34j54mv9i43a4i3Fc7r":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpia95qel7tdkfbxy3oqh":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpsf0lbpt622jldyAanhI":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php63kovfbpog868iGRJqH":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpiuno93pfhfkh9YuEHxt":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php70lnlnmhejabfzFxtqo":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpke11nm6fsrhc6pHunMl":{"exists":true,"is_uploaded_file()":true,"bytes":1}}` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: Maximum number of allowable file uploads has been exceeded in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: Maximum number of allowable file uploads has been exceeded"`<br>`temporary files of the request before` = `{"/tmp/php588t77c5bd3p4i9QCJ1":"gone"}`<br>`$_POST` = `[]`<br>`$_FILES` = `{"u0":{"name":"u0.txt","full_path":"u0.txt","type":"text/plain","tmp_name":"/tmp/phps8k565dpe97ofRArC60","error":0,"size":1},"u1":{"name":"u1.txt","full_path":"u1.txt","type":"text/plain","tmp_name":"/tmp/phptsqnmgm2ur3r4Yxy0U2","error":0,"size":1},"u2":{"name":"u2.txt","full_path":"u2.txt","type":"text/plain","tmp_name":"/tmp/phphou157l9nm4pf51svBH","error":0,"size":1},"u3":{"name":"u3.txt","full_path":"u3.txt","type":"text/plain","tmp_name":"/tmp/phpqpekvd86ghi951PKJsJ","error":0,"size":1},"u4":{"name":"u4.txt","full_path":"u4.txt","type":"text/plain","tmp_name":"/tmp/phpv76esbgkpnf0baDOKN3","error":0,"size":1},"u5":{"name":"u5.txt","full_path":"u5.txt","type":"text/plain","tmp_name":"/tmp/php3frmt23sdcc83PlDqef","error":0,"size":1},"u6":{"name":"u6.txt","full_path":"u6.txt","type":"text/plain","tmp_name":"/tmp/phph93m8hk8glusbnFY8Bs","error":0,"size":1},"u7":{"name":"u7.txt","full_path":"u7.txt","type":"text/plain","tmp_name":"/tmp/phpab3qgq58557c3o2F79V","error":0,"size":1},"u8":{"name":"u8.txt","full_path":"u8.txt","type":"text/plain","tmp_name":"/tmp/php9ijegoua2hfq8WYClWb","error":0,"size":1},"u9":{"name":"u9.txt","full_path":"u9.txt","type":"text/plain","tmp_name":"/tmp/phpvtbl0n50g74hd2n6hPs","error":0,"size":1},"u10":{"name":"u10.txt","full_path":"u10.txt","type":"text/plain","tmp_name":"/tmp/phpl0jli5v3mkv405fWIjw","error":0,"size":1},"u11":{"name":"u11.txt","full_path":"u11.txt","type":"text/plain","tmp_name":"/tmp/php3uvo6a6kehqed3kKoab","error":0,"size":1},"u12":{"name":"u12.txt","full_path":"u12.txt","type":"text/plain","tmp_name":"/tmp/phpf0otm3a41u0qaGbdi37","error":0,"size":1},"u13":{"name":"u13.txt","full_path":"u13.txt","type":"text/plain","tmp_name":"/tmp/php1h4vcot2n68cbo18SpP","error":0,"size":1},"u14":{"name":"u14.txt","full_path":"u14.txt","type":"text/plain","tmp_name":"/tmp/phpo7o9d337hishaYZtTuG","error":0,"size":1},"u15":{"name":"u15.txt","full_path":"u15.txt","type":"text/plain","tmp_name":"/tmp/php17osil52ds8rccwHiqR","error":0,"size":1},"u16":{"name":"u16.txt","full_path":"u16.txt","type":"text/plain","tmp_name":"/tmp/phpgusbcdc3aphbbmJc0N2","error":0,"size":1},"u17":{"name":"u17.txt","full_path":"u17.txt","type":"text/plain","tmp_name":"/tmp/php3dkaoprua3p51ye6Cnu","error":0,"size":1},"u18":{"name":"u18.txt","full_path":"u18.txt","type":"text/plain","tmp_name":"/tmp/phpbinigotmbua9fObjRKB","error":0,"size":1},"u19":{"name":"u19.txt","full_path":"u19.txt","type":"text/plain","tmp_name":"/tmp/phpjklg4s5007gs6uwmXrJ","error":0,"size":1}}`<br>`temporary files` = `{"/tmp/phps8k565dpe97ofRArC60":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phptsqnmgm2ur3r4Yxy0U2":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phphou157l9nm4pf51svBH":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpqpekvd86ghi951PKJsJ":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpv76esbgkpnf0baDOKN3":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php3frmt23sdcc83PlDqef":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phph93m8hk8glusbnFY8Bs":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpab3qgq58557c3o2F79V":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php9ijegoua2hfq8WYClWb":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpvtbl0n50g74hd2n6hPs":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpl0jli5v3mkv405fWIjw":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php3uvo6a6kehqed3kKoab":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpf0otm3a41u0qaGbdi37":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php1h4vcot2n68cbo18SpP":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpo7o9d337hishaYZtTuG":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php17osil52ds8rccwHiqR":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpgusbcdc3aphbbmJc0N2":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php3dkaoprua3p51ye6Cnu":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpbinigotmbua9fObjRKB":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpjklg4s5007gs6uwmXrJ":{"exists":true,"is_uploaded_file()":true,"bytes":1}}` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: Maximum number of allowable file uploads has been exceeded in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: Maximum number of allowable file uploads has been exceeded"`<br>`temporary files of the request before` = `{"/tmp/php34a7jqe1eqkc1c9EV2z":"gone"}`<br>`$_POST` = `[]`<br>`$_FILES` = `{"u0":{"name":"u0.txt","full_path":"u0.txt","type":"text/plain","tmp_name":"/tmp/phppelhmbv6ml7d2kJXeDK","error":0,"size":1},"u1":{"name":"u1.txt","full_path":"u1.txt","type":"text/plain","tmp_name":"/tmp/phpclrtca5jjugu890U1UC","error":0,"size":1},"u2":{"name":"u2.txt","full_path":"u2.txt","type":"text/plain","tmp_name":"/tmp/phpe6a17mpno6ln1Jk3BAZ","error":0,"size":1},"u3":{"name":"u3.txt","full_path":"u3.txt","type":"text/plain","tmp_name":"/tmp/php1rvtvm948cms56MCGeZ","error":0,"size":1},"u4":{"name":"u4.txt","full_path":"u4.txt","type":"text/plain","tmp_name":"/tmp/phpfrjed1h2d1fucWrINWi","error":0,"size":1},"u5":{"name":"u5.txt","full_path":"u5.txt","type":"text/plain","tmp_name":"/tmp/php525cqdkjqjvcdcenu9P","error":0,"size":1},"u6":{"name":"u6.txt","full_path":"u6.txt","type":"text/plain","tmp_name":"/tmp/php9pu2dv05sn95aHGC8L3","error":0,"size":1},"u7":{"name":"u7.txt","full_path":"u7.txt","type":"text/plain","tmp_name":"/tmp/phpaaecv5r1ic705ZDFFOH","error":0,"size":1},"u8":{"name":"u8.txt","full_path":"u8.txt","type":"text/plain","tmp_name":"/tmp/phpfgai66mfc2q66lIxAv7","error":0,"size":1},"u9":{"name":"u9.txt","full_path":"u9.txt","type":"text/plain","tmp_name":"/tmp/phpsov0mafteul46nBfH2d","error":0,"size":1},"u10":{"name":"u10.txt","full_path":"u10.txt","type":"text/plain","tmp_name":"/tmp/php3l7vtij1kh5vc8vNl51","error":0,"size":1},"u11":{"name":"u11.txt","full_path":"u11.txt","type":"text/plain","tmp_name":"/tmp/php4b8b4f7fg22a04Bupl5","error":0,"size":1},"u12":{"name":"u12.txt","full_path":"u12.txt","type":"text/plain","tmp_name":"/tmp/phph4hap6bdu5dh8jnuGdP","error":0,"size":1},"u13":{"name":"u13.txt","full_path":"u13.txt","type":"text/plain","tmp_name":"/tmp/phppdl4ujiege9e9A4sCsr","error":0,"size":1},"u14":{"name":"u14.txt","full_path":"u14.txt","type":"text/plain","tmp_name":"/tmp/phpscdjh8h8ts4e7UfK1KJ","error":0,"size":1},"u15":{"name":"u15.txt","full_path":"u15.txt","type":"text/plain","tmp_name":"/tmp/phph8n2i1qpkn9a42RC4kY","error":0,"size":1},"u16":{"name":"u16.txt","full_path":"u16.txt","type":"text/plain","tmp_name":"/tmp/php2rlcepagvahq3Tp49io","error":0,"size":1},"u17":{"name":"u17.txt","full_path":"u17.txt","type":"text/plain","tmp_name":"/tmp/phpr4h6b8645mhudgP2cca","error":0,"size":1},"u18":{"name":"u18.txt","full_path":"u18.txt","type":"text/plain","tmp_name":"/tmp/phpd47u6gb13unk22K2DS6","error":0,"size":1},"u19":{"name":"u19.txt","full_path":"u19.txt","type":"text/plain","tmp_name":"/tmp/phpsbtl0lhcj6ou3zxl3k9","error":0,"size":1}}`<br>`temporary files` = `{"/tmp/phppelhmbv6ml7d2kJXeDK":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpclrtca5jjugu890U1UC":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpe6a17mpno6ln1Jk3BAZ":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php1rvtvm948cms56MCGeZ":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpfrjed1h2d1fucWrINWi":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php525cqdkjqjvcdcenu9P":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php9pu2dv05sn95aHGC8L3":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpaaecv5r1ic705ZDFFOH":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpfgai66mfc2q66lIxAv7":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpsov0mafteul46nBfH2d":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php3l7vtij1kh5vc8vNl51":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php4b8b4f7fg22a04Bupl5":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phph4hap6bdu5dh8jnuGdP":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phppdl4ujiege9e9A4sCsr":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpscdjh8h8ts4e7UfK1KJ":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phph8n2i1qpkn9a42RC4kY":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php2rlcepagvahq3Tp49io":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpr4h6b8645mhudgP2cca":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpd47u6gb13unk22K2DS6":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpsbtl0lhcj6ou3zxl3k9":{"exists":true,"is_uploaded_file()":true,"bytes":1}}` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: Maximum number of allowable file uploads has been exceeded in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: Maximum number of allowable file uploads has been exceeded"`<br>`temporary files of the request before` = `{"/tmp/phpd6lp554qbmpbeHAt1uY":"gone"}`<br>`$_POST` = `[]`<br>`$_FILES` = `{"u0":{"name":"u0.txt","full_path":"u0.txt","type":"text/plain","tmp_name":"/tmp/phprsgof1t8fqr4azc97ex","error":0,"size":1},"u1":{"name":"u1.txt","full_path":"u1.txt","type":"text/plain","tmp_name":"/tmp/php0qk41c14j52qb2qJG6u","error":0,"size":1},"u2":{"name":"u2.txt","full_path":"u2.txt","type":"text/plain","tmp_name":"/tmp/php5u93unf6a7coawscbvj","error":0,"size":1},"u3":{"name":"u3.txt","full_path":"u3.txt","type":"text/plain","tmp_name":"/tmp/php2fl7pdkro34k2YR6ChL","error":0,"size":1},"u4":{"name":"u4.txt","full_path":"u4.txt","type":"text/plain","tmp_name":"/tmp/phpe145lhqecmvo4FmAy60","error":0,"size":1},"u5":{"name":"u5.txt","full_path":"u5.txt","type":"text/plain","tmp_name":"/tmp/phph2olk86656adf0KVf9y","error":0,"size":1},"u6":{"name":"u6.txt","full_path":"u6.txt","type":"text/plain","tmp_name":"/tmp/phpdvbhsqs131hv29S6eZ8","error":0,"size":1},"u7":{"name":"u7.txt","full_path":"u7.txt","type":"text/plain","tmp_name":"/tmp/php31gipcrcdj547C1ogWl","error":0,"size":1},"u8":{"name":"u8.txt","full_path":"u8.txt","type":"text/plain","tmp_name":"/tmp/php5dv4ihui6etg1pMIEW6","error":0,"size":1},"u9":{"name":"u9.txt","full_path":"u9.txt","type":"text/plain","tmp_name":"/tmp/phpbtie0mqt9l31b72hSzQ","error":0,"size":1},"u10":{"name":"u10.txt","full_path":"u10.txt","type":"text/plain","tmp_name":"/tmp/phpcbnpmd64ec6r82pc1gd","error":0,"size":1},"u11":{"name":"u11.txt","full_path":"u11.txt","type":"text/plain","tmp_name":"/tmp/phpk80u51v36ib523mDYlz","error":0,"size":1},"u12":{"name":"u12.txt","full_path":"u12.txt","type":"text/plain","tmp_name":"/tmp/phpq5bvanufoae5c8uF2bs","error":0,"size":1},"u13":{"name":"u13.txt","full_path":"u13.txt","type":"text/plain","tmp_name":"/tmp/phpub4cd4bvt1j19Ee22de","error":0,"size":1},"u14":{"name":"u14.txt","full_path":"u14.txt","type":"text/plain","tmp_name":"/tmp/phpqfm6jgehr29qcWMjkNK","error":0,"size":1},"u15":{"name":"u15.txt","full_path":"u15.txt","type":"text/plain","tmp_name":"/tmp/phpbnkndj3o84kfcwBSTem","error":0,"size":1},"u16":{"name":"u16.txt","full_path":"u16.txt","type":"text/plain","tmp_name":"/tmp/phpl52gtqg55spr6pVl8IF","error":0,"size":1},"u17":{"name":"u17.txt","full_path":"u17.txt","type":"text/plain","tmp_name":"/tmp/phpuen1olgh2rkhbwKkrUZ","error":0,"size":1},"u18":{"name":"u18.txt","full_path":"u18.txt","type":"text/plain","tmp_name":"/tmp/phps3vbus4pvfje5fdSOqT","error":0,"size":1},"u19":{"name":"u19.txt","full_path":"u19.txt","type":"text/plain","tmp_name":"/tmp/phpd27m5t3e6lecexEfhNr","error":0,"size":1}}`<br>`temporary files` = `{"/tmp/phprsgof1t8fqr4azc97ex":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php0qk41c14j52qb2qJG6u":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php5u93unf6a7coawscbvj":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php2fl7pdkro34k2YR6ChL":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpe145lhqecmvo4FmAy60":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phph2olk86656adf0KVf9y":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpdvbhsqs131hv29S6eZ8":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php31gipcrcdj547C1ogWl":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php5dv4ihui6etg1pMIEW6":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpbtie0mqt9l31b72hSzQ":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpcbnpmd64ec6r82pc1gd":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpk80u51v36ib523mDYlz":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpq5bvanufoae5c8uF2bs":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpub4cd4bvt1j19Ee22de":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpqfm6jgehr29qcWMjkNK":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpbnkndj3o84kfcwBSTem":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpl52gtqg55spr6pVl8IF":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpuen1olgh2rkhbwKkrUZ":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phps3vbus4pvfje5fdSOqT":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpd27m5t3e6lecexEfhNr":{"exists":true,"is_uploaded_file()":true,"bytes":1}}` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK`, with `Warning: frankenphp_handle_request(): Maximum number of allowable file uploads has been exceeded in /app/servers/frankenphp-worker/worker.php on line 24` before the report | yes | `error_get_last() at the start` = `"frankenphp_handle_request(): Maximum number of allowable file uploads has been exceeded"`<br>`temporary files of the request before` = `{"/tmp/phpkuurblv2s0a01aazOAo":"gone"}`<br>`$_POST` = `[]`<br>`$_FILES` = `{"u0":{"name":"u0.txt","full_path":"u0.txt","type":"text/plain","tmp_name":"/tmp/phpsd1adg36g4i216ZNPd9","error":0,"size":1},"u1":{"name":"u1.txt","full_path":"u1.txt","type":"text/plain","tmp_name":"/tmp/phpeeu37kf2sjhf91tO2WZ","error":0,"size":1},"u2":{"name":"u2.txt","full_path":"u2.txt","type":"text/plain","tmp_name":"/tmp/php1o0ontgg4petcRSpdP0","error":0,"size":1},"u3":{"name":"u3.txt","full_path":"u3.txt","type":"text/plain","tmp_name":"/tmp/phpj6hgn1o7olef9xdI1Ax","error":0,"size":1},"u4":{"name":"u4.txt","full_path":"u4.txt","type":"text/plain","tmp_name":"/tmp/php4u3pmemgi7d43azuA5B","error":0,"size":1},"u5":{"name":"u5.txt","full_path":"u5.txt","type":"text/plain","tmp_name":"/tmp/phpt31tusoeka561PZ7DVE","error":0,"size":1},"u6":{"name":"u6.txt","full_path":"u6.txt","type":"text/plain","tmp_name":"/tmp/php0icbsbemfup44bP0qzl","error":0,"size":1},"u7":{"name":"u7.txt","full_path":"u7.txt","type":"text/plain","tmp_name":"/tmp/php9j8m4mtt144s99x2RRu","error":0,"size":1},"u8":{"name":"u8.txt","full_path":"u8.txt","type":"text/plain","tmp_name":"/tmp/phpqu449iupv4082ISKutb","error":0,"size":1},"u9":{"name":"u9.txt","full_path":"u9.txt","type":"text/plain","tmp_name":"/tmp/phpr54sb6u4ht1bdwIUEF9","error":0,"size":1},"u10":{"name":"u10.txt","full_path":"u10.txt","type":"text/plain","tmp_name":"/tmp/php1g5avftndml66Rh9Uih","error":0,"size":1},"u11":{"name":"u11.txt","full_path":"u11.txt","type":"text/plain","tmp_name":"/tmp/php7vc6pvjo2vfh3zzBSzq","error":0,"size":1},"u12":{"name":"u12.txt","full_path":"u12.txt","type":"text/plain","tmp_name":"/tmp/php86fv63mnmn2p1P9Dq00","error":0,"size":1},"u13":{"name":"u13.txt","full_path":"u13.txt","type":"text/plain","tmp_name":"/tmp/phpv4cl9jhm4s3u3dVCew2","error":0,"size":1},"u14":{"name":"u14.txt","full_path":"u14.txt","type":"text/plain","tmp_name":"/tmp/phpdgtfmtees1bu2ZajXRT","error":0,"size":1},"u15":{"name":"u15.txt","full_path":"u15.txt","type":"text/plain","tmp_name":"/tmp/phpacoaf6bvh1jiasODtZ9","error":0,"size":1},"u16":{"name":"u16.txt","full_path":"u16.txt","type":"text/plain","tmp_name":"/tmp/phpb0c8h0fq2e1921IVbFC","error":0,"size":1},"u17":{"name":"u17.txt","full_path":"u17.txt","type":"text/plain","tmp_name":"/tmp/php6g7fps990s24fDFEwxk","error":0,"size":1},"u18":{"name":"u18.txt","full_path":"u18.txt","type":"text/plain","tmp_name":"/tmp/php9apls1qgn8lsabOQu8N","error":0,"size":1},"u19":{"name":"u19.txt","full_path":"u19.txt","type":"text/plain","tmp_name":"/tmp/phpc0h3ko6qfildbnPbMWQ","error":0,"size":1}}`<br>`temporary files` = `{"/tmp/phpsd1adg36g4i216ZNPd9":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpeeu37kf2sjhf91tO2WZ":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php1o0ontgg4petcRSpdP0":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpj6hgn1o7olef9xdI1Ax":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php4u3pmemgi7d43azuA5B":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpt31tusoeka561PZ7DVE":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php0icbsbemfup44bP0qzl":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php9j8m4mtt144s99x2RRu":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpqu449iupv4082ISKutb":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpr54sb6u4ht1bdwIUEF9":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php1g5avftndml66Rh9Uih":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php7vc6pvjo2vfh3zzBSzq":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php86fv63mnmn2p1P9Dq00":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpv4cl9jhm4s3u3dVCew2":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpdgtfmtees1bu2ZajXRT":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpacoaf6bvh1jiasODtZ9":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpb0c8h0fq2e1921IVbFC":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php6g7fps990s24fDFEwxk":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php9apls1qgn8lsabOQu8N":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpc0h3ko6qfildbnPbMWQ":{"exists":true,"is_uploaded_file()":true,"bytes":1}}` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK`, with `Warning: frankenphp_handle_request(): Maximum number of allowable file uploads has been exceeded in /app/servers/frankenphp-worker/worker.php on line 24` before the report | yes | `error_get_last() at the start` = `"frankenphp_handle_request(): Maximum number of allowable file uploads has been exceeded"`<br>`temporary files of the request before` = `{"/tmp/phpfu46e9bt9p9n5uUEvyI":"gone"}`<br>`$_POST` = `[]`<br>`$_FILES` = `{"u0":{"name":"u0.txt","full_path":"u0.txt","type":"text/plain","tmp_name":"/tmp/phpigvf1285aiofaTETPd4","error":0,"size":1},"u1":{"name":"u1.txt","full_path":"u1.txt","type":"text/plain","tmp_name":"/tmp/phpng858blgtkrn0dATXJV","error":0,"size":1},"u2":{"name":"u2.txt","full_path":"u2.txt","type":"text/plain","tmp_name":"/tmp/phpl1cfno10g9tm3PYZ6WD","error":0,"size":1},"u3":{"name":"u3.txt","full_path":"u3.txt","type":"text/plain","tmp_name":"/tmp/phpogl5fv21qqgt3Yoh22j","error":0,"size":1},"u4":{"name":"u4.txt","full_path":"u4.txt","type":"text/plain","tmp_name":"/tmp/php54jbd0ku446fbae4G6g","error":0,"size":1},"u5":{"name":"u5.txt","full_path":"u5.txt","type":"text/plain","tmp_name":"/tmp/php37h8b75kmmjg1kYEBAu","error":0,"size":1},"u6":{"name":"u6.txt","full_path":"u6.txt","type":"text/plain","tmp_name":"/tmp/phpc6ba8ploh4ml8MMGi25","error":0,"size":1},"u7":{"name":"u7.txt","full_path":"u7.txt","type":"text/plain","tmp_name":"/tmp/php49vonbs12eec3r71hne","error":0,"size":1},"u8":{"name":"u8.txt","full_path":"u8.txt","type":"text/plain","tmp_name":"/tmp/php2cfk34j4kdgl4wyArLm","error":0,"size":1},"u9":{"name":"u9.txt","full_path":"u9.txt","type":"text/plain","tmp_name":"/tmp/phphana2p30v4vsdmpxAeA","error":0,"size":1},"u10":{"name":"u10.txt","full_path":"u10.txt","type":"text/plain","tmp_name":"/tmp/php9ui1a5fk2p1mddJeISq","error":0,"size":1},"u11":{"name":"u11.txt","full_path":"u11.txt","type":"text/plain","tmp_name":"/tmp/phpuff05rsmcdt35jl9XsC","error":0,"size":1},"u12":{"name":"u12.txt","full_path":"u12.txt","type":"text/plain","tmp_name":"/tmp/php0q0sf5hd13r13U0A4jN","error":0,"size":1},"u13":{"name":"u13.txt","full_path":"u13.txt","type":"text/plain","tmp_name":"/tmp/phpqbgduccjvbr14iO3Zy6","error":0,"size":1},"u14":{"name":"u14.txt","full_path":"u14.txt","type":"text/plain","tmp_name":"/tmp/phpnaakompgo4uvdQodBsE","error":0,"size":1},"u15":{"name":"u15.txt","full_path":"u15.txt","type":"text/plain","tmp_name":"/tmp/php8hepr946en1d7vGsv4y","error":0,"size":1},"u16":{"name":"u16.txt","full_path":"u16.txt","type":"text/plain","tmp_name":"/tmp/phpgbod87e8o6t84lmFGyE","error":0,"size":1},"u17":{"name":"u17.txt","full_path":"u17.txt","type":"text/plain","tmp_name":"/tmp/phpsne9fm2c93lm0miuEUa","error":0,"size":1},"u18":{"name":"u18.txt","full_path":"u18.txt","type":"text/plain","tmp_name":"/tmp/php6t91k1jsgjcqcOSfddA","error":0,"size":1},"u19":{"name":"u19.txt","full_path":"u19.txt","type":"text/plain","tmp_name":"/tmp/php1i784b4u8ppu4ZB82dl","error":0,"size":1}}`<br>`temporary files` = `{"/tmp/phpigvf1285aiofaTETPd4":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpng858blgtkrn0dATXJV":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpl1cfno10g9tm3PYZ6WD":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpogl5fv21qqgt3Yoh22j":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php54jbd0ku446fbae4G6g":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php37h8b75kmmjg1kYEBAu":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpc6ba8ploh4ml8MMGi25":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php49vonbs12eec3r71hne":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php2cfk34j4kdgl4wyArLm":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phphana2p30v4vsdmpxAeA":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php9ui1a5fk2p1mddJeISq":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpuff05rsmcdt35jl9XsC":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php0q0sf5hd13r13U0A4jN":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpqbgduccjvbr14iO3Zy6":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpnaakompgo4uvdQodBsE":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php8hepr946en1d7vGsv4y":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpgbod87e8o6t84lmFGyE":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpsne9fm2c93lm0miuEUa":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php6t91k1jsgjcqcOSfddA":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php1i784b4u8ppu4ZB82dl":{"exists":true,"is_uploaded_file()":true,"bytes":1}}` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: Maximum number of allowable file uploads has been exceeded in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: Maximum number of allowable file uploads has been exceeded"`<br>`temporary files of the request before` = `{"/tmp/phpij6c8nllqh9j9Gg3Dtr":"gone"}`<br>`$_POST` = `[]`<br>`$_FILES` = `{"u0":{"name":"u0.txt","full_path":"u0.txt","type":"text/plain","tmp_name":"/tmp/phpc5fj90n26ri08K3mg29","error":0,"size":1},"u1":{"name":"u1.txt","full_path":"u1.txt","type":"text/plain","tmp_name":"/tmp/phpd1ibvj6kk83e9COppFQ","error":0,"size":1},"u2":{"name":"u2.txt","full_path":"u2.txt","type":"text/plain","tmp_name":"/tmp/phpotg1tsunsog39aktjJK","error":0,"size":1},"u3":{"name":"u3.txt","full_path":"u3.txt","type":"text/plain","tmp_name":"/tmp/phpun3h2ppbqqqlewU7rj0","error":0,"size":1},"u4":{"name":"u4.txt","full_path":"u4.txt","type":"text/plain","tmp_name":"/tmp/phphs0st9r56ju68VYXta0","error":0,"size":1},"u5":{"name":"u5.txt","full_path":"u5.txt","type":"text/plain","tmp_name":"/tmp/php921f0mvisetp0pPa1kH","error":0,"size":1},"u6":{"name":"u6.txt","full_path":"u6.txt","type":"text/plain","tmp_name":"/tmp/php142k11dho04vfFBeyTp","error":0,"size":1},"u7":{"name":"u7.txt","full_path":"u7.txt","type":"text/plain","tmp_name":"/tmp/phpgffmc4f90tb71Kkb0KL","error":0,"size":1},"u8":{"name":"u8.txt","full_path":"u8.txt","type":"text/plain","tmp_name":"/tmp/php2s1clo48ll5vdXG7VDh","error":0,"size":1},"u9":{"name":"u9.txt","full_path":"u9.txt","type":"text/plain","tmp_name":"/tmp/phpu73m6c3408p896ysyf5","error":0,"size":1},"u10":{"name":"u10.txt","full_path":"u10.txt","type":"text/plain","tmp_name":"/tmp/php1fns50s523g19kjJONQ","error":0,"size":1},"u11":{"name":"u11.txt","full_path":"u11.txt","type":"text/plain","tmp_name":"/tmp/php669jnsbub3d77uFNijT","error":0,"size":1},"u12":{"name":"u12.txt","full_path":"u12.txt","type":"text/plain","tmp_name":"/tmp/phpp2iok6k8s10u6BJUVI6","error":0,"size":1},"u13":{"name":"u13.txt","full_path":"u13.txt","type":"text/plain","tmp_name":"/tmp/phpo1tse842m81t8Zhxqfz","error":0,"size":1},"u14":{"name":"u14.txt","full_path":"u14.txt","type":"text/plain","tmp_name":"/tmp/phpk7d11cb27o8gdXoyxSC","error":0,"size":1},"u15":{"name":"u15.txt","full_path":"u15.txt","type":"text/plain","tmp_name":"/tmp/php9pilf0hh488k2MrKtiV","error":0,"size":1},"u16":{"name":"u16.txt","full_path":"u16.txt","type":"text/plain","tmp_name":"/tmp/php5de7sh0rcfm44K8yvlE","error":0,"size":1},"u17":{"name":"u17.txt","full_path":"u17.txt","type":"text/plain","tmp_name":"/tmp/phpjsh0s7mcjduk1osF943","error":0,"size":1},"u18":{"name":"u18.txt","full_path":"u18.txt","type":"text/plain","tmp_name":"/tmp/php5m2v6nqgvotueQBlWXc","error":0,"size":1},"u19":{"name":"u19.txt","full_path":"u19.txt","type":"text/plain","tmp_name":"/tmp/phpf0d46tkfdtg0ckX9pxG","error":0,"size":1}}`<br>`temporary files` = `{"/tmp/phpc5fj90n26ri08K3mg29":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpd1ibvj6kk83e9COppFQ":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpotg1tsunsog39aktjJK":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpun3h2ppbqqqlewU7rj0":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phphs0st9r56ju68VYXta0":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php921f0mvisetp0pPa1kH":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php142k11dho04vfFBeyTp":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpgffmc4f90tb71Kkb0KL":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php2s1clo48ll5vdXG7VDh":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpu73m6c3408p896ysyf5":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php1fns50s523g19kjJONQ":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php669jnsbub3d77uFNijT":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpp2iok6k8s10u6BJUVI6":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpo1tse842m81t8Zhxqfz":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpk7d11cb27o8gdXoyxSC":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php9pilf0hh488k2MrKtiV":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php5de7sh0rcfm44K8yvlE":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpjsh0s7mcjduk1osF943":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php5m2v6nqgvotueQBlWXc":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpf0d46tkfdtg0ckX9pxG":{"exists":true,"is_uploaded_file()":true,"bytes":1}}` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: Maximum number of allowable file uploads has been exceeded in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: Maximum number of allowable file uploads has been exceeded"`<br>`temporary files of the request before` = `{"/tmp/php8f38qakagu54f38OJic":"gone"}`<br>`$_POST` = `[]`<br>`$_FILES` = `{"u0":{"name":"u0.txt","full_path":"u0.txt","type":"text/plain","tmp_name":"/tmp/php83f8e911u2vkfKHfzk7","error":0,"size":1},"u1":{"name":"u1.txt","full_path":"u1.txt","type":"text/plain","tmp_name":"/tmp/phprj1tvm52s7qv9gXISv1","error":0,"size":1},"u2":{"name":"u2.txt","full_path":"u2.txt","type":"text/plain","tmp_name":"/tmp/phpk6rcth9jufuobPH4QzQ","error":0,"size":1},"u3":{"name":"u3.txt","full_path":"u3.txt","type":"text/plain","tmp_name":"/tmp/php1ifmg4m805encIH9y5W","error":0,"size":1},"u4":{"name":"u4.txt","full_path":"u4.txt","type":"text/plain","tmp_name":"/tmp/phpm911n0r7ndedbDnCeRF","error":0,"size":1},"u5":{"name":"u5.txt","full_path":"u5.txt","type":"text/plain","tmp_name":"/tmp/php14ovvo9h0c5vdNa8H2I","error":0,"size":1},"u6":{"name":"u6.txt","full_path":"u6.txt","type":"text/plain","tmp_name":"/tmp/phpsqs7feh5ltatdAYW78e","error":0,"size":1},"u7":{"name":"u7.txt","full_path":"u7.txt","type":"text/plain","tmp_name":"/tmp/php11bqd6kcap9jdBlgEtY","error":0,"size":1},"u8":{"name":"u8.txt","full_path":"u8.txt","type":"text/plain","tmp_name":"/tmp/phpvb3b5lo52p7d76xfZNR","error":0,"size":1},"u9":{"name":"u9.txt","full_path":"u9.txt","type":"text/plain","tmp_name":"/tmp/php101m99c4781jd1O3APg","error":0,"size":1},"u10":{"name":"u10.txt","full_path":"u10.txt","type":"text/plain","tmp_name":"/tmp/php674kng5rvbdi8iaAIU0","error":0,"size":1},"u11":{"name":"u11.txt","full_path":"u11.txt","type":"text/plain","tmp_name":"/tmp/php2f9lkodmjpd8558m6wF","error":0,"size":1},"u12":{"name":"u12.txt","full_path":"u12.txt","type":"text/plain","tmp_name":"/tmp/phpk0fvkvn3imlc2mfWrlb","error":0,"size":1},"u13":{"name":"u13.txt","full_path":"u13.txt","type":"text/plain","tmp_name":"/tmp/phpa1d88f28491tc0kleOk","error":0,"size":1},"u14":{"name":"u14.txt","full_path":"u14.txt","type":"text/plain","tmp_name":"/tmp/phprmnnq6q0oo65eOFKbw6","error":0,"size":1},"u15":{"name":"u15.txt","full_path":"u15.txt","type":"text/plain","tmp_name":"/tmp/phpb388iipdbqai5HU7u9g","error":0,"size":1},"u16":{"name":"u16.txt","full_path":"u16.txt","type":"text/plain","tmp_name":"/tmp/php60qcotfrgh536DX8kTm","error":0,"size":1},"u17":{"name":"u17.txt","full_path":"u17.txt","type":"text/plain","tmp_name":"/tmp/phph87ob5gogucr4OodXvK","error":0,"size":1},"u18":{"name":"u18.txt","full_path":"u18.txt","type":"text/plain","tmp_name":"/tmp/phpo4348iharahh9vQQisD","error":0,"size":1},"u19":{"name":"u19.txt","full_path":"u19.txt","type":"text/plain","tmp_name":"/tmp/php950hcci1scs942MhEoe","error":0,"size":1}}`<br>`temporary files` = `{"/tmp/php83f8e911u2vkfKHfzk7":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phprj1tvm52s7qv9gXISv1":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpk6rcth9jufuobPH4QzQ":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php1ifmg4m805encIH9y5W":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpm911n0r7ndedbDnCeRF":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php14ovvo9h0c5vdNa8H2I":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpsqs7feh5ltatdAYW78e":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php11bqd6kcap9jdBlgEtY":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpvb3b5lo52p7d76xfZNR":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php101m99c4781jd1O3APg":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php674kng5rvbdi8iaAIU0":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php2f9lkodmjpd8558m6wF":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpk0fvkvn3imlc2mfWrlb":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpa1d88f28491tc0kleOk":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phprmnnq6q0oo65eOFKbw6":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpb388iipdbqai5HU7u9g":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php60qcotfrgh536DX8kTm":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phph87ob5gogucr4OodXvK":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpo4348iharahh9vQQisD":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php950hcci1scs942MhEoe":{"exists":true,"is_uploaded_file()":true,"bytes":1}}` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: Maximum number of allowable file uploads has been exceeded in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: Maximum number of allowable file uploads has been exceeded"`<br>`temporary files of the request before` = `{"/tmp/php3q0eod5sr51t0Xf4yVZ":"gone"}`<br>`$_POST` = `[]`<br>`$_FILES` = `{"u0":{"name":"u0.txt","full_path":"u0.txt","type":"text/plain","tmp_name":"/tmp/phpehbu3btiv1rv2c7nJEy","error":0,"size":1},"u1":{"name":"u1.txt","full_path":"u1.txt","type":"text/plain","tmp_name":"/tmp/phpe0nuus6f94tnaoZ4YlH","error":0,"size":1},"u2":{"name":"u2.txt","full_path":"u2.txt","type":"text/plain","tmp_name":"/tmp/phpn020jt0tdhl6dPwRwEE","error":0,"size":1},"u3":{"name":"u3.txt","full_path":"u3.txt","type":"text/plain","tmp_name":"/tmp/phpul4kffrcfurr2FWgfet","error":0,"size":1},"u4":{"name":"u4.txt","full_path":"u4.txt","type":"text/plain","tmp_name":"/tmp/phpk24cc35nt1t8az71wBR","error":0,"size":1},"u5":{"name":"u5.txt","full_path":"u5.txt","type":"text/plain","tmp_name":"/tmp/phpnlv5ir6o5pd016eJxLJ","error":0,"size":1},"u6":{"name":"u6.txt","full_path":"u6.txt","type":"text/plain","tmp_name":"/tmp/php202577qn47am6WotqxO","error":0,"size":1},"u7":{"name":"u7.txt","full_path":"u7.txt","type":"text/plain","tmp_name":"/tmp/php1qku043p38831euN2TT","error":0,"size":1},"u8":{"name":"u8.txt","full_path":"u8.txt","type":"text/plain","tmp_name":"/tmp/phponqs36da5e8qaWBxBNh","error":0,"size":1},"u9":{"name":"u9.txt","full_path":"u9.txt","type":"text/plain","tmp_name":"/tmp/phpa8u2ao5va7i37OnNSrw","error":0,"size":1},"u10":{"name":"u10.txt","full_path":"u10.txt","type":"text/plain","tmp_name":"/tmp/php33ob5nim9hc6fKb0SQa","error":0,"size":1},"u11":{"name":"u11.txt","full_path":"u11.txt","type":"text/plain","tmp_name":"/tmp/phpbmdcni4nov8s987iPWN","error":0,"size":1},"u12":{"name":"u12.txt","full_path":"u12.txt","type":"text/plain","tmp_name":"/tmp/phpps14ptlsu5ej1cqfhRp","error":0,"size":1},"u13":{"name":"u13.txt","full_path":"u13.txt","type":"text/plain","tmp_name":"/tmp/php4gq6psv3c45me5qxUio","error":0,"size":1},"u14":{"name":"u14.txt","full_path":"u14.txt","type":"text/plain","tmp_name":"/tmp/phpegsiftobd3v98nNJuge","error":0,"size":1},"u15":{"name":"u15.txt","full_path":"u15.txt","type":"text/plain","tmp_name":"/tmp/phputulgbumk3jg4ua8AUk","error":0,"size":1},"u16":{"name":"u16.txt","full_path":"u16.txt","type":"text/plain","tmp_name":"/tmp/phpbt90hjjp46r17kbnjX0","error":0,"size":1},"u17":{"name":"u17.txt","full_path":"u17.txt","type":"text/plain","tmp_name":"/tmp/phpo0k6uaqj5f8lap8CPIO","error":0,"size":1},"u18":{"name":"u18.txt","full_path":"u18.txt","type":"text/plain","tmp_name":"/tmp/phpni88ih0748hmaU2WBoo","error":0,"size":1},"u19":{"name":"u19.txt","full_path":"u19.txt","type":"text/plain","tmp_name":"/tmp/phpuimgbe930goh3rKEHAN","error":0,"size":1}}`<br>`temporary files` = `{"/tmp/phpehbu3btiv1rv2c7nJEy":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpe0nuus6f94tnaoZ4YlH":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpn020jt0tdhl6dPwRwEE":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpul4kffrcfurr2FWgfet":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpk24cc35nt1t8az71wBR":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpnlv5ir6o5pd016eJxLJ":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php202577qn47am6WotqxO":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php1qku043p38831euN2TT":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phponqs36da5e8qaWBxBNh":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpa8u2ao5va7i37OnNSrw":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php33ob5nim9hc6fKb0SQa":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpbmdcni4nov8s987iPWN":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpps14ptlsu5ej1cqfhRp":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php4gq6psv3c45me5qxUio":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpegsiftobd3v98nNJuge":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phputulgbumk3jg4ua8AUk":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpbt90hjjp46r17kbnjX0":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpo0k6uaqj5f8lap8CPIO":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpni88ih0748hmaU2WBoo":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpuimgbe930goh3rKEHAN":{"exists":true,"is_uploaded_file()":true,"bytes":1}}` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: Maximum number of allowable file uploads has been exceeded in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: Maximum number of allowable file uploads has been exceeded"`<br>`temporary files of the request before` = `{"/tmp/phpn0thtlusa5it2QBGGBT":"gone"}`<br>`$_POST` = `[]`<br>`$_FILES` = `{"u0":{"name":"u0.txt","full_path":"u0.txt","type":"text/plain","tmp_name":"/tmp/phpmvjg0gs0e6a0e4egJjO","error":0,"size":1},"u1":{"name":"u1.txt","full_path":"u1.txt","type":"text/plain","tmp_name":"/tmp/phpn9rhe5dc5hha4JiMzPT","error":0,"size":1},"u2":{"name":"u2.txt","full_path":"u2.txt","type":"text/plain","tmp_name":"/tmp/phpk5taa46qbaiqddboqLk","error":0,"size":1},"u3":{"name":"u3.txt","full_path":"u3.txt","type":"text/plain","tmp_name":"/tmp/phpbm6c3aa29p8fcbMFMxo","error":0,"size":1},"u4":{"name":"u4.txt","full_path":"u4.txt","type":"text/plain","tmp_name":"/tmp/phper387cot3gnm97o0R6m","error":0,"size":1},"u5":{"name":"u5.txt","full_path":"u5.txt","type":"text/plain","tmp_name":"/tmp/php9pq9l0l9bdljbuH1EaE","error":0,"size":1},"u6":{"name":"u6.txt","full_path":"u6.txt","type":"text/plain","tmp_name":"/tmp/phpn4hieqoeahgh4CtmDGC","error":0,"size":1},"u7":{"name":"u7.txt","full_path":"u7.txt","type":"text/plain","tmp_name":"/tmp/php744k3rd0dser7vWqRXk","error":0,"size":1},"u8":{"name":"u8.txt","full_path":"u8.txt","type":"text/plain","tmp_name":"/tmp/phptd670rf1gqke4jDXZ4d","error":0,"size":1},"u9":{"name":"u9.txt","full_path":"u9.txt","type":"text/plain","tmp_name":"/tmp/phpo7n5g77d2c7a5isWRm9","error":0,"size":1},"u10":{"name":"u10.txt","full_path":"u10.txt","type":"text/plain","tmp_name":"/tmp/php1ob7kd6eequofppAx3h","error":0,"size":1},"u11":{"name":"u11.txt","full_path":"u11.txt","type":"text/plain","tmp_name":"/tmp/phpcsuag8c15mhs0MFI19i","error":0,"size":1},"u12":{"name":"u12.txt","full_path":"u12.txt","type":"text/plain","tmp_name":"/tmp/phpvif95ma5e1v67sDHOCV","error":0,"size":1},"u13":{"name":"u13.txt","full_path":"u13.txt","type":"text/plain","tmp_name":"/tmp/phpt54tj140pf1hcXfvHHs","error":0,"size":1},"u14":{"name":"u14.txt","full_path":"u14.txt","type":"text/plain","tmp_name":"/tmp/php9eo3hbvoji9s3OE3swC","error":0,"size":1},"u15":{"name":"u15.txt","full_path":"u15.txt","type":"text/plain","tmp_name":"/tmp/php4395dd64id036ZRLSkg","error":0,"size":1},"u16":{"name":"u16.txt","full_path":"u16.txt","type":"text/plain","tmp_name":"/tmp/phprrdqb0hphdsb8SKn2q8","error":0,"size":1},"u17":{"name":"u17.txt","full_path":"u17.txt","type":"text/plain","tmp_name":"/tmp/php0uei5d011crq7GHgQna","error":0,"size":1},"u18":{"name":"u18.txt","full_path":"u18.txt","type":"text/plain","tmp_name":"/tmp/php77huqmkun29p3fldhxt","error":0,"size":1},"u19":{"name":"u19.txt","full_path":"u19.txt","type":"text/plain","tmp_name":"/tmp/php1fnosh7oovsgcBnsjjD","error":0,"size":1}}`<br>`temporary files` = `{"/tmp/phpmvjg0gs0e6a0e4egJjO":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpn9rhe5dc5hha4JiMzPT":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpk5taa46qbaiqddboqLk":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpbm6c3aa29p8fcbMFMxo":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phper387cot3gnm97o0R6m":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php9pq9l0l9bdljbuH1EaE":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpn4hieqoeahgh4CtmDGC":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php744k3rd0dser7vWqRXk":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phptd670rf1gqke4jDXZ4d":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpo7n5g77d2c7a5isWRm9":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php1ob7kd6eequofppAx3h":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpcsuag8c15mhs0MFI19i":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpvif95ma5e1v67sDHOCV":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phpt54tj140pf1hcXfvHHs":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php9eo3hbvoji9s3OE3swC":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php4395dd64id036ZRLSkg":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/phprrdqb0hphdsb8SKn2q8":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php0uei5d011crq7GHgQna":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php77huqmkun29p3fldhxt":{"exists":true,"is_uploaded_file()":true,"bytes":1},"/tmp/php1fnosh7oovsgcBnsjjD":{"exists":true,"is_uploaded_file()":true,"bytes":1}}` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"u0\":{\"name\":\"u0.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload2884206723\"},\"u1\":{\"name\":\"u1.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload1769007712\"},\"u10\":{\"name\":\"u10.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload3790358791\"},\"u11\":{\"name\":\"u11.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload543809487\"},\"u12\":{\"name\":\"u12.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload1036620884\"},\"u13\":{\"name\":\"u13.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload3001010825\"},\"u14\":{\"name\":\"u14.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload690366105\"},\"u15\":{\"name\":\"u15.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload4115870697\"},\"u16\":{\"name\":\"u16.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload1394226793\"},\"u17\":{\"name\":\"u17.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload1416669517\"},\"u18\":{\"name\":\"u18.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload2393098571\"},\"u19\":{\"name\":\"u19.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload210059415\"},\"u2\":{\"name\":\"u2.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload2256523251\"},\"u20\":{\"name\":\"u20.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload1376864706\"},\"u21\":{\"name\":\"u21.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload1553047981\"},\"u3\":{\"name\":\"u3.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload3900133003\"},\"u4\":{\"name\":\"u4.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload4114947177\"},\"u5\":{\"name\":\"u5.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload941256151\"},\"u6\":{\"name\":\"u6.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload3077367283\"},\"u7\":{\"name\":\"u7.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload3239070157\"},\"u8\":{\"name\":\"u8.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload742904782\"},\"u9\":{\"name\":\"u9.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload3995637275\"}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload3426692339":"gone"}`<br>`payload body` = `""`<br>`temporary files` = `{"/tmp/upload2884206723":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload1769007712":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload3790358791":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload543809487":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload1036620884":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload3001010825":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload690366105":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload4115870697":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload1394226793":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload1416669517":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload2393098571":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload210059415":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload2256523251":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload1376864706":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload1553047981":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload3900133003":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload4114947177":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload941256151":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload3077367283":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload3239070157":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload742904782":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload3995637275":{"exists":true,"is_uploaded_file()":false,"bytes":1}}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"u0\":{\"name\":\"u0.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload409688123\"},\"u1\":{\"name\":\"u1.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload2344927085\"},\"u10\":{\"name\":\"u10.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload4092206396\"},\"u11\":{\"name\":\"u11.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload1407396718\"},\"u12\":{\"name\":\"u12.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload2411010853\"},\"u13\":{\"name\":\"u13.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload1389292275\"},\"u14\":{\"name\":\"u14.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload2592433438\"},\"u15\":{\"name\":\"u15.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload213250305\"},\"u16\":{\"name\":\"u16.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload3478034618\"},\"u17\":{\"name\":\"u17.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload2669186647\"},\"u18\":{\"name\":\"u18.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload2356905654\"},\"u19\":{\"name\":\"u19.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload3155270164\"},\"u2\":{\"name\":\"u2.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload2358385959\"},\"u20\":{\"name\":\"u20.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload1319074846\"},\"u21\":{\"name\":\"u21.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload3499165810\"},\"u3\":{\"name\":\"u3.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload1889240760\"},\"u4\":{\"name\":\"u4.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload3182094194\"},\"u5\":{\"name\":\"u5.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload3261125662\"},\"u6\":{\"name\":\"u6.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload305428128\"},\"u7\":{\"name\":\"u7.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload2948120724\"},\"u8\":{\"name\":\"u8.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload2479253921\"},\"u9\":{\"name\":\"u9.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload3860097247\"}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload2089051975":"gone"}`<br>`payload body` = `""`<br>`temporary files` = `{"/tmp/upload409688123":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload2344927085":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload4092206396":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload1407396718":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload2411010853":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload1389292275":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload2592433438":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload213250305":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload3478034618":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload2669186647":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload2356905654":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload3155270164":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload2358385959":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload1319074846":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload3499165810":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload1889240760":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload3182094194":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload3261125662":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload305428128":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload2948120724":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload2479253921":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload3860097247":{"exists":true,"is_uploaded_file()":false,"bytes":1}}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"2348 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"2348 bytes"`<br>`temporary files` = `[]` |

### Results for `post-many-parts`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini. in Unknown on line 0 Warning: PHP Request Startup: Multipart body parts limit excee` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: Multipart body parts limit exceeded 1020. To increase the limit change max_multipart_body_parts in php.ini."`<br>`temporary files of the request before` = `{"/tmp/phpqr3fi0i46ci3bzZW6i0":"gone","/tmp/phpm2ebsomlrn1k4rE7hqc":"gone","/tmp/phpc1gaf6dgh20uaK8uatD":"gone","/tmp/php9u8qjhgff8p39rstwpm":"gone","/tmp/phpsjcng95is4u53PxXBTj":"gone","/tmp/php53jvt1t4gm4453j4ulV":"gone","/tmp/php8e8f0j22946caoDuDDJ":"gone","/tmp/php4msg5fofnk669ekyfAI":"gone","/tmp/php2qo8kf4rff8rcNpHyJ4":"gone","/tmp/phpp7ntltaldsg27sToOG9":"gone","/tmp/phpbpcfei9r8f8vd8cCab0":"gone","/tmp/phpl65rlegm5pe5egSZLAn":"gone","/tmp/php5pnc4mrn4hv65YgCOn5":"gone","/tmp/php9t20f9u7ckapb24IU2x":"gone","/tmp/phpdiiie2efvl140OS8ich":"gone","/tmp/phpm6hbfasgtpeo2F9hBcW":"gone","/tmp/phpee2mmeq6vtiu3PIrDpt":"gone","/tmp/phpg6ra2pml4ukg41kNO7M":"gone","/tmp/phpfflt8bh4oevv4rnHwdp":"gone","/tmp/phpbko16fri05de5m0cX2r":"gone"}`<br>`$_POST` = `"1000 entries, the last is n999"`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini. in Unknown on line 0 Warning: PHP Request Startup: Multipart body parts limit excee` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: Multipart body parts limit exceeded 1020. To increase the limit change max_multipart_body_parts in php.ini."`<br>`temporary files of the request before` = `{"/tmp/php5dt0r3ckb1e96b7wIJJ":"gone","/tmp/php75aop8ca960bbS7kUhY":"gone","/tmp/phpatnc5qbj9vuf3JvV88o":"gone","/tmp/phpo38ev721149t6lz5RSh":"gone","/tmp/phpmsms71l9e3mn6iw4mBm":"gone","/tmp/phpvh417vsuamn9eFznDEA":"gone","/tmp/phpup8bh25spcrk6f8yjrO":"gone","/tmp/phpaldk8cm9qsit43mxBhg":"gone","/tmp/phpg94281u6eees6GD7E0C":"gone","/tmp/php14qmnhagpjnh5VLqaCj":"gone","/tmp/phpvvqhek1lrrji2Ib1Ny1":"gone","/tmp/phpqkthfiqkfio21mhH4lG":"gone","/tmp/php7q67nr4n55qv2s3OG3f":"gone","/tmp/phpj0mjjfkaana783yU7do":"gone","/tmp/phpvbo0q28po0steIul0mP":"gone","/tmp/php4hhdvmovruj2dgJ5Tx0":"gone","/tmp/phprl21novk5gsn90IJNTH":"gone","/tmp/phpksca26216t9tekal2Wj":"gone","/tmp/phpog3qmtd9nm431ebJmiz":"gone","/tmp/phpu7t33cv68rnq9Tbs5Ku":"gone"}`<br>`$_POST` = `"1000 entries, the last is n999"`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini. in Unknown on line 0 Warning: PHP Request Startup: Multipart body parts limit excee` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: Multipart body parts limit exceeded 1020. To increase the limit change max_multipart_body_parts in php.ini."`<br>`temporary files of the request before` = `{"/tmp/phpgchbp471ma9u8pzXdpN":"gone","/tmp/phpnaddc6upgpf59WQ5TVB":"gone","/tmp/phpbh69m8s28rcmeqQp9zX":"gone","/tmp/phpfmnifhll20mc3nqZEyM":"gone","/tmp/phpk0dabagt3afs0xBNzof":"gone","/tmp/phpudqba4lpo4bl7DBxBOp":"gone","/tmp/php7ddto4ja2h6ofm124Qq":"gone","/tmp/phpcq9a7cd7f5341gm8Uf7":"gone","/tmp/php32vjg65e3ahnbprSMNS":"gone","/tmp/php3j4rbhjumpc95DyGr9m":"gone","/tmp/phpnu6sqkqqgb111f6kYPo":"gone","/tmp/php6dkjbnq9dq69bJnAlEv":"gone","/tmp/phpb8hknm8ggi13evOgITX":"gone","/tmp/php34j54mv9i43a4i3Fc7r":"gone","/tmp/phpia95qel7tdkfbxy3oqh":"gone","/tmp/phpsf0lbpt622jldyAanhI":"gone","/tmp/php63kovfbpog868iGRJqH":"gone","/tmp/phpiuno93pfhfkh9YuEHxt":"gone","/tmp/php70lnlnmhejabfzFxtqo":"gone","/tmp/phpke11nm6fsrhc6pHunMl":"gone"}`<br>`$_POST` = `"1000 entries, the last is n999"`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini. in Unknown on line 0 Warning: PHP Request Startup: Multipart body parts limit excee` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: Multipart body parts limit exceeded 1020. To increase the limit change max_multipart_body_parts in php.ini."`<br>`temporary files of the request before` = `{"/tmp/phps8k565dpe97ofRArC60":"gone","/tmp/phptsqnmgm2ur3r4Yxy0U2":"gone","/tmp/phphou157l9nm4pf51svBH":"gone","/tmp/phpqpekvd86ghi951PKJsJ":"gone","/tmp/phpv76esbgkpnf0baDOKN3":"gone","/tmp/php3frmt23sdcc83PlDqef":"gone","/tmp/phph93m8hk8glusbnFY8Bs":"gone","/tmp/phpab3qgq58557c3o2F79V":"gone","/tmp/php9ijegoua2hfq8WYClWb":"gone","/tmp/phpvtbl0n50g74hd2n6hPs":"gone","/tmp/phpl0jli5v3mkv405fWIjw":"gone","/tmp/php3uvo6a6kehqed3kKoab":"gone","/tmp/phpf0otm3a41u0qaGbdi37":"gone","/tmp/php1h4vcot2n68cbo18SpP":"gone","/tmp/phpo7o9d337hishaYZtTuG":"gone","/tmp/php17osil52ds8rccwHiqR":"gone","/tmp/phpgusbcdc3aphbbmJc0N2":"gone","/tmp/php3dkaoprua3p51ye6Cnu":"gone","/tmp/phpbinigotmbua9fObjRKB":"gone","/tmp/phpjklg4s5007gs6uwmXrJ":"gone"}`<br>`$_POST` = `"1000 entries, the last is n999"`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini. in Unknown on line 0 Warning: PHP Request Startup: Multipart body parts limit excee` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: Multipart body parts limit exceeded 1020. To increase the limit change max_multipart_body_parts in php.ini."`<br>`temporary files of the request before` = `{"/tmp/phppelhmbv6ml7d2kJXeDK":"gone","/tmp/phpclrtca5jjugu890U1UC":"gone","/tmp/phpe6a17mpno6ln1Jk3BAZ":"gone","/tmp/php1rvtvm948cms56MCGeZ":"gone","/tmp/phpfrjed1h2d1fucWrINWi":"gone","/tmp/php525cqdkjqjvcdcenu9P":"gone","/tmp/php9pu2dv05sn95aHGC8L3":"gone","/tmp/phpaaecv5r1ic705ZDFFOH":"gone","/tmp/phpfgai66mfc2q66lIxAv7":"gone","/tmp/phpsov0mafteul46nBfH2d":"gone","/tmp/php3l7vtij1kh5vc8vNl51":"gone","/tmp/php4b8b4f7fg22a04Bupl5":"gone","/tmp/phph4hap6bdu5dh8jnuGdP":"gone","/tmp/phppdl4ujiege9e9A4sCsr":"gone","/tmp/phpscdjh8h8ts4e7UfK1KJ":"gone","/tmp/phph8n2i1qpkn9a42RC4kY":"gone","/tmp/php2rlcepagvahq3Tp49io":"gone","/tmp/phpr4h6b8645mhudgP2cca":"gone","/tmp/phpd47u6gb13unk22K2DS6":"gone","/tmp/phpsbtl0lhcj6ou3zxl3k9":"gone"}`<br>`$_POST` = `"1000 entries, the last is n999"`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini. in Unknown on line 0 Warning: PHP Request Startup: Multipart body parts limit excee` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: Multipart body parts limit exceeded 1020. To increase the limit change max_multipart_body_parts in php.ini."`<br>`temporary files of the request before` = `{"/tmp/phprsgof1t8fqr4azc97ex":"gone","/tmp/php0qk41c14j52qb2qJG6u":"gone","/tmp/php5u93unf6a7coawscbvj":"gone","/tmp/php2fl7pdkro34k2YR6ChL":"gone","/tmp/phpe145lhqecmvo4FmAy60":"gone","/tmp/phph2olk86656adf0KVf9y":"gone","/tmp/phpdvbhsqs131hv29S6eZ8":"gone","/tmp/php31gipcrcdj547C1ogWl":"gone","/tmp/php5dv4ihui6etg1pMIEW6":"gone","/tmp/phpbtie0mqt9l31b72hSzQ":"gone","/tmp/phpcbnpmd64ec6r82pc1gd":"gone","/tmp/phpk80u51v36ib523mDYlz":"gone","/tmp/phpq5bvanufoae5c8uF2bs":"gone","/tmp/phpub4cd4bvt1j19Ee22de":"gone","/tmp/phpqfm6jgehr29qcWMjkNK":"gone","/tmp/phpbnkndj3o84kfcwBSTem":"gone","/tmp/phpl52gtqg55spr6pVl8IF":"gone","/tmp/phpuen1olgh2rkhbwKkrUZ":"gone","/tmp/phps3vbus4pvfje5fdSOqT":"gone","/tmp/phpd27m5t3e6lecexEfhNr":"gone"}`<br>`$_POST` = `"1000 entries, the last is n999"`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK`, with `Warning: frankenphp_handle_request(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini. in /app/servers/frankenphp-worker/worker.php on line 24 Warning: frankenphp` before the report | yes | `error_get_last() at the start` = `"frankenphp_handle_request(): Multipart body parts limit exceeded 1020. To increase the limit change max_multipart_body_parts in php.ini."`<br>`temporary files of the request before` = `{"/tmp/phpsd1adg36g4i216ZNPd9":"gone","/tmp/phpeeu37kf2sjhf91tO2WZ":"gone","/tmp/php1o0ontgg4petcRSpdP0":"gone","/tmp/phpj6hgn1o7olef9xdI1Ax":"gone","/tmp/php4u3pmemgi7d43azuA5B":"gone","/tmp/phpt31tusoeka561PZ7DVE":"gone","/tmp/php0icbsbemfup44bP0qzl":"gone","/tmp/php9j8m4mtt144s99x2RRu":"gone","/tmp/phpqu449iupv4082ISKutb":"gone","/tmp/phpr54sb6u4ht1bdwIUEF9":"gone","/tmp/php1g5avftndml66Rh9Uih":"gone","/tmp/php7vc6pvjo2vfh3zzBSzq":"gone","/tmp/php86fv63mnmn2p1P9Dq00":"gone","/tmp/phpv4cl9jhm4s3u3dVCew2":"gone","/tmp/phpdgtfmtees1bu2ZajXRT":"gone","/tmp/phpacoaf6bvh1jiasODtZ9":"gone","/tmp/phpb0c8h0fq2e1921IVbFC":"gone","/tmp/php6g7fps990s24fDFEwxk":"gone","/tmp/php9apls1qgn8lsabOQu8N":"gone","/tmp/phpc0h3ko6qfildbnPbMWQ":"gone"}`<br>`$_POST` = `"1000 entries, the last is n999"`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK`, with `Warning: frankenphp_handle_request(): Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini. in /app/servers/frankenphp-worker/worker.php on line 24 Warning: frankenphp` before the report | yes | `error_get_last() at the start` = `"frankenphp_handle_request(): Multipart body parts limit exceeded 1020. To increase the limit change max_multipart_body_parts in php.ini."`<br>`temporary files of the request before` = `{"/tmp/phpigvf1285aiofaTETPd4":"gone","/tmp/phpng858blgtkrn0dATXJV":"gone","/tmp/phpl1cfno10g9tm3PYZ6WD":"gone","/tmp/phpogl5fv21qqgt3Yoh22j":"gone","/tmp/php54jbd0ku446fbae4G6g":"gone","/tmp/php37h8b75kmmjg1kYEBAu":"gone","/tmp/phpc6ba8ploh4ml8MMGi25":"gone","/tmp/php49vonbs12eec3r71hne":"gone","/tmp/php2cfk34j4kdgl4wyArLm":"gone","/tmp/phphana2p30v4vsdmpxAeA":"gone","/tmp/php9ui1a5fk2p1mddJeISq":"gone","/tmp/phpuff05rsmcdt35jl9XsC":"gone","/tmp/php0q0sf5hd13r13U0A4jN":"gone","/tmp/phpqbgduccjvbr14iO3Zy6":"gone","/tmp/phpnaakompgo4uvdQodBsE":"gone","/tmp/php8hepr946en1d7vGsv4y":"gone","/tmp/phpgbod87e8o6t84lmFGyE":"gone","/tmp/phpsne9fm2c93lm0miuEUa":"gone","/tmp/php6t91k1jsgjcqcOSfddA":"gone","/tmp/php1i784b4u8ppu4ZB82dl":"gone"}`<br>`$_POST` = `"1000 entries, the last is n999"`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini. in Unknown on line 0 Warning: PHP Request Startup: Multipart body parts limit excee` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: Multipart body parts limit exceeded 1020. To increase the limit change max_multipart_body_parts in php.ini."`<br>`temporary files of the request before` = `{"/tmp/phpc5fj90n26ri08K3mg29":"gone","/tmp/phpd1ibvj6kk83e9COppFQ":"gone","/tmp/phpotg1tsunsog39aktjJK":"gone","/tmp/phpun3h2ppbqqqlewU7rj0":"gone","/tmp/phphs0st9r56ju68VYXta0":"gone","/tmp/php921f0mvisetp0pPa1kH":"gone","/tmp/php142k11dho04vfFBeyTp":"gone","/tmp/phpgffmc4f90tb71Kkb0KL":"gone","/tmp/php2s1clo48ll5vdXG7VDh":"gone","/tmp/phpu73m6c3408p896ysyf5":"gone","/tmp/php1fns50s523g19kjJONQ":"gone","/tmp/php669jnsbub3d77uFNijT":"gone","/tmp/phpp2iok6k8s10u6BJUVI6":"gone","/tmp/phpo1tse842m81t8Zhxqfz":"gone","/tmp/phpk7d11cb27o8gdXoyxSC":"gone","/tmp/php9pilf0hh488k2MrKtiV":"gone","/tmp/php5de7sh0rcfm44K8yvlE":"gone","/tmp/phpjsh0s7mcjduk1osF943":"gone","/tmp/php5m2v6nqgvotueQBlWXc":"gone","/tmp/phpf0d46tkfdtg0ckX9pxG":"gone"}`<br>`$_POST` = `"1000 entries, the last is n999"`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini. in Unknown on line 0 Warning: PHP Request Startup: Multipart body parts limit excee` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: Multipart body parts limit exceeded 1020. To increase the limit change max_multipart_body_parts in php.ini."`<br>`temporary files of the request before` = `{"/tmp/php83f8e911u2vkfKHfzk7":"gone","/tmp/phprj1tvm52s7qv9gXISv1":"gone","/tmp/phpk6rcth9jufuobPH4QzQ":"gone","/tmp/php1ifmg4m805encIH9y5W":"gone","/tmp/phpm911n0r7ndedbDnCeRF":"gone","/tmp/php14ovvo9h0c5vdNa8H2I":"gone","/tmp/phpsqs7feh5ltatdAYW78e":"gone","/tmp/php11bqd6kcap9jdBlgEtY":"gone","/tmp/phpvb3b5lo52p7d76xfZNR":"gone","/tmp/php101m99c4781jd1O3APg":"gone","/tmp/php674kng5rvbdi8iaAIU0":"gone","/tmp/php2f9lkodmjpd8558m6wF":"gone","/tmp/phpk0fvkvn3imlc2mfWrlb":"gone","/tmp/phpa1d88f28491tc0kleOk":"gone","/tmp/phprmnnq6q0oo65eOFKbw6":"gone","/tmp/phpb388iipdbqai5HU7u9g":"gone","/tmp/php60qcotfrgh536DX8kTm":"gone","/tmp/phph87ob5gogucr4OodXvK":"gone","/tmp/phpo4348iharahh9vQQisD":"gone","/tmp/php950hcci1scs942MhEoe":"gone"}`<br>`$_POST` = `"1000 entries, the last is n999"`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini. in Unknown on line 0 Warning: PHP Request Startup: Multipart body parts limit excee` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: Multipart body parts limit exceeded 1020. To increase the limit change max_multipart_body_parts in php.ini."`<br>`temporary files of the request before` = `{"/tmp/phpehbu3btiv1rv2c7nJEy":"gone","/tmp/phpe0nuus6f94tnaoZ4YlH":"gone","/tmp/phpn020jt0tdhl6dPwRwEE":"gone","/tmp/phpul4kffrcfurr2FWgfet":"gone","/tmp/phpk24cc35nt1t8az71wBR":"gone","/tmp/phpnlv5ir6o5pd016eJxLJ":"gone","/tmp/php202577qn47am6WotqxO":"gone","/tmp/php1qku043p38831euN2TT":"gone","/tmp/phponqs36da5e8qaWBxBNh":"gone","/tmp/phpa8u2ao5va7i37OnNSrw":"gone","/tmp/php33ob5nim9hc6fKb0SQa":"gone","/tmp/phpbmdcni4nov8s987iPWN":"gone","/tmp/phpps14ptlsu5ej1cqfhRp":"gone","/tmp/php4gq6psv3c45me5qxUio":"gone","/tmp/phpegsiftobd3v98nNJuge":"gone","/tmp/phputulgbumk3jg4ua8AUk":"gone","/tmp/phpbt90hjjp46r17kbnjX0":"gone","/tmp/phpo0k6uaqj5f8lap8CPIO":"gone","/tmp/phpni88ih0748hmaU2WBoo":"gone","/tmp/phpuimgbe930goh3rKEHAN":"gone"}`<br>`$_POST` = `"1000 entries, the last is n999"`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini. in Unknown on line 0 Warning: PHP Request Startup: Multipart body parts limit excee` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: Multipart body parts limit exceeded 1020. To increase the limit change max_multipart_body_parts in php.ini."`<br>`temporary files of the request before` = `{"/tmp/phpmvjg0gs0e6a0e4egJjO":"gone","/tmp/phpn9rhe5dc5hha4JiMzPT":"gone","/tmp/phpk5taa46qbaiqddboqLk":"gone","/tmp/phpbm6c3aa29p8fcbMFMxo":"gone","/tmp/phper387cot3gnm97o0R6m":"gone","/tmp/php9pq9l0l9bdljbuH1EaE":"gone","/tmp/phpn4hieqoeahgh4CtmDGC":"gone","/tmp/php744k3rd0dser7vWqRXk":"gone","/tmp/phptd670rf1gqke4jDXZ4d":"gone","/tmp/phpo7n5g77d2c7a5isWRm9":"gone","/tmp/php1ob7kd6eequofppAx3h":"gone","/tmp/phpcsuag8c15mhs0MFI19i":"gone","/tmp/phpvif95ma5e1v67sDHOCV":"gone","/tmp/phpt54tj140pf1hcXfvHHs":"gone","/tmp/php9eo3hbvoji9s3OE3swC":"gone","/tmp/php4395dd64id036ZRLSkg":"gone","/tmp/phprrdqb0hphdsb8SKn2q8":"gone","/tmp/php0uei5d011crq7GHgQna":"gone","/tmp/php77huqmkun29p3fldhxt":"gone","/tmp/php1fnosh7oovsgcBnsjjD":"gone"}`<br>`$_POST` = `"1000 entries, the last is n999"`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `roadrunner-8.5` | `HTTP/1.1 400 Bad Request` | no |  |
| `roadrunner-8.6` | `HTTP/1.1 400 Bad Request` | no |  |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"62764 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"62764 bytes"`<br>`temporary files` = `[]` |

### Results for `post-large-file`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"large.txt","full_path":"large.txt","type":"","tmp_name":"","error":1,"size":0}}`<br>`temporary files` = `[]` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"large.txt","full_path":"large.txt","type":"","tmp_name":"","error":1,"size":0}}`<br>`temporary files` = `[]` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"large.txt","full_path":"large.txt","type":"","tmp_name":"","error":1,"size":0}}`<br>`temporary files` = `[]` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"large.txt","full_path":"large.txt","type":"","tmp_name":"","error":1,"size":0}}`<br>`temporary files` = `[]` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"large.txt","full_path":"large.txt","type":"","tmp_name":"","error":1,"size":0}}`<br>`temporary files` = `[]` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"large.txt","full_path":"large.txt","type":"","tmp_name":"","error":1,"size":0}}`<br>`temporary files` = `[]` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"large.txt","full_path":"large.txt","type":"","tmp_name":"","error":1,"size":0}}`<br>`temporary files` = `[]` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"large.txt","full_path":"large.txt","type":"","tmp_name":"","error":1,"size":0}}`<br>`temporary files` = `[]` |
| `nginx-fpm-8.5` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `nginx-fpm-8.6` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"large.txt","full_path":"large.txt","type":"","tmp_name":"","error":1,"size":0}}`<br>`temporary files` = `[]` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"after":"plain"}`<br>`$_FILES` = `{"upload":{"name":"large.txt","full_path":"large.txt","type":"","tmp_name":"","error":1,"size":0}}`<br>`temporary files` = `[]` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"upload\":{\"name\":\"large.txt\",\"mime\":\"text/plain\",\"size\":2098176,\"error\":0,\"tmpName\":\"/tmp/upload3337015716\"}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload2884206723":"gone","/tmp/upload1769007712":"gone","/tmp/upload3790358791":"gone","/tmp/upload543809487":"gone","/tmp/upload1036620884":"gone","/tmp/upload3001010825":"gone","/tmp/upload690366105":"gone","/tmp/upload4115870697":"gone","/tmp/upload1394226793":"gone","/tmp/upload1416669517":"gone","/tmp/upload2393098571":"gone","/tmp/upload210059415":"gone","/tmp/upload2256523251":"gone","/tmp/upload1376864706":"gone","/tmp/upload1553047981":"gone","/tmp/upload3900133003":"gone","/tmp/upload4114947177":"gone","/tmp/upload941256151":"gone","/tmp/upload3077367283":"gone","/tmp/upload3239070157":"gone","/tmp/upload742904782":"gone","/tmp/upload3995637275":"gone"}`<br>`payload body` = `"{\"after\":\"plain\"}"`<br>`temporary files` = `{"/tmp/upload3337015716":{"exists":true,"is_uploaded_file()":false,"bytes":2098176}}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"upload\":{\"name\":\"large.txt\",\"mime\":\"text/plain\",\"size\":2098176,\"error\":0,\"tmpName\":\"/tmp/upload3086416328\"}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload409688123":"gone","/tmp/upload2344927085":"gone","/tmp/upload4092206396":"gone","/tmp/upload1407396718":"gone","/tmp/upload2411010853":"gone","/tmp/upload1389292275":"gone","/tmp/upload2592433438":"gone","/tmp/upload213250305":"gone","/tmp/upload3478034618":"gone","/tmp/upload2669186647":"gone","/tmp/upload2356905654":"gone","/tmp/upload3155270164":"gone","/tmp/upload2358385959":"gone","/tmp/upload1319074846":"gone","/tmp/upload3499165810":"gone","/tmp/upload1889240760":"gone","/tmp/upload3182094194":"gone","/tmp/upload3261125662":"gone","/tmp/upload305428128":"gone","/tmp/upload2948120724":"gone","/tmp/upload2479253921":"gone","/tmp/upload3860097247":"gone"}`<br>`payload body` = `"{\"after\":\"plain\"}"`<br>`temporary files` = `{"/tmp/upload3086416328":{"exists":true,"is_uploaded_file()":false,"bytes":2098176}}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"2098368 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"2098368 bytes"`<br>`temporary files` = `[]` |

### Results for `post-large-field`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"large":"3145728 bytes","after":"plain"}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"large":"3145728 bytes","after":"plain"}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"large":"3145728 bytes","after":"plain"}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"large":"3145728 bytes","after":"plain"}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"large":"3145728 bytes","after":"plain"}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"large":"3145728 bytes","after":"plain"}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"large":"3145728 bytes","after":"plain"}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"large":"3145728 bytes","after":"plain"}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `nginx-fpm-8.5` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `nginx-fpm-8.6` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"large":"3145728 bytes","after":"plain"}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"large":"3145728 bytes","after":"plain"}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload3337015716":"gone"}`<br>`payload body` = `"3145756 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload3086416328":"gone"}`<br>`payload body` = `"3145756 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"3145871 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"3145871 bytes"`<br>`temporary files` = `[]` |

### Results for `post-max-file-size`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"MAX_FILE_SIZE":"10"}`<br>`$_FILES` = `{"big":{"name":"big.txt","full_path":"big.txt","type":"","tmp_name":"","error":2,"size":0},"small":{"name":"small.txt","full_path":"small.txt","type":"text/plain","tmp_name":"/tmp/php74b2n171fugn2g8uqix","error":0,"size":5}}`<br>`temporary files` = `{"/tmp/php74b2n171fugn2g8uqix":{"exists":true,"is_uploaded_file()":true,"bytes":5}}` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"MAX_FILE_SIZE":"10"}`<br>`$_FILES` = `{"big":{"name":"big.txt","full_path":"big.txt","type":"","tmp_name":"","error":2,"size":0},"small":{"name":"small.txt","full_path":"small.txt","type":"text/plain","tmp_name":"/tmp/phpejfknmmp5okq065AxCJ","error":0,"size":5}}`<br>`temporary files` = `{"/tmp/phpejfknmmp5okq065AxCJ":{"exists":true,"is_uploaded_file()":true,"bytes":5}}` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"MAX_FILE_SIZE":"10"}`<br>`$_FILES` = `{"big":{"name":"big.txt","full_path":"big.txt","type":"","tmp_name":"","error":2,"size":0},"small":{"name":"small.txt","full_path":"small.txt","type":"text/plain","tmp_name":"/tmp/php5vedv64ja3m44YrzOT0","error":0,"size":5}}`<br>`temporary files` = `{"/tmp/php5vedv64ja3m44YrzOT0":{"exists":true,"is_uploaded_file()":true,"bytes":5}}` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"MAX_FILE_SIZE":"10"}`<br>`$_FILES` = `{"big":{"name":"big.txt","full_path":"big.txt","type":"","tmp_name":"","error":2,"size":0},"small":{"name":"small.txt","full_path":"small.txt","type":"text/plain","tmp_name":"/tmp/phpaj2neth050dn5vTWi7G","error":0,"size":5}}`<br>`temporary files` = `{"/tmp/phpaj2neth050dn5vTWi7G":{"exists":true,"is_uploaded_file()":true,"bytes":5}}` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"MAX_FILE_SIZE":"10"}`<br>`$_FILES` = `{"big":{"name":"big.txt","full_path":"big.txt","type":"","tmp_name":"","error":2,"size":0},"small":{"name":"small.txt","full_path":"small.txt","type":"text/plain","tmp_name":"/tmp/phpbh1oj6v88j2h9MzGTzU","error":0,"size":5}}`<br>`temporary files` = `{"/tmp/phpbh1oj6v88j2h9MzGTzU":{"exists":true,"is_uploaded_file()":true,"bytes":5}}` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"MAX_FILE_SIZE":"10"}`<br>`$_FILES` = `{"big":{"name":"big.txt","full_path":"big.txt","type":"","tmp_name":"","error":2,"size":0},"small":{"name":"small.txt","full_path":"small.txt","type":"text/plain","tmp_name":"/tmp/php2eqd5vhrldl4bm8vhXM","error":0,"size":5}}`<br>`temporary files` = `{"/tmp/php2eqd5vhrldl4bm8vhXM":{"exists":true,"is_uploaded_file()":true,"bytes":5}}` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"MAX_FILE_SIZE":"10"}`<br>`$_FILES` = `{"big":{"name":"big.txt","full_path":"big.txt","type":"","tmp_name":"","error":2,"size":0},"small":{"name":"small.txt","full_path":"small.txt","type":"text/plain","tmp_name":"/tmp/phperrlc340lutf9v1dwKv","error":0,"size":5}}`<br>`temporary files` = `{"/tmp/phperrlc340lutf9v1dwKv":{"exists":true,"is_uploaded_file()":true,"bytes":5}}` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"MAX_FILE_SIZE":"10"}`<br>`$_FILES` = `{"big":{"name":"big.txt","full_path":"big.txt","type":"","tmp_name":"","error":2,"size":0},"small":{"name":"small.txt","full_path":"small.txt","type":"text/plain","tmp_name":"/tmp/php1v5kq1gr7plvaUYXR0F","error":0,"size":5}}`<br>`temporary files` = `{"/tmp/php1v5kq1gr7plvaUYXR0F":{"exists":true,"is_uploaded_file()":true,"bytes":5}}` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"MAX_FILE_SIZE":"10"}`<br>`$_FILES` = `{"big":{"name":"big.txt","full_path":"big.txt","type":"","tmp_name":"","error":2,"size":0},"small":{"name":"small.txt","full_path":"small.txt","type":"text/plain","tmp_name":"/tmp/php3i4dbgv4219kaS2zw5q","error":0,"size":5}}`<br>`temporary files` = `{"/tmp/php3i4dbgv4219kaS2zw5q":{"exists":true,"is_uploaded_file()":true,"bytes":5}}` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"MAX_FILE_SIZE":"10"}`<br>`$_FILES` = `{"big":{"name":"big.txt","full_path":"big.txt","type":"","tmp_name":"","error":2,"size":0},"small":{"name":"small.txt","full_path":"small.txt","type":"text/plain","tmp_name":"/tmp/phpc6mhdf4bgpgnej0di3w","error":0,"size":5}}`<br>`temporary files` = `{"/tmp/phpc6mhdf4bgpgnej0di3w":{"exists":true,"is_uploaded_file()":true,"bytes":5}}` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"MAX_FILE_SIZE":"10"}`<br>`$_FILES` = `{"big":{"name":"big.txt","full_path":"big.txt","type":"","tmp_name":"","error":2,"size":0},"small":{"name":"small.txt","full_path":"small.txt","type":"text/plain","tmp_name":"/tmp/php1op6t6cq72ai51kwF0W","error":0,"size":5}}`<br>`temporary files` = `{"/tmp/php1op6t6cq72ai51kwF0W":{"exists":true,"is_uploaded_file()":true,"bytes":5}}` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"MAX_FILE_SIZE":"10"}`<br>`$_FILES` = `{"big":{"name":"big.txt","full_path":"big.txt","type":"","tmp_name":"","error":2,"size":0},"small":{"name":"small.txt","full_path":"small.txt","type":"text/plain","tmp_name":"/tmp/phpkk7ph4u4molsfWWWhtk","error":0,"size":5}}`<br>`temporary files` = `{"/tmp/phpkk7ph4u4molsfWWWhtk":{"exists":true,"is_uploaded_file()":true,"bytes":5}}` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"big\":{\"name\":\"big.txt\",\"mime\":\"text/plain\",\"size\":100,\"error\":0,\"tmpName\":\"/tmp/upload1986731890\"},\"small\":{\"name\":\"small.txt\",\"mime\":\"text/plain\",\"size\":5,\"error\":0,\"tmpName\":\"/tmp/upload704694940\"}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"{\"MAX_FILE_SIZE\":\"10\"}"`<br>`temporary files` = `{"/tmp/upload1986731890":{"exists":true,"is_uploaded_file()":false,"bytes":100},"/tmp/upload704694940":{"exists":true,"is_uploaded_file()":false,"bytes":5}}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"big\":{\"name\":\"big.txt\",\"mime\":\"text/plain\",\"size\":100,\"error\":0,\"tmpName\":\"/tmp/upload782816652\"},\"small\":{\"name\":\"small.txt\",\"mime\":\"text/plain\",\"size\":5,\"error\":0,\"tmpName\":\"/tmp/upload4221432408\"}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"{\"MAX_FILE_SIZE\":\"10\"}"`<br>`temporary files` = `{"/tmp/upload782816652":{"exists":true,"is_uploaded_file()":false,"bytes":100},"/tmp/upload4221432408":{"exists":true,"is_uploaded_file()":false,"bytes":5}}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"407 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"407 bytes"`<br>`temporary files` = `[]` |

### Results for `post-no-final-boundary`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php74b2n171fugn2g8uqix":"gone"}`<br>`$_POST` = `{"title":"plain"}`<br>`$_FILES` = `{"upload":{"name":"note.txt","full_path":"note.txt","type":"","tmp_name":"","error":3,"size":0}}`<br>`temporary files` = `[]` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpejfknmmp5okq065AxCJ":"gone"}`<br>`$_POST` = `{"title":"plain"}`<br>`$_FILES` = `{"upload":{"name":"note.txt","full_path":"note.txt","type":"","tmp_name":"","error":3,"size":0}}`<br>`temporary files` = `[]` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php5vedv64ja3m44YrzOT0":"gone"}`<br>`$_POST` = `{"title":"plain"}`<br>`$_FILES` = `{"upload":{"name":"note.txt","full_path":"note.txt","type":"","tmp_name":"","error":3,"size":0}}`<br>`temporary files` = `[]` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpaj2neth050dn5vTWi7G":"gone"}`<br>`$_POST` = `{"title":"plain"}`<br>`$_FILES` = `{"upload":{"name":"note.txt","full_path":"note.txt","type":"","tmp_name":"","error":3,"size":0}}`<br>`temporary files` = `[]` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpbh1oj6v88j2h9MzGTzU":"gone"}`<br>`$_POST` = `{"title":"plain"}`<br>`$_FILES` = `{"upload":{"name":"note.txt","full_path":"note.txt","type":"","tmp_name":"","error":3,"size":0}}`<br>`temporary files` = `[]` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php2eqd5vhrldl4bm8vhXM":"gone"}`<br>`$_POST` = `{"title":"plain"}`<br>`$_FILES` = `{"upload":{"name":"note.txt","full_path":"note.txt","type":"","tmp_name":"","error":3,"size":0}}`<br>`temporary files` = `[]` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phperrlc340lutf9v1dwKv":"gone"}`<br>`$_POST` = `{"title":"plain"}`<br>`$_FILES` = `{"upload":{"name":"note.txt","full_path":"note.txt","type":"","tmp_name":"","error":3,"size":0}}`<br>`temporary files` = `[]` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php1v5kq1gr7plvaUYXR0F":"gone"}`<br>`$_POST` = `{"title":"plain"}`<br>`$_FILES` = `{"upload":{"name":"note.txt","full_path":"note.txt","type":"","tmp_name":"","error":3,"size":0}}`<br>`temporary files` = `[]` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php3i4dbgv4219kaS2zw5q":"gone"}`<br>`$_POST` = `{"title":"plain"}`<br>`$_FILES` = `{"upload":{"name":"note.txt","full_path":"note.txt","type":"","tmp_name":"","error":3,"size":0}}`<br>`temporary files` = `[]` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpc6mhdf4bgpgnej0di3w":"gone"}`<br>`$_POST` = `{"title":"plain"}`<br>`$_FILES` = `{"upload":{"name":"note.txt","full_path":"note.txt","type":"","tmp_name":"","error":3,"size":0}}`<br>`temporary files` = `[]` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php1op6t6cq72ai51kwF0W":"gone"}`<br>`$_POST` = `{"title":"plain"}`<br>`$_FILES` = `{"upload":{"name":"note.txt","full_path":"note.txt","type":"","tmp_name":"","error":3,"size":0}}`<br>`temporary files` = `[]` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpkk7ph4u4molsfWWWhtk":"gone"}`<br>`$_POST` = `{"title":"plain"}`<br>`$_FILES` = `{"upload":{"name":"note.txt","full_path":"note.txt","type":"","tmp_name":"","error":3,"size":0}}`<br>`temporary files` = `[]` |
| `roadrunner-8.5` | `HTTP/1.1 400 Bad Request` | no |  |
| `roadrunner-8.6` | `HTTP/1.1 400 Bad Request` | no |  |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"189 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"189 bytes"`<br>`temporary files` = `[]` |

### Results for `post-wrong-boundary`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `roadrunner-8.5` | `HTTP/1.1 400 Bad Request` | no |  |
| `roadrunner-8.6` | `HTTP/1.1 400 Bad Request` | no |  |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"194 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"194 bytes"`<br>`temporary files` = `[]` |

### Results for `post-no-disposition`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"before":"plain","after":"plain"}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"before":"plain","after":"plain"}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"before":"plain","after":"plain"}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"before":"plain","after":"plain"}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"before":"plain","after":"plain"}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"before":"plain","after":"plain"}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"before":"plain","after":"plain"}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"before":"plain","after":"plain"}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"before":"plain","after":"plain"}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"before":"plain","after":"plain"}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"before":"plain","after":"plain"}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `{"before":"plain","after":"plain"}`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload1986731890":"gone","/tmp/upload704694940":"gone"}`<br>`payload body` = `"{\"after\":\"plain\",\"before\":\"plain\"}"`<br>`temporary files` = `[]` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload782816652":"gone","/tmp/upload4221432408":"gone"}`<br>`payload body` = `"{\"after\":\"plain\",\"before\":\"plain\"}"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"197 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"197 bytes"`<br>`temporary files` = `[]` |

### Results for `post-no-boundary-parameter`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: Missing boundary in multipart/form-data POST data in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: Missing boundary in multipart/form-data POST data"`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: Missing boundary in multipart/form-data POST data in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: Missing boundary in multipart/form-data POST data"`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: Missing boundary in multipart/form-data POST data in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: Missing boundary in multipart/form-data POST data"`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: Missing boundary in multipart/form-data POST data in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: Missing boundary in multipart/form-data POST data"`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: Missing boundary in multipart/form-data POST data in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: Missing boundary in multipart/form-data POST data"`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: Missing boundary in multipart/form-data POST data in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: Missing boundary in multipart/form-data POST data"`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK`, with `Warning: frankenphp_handle_request(): Missing boundary in multipart/form-data POST data in /app/servers/frankenphp-worker/worker.php on line 24` before the report | yes | `error_get_last() at the start` = `"frankenphp_handle_request(): Missing boundary in multipart/form-data POST data"`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK`, with `Warning: frankenphp_handle_request(): Missing boundary in multipart/form-data POST data in /app/servers/frankenphp-worker/worker.php on line 24` before the report | yes | `error_get_last() at the start` = `"frankenphp_handle_request(): Missing boundary in multipart/form-data POST data"`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: Missing boundary in multipart/form-data POST data in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: Missing boundary in multipart/form-data POST data"`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: Missing boundary in multipart/form-data POST data in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: Missing boundary in multipart/form-data POST data"`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: Missing boundary in multipart/form-data POST data in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: Missing boundary in multipart/form-data POST data"`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK`, with `Warning: PHP Request Startup: Missing boundary in multipart/form-data POST data in Unknown on line 0` before the report | yes | `error_get_last() at the start` = `"PHP Request Startup: Missing boundary in multipart/form-data POST data"`<br>`temporary files of the request before` = `[]`<br>`$_POST` = `[]`<br>`$_FILES` = `[]`<br>`temporary files` = `[]` |
| `roadrunner-8.5` | `HTTP/1.1 400 Bad Request` | no |  |
| `roadrunner-8.6` | `HTTP/1.1 400 Bad Request` | no |  |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"203 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"203 bytes"`<br>`temporary files` = `[]` |

### Results for `put-kinds`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"title":"plain","typed":"typed value"},"files":{"upload":{"name":"note.txt","full_path":"note.txt","type":"text/plain","tmp_name":"/tmp/phpf6mif4lk860n4zRHP4f","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpf6mif4lk860n4zRHP4f":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"title":"plain","typed":"typed value"},"files":{"upload":{"name":"note.txt","full_path":"note.txt","type":"text/plain","tmp_name":"/tmp/phpvnb9v0laujdp93TBhPe","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpvnb9v0laujdp93TBhPe":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"title":"plain","typed":"typed value"},"files":{"upload":{"name":"note.txt","full_path":"note.txt","type":"text/plain","tmp_name":"/tmp/phprs2ka83dpt6c7CG4Mip","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phprs2ka83dpt6c7CG4Mip":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"title":"plain","typed":"typed value"},"files":{"upload":{"name":"note.txt","full_path":"note.txt","type":"text/plain","tmp_name":"/tmp/php4dgr2pnq67su5Vp3bnt","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php4dgr2pnq67su5Vp3bnt":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"title":"plain","typed":"typed value"},"files":{"upload":{"name":"note.txt","full_path":"note.txt","type":"text/plain","tmp_name":"/tmp/phpk1d0de92rln0fpg364v","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpk1d0de92rln0fpg364v":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"title":"plain","typed":"typed value"},"files":{"upload":{"name":"note.txt","full_path":"note.txt","type":"text/plain","tmp_name":"/tmp/phpdlc9ea7qk7b41RN8qMw","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpdlc9ea7qk7b41RN8qMw":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"title":"plain","typed":"typed value"},"files":{"upload":{"name":"note.txt","full_path":"note.txt","type":"text/plain","tmp_name":"/tmp/php5j85en3pjhgqaGKJ5zK","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php5j85en3pjhgqaGKJ5zK":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"title":"plain","typed":"typed value"},"files":{"upload":{"name":"note.txt","full_path":"note.txt","type":"text/plain","tmp_name":"/tmp/phpvalqf86sl26sckjfLuf","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpvalqf86sl26sckjfLuf":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"title":"plain","typed":"typed value"},"files":{"upload":{"name":"note.txt","full_path":"note.txt","type":"text/plain","tmp_name":"/tmp/phpbvm5l4qogli2cwgR1ch","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpbvm5l4qogli2cwgR1ch":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"title":"plain","typed":"typed value"},"files":{"upload":{"name":"note.txt","full_path":"note.txt","type":"text/plain","tmp_name":"/tmp/php5dmue2ss1mi17HAeo6W","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php5dmue2ss1mi17HAeo6W":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"title":"plain","typed":"typed value"},"files":{"upload":{"name":"note.txt","full_path":"note.txt","type":"text/plain","tmp_name":"/tmp/phpvihcusakjlp8aHPQyYM","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpvihcusakjlp8aHPQyYM":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"title":"plain","typed":"typed value"},"files":{"upload":{"name":"note.txt","full_path":"note.txt","type":"text/plain","tmp_name":"/tmp/phpmolcnem6pn8pbLGQuBT","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpmolcnem6pn8pbLGQuBT":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"upload\":{\"name\":\"note.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload1718598939\"}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"{\"title\":\"plain\",\"typed\":\"typed value\"}"`<br>`temporary files` = `{"/tmp/upload1718598939":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"upload\":{\"name\":\"note.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload4003057154\"}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"{\"title\":\"plain\",\"typed\":\"typed value\"}"`<br>`temporary files` = `{"/tmp/upload4003057154":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"317 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"317 bytes"`<br>`temporary files` = `[]` |

### Results for `put-empty-filename`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpf6mif4lk860n4zRHP4f":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"","full_path":"","type":"","tmp_name":"","error":4,"size":0}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpvnb9v0laujdp93TBhPe":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"","full_path":"","type":"","tmp_name":"","error":4,"size":0}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phprs2ka83dpt6c7CG4Mip":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"","full_path":"","type":"","tmp_name":"","error":4,"size":0}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php4dgr2pnq67su5Vp3bnt":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"","full_path":"","type":"","tmp_name":"","error":4,"size":0}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpk1d0de92rln0fpg364v":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"","full_path":"","type":"","tmp_name":"","error":4,"size":0}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpdlc9ea7qk7b41RN8qMw":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"","full_path":"","type":"","tmp_name":"","error":4,"size":0}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php5j85en3pjhgqaGKJ5zK":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"","full_path":"","type":"","tmp_name":"","error":4,"size":0}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpvalqf86sl26sckjfLuf":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"","full_path":"","type":"","tmp_name":"","error":4,"size":0}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpbvm5l4qogli2cwgR1ch":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"","full_path":"","type":"","tmp_name":"","error":4,"size":0}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php5dmue2ss1mi17HAeo6W":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"","full_path":"","type":"","tmp_name":"","error":4,"size":0}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpvihcusakjlp8aHPQyYM":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"","full_path":"","type":"","tmp_name":"","error":4,"size":0}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpmolcnem6pn8pbLGQuBT":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"","full_path":"","type":"","tmp_name":"","error":4,"size":0}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload1718598939":"gone"}`<br>`payload body` = `"{\"after\":\"plain\",\"upload\":\"\"}"`<br>`temporary files` = `[]` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload4003057154":"gone"}`<br>`payload body` = `"{\"after\":\"plain\",\"upload\":\"\"}"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"197 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"197 bytes"`<br>`temporary files` = `[]` |

### Results for `put-empty-file`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"empty.txt","full_path":"empty.txt","type":"text/plain","tmp_name":"/tmp/phpaee5b3g9nvci5FYJfE5","error":0,"size":0}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpaee5b3g9nvci5FYJfE5":{"exists":true,"is_uploaded_file()":true,"bytes":0}}` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"empty.txt","full_path":"empty.txt","type":"text/plain","tmp_name":"/tmp/phpva9oant1esik2aT6cmP","error":0,"size":0}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpva9oant1esik2aT6cmP":{"exists":true,"is_uploaded_file()":true,"bytes":0}}` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"empty.txt","full_path":"empty.txt","type":"text/plain","tmp_name":"/tmp/php82hgidpjvhhl1b30IJY","error":0,"size":0}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php82hgidpjvhhl1b30IJY":{"exists":true,"is_uploaded_file()":true,"bytes":0}}` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"empty.txt","full_path":"empty.txt","type":"text/plain","tmp_name":"/tmp/phpi31mdojpvs474tqXp70","error":0,"size":0}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpi31mdojpvs474tqXp70":{"exists":true,"is_uploaded_file()":true,"bytes":0}}` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"empty.txt","full_path":"empty.txt","type":"text/plain","tmp_name":"/tmp/phppu0625t7u3gq05GNdRr","error":0,"size":0}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phppu0625t7u3gq05GNdRr":{"exists":true,"is_uploaded_file()":true,"bytes":0}}` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"empty.txt","full_path":"empty.txt","type":"text/plain","tmp_name":"/tmp/phpto6ogcs64e9kfB2UdN3","error":0,"size":0}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpto6ogcs64e9kfB2UdN3":{"exists":true,"is_uploaded_file()":true,"bytes":0}}` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"empty.txt","full_path":"empty.txt","type":"text/plain","tmp_name":"/tmp/phph6u47ahuaj7r7qlShsy","error":0,"size":0}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phph6u47ahuaj7r7qlShsy":{"exists":true,"is_uploaded_file()":true,"bytes":0}}` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"empty.txt","full_path":"empty.txt","type":"text/plain","tmp_name":"/tmp/phppos74t63q87v0RrmZTa","error":0,"size":0}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phppos74t63q87v0RrmZTa":{"exists":true,"is_uploaded_file()":true,"bytes":0}}` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"empty.txt","full_path":"empty.txt","type":"text/plain","tmp_name":"/tmp/phpfr964rr3ipv5fIhlcVb","error":0,"size":0}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpfr964rr3ipv5fIhlcVb":{"exists":true,"is_uploaded_file()":true,"bytes":0}}` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"empty.txt","full_path":"empty.txt","type":"text/plain","tmp_name":"/tmp/php0pr1fd6t63nk2iM5VaX","error":0,"size":0}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php0pr1fd6t63nk2iM5VaX":{"exists":true,"is_uploaded_file()":true,"bytes":0}}` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"empty.txt","full_path":"empty.txt","type":"text/plain","tmp_name":"/tmp/php3p7kt1e678r3fCv2oSO","error":0,"size":0}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php3p7kt1e678r3fCv2oSO":{"exists":true,"is_uploaded_file()":true,"bytes":0}}` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"empty.txt","full_path":"empty.txt","type":"text/plain","tmp_name":"/tmp/php447u0ec3f769b1bsKC8","error":0,"size":0}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php447u0ec3f769b1bsKC8":{"exists":true,"is_uploaded_file()":true,"bytes":0}}` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"upload\":{\"name\":\"empty.txt\",\"mime\":\"text/plain\",\"size\":0,\"error\":0,\"tmpName\":\"/tmp/upload1548619268\"}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"{\"after\":\"plain\"}"`<br>`temporary files` = `{"/tmp/upload1548619268":{"exists":true,"is_uploaded_file()":false,"bytes":0}}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"upload\":{\"name\":\"empty.txt\",\"mime\":\"text/plain\",\"size\":0,\"error\":0,\"tmpName\":\"/tmp/upload3286429171\"}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"{\"after\":\"plain\"}"`<br>`temporary files` = `{"/tmp/upload3286429171":{"exists":true,"is_uploaded_file()":false,"bytes":0}}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"192 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"192 bytes"`<br>`temporary files` = `[]` |

### Results for `put-no-name-field`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpaee5b3g9nvci5FYJfE5":"gone"}`<br>`request_parse_body()` = `{"threw":"RequestParseBodyException","message":"File Upload Mime headers garbled"}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpva9oant1esik2aT6cmP":"gone"}`<br>`request_parse_body()` = `{"threw":"RequestParseBodyException","message":"File Upload Mime headers garbled"}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php82hgidpjvhhl1b30IJY":"gone"}`<br>`request_parse_body()` = `{"threw":"RequestParseBodyException","message":"File Upload Mime headers garbled"}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpi31mdojpvs474tqXp70":"gone"}`<br>`request_parse_body()` = `{"threw":"RequestParseBodyException","message":"File Upload Mime headers garbled"}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phppu0625t7u3gq05GNdRr":"gone"}`<br>`request_parse_body()` = `{"threw":"RequestParseBodyException","message":"File Upload Mime headers garbled"}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpto6ogcs64e9kfB2UdN3":"gone"}`<br>`request_parse_body()` = `{"threw":"RequestParseBodyException","message":"File Upload Mime headers garbled"}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phph6u47ahuaj7r7qlShsy":"gone"}`<br>`request_parse_body()` = `{"threw":"RequestParseBodyException","message":"File Upload Mime headers garbled"}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phppos74t63q87v0RrmZTa":"gone"}`<br>`request_parse_body()` = `{"threw":"RequestParseBodyException","message":"File Upload Mime headers garbled"}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpfr964rr3ipv5fIhlcVb":"gone"}`<br>`request_parse_body()` = `{"threw":"RequestParseBodyException","message":"File Upload Mime headers garbled"}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php0pr1fd6t63nk2iM5VaX":"gone"}`<br>`request_parse_body()` = `{"threw":"RequestParseBodyException","message":"File Upload Mime headers garbled"}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php3p7kt1e678r3fCv2oSO":"gone"}`<br>`request_parse_body()` = `{"threw":"RequestParseBodyException","message":"File Upload Mime headers garbled"}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php447u0ec3f769b1bsKC8":"gone"}`<br>`request_parse_body()` = `{"threw":"RequestParseBodyException","message":"File Upload Mime headers garbled"}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload1548619268":"gone"}`<br>`payload body` = `"{\"after\":\"plain\"}"`<br>`temporary files` = `[]` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload3286429171":"gone"}`<br>`payload body` = `"{\"after\":\"plain\"}"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"137 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"137 bytes"`<br>`temporary files` = `[]` |

### Results for `put-no-name-file`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":[{"name":"orphan.txt","full_path":"orphan.txt","type":"text/plain","tmp_name":"/tmp/phpuvf50g6m247e0sFZA5f","error":0,"size":12}]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpuvf50g6m247e0sFZA5f":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":[{"name":"orphan.txt","full_path":"orphan.txt","type":"text/plain","tmp_name":"/tmp/php9d9jihin4jtjeKBpR1R","error":0,"size":12}]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php9d9jihin4jtjeKBpR1R":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":[{"name":"orphan.txt","full_path":"orphan.txt","type":"text/plain","tmp_name":"/tmp/phpe1cvkp5s87v72y2b3TF","error":0,"size":12}]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpe1cvkp5s87v72y2b3TF":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":[{"name":"orphan.txt","full_path":"orphan.txt","type":"text/plain","tmp_name":"/tmp/phpqdfqvc7bkf424LKeD8F","error":0,"size":12}]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpqdfqvc7bkf424LKeD8F":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":[{"name":"orphan.txt","full_path":"orphan.txt","type":"text/plain","tmp_name":"/tmp/phpmasblcjujkdifd1ri5L","error":0,"size":12}]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpmasblcjujkdifd1ri5L":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":[{"name":"orphan.txt","full_path":"orphan.txt","type":"text/plain","tmp_name":"/tmp/phpic7pg8uulhkgeiC7fU7","error":0,"size":12}]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpic7pg8uulhkgeiC7fU7":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":[{"name":"orphan.txt","full_path":"orphan.txt","type":"text/plain","tmp_name":"/tmp/phpbao5l4kn55ib7zg8z1W","error":0,"size":12}]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpbao5l4kn55ib7zg8z1W":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":[{"name":"orphan.txt","full_path":"orphan.txt","type":"text/plain","tmp_name":"/tmp/phpc9bqheltel3m5O8kywf","error":0,"size":12}]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpc9bqheltel3m5O8kywf":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":[{"name":"orphan.txt","full_path":"orphan.txt","type":"text/plain","tmp_name":"/tmp/phptrqneiepcq5i5m8rU8U","error":0,"size":12}]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phptrqneiepcq5i5m8rU8U":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":[{"name":"orphan.txt","full_path":"orphan.txt","type":"text/plain","tmp_name":"/tmp/phpcmmoakkljitq4qc69lB","error":0,"size":12}]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpcmmoakkljitq4qc69lB":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":[{"name":"orphan.txt","full_path":"orphan.txt","type":"text/plain","tmp_name":"/tmp/php55818682hs8j66GHVO6","error":0,"size":12}]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php55818682hs8j66GHVO6":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":[{"name":"orphan.txt","full_path":"orphan.txt","type":"text/plain","tmp_name":"/tmp/phpcimj0hb5ogb45KZXM5c","error":0,"size":12}]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpcimj0hb5ogb45KZXM5c":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"{\"after\":\"plain\"}"`<br>`temporary files` = `[]` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"{\"after\":\"plain\"}"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"190 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"190 bytes"`<br>`temporary files` = `[]` |

### Results for `put-field-and-file`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpuvf50g6m247e0sFZA5f":"gone"}`<br>`request_parse_body()` = `{"fields":{"x":"text"},"files":{"x":{"name":"x.txt","full_path":"x.txt","type":"text/plain","tmp_name":"/tmp/phpdp5c24a5e5s42Rr71ag","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpdp5c24a5e5s42Rr71ag":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php9d9jihin4jtjeKBpR1R":"gone"}`<br>`request_parse_body()` = `{"fields":{"x":"text"},"files":{"x":{"name":"x.txt","full_path":"x.txt","type":"text/plain","tmp_name":"/tmp/phpuqmor82s7lit9jbhyqx","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpuqmor82s7lit9jbhyqx":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpe1cvkp5s87v72y2b3TF":"gone"}`<br>`request_parse_body()` = `{"fields":{"x":"text"},"files":{"x":{"name":"x.txt","full_path":"x.txt","type":"text/plain","tmp_name":"/tmp/phpjt3ecmovsijveBaYmW9","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpjt3ecmovsijveBaYmW9":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpqdfqvc7bkf424LKeD8F":"gone"}`<br>`request_parse_body()` = `{"fields":{"x":"text"},"files":{"x":{"name":"x.txt","full_path":"x.txt","type":"text/plain","tmp_name":"/tmp/php3p28s7ft68uid7QQeLr","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php3p28s7ft68uid7QQeLr":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpmasblcjujkdifd1ri5L":"gone"}`<br>`request_parse_body()` = `{"fields":{"x":"text"},"files":{"x":{"name":"x.txt","full_path":"x.txt","type":"text/plain","tmp_name":"/tmp/phpei9vaoajdkje5kHpv34","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpei9vaoajdkje5kHpv34":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpic7pg8uulhkgeiC7fU7":"gone"}`<br>`request_parse_body()` = `{"fields":{"x":"text"},"files":{"x":{"name":"x.txt","full_path":"x.txt","type":"text/plain","tmp_name":"/tmp/phpoeioc9u2lfea6lZy5bQ","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpoeioc9u2lfea6lZy5bQ":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpbao5l4kn55ib7zg8z1W":"gone"}`<br>`request_parse_body()` = `{"fields":{"x":"text"},"files":{"x":{"name":"x.txt","full_path":"x.txt","type":"text/plain","tmp_name":"/tmp/phps2gdp3qoo0refHEipng","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phps2gdp3qoo0refHEipng":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpc9bqheltel3m5O8kywf":"gone"}`<br>`request_parse_body()` = `{"fields":{"x":"text"},"files":{"x":{"name":"x.txt","full_path":"x.txt","type":"text/plain","tmp_name":"/tmp/php282tahufu1p387ENX2J","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php282tahufu1p387ENX2J":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phptrqneiepcq5i5m8rU8U":"gone"}`<br>`request_parse_body()` = `{"fields":{"x":"text"},"files":{"x":{"name":"x.txt","full_path":"x.txt","type":"text/plain","tmp_name":"/tmp/phpitufqk5ji8gf1GQfyIo","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpitufqk5ji8gf1GQfyIo":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpcmmoakkljitq4qc69lB":"gone"}`<br>`request_parse_body()` = `{"fields":{"x":"text"},"files":{"x":{"name":"x.txt","full_path":"x.txt","type":"text/plain","tmp_name":"/tmp/php2ojjgka9m0ci9lbFdFB","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php2ojjgka9m0ci9lbFdFB":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php55818682hs8j66GHVO6":"gone"}`<br>`request_parse_body()` = `{"fields":{"x":"text"},"files":{"x":{"name":"x.txt","full_path":"x.txt","type":"text/plain","tmp_name":"/tmp/php6d2nen97ttilev77Eqp","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php6d2nen97ttilev77Eqp":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpcimj0hb5ogb45KZXM5c":"gone"}`<br>`request_parse_body()` = `{"fields":{"x":"text"},"files":{"x":{"name":"x.txt","full_path":"x.txt","type":"text/plain","tmp_name":"/tmp/phpffvmu3090ubo8EgYz7R","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpffvmu3090ubo8EgYz7R":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"x\":{\"name\":\"x.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload4293284117\"}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"{\"x\":\"text\"}"`<br>`temporary files` = `{"/tmp/upload4293284117":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"x\":{\"name\":\"x.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload2509405425\"}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"{\"x\":\"text\"}"`<br>`temporary files` = `{"/tmp/upload2509405425":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"190 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"190 bytes"`<br>`temporary files` = `[]` |

### Results for `put-repeated`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpdp5c24a5e5s42Rr71ag":"gone"}`<br>`request_parse_body()` = `{"fields":{"r":"2"},"files":{"r":{"name":"2.txt","full_path":"2.txt","type":"text/plain","tmp_name":"/tmp/phpnr4o28ha5686dDqfLdE","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpnr4o28ha5686dDqfLdE":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"r":"2"}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpuqmor82s7lit9jbhyqx":"gone"}`<br>`request_parse_body()` = `{"fields":{"r":"2"},"files":{"r":{"name":"2.txt","full_path":"2.txt","type":"text/plain","tmp_name":"/tmp/phpebbkjg6bogpu5d931tk","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpebbkjg6bogpu5d931tk":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"r":"2"}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpjt3ecmovsijveBaYmW9":"gone"}`<br>`request_parse_body()` = `{"fields":{"r":"2"},"files":{"r":{"name":"2.txt","full_path":"2.txt","type":"text/plain","tmp_name":"/tmp/php667ro1f92dj92TSs01Z","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php667ro1f92dj92TSs01Z":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"r":"2"}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php3p28s7ft68uid7QQeLr":"gone"}`<br>`request_parse_body()` = `{"fields":{"r":"2"},"files":{"r":{"name":"2.txt","full_path":"2.txt","type":"text/plain","tmp_name":"/tmp/phpeklqg5invnj21UaVQK4","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpeklqg5invnj21UaVQK4":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"r":"2"}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpei9vaoajdkje5kHpv34":"gone"}`<br>`request_parse_body()` = `{"fields":{"r":"2"},"files":{"r":{"name":"2.txt","full_path":"2.txt","type":"text/plain","tmp_name":"/tmp/phpkgfp8v2vvc1938p4jLW","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpkgfp8v2vvc1938p4jLW":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"r":"2"}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpoeioc9u2lfea6lZy5bQ":"gone"}`<br>`request_parse_body()` = `{"fields":{"r":"2"},"files":{"r":{"name":"2.txt","full_path":"2.txt","type":"text/plain","tmp_name":"/tmp/phpi2jljbtretai2S9GqmJ","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpi2jljbtretai2S9GqmJ":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"r":"2"}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phps2gdp3qoo0refHEipng":"gone"}`<br>`request_parse_body()` = `{"fields":{"r":"2"},"files":{"r":{"name":"2.txt","full_path":"2.txt","type":"text/plain","tmp_name":"/tmp/phpvm93csudvfv8cACydRE","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpvm93csudvfv8cACydRE":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"r":"2"}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php282tahufu1p387ENX2J":"gone"}`<br>`request_parse_body()` = `{"fields":{"r":"2"},"files":{"r":{"name":"2.txt","full_path":"2.txt","type":"text/plain","tmp_name":"/tmp/phpcc2la7btb5tnahMU9Lp","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpcc2la7btb5tnahMU9Lp":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"r":"2"}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpitufqk5ji8gf1GQfyIo":"gone"}`<br>`request_parse_body()` = `{"fields":{"r":"2"},"files":{"r":{"name":"2.txt","full_path":"2.txt","type":"text/plain","tmp_name":"/tmp/phpo1hah8k4b67k0HC5SRY","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpo1hah8k4b67k0HC5SRY":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"r":"2"}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php2ojjgka9m0ci9lbFdFB":"gone"}`<br>`request_parse_body()` = `{"fields":{"r":"2"},"files":{"r":{"name":"2.txt","full_path":"2.txt","type":"text/plain","tmp_name":"/tmp/phpckgbed9dntgbf3pY7Gf","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpckgbed9dntgbf3pY7Gf":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"r":"2"}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php6d2nen97ttilev77Eqp":"gone"}`<br>`request_parse_body()` = `{"fields":{"r":"2"},"files":{"r":{"name":"2.txt","full_path":"2.txt","type":"text/plain","tmp_name":"/tmp/phpj0vsbm1fqnvg7WxLC4M","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpj0vsbm1fqnvg7WxLC4M":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"r":"2"}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpffvmu3090ubo8EgYz7R":"gone"}`<br>`request_parse_body()` = `{"fields":{"r":"2"},"files":{"r":{"name":"2.txt","full_path":"2.txt","type":"text/plain","tmp_name":"/tmp/phpt0h4ma5g2311ahbyO86","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpt0h4ma5g2311ahbyO86":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"r":"2"}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"r\":{\"name\":\"1.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload3626446081\"}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload4293284117":"gone"}`<br>`payload body` = `"{\"r\":\"2\"}"`<br>`temporary files` = `{"/tmp/upload3626446081":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"r\":{\"name\":\"1.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload1842192538\"}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload2509405425":"gone"}`<br>`payload body` = `"{\"r\":\"2\"}"`<br>`temporary files` = `{"/tmp/upload1842192538":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"360 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"360 bytes"`<br>`temporary files` = `[]` |

### Results for `put-list-two`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpnr4o28ha5686dDqfLdE":"gone"}`<br>`request_parse_body()` = `{"fields":{"photos":["1","2"]},"files":{"photos":{"name":["1.txt","2.txt"],"full_path":["1.txt","2.txt"],"type":["text/plain","text/plain"],"tmp_name":["/tmp/phpcovvo219gt7v8aRvWM6","/tmp/phpctfk1l98ngdu9yho2SY"],"error":[0,0],"size":[12,12]}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpcovvo219gt7v8aRvWM6":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpctfk1l98ngdu9yho2SY":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"photos":["1","2"]}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpebbkjg6bogpu5d931tk":"gone"}`<br>`request_parse_body()` = `{"fields":{"photos":["1","2"]},"files":{"photos":{"name":["1.txt","2.txt"],"full_path":["1.txt","2.txt"],"type":["text/plain","text/plain"],"tmp_name":["/tmp/phpv8aoslaufdqp3dVLmVy","/tmp/phphbej2p33fuqf2Qr6Sos"],"error":[0,0],"size":[12,12]}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpv8aoslaufdqp3dVLmVy":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phphbej2p33fuqf2Qr6Sos":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"photos":["1","2"]}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php667ro1f92dj92TSs01Z":"gone"}`<br>`request_parse_body()` = `{"fields":{"photos":["1","2"]},"files":{"photos":{"name":["1.txt","2.txt"],"full_path":["1.txt","2.txt"],"type":["text/plain","text/plain"],"tmp_name":["/tmp/phpevthvfg1gono2ASMStY","/tmp/phpv16ddugg87pfcvnoE2M"],"error":[0,0],"size":[12,12]}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpevthvfg1gono2ASMStY":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpv16ddugg87pfcvnoE2M":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"photos":["1","2"]}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpeklqg5invnj21UaVQK4":"gone"}`<br>`request_parse_body()` = `{"fields":{"photos":["1","2"]},"files":{"photos":{"name":["1.txt","2.txt"],"full_path":["1.txt","2.txt"],"type":["text/plain","text/plain"],"tmp_name":["/tmp/phpssn7k9sg7airc8pIZvj","/tmp/php9l18cdv00fgm119fdND"],"error":[0,0],"size":[12,12]}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpssn7k9sg7airc8pIZvj":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/php9l18cdv00fgm119fdND":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"photos":["1","2"]}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpkgfp8v2vvc1938p4jLW":"gone"}`<br>`request_parse_body()` = `{"fields":{"photos":["1","2"]},"files":{"photos":{"name":["1.txt","2.txt"],"full_path":["1.txt","2.txt"],"type":["text/plain","text/plain"],"tmp_name":["/tmp/php49mcndhtm7judLx8UOc","/tmp/phpp9mv1hjqbnqt01KIiRQ"],"error":[0,0],"size":[12,12]}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php49mcndhtm7judLx8UOc":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpp9mv1hjqbnqt01KIiRQ":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"photos":["1","2"]}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpi2jljbtretai2S9GqmJ":"gone"}`<br>`request_parse_body()` = `{"fields":{"photos":["1","2"]},"files":{"photos":{"name":["1.txt","2.txt"],"full_path":["1.txt","2.txt"],"type":["text/plain","text/plain"],"tmp_name":["/tmp/phpjhd4otinm56u3r8I3WR","/tmp/php592mi0ad0gukbp6eWy2"],"error":[0,0],"size":[12,12]}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpjhd4otinm56u3r8I3WR":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/php592mi0ad0gukbp6eWy2":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"photos":["1","2"]}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpvm93csudvfv8cACydRE":"gone"}`<br>`request_parse_body()` = `{"fields":{"photos":["1","2"]},"files":{"photos":{"name":["1.txt","2.txt"],"full_path":["1.txt","2.txt"],"type":["text/plain","text/plain"],"tmp_name":["/tmp/phps7754q0f8q033BEGgT6","/tmp/php7ml975oskoiteXg3zNl"],"error":[0,0],"size":[12,12]}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phps7754q0f8q033BEGgT6":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/php7ml975oskoiteXg3zNl":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"photos":["1","2"]}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpcc2la7btb5tnahMU9Lp":"gone"}`<br>`request_parse_body()` = `{"fields":{"photos":["1","2"]},"files":{"photos":{"name":["1.txt","2.txt"],"full_path":["1.txt","2.txt"],"type":["text/plain","text/plain"],"tmp_name":["/tmp/php0crqjg15g3dndGOvsZq","/tmp/phpc3fe1s0hb449fc1Kleq"],"error":[0,0],"size":[12,12]}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php0crqjg15g3dndGOvsZq":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpc3fe1s0hb449fc1Kleq":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"photos":["1","2"]}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpo1hah8k4b67k0HC5SRY":"gone"}`<br>`request_parse_body()` = `{"fields":{"photos":["1","2"]},"files":{"photos":{"name":["1.txt","2.txt"],"full_path":["1.txt","2.txt"],"type":["text/plain","text/plain"],"tmp_name":["/tmp/php7sq9ngq1hu6vbVir2dF","/tmp/phpddl4juej1or0aupSMVi"],"error":[0,0],"size":[12,12]}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php7sq9ngq1hu6vbVir2dF":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpddl4juej1or0aupSMVi":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"photos":["1","2"]}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpckgbed9dntgbf3pY7Gf":"gone"}`<br>`request_parse_body()` = `{"fields":{"photos":["1","2"]},"files":{"photos":{"name":["1.txt","2.txt"],"full_path":["1.txt","2.txt"],"type":["text/plain","text/plain"],"tmp_name":["/tmp/php7j0fa4df8mdd5h2Qu2W","/tmp/phpnp2umcgbpmdm5F6AS8B"],"error":[0,0],"size":[12,12]}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php7j0fa4df8mdd5h2Qu2W":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpnp2umcgbpmdm5F6AS8B":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"photos":["1","2"]}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpj0vsbm1fqnvg7WxLC4M":"gone"}`<br>`request_parse_body()` = `{"fields":{"photos":["1","2"]},"files":{"photos":{"name":["1.txt","2.txt"],"full_path":["1.txt","2.txt"],"type":["text/plain","text/plain"],"tmp_name":["/tmp/phpf7m03vctob5c2XNiIPq","/tmp/phpi1v022e73pr45SgYcF8"],"error":[0,0],"size":[12,12]}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpf7m03vctob5c2XNiIPq":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpi1v022e73pr45SgYcF8":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"photos":["1","2"]}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpt0h4ma5g2311ahbyO86":"gone"}`<br>`request_parse_body()` = `{"fields":{"photos":["1","2"]},"files":{"photos":{"name":["1.txt","2.txt"],"full_path":["1.txt","2.txt"],"type":["text/plain","text/plain"],"tmp_name":["/tmp/phple5j90su6pg15dXWiwM","/tmp/php2pmg415n8o488sXeMnl"],"error":[0,0],"size":[12,12]}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phple5j90su6pg15dXWiwM":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/php2pmg415n8o488sXeMnl":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"photos":["1","2"]}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"photos\":[{\"name\":\"1.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload1701648168\"},{\"name\":\"2.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload1706387886\"}]}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload3626446081":"gone"}`<br>`payload body` = `"{\"photos\":[\"1\",\"2\"]}"`<br>`temporary files` = `{"/tmp/upload1701648168":{"exists":true,"is_uploaded_file()":false,"bytes":12},"/tmp/upload1706387886":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"photos\":[{\"name\":\"1.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload1376400698\"},{\"name\":\"2.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload510462141\"}]}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload1842192538":"gone"}`<br>`payload body` = `"{\"photos\":[\"1\",\"2\"]}"`<br>`temporary files` = `{"/tmp/upload1376400698":{"exists":true,"is_uploaded_file()":false,"bytes":12},"/tmp/upload510462141":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"388 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"388 bytes"`<br>`temporary files` = `[]` |

### Results for `put-list-three`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpcovvo219gt7v8aRvWM6":"gone","/tmp/phpctfk1l98ngdu9yho2SY":"gone"}`<br>`request_parse_body()` = `{"fields":{"photos":["1","2","3"]},"files":{"photos":{"name":["1.txt","2.txt","3.txt"],"full_path":["1.txt","2.txt","3.txt"],"type":["text/plain","text/plain","text/plain"],"tmp_name":["/tmp/phpolp9458jp6gb3obelWh","/tmp/phpg66f5kuu4g639M2T36u","/tmp/php7h1d3rgv3cpl1Dvh1Ep"],"error":[0,0,0],"size":[12,12,12]}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpolp9458jp6gb3obelWh":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpg66f5kuu4g639M2T36u":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/php7h1d3rgv3cpl1Dvh1Ep":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"photos":["1","2","3"]}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpv8aoslaufdqp3dVLmVy":"gone","/tmp/phphbej2p33fuqf2Qr6Sos":"gone"}`<br>`request_parse_body()` = `{"fields":{"photos":["1","2","3"]},"files":{"photos":{"name":["1.txt","2.txt","3.txt"],"full_path":["1.txt","2.txt","3.txt"],"type":["text/plain","text/plain","text/plain"],"tmp_name":["/tmp/phpcknls569i76d6b0cNwj","/tmp/phpbd6q0g6ii7376zVaasz","/tmp/phpb6uggqbv30rdbGB3poK"],"error":[0,0,0],"size":[12,12,12]}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpcknls569i76d6b0cNwj":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpbd6q0g6ii7376zVaasz":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpb6uggqbv30rdbGB3poK":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"photos":["1","2","3"]}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpevthvfg1gono2ASMStY":"gone","/tmp/phpv16ddugg87pfcvnoE2M":"gone"}`<br>`request_parse_body()` = `{"fields":{"photos":["1","2","3"]},"files":{"photos":{"name":["1.txt","2.txt","3.txt"],"full_path":["1.txt","2.txt","3.txt"],"type":["text/plain","text/plain","text/plain"],"tmp_name":["/tmp/phpdjnq0prvee707d5bLrt","/tmp/phpocanff2igd8k2IYoAEH","/tmp/phpvgrph6na9ldbbwU3PQZ"],"error":[0,0,0],"size":[12,12,12]}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpdjnq0prvee707d5bLrt":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpocanff2igd8k2IYoAEH":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpvgrph6na9ldbbwU3PQZ":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"photos":["1","2","3"]}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpssn7k9sg7airc8pIZvj":"gone","/tmp/php9l18cdv00fgm119fdND":"gone"}`<br>`request_parse_body()` = `{"fields":{"photos":["1","2","3"]},"files":{"photos":{"name":["1.txt","2.txt","3.txt"],"full_path":["1.txt","2.txt","3.txt"],"type":["text/plain","text/plain","text/plain"],"tmp_name":["/tmp/php6u59un88rpl38qYkmfw","/tmp/php2dmf05mtnt3da16Mcab","/tmp/phpt9ram0pqtf5kcBInlrP"],"error":[0,0,0],"size":[12,12,12]}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php6u59un88rpl38qYkmfw":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/php2dmf05mtnt3da16Mcab":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpt9ram0pqtf5kcBInlrP":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"photos":["1","2","3"]}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php49mcndhtm7judLx8UOc":"gone","/tmp/phpp9mv1hjqbnqt01KIiRQ":"gone"}`<br>`request_parse_body()` = `{"fields":{"photos":["1","2","3"]},"files":{"photos":{"name":["1.txt","2.txt","3.txt"],"full_path":["1.txt","2.txt","3.txt"],"type":["text/plain","text/plain","text/plain"],"tmp_name":["/tmp/phpq1qn7lerpb92felKi9k","/tmp/phpu2qculv8o5ts4TdyGbQ","/tmp/php2uqjnd7uk0ptbGNdutm"],"error":[0,0,0],"size":[12,12,12]}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpq1qn7lerpb92felKi9k":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpu2qculv8o5ts4TdyGbQ":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/php2uqjnd7uk0ptbGNdutm":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"photos":["1","2","3"]}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpjhd4otinm56u3r8I3WR":"gone","/tmp/php592mi0ad0gukbp6eWy2":"gone"}`<br>`request_parse_body()` = `{"fields":{"photos":["1","2","3"]},"files":{"photos":{"name":["1.txt","2.txt","3.txt"],"full_path":["1.txt","2.txt","3.txt"],"type":["text/plain","text/plain","text/plain"],"tmp_name":["/tmp/phpmuajvtm55v8bd3eKKPC","/tmp/phpee30o769df384IgwHc2","/tmp/phpfdvgm6587q419j6xJRe"],"error":[0,0,0],"size":[12,12,12]}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpmuajvtm55v8bd3eKKPC":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpee30o769df384IgwHc2":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpfdvgm6587q419j6xJRe":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"photos":["1","2","3"]}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phps7754q0f8q033BEGgT6":"gone","/tmp/php7ml975oskoiteXg3zNl":"gone"}`<br>`request_parse_body()` = `{"fields":{"photos":["1","2","3"]},"files":{"photos":{"name":["1.txt","2.txt","3.txt"],"full_path":["1.txt","2.txt","3.txt"],"type":["text/plain","text/plain","text/plain"],"tmp_name":["/tmp/phps0r8k4ta49m60svnazG","/tmp/php0u37i40jckfmbcQwFTP","/tmp/php1rb52ul1mvn95j2CEkd"],"error":[0,0,0],"size":[12,12,12]}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phps0r8k4ta49m60svnazG":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/php0u37i40jckfmbcQwFTP":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/php1rb52ul1mvn95j2CEkd":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"photos":["1","2","3"]}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php0crqjg15g3dndGOvsZq":"gone","/tmp/phpc3fe1s0hb449fc1Kleq":"gone"}`<br>`request_parse_body()` = `{"fields":{"photos":["1","2","3"]},"files":{"photos":{"name":["1.txt","2.txt","3.txt"],"full_path":["1.txt","2.txt","3.txt"],"type":["text/plain","text/plain","text/plain"],"tmp_name":["/tmp/phprkk8cj5b2ucdeOaUV4c","/tmp/php2j6hdoo0rpcb0DVN3Bk","/tmp/phpcn4no47fpj9t5BaORCW"],"error":[0,0,0],"size":[12,12,12]}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phprkk8cj5b2ucdeOaUV4c":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/php2j6hdoo0rpcb0DVN3Bk":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpcn4no47fpj9t5BaORCW":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"photos":["1","2","3"]}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php7sq9ngq1hu6vbVir2dF":"gone","/tmp/phpddl4juej1or0aupSMVi":"gone"}`<br>`request_parse_body()` = `{"fields":{"photos":["1","2","3"]},"files":{"photos":{"name":["1.txt","2.txt","3.txt"],"full_path":["1.txt","2.txt","3.txt"],"type":["text/plain","text/plain","text/plain"],"tmp_name":["/tmp/php0psi564rte712joMP7s","/tmp/php1ks19vaj85hh7IBHdzF","/tmp/php27os3u5gbumr75gsGwh"],"error":[0,0,0],"size":[12,12,12]}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php0psi564rte712joMP7s":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/php1ks19vaj85hh7IBHdzF":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/php27os3u5gbumr75gsGwh":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"photos":["1","2","3"]}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php7j0fa4df8mdd5h2Qu2W":"gone","/tmp/phpnp2umcgbpmdm5F6AS8B":"gone"}`<br>`request_parse_body()` = `{"fields":{"photos":["1","2","3"]},"files":{"photos":{"name":["1.txt","2.txt","3.txt"],"full_path":["1.txt","2.txt","3.txt"],"type":["text/plain","text/plain","text/plain"],"tmp_name":["/tmp/phpl1num9novbc8eKfKWrO","/tmp/phplnpasda912m2abm54tW","/tmp/php71mfp79i105k4MJrkoY"],"error":[0,0,0],"size":[12,12,12]}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpl1num9novbc8eKfKWrO":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phplnpasda912m2abm54tW":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/php71mfp79i105k4MJrkoY":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"photos":["1","2","3"]}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpf7m03vctob5c2XNiIPq":"gone","/tmp/phpi1v022e73pr45SgYcF8":"gone"}`<br>`request_parse_body()` = `{"fields":{"photos":["1","2","3"]},"files":{"photos":{"name":["1.txt","2.txt","3.txt"],"full_path":["1.txt","2.txt","3.txt"],"type":["text/plain","text/plain","text/plain"],"tmp_name":["/tmp/phpbq61na4ett6beHf0u3n","/tmp/phpsqegfldga96i0DnV5Uo","/tmp/phpcp00hmp8amsofwmWMRP"],"error":[0,0,0],"size":[12,12,12]}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpbq61na4ett6beHf0u3n":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpsqegfldga96i0DnV5Uo":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpcp00hmp8amsofwmWMRP":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"photos":["1","2","3"]}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phple5j90su6pg15dXWiwM":"gone","/tmp/php2pmg415n8o488sXeMnl":"gone"}`<br>`request_parse_body()` = `{"fields":{"photos":["1","2","3"]},"files":{"photos":{"name":["1.txt","2.txt","3.txt"],"full_path":["1.txt","2.txt","3.txt"],"type":["text/plain","text/plain","text/plain"],"tmp_name":["/tmp/phpkdbvnvfmq2crejccs8c","/tmp/php0egjgr7m60pkaiFkrud","/tmp/php61s0t7ritb2t5lSxZmF"],"error":[0,0,0],"size":[12,12,12]}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpkdbvnvfmq2crejccs8c":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/php0egjgr7m60pkaiFkrud":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/php61s0t7ritb2t5lSxZmF":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"photos":["1","2","3"]}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"photos\":[{\"name\":\"1.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload302873446\"},{\"name\":\"2.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload292678790\"},{\"name\":\"3.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload1011382846\"}]}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload1701648168":"gone","/tmp/upload1706387886":"gone"}`<br>`payload body` = `"{\"photos\":[\"1\",\"2\",\"3\"]}"`<br>`temporary files` = `{"/tmp/upload302873446":{"exists":true,"is_uploaded_file()":false,"bytes":12},"/tmp/upload292678790":{"exists":true,"is_uploaded_file()":false,"bytes":12},"/tmp/upload1011382846":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"photos\":[{\"name\":\"1.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload2197726603\"},{\"name\":\"2.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload3727450191\"},{\"name\":\"3.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload2256199399\"}]}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload1376400698":"gone","/tmp/upload510462141":"gone"}`<br>`payload body` = `"{\"photos\":[\"1\",\"2\",\"3\"]}"`<br>`temporary files` = `{"/tmp/upload2197726603":{"exists":true,"is_uploaded_file()":false,"bytes":12},"/tmp/upload3727450191":{"exists":true,"is_uploaded_file()":false,"bytes":12},"/tmp/upload2256199399":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"575 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"575 bytes"`<br>`temporary files` = `[]` |

### Results for `put-nested`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpolp9458jp6gb3obelWh":"gone","/tmp/phpg66f5kuu4g639M2T36u":"gone","/tmp/php7h1d3rgv3cpl1Dvh1Ep":"gone"}`<br>`request_parse_body()` = `{"fields":{"doc":{"a":{"b":"1"}},"d":{"e":{"f":{"g":{"h":"2"}}}}},"files":{"doc":{"name":{"a":{"b":"1.txt"}},"full_path":{"a":{"b":"1.txt"}},"type":{"a":{"b":"text/plain"}},"tmp_name":{"a":{"b":"/tmp/phpkr31baistrvgeFWjzC8"}},"error":{"a":{"b":0}},"size":{"a":{"b":12}}},"d":{"name":{"e":{"f":{"g":{"h":"2.txt"}}}},"full_path":{"e":{"f":{"g":{"h":"2.txt"}}}},"type":{"e":{"f":{"g":{"h":"text/plain"}}}},"tmp_name":{"e":{"f":{"g":{"h":"/tmp/phpnob5c4v93nabc1OWTYK"}}}},"error":{"e":{"f":{"g":{"h":0}}}},"size":{"e":{"f":{"g":{"h":12}}}}}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpkr31baistrvgeFWjzC8":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpnob5c4v93nabc1OWTYK":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"doc":{"a":{"b":"1"}},"d":{"e":{"f":{"g":{"h":"2"}}}}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpcknls569i76d6b0cNwj":"gone","/tmp/phpbd6q0g6ii7376zVaasz":"gone","/tmp/phpb6uggqbv30rdbGB3poK":"gone"}`<br>`request_parse_body()` = `{"fields":{"doc":{"a":{"b":"1"}},"d":{"e":{"f":{"g":{"h":"2"}}}}},"files":{"doc":{"name":{"a":{"b":"1.txt"}},"full_path":{"a":{"b":"1.txt"}},"type":{"a":{"b":"text/plain"}},"tmp_name":{"a":{"b":"/tmp/phpctq5iqd6a9u6bQ6Qwfn"}},"error":{"a":{"b":0}},"size":{"a":{"b":12}}},"d":{"name":{"e":{"f":{"g":{"h":"2.txt"}}}},"full_path":{"e":{"f":{"g":{"h":"2.txt"}}}},"type":{"e":{"f":{"g":{"h":"text/plain"}}}},"tmp_name":{"e":{"f":{"g":{"h":"/tmp/php983aiv381mp7cGlNhYm"}}}},"error":{"e":{"f":{"g":{"h":0}}}},"size":{"e":{"f":{"g":{"h":12}}}}}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpctq5iqd6a9u6bQ6Qwfn":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/php983aiv381mp7cGlNhYm":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"doc":{"a":{"b":"1"}},"d":{"e":{"f":{"g":{"h":"2"}}}}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpdjnq0prvee707d5bLrt":"gone","/tmp/phpocanff2igd8k2IYoAEH":"gone","/tmp/phpvgrph6na9ldbbwU3PQZ":"gone"}`<br>`request_parse_body()` = `{"fields":{"doc":{"a":{"b":"1"}},"d":{"e":{"f":{"g":{"h":"2"}}}}},"files":{"doc":{"name":{"a":{"b":"1.txt"}},"full_path":{"a":{"b":"1.txt"}},"type":{"a":{"b":"text/plain"}},"tmp_name":{"a":{"b":"/tmp/phpdi0dk9rgssri7yaCIS3"}},"error":{"a":{"b":0}},"size":{"a":{"b":12}}},"d":{"name":{"e":{"f":{"g":{"h":"2.txt"}}}},"full_path":{"e":{"f":{"g":{"h":"2.txt"}}}},"type":{"e":{"f":{"g":{"h":"text/plain"}}}},"tmp_name":{"e":{"f":{"g":{"h":"/tmp/phpg6d4thih3mcscv1opD3"}}}},"error":{"e":{"f":{"g":{"h":0}}}},"size":{"e":{"f":{"g":{"h":12}}}}}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpdi0dk9rgssri7yaCIS3":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpg6d4thih3mcscv1opD3":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"doc":{"a":{"b":"1"}},"d":{"e":{"f":{"g":{"h":"2"}}}}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php6u59un88rpl38qYkmfw":"gone","/tmp/php2dmf05mtnt3da16Mcab":"gone","/tmp/phpt9ram0pqtf5kcBInlrP":"gone"}`<br>`request_parse_body()` = `{"fields":{"doc":{"a":{"b":"1"}},"d":{"e":{"f":{"g":{"h":"2"}}}}},"files":{"doc":{"name":{"a":{"b":"1.txt"}},"full_path":{"a":{"b":"1.txt"}},"type":{"a":{"b":"text/plain"}},"tmp_name":{"a":{"b":"/tmp/php852vbg9t86g34U6Hiks"}},"error":{"a":{"b":0}},"size":{"a":{"b":12}}},"d":{"name":{"e":{"f":{"g":{"h":"2.txt"}}}},"full_path":{"e":{"f":{"g":{"h":"2.txt"}}}},"type":{"e":{"f":{"g":{"h":"text/plain"}}}},"tmp_name":{"e":{"f":{"g":{"h":"/tmp/phphlhqu463llbscQ6FQNs"}}}},"error":{"e":{"f":{"g":{"h":0}}}},"size":{"e":{"f":{"g":{"h":12}}}}}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php852vbg9t86g34U6Hiks":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phphlhqu463llbscQ6FQNs":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"doc":{"a":{"b":"1"}},"d":{"e":{"f":{"g":{"h":"2"}}}}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpq1qn7lerpb92felKi9k":"gone","/tmp/phpu2qculv8o5ts4TdyGbQ":"gone","/tmp/php2uqjnd7uk0ptbGNdutm":"gone"}`<br>`request_parse_body()` = `{"fields":{"doc":{"a":{"b":"1"}},"d":{"e":{"f":{"g":{"h":"2"}}}}},"files":{"doc":{"name":{"a":{"b":"1.txt"}},"full_path":{"a":{"b":"1.txt"}},"type":{"a":{"b":"text/plain"}},"tmp_name":{"a":{"b":"/tmp/phpkipo8nv0h0ts5kZnTtA"}},"error":{"a":{"b":0}},"size":{"a":{"b":12}}},"d":{"name":{"e":{"f":{"g":{"h":"2.txt"}}}},"full_path":{"e":{"f":{"g":{"h":"2.txt"}}}},"type":{"e":{"f":{"g":{"h":"text/plain"}}}},"tmp_name":{"e":{"f":{"g":{"h":"/tmp/phprjck98pltfof56qJO5c"}}}},"error":{"e":{"f":{"g":{"h":0}}}},"size":{"e":{"f":{"g":{"h":12}}}}}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpkipo8nv0h0ts5kZnTtA":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phprjck98pltfof56qJO5c":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"doc":{"a":{"b":"1"}},"d":{"e":{"f":{"g":{"h":"2"}}}}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpmuajvtm55v8bd3eKKPC":"gone","/tmp/phpee30o769df384IgwHc2":"gone","/tmp/phpfdvgm6587q419j6xJRe":"gone"}`<br>`request_parse_body()` = `{"fields":{"doc":{"a":{"b":"1"}},"d":{"e":{"f":{"g":{"h":"2"}}}}},"files":{"doc":{"name":{"a":{"b":"1.txt"}},"full_path":{"a":{"b":"1.txt"}},"type":{"a":{"b":"text/plain"}},"tmp_name":{"a":{"b":"/tmp/phpopp34h81mpsa3qfwIWA"}},"error":{"a":{"b":0}},"size":{"a":{"b":12}}},"d":{"name":{"e":{"f":{"g":{"h":"2.txt"}}}},"full_path":{"e":{"f":{"g":{"h":"2.txt"}}}},"type":{"e":{"f":{"g":{"h":"text/plain"}}}},"tmp_name":{"e":{"f":{"g":{"h":"/tmp/phpgqdm3vfj5oht0URRTSB"}}}},"error":{"e":{"f":{"g":{"h":0}}}},"size":{"e":{"f":{"g":{"h":12}}}}}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpopp34h81mpsa3qfwIWA":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpgqdm3vfj5oht0URRTSB":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"doc":{"a":{"b":"1"}},"d":{"e":{"f":{"g":{"h":"2"}}}}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phps0r8k4ta49m60svnazG":"gone","/tmp/php0u37i40jckfmbcQwFTP":"gone","/tmp/php1rb52ul1mvn95j2CEkd":"gone"}`<br>`request_parse_body()` = `{"fields":{"doc":{"a":{"b":"1"}},"d":{"e":{"f":{"g":{"h":"2"}}}}},"files":{"doc":{"name":{"a":{"b":"1.txt"}},"full_path":{"a":{"b":"1.txt"}},"type":{"a":{"b":"text/plain"}},"tmp_name":{"a":{"b":"/tmp/phpq8sic1lubnfnbeCljW3"}},"error":{"a":{"b":0}},"size":{"a":{"b":12}}},"d":{"name":{"e":{"f":{"g":{"h":"2.txt"}}}},"full_path":{"e":{"f":{"g":{"h":"2.txt"}}}},"type":{"e":{"f":{"g":{"h":"text/plain"}}}},"tmp_name":{"e":{"f":{"g":{"h":"/tmp/phpm161obd2e7tu8fNyRrv"}}}},"error":{"e":{"f":{"g":{"h":0}}}},"size":{"e":{"f":{"g":{"h":12}}}}}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpq8sic1lubnfnbeCljW3":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpm161obd2e7tu8fNyRrv":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"doc":{"a":{"b":"1"}},"d":{"e":{"f":{"g":{"h":"2"}}}}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phprkk8cj5b2ucdeOaUV4c":"gone","/tmp/php2j6hdoo0rpcb0DVN3Bk":"gone","/tmp/phpcn4no47fpj9t5BaORCW":"gone"}`<br>`request_parse_body()` = `{"fields":{"doc":{"a":{"b":"1"}},"d":{"e":{"f":{"g":{"h":"2"}}}}},"files":{"doc":{"name":{"a":{"b":"1.txt"}},"full_path":{"a":{"b":"1.txt"}},"type":{"a":{"b":"text/plain"}},"tmp_name":{"a":{"b":"/tmp/phpll31tfv4onic9qLGY0i"}},"error":{"a":{"b":0}},"size":{"a":{"b":12}}},"d":{"name":{"e":{"f":{"g":{"h":"2.txt"}}}},"full_path":{"e":{"f":{"g":{"h":"2.txt"}}}},"type":{"e":{"f":{"g":{"h":"text/plain"}}}},"tmp_name":{"e":{"f":{"g":{"h":"/tmp/php61qbc5l4khgodn3Ggdl"}}}},"error":{"e":{"f":{"g":{"h":0}}}},"size":{"e":{"f":{"g":{"h":12}}}}}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpll31tfv4onic9qLGY0i":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/php61qbc5l4khgodn3Ggdl":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"doc":{"a":{"b":"1"}},"d":{"e":{"f":{"g":{"h":"2"}}}}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php0psi564rte712joMP7s":"gone","/tmp/php1ks19vaj85hh7IBHdzF":"gone","/tmp/php27os3u5gbumr75gsGwh":"gone"}`<br>`request_parse_body()` = `{"fields":{"doc":{"a":{"b":"1"}},"d":{"e":{"f":{"g":{"h":"2"}}}}},"files":{"doc":{"name":{"a":{"b":"1.txt"}},"full_path":{"a":{"b":"1.txt"}},"type":{"a":{"b":"text/plain"}},"tmp_name":{"a":{"b":"/tmp/php865d27130bf78Wb9JtJ"}},"error":{"a":{"b":0}},"size":{"a":{"b":12}}},"d":{"name":{"e":{"f":{"g":{"h":"2.txt"}}}},"full_path":{"e":{"f":{"g":{"h":"2.txt"}}}},"type":{"e":{"f":{"g":{"h":"text/plain"}}}},"tmp_name":{"e":{"f":{"g":{"h":"/tmp/php2j1ml39dr1gce7kuBnN"}}}},"error":{"e":{"f":{"g":{"h":0}}}},"size":{"e":{"f":{"g":{"h":12}}}}}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php865d27130bf78Wb9JtJ":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/php2j1ml39dr1gce7kuBnN":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"doc":{"a":{"b":"1"}},"d":{"e":{"f":{"g":{"h":"2"}}}}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpl1num9novbc8eKfKWrO":"gone","/tmp/phplnpasda912m2abm54tW":"gone","/tmp/php71mfp79i105k4MJrkoY":"gone"}`<br>`request_parse_body()` = `{"fields":{"doc":{"a":{"b":"1"}},"d":{"e":{"f":{"g":{"h":"2"}}}}},"files":{"doc":{"name":{"a":{"b":"1.txt"}},"full_path":{"a":{"b":"1.txt"}},"type":{"a":{"b":"text/plain"}},"tmp_name":{"a":{"b":"/tmp/phpuruq7ddqesfpcI5mvL6"}},"error":{"a":{"b":0}},"size":{"a":{"b":12}}},"d":{"name":{"e":{"f":{"g":{"h":"2.txt"}}}},"full_path":{"e":{"f":{"g":{"h":"2.txt"}}}},"type":{"e":{"f":{"g":{"h":"text/plain"}}}},"tmp_name":{"e":{"f":{"g":{"h":"/tmp/phpovuc4iapiggl3SrDPbv"}}}},"error":{"e":{"f":{"g":{"h":0}}}},"size":{"e":{"f":{"g":{"h":12}}}}}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpuruq7ddqesfpcI5mvL6":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpovuc4iapiggl3SrDPbv":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"doc":{"a":{"b":"1"}},"d":{"e":{"f":{"g":{"h":"2"}}}}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpbq61na4ett6beHf0u3n":"gone","/tmp/phpsqegfldga96i0DnV5Uo":"gone","/tmp/phpcp00hmp8amsofwmWMRP":"gone"}`<br>`request_parse_body()` = `{"fields":{"doc":{"a":{"b":"1"}},"d":{"e":{"f":{"g":{"h":"2"}}}}},"files":{"doc":{"name":{"a":{"b":"1.txt"}},"full_path":{"a":{"b":"1.txt"}},"type":{"a":{"b":"text/plain"}},"tmp_name":{"a":{"b":"/tmp/phpu0ehr5rtoiebddhZ4HL"}},"error":{"a":{"b":0}},"size":{"a":{"b":12}}},"d":{"name":{"e":{"f":{"g":{"h":"2.txt"}}}},"full_path":{"e":{"f":{"g":{"h":"2.txt"}}}},"type":{"e":{"f":{"g":{"h":"text/plain"}}}},"tmp_name":{"e":{"f":{"g":{"h":"/tmp/php656chukavgke2Pi8evO"}}}},"error":{"e":{"f":{"g":{"h":0}}}},"size":{"e":{"f":{"g":{"h":12}}}}}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpu0ehr5rtoiebddhZ4HL":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/php656chukavgke2Pi8evO":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"doc":{"a":{"b":"1"}},"d":{"e":{"f":{"g":{"h":"2"}}}}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpkdbvnvfmq2crejccs8c":"gone","/tmp/php0egjgr7m60pkaiFkrud":"gone","/tmp/php61s0t7ritb2t5lSxZmF":"gone"}`<br>`request_parse_body()` = `{"fields":{"doc":{"a":{"b":"1"}},"d":{"e":{"f":{"g":{"h":"2"}}}}},"files":{"doc":{"name":{"a":{"b":"1.txt"}},"full_path":{"a":{"b":"1.txt"}},"type":{"a":{"b":"text/plain"}},"tmp_name":{"a":{"b":"/tmp/phpp9pckgsmj6g39e8FyUL"}},"error":{"a":{"b":0}},"size":{"a":{"b":12}}},"d":{"name":{"e":{"f":{"g":{"h":"2.txt"}}}},"full_path":{"e":{"f":{"g":{"h":"2.txt"}}}},"type":{"e":{"f":{"g":{"h":"text/plain"}}}},"tmp_name":{"e":{"f":{"g":{"h":"/tmp/phpirhj143t5mcn98I8AwV"}}}},"error":{"e":{"f":{"g":{"h":0}}}},"size":{"e":{"f":{"g":{"h":12}}}}}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpp9pckgsmj6g39e8FyUL":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpirhj143t5mcn98I8AwV":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"doc":{"a":{"b":"1"}},"d":{"e":{"f":{"g":{"h":"2"}}}}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"d\":{\"e\":{\"f\":{\"g\":{\"h\":{\"name\":\"2.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload692360238\"}}}}},\"doc\":{\"a\":{\"b\":{\"name\":\"1.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload3980762698\"}}}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload302873446":"gone","/tmp/upload292678790":"gone","/tmp/upload1011382846":"gone"}`<br>`payload body` = `"{\"d\":{\"e\":{\"f\":{\"g\":{\"h\":\"2\"}}}},\"doc\":{\"a\":{\"b\":\"1\"}}}"`<br>`temporary files` = `{"/tmp/upload692360238":{"exists":true,"is_uploaded_file()":false,"bytes":12},"/tmp/upload3980762698":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"d\":{\"e\":{\"f\":{\"g\":{\"h\":{\"name\":\"2.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload4220447397\"}}}}},\"doc\":{\"a\":{\"b\":{\"name\":\"1.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload828079585\"}}}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload2197726603":"gone","/tmp/upload3727450191":"gone","/tmp/upload2256199399":"gone"}`<br>`payload body` = `"{\"d\":{\"e\":{\"f\":{\"g\":{\"h\":\"2\"}}}},\"doc\":{\"a\":{\"b\":\"1\"}}}"`<br>`temporary files` = `{"/tmp/upload4220447397":{"exists":true,"is_uploaded_file()":false,"bytes":12},"/tmp/upload828079585":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"400 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"400 bytes"`<br>`temporary files` = `[]` |

### Results for `put-indexes`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpkr31baistrvgeFWjzC8":"gone","/tmp/phpnob5c4v93nabc1OWTYK":"gone"}`<br>`request_parse_body()` = `{"fields":{"i":{"0":"1","5":"2"}},"files":{"i":{"name":{"0":"1.txt","5":"2.txt"},"full_path":{"0":"1.txt","5":"2.txt"},"type":{"0":"text/plain","5":"text/plain"},"tmp_name":{"0":"/tmp/phpujtbgifugp6dbEo2S2L","5":"/tmp/phptfrnupclmb4m7Hj2N79"},"error":{"0":0,"5":0},"size":{"0":12,"5":12}}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpujtbgifugp6dbEo2S2L":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phptfrnupclmb4m7Hj2N79":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"i":{"0":"1","5":"2"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpctq5iqd6a9u6bQ6Qwfn":"gone","/tmp/php983aiv381mp7cGlNhYm":"gone"}`<br>`request_parse_body()` = `{"fields":{"i":{"0":"1","5":"2"}},"files":{"i":{"name":{"0":"1.txt","5":"2.txt"},"full_path":{"0":"1.txt","5":"2.txt"},"type":{"0":"text/plain","5":"text/plain"},"tmp_name":{"0":"/tmp/phpbm6e0tj2mdug1prckK4","5":"/tmp/phpr17vus5ag1j17FYdvKo"},"error":{"0":0,"5":0},"size":{"0":12,"5":12}}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpbm6e0tj2mdug1prckK4":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpr17vus5ag1j17FYdvKo":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"i":{"0":"1","5":"2"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpdi0dk9rgssri7yaCIS3":"gone","/tmp/phpg6d4thih3mcscv1opD3":"gone"}`<br>`request_parse_body()` = `{"fields":{"i":{"0":"1","5":"2"}},"files":{"i":{"name":{"0":"1.txt","5":"2.txt"},"full_path":{"0":"1.txt","5":"2.txt"},"type":{"0":"text/plain","5":"text/plain"},"tmp_name":{"0":"/tmp/phpc8qab6rdvvo47ammoiu","5":"/tmp/php3rs639qvr9iqdDZosHy"},"error":{"0":0,"5":0},"size":{"0":12,"5":12}}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpc8qab6rdvvo47ammoiu":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/php3rs639qvr9iqdDZosHy":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"i":{"0":"1","5":"2"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php852vbg9t86g34U6Hiks":"gone","/tmp/phphlhqu463llbscQ6FQNs":"gone"}`<br>`request_parse_body()` = `{"fields":{"i":{"0":"1","5":"2"}},"files":{"i":{"name":{"0":"1.txt","5":"2.txt"},"full_path":{"0":"1.txt","5":"2.txt"},"type":{"0":"text/plain","5":"text/plain"},"tmp_name":{"0":"/tmp/phpbqsp73tqdpeh18MKmKY","5":"/tmp/phpmoconequirsdfyOiBhs"},"error":{"0":0,"5":0},"size":{"0":12,"5":12}}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpbqsp73tqdpeh18MKmKY":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpmoconequirsdfyOiBhs":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"i":{"0":"1","5":"2"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpkipo8nv0h0ts5kZnTtA":"gone","/tmp/phprjck98pltfof56qJO5c":"gone"}`<br>`request_parse_body()` = `{"fields":{"i":{"0":"1","5":"2"}},"files":{"i":{"name":{"0":"1.txt","5":"2.txt"},"full_path":{"0":"1.txt","5":"2.txt"},"type":{"0":"text/plain","5":"text/plain"},"tmp_name":{"0":"/tmp/phpmq6072jm4h574VDhoOY","5":"/tmp/php2m2uteuq1udjfB3pZLE"},"error":{"0":0,"5":0},"size":{"0":12,"5":12}}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpmq6072jm4h574VDhoOY":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/php2m2uteuq1udjfB3pZLE":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"i":{"0":"1","5":"2"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpopp34h81mpsa3qfwIWA":"gone","/tmp/phpgqdm3vfj5oht0URRTSB":"gone"}`<br>`request_parse_body()` = `{"fields":{"i":{"0":"1","5":"2"}},"files":{"i":{"name":{"0":"1.txt","5":"2.txt"},"full_path":{"0":"1.txt","5":"2.txt"},"type":{"0":"text/plain","5":"text/plain"},"tmp_name":{"0":"/tmp/php7v067hhcl4h3bU5lWc0","5":"/tmp/php9h453nbnagbq3qPUXJ0"},"error":{"0":0,"5":0},"size":{"0":12,"5":12}}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php7v067hhcl4h3bU5lWc0":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/php9h453nbnagbq3qPUXJ0":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"i":{"0":"1","5":"2"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpq8sic1lubnfnbeCljW3":"gone","/tmp/phpm161obd2e7tu8fNyRrv":"gone"}`<br>`request_parse_body()` = `{"fields":{"i":{"0":"1","5":"2"}},"files":{"i":{"name":{"0":"1.txt","5":"2.txt"},"full_path":{"0":"1.txt","5":"2.txt"},"type":{"0":"text/plain","5":"text/plain"},"tmp_name":{"0":"/tmp/php16v5ek1kfq480JYSRqf","5":"/tmp/phph3ij8q40mdle5je7uCg"},"error":{"0":0,"5":0},"size":{"0":12,"5":12}}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php16v5ek1kfq480JYSRqf":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phph3ij8q40mdle5je7uCg":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"i":{"0":"1","5":"2"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpll31tfv4onic9qLGY0i":"gone","/tmp/php61qbc5l4khgodn3Ggdl":"gone"}`<br>`request_parse_body()` = `{"fields":{"i":{"0":"1","5":"2"}},"files":{"i":{"name":{"0":"1.txt","5":"2.txt"},"full_path":{"0":"1.txt","5":"2.txt"},"type":{"0":"text/plain","5":"text/plain"},"tmp_name":{"0":"/tmp/phphkn6uu0aa6ro8ACJup2","5":"/tmp/php1l358qb17dopcbVUjlt"},"error":{"0":0,"5":0},"size":{"0":12,"5":12}}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phphkn6uu0aa6ro8ACJup2":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/php1l358qb17dopcbVUjlt":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"i":{"0":"1","5":"2"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php865d27130bf78Wb9JtJ":"gone","/tmp/php2j1ml39dr1gce7kuBnN":"gone"}`<br>`request_parse_body()` = `{"fields":{"i":{"0":"1","5":"2"}},"files":{"i":{"name":{"0":"1.txt","5":"2.txt"},"full_path":{"0":"1.txt","5":"2.txt"},"type":{"0":"text/plain","5":"text/plain"},"tmp_name":{"0":"/tmp/phpq6e6fgljh5ee1N87gfi","5":"/tmp/phpeddcgg2sm4lv9ttz5JE"},"error":{"0":0,"5":0},"size":{"0":12,"5":12}}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpq6e6fgljh5ee1N87gfi":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpeddcgg2sm4lv9ttz5JE":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"i":{"0":"1","5":"2"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpuruq7ddqesfpcI5mvL6":"gone","/tmp/phpovuc4iapiggl3SrDPbv":"gone"}`<br>`request_parse_body()` = `{"fields":{"i":{"0":"1","5":"2"}},"files":{"i":{"name":{"0":"1.txt","5":"2.txt"},"full_path":{"0":"1.txt","5":"2.txt"},"type":{"0":"text/plain","5":"text/plain"},"tmp_name":{"0":"/tmp/phpfviaekl7enm75EeyLX9","5":"/tmp/phpiqn351nopfd84Wh9ydj"},"error":{"0":0,"5":0},"size":{"0":12,"5":12}}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpfviaekl7enm75EeyLX9":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpiqn351nopfd84Wh9ydj":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"i":{"0":"1","5":"2"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpu0ehr5rtoiebddhZ4HL":"gone","/tmp/php656chukavgke2Pi8evO":"gone"}`<br>`request_parse_body()` = `{"fields":{"i":{"0":"1","5":"2"}},"files":{"i":{"name":{"0":"1.txt","5":"2.txt"},"full_path":{"0":"1.txt","5":"2.txt"},"type":{"0":"text/plain","5":"text/plain"},"tmp_name":{"0":"/tmp/phppc3qsla0k7u3cVEWT7N","5":"/tmp/php1uoj5olv5lb71szodrq"},"error":{"0":0,"5":0},"size":{"0":12,"5":12}}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phppc3qsla0k7u3cVEWT7N":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/php1uoj5olv5lb71szodrq":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"i":{"0":"1","5":"2"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpp9pckgsmj6g39e8FyUL":"gone","/tmp/phpirhj143t5mcn98I8AwV":"gone"}`<br>`request_parse_body()` = `{"fields":{"i":{"0":"1","5":"2"}},"files":{"i":{"name":{"0":"1.txt","5":"2.txt"},"full_path":{"0":"1.txt","5":"2.txt"},"type":{"0":"text/plain","5":"text/plain"},"tmp_name":{"0":"/tmp/php5fol1ctbrp921GVldZE","5":"/tmp/phpp5bdqnso7ghhfErKIgo"},"error":{"0":0,"5":0},"size":{"0":12,"5":12}}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php5fol1ctbrp921GVldZE":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpp5bdqnso7ghhfErKIgo":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"i":{"0":"1","5":"2"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"i\":{\"0\":{\"name\":\"1.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload3833163371\"},\"5\":{\"name\":\"2.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload134910655\"}}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload692360238":"gone","/tmp/upload3980762698":"gone"}`<br>`payload body` = `"{\"i\":{\"0\":\"1\",\"5\":\"2\"}}"`<br>`temporary files` = `{"/tmp/upload3833163371":{"exists":true,"is_uploaded_file()":false,"bytes":12},"/tmp/upload134910655":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"i\":{\"0\":{\"name\":\"1.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload2515417575\"},\"5\":{\"name\":\"2.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload314879032\"}}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload4220447397":"gone","/tmp/upload828079585":"gone"}`<br>`payload body` = `"{\"i\":{\"0\":\"1\",\"5\":\"2\"}}"`<br>`temporary files` = `{"/tmp/upload2515417575":{"exists":true,"is_uploaded_file()":false,"bytes":12},"/tmp/upload314879032":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"372 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"372 bytes"`<br>`temporary files` = `[]` |

### Results for `put-index-then-empty`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpujtbgifugp6dbEo2S2L":"gone","/tmp/phptfrnupclmb4m7Hj2N79":"gone"}`<br>`request_parse_body()` = `{"fields":{"j":{"5":"1","6":"2"}},"files":{"j":{"name":{"5":"1.txt","6":"2.txt"},"full_path":{"5":"1.txt","6":"2.txt"},"type":{"5":"text/plain","6":"text/plain"},"tmp_name":{"5":"/tmp/php417v1uma32fs6Mt8t4i","6":"/tmp/phpcaa45j7l8h0e6WXT4w8"},"error":{"5":0,"6":0},"size":{"5":12,"6":12}}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php417v1uma32fs6Mt8t4i":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpcaa45j7l8h0e6WXT4w8":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"j":{"5":"1","6":"2"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpbm6e0tj2mdug1prckK4":"gone","/tmp/phpr17vus5ag1j17FYdvKo":"gone"}`<br>`request_parse_body()` = `{"fields":{"j":{"5":"1","6":"2"}},"files":{"j":{"name":{"5":"1.txt","6":"2.txt"},"full_path":{"5":"1.txt","6":"2.txt"},"type":{"5":"text/plain","6":"text/plain"},"tmp_name":{"5":"/tmp/phpkl67ckhhs8t657w7kTl","6":"/tmp/phpg4m18rj1a2ti2V0KQG6"},"error":{"5":0,"6":0},"size":{"5":12,"6":12}}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpkl67ckhhs8t657w7kTl":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpg4m18rj1a2ti2V0KQG6":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"j":{"5":"1","6":"2"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpc8qab6rdvvo47ammoiu":"gone","/tmp/php3rs639qvr9iqdDZosHy":"gone"}`<br>`request_parse_body()` = `{"fields":{"j":{"5":"1","6":"2"}},"files":{"j":{"name":{"5":"1.txt","6":"2.txt"},"full_path":{"5":"1.txt","6":"2.txt"},"type":{"5":"text/plain","6":"text/plain"},"tmp_name":{"5":"/tmp/phpp4qqaln11vg22AxCDWj","6":"/tmp/phpd0548of0pva2fleSI55"},"error":{"5":0,"6":0},"size":{"5":12,"6":12}}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpp4qqaln11vg22AxCDWj":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpd0548of0pva2fleSI55":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"j":{"5":"1","6":"2"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpbqsp73tqdpeh18MKmKY":"gone","/tmp/phpmoconequirsdfyOiBhs":"gone"}`<br>`request_parse_body()` = `{"fields":{"j":{"5":"1","6":"2"}},"files":{"j":{"name":{"5":"1.txt","6":"2.txt"},"full_path":{"5":"1.txt","6":"2.txt"},"type":{"5":"text/plain","6":"text/plain"},"tmp_name":{"5":"/tmp/phplvku6t1eb7iqeCKm4RA","6":"/tmp/php324t7gm1i46r4WxEoL0"},"error":{"5":0,"6":0},"size":{"5":12,"6":12}}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phplvku6t1eb7iqeCKm4RA":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/php324t7gm1i46r4WxEoL0":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"j":{"5":"1","6":"2"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpmq6072jm4h574VDhoOY":"gone","/tmp/php2m2uteuq1udjfB3pZLE":"gone"}`<br>`request_parse_body()` = `{"fields":{"j":{"5":"1","6":"2"}},"files":{"j":{"name":{"5":"1.txt","6":"2.txt"},"full_path":{"5":"1.txt","6":"2.txt"},"type":{"5":"text/plain","6":"text/plain"},"tmp_name":{"5":"/tmp/phpd5ic9hbr6evdbxz2j79","6":"/tmp/php4il2phlocajh63Ddr7X"},"error":{"5":0,"6":0},"size":{"5":12,"6":12}}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpd5ic9hbr6evdbxz2j79":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/php4il2phlocajh63Ddr7X":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"j":{"5":"1","6":"2"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php7v067hhcl4h3bU5lWc0":"gone","/tmp/php9h453nbnagbq3qPUXJ0":"gone"}`<br>`request_parse_body()` = `{"fields":{"j":{"5":"1","6":"2"}},"files":{"j":{"name":{"5":"1.txt","6":"2.txt"},"full_path":{"5":"1.txt","6":"2.txt"},"type":{"5":"text/plain","6":"text/plain"},"tmp_name":{"5":"/tmp/php7lbmc88nkgft7BYAtv7","6":"/tmp/phpepr541ase7rm4pWHREr"},"error":{"5":0,"6":0},"size":{"5":12,"6":12}}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php7lbmc88nkgft7BYAtv7":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpepr541ase7rm4pWHREr":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"j":{"5":"1","6":"2"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php16v5ek1kfq480JYSRqf":"gone","/tmp/phph3ij8q40mdle5je7uCg":"gone"}`<br>`request_parse_body()` = `{"fields":{"j":{"5":"1","6":"2"}},"files":{"j":{"name":{"5":"1.txt","6":"2.txt"},"full_path":{"5":"1.txt","6":"2.txt"},"type":{"5":"text/plain","6":"text/plain"},"tmp_name":{"5":"/tmp/php1c6n4vo9gk2sc7fsmOt","6":"/tmp/php793o3lb8dq9454MfRRt"},"error":{"5":0,"6":0},"size":{"5":12,"6":12}}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php1c6n4vo9gk2sc7fsmOt":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/php793o3lb8dq9454MfRRt":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"j":{"5":"1","6":"2"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phphkn6uu0aa6ro8ACJup2":"gone","/tmp/php1l358qb17dopcbVUjlt":"gone"}`<br>`request_parse_body()` = `{"fields":{"j":{"5":"1","6":"2"}},"files":{"j":{"name":{"5":"1.txt","6":"2.txt"},"full_path":{"5":"1.txt","6":"2.txt"},"type":{"5":"text/plain","6":"text/plain"},"tmp_name":{"5":"/tmp/phpcpn5hpjpp5da4gi0A9g","6":"/tmp/php9hkh1dsqf6aefykSFSJ"},"error":{"5":0,"6":0},"size":{"5":12,"6":12}}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpcpn5hpjpp5da4gi0A9g":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/php9hkh1dsqf6aefykSFSJ":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"j":{"5":"1","6":"2"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpq6e6fgljh5ee1N87gfi":"gone","/tmp/phpeddcgg2sm4lv9ttz5JE":"gone"}`<br>`request_parse_body()` = `{"fields":{"j":{"5":"1","6":"2"}},"files":{"j":{"name":{"5":"1.txt","6":"2.txt"},"full_path":{"5":"1.txt","6":"2.txt"},"type":{"5":"text/plain","6":"text/plain"},"tmp_name":{"5":"/tmp/phpur41df21dsbn4VTVIFw","6":"/tmp/php5tu7unhi81h02LhcHSc"},"error":{"5":0,"6":0},"size":{"5":12,"6":12}}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpur41df21dsbn4VTVIFw":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/php5tu7unhi81h02LhcHSc":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"j":{"5":"1","6":"2"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpfviaekl7enm75EeyLX9":"gone","/tmp/phpiqn351nopfd84Wh9ydj":"gone"}`<br>`request_parse_body()` = `{"fields":{"j":{"5":"1","6":"2"}},"files":{"j":{"name":{"5":"1.txt","6":"2.txt"},"full_path":{"5":"1.txt","6":"2.txt"},"type":{"5":"text/plain","6":"text/plain"},"tmp_name":{"5":"/tmp/phpb24hmqgmmf3k4JUiPpU","6":"/tmp/phpii08u8hsrg1v18M0fKg"},"error":{"5":0,"6":0},"size":{"5":12,"6":12}}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpb24hmqgmmf3k4JUiPpU":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpii08u8hsrg1v18M0fKg":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"j":{"5":"1","6":"2"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phppc3qsla0k7u3cVEWT7N":"gone","/tmp/php1uoj5olv5lb71szodrq":"gone"}`<br>`request_parse_body()` = `{"fields":{"j":{"5":"1","6":"2"}},"files":{"j":{"name":{"5":"1.txt","6":"2.txt"},"full_path":{"5":"1.txt","6":"2.txt"},"type":{"5":"text/plain","6":"text/plain"},"tmp_name":{"5":"/tmp/phpl8c46g4ja8obdgTJQj4","6":"/tmp/phplj6u68hm3bbe4GEI0oD"},"error":{"5":0,"6":0},"size":{"5":12,"6":12}}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpl8c46g4ja8obdgTJQj4":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phplj6u68hm3bbe4GEI0oD":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"j":{"5":"1","6":"2"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php5fol1ctbrp921GVldZE":"gone","/tmp/phpp5bdqnso7ghhfErKIgo":"gone"}`<br>`request_parse_body()` = `{"fields":{"j":{"5":"1","6":"2"}},"files":{"j":{"name":{"5":"1.txt","6":"2.txt"},"full_path":{"5":"1.txt","6":"2.txt"},"type":{"5":"text/plain","6":"text/plain"},"tmp_name":{"5":"/tmp/phpq8asspo3jjn95Rb31hv","6":"/tmp/php2avaabkvhd6u3GMWPfk"},"error":{"5":0,"6":0},"size":{"5":12,"6":12}}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpq8asspo3jjn95Rb31hv":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/php2avaabkvhd6u3GMWPfk":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"j":{"5":"1","6":"2"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `roadrunner-8.5` | `HTTP/1.1 400 Bad Request` | no |  |
| `roadrunner-8.6` | `HTTP/1.1 400 Bad Request` | no |  |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"370 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"370 bytes"`<br>`temporary files` = `[]` |

### Results for `put-keyed-lists`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php417v1uma32fs6Mt8t4i":"gone","/tmp/phpcaa45j7l8h0e6WXT4w8":"gone"}`<br>`request_parse_body()` = `{"fields":{"k":[{"b":"1"},{"b":"2"}]},"files":{"k":{"name":[{"b":"1.txt"},{"b":"2.txt"}],"full_path":[{"b":"1.txt"},{"b":"2.txt"}],"type":[{"b":"text/plain"},{"b":"text/plain"}],"tmp_name":[{"b":"/tmp/phpts5t5916kafk10W3ynx"},{"b":"/tmp/phpjtulmhmov62jdAC3P4i"}],"error":[{"b":0},{"b":0}],"size":[{"b":12},{"b":12}]}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpts5t5916kafk10W3ynx":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpjtulmhmov62jdAC3P4i":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"k":[{"b":"1"},{"b":"2"}]}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpkl67ckhhs8t657w7kTl":"gone","/tmp/phpg4m18rj1a2ti2V0KQG6":"gone"}`<br>`request_parse_body()` = `{"fields":{"k":[{"b":"1"},{"b":"2"}]},"files":{"k":{"name":[{"b":"1.txt"},{"b":"2.txt"}],"full_path":[{"b":"1.txt"},{"b":"2.txt"}],"type":[{"b":"text/plain"},{"b":"text/plain"}],"tmp_name":[{"b":"/tmp/phpt591etbphenq5rYGSqe"},{"b":"/tmp/phphn965polmjjqcHkatNj"}],"error":[{"b":0},{"b":0}],"size":[{"b":12},{"b":12}]}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpt591etbphenq5rYGSqe":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phphn965polmjjqcHkatNj":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"k":[{"b":"1"},{"b":"2"}]}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpp4qqaln11vg22AxCDWj":"gone","/tmp/phpd0548of0pva2fleSI55":"gone"}`<br>`request_parse_body()` = `{"fields":{"k":[{"b":"1"},{"b":"2"}]},"files":{"k":{"name":[{"b":"1.txt"},{"b":"2.txt"}],"full_path":[{"b":"1.txt"},{"b":"2.txt"}],"type":[{"b":"text/plain"},{"b":"text/plain"}],"tmp_name":[{"b":"/tmp/php8nprgpk1n3ku7GyvLmK"},{"b":"/tmp/phpoe6fq7rqerpn7DUMigd"}],"error":[{"b":0},{"b":0}],"size":[{"b":12},{"b":12}]}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php8nprgpk1n3ku7GyvLmK":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpoe6fq7rqerpn7DUMigd":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"k":[{"b":"1"},{"b":"2"}]}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phplvku6t1eb7iqeCKm4RA":"gone","/tmp/php324t7gm1i46r4WxEoL0":"gone"}`<br>`request_parse_body()` = `{"fields":{"k":[{"b":"1"},{"b":"2"}]},"files":{"k":{"name":[{"b":"1.txt"},{"b":"2.txt"}],"full_path":[{"b":"1.txt"},{"b":"2.txt"}],"type":[{"b":"text/plain"},{"b":"text/plain"}],"tmp_name":[{"b":"/tmp/php46hb8faf3isnbpzkDt1"},{"b":"/tmp/phpf77u8ffgciba8SY0zxL"}],"error":[{"b":0},{"b":0}],"size":[{"b":12},{"b":12}]}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php46hb8faf3isnbpzkDt1":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpf77u8ffgciba8SY0zxL":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"k":[{"b":"1"},{"b":"2"}]}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpd5ic9hbr6evdbxz2j79":"gone","/tmp/php4il2phlocajh63Ddr7X":"gone"}`<br>`request_parse_body()` = `{"fields":{"k":[{"b":"1"},{"b":"2"}]},"files":{"k":{"name":[{"b":"1.txt"},{"b":"2.txt"}],"full_path":[{"b":"1.txt"},{"b":"2.txt"}],"type":[{"b":"text/plain"},{"b":"text/plain"}],"tmp_name":[{"b":"/tmp/php4r0ugmil365i37yoJhI"},{"b":"/tmp/phpn6aconhmqne29Bo6Wv9"}],"error":[{"b":0},{"b":0}],"size":[{"b":12},{"b":12}]}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php4r0ugmil365i37yoJhI":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpn6aconhmqne29Bo6Wv9":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"k":[{"b":"1"},{"b":"2"}]}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php7lbmc88nkgft7BYAtv7":"gone","/tmp/phpepr541ase7rm4pWHREr":"gone"}`<br>`request_parse_body()` = `{"fields":{"k":[{"b":"1"},{"b":"2"}]},"files":{"k":{"name":[{"b":"1.txt"},{"b":"2.txt"}],"full_path":[{"b":"1.txt"},{"b":"2.txt"}],"type":[{"b":"text/plain"},{"b":"text/plain"}],"tmp_name":[{"b":"/tmp/phpiidj721dfrck1GnpwuF"},{"b":"/tmp/php6llvufd1tb781j7tdqn"}],"error":[{"b":0},{"b":0}],"size":[{"b":12},{"b":12}]}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpiidj721dfrck1GnpwuF":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/php6llvufd1tb781j7tdqn":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"k":[{"b":"1"},{"b":"2"}]}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php1c6n4vo9gk2sc7fsmOt":"gone","/tmp/php793o3lb8dq9454MfRRt":"gone"}`<br>`request_parse_body()` = `{"fields":{"k":[{"b":"1"},{"b":"2"}]},"files":{"k":{"name":[{"b":"1.txt"},{"b":"2.txt"}],"full_path":[{"b":"1.txt"},{"b":"2.txt"}],"type":[{"b":"text/plain"},{"b":"text/plain"}],"tmp_name":[{"b":"/tmp/phpppghvt5v6h5g6BAmRS3"},{"b":"/tmp/phpfglbaknns8c057yYUNl"}],"error":[{"b":0},{"b":0}],"size":[{"b":12},{"b":12}]}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpppghvt5v6h5g6BAmRS3":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpfglbaknns8c057yYUNl":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"k":[{"b":"1"},{"b":"2"}]}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpcpn5hpjpp5da4gi0A9g":"gone","/tmp/php9hkh1dsqf6aefykSFSJ":"gone"}`<br>`request_parse_body()` = `{"fields":{"k":[{"b":"1"},{"b":"2"}]},"files":{"k":{"name":[{"b":"1.txt"},{"b":"2.txt"}],"full_path":[{"b":"1.txt"},{"b":"2.txt"}],"type":[{"b":"text/plain"},{"b":"text/plain"}],"tmp_name":[{"b":"/tmp/phpph4br4tvu0ifat2zk1I"},{"b":"/tmp/php2smq0s7mo3u70jZzhgC"}],"error":[{"b":0},{"b":0}],"size":[{"b":12},{"b":12}]}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpph4br4tvu0ifat2zk1I":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/php2smq0s7mo3u70jZzhgC":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"k":[{"b":"1"},{"b":"2"}]}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpur41df21dsbn4VTVIFw":"gone","/tmp/php5tu7unhi81h02LhcHSc":"gone"}`<br>`request_parse_body()` = `{"fields":{"k":[{"b":"1"},{"b":"2"}]},"files":{"k":{"name":[{"b":"1.txt"},{"b":"2.txt"}],"full_path":[{"b":"1.txt"},{"b":"2.txt"}],"type":[{"b":"text/plain"},{"b":"text/plain"}],"tmp_name":[{"b":"/tmp/php41lmis69okt9f3cSAAO"},{"b":"/tmp/phpc2v976kih2ep4k2M0ZK"}],"error":[{"b":0},{"b":0}],"size":[{"b":12},{"b":12}]}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php41lmis69okt9f3cSAAO":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpc2v976kih2ep4k2M0ZK":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"k":[{"b":"1"},{"b":"2"}]}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpb24hmqgmmf3k4JUiPpU":"gone","/tmp/phpii08u8hsrg1v18M0fKg":"gone"}`<br>`request_parse_body()` = `{"fields":{"k":[{"b":"1"},{"b":"2"}]},"files":{"k":{"name":[{"b":"1.txt"},{"b":"2.txt"}],"full_path":[{"b":"1.txt"},{"b":"2.txt"}],"type":[{"b":"text/plain"},{"b":"text/plain"}],"tmp_name":[{"b":"/tmp/phpld7pobm6aq0dd2PS8ff"},{"b":"/tmp/php9llcdhqea2m08uIouxQ"}],"error":[{"b":0},{"b":0}],"size":[{"b":12},{"b":12}]}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpld7pobm6aq0dd2PS8ff":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/php9llcdhqea2m08uIouxQ":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"k":[{"b":"1"},{"b":"2"}]}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpl8c46g4ja8obdgTJQj4":"gone","/tmp/phplj6u68hm3bbe4GEI0oD":"gone"}`<br>`request_parse_body()` = `{"fields":{"k":[{"b":"1"},{"b":"2"}]},"files":{"k":{"name":[{"b":"1.txt"},{"b":"2.txt"}],"full_path":[{"b":"1.txt"},{"b":"2.txt"}],"type":[{"b":"text/plain"},{"b":"text/plain"}],"tmp_name":[{"b":"/tmp/phpq8adr3lah81jcDh5j7d"},{"b":"/tmp/php91fds0dg22qmfqVngW9"}],"error":[{"b":0},{"b":0}],"size":[{"b":12},{"b":12}]}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpq8adr3lah81jcDh5j7d":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/php91fds0dg22qmfqVngW9":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"k":[{"b":"1"},{"b":"2"}]}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpq8asspo3jjn95Rb31hv":"gone","/tmp/php2avaabkvhd6u3GMWPfk":"gone"}`<br>`request_parse_body()` = `{"fields":{"k":[{"b":"1"},{"b":"2"}]},"files":{"k":{"name":[{"b":"1.txt"},{"b":"2.txt"}],"full_path":[{"b":"1.txt"},{"b":"2.txt"}],"type":[{"b":"text/plain"},{"b":"text/plain"}],"tmp_name":[{"b":"/tmp/phpl6f18q3qm9rbanJTOo4"},{"b":"/tmp/php20cs26s95f1daAnpeJq"}],"error":[{"b":0},{"b":0}],"size":[{"b":12},{"b":12}]}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpl6f18q3qm9rbanJTOo4":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/php20cs26s95f1daAnpeJq":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"k":[{"b":"1"},{"b":"2"}]}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"k\":{\"\":{\"b\":{\"name\":\"1.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload2021017659\"}}}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload3833163371":"gone","/tmp/upload134910655":"gone"}`<br>`payload body` = `"{\"k\":{\"\":{\"b\":\"2\"}}}"`<br>`temporary files` = `{"/tmp/upload2021017659":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"k\":{\"\":{\"b\":{\"name\":\"1.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload3860147585\"}}}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload2515417575":"gone","/tmp/upload314879032":"gone"}`<br>`payload body` = `"{\"k\":{\"\":{\"b\":\"2\"}}}"`<br>`temporary files` = `{"/tmp/upload3860147585":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"380 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"380 bytes"`<br>`temporary files` = `[]` |

### Results for `put-value-then-array`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpts5t5916kafk10W3ynx":"gone","/tmp/phpjtulmhmov62jdAC3P4i":"gone"}`<br>`request_parse_body()` = `{"fields":{"w":{"b":"2"}},"files":{"w":{"name":{"b":"2.txt"},"full_path":{"b":"2.txt"},"type":{"b":"text/plain"},"tmp_name":{"b":"/tmp/php2qf6bhuf11n744QHosA"},"error":{"b":0},"size":{"b":12}}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php2qf6bhuf11n744QHosA":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"w":{"b":"2"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpt591etbphenq5rYGSqe":"gone","/tmp/phphn965polmjjqcHkatNj":"gone"}`<br>`request_parse_body()` = `{"fields":{"w":{"b":"2"}},"files":{"w":{"name":{"b":"2.txt"},"full_path":{"b":"2.txt"},"type":{"b":"text/plain"},"tmp_name":{"b":"/tmp/phpjlf6iutibnjbfeP79RX"},"error":{"b":0},"size":{"b":12}}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpjlf6iutibnjbfeP79RX":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"w":{"b":"2"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php8nprgpk1n3ku7GyvLmK":"gone","/tmp/phpoe6fq7rqerpn7DUMigd":"gone"}`<br>`request_parse_body()` = `{"fields":{"w":{"b":"2"}},"files":{"w":{"name":{"b":"2.txt"},"full_path":{"b":"2.txt"},"type":{"b":"text/plain"},"tmp_name":{"b":"/tmp/phpgvrqkdgvmclo3penKGn"},"error":{"b":0},"size":{"b":12}}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpgvrqkdgvmclo3penKGn":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"w":{"b":"2"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php46hb8faf3isnbpzkDt1":"gone","/tmp/phpf77u8ffgciba8SY0zxL":"gone"}`<br>`request_parse_body()` = `{"fields":{"w":{"b":"2"}},"files":{"w":{"name":{"b":"2.txt"},"full_path":{"b":"2.txt"},"type":{"b":"text/plain"},"tmp_name":{"b":"/tmp/phpulsp6ttdp0f1cI4qJFF"},"error":{"b":0},"size":{"b":12}}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpulsp6ttdp0f1cI4qJFF":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"w":{"b":"2"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php4r0ugmil365i37yoJhI":"gone","/tmp/phpn6aconhmqne29Bo6Wv9":"gone"}`<br>`request_parse_body()` = `{"fields":{"w":{"b":"2"}},"files":{"w":{"name":{"b":"2.txt"},"full_path":{"b":"2.txt"},"type":{"b":"text/plain"},"tmp_name":{"b":"/tmp/php4eq42hm4hlck4Ja2ydq"},"error":{"b":0},"size":{"b":12}}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php4eq42hm4hlck4Ja2ydq":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"w":{"b":"2"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpiidj721dfrck1GnpwuF":"gone","/tmp/php6llvufd1tb781j7tdqn":"gone"}`<br>`request_parse_body()` = `{"fields":{"w":{"b":"2"}},"files":{"w":{"name":{"b":"2.txt"},"full_path":{"b":"2.txt"},"type":{"b":"text/plain"},"tmp_name":{"b":"/tmp/phpn6geu3994tstcja85H3"},"error":{"b":0},"size":{"b":12}}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpn6geu3994tstcja85H3":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"w":{"b":"2"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpppghvt5v6h5g6BAmRS3":"gone","/tmp/phpfglbaknns8c057yYUNl":"gone"}`<br>`request_parse_body()` = `{"fields":{"w":{"b":"2"}},"files":{"w":{"name":{"b":"2.txt"},"full_path":{"b":"2.txt"},"type":{"b":"text/plain"},"tmp_name":{"b":"/tmp/php4rtmj0ac7tvh4fkrRrT"},"error":{"b":0},"size":{"b":12}}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php4rtmj0ac7tvh4fkrRrT":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"w":{"b":"2"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpph4br4tvu0ifat2zk1I":"gone","/tmp/php2smq0s7mo3u70jZzhgC":"gone"}`<br>`request_parse_body()` = `{"fields":{"w":{"b":"2"}},"files":{"w":{"name":{"b":"2.txt"},"full_path":{"b":"2.txt"},"type":{"b":"text/plain"},"tmp_name":{"b":"/tmp/php4lu1a476bp6h2Phjl4o"},"error":{"b":0},"size":{"b":12}}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php4lu1a476bp6h2Phjl4o":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"w":{"b":"2"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php41lmis69okt9f3cSAAO":"gone","/tmp/phpc2v976kih2ep4k2M0ZK":"gone"}`<br>`request_parse_body()` = `{"fields":{"w":{"b":"2"}},"files":{"w":{"name":{"b":"2.txt"},"full_path":{"b":"2.txt"},"type":{"b":"text/plain"},"tmp_name":{"b":"/tmp/phpjhbvcm4gkrvubMveFM5"},"error":{"b":0},"size":{"b":12}}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpjhbvcm4gkrvubMveFM5":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"w":{"b":"2"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpld7pobm6aq0dd2PS8ff":"gone","/tmp/php9llcdhqea2m08uIouxQ":"gone"}`<br>`request_parse_body()` = `{"fields":{"w":{"b":"2"}},"files":{"w":{"name":{"b":"2.txt"},"full_path":{"b":"2.txt"},"type":{"b":"text/plain"},"tmp_name":{"b":"/tmp/php6gfoqp9nn10jbLTi1Wr"},"error":{"b":0},"size":{"b":12}}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php6gfoqp9nn10jbLTi1Wr":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"w":{"b":"2"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpq8adr3lah81jcDh5j7d":"gone","/tmp/php91fds0dg22qmfqVngW9":"gone"}`<br>`request_parse_body()` = `{"fields":{"w":{"b":"2"}},"files":{"w":{"name":{"b":"2.txt"},"full_path":{"b":"2.txt"},"type":{"b":"text/plain"},"tmp_name":{"b":"/tmp/phpt2uu1hsthfv22RgpzXh"},"error":{"b":0},"size":{"b":12}}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpt2uu1hsthfv22RgpzXh":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"w":{"b":"2"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpl6f18q3qm9rbanJTOo4":"gone","/tmp/php20cs26s95f1daAnpeJq":"gone"}`<br>`request_parse_body()` = `{"fields":{"w":{"b":"2"}},"files":{"w":{"name":{"b":"2.txt"},"full_path":{"b":"2.txt"},"type":{"b":"text/plain"},"tmp_name":{"b":"/tmp/phpfep3qhg03rnk3ah4T4v"},"error":{"b":0},"size":{"b":12}}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpfep3qhg03rnk3ah4T4v":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"w":{"b":"2"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `roadrunner-8.5` | `HTTP/1.1 400 Bad Request` | no |  |
| `roadrunner-8.6` | `HTTP/1.1 400 Bad Request` | no |  |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"366 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"366 bytes"`<br>`temporary files` = `[]` |

### Results for `put-array-then-value`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php2qf6bhuf11n744QHosA":"gone"}`<br>`request_parse_body()` = `{"fields":{"x":"2"},"files":{"x":{"name":"2.txt","full_path":"2.txt","type":"text/plain","tmp_name":"/tmp/phpdn14b68pgg4cc0Y7KUi","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpdn14b68pgg4cc0Y7KUi":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"x":"2"}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpjlf6iutibnjbfeP79RX":"gone"}`<br>`request_parse_body()` = `{"fields":{"x":"2"},"files":{"x":{"name":"2.txt","full_path":"2.txt","type":"text/plain","tmp_name":"/tmp/php900083ee341r6AQbokM","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php900083ee341r6AQbokM":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"x":"2"}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpgvrqkdgvmclo3penKGn":"gone"}`<br>`request_parse_body()` = `{"fields":{"x":"2"},"files":{"x":{"name":"2.txt","full_path":"2.txt","type":"text/plain","tmp_name":"/tmp/phpr5q2rtdju08f8ZmCZdS","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpr5q2rtdju08f8ZmCZdS":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"x":"2"}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpulsp6ttdp0f1cI4qJFF":"gone"}`<br>`request_parse_body()` = `{"fields":{"x":"2"},"files":{"x":{"name":"2.txt","full_path":"2.txt","type":"text/plain","tmp_name":"/tmp/phpkt7ds7g3n8ck4dVukZK","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpkt7ds7g3n8ck4dVukZK":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"x":"2"}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php4eq42hm4hlck4Ja2ydq":"gone"}`<br>`request_parse_body()` = `{"fields":{"x":"2"},"files":{"x":{"name":"2.txt","full_path":"2.txt","type":"text/plain","tmp_name":"/tmp/phppnbl3jto22431WM3Xv4","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phppnbl3jto22431WM3Xv4":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"x":"2"}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpn6geu3994tstcja85H3":"gone"}`<br>`request_parse_body()` = `{"fields":{"x":"2"},"files":{"x":{"name":"2.txt","full_path":"2.txt","type":"text/plain","tmp_name":"/tmp/phpl8ik9n5fo7f07oaZRdJ","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpl8ik9n5fo7f07oaZRdJ":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"x":"2"}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php4rtmj0ac7tvh4fkrRrT":"gone"}`<br>`request_parse_body()` = `{"fields":{"x":"2"},"files":{"x":{"name":"2.txt","full_path":"2.txt","type":"text/plain","tmp_name":"/tmp/phpb6mbc6i29k2f4DVANSi","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpb6mbc6i29k2f4DVANSi":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"x":"2"}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php4lu1a476bp6h2Phjl4o":"gone"}`<br>`request_parse_body()` = `{"fields":{"x":"2"},"files":{"x":{"name":"2.txt","full_path":"2.txt","type":"text/plain","tmp_name":"/tmp/phpdn61u8ivsv153wkHxIH","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpdn61u8ivsv153wkHxIH":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"x":"2"}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpjhbvcm4gkrvubMveFM5":"gone"}`<br>`request_parse_body()` = `{"fields":{"x":"2"},"files":{"x":{"name":"2.txt","full_path":"2.txt","type":"text/plain","tmp_name":"/tmp/php87dtmo04ul5o4PgXYdp","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php87dtmo04ul5o4PgXYdp":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"x":"2"}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php6gfoqp9nn10jbLTi1Wr":"gone"}`<br>`request_parse_body()` = `{"fields":{"x":"2"},"files":{"x":{"name":"2.txt","full_path":"2.txt","type":"text/plain","tmp_name":"/tmp/php0alvabg3fpif295ExoM","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php0alvabg3fpif295ExoM":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"x":"2"}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpt2uu1hsthfv22RgpzXh":"gone"}`<br>`request_parse_body()` = `{"fields":{"x":"2"},"files":{"x":{"name":"2.txt","full_path":"2.txt","type":"text/plain","tmp_name":"/tmp/phpl178k9u8unnddCJEDNn","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpl178k9u8unnddCJEDNn":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"x":"2"}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpfep3qhg03rnk3ah4T4v":"gone"}`<br>`request_parse_body()` = `{"fields":{"x":"2"},"files":{"x":{"name":"2.txt","full_path":"2.txt","type":"text/plain","tmp_name":"/tmp/phpvnhoqgfuusop9Jf6l9T","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpvnhoqgfuusop9Jf6l9T":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"x":"2"}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `roadrunner-8.5` | `HTTP/1.1 400 Bad Request` | no |  |
| `roadrunner-8.6` | `HTTP/1.1 400 Bad Request` | no |  |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"366 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"366 bytes"`<br>`temporary files` = `[]` |

### Results for `put-names`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpdn14b68pgg4cc0Y7KUi":"gone"}`<br>`request_parse_body()` = `{"fields":{"a_b":"1","c_d":"2","e":"3","f_g":"4","h":{"i.j":"5"}},"files":{"a_b":{"name":"1.txt","full_path":"1.txt","type":"text/plain","tmp_name":"/tmp/php5njpptrfqf5ncIh2MrC","error":0,"size":12},"c_d":{"name":"2.txt","full_path":"2.txt","type":"text/plain","tmp_name":"/tmp/php670jg3epl4l3awqQItu","error":0,"size":12},"e":{"name":"3.txt","full_path":"3.txt","type":"text/plain","tmp_name":"/tmp/phpt5cdtpka8cjsaoJyPVK","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php5njpptrfqf5ncIh2MrC":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/php670jg3epl4l3awqQItu":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpt5cdtpka8cjsaoJyPVK":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"a_b":"1","c_d":"2","e":"3"}`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"a_b":"1","c_d":"2","e":"3","f_g":"4","h":{"i.j":"5"}}` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php900083ee341r6AQbokM":"gone"}`<br>`request_parse_body()` = `{"fields":{"a_b":"1","c_d":"2","e":"3","f_g":"4","h":{"i.j":"5"}},"files":{"a_b":{"name":"1.txt","full_path":"1.txt","type":"text/plain","tmp_name":"/tmp/phphltcaivbmjj42IEenaY","error":0,"size":12},"c_d":{"name":"2.txt","full_path":"2.txt","type":"text/plain","tmp_name":"/tmp/phpbgo1ta4tbc0rfyeOHkb","error":0,"size":12},"e":{"name":"3.txt","full_path":"3.txt","type":"text/plain","tmp_name":"/tmp/php6m35q7k106s136xsI0j","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phphltcaivbmjj42IEenaY":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpbgo1ta4tbc0rfyeOHkb":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/php6m35q7k106s136xsI0j":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"a_b":"1","c_d":"2","e":"3"}`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"a_b":"1","c_d":"2","e":"3","f_g":"4","h":{"i.j":"5"}}` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpr5q2rtdju08f8ZmCZdS":"gone"}`<br>`request_parse_body()` = `{"fields":{"a_b":"1","c_d":"2","e":"3","f_g":"4","h":{"i.j":"5"}},"files":{"a_b":{"name":"1.txt","full_path":"1.txt","type":"text/plain","tmp_name":"/tmp/php8e4kc9bfm7pscg2RQHq","error":0,"size":12},"c_d":{"name":"2.txt","full_path":"2.txt","type":"text/plain","tmp_name":"/tmp/phpugsohu5bmbaaeCGOkRk","error":0,"size":12},"e":{"name":"3.txt","full_path":"3.txt","type":"text/plain","tmp_name":"/tmp/phpofgidt5r8sa70RnHV6Q","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php8e4kc9bfm7pscg2RQHq":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpugsohu5bmbaaeCGOkRk":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpofgidt5r8sa70RnHV6Q":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"a_b":"1","c_d":"2","e":"3"}`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"a_b":"1","c_d":"2","e":"3","f_g":"4","h":{"i.j":"5"}}` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpkt7ds7g3n8ck4dVukZK":"gone"}`<br>`request_parse_body()` = `{"fields":{"a_b":"1","c_d":"2","e":"3","f_g":"4","h":{"i.j":"5"}},"files":{"a_b":{"name":"1.txt","full_path":"1.txt","type":"text/plain","tmp_name":"/tmp/phpb3iev812vvfcdAMOWEz","error":0,"size":12},"c_d":{"name":"2.txt","full_path":"2.txt","type":"text/plain","tmp_name":"/tmp/phpajgsa08d2liafjiJSqs","error":0,"size":12},"e":{"name":"3.txt","full_path":"3.txt","type":"text/plain","tmp_name":"/tmp/phpbel33o600is29SBPxrR","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpb3iev812vvfcdAMOWEz":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpajgsa08d2liafjiJSqs":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpbel33o600is29SBPxrR":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"a_b":"1","c_d":"2","e":"3"}`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"a_b":"1","c_d":"2","e":"3","f_g":"4","h":{"i.j":"5"}}` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phppnbl3jto22431WM3Xv4":"gone"}`<br>`request_parse_body()` = `{"fields":{"a_b":"1","c_d":"2","e":"3","f_g":"4","h":{"i.j":"5"}},"files":{"a_b":{"name":"1.txt","full_path":"1.txt","type":"text/plain","tmp_name":"/tmp/phpmm5hl22k17sg9vVSCYG","error":0,"size":12},"c_d":{"name":"2.txt","full_path":"2.txt","type":"text/plain","tmp_name":"/tmp/php132brtvcguoocMjllsO","error":0,"size":12},"e":{"name":"3.txt","full_path":"3.txt","type":"text/plain","tmp_name":"/tmp/php6dr0c5n9mk368NzKMOX","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpmm5hl22k17sg9vVSCYG":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/php132brtvcguoocMjllsO":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/php6dr0c5n9mk368NzKMOX":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"a_b":"1","c_d":"2","e":"3"}`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"a_b":"1","c_d":"2","e":"3","f_g":"4","h":{"i.j":"5"}}` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpl8ik9n5fo7f07oaZRdJ":"gone"}`<br>`request_parse_body()` = `{"fields":{"a_b":"1","c_d":"2","e":"3","f_g":"4","h":{"i.j":"5"}},"files":{"a_b":{"name":"1.txt","full_path":"1.txt","type":"text/plain","tmp_name":"/tmp/phpvgjctn7bt10lfWbamk6","error":0,"size":12},"c_d":{"name":"2.txt","full_path":"2.txt","type":"text/plain","tmp_name":"/tmp/phpmjqakom68mi37WceI76","error":0,"size":12},"e":{"name":"3.txt","full_path":"3.txt","type":"text/plain","tmp_name":"/tmp/phpbolkrolvgjqt7ZFinvc","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpvgjctn7bt10lfWbamk6":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpmjqakom68mi37WceI76":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpbolkrolvgjqt7ZFinvc":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"a_b":"1","c_d":"2","e":"3"}`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"a_b":"1","c_d":"2","e":"3","f_g":"4","h":{"i.j":"5"}}` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpb6mbc6i29k2f4DVANSi":"gone"}`<br>`request_parse_body()` = `{"fields":{"a_b":"1","c_d":"2","e":"3","f_g":"4","h":{"i.j":"5"}},"files":{"a_b":{"name":"1.txt","full_path":"1.txt","type":"text/plain","tmp_name":"/tmp/phprmnn06n43eiqcQhWf1m","error":0,"size":12},"c_d":{"name":"2.txt","full_path":"2.txt","type":"text/plain","tmp_name":"/tmp/php94eqru0j8vgteDoI8Qc","error":0,"size":12},"e":{"name":"3.txt","full_path":"3.txt","type":"text/plain","tmp_name":"/tmp/php2fogeghu008ee0C0he0","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phprmnn06n43eiqcQhWf1m":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/php94eqru0j8vgteDoI8Qc":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/php2fogeghu008ee0C0he0":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"a_b":"1","c_d":"2","e":"3"}`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"a_b":"1","c_d":"2","e":"3","f_g":"4","h":{"i.j":"5"}}` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpdn61u8ivsv153wkHxIH":"gone"}`<br>`request_parse_body()` = `{"fields":{"a_b":"1","c_d":"2","e":"3","f_g":"4","h":{"i.j":"5"}},"files":{"a_b":{"name":"1.txt","full_path":"1.txt","type":"text/plain","tmp_name":"/tmp/phpgpug9q19qjt42VyiaQ6","error":0,"size":12},"c_d":{"name":"2.txt","full_path":"2.txt","type":"text/plain","tmp_name":"/tmp/phpejvlg224tjrn2J197t2","error":0,"size":12},"e":{"name":"3.txt","full_path":"3.txt","type":"text/plain","tmp_name":"/tmp/phpj7lo55u7m4845huphry","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpgpug9q19qjt42VyiaQ6":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpejvlg224tjrn2J197t2":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpj7lo55u7m4845huphry":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"a_b":"1","c_d":"2","e":"3"}`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"a_b":"1","c_d":"2","e":"3","f_g":"4","h":{"i.j":"5"}}` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php87dtmo04ul5o4PgXYdp":"gone"}`<br>`request_parse_body()` = `{"fields":{"a_b":"1","c_d":"2","e":"3","f_g":"4","h":{"i.j":"5"}},"files":{"a_b":{"name":"1.txt","full_path":"1.txt","type":"text/plain","tmp_name":"/tmp/php1ar3ih20nuq6aS3ZxjZ","error":0,"size":12},"c_d":{"name":"2.txt","full_path":"2.txt","type":"text/plain","tmp_name":"/tmp/phpm64t8fcimeju5aArwts","error":0,"size":12},"e":{"name":"3.txt","full_path":"3.txt","type":"text/plain","tmp_name":"/tmp/php290khgeudghg3KEyf9y","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php1ar3ih20nuq6aS3ZxjZ":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpm64t8fcimeju5aArwts":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/php290khgeudghg3KEyf9y":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"a_b":"1","c_d":"2","e":"3"}`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"a_b":"1","c_d":"2","e":"3","f_g":"4","h":{"i.j":"5"}}` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php0alvabg3fpif295ExoM":"gone"}`<br>`request_parse_body()` = `{"fields":{"a_b":"1","c_d":"2","e":"3","f_g":"4","h":{"i.j":"5"}},"files":{"a_b":{"name":"1.txt","full_path":"1.txt","type":"text/plain","tmp_name":"/tmp/phpm3m7sl7dddr876aAG9D","error":0,"size":12},"c_d":{"name":"2.txt","full_path":"2.txt","type":"text/plain","tmp_name":"/tmp/phpvql4b17d3ja19LiBih6","error":0,"size":12},"e":{"name":"3.txt","full_path":"3.txt","type":"text/plain","tmp_name":"/tmp/phpcpscv102sqgke1HIEp2","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpm3m7sl7dddr876aAG9D":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpvql4b17d3ja19LiBih6":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpcpscv102sqgke1HIEp2":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"a_b":"1","c_d":"2","e":"3"}`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"a_b":"1","c_d":"2","e":"3","f_g":"4","h":{"i.j":"5"}}` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpl178k9u8unnddCJEDNn":"gone"}`<br>`request_parse_body()` = `{"fields":{"a_b":"1","c_d":"2","e":"3","f_g":"4","h":{"i.j":"5"}},"files":{"a_b":{"name":"1.txt","full_path":"1.txt","type":"text/plain","tmp_name":"/tmp/phpalp3q8m3jhj65A9fXJT","error":0,"size":12},"c_d":{"name":"2.txt","full_path":"2.txt","type":"text/plain","tmp_name":"/tmp/php92to2k4gqs6sfQ6ArpS","error":0,"size":12},"e":{"name":"3.txt","full_path":"3.txt","type":"text/plain","tmp_name":"/tmp/phpcgsec8cjmqj0b2ZPA0I","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpalp3q8m3jhj65A9fXJT":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/php92to2k4gqs6sfQ6ArpS":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpcgsec8cjmqj0b2ZPA0I":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"a_b":"1","c_d":"2","e":"3"}`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"a_b":"1","c_d":"2","e":"3","f_g":"4","h":{"i.j":"5"}}` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpvnhoqgfuusop9Jf6l9T":"gone"}`<br>`request_parse_body()` = `{"fields":{"a_b":"1","c_d":"2","e":"3","f_g":"4","h":{"i.j":"5"}},"files":{"a_b":{"name":"1.txt","full_path":"1.txt","type":"text/plain","tmp_name":"/tmp/phpea3821mq64mv5zJla7z","error":0,"size":12},"c_d":{"name":"2.txt","full_path":"2.txt","type":"text/plain","tmp_name":"/tmp/php6ksd3iiom8do4Lv0vmR","error":0,"size":12},"e":{"name":"3.txt","full_path":"3.txt","type":"text/plain","tmp_name":"/tmp/phpq9a727rotbg91T2ZL19","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpea3821mq64mv5zJla7z":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/php6ksd3iiom8do4Lv0vmR":{"exists":true,"is_uploaded_file()":true,"bytes":12},"/tmp/phpq9a727rotbg91T2ZL19":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"a_b":"1","c_d":"2","e":"3"}`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"a_b":"1","c_d":"2","e":"3","f_g":"4","h":{"i.j":"5"}}` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"a.b\":{\"name\":\"1.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload2245476955\"},\"cd\":{\"name\":\"2.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload1923333469\"},\"e\":{\"name\":\"3.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload1092806117\"},\"f\":{\"g\":{\"name\":\"4.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload3391510862\"}},\"h\":{\"i.j\":{\"name\":\"5.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload3195235597\"}}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload2021017659":"gone"}`<br>`payload body` = `"{\"a.b\":\"1\",\"cd\":\"2\",\"e\":\"3\",\"f\":{\"g\":\"4\"},\"h\":{\"i.j\":\"5\"}}"`<br>`temporary files` = `{"/tmp/upload2245476955":{"exists":true,"is_uploaded_file()":false,"bytes":12},"/tmp/upload1923333469":{"exists":true,"is_uploaded_file()":false,"bytes":12},"/tmp/upload1092806117":{"exists":true,"is_uploaded_file()":false,"bytes":12},"/tmp/upload3391510862":{"exists":true,"is_uploaded_file()":false,"bytes":12},"/tmp/upload3195235597":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"a.b\":{\"name\":\"1.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload478195499\"},\"cd\":{\"name\":\"2.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload2323026723\"},\"e\":{\"name\":\"3.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload3669903497\"},\"f\":{\"g\":{\"name\":\"4.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload3929258278\"}},\"h\":{\"i.j\":{\"name\":\"5.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload1953815807\"}}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload3860147585":"gone"}`<br>`payload body` = `"{\"a.b\":\"1\",\"cd\":\"2\",\"e\":\"3\",\"f\":{\"g\":\"4\"},\"h\":{\"i.j\":\"5\"}}"`<br>`temporary files` = `{"/tmp/upload478195499":{"exists":true,"is_uploaded_file()":false,"bytes":12},"/tmp/upload2323026723":{"exists":true,"is_uploaded_file()":false,"bytes":12},"/tmp/upload3669903497":{"exists":true,"is_uploaded_file()":false,"bytes":12},"/tmp/upload3929258278":{"exists":true,"is_uploaded_file()":false,"bytes":12},"/tmp/upload1953815807":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"903 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"903 bytes"`<br>`temporary files` = `[]` |

### Results for `put-collision`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php5njpptrfqf5ncIh2MrC":"gone","/tmp/php670jg3epl4l3awqQItu":"gone","/tmp/phpt5cdtpka8cjsaoJyPVK":"gone"}`<br>`request_parse_body()` = `{"fields":{"m_n":"4"},"files":{"m_n":{"name":"3.txt","full_path":"3.txt","type":"text/plain","tmp_name":"/tmp/phphfsa5a2kj6554yXWKI6","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phphfsa5a2kj6554yXWKI6":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"m_n":"3"}`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"m_n":"4"}` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phphltcaivbmjj42IEenaY":"gone","/tmp/phpbgo1ta4tbc0rfyeOHkb":"gone","/tmp/php6m35q7k106s136xsI0j":"gone"}`<br>`request_parse_body()` = `{"fields":{"m_n":"4"},"files":{"m_n":{"name":"3.txt","full_path":"3.txt","type":"text/plain","tmp_name":"/tmp/php3ct3cmfebe039fClrRr","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php3ct3cmfebe039fClrRr":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"m_n":"3"}`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"m_n":"4"}` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php8e4kc9bfm7pscg2RQHq":"gone","/tmp/phpugsohu5bmbaaeCGOkRk":"gone","/tmp/phpofgidt5r8sa70RnHV6Q":"gone"}`<br>`request_parse_body()` = `{"fields":{"m_n":"4"},"files":{"m_n":{"name":"3.txt","full_path":"3.txt","type":"text/plain","tmp_name":"/tmp/php6urudt4s3lrd3KS1rB7","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php6urudt4s3lrd3KS1rB7":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"m_n":"3"}`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"m_n":"4"}` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpb3iev812vvfcdAMOWEz":"gone","/tmp/phpajgsa08d2liafjiJSqs":"gone","/tmp/phpbel33o600is29SBPxrR":"gone"}`<br>`request_parse_body()` = `{"fields":{"m_n":"4"},"files":{"m_n":{"name":"3.txt","full_path":"3.txt","type":"text/plain","tmp_name":"/tmp/php30gst3k9hs5hctLekAh","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php30gst3k9hs5hctLekAh":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"m_n":"3"}`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"m_n":"4"}` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpmm5hl22k17sg9vVSCYG":"gone","/tmp/php132brtvcguoocMjllsO":"gone","/tmp/php6dr0c5n9mk368NzKMOX":"gone"}`<br>`request_parse_body()` = `{"fields":{"m_n":"4"},"files":{"m_n":{"name":"3.txt","full_path":"3.txt","type":"text/plain","tmp_name":"/tmp/php55f524c6ag3nap76UT7","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php55f524c6ag3nap76UT7":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"m_n":"3"}`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"m_n":"4"}` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpvgjctn7bt10lfWbamk6":"gone","/tmp/phpmjqakom68mi37WceI76":"gone","/tmp/phpbolkrolvgjqt7ZFinvc":"gone"}`<br>`request_parse_body()` = `{"fields":{"m_n":"4"},"files":{"m_n":{"name":"3.txt","full_path":"3.txt","type":"text/plain","tmp_name":"/tmp/phpt39fmu0cuv5l3ZjDQYI","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpt39fmu0cuv5l3ZjDQYI":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"m_n":"3"}`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"m_n":"4"}` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phprmnn06n43eiqcQhWf1m":"gone","/tmp/php94eqru0j8vgteDoI8Qc":"gone","/tmp/php2fogeghu008ee0C0he0":"gone"}`<br>`request_parse_body()` = `{"fields":{"m_n":"4"},"files":{"m_n":{"name":"3.txt","full_path":"3.txt","type":"text/plain","tmp_name":"/tmp/php5nsh1bdrvpnhdvKiAzn","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php5nsh1bdrvpnhdvKiAzn":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"m_n":"3"}`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"m_n":"4"}` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpgpug9q19qjt42VyiaQ6":"gone","/tmp/phpejvlg224tjrn2J197t2":"gone","/tmp/phpj7lo55u7m4845huphry":"gone"}`<br>`request_parse_body()` = `{"fields":{"m_n":"4"},"files":{"m_n":{"name":"3.txt","full_path":"3.txt","type":"text/plain","tmp_name":"/tmp/php25f1g0gmndb2b472HSs","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php25f1g0gmndb2b472HSs":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"m_n":"3"}`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"m_n":"4"}` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php1ar3ih20nuq6aS3ZxjZ":"gone","/tmp/phpm64t8fcimeju5aArwts":"gone","/tmp/php290khgeudghg3KEyf9y":"gone"}`<br>`request_parse_body()` = `{"fields":{"m_n":"4"},"files":{"m_n":{"name":"3.txt","full_path":"3.txt","type":"text/plain","tmp_name":"/tmp/php2ps49vnmrvtn0df65VU","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php2ps49vnmrvtn0df65VU":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"m_n":"3"}`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"m_n":"4"}` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpm3m7sl7dddr876aAG9D":"gone","/tmp/phpvql4b17d3ja19LiBih6":"gone","/tmp/phpcpscv102sqgke1HIEp2":"gone"}`<br>`request_parse_body()` = `{"fields":{"m_n":"4"},"files":{"m_n":{"name":"3.txt","full_path":"3.txt","type":"text/plain","tmp_name":"/tmp/phpke1avsroji6u6EySGRB","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpke1avsroji6u6EySGRB":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"m_n":"3"}`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"m_n":"4"}` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpalp3q8m3jhj65A9fXJT":"gone","/tmp/php92to2k4gqs6sfQ6ArpS":"gone","/tmp/phpcgsec8cjmqj0b2ZPA0I":"gone"}`<br>`request_parse_body()` = `{"fields":{"m_n":"4"},"files":{"m_n":{"name":"3.txt","full_path":"3.txt","type":"text/plain","tmp_name":"/tmp/phpc7h202j0v9n14sWcg8F","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpc7h202j0v9n14sWcg8F":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"m_n":"3"}`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"m_n":"4"}` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpea3821mq64mv5zJla7z":"gone","/tmp/php6ksd3iiom8do4Lv0vmR":"gone","/tmp/phpq9a727rotbg91T2ZL19":"gone"}`<br>`request_parse_body()` = `{"fields":{"m_n":"4"},"files":{"m_n":{"name":"3.txt","full_path":"3.txt","type":"text/plain","tmp_name":"/tmp/php0dk7at5nmb1tbubuqel","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php0dk7at5nmb1tbubuqel":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"m_n":"3"}`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"m_n":"4"}` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"m\":{\"n\":{\"name\":\"4.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload4258020313\"}},\"m.n\":{\"name\":\"1.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload2756436169\"},\"m_n\":{\"name\":\"2.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload2756204802\"},\"mn\":{\"name\":\"3.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload2201153693\"}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload2245476955":"gone","/tmp/upload1923333469":"gone","/tmp/upload1092806117":"gone","/tmp/upload3391510862":"gone","/tmp/upload3195235597":"gone"}`<br>`payload body` = `"{\"m\":{\"n\":\"4\"},\"m.n\":\"1\",\"m_n\":\"2\",\"mn\":\"3\"}"`<br>`temporary files` = `{"/tmp/upload4258020313":{"exists":true,"is_uploaded_file()":false,"bytes":12},"/tmp/upload2756436169":{"exists":true,"is_uploaded_file()":false,"bytes":12},"/tmp/upload2756204802":{"exists":true,"is_uploaded_file()":false,"bytes":12},"/tmp/upload2201153693":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"m\":{\"n\":{\"name\":\"4.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload3736340650\"}},\"m.n\":{\"name\":\"1.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload524910905\"},\"m_n\":{\"name\":\"2.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload2421228759\"},\"mn\":{\"name\":\"3.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload2763775744\"}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload478195499":"gone","/tmp/upload2323026723":"gone","/tmp/upload3669903497":"gone","/tmp/upload3929258278":"gone","/tmp/upload1953815807":"gone"}`<br>`payload body` = `"{\"m\":{\"n\":\"4\"},\"m.n\":\"1\",\"m_n\":\"2\",\"mn\":\"3\"}"`<br>`temporary files` = `{"/tmp/upload3736340650":{"exists":true,"is_uploaded_file()":false,"bytes":12},"/tmp/upload524910905":{"exists":true,"is_uploaded_file()":false,"bytes":12},"/tmp/upload2421228759":{"exists":true,"is_uploaded_file()":false,"bytes":12},"/tmp/upload2763775744":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"722 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"722 bytes"`<br>`temporary files` = `[]` |

### Results for `put-malformed`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phphfsa5a2kj6554yXWKI6":"gone"}`<br>`request_parse_body()` = `{"fields":{"m]n_":"1","p":{"q":"3"},"y":{"[z":"4"}},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"m]n_":"1","p":{"q":"3"},"y":{"[z":"4"}}` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php3ct3cmfebe039fClrRr":"gone"}`<br>`request_parse_body()` = `{"fields":{"m]n_":"1","p":{"q":"3"},"y":{"[z":"4"}},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"m]n_":"1","p":{"q":"3"},"y":{"[z":"4"}}` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php6urudt4s3lrd3KS1rB7":"gone"}`<br>`request_parse_body()` = `{"fields":{"m]n_":"1","p":{"q":"3"},"y":{"[z":"4"}},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"m]n_":"1","p":{"q":"3"},"y":{"[z":"4"}}` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php30gst3k9hs5hctLekAh":"gone"}`<br>`request_parse_body()` = `{"fields":{"m]n_":"1","p":{"q":"3"},"y":{"[z":"4"}},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"m]n_":"1","p":{"q":"3"},"y":{"[z":"4"}}` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php55f524c6ag3nap76UT7":"gone"}`<br>`request_parse_body()` = `{"fields":{"m]n_":"1","p":{"q":"3"},"y":{"[z":"4"}},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"m]n_":"1","p":{"q":"3"},"y":{"[z":"4"}}` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpt39fmu0cuv5l3ZjDQYI":"gone"}`<br>`request_parse_body()` = `{"fields":{"m]n_":"1","p":{"q":"3"},"y":{"[z":"4"}},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"m]n_":"1","p":{"q":"3"},"y":{"[z":"4"}}` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php5nsh1bdrvpnhdvKiAzn":"gone"}`<br>`request_parse_body()` = `{"fields":{"m]n_":"1","p":{"q":"3"},"y":{"[z":"4"}},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"m]n_":"1","p":{"q":"3"},"y":{"[z":"4"}}` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php25f1g0gmndb2b472HSs":"gone"}`<br>`request_parse_body()` = `{"fields":{"m]n_":"1","p":{"q":"3"},"y":{"[z":"4"}},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"m]n_":"1","p":{"q":"3"},"y":{"[z":"4"}}` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php2ps49vnmrvtn0df65VU":"gone"}`<br>`request_parse_body()` = `{"fields":{"m]n_":"1","p":{"q":"3"},"y":{"[z":"4"}},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"m]n_":"1","p":{"q":"3"},"y":{"[z":"4"}}` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpke1avsroji6u6EySGRB":"gone"}`<br>`request_parse_body()` = `{"fields":{"m]n_":"1","p":{"q":"3"},"y":{"[z":"4"}},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"m]n_":"1","p":{"q":"3"},"y":{"[z":"4"}}` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpc7h202j0v9n14sWcg8F":"gone"}`<br>`request_parse_body()` = `{"fields":{"m]n_":"1","p":{"q":"3"},"y":{"[z":"4"}},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"m]n_":"1","p":{"q":"3"},"y":{"[z":"4"}}` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php0dk7at5nmb1tbubuqel":"gone"}`<br>`request_parse_body()` = `{"fields":{"m]n_":"1","p":{"q":"3"},"y":{"[z":"4"}},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"m]n_":"1","p":{"q":"3"},"y":{"[z":"4"}}` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"\":{\"o\":{\"name\":\"2.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload3977958456\"}},\"m\":{\"n\":{\"name\":\"1.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload1095985972\"}},\"p\":{\"q\":{\"r\":{\"name\":\"3.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload639481162\"}}},\"y\":{\"z\":[{\"name\":\"4.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload1303781891\"}]}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload4258020313":"gone","/tmp/upload2756436169":"gone","/tmp/upload2756204802":"gone","/tmp/upload2201153693":"gone"}`<br>`payload body` = `"{\"\":{\"o\":\"2\"},\"m\":{\"n\":\"1\"},\"p\":{\"q\":{\"r\":\"3\"}},\"y\":{\"z\":[\"4\"]}}"`<br>`temporary files` = `{"/tmp/upload3977958456":{"exists":true,"is_uploaded_file()":false,"bytes":12},"/tmp/upload1095985972":{"exists":true,"is_uploaded_file()":false,"bytes":12},"/tmp/upload639481162":{"exists":true,"is_uploaded_file()":false,"bytes":12},"/tmp/upload1303781891":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"\":{\"o\":{\"name\":\"2.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload3919747656\"}},\"m\":{\"n\":{\"name\":\"1.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload1911558672\"}},\"p\":{\"q\":{\"r\":{\"name\":\"3.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload296818529\"}}},\"y\":{\"z\":[{\"name\":\"4.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload2557835816\"}]}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload3736340650":"gone","/tmp/upload524910905":"gone","/tmp/upload2421228759":"gone","/tmp/upload2763775744":"gone"}`<br>`payload body` = `"{\"\":{\"o\":\"2\"},\"m\":{\"n\":\"1\"},\"p\":{\"q\":{\"r\":\"3\"}},\"y\":{\"z\":[\"4\"]}}"`<br>`temporary files` = `{"/tmp/upload3919747656":{"exists":true,"is_uploaded_file()":false,"bytes":12},"/tmp/upload1911558672":{"exists":true,"is_uploaded_file()":false,"bytes":12},"/tmp/upload296818529":{"exists":true,"is_uploaded_file()":false,"bytes":12},"/tmp/upload2557835816":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"734 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"734 bytes"`<br>`temporary files` = `[]` |

### Results for `put-alone-open-bracket`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"f_g":"1"},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"f_g":"1"}` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"f_g":"1"},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"f_g":"1"}` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"f_g":"1"},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"f_g":"1"}` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"f_g":"1"},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"f_g":"1"}` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"f_g":"1"},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"f_g":"1"}` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"f_g":"1"},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"f_g":"1"}` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"f_g":"1"},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"f_g":"1"}` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"f_g":"1"},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"f_g":"1"}` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"f_g":"1"},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"f_g":"1"}` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"f_g":"1"},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"f_g":"1"}` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"f_g":"1"},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"f_g":"1"}` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"f_g":"1"},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"f_g":"1"}` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"f\":{\"g\":{\"name\":\"1.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload2828580966\"}}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload3977958456":"gone","/tmp/upload1095985972":"gone","/tmp/upload639481162":"gone","/tmp/upload1303781891":"gone"}`<br>`payload body` = `"{\"f\":{\"g\":\"1\"}}"`<br>`temporary files` = `{"/tmp/upload2828580966":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"f\":{\"g\":{\"name\":\"1.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload1170265674\"}}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload3919747656":"gone","/tmp/upload1911558672":"gone","/tmp/upload296818529":"gone","/tmp/upload2557835816":"gone"}`<br>`payload body` = `"{\"f\":{\"g\":\"1\"}}"`<br>`temporary files` = `{"/tmp/upload1170265674":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"191 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"191 bytes"`<br>`temporary files` = `[]` |

### Results for `put-alone-dot-in-brackets`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"h":{"i.j":"1"}},"files":{"h":{"name":{"i.j":"1.txt"},"full_path":{"i.j":"1.txt"},"type":{"i.j":"text/plain"},"tmp_name":{"i.j":"/tmp/php85q5dbfpdflq0MRQGHd"},"error":{"i.j":0},"size":{"i.j":12}}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php85q5dbfpdflq0MRQGHd":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"h":{"i.j":"1"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"h":{"i.j":"1"}},"files":{"h":{"name":{"i.j":"1.txt"},"full_path":{"i.j":"1.txt"},"type":{"i.j":"text/plain"},"tmp_name":{"i.j":"/tmp/phpvnn3nskl7oal6s45Ned"},"error":{"i.j":0},"size":{"i.j":12}}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpvnn3nskl7oal6s45Ned":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"h":{"i.j":"1"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"h":{"i.j":"1"}},"files":{"h":{"name":{"i.j":"1.txt"},"full_path":{"i.j":"1.txt"},"type":{"i.j":"text/plain"},"tmp_name":{"i.j":"/tmp/phpggg7v00u77pr1041XAD"},"error":{"i.j":0},"size":{"i.j":12}}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpggg7v00u77pr1041XAD":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"h":{"i.j":"1"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"h":{"i.j":"1"}},"files":{"h":{"name":{"i.j":"1.txt"},"full_path":{"i.j":"1.txt"},"type":{"i.j":"text/plain"},"tmp_name":{"i.j":"/tmp/phph2b839pqig509g8Bbcl"},"error":{"i.j":0},"size":{"i.j":12}}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phph2b839pqig509g8Bbcl":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"h":{"i.j":"1"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"h":{"i.j":"1"}},"files":{"h":{"name":{"i.j":"1.txt"},"full_path":{"i.j":"1.txt"},"type":{"i.j":"text/plain"},"tmp_name":{"i.j":"/tmp/phphfb8sf4t44a776DSqMW"},"error":{"i.j":0},"size":{"i.j":12}}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phphfb8sf4t44a776DSqMW":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"h":{"i.j":"1"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"h":{"i.j":"1"}},"files":{"h":{"name":{"i.j":"1.txt"},"full_path":{"i.j":"1.txt"},"type":{"i.j":"text/plain"},"tmp_name":{"i.j":"/tmp/phpg9un7nelkse86RWmVPl"},"error":{"i.j":0},"size":{"i.j":12}}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpg9un7nelkse86RWmVPl":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"h":{"i.j":"1"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"h":{"i.j":"1"}},"files":{"h":{"name":{"i.j":"1.txt"},"full_path":{"i.j":"1.txt"},"type":{"i.j":"text/plain"},"tmp_name":{"i.j":"/tmp/php8e56q55dleal5FKyihR"},"error":{"i.j":0},"size":{"i.j":12}}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php8e56q55dleal5FKyihR":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"h":{"i.j":"1"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"h":{"i.j":"1"}},"files":{"h":{"name":{"i.j":"1.txt"},"full_path":{"i.j":"1.txt"},"type":{"i.j":"text/plain"},"tmp_name":{"i.j":"/tmp/phph94pcu0oe5po9Pxg69P"},"error":{"i.j":0},"size":{"i.j":12}}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phph94pcu0oe5po9Pxg69P":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"h":{"i.j":"1"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"h":{"i.j":"1"}},"files":{"h":{"name":{"i.j":"1.txt"},"full_path":{"i.j":"1.txt"},"type":{"i.j":"text/plain"},"tmp_name":{"i.j":"/tmp/phpimhvton3btfa2eeyzR2"},"error":{"i.j":0},"size":{"i.j":12}}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpimhvton3btfa2eeyzR2":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"h":{"i.j":"1"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"h":{"i.j":"1"}},"files":{"h":{"name":{"i.j":"1.txt"},"full_path":{"i.j":"1.txt"},"type":{"i.j":"text/plain"},"tmp_name":{"i.j":"/tmp/phppf5khdngujt66ePseWq"},"error":{"i.j":0},"size":{"i.j":12}}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phppf5khdngujt66ePseWq":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"h":{"i.j":"1"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"h":{"i.j":"1"}},"files":{"h":{"name":{"i.j":"1.txt"},"full_path":{"i.j":"1.txt"},"type":{"i.j":"text/plain"},"tmp_name":{"i.j":"/tmp/phpla2ocnr36djv1XwOtHh"},"error":{"i.j":0},"size":{"i.j":12}}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpla2ocnr36djv1XwOtHh":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"h":{"i.j":"1"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"h":{"i.j":"1"}},"files":{"h":{"name":{"i.j":"1.txt"},"full_path":{"i.j":"1.txt"},"type":{"i.j":"text/plain"},"tmp_name":{"i.j":"/tmp/phpfb9hg90jcs6ecaQW1wq"},"error":{"i.j":0},"size":{"i.j":12}}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpfb9hg90jcs6ecaQW1wq":{"exists":true,"is_uploaded_file()":true,"bytes":12}}`<br>`files as a tree` = `{"h":{"i.j":"1"}}`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"h\":{\"i.j\":{\"name\":\"1.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload1994997511\"}}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload2828580966":"gone"}`<br>`payload body` = `"{\"h\":{\"i.j\":\"1\"}}"`<br>`temporary files` = `{"/tmp/upload1994997511":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"h\":{\"i.j\":{\"name\":\"1.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload54228279\"}}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload1170265674":"gone"}`<br>`payload body` = `"{\"h\":{\"i.j\":\"1\"}}"`<br>`temporary files` = `{"/tmp/upload54228279":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"197 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"197 bytes"`<br>`temporary files` = `[]` |

### Results for `put-alone-close-first`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php85q5dbfpdflq0MRQGHd":"gone"}`<br>`request_parse_body()` = `{"fields":{"m]n_":"1"},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"m]n_":"1"}` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpvnn3nskl7oal6s45Ned":"gone"}`<br>`request_parse_body()` = `{"fields":{"m]n_":"1"},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"m]n_":"1"}` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpggg7v00u77pr1041XAD":"gone"}`<br>`request_parse_body()` = `{"fields":{"m]n_":"1"},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"m]n_":"1"}` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phph2b839pqig509g8Bbcl":"gone"}`<br>`request_parse_body()` = `{"fields":{"m]n_":"1"},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"m]n_":"1"}` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phphfb8sf4t44a776DSqMW":"gone"}`<br>`request_parse_body()` = `{"fields":{"m]n_":"1"},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"m]n_":"1"}` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpg9un7nelkse86RWmVPl":"gone"}`<br>`request_parse_body()` = `{"fields":{"m]n_":"1"},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"m]n_":"1"}` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php8e56q55dleal5FKyihR":"gone"}`<br>`request_parse_body()` = `{"fields":{"m]n_":"1"},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"m]n_":"1"}` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phph94pcu0oe5po9Pxg69P":"gone"}`<br>`request_parse_body()` = `{"fields":{"m]n_":"1"},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"m]n_":"1"}` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpimhvton3btfa2eeyzR2":"gone"}`<br>`request_parse_body()` = `{"fields":{"m]n_":"1"},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"m]n_":"1"}` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phppf5khdngujt66ePseWq":"gone"}`<br>`request_parse_body()` = `{"fields":{"m]n_":"1"},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"m]n_":"1"}` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpla2ocnr36djv1XwOtHh":"gone"}`<br>`request_parse_body()` = `{"fields":{"m]n_":"1"},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"m]n_":"1"}` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpfb9hg90jcs6ecaQW1wq":"gone"}`<br>`request_parse_body()` = `{"fields":{"m]n_":"1"},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"m]n_":"1"}` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"m\":{\"n\":{\"name\":\"1.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload2360167659\"}}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload1994997511":"gone"}`<br>`payload body` = `"{\"m\":{\"n\":\"1\"}}"`<br>`temporary files` = `{"/tmp/upload2360167659":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"m\":{\"n\":{\"name\":\"1.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload2866572629\"}}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload54228279":"gone"}`<br>`payload body` = `"{\"m\":{\"n\":\"1\"}}"`<br>`temporary files` = `{"/tmp/upload2866572629":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"193 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"193 bytes"`<br>`temporary files` = `[]` |

### Results for `put-alone-leading-bracket`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":[],"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":[],"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":[],"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":[],"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":[],"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":[],"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":[],"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":[],"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":[],"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":[],"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":[],"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":[],"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"same"`<br>`parse_str() against the tree` = `"same"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"\":{\"o\":{\"name\":\"1.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload3838683942\"}}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload2360167659":"gone"}`<br>`payload body` = `"{\"\":{\"o\":\"1\"}}"`<br>`temporary files` = `{"/tmp/upload3838683942":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"\":{\"o\":{\"name\":\"1.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload35580947\"}}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload2866572629":"gone"}`<br>`payload body` = `"{\"\":{\"o\":\"1\"}}"`<br>`temporary files` = `{"/tmp/upload35580947":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"191 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"191 bytes"`<br>`temporary files` = `[]` |

### Results for `put-alone-text-after-bracket`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"p":{"q":"1"}},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"p":{"q":"1"}}` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"p":{"q":"1"}},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"p":{"q":"1"}}` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"p":{"q":"1"}},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"p":{"q":"1"}}` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"p":{"q":"1"}},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"p":{"q":"1"}}` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"p":{"q":"1"}},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"p":{"q":"1"}}` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"p":{"q":"1"}},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"p":{"q":"1"}}` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"p":{"q":"1"}},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"p":{"q":"1"}}` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"p":{"q":"1"}},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"p":{"q":"1"}}` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"p":{"q":"1"}},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"p":{"q":"1"}}` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"p":{"q":"1"}},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"p":{"q":"1"}}` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"p":{"q":"1"}},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"p":{"q":"1"}}` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"p":{"q":"1"}},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"p":{"q":"1"}}` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"p\":{\"q\":{\"r\":{\"name\":\"1.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload3585279405\"}}}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload3838683942":"gone"}`<br>`payload body` = `"{\"p\":{\"q\":{\"r\":\"1\"}}}"`<br>`temporary files` = `{"/tmp/upload3585279405":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"p\":{\"q\":{\"r\":{\"name\":\"1.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload4259289142\"}}}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload35580947":"gone"}`<br>`payload body` = `"{\"p\":{\"q\":{\"r\":\"1\"}}}"`<br>`temporary files` = `{"/tmp/upload4259289142":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"195 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"195 bytes"`<br>`temporary files` = `[]` |

### Results for `put-alone-doubled-brackets`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"y":{"[z":"1"}},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"y":{"[z":"1"}}` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"y":{"[z":"1"}},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"y":{"[z":"1"}}` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"y":{"[z":"1"}},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"y":{"[z":"1"}}` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"y":{"[z":"1"}},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"y":{"[z":"1"}}` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"y":{"[z":"1"}},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"y":{"[z":"1"}}` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"y":{"[z":"1"}},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"y":{"[z":"1"}}` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"y":{"[z":"1"}},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"y":{"[z":"1"}}` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"y":{"[z":"1"}},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"y":{"[z":"1"}}` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"y":{"[z":"1"}},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"y":{"[z":"1"}}` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"y":{"[z":"1"}},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"y":{"[z":"1"}}` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"y":{"[z":"1"}},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"y":{"[z":"1"}}` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"y":{"[z":"1"}},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"y":{"[z":"1"}}` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"y\":{\"z\":[{\"name\":\"1.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload809198104\"}]}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload3585279405":"gone"}`<br>`payload body` = `"{\"y\":{\"z\":[\"1\"]}}"`<br>`temporary files` = `{"/tmp/upload809198104":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"y\":{\"z\":[{\"name\":\"1.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload2446666655\"}]}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload4259289142":"gone"}`<br>`payload body` = `"{\"y\":{\"z\":[\"1\"]}}"`<br>`temporary files` = `{"/tmp/upload2446666655":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"197 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"197 bytes"`<br>`temporary files` = `[]` |

### Results for `put-open-bracket-then-plain`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"f_g":"1","ok":"2"},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"f_g":"1","ok":"2"}` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"f_g":"1","ok":"2"},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"f_g":"1","ok":"2"}` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"f_g":"1","ok":"2"},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"f_g":"1","ok":"2"}` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"f_g":"1","ok":"2"},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"f_g":"1","ok":"2"}` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"f_g":"1","ok":"2"},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"f_g":"1","ok":"2"}` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"f_g":"1","ok":"2"},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"f_g":"1","ok":"2"}` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"f_g":"1","ok":"2"},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"f_g":"1","ok":"2"}` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"f_g":"1","ok":"2"},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"f_g":"1","ok":"2"}` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"f_g":"1","ok":"2"},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"f_g":"1","ok":"2"}` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"f_g":"1","ok":"2"},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"f_g":"1","ok":"2"}` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"f_g":"1","ok":"2"},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"f_g":"1","ok":"2"}` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"f_g":"1","ok":"2"},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]`<br>`files as a tree` = `[]`<br>`text fields against the tree` = `"differ"`<br>`parse_str() against the tree` = `{"f_g":"1","ok":"2"}` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"f\":{\"g\":{\"name\":\"1.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload2065690643\"}},\"ok\":{\"name\":\"2.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload525565118\"}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload809198104":"gone"}`<br>`payload body` = `"{\"f\":{\"g\":\"1\"},\"ok\":\"2\"}"`<br>`temporary files` = `{"/tmp/upload2065690643":{"exists":true,"is_uploaded_file()":false,"bytes":12},"/tmp/upload525565118":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"f\":{\"g\":{\"name\":\"1.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload80321473\"}},\"ok\":{\"name\":\"2.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload883566277\"}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload2446666655":"gone"}`<br>`payload body` = `"{\"f\":{\"g\":\"1\"},\"ok\":\"2\"}"`<br>`temporary files` = `{"/tmp/upload80321473":{"exists":true,"is_uploaded_file()":false,"bytes":12},"/tmp/upload883566277":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"366 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"366 bytes"`<br>`temporary files` = `[]` |

### Results for `put-filename-parent`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"x.txt","full_path":"../x.txt","type":"text/plain","tmp_name":"/tmp/phplcmhilt172ej2ERT0gJ","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phplcmhilt172ej2ERT0gJ":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"x.txt","full_path":"../x.txt","type":"text/plain","tmp_name":"/tmp/php1uchevm7kt9eevyFXFT","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php1uchevm7kt9eevyFXFT":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"x.txt","full_path":"../x.txt","type":"text/plain","tmp_name":"/tmp/php4dp857m2r4h1cAvPDbi","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php4dp857m2r4h1cAvPDbi":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"x.txt","full_path":"../x.txt","type":"text/plain","tmp_name":"/tmp/phpb9u7vgf9iljv2rWHbPL","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpb9u7vgf9iljv2rWHbPL":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"x.txt","full_path":"../x.txt","type":"text/plain","tmp_name":"/tmp/phpkj3pnqkjftem1KLss5v","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpkj3pnqkjftem1KLss5v":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"x.txt","full_path":"../x.txt","type":"text/plain","tmp_name":"/tmp/phpq46mfbrkn9i6ct3eKCy","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpq46mfbrkn9i6ct3eKCy":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"x.txt","full_path":"../x.txt","type":"text/plain","tmp_name":"/tmp/php7tn9ofm89i11d3mKC2U","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php7tn9ofm89i11d3mKC2U":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"x.txt","full_path":"../x.txt","type":"text/plain","tmp_name":"/tmp/phpq6r9gd2mmlqg7Vdrxj6","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpq6r9gd2mmlqg7Vdrxj6":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"x.txt","full_path":"../x.txt","type":"text/plain","tmp_name":"/tmp/phpnb01djmg8kksa44m8EQ","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpnb01djmg8kksa44m8EQ":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"x.txt","full_path":"../x.txt","type":"text/plain","tmp_name":"/tmp/php08lnbtsvhvvqeCIjKqX","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php08lnbtsvhvvqeCIjKqX":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"x.txt","full_path":"../x.txt","type":"text/plain","tmp_name":"/tmp/phpdu7oj1mlqf4s3M7qKPc","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpdu7oj1mlqf4s3M7qKPc":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"x.txt","full_path":"../x.txt","type":"text/plain","tmp_name":"/tmp/phpb02h2225ra7u7KwAHPV","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpb02h2225ra7u7KwAHPV":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"upload\":{\"name\":\"x.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload2682641326\"}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload2065690643":"gone","/tmp/upload525565118":"gone"}`<br>`payload body` = `"{\"after\":\"plain\"}"`<br>`temporary files` = `{"/tmp/upload2682641326":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"upload\":{\"name\":\"x.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload309384293\"}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload80321473":"gone","/tmp/upload883566277":"gone"}`<br>`payload body` = `"{\"after\":\"plain\"}"`<br>`temporary files` = `{"/tmp/upload309384293":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"203 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"203 bytes"`<br>`temporary files` = `[]` |

### Results for `put-filename-windows`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phplcmhilt172ej2ERT0gJ":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"x.txt","full_path":"C:\\dir\\x.txt","type":"text/plain","tmp_name":"/tmp/phptqkq4ci687j03USw7Sv","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phptqkq4ci687j03USw7Sv":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php1uchevm7kt9eevyFXFT":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"x.txt","full_path":"C:\\dir\\x.txt","type":"text/plain","tmp_name":"/tmp/php03ncekrtm3c4dyZPuNt","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php03ncekrtm3c4dyZPuNt":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php4dp857m2r4h1cAvPDbi":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"x.txt","full_path":"C:\\dir\\x.txt","type":"text/plain","tmp_name":"/tmp/php1vjdlu0d5ncd06Ol4Ov","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php1vjdlu0d5ncd06Ol4Ov":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpb9u7vgf9iljv2rWHbPL":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"x.txt","full_path":"C:\\dir\\x.txt","type":"text/plain","tmp_name":"/tmp/php7e1467ejmdlj54mqKop","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php7e1467ejmdlj54mqKop":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpkj3pnqkjftem1KLss5v":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"x.txt","full_path":"C:\\dir\\x.txt","type":"text/plain","tmp_name":"/tmp/phpl4d4gl02il2h5bkFd9x","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpl4d4gl02il2h5bkFd9x":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpq46mfbrkn9i6ct3eKCy":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"x.txt","full_path":"C:\\dir\\x.txt","type":"text/plain","tmp_name":"/tmp/php071p8c2idgomeDRrg35","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php071p8c2idgomeDRrg35":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php7tn9ofm89i11d3mKC2U":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"x.txt","full_path":"C:\\dir\\x.txt","type":"text/plain","tmp_name":"/tmp/php71vkbeergp9297WWIU1","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php71vkbeergp9297WWIU1":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpq6r9gd2mmlqg7Vdrxj6":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"x.txt","full_path":"C:\\dir\\x.txt","type":"text/plain","tmp_name":"/tmp/phpihlbgh05dip29UTi9Sd","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpihlbgh05dip29UTi9Sd":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpnb01djmg8kksa44m8EQ":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"x.txt","full_path":"C:\\dir\\x.txt","type":"text/plain","tmp_name":"/tmp/phprjldlqqni06peLdOwTU","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phprjldlqqni06peLdOwTU":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php08lnbtsvhvvqeCIjKqX":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"x.txt","full_path":"C:\\dir\\x.txt","type":"text/plain","tmp_name":"/tmp/phphgr69egi76q45z61GBg","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phphgr69egi76q45z61GBg":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpdu7oj1mlqf4s3M7qKPc":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"x.txt","full_path":"C:\\dir\\x.txt","type":"text/plain","tmp_name":"/tmp/phpldpj4t3rchcuaqvts62","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpldpj4t3rchcuaqvts62":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpb02h2225ra7u7KwAHPV":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"x.txt","full_path":"C:\\dir\\x.txt","type":"text/plain","tmp_name":"/tmp/php1k43lpphj7c12aL7FDy","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php1k43lpphj7c12aL7FDy":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"upload\":{\"name\":\"C:\\\\dir\\\\x.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload2031180779\"}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload2682641326":"gone"}`<br>`payload body` = `"{\"after\":\"plain\"}"`<br>`temporary files` = `{"/tmp/upload2031180779":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"upload\":{\"name\":\"C:\\\\dir\\\\x.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload2613334689\"}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload309384293":"gone"}`<br>`payload body` = `"{\"after\":\"plain\"}"`<br>`temporary files` = `{"/tmp/upload2613334689":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"207 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"207 bytes"`<br>`temporary files` = `[]` |

### Results for `put-filename-escaped-quote`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phptqkq4ci687j03USw7Sv":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"quo\"te.txt","full_path":"quo\"te.txt","type":"text/plain","tmp_name":"/tmp/phptivq5e383ch5cY4igIf","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phptivq5e383ch5cY4igIf":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php03ncekrtm3c4dyZPuNt":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"quo\"te.txt","full_path":"quo\"te.txt","type":"text/plain","tmp_name":"/tmp/phpffjd2uim7u546qUVi2a","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpffjd2uim7u546qUVi2a":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php1vjdlu0d5ncd06Ol4Ov":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"quo\"te.txt","full_path":"quo\"te.txt","type":"text/plain","tmp_name":"/tmp/phpf9r1m8sf00ak35wEmZ5","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpf9r1m8sf00ak35wEmZ5":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php7e1467ejmdlj54mqKop":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"quo\"te.txt","full_path":"quo\"te.txt","type":"text/plain","tmp_name":"/tmp/phpol87v3b6p4va1jiWubb","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpol87v3b6p4va1jiWubb":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpl4d4gl02il2h5bkFd9x":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"quo\"te.txt","full_path":"quo\"te.txt","type":"text/plain","tmp_name":"/tmp/php5i1csm0ocealbmKmPAB","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php5i1csm0ocealbmKmPAB":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php071p8c2idgomeDRrg35":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"quo\"te.txt","full_path":"quo\"te.txt","type":"text/plain","tmp_name":"/tmp/php389v4b7p7cv4dZIE10y","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php389v4b7p7cv4dZIE10y":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php71vkbeergp9297WWIU1":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"quo\"te.txt","full_path":"quo\"te.txt","type":"text/plain","tmp_name":"/tmp/phpuvs1ev7cdtngeoodo4R","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpuvs1ev7cdtngeoodo4R":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpihlbgh05dip29UTi9Sd":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"quo\"te.txt","full_path":"quo\"te.txt","type":"text/plain","tmp_name":"/tmp/phplnber3g38lgeem8mQSE","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phplnber3g38lgeem8mQSE":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phprjldlqqni06peLdOwTU":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"quo\"te.txt","full_path":"quo\"te.txt","type":"text/plain","tmp_name":"/tmp/phptfpu300lpcfl7NXD2Ek","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phptfpu300lpcfl7NXD2Ek":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phphgr69egi76q45z61GBg":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"quo\"te.txt","full_path":"quo\"te.txt","type":"text/plain","tmp_name":"/tmp/phpqvb26qfdtunb6GKHep0","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpqvb26qfdtunb6GKHep0":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpldpj4t3rchcuaqvts62":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"quo\"te.txt","full_path":"quo\"te.txt","type":"text/plain","tmp_name":"/tmp/phpheo59up1l4db3QmvBT6","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpheo59up1l4db3QmvBT6":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php1k43lpphj7c12aL7FDy":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"quo\"te.txt","full_path":"quo\"te.txt","type":"text/plain","tmp_name":"/tmp/phpgi51l3mnsa157iyBuMv","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpgi51l3mnsa157iyBuMv":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"upload\":{\"name\":\"quo\\\"te.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload865357474\"}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload2031180779":"gone"}`<br>`payload body` = `"{\"after\":\"plain\"}"`<br>`temporary files` = `{"/tmp/upload865357474":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"upload\":{\"name\":\"quo\\\"te.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload1677510383\"}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload2613334689":"gone"}`<br>`payload body` = `"{\"after\":\"plain\"}"`<br>`temporary files` = `{"/tmp/upload1677510383":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"206 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"206 bytes"`<br>`temporary files` = `[]` |

### Results for `put-filename-backslash`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phptivq5e383ch5cY4igIf":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"slash.txt","full_path":"back\\slash.txt","type":"text/plain","tmp_name":"/tmp/phprh6euhlipvtjaluWZQK","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phprh6euhlipvtjaluWZQK":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpffjd2uim7u546qUVi2a":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"slash.txt","full_path":"back\\slash.txt","type":"text/plain","tmp_name":"/tmp/php6qt0tsn8anvmcGexlo2","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php6qt0tsn8anvmcGexlo2":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpf9r1m8sf00ak35wEmZ5":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"slash.txt","full_path":"back\\slash.txt","type":"text/plain","tmp_name":"/tmp/phpuc9qekbj10t38ZH7Bzs","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpuc9qekbj10t38ZH7Bzs":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpol87v3b6p4va1jiWubb":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"slash.txt","full_path":"back\\slash.txt","type":"text/plain","tmp_name":"/tmp/phpfl7jqnr9e01u1gDGEM8","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpfl7jqnr9e01u1gDGEM8":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php5i1csm0ocealbmKmPAB":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"slash.txt","full_path":"back\\slash.txt","type":"text/plain","tmp_name":"/tmp/phplr20g9797jqsbjeH6vx","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phplr20g9797jqsbjeH6vx":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php389v4b7p7cv4dZIE10y":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"slash.txt","full_path":"back\\slash.txt","type":"text/plain","tmp_name":"/tmp/php46krbk622anicsz8iYG","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php46krbk622anicsz8iYG":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpuvs1ev7cdtngeoodo4R":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"slash.txt","full_path":"back\\slash.txt","type":"text/plain","tmp_name":"/tmp/phpcc2j4g1mrfdj1KmdWFk","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpcc2j4g1mrfdj1KmdWFk":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phplnber3g38lgeem8mQSE":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"slash.txt","full_path":"back\\slash.txt","type":"text/plain","tmp_name":"/tmp/phpv6gs9j13cv8a90DDJpb","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpv6gs9j13cv8a90DDJpb":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phptfpu300lpcfl7NXD2Ek":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"slash.txt","full_path":"back\\slash.txt","type":"text/plain","tmp_name":"/tmp/php2qh9a64ok745bD7ePop","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php2qh9a64ok745bD7ePop":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpqvb26qfdtunb6GKHep0":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"slash.txt","full_path":"back\\slash.txt","type":"text/plain","tmp_name":"/tmp/php969e897sddmscyf1IIn","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php969e897sddmscyf1IIn":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpheo59up1l4db3QmvBT6":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"slash.txt","full_path":"back\\slash.txt","type":"text/plain","tmp_name":"/tmp/phpkh6ialado4ed73f1Ulx","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpkh6ialado4ed73f1Ulx":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpgi51l3mnsa157iyBuMv":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"slash.txt","full_path":"back\\slash.txt","type":"text/plain","tmp_name":"/tmp/phpjp27ts62uqsa2HauBkq","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpjp27ts62uqsa2HauBkq":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"upload\":{\"name\":\"back\\\\slash.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload3713056828\"}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload865357474":"gone"}`<br>`payload body` = `"{\"after\":\"plain\"}"`<br>`temporary files` = `{"/tmp/upload3713056828":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"upload\":{\"name\":\"back\\\\slash.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload4023162819\"}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload1677510383":"gone"}`<br>`payload body` = `"{\"after\":\"plain\"}"`<br>`temporary files` = `{"/tmp/upload4023162819":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"210 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"210 bytes"`<br>`temporary files` = `[]` |

### Results for `put-filename-percent-quote`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phprh6euhlipvtjaluWZQK":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"pct%22quote.txt","full_path":"pct%22quote.txt","type":"text/plain","tmp_name":"/tmp/php0oeqpssdgpso80TDJUs","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php0oeqpssdgpso80TDJUs":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php6qt0tsn8anvmcGexlo2":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"pct%22quote.txt","full_path":"pct%22quote.txt","type":"text/plain","tmp_name":"/tmp/phpftp4i44kph3qfLmOEYd","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpftp4i44kph3qfLmOEYd":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpuc9qekbj10t38ZH7Bzs":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"pct%22quote.txt","full_path":"pct%22quote.txt","type":"text/plain","tmp_name":"/tmp/phpkrjqucql1qki0OT0kge","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpkrjqucql1qki0OT0kge":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpfl7jqnr9e01u1gDGEM8":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"pct%22quote.txt","full_path":"pct%22quote.txt","type":"text/plain","tmp_name":"/tmp/php2v7bjk7hue235h45vKp","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php2v7bjk7hue235h45vKp":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phplr20g9797jqsbjeH6vx":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"pct%22quote.txt","full_path":"pct%22quote.txt","type":"text/plain","tmp_name":"/tmp/phptrocs5httglc2zYiiZV","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phptrocs5httglc2zYiiZV":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php46krbk622anicsz8iYG":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"pct%22quote.txt","full_path":"pct%22quote.txt","type":"text/plain","tmp_name":"/tmp/php776dggvcuvlr2nXR42B","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php776dggvcuvlr2nXR42B":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpcc2j4g1mrfdj1KmdWFk":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"pct%22quote.txt","full_path":"pct%22quote.txt","type":"text/plain","tmp_name":"/tmp/phpbdtuj0b4q8kndMtquHY","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpbdtuj0b4q8kndMtquHY":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpv6gs9j13cv8a90DDJpb":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"pct%22quote.txt","full_path":"pct%22quote.txt","type":"text/plain","tmp_name":"/tmp/phpivkhvdpo367v7cVvgra","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpivkhvdpo367v7cVvgra":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php2qh9a64ok745bD7ePop":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"pct%22quote.txt","full_path":"pct%22quote.txt","type":"text/plain","tmp_name":"/tmp/phpi3242i7a8lb37Ej6rty","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpi3242i7a8lb37Ej6rty":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php969e897sddmscyf1IIn":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"pct%22quote.txt","full_path":"pct%22quote.txt","type":"text/plain","tmp_name":"/tmp/phpsu36fm77qngc8QrFegg","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpsu36fm77qngc8QrFegg":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpkh6ialado4ed73f1Ulx":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"pct%22quote.txt","full_path":"pct%22quote.txt","type":"text/plain","tmp_name":"/tmp/phpho11djsrmbb01GjWDqC","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpho11djsrmbb01GjWDqC":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpjp27ts62uqsa2HauBkq":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"pct%22quote.txt","full_path":"pct%22quote.txt","type":"text/plain","tmp_name":"/tmp/phpeoaj6varu648f7D2wTr","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpeoaj6varu648f7D2wTr":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"upload\":{\"name\":\"pct%22quote.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload2312420981\"}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload3713056828":"gone"}`<br>`payload body` = `"{\"after\":\"plain\"}"`<br>`temporary files` = `{"/tmp/upload2312420981":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"upload\":{\"name\":\"pct%22quote.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload1025034643\"}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload4023162819":"gone"}`<br>`payload body` = `"{\"after\":\"plain\"}"`<br>`temporary files` = `{"/tmp/upload1025034643":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"210 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"210 bytes"`<br>`temporary files` = `[]` |

### Results for `put-filename-utf8`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php0oeqpssdgpso80TDJUs":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"\\xC3\\xA9.txt","full_path":"\\xC3\\xA9.txt","type":"text/plain","tmp_name":"/tmp/php4drkbpfu85lndj7c5UH","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php4drkbpfu85lndj7c5UH":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpftp4i44kph3qfLmOEYd":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"\\xC3\\xA9.txt","full_path":"\\xC3\\xA9.txt","type":"text/plain","tmp_name":"/tmp/php8b02o9pht5hbbSvN9B7","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php8b02o9pht5hbbSvN9B7":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpkrjqucql1qki0OT0kge":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"\\xC3\\xA9.txt","full_path":"\\xC3\\xA9.txt","type":"text/plain","tmp_name":"/tmp/php61itmvsa64ba1wIxPrm","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php61itmvsa64ba1wIxPrm":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php2v7bjk7hue235h45vKp":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"\\xC3\\xA9.txt","full_path":"\\xC3\\xA9.txt","type":"text/plain","tmp_name":"/tmp/php703ch3qqmeiv2KfYdwE","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php703ch3qqmeiv2KfYdwE":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phptrocs5httglc2zYiiZV":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"\\xC3\\xA9.txt","full_path":"\\xC3\\xA9.txt","type":"text/plain","tmp_name":"/tmp/phpfoafjsbr280q7omhGrF","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpfoafjsbr280q7omhGrF":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php776dggvcuvlr2nXR42B":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"\\xC3\\xA9.txt","full_path":"\\xC3\\xA9.txt","type":"text/plain","tmp_name":"/tmp/phprujhnipcvii149MLfD8","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phprujhnipcvii149MLfD8":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpbdtuj0b4q8kndMtquHY":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"\\xC3\\xA9.txt","full_path":"\\xC3\\xA9.txt","type":"text/plain","tmp_name":"/tmp/phpe1kj1e17o0hu3XXH78t","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpe1kj1e17o0hu3XXH78t":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpivkhvdpo367v7cVvgra":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"\\xC3\\xA9.txt","full_path":"\\xC3\\xA9.txt","type":"text/plain","tmp_name":"/tmp/phpvmkl223saui87iz9UrH","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpvmkl223saui87iz9UrH":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpi3242i7a8lb37Ej6rty":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"\\xC3\\xA9.txt","full_path":"\\xC3\\xA9.txt","type":"text/plain","tmp_name":"/tmp/php23qc601cd98p0gA8xpz","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php23qc601cd98p0gA8xpz":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpsu36fm77qngc8QrFegg":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"\\xC3\\xA9.txt","full_path":"\\xC3\\xA9.txt","type":"text/plain","tmp_name":"/tmp/php9o9qtmlurpva4fcdUGw","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php9o9qtmlurpva4fcdUGw":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpho11djsrmbb01GjWDqC":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"\\xC3\\xA9.txt","full_path":"\\xC3\\xA9.txt","type":"text/plain","tmp_name":"/tmp/php6tvjp7i6s1fg4zpQwKV","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php6tvjp7i6s1fg4zpQwKV":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpeoaj6varu648f7D2wTr":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"\\xC3\\xA9.txt","full_path":"\\xC3\\xA9.txt","type":"text/plain","tmp_name":"/tmp/phpdnbq0kr62oddeRw8ltQ","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpdnbq0kr62oddeRw8ltQ":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"upload\":{\"name\":\"\u00e9.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload1742932403\"}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload2312420981":"gone"}`<br>`payload body` = `"{\"after\":\"plain\"}"`<br>`temporary files` = `{"/tmp/upload1742932403":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"upload\":{\"name\":\"\u00e9.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload3471536253\"}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload1025034643":"gone"}`<br>`payload body` = `"{\"after\":\"plain\"}"`<br>`temporary files` = `{"/tmp/upload3471536253":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"201 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"201 bytes"`<br>`temporary files` = `[]` |

### Results for `put-filename-latin1`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php4drkbpfu85lndj7c5UH":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"\\xE9.txt","full_path":"\\xE9.txt","type":"text/plain","tmp_name":"/tmp/phps31sp1d2vgtg4jW1gn1","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phps31sp1d2vgtg4jW1gn1":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php8b02o9pht5hbbSvN9B7":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"\\xE9.txt","full_path":"\\xE9.txt","type":"text/plain","tmp_name":"/tmp/phpd8o375fgc49b29vloe1","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpd8o375fgc49b29vloe1":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php61itmvsa64ba1wIxPrm":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"\\xE9.txt","full_path":"\\xE9.txt","type":"text/plain","tmp_name":"/tmp/phpfb8n1fulnbq04NY7vxd","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpfb8n1fulnbq04NY7vxd":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php703ch3qqmeiv2KfYdwE":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"\\xE9.txt","full_path":"\\xE9.txt","type":"text/plain","tmp_name":"/tmp/phpq7r6pi5kunpm7yP0h1P","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpq7r6pi5kunpm7yP0h1P":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpfoafjsbr280q7omhGrF":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"\\xE9.txt","full_path":"\\xE9.txt","type":"text/plain","tmp_name":"/tmp/phpgljf668g38404Qui5l0","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpgljf668g38404Qui5l0":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phprujhnipcvii149MLfD8":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"\\xE9.txt","full_path":"\\xE9.txt","type":"text/plain","tmp_name":"/tmp/phptpirg295g2lj0lXfl3S","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phptpirg295g2lj0lXfl3S":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpe1kj1e17o0hu3XXH78t":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"\\xE9.txt","full_path":"\\xE9.txt","type":"text/plain","tmp_name":"/tmp/php2do4amahdnnf8z2g4iz","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php2do4amahdnnf8z2g4iz":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpvmkl223saui87iz9UrH":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"\\xE9.txt","full_path":"\\xE9.txt","type":"text/plain","tmp_name":"/tmp/phpgqr6h5i7uinb0cAFO8C","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpgqr6h5i7uinb0cAFO8C":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php23qc601cd98p0gA8xpz":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"\\xE9.txt","full_path":"\\xE9.txt","type":"text/plain","tmp_name":"/tmp/phpb3c81ogq8gr08jpwTsM","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpb3c81ogq8gr08jpwTsM":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php9o9qtmlurpva4fcdUGw":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"\\xE9.txt","full_path":"\\xE9.txt","type":"text/plain","tmp_name":"/tmp/phpi3eovnse7pn004tORFj","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpi3eovnse7pn004tORFj":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php6tvjp7i6s1fg4zpQwKV":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"\\xE9.txt","full_path":"\\xE9.txt","type":"text/plain","tmp_name":"/tmp/php13mduie4249qdT6xAcj","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php13mduie4249qdT6xAcj":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpdnbq0kr62oddeRw8ltQ":"gone"}`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"\\xE9.txt","full_path":"\\xE9.txt","type":"text/plain","tmp_name":"/tmp/phpss00cot7kapnd4yivxB","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpss00cot7kapnd4yivxB":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `roadrunner-8.5` | `HTTP/1.1 500 Internal Server Error` | no |  |
| `roadrunner-8.6` | `HTTP/1.1 500 Internal Server Error` | no |  |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"200 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"200 bytes"`<br>`temporary files` = `[]` |

### Results for `put-filename-star`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phps31sp1d2vgtg4jW1gn1":"gone"}`<br>`request_parse_body()` = `{"fields":{"upload":"file content","after":"plain"},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpd8o375fgc49b29vloe1":"gone"}`<br>`request_parse_body()` = `{"fields":{"upload":"file content","after":"plain"},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpfb8n1fulnbq04NY7vxd":"gone"}`<br>`request_parse_body()` = `{"fields":{"upload":"file content","after":"plain"},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpq7r6pi5kunpm7yP0h1P":"gone"}`<br>`request_parse_body()` = `{"fields":{"upload":"file content","after":"plain"},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpgljf668g38404Qui5l0":"gone"}`<br>`request_parse_body()` = `{"fields":{"upload":"file content","after":"plain"},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phptpirg295g2lj0lXfl3S":"gone"}`<br>`request_parse_body()` = `{"fields":{"upload":"file content","after":"plain"},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php2do4amahdnnf8z2g4iz":"gone"}`<br>`request_parse_body()` = `{"fields":{"upload":"file content","after":"plain"},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpgqr6h5i7uinb0cAFO8C":"gone"}`<br>`request_parse_body()` = `{"fields":{"upload":"file content","after":"plain"},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpb3c81ogq8gr08jpwTsM":"gone"}`<br>`request_parse_body()` = `{"fields":{"upload":"file content","after":"plain"},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpi3eovnse7pn004tORFj":"gone"}`<br>`request_parse_body()` = `{"fields":{"upload":"file content","after":"plain"},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php13mduie4249qdT6xAcj":"gone"}`<br>`request_parse_body()` = `{"fields":{"upload":"file content","after":"plain"},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpss00cot7kapnd4yivxB":"gone"}`<br>`request_parse_body()` = `{"fields":{"upload":"file content","after":"plain"},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"upload\":{\"name\":\"star name.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload3032154277\"}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload1742932403":"gone"}`<br>`payload body` = `"{\"after\":\"plain\"}"`<br>`temporary files` = `{"/tmp/upload3032154277":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"upload\":{\"name\":\"star name.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload3892785797\"}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload3471536253":"gone"}`<br>`payload body` = `"{\"after\":\"plain\"}"`<br>`temporary files` = `{"/tmp/upload3892785797":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"216 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"216 bytes"`<br>`temporary files` = `[]` |

### Results for `put-filename-both`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"plain.txt","full_path":"plain.txt","type":"text/plain","tmp_name":"/tmp/phpoha4jlmv2q5rbPVDsDm","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpoha4jlmv2q5rbPVDsDm":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"plain.txt","full_path":"plain.txt","type":"text/plain","tmp_name":"/tmp/phprn7b11jvu1q0e5e4e2h","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phprn7b11jvu1q0e5e4e2h":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"plain.txt","full_path":"plain.txt","type":"text/plain","tmp_name":"/tmp/php6fh22gublb7matu1QM1","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php6fh22gublb7matu1QM1":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"plain.txt","full_path":"plain.txt","type":"text/plain","tmp_name":"/tmp/phphglm3bfffed6bms0GPB","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phphglm3bfffed6bms0GPB":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"plain.txt","full_path":"plain.txt","type":"text/plain","tmp_name":"/tmp/php10r9kr5jsgo7f7btBfu","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php10r9kr5jsgo7f7btBfu":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"plain.txt","full_path":"plain.txt","type":"text/plain","tmp_name":"/tmp/phpff6l6ojtq1o226Tb7Lh","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpff6l6ojtq1o226Tb7Lh":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"plain.txt","full_path":"plain.txt","type":"text/plain","tmp_name":"/tmp/php8h09int7gi6m5qTzuRE","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php8h09int7gi6m5qTzuRE":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"plain.txt","full_path":"plain.txt","type":"text/plain","tmp_name":"/tmp/phpgg2p3inbndhaeZ2N2nq","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpgg2p3inbndhaeZ2N2nq":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"plain.txt","full_path":"plain.txt","type":"text/plain","tmp_name":"/tmp/phpbpu5jne3rfg00c3uEps","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpbpu5jne3rfg00c3uEps":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"plain.txt","full_path":"plain.txt","type":"text/plain","tmp_name":"/tmp/php28p70rn5pv0me7CFmKT","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php28p70rn5pv0me7CFmKT":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"plain.txt","full_path":"plain.txt","type":"text/plain","tmp_name":"/tmp/php3umcsmo2pav2eY5ao3o","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php3umcsmo2pav2eY5ao3o":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"plain.txt","full_path":"plain.txt","type":"text/plain","tmp_name":"/tmp/phpch2pjush4csscxAwJj0","error":0,"size":12}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpch2pjush4csscxAwJj0":{"exists":true,"is_uploaded_file()":true,"bytes":12}}` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"upload\":{\"name\":\"star.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload942793895\"}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload3032154277":"gone"}`<br>`payload body` = `"{\"after\":\"plain\"}"`<br>`temporary files` = `{"/tmp/upload942793895":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"upload\":{\"name\":\"star.txt\",\"mime\":\"text/plain\",\"size\":12,\"error\":0,\"tmpName\":\"/tmp/upload1093710052\"}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload3892785797":"gone"}`<br>`payload body` = `"{\"after\":\"plain\"}"`<br>`temporary files` = `{"/tmp/upload1093710052":{"exists":true,"is_uploaded_file()":false,"bytes":12}}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"231 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"231 bytes"`<br>`temporary files` = `[]` |

### Results for `put-many-files`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpoha4jlmv2q5rbPVDsDm":"gone"}`<br>`request_parse_body()` = `{"threw":"RequestParseBodyException","message":"Maximum number of allowable file uploads has been exceeded"}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phprn7b11jvu1q0e5e4e2h":"gone"}`<br>`request_parse_body()` = `{"threw":"RequestParseBodyException","message":"Maximum number of allowable file uploads has been exceeded"}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php6fh22gublb7matu1QM1":"gone"}`<br>`request_parse_body()` = `{"threw":"RequestParseBodyException","message":"Maximum number of allowable file uploads has been exceeded"}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phphglm3bfffed6bms0GPB":"gone"}`<br>`request_parse_body()` = `{"threw":"RequestParseBodyException","message":"Maximum number of allowable file uploads has been exceeded"}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php10r9kr5jsgo7f7btBfu":"gone"}`<br>`request_parse_body()` = `{"threw":"RequestParseBodyException","message":"Maximum number of allowable file uploads has been exceeded"}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpff6l6ojtq1o226Tb7Lh":"gone"}`<br>`request_parse_body()` = `{"threw":"RequestParseBodyException","message":"Maximum number of allowable file uploads has been exceeded"}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php8h09int7gi6m5qTzuRE":"gone"}`<br>`request_parse_body()` = `{"threw":"RequestParseBodyException","message":"Maximum number of allowable file uploads has been exceeded"}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpgg2p3inbndhaeZ2N2nq":"gone"}`<br>`request_parse_body()` = `{"threw":"RequestParseBodyException","message":"Maximum number of allowable file uploads has been exceeded"}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpbpu5jne3rfg00c3uEps":"gone"}`<br>`request_parse_body()` = `{"threw":"RequestParseBodyException","message":"Maximum number of allowable file uploads has been exceeded"}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php28p70rn5pv0me7CFmKT":"gone"}`<br>`request_parse_body()` = `{"threw":"RequestParseBodyException","message":"Maximum number of allowable file uploads has been exceeded"}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php3umcsmo2pav2eY5ao3o":"gone"}`<br>`request_parse_body()` = `{"threw":"RequestParseBodyException","message":"Maximum number of allowable file uploads has been exceeded"}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpch2pjush4csscxAwJj0":"gone"}`<br>`request_parse_body()` = `{"threw":"RequestParseBodyException","message":"Maximum number of allowable file uploads has been exceeded"}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"u0\":{\"name\":\"u0.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload3612954713\"},\"u1\":{\"name\":\"u1.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload1383910813\"},\"u10\":{\"name\":\"u10.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload1292284804\"},\"u11\":{\"name\":\"u11.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload960205677\"},\"u12\":{\"name\":\"u12.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload1303007397\"},\"u13\":{\"name\":\"u13.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload1236474532\"},\"u14\":{\"name\":\"u14.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload824877551\"},\"u15\":{\"name\":\"u15.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload1179900812\"},\"u16\":{\"name\":\"u16.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload2846234023\"},\"u17\":{\"name\":\"u17.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload3907401444\"},\"u18\":{\"name\":\"u18.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload3701630589\"},\"u19\":{\"name\":\"u19.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload3101248765\"},\"u2\":{\"name\":\"u2.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload257966419\"},\"u20\":{\"name\":\"u20.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload1453739588\"},\"u21\":{\"name\":\"u21.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload3035963146\"},\"u3\":{\"name\":\"u3.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload247649172\"},\"u4\":{\"name\":\"u4.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload498100219\"},\"u5\":{\"name\":\"u5.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload2943121157\"},\"u6\":{\"name\":\"u6.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload14006727\"},\"u7\":{\"name\":\"u7.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload3053680294\"},\"u8\":{\"name\":\"u8.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload3669853819\"},\"u9\":{\"name\":\"u9.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload3100149611\"}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload942793895":"gone"}`<br>`payload body` = `""`<br>`temporary files` = `{"/tmp/upload3612954713":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload1383910813":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload1292284804":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload960205677":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload1303007397":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload1236474532":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload824877551":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload1179900812":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload2846234023":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload3907401444":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload3701630589":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload3101248765":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload257966419":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload1453739588":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload3035963146":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload247649172":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload498100219":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload2943121157":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload14006727":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload3053680294":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload3669853819":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload3100149611":{"exists":true,"is_uploaded_file()":false,"bytes":1}}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"u0\":{\"name\":\"u0.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload3415226207\"},\"u1\":{\"name\":\"u1.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload790499021\"},\"u10\":{\"name\":\"u10.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload2646927265\"},\"u11\":{\"name\":\"u11.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload1141739524\"},\"u12\":{\"name\":\"u12.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload748984024\"},\"u13\":{\"name\":\"u13.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload2260246872\"},\"u14\":{\"name\":\"u14.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload1564692087\"},\"u15\":{\"name\":\"u15.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload2715824488\"},\"u16\":{\"name\":\"u16.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload386577488\"},\"u17\":{\"name\":\"u17.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload1966929692\"},\"u18\":{\"name\":\"u18.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload3207997900\"},\"u19\":{\"name\":\"u19.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload4106628497\"},\"u2\":{\"name\":\"u2.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload1702122682\"},\"u20\":{\"name\":\"u20.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload812474341\"},\"u21\":{\"name\":\"u21.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload3886645837\"},\"u3\":{\"name\":\"u3.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload1924289002\"},\"u4\":{\"name\":\"u4.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload1105308440\"},\"u5\":{\"name\":\"u5.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload3869822975\"},\"u6\":{\"name\":\"u6.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload4127701838\"},\"u7\":{\"name\":\"u7.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload4238505254\"},\"u8\":{\"name\":\"u8.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload2997317979\"},\"u9\":{\"name\":\"u9.txt\",\"mime\":\"text/plain\",\"size\":1,\"error\":0,\"tmpName\":\"/tmp/upload2744679767\"}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload1093710052":"gone"}`<br>`payload body` = `""`<br>`temporary files` = `{"/tmp/upload3415226207":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload790499021":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload2646927265":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload1141739524":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload748984024":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload2260246872":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload1564692087":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload2715824488":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload386577488":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload1966929692":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload3207997900":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload4106628497":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload1702122682":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload812474341":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload3886645837":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload1924289002":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload1105308440":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload3869822975":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload4127701838":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload4238505254":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload2997317979":{"exists":true,"is_uploaded_file()":false,"bytes":1},"/tmp/upload2744679767":{"exists":true,"is_uploaded_file()":false,"bytes":1}}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"2348 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"2348 bytes"`<br>`temporary files` = `[]` |

### Results for `put-many-parts`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"threw":"RequestParseBodyException","message":"Multipart body parts limit exceeded 1020. To increase the limit change max_multipart_body_parts in php.ini."}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"threw":"RequestParseBodyException","message":"Multipart body parts limit exceeded 1020. To increase the limit change max_multipart_body_parts in php.ini."}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"threw":"RequestParseBodyException","message":"Multipart body parts limit exceeded 1020. To increase the limit change max_multipart_body_parts in php.ini."}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"threw":"RequestParseBodyException","message":"Multipart body parts limit exceeded 1020. To increase the limit change max_multipart_body_parts in php.ini."}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"threw":"RequestParseBodyException","message":"Multipart body parts limit exceeded 1020. To increase the limit change max_multipart_body_parts in php.ini."}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"threw":"RequestParseBodyException","message":"Multipart body parts limit exceeded 1020. To increase the limit change max_multipart_body_parts in php.ini."}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"threw":"RequestParseBodyException","message":"Multipart body parts limit exceeded 1020. To increase the limit change max_multipart_body_parts in php.ini."}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"threw":"RequestParseBodyException","message":"Multipart body parts limit exceeded 1020. To increase the limit change max_multipart_body_parts in php.ini."}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"threw":"RequestParseBodyException","message":"Multipart body parts limit exceeded 1020. To increase the limit change max_multipart_body_parts in php.ini."}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"threw":"RequestParseBodyException","message":"Multipart body parts limit exceeded 1020. To increase the limit change max_multipart_body_parts in php.ini."}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"threw":"RequestParseBodyException","message":"Multipart body parts limit exceeded 1020. To increase the limit change max_multipart_body_parts in php.ini."}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"threw":"RequestParseBodyException","message":"Multipart body parts limit exceeded 1020. To increase the limit change max_multipart_body_parts in php.ini."}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `roadrunner-8.5` | `HTTP/1.1 400 Bad Request` | no |  |
| `roadrunner-8.6` | `HTTP/1.1 400 Bad Request` | no |  |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"62764 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"62764 bytes"`<br>`temporary files` = `[]` |

### Results for `put-large-file`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"large.txt","full_path":"large.txt","type":"","tmp_name":"","error":1,"size":0}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"large.txt","full_path":"large.txt","type":"","tmp_name":"","error":1,"size":0}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"large.txt","full_path":"large.txt","type":"","tmp_name":"","error":1,"size":0}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"large.txt","full_path":"large.txt","type":"","tmp_name":"","error":1,"size":0}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"large.txt","full_path":"large.txt","type":"","tmp_name":"","error":1,"size":0}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"large.txt","full_path":"large.txt","type":"","tmp_name":"","error":1,"size":0}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"large.txt","full_path":"large.txt","type":"","tmp_name":"","error":1,"size":0}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"large.txt","full_path":"large.txt","type":"","tmp_name":"","error":1,"size":0}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `nginx-fpm-8.5` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `nginx-fpm-8.6` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"large.txt","full_path":"large.txt","type":"","tmp_name":"","error":1,"size":0}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"after":"plain"},"files":{"upload":{"name":"large.txt","full_path":"large.txt","type":"","tmp_name":"","error":1,"size":0}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"upload\":{\"name\":\"large.txt\",\"mime\":\"text/plain\",\"size\":2098176,\"error\":0,\"tmpName\":\"/tmp/upload3442838374\"}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload3612954713":"gone","/tmp/upload1383910813":"gone","/tmp/upload1292284804":"gone","/tmp/upload960205677":"gone","/tmp/upload1303007397":"gone","/tmp/upload1236474532":"gone","/tmp/upload824877551":"gone","/tmp/upload1179900812":"gone","/tmp/upload2846234023":"gone","/tmp/upload3907401444":"gone","/tmp/upload3701630589":"gone","/tmp/upload3101248765":"gone","/tmp/upload257966419":"gone","/tmp/upload1453739588":"gone","/tmp/upload3035963146":"gone","/tmp/upload247649172":"gone","/tmp/upload498100219":"gone","/tmp/upload2943121157":"gone","/tmp/upload14006727":"gone","/tmp/upload3053680294":"gone","/tmp/upload3669853819":"gone","/tmp/upload3100149611":"gone"}`<br>`payload body` = `"{\"after\":\"plain\"}"`<br>`temporary files` = `{"/tmp/upload3442838374":{"exists":true,"is_uploaded_file()":false,"bytes":2098176}}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"upload\":{\"name\":\"large.txt\",\"mime\":\"text/plain\",\"size\":2098176,\"error\":0,\"tmpName\":\"/tmp/upload184915534\"}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload3415226207":"gone","/tmp/upload790499021":"gone","/tmp/upload2646927265":"gone","/tmp/upload1141739524":"gone","/tmp/upload748984024":"gone","/tmp/upload2260246872":"gone","/tmp/upload1564692087":"gone","/tmp/upload2715824488":"gone","/tmp/upload386577488":"gone","/tmp/upload1966929692":"gone","/tmp/upload3207997900":"gone","/tmp/upload4106628497":"gone","/tmp/upload1702122682":"gone","/tmp/upload812474341":"gone","/tmp/upload3886645837":"gone","/tmp/upload1924289002":"gone","/tmp/upload1105308440":"gone","/tmp/upload3869822975":"gone","/tmp/upload4127701838":"gone","/tmp/upload4238505254":"gone","/tmp/upload2997317979":"gone","/tmp/upload2744679767":"gone"}`<br>`payload body` = `"{\"after\":\"plain\"}"`<br>`temporary files` = `{"/tmp/upload184915534":{"exists":true,"is_uploaded_file()":false,"bytes":2098176}}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"2098368 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"2098368 bytes"`<br>`temporary files` = `[]` |

### Results for `put-large-field`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"large":"3145728 bytes","after":"plain"},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"large":"3145728 bytes","after":"plain"},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"large":"3145728 bytes","after":"plain"},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"large":"3145728 bytes","after":"plain"},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"large":"3145728 bytes","after":"plain"},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"large":"3145728 bytes","after":"plain"},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"large":"3145728 bytes","after":"plain"},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"large":"3145728 bytes","after":"plain"},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `nginx-fpm-8.5` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `nginx-fpm-8.6` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"large":"3145728 bytes","after":"plain"},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"large":"3145728 bytes","after":"plain"},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload3442838374":"gone"}`<br>`payload body` = `"3145756 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload184915534":"gone"}`<br>`payload body` = `"3145756 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"3145871 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"3145871 bytes"`<br>`temporary files` = `[]` |

### Results for `put-max-file-size`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"MAX_FILE_SIZE":"10"},"files":{"big":{"name":"big.txt","full_path":"big.txt","type":"","tmp_name":"","error":2,"size":0},"small":{"name":"small.txt","full_path":"small.txt","type":"text/plain","tmp_name":"/tmp/phpsbb0c429vnn6eHY3WNh","error":0,"size":5}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpsbb0c429vnn6eHY3WNh":{"exists":true,"is_uploaded_file()":true,"bytes":5}}` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"MAX_FILE_SIZE":"10"},"files":{"big":{"name":"big.txt","full_path":"big.txt","type":"","tmp_name":"","error":2,"size":0},"small":{"name":"small.txt","full_path":"small.txt","type":"text/plain","tmp_name":"/tmp/phpjunha366bqro2FP9obr","error":0,"size":5}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpjunha366bqro2FP9obr":{"exists":true,"is_uploaded_file()":true,"bytes":5}}` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"MAX_FILE_SIZE":"10"},"files":{"big":{"name":"big.txt","full_path":"big.txt","type":"","tmp_name":"","error":2,"size":0},"small":{"name":"small.txt","full_path":"small.txt","type":"text/plain","tmp_name":"/tmp/phpoaraert44pdtdmoPMqd","error":0,"size":5}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpoaraert44pdtdmoPMqd":{"exists":true,"is_uploaded_file()":true,"bytes":5}}` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"MAX_FILE_SIZE":"10"},"files":{"big":{"name":"big.txt","full_path":"big.txt","type":"","tmp_name":"","error":2,"size":0},"small":{"name":"small.txt","full_path":"small.txt","type":"text/plain","tmp_name":"/tmp/phpq2isq6v850b7dmJnZ6Z","error":0,"size":5}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpq2isq6v850b7dmJnZ6Z":{"exists":true,"is_uploaded_file()":true,"bytes":5}}` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"MAX_FILE_SIZE":"10"},"files":{"big":{"name":"big.txt","full_path":"big.txt","type":"","tmp_name":"","error":2,"size":0},"small":{"name":"small.txt","full_path":"small.txt","type":"text/plain","tmp_name":"/tmp/phpav550pelt6hfdDxxujC","error":0,"size":5}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpav550pelt6hfdDxxujC":{"exists":true,"is_uploaded_file()":true,"bytes":5}}` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"MAX_FILE_SIZE":"10"},"files":{"big":{"name":"big.txt","full_path":"big.txt","type":"","tmp_name":"","error":2,"size":0},"small":{"name":"small.txt","full_path":"small.txt","type":"text/plain","tmp_name":"/tmp/php6t7q0jjo35fvaKNdxGp","error":0,"size":5}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php6t7q0jjo35fvaKNdxGp":{"exists":true,"is_uploaded_file()":true,"bytes":5}}` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"MAX_FILE_SIZE":"10"},"files":{"big":{"name":"big.txt","full_path":"big.txt","type":"","tmp_name":"","error":2,"size":0},"small":{"name":"small.txt","full_path":"small.txt","type":"text/plain","tmp_name":"/tmp/phpaf0bn2upv0uq0P3X6F9","error":0,"size":5}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpaf0bn2upv0uq0P3X6F9":{"exists":true,"is_uploaded_file()":true,"bytes":5}}` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"MAX_FILE_SIZE":"10"},"files":{"big":{"name":"big.txt","full_path":"big.txt","type":"","tmp_name":"","error":2,"size":0},"small":{"name":"small.txt","full_path":"small.txt","type":"text/plain","tmp_name":"/tmp/php5rbkgpu0d4rd1I205yp","error":0,"size":5}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php5rbkgpu0d4rd1I205yp":{"exists":true,"is_uploaded_file()":true,"bytes":5}}` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"MAX_FILE_SIZE":"10"},"files":{"big":{"name":"big.txt","full_path":"big.txt","type":"","tmp_name":"","error":2,"size":0},"small":{"name":"small.txt","full_path":"small.txt","type":"text/plain","tmp_name":"/tmp/phpelh9r5boa66h4gPBjnY","error":0,"size":5}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpelh9r5boa66h4gPBjnY":{"exists":true,"is_uploaded_file()":true,"bytes":5}}` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"MAX_FILE_SIZE":"10"},"files":{"big":{"name":"big.txt","full_path":"big.txt","type":"","tmp_name":"","error":2,"size":0},"small":{"name":"small.txt","full_path":"small.txt","type":"text/plain","tmp_name":"/tmp/phpps82inp5dcelcGKsOqO","error":0,"size":5}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpps82inp5dcelcGKsOqO":{"exists":true,"is_uploaded_file()":true,"bytes":5}}` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"MAX_FILE_SIZE":"10"},"files":{"big":{"name":"big.txt","full_path":"big.txt","type":"","tmp_name":"","error":2,"size":0},"small":{"name":"small.txt","full_path":"small.txt","type":"text/plain","tmp_name":"/tmp/php4fridvcrd6c93crsxne","error":0,"size":5}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/php4fridvcrd6c93crsxne":{"exists":true,"is_uploaded_file()":true,"bytes":5}}` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"MAX_FILE_SIZE":"10"},"files":{"big":{"name":"big.txt","full_path":"big.txt","type":"","tmp_name":"","error":2,"size":0},"small":{"name":"small.txt","full_path":"small.txt","type":"text/plain","tmp_name":"/tmp/phpm4rnnn1j6vd61ytuxDP","error":0,"size":5}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `{"/tmp/phpm4rnnn1j6vd61ytuxDP":{"exists":true,"is_uploaded_file()":true,"bytes":5}}` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"big\":{\"name\":\"big.txt\",\"mime\":\"text/plain\",\"size\":100,\"error\":0,\"tmpName\":\"/tmp/upload4072880958\"},\"small\":{\"name\":\"small.txt\",\"mime\":\"text/plain\",\"size\":5,\"error\":0,\"tmpName\":\"/tmp/upload3860289527\"}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"{\"MAX_FILE_SIZE\":\"10\"}"`<br>`temporary files` = `{"/tmp/upload4072880958":{"exists":true,"is_uploaded_file()":false,"bytes":100},"/tmp/upload3860289527":{"exists":true,"is_uploaded_file()":false,"bytes":5}}` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{\"big\":{\"name\":\"big.txt\",\"mime\":\"text/plain\",\"size\":100,\"error\":0,\"tmpName\":\"/tmp/upload655023909\"},\"small\":{\"name\":\"small.txt\",\"mime\":\"text/plain\",\"size\":5,\"error\":0,\"tmpName\":\"/tmp/upload22614474\"}}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"{\"MAX_FILE_SIZE\":\"10\"}"`<br>`temporary files` = `{"/tmp/upload655023909":{"exists":true,"is_uploaded_file()":false,"bytes":100},"/tmp/upload22614474":{"exists":true,"is_uploaded_file()":false,"bytes":5}}` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"407 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"407 bytes"`<br>`temporary files` = `[]` |

### Results for `put-no-final-boundary`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpsbb0c429vnn6eHY3WNh":"gone"}`<br>`request_parse_body()` = `{"fields":{"title":"plain"},"files":{"upload":{"name":"note.txt","full_path":"note.txt","type":"","tmp_name":"","error":3,"size":0}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpjunha366bqro2FP9obr":"gone"}`<br>`request_parse_body()` = `{"fields":{"title":"plain"},"files":{"upload":{"name":"note.txt","full_path":"note.txt","type":"","tmp_name":"","error":3,"size":0}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpoaraert44pdtdmoPMqd":"gone"}`<br>`request_parse_body()` = `{"fields":{"title":"plain"},"files":{"upload":{"name":"note.txt","full_path":"note.txt","type":"","tmp_name":"","error":3,"size":0}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpq2isq6v850b7dmJnZ6Z":"gone"}`<br>`request_parse_body()` = `{"fields":{"title":"plain"},"files":{"upload":{"name":"note.txt","full_path":"note.txt","type":"","tmp_name":"","error":3,"size":0}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpav550pelt6hfdDxxujC":"gone"}`<br>`request_parse_body()` = `{"fields":{"title":"plain"},"files":{"upload":{"name":"note.txt","full_path":"note.txt","type":"","tmp_name":"","error":3,"size":0}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php6t7q0jjo35fvaKNdxGp":"gone"}`<br>`request_parse_body()` = `{"fields":{"title":"plain"},"files":{"upload":{"name":"note.txt","full_path":"note.txt","type":"","tmp_name":"","error":3,"size":0}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpaf0bn2upv0uq0P3X6F9":"gone"}`<br>`request_parse_body()` = `{"fields":{"title":"plain"},"files":{"upload":{"name":"note.txt","full_path":"note.txt","type":"","tmp_name":"","error":3,"size":0}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php5rbkgpu0d4rd1I205yp":"gone"}`<br>`request_parse_body()` = `{"fields":{"title":"plain"},"files":{"upload":{"name":"note.txt","full_path":"note.txt","type":"","tmp_name":"","error":3,"size":0}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpelh9r5boa66h4gPBjnY":"gone"}`<br>`request_parse_body()` = `{"fields":{"title":"plain"},"files":{"upload":{"name":"note.txt","full_path":"note.txt","type":"","tmp_name":"","error":3,"size":0}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpps82inp5dcelcGKsOqO":"gone"}`<br>`request_parse_body()` = `{"fields":{"title":"plain"},"files":{"upload":{"name":"note.txt","full_path":"note.txt","type":"","tmp_name":"","error":3,"size":0}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/php4fridvcrd6c93crsxne":"gone"}`<br>`request_parse_body()` = `{"fields":{"title":"plain"},"files":{"upload":{"name":"note.txt","full_path":"note.txt","type":"","tmp_name":"","error":3,"size":0}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/phpm4rnnn1j6vd61ytuxDP":"gone"}`<br>`request_parse_body()` = `{"fields":{"title":"plain"},"files":{"upload":{"name":"note.txt","full_path":"note.txt","type":"","tmp_name":"","error":3,"size":0}}}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `roadrunner-8.5` | `HTTP/1.1 400 Bad Request` | no |  |
| `roadrunner-8.6` | `HTTP/1.1 400 Bad Request` | no |  |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"189 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"189 bytes"`<br>`temporary files` = `[]` |

### Results for `put-wrong-boundary`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":[],"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":[],"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":[],"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":[],"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":[],"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":[],"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":[],"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":[],"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":[],"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":[],"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":[],"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":[],"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `roadrunner-8.5` | `HTTP/1.1 400 Bad Request` | no |  |
| `roadrunner-8.6` | `HTTP/1.1 400 Bad Request` | no |  |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"194 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"194 bytes"`<br>`temporary files` = `[]` |

### Results for `put-no-disposition`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"before":"plain","after":"plain"},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"before":"plain","after":"plain"},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"before":"plain","after":"plain"},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"before":"plain","after":"plain"},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"before":"plain","after":"plain"},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"before":"plain","after":"plain"},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"before":"plain","after":"plain"},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"before":"plain","after":"plain"},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"before":"plain","after":"plain"},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"before":"plain","after":"plain"},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"before":"plain","after":"plain"},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"fields":{"before":"plain","after":"plain"},"files":[]}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload4072880958":"gone","/tmp/upload3860289527":"gone"}`<br>`payload body` = `"{\"after\":\"plain\",\"before\":\"plain\"}"`<br>`temporary files` = `[]` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `true`<br>`payload uploads` = `"{}"`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `{"/tmp/upload655023909":"gone","/tmp/upload22614474":"gone"}`<br>`payload body` = `"{\"after\":\"plain\",\"before\":\"plain\"}"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"197 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"197 bytes"`<br>`temporary files` = `[]` |

### Results for `put-no-boundary-parameter`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"threw":"RequestParseBodyException","message":"Missing boundary in multipart/form-data POST data"}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"threw":"RequestParseBodyException","message":"Missing boundary in multipart/form-data POST data"}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"threw":"RequestParseBodyException","message":"Missing boundary in multipart/form-data POST data"}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"threw":"RequestParseBodyException","message":"Missing boundary in multipart/form-data POST data"}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"threw":"RequestParseBodyException","message":"Missing boundary in multipart/form-data POST data"}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"threw":"RequestParseBodyException","message":"Missing boundary in multipart/form-data POST data"}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"threw":"RequestParseBodyException","message":"Missing boundary in multipart/form-data POST data"}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"threw":"RequestParseBodyException","message":"Missing boundary in multipart/form-data POST data"}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"threw":"RequestParseBodyException","message":"Missing boundary in multipart/form-data POST data"}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"threw":"RequestParseBodyException","message":"Missing boundary in multipart/form-data POST data"}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"threw":"RequestParseBodyException","message":"Missing boundary in multipart/form-data POST data"}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`request_parse_body()` = `{"threw":"RequestParseBodyException","message":"Missing boundary in multipart/form-data POST data"}`<br>`error_get_last() after the call` = `null`<br>`temporary files` = `[]` |
| `roadrunner-8.5` | `HTTP/1.1 400 Bad Request` | no |  |
| `roadrunner-8.6` | `HTTP/1.1 400 Bad Request` | no |  |
| `roadrunner-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"203 bytes"`<br>`temporary files` = `[]` |
| `roadrunner-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `payload parsed` = `false`<br>`payload uploads` = `""`<br>`error_get_last() at the start` = `null`<br>`temporary files of the request before` = `[]`<br>`payload body` = `"203 bytes"`<br>`temporary files` = `[]` |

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
| `frankenphp-worker-8.5` | 194, 195, 196, 197, 198, 199, 200, 201, 202, 203, 204, 205, 206, 207, 208, 209, 210, 211, 212, 213, 214, 215, 216, 217, 218, 219, 220, 221, 222, 223, 224, 225, 226, 227, 228, 229, 230, 231, 232, 233, 234, 235, 236, 237, 238, 239, 240, 241, 242, 243, 244, 245, 246, 247, 248, 249, 250, 251, 252, 253, 254, 255, 256, 257, 258, 259, 260, 261, 262, 263, 264, 265, 266, 267, 268, 269, 270, 271, 272, 273, 274, 275, 276, 277, 278, 279, 280 | nothing |
| `frankenphp-worker-8.6` | 194, 195, 196, 197, 198, 199, 200, 201, 202, 203, 204, 205, 206, 207, 208, 209, 210, 211, 212, 213, 214, 215, 216, 217, 218, 219, 220, 221, 222, 223, 224, 225, 226, 227, 228, 229, 230, 231, 232, 233, 234, 235, 236, 237, 238, 239, 240, 241, 242, 243, 244, 245, 246, 247, 248, 249, 250, 251, 252, 253, 254, 255, 256, 257, 258, 259, 260, 261, 262, 263, 264, 265, 266, 267, 268, 269, 270, 271, 272, 273, 274, 275, 276, 277, 278, 279, 280 | nothing |
| `nginx-fpm-8.5` | no worker script | `getallheaders()['Content-Length']` = `""`<br>`getallheaders()['Content-Type']` = `""` |
| `nginx-fpm-8.6` | no worker script | `getallheaders()['Content-Length']` = `""`<br>`getallheaders()['Content-Type']` = `""` |
| `php-builtin-8.5` | no worker script | nothing |
| `php-builtin-8.6` | no worker script | nothing |
| `roadrunner-8.5` | 166, 167, 168, 169, 170, 171, 172, 173, 174, 175, 176, 177, 178, 179, 180, 181, 182, 183, 184, 185, 186, 187, 188, 189, 190, 191, 192, 193, 194, 195, 196, 197, 198, 199, 200, 201, 202, 203, 204, 205, 206, 207, 208, 209, 210, 211, 212, 213, 214, 215, 216, 217, 218, 219, 220, 221, 222, 223, 224, 225, 226, 227, 228, 229, 230, 231, 232, 233, 234, 235, 236 | nothing |
| `roadrunner-8.6` | 166, 167, 168, 169, 170, 171, 172, 173, 174, 175, 176, 177, 178, 179, 180, 181, 182, 183, 184, 185, 186, 187, 188, 189, 190, 191, 192, 193, 194, 195, 196, 197, 198, 199, 200, 201, 202, 203, 204, 205, 206, 207, 208, 209, 210, 211, 212, 213, 214, 215, 216, 217, 218, 219, 220, 221, 222, 223, 224, 225, 226, 227, 228, 229, 230, 231, 232, 233, 234, 235, 236 | nothing |
| `roadrunner-raw-body-8.5` | 200, 201, 202, 203, 204, 205, 206, 207, 208, 209, 210, 211, 212, 213, 214, 215, 216, 217, 218, 219, 220, 221, 222, 223, 224, 225, 226, 227, 228, 229, 230, 231, 232, 233, 234, 235, 236, 237, 238, 239, 240, 241, 242, 243, 244, 245, 246, 247, 248, 249, 250, 251, 252, 253, 254, 255, 256, 257, 258, 259, 260, 261, 262, 263, 264, 265, 266, 267, 268, 269, 270, 271, 272, 273, 274, 275, 276, 277, 278, 279, 280, 281, 282, 283, 284, 285, 286 | nothing |
| `roadrunner-raw-body-8.6` | 200, 201, 202, 203, 204, 205, 206, 207, 208, 209, 210, 211, 212, 213, 214, 215, 216, 217, 218, 219, 220, 221, 222, 223, 224, 225, 226, 227, 228, 229, 230, 231, 232, 233, 234, 235, 236, 237, 238, 239, 240, 241, 242, 243, 244, 245, 246, 247, 248, 249, 250, 251, 252, 253, 254, 255, 256, 257, 258, 259, 260, 261, 262, 263, 264, 265, 266, 267, 268, 269, 270, 271, 272, 273, 274, 275, 276, 277, 278, 279, 280, 281, 282, 283, 284, 285, 286 | nothing |

<!-- /results -->

## What the results show

The built-in server, nginx with PHP-FPM, both Apache setups and both FrankenPHP modes are called the six servers
below. They gave the same results as each other for every request, with two exceptions. nginx answered
`413 Request Entity Too Large` to the two bodies over 1 MiB, with either method. An error raised before the
script ran had the prefix `PHP Request Startup:` on five servers and `frankenphp_handle_request():` on
FrankenPHP in worker mode. PHP 8.5 and PHP 8.6 gave the same results on every target.

**How a part is classified, on the six servers.**

- A part with a `filename` arrived in `$_FILES`. A part with a name and no `filename` arrived in `$_POST`, and
  so did the one that carried its own `Content-Type`.
- A part with an empty `filename` arrived in `$_FILES` with error 4, size 0, and an empty name, type and
  temporary name. It did not arrive in `$_POST`.
- A part with a `filename` and no content arrived as a file with error 0 and size 0, and a temporary file of 0
  bytes existed.
- A part with a `filename` and no name arrived in `$_FILES` under the key `0`.
- A part with no name and no `filename` cost the whole body. `$_POST` and `$_FILES` were empty, and the plain
  field sent after it did not arrive. `error_get_last()` at the start held `File Upload Mime headers garbled`,
  and PHP wrote that warning into the response.
- One name used for a text field and for a file arrived in both `$_POST` and `$_FILES`.

**The shape of `$_FILES`.** A file under a plain name is an array with the keys `name`, `full_path`, `type`,
`tmp_name`, `error` and `size`. A file under a name with brackets is under the part of the name before the first
bracket, and each of the six keys holds an array shaped by the brackets. `photos[]` sent twice arrived with
`name` as a list of two filenames, `tmp_name` as a list of two paths, and so on. `doc[a][b]` arrived with
`name['a']['b']` as the filename.

**Where a file is placed, against a text field of the same name.** In 11 of the 19 groups the tree of files was
identical to the text fields and to the result of `parse_str()`.

- A plain name sent twice kept the second file.
- `photos[]` sent twice and three times gave a list in the order sent.
- `doc[a][b]` and `d[e][f][g][h]` gave nested arrays.
- `i[0]` and `i[5]` gave the keys `0` and `5`. `j[5]` then `j[]` gave the keys `5` and `6`.
- `k[][b]` sent twice gave a list of two arrays.
- `w` then `w[b]` gave an array, and `x[b]` then `x` gave the file sent second.
- `h[i.j]` alone gave an array `h` with the key `i.j`. `[o]` alone gave nothing, as a file and as a text field.

**Where a file is dropped.** In the other eight groups `parse_str()` gave what the text fields held, and the
files differed from both.

- A file was dropped when its name held brackets in one of four forms: an opening bracket with no closing
  bracket, as in `f[g`, a closing bracket before the opening bracket, as in `m]n[`, text after a closing
  bracket, as in `p[q]r`, and doubled brackets, as in `y[[z]]`. Each of the four, alone in its request, left
  `$_FILES` empty. The text field of the same name arrived, as `f_g`, as `m]n_`, as `p` with the key `q`, and as
  `y` with the key `[z`.
- Every file after a dropped file was dropped too. `f[g` then the plain name `ok` left `$_FILES` empty. In the
  `names` group `h[i.j]` came after `f[g` and did not arrive. In the `malformed` group no file arrived.
- In the `collision` group the files of `m.n`, `m_n` and `m n` arrived under `m_n`, which kept the third. The
  file of `m[n` was dropped. `$_POST` held the fourth value under `m_n`.
- In the `names` group the files of `a.b`, `c d` and the name with a leading space arrived as `a_b`, `c_d` and
  `e`, the keys the text fields had.
- No error was reported and nothing was printed for any of these requests.

**Filenames, on the six servers.**

| Sent as `filename` | `name` | `full_path` |
| --- | --- | --- |
| `../x.txt` | `x.txt` | `../x.txt` |
| `C:\dir\x.txt` | `x.txt` | `C:\dir\x.txt` |
| `quo\"te.txt` | `quo"te.txt` | `quo"te.txt` |
| `back\\slash.txt` | `slash.txt` | `back\slash.txt` |
| `pct%22quote.txt` | `pct%22quote.txt` | `pct%22quote.txt` |
| the bytes `C3 A9`, then `.txt` | the same bytes | the same bytes |
| the byte `E9`, then `.txt` | the same bytes | the same bytes |

A part with `filename*` and no `filename` arrived as a text field, and `$_FILES` was empty. A part with both
arrived as a file under the value of `filename`.

**The temporary file.** On the six servers every temporary file existed while the script ran, and
`is_uploaded_file()` returned `true` for it, for `POST` and for the files that `request_parse_body()` returned.
By the next request every one of them was gone. That held on every target, the two worker modes included. Under
RoadRunner each file existed while the script ran and `is_uploaded_file()` returned `false`.

**Limits, on the six servers.**

- Of 22 files, `$_FILES` held the first 20. `error_get_last()` at the start held
  `Maximum number of allowable file uploads has been exceeded`, and PHP wrote the warning into the response.
- The file 1 KiB over `upload_max_filesize` arrived with error 1, size 0 and no temporary file. The field after
  it arrived. No error was reported. nginx refused this body.
- Of 1,030 text fields, `$_POST` held the first 1,000. PHP wrote two warnings into the response, the one for
  `max_input_vars` and
  `Multipart body parts limit exceeded 1020. To increase the limit change max_multipart_body_parts in php.ini.`
  `error_get_last()` at the start held the second.
- The text field of 3 MiB arrived whole and no error was reported. nginx refused this body.
- After a `MAX_FILE_SIZE` field of 10, the file of 100 bytes arrived with error 2, size 0 and no temporary file.
  The file of 5 bytes arrived. No error was reported.

**A malformed body, on the six servers.**

- With no final boundary, the text field arrived and the file arrived with error 3, size 0 and no temporary
  file. No error was reported.
- With a boundary other than the one in the header, `$_POST` and `$_FILES` were empty and no error was reported.
- The part with no `Content-Disposition` did not arrive. The fields before and after it did. No error was
  reported.
- With no boundary in the `Content-Type` header, `$_POST` and `$_FILES` were empty. `error_get_last()` at the
  start held `Missing boundary in multipart/form-data POST data`, and PHP wrote the warning into the response.

**`request_parse_body()` on `PUT`.** On the six servers the function returned the fields that `$_POST` held and
the files that `$_FILES` held for the same body sent with `POST`, for 39 of the 43 bodies, and no error was
reported. nginx refused two of the 39 with either method. For the other four it threw
`RequestParseBodyException` and returned nothing. They are the four bodies for which `POST` reported an error at
the start: the part with no name and no `filename`, the 22 files, the 1,030 parts, and the header with no
boundary. The exception carried the message that `POST` reported, and `error_get_last()` held nothing before the
call or after it. `POST` kept 20 files and 1,000 fields where `PUT` gave none.

**RoadRunner at its defaults.** `POST` and `PUT` gave the same result for every body. RoadRunner's payload
differed from what the six servers held in these ways.

- The part with an empty `filename` arrived as a text field with an empty value. The part with no name was left
  out, and the field after it arrived. The part with a `filename` and no name was left out too.
- A plain name sent twice kept the first file, where the text field kept the second value. `k[][b]` sent twice
  kept the first file under an empty key.
- Every file arrived whatever the brackets of its name, under the names RoadRunner gives text fields. In the
  `names`, `collision` and `malformed` groups all the files arrived.
- RoadRunner answered `400 Bad Request` to `index-then-empty`, `value-then-array` and `array-then-value`, as it
  does for text fields.
- The filename `C:\dir\x.txt` arrived whole, and so did `back\slash.txt`. `../x.txt` arrived as `x.txt`. A part
  with `filename*` arrived as a file under the decoded value, `star name.txt`, and with both parameters
  `filename*` was used. RoadRunner answered `500 Internal Server Error` to the filename with the byte `E9`.
- All 22 files arrived. The file over `upload_max_filesize` arrived whole, 2,098,176 bytes. The `MAX_FILE_SIZE`
  field had no effect. RoadRunner answered `400 Bad Request` to the 1,030 parts.
- RoadRunner answered `400 Bad Request` to the body with no final boundary, the body with another boundary and
  the header with no boundary. The part with no `Content-Disposition` was left out, as on the six servers.

**RoadRunner with `http.raw_body` on.** Every body arrived as sent, unparsed, for all 86 requests.

**Carried over or added.** No worker reported form values or files that the request did not carry. On nginx with
PHP-FPM, `getallheaders()` reported `Content-Type` and `Content-Length` with empty values on the `baseline`
request, which sent neither.

**For the decision.**

- Where a file arrives on the six servers, its place in `$_FILES`, read as a tree, is where `parse_str()` puts a
  value of the same name.
- A file does not always arrive where a text field of the same name does. PHP drops a file whose name has one of
  the four bracket forms above, and every file after it in the request, and reports nothing.
- `name` is the last part of the filename sent, and `full_path` keeps the path. PHP does not read `filename*`.
- The temporary file is gone by the next request on every server, worker modes included.
- Past `max_file_uploads`, past the limit on parts, with a part that has no name and no `filename`, and with no
  boundary in the header, a script handling a `POST` can tell from `error_get_last()` before it does anything
  else. With `PUT` the sign is the exception. A file that is too large, or cut short, shows only in its own
  `error` value. A body with another boundary, and a part with no `Content-Disposition`, show nothing.
- `request_parse_body()` gives what the superglobals give, and throws where PHP reported an error at the start.
- RoadRunner's own parse classifies, names and limits parts differently from PHP.