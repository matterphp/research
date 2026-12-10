# rereading-input

## The question

Can a script read `php://input` more than once on each server, by rewinding a handle, by opening a second handle
or by seeking, and where does PHP hold the body while the script runs?

## Why it matters

The `matter/http` component keeps the raw bytes of a request body available after it has parsed the body. Its
design copies `php://input` into a `php://temp` buffer first. If PHP already keeps the body so that
`php://input` can be read again on every server, that buffer is a second copy of every body, and the component
can read `php://input` directly.

## Method

`test.php` writes each request below to a TCP socket on every server. Every line shown ends with CRLF, and a
blank line follows the last header. The body follows the blank line. Each line of a multipart body also ends
with CRLF. [test.php](test.php) defines the requests, and the list below is generated from it.

A server can answer and close the connection before it has read a large request, and the close can discard the
answer before the client reads it. A request over 64 KiB that got nothing back was sent up to three more times.

**Targets.** The case covers the six servers that fill PHP's superglobals. Each runs at its defaults and with
`enable_post_data_reading` off, and the Servers table says which is which. nginx refuses a body over 1 MiB by
default. Four more nginx targets set `client_max_body_size 8m` with
[large-body.conf](../../servers/nginx-fpm/large-body.conf), so that a body of 6 MiB reaches PHP-FPM behind nginx.
Two of the four also set `enable_post_data_reading` off.

RoadRunner is outside this case. It hands the worker the body as a string, and under RoadRunner `php://input` is
the pipe its payloads arrive on. Its two default targets are in the tables because the harness sends every case
to them. The probe reads nothing there and reports `php://input` as `not read`.

**Bodies.** There are five kinds of request.

- A JSON body sent with `POST`, and one sent with `PUT`.
- A URL-encoded form body sent with `POST`.
- A multipart form body sent with `PUT`, and one sent with `POST`.

Each kind is sent at three sizes: with no padding, which makes a body of 33 to 170 bytes, at exactly 1 MiB, and
at exactly 6 MiB. Every body holds the name of its request, so no two bodies are the same. The padding is the
numbers from `0000000` up, each followed by a full stop, so no two stretches of one body are the same. The list
below shows the first two numbers of the padding and its end.

**Steps.** The `do` parameter of the query string names what the probe does with `php://input`. The probe reads
nothing from the stream before these steps.

- **`reread`.** The probe opens a handle and reports `stream_get_meta_data()` for it. It reads the whole stream
  with `stream_get_contents()`, calls `rewind()` and reads again. Then it opens a second handle and reads that.
- **`two-handles`.** The probe opens two handles and calls `fread()` on each in turn, until neither returns a
  byte. Each call asks for 8,192 bytes, or for 7 bytes where the body has no padding. The probe reports the
  number of rounds in which a call returned a byte.
- **`seek`.** The probe opens two handles. On the first it calls `fseek()` to the middle byte of the body,
  reports `ftell()` and reads from there. On the second it reads the whole stream, calls `fseek()` to the same
  byte and reads again.

**How a read is reported.** Each request with a body gives the SHA-1 of its body in an `X-Sha1` header. The
probe reports a read as its length, and as `the body sent` where the SHA-1 of what it read is that value. A
`seek` request also gives the SHA-1 of the body from its middle byte on, in `X-Sha1-From-Middle`. The probe
compares a read after `fseek()` with that value.

**Where the body is held.** For `reread` the probe reports `memory_get_usage()` as the script starts, in MiB to
one decimal place. It also lists the size of each temporary file, as the script starts and again after the first
read. A temporary file here is a file in PHP's temporary directory whose name starts with `php`, written no
earlier than a second before the time PHP gives for the request.

**Workers.** FrankenPHP in worker mode runs one worker thread here, so each request reaches the thread that
handled the request before it. The last request, `no-body`, has no body and follows a body of 6 MiB.

<!-- requests -->

### `baseline`

A well-formed request, sent first. The PHP version and SAPI in the servers table are read from its report.

```http
GET /rereading-input/probe.php HTTP/1.1
Host: research.test
X-Baseline: 1
Connection: close

```

### `reread-json-post-small`

A JSON body of 45 bytes, sent with `POST`. The probe reads the stream, rewinds the handle and reads again, then reads a second handle.

```http
POST /rereading-input/probe.php?do=reread HTTP/1.1
Host: research.test
Content-Type: application/json
Content-Length: 45
X-Sha1: 0821d8c73377b9be15156df3e70f68ad5125529e
Connection: close

{"request":"reread-json-post-small","pad":""}
```

### `reread-json-post-1mib`

A JSON body of 1,048,576 bytes, sent with `POST`. The probe reads the stream, rewinds the handle and reads again, then reads a second handle.

```http
POST /rereading-input/probe.php?do=reread HTTP/1.1
Host: research.test
Content-Type: application/json
Content-Length: 1048576
X-Sha1: 885e156957ce31679bb944b5697537943a7b5f80
Connection: close

{"request":"reread-json-post-1mib","pad":"0000000.0000001.[the numbers 0000002 to 0131064, each in the same form]0131065.0131"}
```

### `reread-json-post-6mib`

A JSON body of 6,291,456 bytes, sent with `POST`. The probe reads the stream, rewinds the handle and reads again, then reads a second handle.

```http
POST /rereading-input/probe.php?do=reread HTTP/1.1
Host: research.test
Content-Type: application/json
Content-Length: 6291456
X-Sha1: c787f5e3ca3d61679d93343527f1bfbd22820a44
Connection: close

{"request":"reread-json-post-6mib","pad":"0000000.0000001.[the numbers 0000002 to 0786424, each in the same form]0786425.0786"}
```

### `reread-json-put-small`

A JSON body of 44 bytes, sent with `PUT`. The probe reads the stream, rewinds the handle and reads again, then reads a second handle.

```http
PUT /rereading-input/probe.php?do=reread HTTP/1.1
Host: research.test
Content-Type: application/json
Content-Length: 44
X-Sha1: 7c8d833e30fde8551467141572eea7e3663297fa
Connection: close

{"request":"reread-json-put-small","pad":""}
```

### `reread-json-put-1mib`

A JSON body of 1,048,576 bytes, sent with `PUT`. The probe reads the stream, rewinds the handle and reads again, then reads a second handle.

```http
PUT /rereading-input/probe.php?do=reread HTTP/1.1
Host: research.test
Content-Type: application/json
Content-Length: 1048576
X-Sha1: 4fc94d6af0f240133f71c52f57fbbe36f533d3f2
Connection: close

{"request":"reread-json-put-1mib","pad":"0000000.0000001.[the numbers 0000002 to 0131064, each in the same form]0131065.01310"}
```

### `reread-json-put-6mib`

A JSON body of 6,291,456 bytes, sent with `PUT`. The probe reads the stream, rewinds the handle and reads again, then reads a second handle.

```http
PUT /rereading-input/probe.php?do=reread HTTP/1.1
Host: research.test
Content-Type: application/json
Content-Length: 6291456
X-Sha1: 23b60dcbeaa556aa9c941569cb446977f9ead35d
Connection: close

{"request":"reread-json-put-6mib","pad":"0000000.0000001.[the numbers 0000002 to 0786424, each in the same form]0786425.07864"}
```

### `reread-form-post-small`

A URL-encoded form body of 35 bytes, sent with `POST`. The probe reads the stream, rewinds the handle and reads again, then reads a second handle.

```http
POST /rereading-input/probe.php?do=reread HTTP/1.1
Host: research.test
Content-Type: application/x-www-form-urlencoded
Content-Length: 35
X-Sha1: 7c015f7b623d99572b53ef1bf00fe6a7713940bd
Connection: close

request=reread-form-post-small&pad=
```

### `reread-form-post-1mib`

A URL-encoded form body of 1,048,576 bytes, sent with `POST`. The probe reads the stream, rewinds the handle and reads again, then reads a second handle.

```http
POST /rereading-input/probe.php?do=reread HTTP/1.1
Host: research.test
Content-Type: application/x-www-form-urlencoded
Content-Length: 1048576
X-Sha1: 414918691bf8f4effff8df15244744c052b60aeb
Connection: close

request=reread-form-post-1mib&pad=0000000.0000001.[the numbers 0000002 to 0131065, each in the same form]0131066.013106
```

### `reread-form-post-6mib`

A URL-encoded form body of 6,291,456 bytes, sent with `POST`. The probe reads the stream, rewinds the handle and reads again, then reads a second handle.

```http
POST /rereading-input/probe.php?do=reread HTTP/1.1
Host: research.test
Content-Type: application/x-www-form-urlencoded
Content-Length: 6291456
X-Sha1: 947c534caefbf86e85b72d9c79d984f3b3657308
Connection: close

request=reread-form-post-6mib&pad=0000000.0000001.[the numbers 0000002 to 0786425, each in the same form]0786426.078642
```

### `reread-multipart-put-small`

A multipart form body of 164 bytes, sent with `PUT`. The probe reads the stream, rewinds the handle and reads again, then reads a second handle.

```http
PUT /rereading-input/probe.php?do=reread HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 164
X-Sha1: ff469437c6ddc1734e98111d8f6bd6c7b22ddd5b
Connection: close

--research
Content-Disposition: form-data; name="request"

reread-multipart-put-small
--research
Content-Disposition: form-data; name="pad"


--research--
```

### `reread-multipart-put-1mib`

A multipart form body of 1,048,576 bytes, sent with `PUT`. The probe reads the stream, rewinds the handle and reads again, then reads a second handle.

```http
PUT /rereading-input/probe.php?do=reread HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 1048576
X-Sha1: e8ee2133ae682100797b20620f01cf1f04543e38
Connection: close

--research
Content-Disposition: form-data; name="request"

reread-multipart-put-1mib
--research
Content-Disposition: form-data; name="pad"

0000000.0000001.[the numbers 0000002 to 0131049, each in the same form]0131050.01310
--research--
```

### `reread-multipart-put-6mib`

A multipart form body of 6,291,456 bytes, sent with `PUT`. The probe reads the stream, rewinds the handle and reads again, then reads a second handle.

```http
PUT /rereading-input/probe.php?do=reread HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 6291456
X-Sha1: 15cc77e003991d20dc34d70b6d5c1d9d0c00d429
Connection: close

--research
Content-Disposition: form-data; name="request"

reread-multipart-put-6mib
--research
Content-Disposition: form-data; name="pad"

0000000.0000001.[the numbers 0000002 to 0786409, each in the same form]0786410.07864
--research--
```

### `reread-multipart-post-small`

A multipart form body of 165 bytes, sent with `POST`. The probe reads the stream, rewinds the handle and reads again, then reads a second handle.

```http
POST /rereading-input/probe.php?do=reread HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 165
X-Sha1: f23cda4e766a73a91bb7b3ae54416f98fc29e1db
Connection: close

--research
Content-Disposition: form-data; name="request"

reread-multipart-post-small
--research
Content-Disposition: form-data; name="pad"


--research--
```

### `reread-multipart-post-1mib`

A multipart form body of 1,048,576 bytes, sent with `POST`. The probe reads the stream, rewinds the handle and reads again, then reads a second handle.

```http
POST /rereading-input/probe.php?do=reread HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 1048576
X-Sha1: 81379bb607446ab228886caa22c66ebe6e39d067
Connection: close

--research
Content-Disposition: form-data; name="request"

reread-multipart-post-1mib
--research
Content-Disposition: form-data; name="pad"

0000000.0000001.[the numbers 0000002 to 0131049, each in the same form]0131050.0131
--research--
```

### `reread-multipart-post-6mib`

A multipart form body of 6,291,456 bytes, sent with `POST`. The probe reads the stream, rewinds the handle and reads again, then reads a second handle.

```http
POST /rereading-input/probe.php?do=reread HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 6291456
X-Sha1: 4af6c10abe2fd2e2b112aa125a88bf0c12511f6b
Connection: close

--research
Content-Disposition: form-data; name="request"

reread-multipart-post-6mib
--research
Content-Disposition: form-data; name="pad"

0000000.0000001.[the numbers 0000002 to 0786409, each in the same form]0786410.0786
--research--
```

### `two-handles-json-post-small`

A JSON body of 50 bytes, sent with `POST`. The probe reads two handles in turn, 7 bytes at a time.

```http
POST /rereading-input/probe.php?do=two-handles&chunk=7 HTTP/1.1
Host: research.test
Content-Type: application/json
Content-Length: 50
X-Sha1: f99eef5e383529da5c536c5ef626a2be255e507b
Connection: close

{"request":"two-handles-json-post-small","pad":""}
```

### `two-handles-json-post-1mib`

A JSON body of 1,048,576 bytes, sent with `POST`. The probe reads two handles in turn, 8,192 bytes at a time.

```http
POST /rereading-input/probe.php?do=two-handles&chunk=8192 HTTP/1.1
Host: research.test
Content-Type: application/json
Content-Length: 1048576
X-Sha1: f2ee41d585ed7ff8e26b1df013c220981cc5e4ce
Connection: close

{"request":"two-handles-json-post-1mib","pad":"0000000.0000001.[the numbers 0000002 to 0131063, each in the same form]0131064.0131065"}
```

### `two-handles-json-post-6mib`

A JSON body of 6,291,456 bytes, sent with `POST`. The probe reads two handles in turn, 8,192 bytes at a time.

```http
POST /rereading-input/probe.php?do=two-handles&chunk=8192 HTTP/1.1
Host: research.test
Content-Type: application/json
Content-Length: 6291456
X-Sha1: de93882967deedd9da7115481a5b0a764aa9e781
Connection: close

{"request":"two-handles-json-post-6mib","pad":"0000000.0000001.[the numbers 0000002 to 0786423, each in the same form]0786424.0786425"}
```

### `two-handles-json-put-small`

A JSON body of 49 bytes, sent with `PUT`. The probe reads two handles in turn, 7 bytes at a time.

```http
PUT /rereading-input/probe.php?do=two-handles&chunk=7 HTTP/1.1
Host: research.test
Content-Type: application/json
Content-Length: 49
X-Sha1: 8cb9821965fbee8f5796d28e799a656342e9a1d2
Connection: close

{"request":"two-handles-json-put-small","pad":""}
```

### `two-handles-json-put-1mib`

A JSON body of 1,048,576 bytes, sent with `PUT`. The probe reads two handles in turn, 8,192 bytes at a time.

```http
PUT /rereading-input/probe.php?do=two-handles&chunk=8192 HTTP/1.1
Host: research.test
Content-Type: application/json
Content-Length: 1048576
X-Sha1: a84d3492d137b73914fdf4eec6c9d20ac6243a93
Connection: close

{"request":"two-handles-json-put-1mib","pad":"0000000.0000001.[the numbers 0000002 to 0131064, each in the same form]0131065."}
```

### `two-handles-json-put-6mib`

A JSON body of 6,291,456 bytes, sent with `PUT`. The probe reads two handles in turn, 8,192 bytes at a time.

```http
PUT /rereading-input/probe.php?do=two-handles&chunk=8192 HTTP/1.1
Host: research.test
Content-Type: application/json
Content-Length: 6291456
X-Sha1: 1ced634f86153fcfc8b224c315982196994e136c
Connection: close

{"request":"two-handles-json-put-6mib","pad":"0000000.0000001.[the numbers 0000002 to 0786424, each in the same form]0786425."}
```

### `two-handles-form-post-small`

A URL-encoded form body of 40 bytes, sent with `POST`. The probe reads two handles in turn, 7 bytes at a time.

```http
POST /rereading-input/probe.php?do=two-handles&chunk=7 HTTP/1.1
Host: research.test
Content-Type: application/x-www-form-urlencoded
Content-Length: 40
X-Sha1: 5fb906cdd7454ad519c39942ff8b1ea6060712e3
Connection: close

request=two-handles-form-post-small&pad=
```

### `two-handles-form-post-1mib`

A URL-encoded form body of 1,048,576 bytes, sent with `POST`. The probe reads two handles in turn, 8,192 bytes at a time.

```http
POST /rereading-input/probe.php?do=two-handles&chunk=8192 HTTP/1.1
Host: research.test
Content-Type: application/x-www-form-urlencoded
Content-Length: 1048576
X-Sha1: cff39d221a51cd9928d2939bbaa2363a5a63040c
Connection: close

request=two-handles-form-post-1mib&pad=0000000.0000001.[the numbers 0000002 to 0131065, each in the same form]0131066.0
```

### `two-handles-form-post-6mib`

A URL-encoded form body of 6,291,456 bytes, sent with `POST`. The probe reads two handles in turn, 8,192 bytes at a time.

```http
POST /rereading-input/probe.php?do=two-handles&chunk=8192 HTTP/1.1
Host: research.test
Content-Type: application/x-www-form-urlencoded
Content-Length: 6291456
X-Sha1: 1e8441a028ecd48d9a2a5788ae735d423ab966d2
Connection: close

request=two-handles-form-post-6mib&pad=0000000.0000001.[the numbers 0000002 to 0786425, each in the same form]0786426.0
```

### `two-handles-multipart-put-small`

A multipart form body of 169 bytes, sent with `PUT`. The probe reads two handles in turn, 7 bytes at a time.

```http
PUT /rereading-input/probe.php?do=two-handles&chunk=7 HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 169
X-Sha1: 3f066553454fa11f922f39a7c5b6be7c8c728069
Connection: close

--research
Content-Disposition: form-data; name="request"

two-handles-multipart-put-small
--research
Content-Disposition: form-data; name="pad"


--research--
```

### `two-handles-multipart-put-1mib`

A multipart form body of 1,048,576 bytes, sent with `PUT`. The probe reads two handles in turn, 8,192 bytes at a time.

```http
PUT /rereading-input/probe.php?do=two-handles&chunk=8192 HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 1048576
X-Sha1: 53815664df7178a24433e0655103417143aae062
Connection: close

--research
Content-Disposition: form-data; name="request"

two-handles-multipart-put-1mib
--research
Content-Disposition: form-data; name="pad"

0000000.0000001.[the numbers 0000002 to 0131049, each in the same form]0131050.
--research--
```

### `two-handles-multipart-put-6mib`

A multipart form body of 6,291,456 bytes, sent with `PUT`. The probe reads two handles in turn, 8,192 bytes at a time.

```http
PUT /rereading-input/probe.php?do=two-handles&chunk=8192 HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 6291456
X-Sha1: 53554cb10ed441983fc01c8d751e8cc0df97820d
Connection: close

--research
Content-Disposition: form-data; name="request"

two-handles-multipart-put-6mib
--research
Content-Disposition: form-data; name="pad"

0000000.0000001.[the numbers 0000002 to 0786409, each in the same form]0786410.
--research--
```

### `two-handles-multipart-post-small`

A multipart form body of 170 bytes, sent with `POST`. The probe reads two handles in turn, 7 bytes at a time.

```http
POST /rereading-input/probe.php?do=two-handles&chunk=7 HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 170
X-Sha1: 436feb4ec02f53cd781bc54ec6229812f485a25d
Connection: close

--research
Content-Disposition: form-data; name="request"

two-handles-multipart-post-small
--research
Content-Disposition: form-data; name="pad"


--research--
```

### `two-handles-multipart-post-1mib`

A multipart form body of 1,048,576 bytes, sent with `POST`. The probe reads two handles in turn, 8,192 bytes at a time.

```http
POST /rereading-input/probe.php?do=two-handles&chunk=8192 HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 1048576
X-Sha1: 4f9e7fdece1791753da60a89750c18862539001a
Connection: close

--research
Content-Disposition: form-data; name="request"

two-handles-multipart-post-1mib
--research
Content-Disposition: form-data; name="pad"

0000000.0000001.[the numbers 0000002 to 0131048, each in the same form]0131049.0131050
--research--
```

### `two-handles-multipart-post-6mib`

A multipart form body of 6,291,456 bytes, sent with `POST`. The probe reads two handles in turn, 8,192 bytes at a time.

```http
POST /rereading-input/probe.php?do=two-handles&chunk=8192 HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 6291456
X-Sha1: 9d4596378ead2f093b4e56cfba7df2ca7bf08ae0
Connection: close

--research
Content-Disposition: form-data; name="request"

two-handles-multipart-post-6mib
--research
Content-Disposition: form-data; name="pad"

0000000.0000001.[the numbers 0000002 to 0786408, each in the same form]0786409.0786410
--research--
```

### `seek-json-post-small`

A JSON body of 43 bytes, sent with `POST`. The probe seeks to byte 21 before it reads, then seeks again on a second handle that has read the stream.

```http
POST /rereading-input/probe.php?do=seek&to=21 HTTP/1.1
Host: research.test
Content-Type: application/json
Content-Length: 43
X-Sha1: 727344bf6d2c54a87fa6dc5d9d7cda047bef74a5
X-Sha1-From-Middle: 257998d10f2ca342bbbf1d16a8a294165be38850
Connection: close

{"request":"seek-json-post-small","pad":""}
```

### `seek-json-post-1mib`

A JSON body of 1,048,576 bytes, sent with `POST`. The probe seeks to byte 524,288 before it reads, then seeks again on a second handle that has read the stream.

```http
POST /rereading-input/probe.php?do=seek&to=524288 HTTP/1.1
Host: research.test
Content-Type: application/json
Content-Length: 1048576
X-Sha1: 355e80fdf23daacff7e405472f63535eb183c445
X-Sha1-From-Middle: cab8589f986ad2614c7b81b9e54f99f5513fb595
Connection: close

{"request":"seek-json-post-1mib","pad":"0000000.0000001.[the numbers 0000002 to 0131064, each in the same form]0131065.013106"}
```

### `seek-json-post-6mib`

A JSON body of 6,291,456 bytes, sent with `POST`. The probe seeks to byte 3,145,728 before it reads, then seeks again on a second handle that has read the stream.

```http
POST /rereading-input/probe.php?do=seek&to=3145728 HTTP/1.1
Host: research.test
Content-Type: application/json
Content-Length: 6291456
X-Sha1: c167216f6600fe772ae42a95b729e4d124159d5e
X-Sha1-From-Middle: 4fa273df51ef972fc0d9c619357c31bd13052d51
Connection: close

{"request":"seek-json-post-6mib","pad":"0000000.0000001.[the numbers 0000002 to 0786424, each in the same form]0786425.078642"}
```

### `seek-json-put-small`

A JSON body of 42 bytes, sent with `PUT`. The probe seeks to byte 21 before it reads, then seeks again on a second handle that has read the stream.

```http
PUT /rereading-input/probe.php?do=seek&to=21 HTTP/1.1
Host: research.test
Content-Type: application/json
Content-Length: 42
X-Sha1: e6f5cc5dd7499b014c39bc0a7a25592a146dde3e
X-Sha1-From-Middle: fe70e32fed2e1832b8dc1fdee35c93037d417927
Connection: close

{"request":"seek-json-put-small","pad":""}
```

### `seek-json-put-1mib`

A JSON body of 1,048,576 bytes, sent with `PUT`. The probe seeks to byte 524,288 before it reads, then seeks again on a second handle that has read the stream.

```http
PUT /rereading-input/probe.php?do=seek&to=524288 HTTP/1.1
Host: research.test
Content-Type: application/json
Content-Length: 1048576
X-Sha1: e796ab39676ffeac37f7073aecb4355efc660a85
X-Sha1-From-Middle: 544438a2bf57d0d70691d248d8511a6ee5460449
Connection: close

{"request":"seek-json-put-1mib","pad":"0000000.0000001.[the numbers 0000002 to 0131064, each in the same form]0131065.0131066"}
```

### `seek-json-put-6mib`

A JSON body of 6,291,456 bytes, sent with `PUT`. The probe seeks to byte 3,145,728 before it reads, then seeks again on a second handle that has read the stream.

```http
PUT /rereading-input/probe.php?do=seek&to=3145728 HTTP/1.1
Host: research.test
Content-Type: application/json
Content-Length: 6291456
X-Sha1: a701b25b98d9ba271cb0751572fdfa9df7313d96
X-Sha1-From-Middle: f91fd17f0a03a01e6750e119154389fe24c9ddbf
Connection: close

{"request":"seek-json-put-6mib","pad":"0000000.0000001.[the numbers 0000002 to 0786424, each in the same form]0786425.0786426"}
```

### `seek-form-post-small`

A URL-encoded form body of 33 bytes, sent with `POST`. The probe seeks to byte 16 before it reads, then seeks again on a second handle that has read the stream.

```http
POST /rereading-input/probe.php?do=seek&to=16 HTTP/1.1
Host: research.test
Content-Type: application/x-www-form-urlencoded
Content-Length: 33
X-Sha1: 1be7346a7af82c335f42ce2fc3442d547aece693
X-Sha1-From-Middle: 3cba720c1b516ed11244741ddb2abd3bd9efa682
Connection: close

request=seek-form-post-small&pad=
```

### `seek-form-post-1mib`

A URL-encoded form body of 1,048,576 bytes, sent with `POST`. The probe seeks to byte 524,288 before it reads, then seeks again on a second handle that has read the stream.

```http
POST /rereading-input/probe.php?do=seek&to=524288 HTTP/1.1
Host: research.test
Content-Type: application/x-www-form-urlencoded
Content-Length: 1048576
X-Sha1: e878a025816b74a4b04e14c5f5aa66cab3c738c5
X-Sha1-From-Middle: 9cc69c6173846e78e0e8d46c2a955b4de8155576
Connection: close

request=seek-form-post-1mib&pad=0000000.0000001.[the numbers 0000002 to 0131066, each in the same form]0131067.
```

### `seek-form-post-6mib`

A URL-encoded form body of 6,291,456 bytes, sent with `POST`. The probe seeks to byte 3,145,728 before it reads, then seeks again on a second handle that has read the stream.

```http
POST /rereading-input/probe.php?do=seek&to=3145728 HTTP/1.1
Host: research.test
Content-Type: application/x-www-form-urlencoded
Content-Length: 6291456
X-Sha1: fdf03771432128b5dc310271c4b15e506ffd6129
X-Sha1-From-Middle: 7f17027812a1577b45a6d2f4ca797783a92788f3
Connection: close

request=seek-form-post-6mib&pad=0000000.0000001.[the numbers 0000002 to 0786426, each in the same form]0786427.
```

### `seek-multipart-put-small`

A multipart form body of 162 bytes, sent with `PUT`. The probe seeks to byte 81 before it reads, then seeks again on a second handle that has read the stream.

```http
PUT /rereading-input/probe.php?do=seek&to=81 HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 162
X-Sha1: b520d9ccf3cf48fa253481e865c444b6abcdc180
X-Sha1-From-Middle: 3cc7d8df4d1515f339b7151606defc3adfa618b2
Connection: close

--research
Content-Disposition: form-data; name="request"

seek-multipart-put-small
--research
Content-Disposition: form-data; name="pad"


--research--
```

### `seek-multipart-put-1mib`

A multipart form body of 1,048,576 bytes, sent with `PUT`. The probe seeks to byte 524,288 before it reads, then seeks again on a second handle that has read the stream.

```http
PUT /rereading-input/probe.php?do=seek&to=524288 HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 1048576
X-Sha1: 174a83345c7e85f0da56bcad2253bb59b0348801
X-Sha1-From-Middle: be43dbe551aafbc94058949f8061cd8475ee9f1e
Connection: close

--research
Content-Disposition: form-data; name="request"

seek-multipart-put-1mib
--research
Content-Disposition: form-data; name="pad"

0000000.0000001.[the numbers 0000002 to 0131049, each in the same form]0131050.0131051
--research--
```

### `seek-multipart-put-6mib`

A multipart form body of 6,291,456 bytes, sent with `PUT`. The probe seeks to byte 3,145,728 before it reads, then seeks again on a second handle that has read the stream.

```http
PUT /rereading-input/probe.php?do=seek&to=3145728 HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 6291456
X-Sha1: c47f1ff0c5ef1c18ab072b2bb255d42b4266e4d4
X-Sha1-From-Middle: 7fa5590f9b13b2f6bbc3ca2c547c1ccb95189793
Connection: close

--research
Content-Disposition: form-data; name="request"

seek-multipart-put-6mib
--research
Content-Disposition: form-data; name="pad"

0000000.0000001.[the numbers 0000002 to 0786409, each in the same form]0786410.0786411
--research--
```

### `seek-multipart-post-small`

A multipart form body of 163 bytes, sent with `POST`. The probe seeks to byte 81 before it reads, then seeks again on a second handle that has read the stream.

```http
POST /rereading-input/probe.php?do=seek&to=81 HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 163
X-Sha1: fbbaa6e1825a3c197faa0e8b789fda64666e60af
X-Sha1-From-Middle: 2e963f919739c34a54cf5885f2995e7c46c7d731
Connection: close

--research
Content-Disposition: form-data; name="request"

seek-multipart-post-small
--research
Content-Disposition: form-data; name="pad"


--research--
```

### `seek-multipart-post-1mib`

A multipart form body of 1,048,576 bytes, sent with `POST`. The probe seeks to byte 524,288 before it reads, then seeks again on a second handle that has read the stream.

```http
POST /rereading-input/probe.php?do=seek&to=524288 HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 1048576
X-Sha1: 9ca16bdd530027901c25f0727ab1bb144d3bed08
X-Sha1-From-Middle: 0971118076c212e8d1a12530d3c324c139b38a1e
Connection: close

--research
Content-Disposition: form-data; name="request"

seek-multipart-post-1mib
--research
Content-Disposition: form-data; name="pad"

0000000.0000001.[the numbers 0000002 to 0131049, each in the same form]0131050.013105
--research--
```

### `seek-multipart-post-6mib`

A multipart form body of 6,291,456 bytes, sent with `POST`. The probe seeks to byte 3,145,728 before it reads, then seeks again on a second handle that has read the stream.

```http
POST /rereading-input/probe.php?do=seek&to=3145728 HTTP/1.1
Host: research.test
Content-Type: multipart/form-data; boundary=research
Content-Length: 6291456
X-Sha1: 2c7baaaad802dc2d913650b7088d9825e9e63b85
X-Sha1-From-Middle: ef307f00cf8b0b3451b5ad6d99108e30fcdd38cf
Connection: close

--research
Content-Disposition: form-data; name="request"

seek-multipart-post-6mib
--research
Content-Disposition: form-data; name="pad"

0000000.0000001.[the numbers 0000002 to 0786409, each in the same form]0786410.078641
--research--
```

### `no-body`

A `GET` request with no body, sent last. The probe reads the stream as it does for `reread`.

```http
GET /rereading-input/probe.php?do=reread HTTP/1.1
Host: research.test
Connection: close

```

<!-- /requests -->

## Results

<!-- results -->

Run on 2026-12-09 11:44 UTC with `php rereading-input/test.php`. Every report is in [results.json](results.json) in full.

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
| `nginx-fpm-large-body-8.5` | nginx with PHP-FPM, `client_max_body_size 8m` | `nginx version: nginx/1.31.10` | 8.5.13 | `fpm-fcgi` | same entries, same order, in every report |
| `nginx-fpm-large-body-8.6` | nginx with PHP-FPM, `client_max_body_size 8m` | `nginx version: nginx/1.31.10` | 8.6.0 | `fpm-fcgi` | same entries, same order, in every report |
| `nginx-fpm-large-body-raw-body-8.5` | nginx with PHP-FPM, `client_max_body_size 8m`, `enable_post_data_reading` off | `nginx version: nginx/1.31.10` | 8.5.13 | `fpm-fcgi` | same entries, same order, in every report |
| `nginx-fpm-large-body-raw-body-8.6` | nginx with PHP-FPM, `client_max_body_size 8m`, `enable_post_data_reading` off | `nginx version: nginx/1.31.10` | 8.6.0 | `fpm-fcgi` | same entries, same order, in every report |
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

| Request | `apache-fpm-8.5` | `apache-fpm-8.6` | `apache-fpm-raw-body-8.5` | `apache-fpm-raw-body-8.6` | `apache-mod-php-8.5` | `apache-mod-php-8.6` | `apache-mod-php-raw-body-8.5` | `apache-mod-php-raw-body-8.6` | `frankenphp-classic-8.5` | `frankenphp-classic-8.6` | `frankenphp-classic-raw-body-8.5` | `frankenphp-classic-raw-body-8.6` | `frankenphp-worker-8.5` | `frankenphp-worker-8.6` | `frankenphp-worker-raw-body-8.5` | `frankenphp-worker-raw-body-8.6` | `nginx-fpm-8.5` | `nginx-fpm-8.6` | `nginx-fpm-large-body-8.5` | `nginx-fpm-large-body-8.6` | `nginx-fpm-large-body-raw-body-8.5` | `nginx-fpm-large-body-raw-body-8.6` | `nginx-fpm-raw-body-8.5` | `nginx-fpm-raw-body-8.6` | `php-builtin-8.5` | `php-builtin-8.6` | `php-builtin-raw-body-8.5` | `php-builtin-raw-body-8.6` | `roadrunner-8.5` | `roadrunner-8.6` |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `baseline` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `reread-json-post-small` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `reread-json-post-1mib` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `reread-json-post-6mib` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | 413 | 413 | **200** | **200** | **200** | **200** | 413 | 413 | **200** | **200** | **200** | **200** | **200** | **200** |
| `reread-json-put-small` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `reread-json-put-1mib` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `reread-json-put-6mib` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | 413 | 413 | **200** | **200** | **200** | **200** | 413 | 413 | **200** | **200** | **200** | **200** | **200** | **200** |
| `reread-form-post-small` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `reread-form-post-1mib` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `reread-form-post-6mib` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | 413 | 413 | **200** | **200** | **200** | **200** | 413 | 413 | **200** | **200** | **200** | **200** | **200** | **200** |
| `reread-multipart-put-small` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `reread-multipart-put-1mib` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `reread-multipart-put-6mib` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | 413 | 413 | **200** | **200** | **200** | **200** | 413 | 413 | **200** | **200** | **200** | **200** | **200** | **200** |
| `reread-multipart-post-small` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `reread-multipart-post-1mib` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `reread-multipart-post-6mib` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | 413 | 413 | **200** | **200** | **200** | **200** | 413 | 413 | **200** | **200** | **200** | **200** | **200** | **200** |
| `two-handles-json-post-small` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `two-handles-json-post-1mib` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `two-handles-json-post-6mib` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | 413 | 413 | **200** | **200** | **200** | **200** | 413 | 413 | **200** | **200** | **200** | **200** | **200** | **200** |
| `two-handles-json-put-small` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `two-handles-json-put-1mib` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `two-handles-json-put-6mib` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | 413 | 413 | **200** | **200** | **200** | **200** | 413 | 413 | **200** | **200** | **200** | **200** | **200** | **200** |
| `two-handles-form-post-small` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `two-handles-form-post-1mib` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `two-handles-form-post-6mib` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | 413 | 413 | **200** | **200** | **200** | **200** | 413 | 413 | **200** | **200** | **200** | **200** | **200** | **200** |
| `two-handles-multipart-put-small` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `two-handles-multipart-put-1mib` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `two-handles-multipart-put-6mib` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | 413 | 413 | **200** | **200** | **200** | **200** | 413 | 413 | **200** | **200** | **200** | **200** | **200** | **200** |
| `two-handles-multipart-post-small` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `two-handles-multipart-post-1mib` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `two-handles-multipart-post-6mib` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | 413 | 413 | **200** | **200** | **200** | **200** | 413 | 413 | **200** | **200** | **200** | **200** | **200** | **200** |
| `seek-json-post-small` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `seek-json-post-1mib` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `seek-json-post-6mib` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | 413 | 413 | **200** | **200** | **200** | **200** | 413 | 413 | **200** | **200** | **200** | **200** | **200** | **200** |
| `seek-json-put-small` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `seek-json-put-1mib` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `seek-json-put-6mib` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | 413 | 413 | **200** | **200** | **200** | **200** | 413 | 413 | **200** | **200** | **200** | **200** | **200** | **200** |
| `seek-form-post-small` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `seek-form-post-1mib` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `seek-form-post-6mib` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | 413 | 413 | **200** | **200** | **200** | **200** | 413 | 413 | **200** | **200** | **200** | **200** | **200** | **200** |
| `seek-multipart-put-small` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `seek-multipart-put-1mib` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `seek-multipart-put-6mib` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | 413 | 413 | **200** | **200** | **200** | **200** | 413 | 413 | **200** | **200** | **200** | **200** | **200** | **200** |
| `seek-multipart-post-small` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `seek-multipart-post-1mib` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `seek-multipart-post-6mib` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | 413 | 413 | **200** | **200** | **200** | **200** | 413 | 413 | **200** | **200** | **200** | **200** | **200** | **200** |
| `no-body` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |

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
| `nginx-fpm-large-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"` |
| `nginx-fpm-large-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"` |
| `nginx-fpm-large-body-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"` |
| `nginx-fpm-large-body-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"` |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `payload header['X-Baseline']` = `["1"]`<br>`php://input` = `"not read"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `payload header['X-Baseline']` = `["1"]`<br>`php://input` = `"not read"` |

### Results for `reread-json-post-small`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"45 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"45 bytes, the body sent"`<br>`second handle` = `"45 bytes, the body sent"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"45 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"45 bytes, the body sent"`<br>`second handle` = `"45 bytes, the body sent"` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"45 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"45 bytes, the body sent"`<br>`second handle` = `"45 bytes, the body sent"` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"45 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"45 bytes, the body sent"`<br>`second handle` = `"45 bytes, the body sent"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"45 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"45 bytes, the body sent"`<br>`second handle` = `"45 bytes, the body sent"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"45 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"45 bytes, the body sent"`<br>`second handle` = `"45 bytes, the body sent"` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"45 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"45 bytes, the body sent"`<br>`second handle` = `"45 bytes, the body sent"` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"45 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"45 bytes, the body sent"`<br>`second handle` = `"45 bytes, the body sent"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"45 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"45 bytes, the body sent"`<br>`second handle` = `"45 bytes, the body sent"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"45 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"45 bytes, the body sent"`<br>`second handle` = `"45 bytes, the body sent"` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"45 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"45 bytes, the body sent"`<br>`second handle` = `"45 bytes, the body sent"` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"45 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"45 bytes, the body sent"`<br>`second handle` = `"45 bytes, the body sent"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"45 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"45 bytes, the body sent"`<br>`second handle` = `"45 bytes, the body sent"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"45 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"45 bytes, the body sent"`<br>`second handle` = `"45 bytes, the body sent"` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"45 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"45 bytes, the body sent"`<br>`second handle` = `"45 bytes, the body sent"` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"45 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"45 bytes, the body sent"`<br>`second handle` = `"45 bytes, the body sent"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"45 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"45 bytes, the body sent"`<br>`second handle` = `"45 bytes, the body sent"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"45 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"45 bytes, the body sent"`<br>`second handle` = `"45 bytes, the body sent"` |
| `nginx-fpm-large-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"45 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"45 bytes, the body sent"`<br>`second handle` = `"45 bytes, the body sent"` |
| `nginx-fpm-large-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"45 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"45 bytes, the body sent"`<br>`second handle` = `"45 bytes, the body sent"` |
| `nginx-fpm-large-body-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"45 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"45 bytes, the body sent"`<br>`second handle` = `"45 bytes, the body sent"` |
| `nginx-fpm-large-body-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"45 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"45 bytes, the body sent"`<br>`second handle` = `"45 bytes, the body sent"` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"45 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"45 bytes, the body sent"`<br>`second handle` = `"45 bytes, the body sent"` |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"45 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"45 bytes, the body sent"`<br>`second handle` = `"45 bytes, the body sent"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"45 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"45 bytes, the body sent"`<br>`second handle` = `"45 bytes, the body sent"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"45 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"45 bytes, the body sent"`<br>`second handle` = `"45 bytes, the body sent"` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"45 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"45 bytes, the body sent"`<br>`second handle` = `"45 bytes, the body sent"` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"45 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"45 bytes, the body sent"`<br>`second handle` = `"45 bytes, the body sent"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |

### Results for `reread-json-post-1mib`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[1048576]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[1048576]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[1048576]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[1048576]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[1048576]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[1048576]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[1048576]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[1048576]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[1048576]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[1048576]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `nginx-fpm-large-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[1048576]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `nginx-fpm-large-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[1048576]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `nginx-fpm-large-body-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `nginx-fpm-large-body-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[1048576]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[1048576]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |

### Results for `reread-json-post-6mib`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[6291456]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[6291456]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[6291456]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[6291456]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[6291456]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[6291456]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[6291456]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[6291456]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `nginx-fpm-8.5` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `nginx-fpm-8.6` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `nginx-fpm-large-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[6291456]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `nginx-fpm-large-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[6291456]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `nginx-fpm-large-body-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `nginx-fpm-large-body-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[6291456]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[6291456]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |

### Results for `reread-json-put-small`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"44 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"44 bytes, the body sent"`<br>`second handle` = `"44 bytes, the body sent"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"44 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"44 bytes, the body sent"`<br>`second handle` = `"44 bytes, the body sent"` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"44 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"44 bytes, the body sent"`<br>`second handle` = `"44 bytes, the body sent"` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"44 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"44 bytes, the body sent"`<br>`second handle` = `"44 bytes, the body sent"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"44 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"44 bytes, the body sent"`<br>`second handle` = `"44 bytes, the body sent"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"44 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"44 bytes, the body sent"`<br>`second handle` = `"44 bytes, the body sent"` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"44 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"44 bytes, the body sent"`<br>`second handle` = `"44 bytes, the body sent"` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"44 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"44 bytes, the body sent"`<br>`second handle` = `"44 bytes, the body sent"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"44 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"44 bytes, the body sent"`<br>`second handle` = `"44 bytes, the body sent"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"44 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"44 bytes, the body sent"`<br>`second handle` = `"44 bytes, the body sent"` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"44 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"44 bytes, the body sent"`<br>`second handle` = `"44 bytes, the body sent"` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"44 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"44 bytes, the body sent"`<br>`second handle` = `"44 bytes, the body sent"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"44 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"44 bytes, the body sent"`<br>`second handle` = `"44 bytes, the body sent"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"44 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"44 bytes, the body sent"`<br>`second handle` = `"44 bytes, the body sent"` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"44 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"44 bytes, the body sent"`<br>`second handle` = `"44 bytes, the body sent"` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"44 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"44 bytes, the body sent"`<br>`second handle` = `"44 bytes, the body sent"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"44 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"44 bytes, the body sent"`<br>`second handle` = `"44 bytes, the body sent"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"44 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"44 bytes, the body sent"`<br>`second handle` = `"44 bytes, the body sent"` |
| `nginx-fpm-large-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"44 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"44 bytes, the body sent"`<br>`second handle` = `"44 bytes, the body sent"` |
| `nginx-fpm-large-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"44 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"44 bytes, the body sent"`<br>`second handle` = `"44 bytes, the body sent"` |
| `nginx-fpm-large-body-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"44 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"44 bytes, the body sent"`<br>`second handle` = `"44 bytes, the body sent"` |
| `nginx-fpm-large-body-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"44 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"44 bytes, the body sent"`<br>`second handle` = `"44 bytes, the body sent"` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"44 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"44 bytes, the body sent"`<br>`second handle` = `"44 bytes, the body sent"` |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"44 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"44 bytes, the body sent"`<br>`second handle` = `"44 bytes, the body sent"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"44 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"44 bytes, the body sent"`<br>`second handle` = `"44 bytes, the body sent"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"44 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"44 bytes, the body sent"`<br>`second handle` = `"44 bytes, the body sent"` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"44 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"44 bytes, the body sent"`<br>`second handle` = `"44 bytes, the body sent"` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"44 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"44 bytes, the body sent"`<br>`second handle` = `"44 bytes, the body sent"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |

### Results for `reread-json-put-1mib`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `nginx-fpm-large-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `nginx-fpm-large-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `nginx-fpm-large-body-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `nginx-fpm-large-body-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |

### Results for `reread-json-put-6mib`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `nginx-fpm-8.5` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `nginx-fpm-8.6` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `nginx-fpm-large-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `nginx-fpm-large-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `nginx-fpm-large-body-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `nginx-fpm-large-body-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |

### Results for `reread-form-post-small`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"35 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"35 bytes, the body sent"`<br>`second handle` = `"35 bytes, the body sent"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"35 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"35 bytes, the body sent"`<br>`second handle` = `"35 bytes, the body sent"` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"35 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"35 bytes, the body sent"`<br>`second handle` = `"35 bytes, the body sent"` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"35 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"35 bytes, the body sent"`<br>`second handle` = `"35 bytes, the body sent"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"35 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"35 bytes, the body sent"`<br>`second handle` = `"35 bytes, the body sent"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"35 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"35 bytes, the body sent"`<br>`second handle` = `"35 bytes, the body sent"` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"35 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"35 bytes, the body sent"`<br>`second handle` = `"35 bytes, the body sent"` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"35 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"35 bytes, the body sent"`<br>`second handle` = `"35 bytes, the body sent"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"35 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"35 bytes, the body sent"`<br>`second handle` = `"35 bytes, the body sent"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"35 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"35 bytes, the body sent"`<br>`second handle` = `"35 bytes, the body sent"` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"35 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"35 bytes, the body sent"`<br>`second handle` = `"35 bytes, the body sent"` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"35 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"35 bytes, the body sent"`<br>`second handle` = `"35 bytes, the body sent"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"35 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"35 bytes, the body sent"`<br>`second handle` = `"35 bytes, the body sent"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"35 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"35 bytes, the body sent"`<br>`second handle` = `"35 bytes, the body sent"` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"35 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"35 bytes, the body sent"`<br>`second handle` = `"35 bytes, the body sent"` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"35 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"35 bytes, the body sent"`<br>`second handle` = `"35 bytes, the body sent"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"35 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"35 bytes, the body sent"`<br>`second handle` = `"35 bytes, the body sent"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"35 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"35 bytes, the body sent"`<br>`second handle` = `"35 bytes, the body sent"` |
| `nginx-fpm-large-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"35 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"35 bytes, the body sent"`<br>`second handle` = `"35 bytes, the body sent"` |
| `nginx-fpm-large-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"35 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"35 bytes, the body sent"`<br>`second handle` = `"35 bytes, the body sent"` |
| `nginx-fpm-large-body-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"35 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"35 bytes, the body sent"`<br>`second handle` = `"35 bytes, the body sent"` |
| `nginx-fpm-large-body-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"35 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"35 bytes, the body sent"`<br>`second handle` = `"35 bytes, the body sent"` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"35 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"35 bytes, the body sent"`<br>`second handle` = `"35 bytes, the body sent"` |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"35 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"35 bytes, the body sent"`<br>`second handle` = `"35 bytes, the body sent"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"35 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"35 bytes, the body sent"`<br>`second handle` = `"35 bytes, the body sent"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"35 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"35 bytes, the body sent"`<br>`second handle` = `"35 bytes, the body sent"` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"35 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"35 bytes, the body sent"`<br>`second handle` = `"35 bytes, the body sent"` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"35 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"35 bytes, the body sent"`<br>`second handle` = `"35 bytes, the body sent"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |

### Results for `reread-form-post-1mib`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `2.4`<br>`temporary files at the start` = `[1048576]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `2.4`<br>`temporary files at the start` = `[1048576]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `2.4`<br>`temporary files at the start` = `[1048576]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `2.4`<br>`temporary files at the start` = `[1048576]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `2.4`<br>`temporary files at the start` = `[1048576]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `2.4`<br>`temporary files at the start` = `[1048576]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `2.4`<br>`temporary files at the start` = `[1048576]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `2.4`<br>`temporary files at the start` = `[1048576]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `2.4`<br>`temporary files at the start` = `[1048576]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `2.4`<br>`temporary files at the start` = `[1048576]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `nginx-fpm-large-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `2.4`<br>`temporary files at the start` = `[1048576]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `nginx-fpm-large-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `2.4`<br>`temporary files at the start` = `[1048576]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `nginx-fpm-large-body-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `nginx-fpm-large-body-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `2.4`<br>`temporary files at the start` = `[1048576]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `2.4`<br>`temporary files at the start` = `[1048576]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |

### Results for `reread-form-post-6mib`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `12.4`<br>`temporary files at the start` = `[6291456]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `12.4`<br>`temporary files at the start` = `[6291456]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `12.4`<br>`temporary files at the start` = `[6291456]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `12.4`<br>`temporary files at the start` = `[6291456]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `12.4`<br>`temporary files at the start` = `[6291456]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `12.4`<br>`temporary files at the start` = `[6291456]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `12.4`<br>`temporary files at the start` = `[6291456]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `12.4`<br>`temporary files at the start` = `[6291456]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `nginx-fpm-8.5` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `nginx-fpm-8.6` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `nginx-fpm-large-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `12.4`<br>`temporary files at the start` = `[6291456]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `nginx-fpm-large-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `12.4`<br>`temporary files at the start` = `[6291456]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `nginx-fpm-large-body-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `nginx-fpm-large-body-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `12.4`<br>`temporary files at the start` = `[6291456]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `12.4`<br>`temporary files at the start` = `[6291456]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |

### Results for `reread-multipart-put-small`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"164 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"164 bytes, the body sent"`<br>`second handle` = `"164 bytes, the body sent"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"164 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"164 bytes, the body sent"`<br>`second handle` = `"164 bytes, the body sent"` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"164 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"164 bytes, the body sent"`<br>`second handle` = `"164 bytes, the body sent"` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"164 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"164 bytes, the body sent"`<br>`second handle` = `"164 bytes, the body sent"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"164 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"164 bytes, the body sent"`<br>`second handle` = `"164 bytes, the body sent"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"164 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"164 bytes, the body sent"`<br>`second handle` = `"164 bytes, the body sent"` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"164 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"164 bytes, the body sent"`<br>`second handle` = `"164 bytes, the body sent"` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"164 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"164 bytes, the body sent"`<br>`second handle` = `"164 bytes, the body sent"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"164 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"164 bytes, the body sent"`<br>`second handle` = `"164 bytes, the body sent"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"164 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"164 bytes, the body sent"`<br>`second handle` = `"164 bytes, the body sent"` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"164 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"164 bytes, the body sent"`<br>`second handle` = `"164 bytes, the body sent"` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"164 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"164 bytes, the body sent"`<br>`second handle` = `"164 bytes, the body sent"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"164 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"164 bytes, the body sent"`<br>`second handle` = `"164 bytes, the body sent"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"164 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"164 bytes, the body sent"`<br>`second handle` = `"164 bytes, the body sent"` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"164 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"164 bytes, the body sent"`<br>`second handle` = `"164 bytes, the body sent"` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"164 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"164 bytes, the body sent"`<br>`second handle` = `"164 bytes, the body sent"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"164 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"164 bytes, the body sent"`<br>`second handle` = `"164 bytes, the body sent"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"164 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"164 bytes, the body sent"`<br>`second handle` = `"164 bytes, the body sent"` |
| `nginx-fpm-large-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"164 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"164 bytes, the body sent"`<br>`second handle` = `"164 bytes, the body sent"` |
| `nginx-fpm-large-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"164 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"164 bytes, the body sent"`<br>`second handle` = `"164 bytes, the body sent"` |
| `nginx-fpm-large-body-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"164 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"164 bytes, the body sent"`<br>`second handle` = `"164 bytes, the body sent"` |
| `nginx-fpm-large-body-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"164 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"164 bytes, the body sent"`<br>`second handle` = `"164 bytes, the body sent"` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"164 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"164 bytes, the body sent"`<br>`second handle` = `"164 bytes, the body sent"` |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"164 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"164 bytes, the body sent"`<br>`second handle` = `"164 bytes, the body sent"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"164 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"164 bytes, the body sent"`<br>`second handle` = `"164 bytes, the body sent"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"164 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"164 bytes, the body sent"`<br>`second handle` = `"164 bytes, the body sent"` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"164 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"164 bytes, the body sent"`<br>`second handle` = `"164 bytes, the body sent"` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"164 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"164 bytes, the body sent"`<br>`second handle` = `"164 bytes, the body sent"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |

### Results for `reread-multipart-put-1mib`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `nginx-fpm-large-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `nginx-fpm-large-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `nginx-fpm-large-body-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `nginx-fpm-large-body-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |

### Results for `reread-multipart-put-6mib`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `nginx-fpm-8.5` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `nginx-fpm-8.6` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `nginx-fpm-large-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `nginx-fpm-large-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `nginx-fpm-large-body-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `nginx-fpm-large-body-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |

### Results for `reread-multipart-post-small`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"0 bytes"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"0 bytes"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"165 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"165 bytes, the body sent"`<br>`second handle` = `"165 bytes, the body sent"` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"165 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"165 bytes, the body sent"`<br>`second handle` = `"165 bytes, the body sent"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"0 bytes"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"0 bytes"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"165 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"165 bytes, the body sent"`<br>`second handle` = `"165 bytes, the body sent"` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"165 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"165 bytes, the body sent"`<br>`second handle` = `"165 bytes, the body sent"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"0 bytes"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"0 bytes"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"165 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"165 bytes, the body sent"`<br>`second handle` = `"165 bytes, the body sent"` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"165 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"165 bytes, the body sent"`<br>`second handle` = `"165 bytes, the body sent"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"0 bytes"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"0 bytes"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"165 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"165 bytes, the body sent"`<br>`second handle` = `"165 bytes, the body sent"` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"165 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"165 bytes, the body sent"`<br>`second handle` = `"165 bytes, the body sent"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"0 bytes"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"0 bytes"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `nginx-fpm-large-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"0 bytes"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `nginx-fpm-large-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"0 bytes"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `nginx-fpm-large-body-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"165 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"165 bytes, the body sent"`<br>`second handle` = `"165 bytes, the body sent"` |
| `nginx-fpm-large-body-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"165 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"165 bytes, the body sent"`<br>`second handle` = `"165 bytes, the body sent"` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"165 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"165 bytes, the body sent"`<br>`second handle` = `"165 bytes, the body sent"` |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"165 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"165 bytes, the body sent"`<br>`second handle` = `"165 bytes, the body sent"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"0 bytes"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"0 bytes"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"165 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"165 bytes, the body sent"`<br>`second handle` = `"165 bytes, the body sent"` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"165 bytes, the body sent"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"165 bytes, the body sent"`<br>`second handle` = `"165 bytes, the body sent"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |

### Results for `reread-multipart-post-1mib`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `2.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"0 bytes"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `2.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"0 bytes"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `2.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"0 bytes"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `2.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"0 bytes"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `2.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"0 bytes"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `2.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"0 bytes"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `2.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"0 bytes"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `2.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"0 bytes"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `2.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"0 bytes"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `2.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"0 bytes"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `nginx-fpm-large-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `2.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"0 bytes"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `nginx-fpm-large-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `2.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"0 bytes"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `nginx-fpm-large-body-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `nginx-fpm-large-body-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `2.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"0 bytes"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `2.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"0 bytes"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"1048576 bytes, the body sent"`<br>`temporary files after the first read` = `[1048576]`<br>`rewind()` = `true`<br>`read after rewind()` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |

### Results for `reread-multipart-post-6mib`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `12.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"0 bytes"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `12.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"0 bytes"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `12.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"0 bytes"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `12.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"0 bytes"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `12.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"0 bytes"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `12.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"0 bytes"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `12.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"0 bytes"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `12.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"0 bytes"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `nginx-fpm-8.5` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `nginx-fpm-8.6` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `nginx-fpm-large-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `12.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"0 bytes"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `nginx-fpm-large-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `12.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"0 bytes"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `nginx-fpm-large-body-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `nginx-fpm-large-body-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `12.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"0 bytes"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `12.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"0 bytes"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"6291456 bytes, the body sent"`<br>`temporary files after the first read` = `[6291456]`<br>`rewind()` = `true`<br>`read after rewind()` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |

### Results for `two-handles-json-post-small`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `8`<br>`first handle` = `"50 bytes, the body sent"`<br>`second handle` = `"50 bytes, the body sent"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `8`<br>`first handle` = `"50 bytes, the body sent"`<br>`second handle` = `"50 bytes, the body sent"` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `8`<br>`first handle` = `"50 bytes, the body sent"`<br>`second handle` = `"50 bytes, the body sent"` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `8`<br>`first handle` = `"50 bytes, the body sent"`<br>`second handle` = `"50 bytes, the body sent"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `8`<br>`first handle` = `"50 bytes, the body sent"`<br>`second handle` = `"50 bytes, the body sent"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `8`<br>`first handle` = `"50 bytes, the body sent"`<br>`second handle` = `"50 bytes, the body sent"` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `8`<br>`first handle` = `"50 bytes, the body sent"`<br>`second handle` = `"50 bytes, the body sent"` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `8`<br>`first handle` = `"50 bytes, the body sent"`<br>`second handle` = `"50 bytes, the body sent"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `8`<br>`first handle` = `"50 bytes, the body sent"`<br>`second handle` = `"50 bytes, the body sent"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `8`<br>`first handle` = `"50 bytes, the body sent"`<br>`second handle` = `"50 bytes, the body sent"` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `8`<br>`first handle` = `"50 bytes, the body sent"`<br>`second handle` = `"50 bytes, the body sent"` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `8`<br>`first handle` = `"50 bytes, the body sent"`<br>`second handle` = `"50 bytes, the body sent"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `8`<br>`first handle` = `"50 bytes, the body sent"`<br>`second handle` = `"50 bytes, the body sent"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `8`<br>`first handle` = `"50 bytes, the body sent"`<br>`second handle` = `"50 bytes, the body sent"` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `8`<br>`first handle` = `"50 bytes, the body sent"`<br>`second handle` = `"50 bytes, the body sent"` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `8`<br>`first handle` = `"50 bytes, the body sent"`<br>`second handle` = `"50 bytes, the body sent"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `8`<br>`first handle` = `"50 bytes, the body sent"`<br>`second handle` = `"50 bytes, the body sent"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `8`<br>`first handle` = `"50 bytes, the body sent"`<br>`second handle` = `"50 bytes, the body sent"` |
| `nginx-fpm-large-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `8`<br>`first handle` = `"50 bytes, the body sent"`<br>`second handle` = `"50 bytes, the body sent"` |
| `nginx-fpm-large-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `8`<br>`first handle` = `"50 bytes, the body sent"`<br>`second handle` = `"50 bytes, the body sent"` |
| `nginx-fpm-large-body-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `8`<br>`first handle` = `"50 bytes, the body sent"`<br>`second handle` = `"50 bytes, the body sent"` |
| `nginx-fpm-large-body-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `8`<br>`first handle` = `"50 bytes, the body sent"`<br>`second handle` = `"50 bytes, the body sent"` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `8`<br>`first handle` = `"50 bytes, the body sent"`<br>`second handle` = `"50 bytes, the body sent"` |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `8`<br>`first handle` = `"50 bytes, the body sent"`<br>`second handle` = `"50 bytes, the body sent"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `8`<br>`first handle` = `"50 bytes, the body sent"`<br>`second handle` = `"50 bytes, the body sent"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `8`<br>`first handle` = `"50 bytes, the body sent"`<br>`second handle` = `"50 bytes, the body sent"` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `8`<br>`first handle` = `"50 bytes, the body sent"`<br>`second handle` = `"50 bytes, the body sent"` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `8`<br>`first handle` = `"50 bytes, the body sent"`<br>`second handle` = `"50 bytes, the body sent"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |

### Results for `two-handles-json-post-1mib`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `nginx-fpm-large-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `nginx-fpm-large-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `nginx-fpm-large-body-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `nginx-fpm-large-body-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |

### Results for `two-handles-json-post-6mib`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `nginx-fpm-8.5` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `nginx-fpm-8.6` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `nginx-fpm-large-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `nginx-fpm-large-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `nginx-fpm-large-body-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `nginx-fpm-large-body-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |

### Results for `two-handles-json-put-small`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `7`<br>`first handle` = `"49 bytes, the body sent"`<br>`second handle` = `"49 bytes, the body sent"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `7`<br>`first handle` = `"49 bytes, the body sent"`<br>`second handle` = `"49 bytes, the body sent"` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `7`<br>`first handle` = `"49 bytes, the body sent"`<br>`second handle` = `"49 bytes, the body sent"` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `7`<br>`first handle` = `"49 bytes, the body sent"`<br>`second handle` = `"49 bytes, the body sent"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `7`<br>`first handle` = `"49 bytes, the body sent"`<br>`second handle` = `"49 bytes, the body sent"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `7`<br>`first handle` = `"49 bytes, the body sent"`<br>`second handle` = `"49 bytes, the body sent"` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `7`<br>`first handle` = `"49 bytes, the body sent"`<br>`second handle` = `"49 bytes, the body sent"` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `7`<br>`first handle` = `"49 bytes, the body sent"`<br>`second handle` = `"49 bytes, the body sent"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `7`<br>`first handle` = `"49 bytes, the body sent"`<br>`second handle` = `"49 bytes, the body sent"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `7`<br>`first handle` = `"49 bytes, the body sent"`<br>`second handle` = `"49 bytes, the body sent"` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `7`<br>`first handle` = `"49 bytes, the body sent"`<br>`second handle` = `"49 bytes, the body sent"` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `7`<br>`first handle` = `"49 bytes, the body sent"`<br>`second handle` = `"49 bytes, the body sent"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `7`<br>`first handle` = `"49 bytes, the body sent"`<br>`second handle` = `"49 bytes, the body sent"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `7`<br>`first handle` = `"49 bytes, the body sent"`<br>`second handle` = `"49 bytes, the body sent"` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `7`<br>`first handle` = `"49 bytes, the body sent"`<br>`second handle` = `"49 bytes, the body sent"` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `7`<br>`first handle` = `"49 bytes, the body sent"`<br>`second handle` = `"49 bytes, the body sent"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `7`<br>`first handle` = `"49 bytes, the body sent"`<br>`second handle` = `"49 bytes, the body sent"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `7`<br>`first handle` = `"49 bytes, the body sent"`<br>`second handle` = `"49 bytes, the body sent"` |
| `nginx-fpm-large-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `7`<br>`first handle` = `"49 bytes, the body sent"`<br>`second handle` = `"49 bytes, the body sent"` |
| `nginx-fpm-large-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `7`<br>`first handle` = `"49 bytes, the body sent"`<br>`second handle` = `"49 bytes, the body sent"` |
| `nginx-fpm-large-body-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `7`<br>`first handle` = `"49 bytes, the body sent"`<br>`second handle` = `"49 bytes, the body sent"` |
| `nginx-fpm-large-body-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `7`<br>`first handle` = `"49 bytes, the body sent"`<br>`second handle` = `"49 bytes, the body sent"` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `7`<br>`first handle` = `"49 bytes, the body sent"`<br>`second handle` = `"49 bytes, the body sent"` |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `7`<br>`first handle` = `"49 bytes, the body sent"`<br>`second handle` = `"49 bytes, the body sent"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `7`<br>`first handle` = `"49 bytes, the body sent"`<br>`second handle` = `"49 bytes, the body sent"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `7`<br>`first handle` = `"49 bytes, the body sent"`<br>`second handle` = `"49 bytes, the body sent"` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `7`<br>`first handle` = `"49 bytes, the body sent"`<br>`second handle` = `"49 bytes, the body sent"` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `7`<br>`first handle` = `"49 bytes, the body sent"`<br>`second handle` = `"49 bytes, the body sent"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |

### Results for `two-handles-json-put-1mib`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `nginx-fpm-large-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `nginx-fpm-large-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `nginx-fpm-large-body-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `nginx-fpm-large-body-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |

### Results for `two-handles-json-put-6mib`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `nginx-fpm-8.5` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `nginx-fpm-8.6` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `nginx-fpm-large-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `nginx-fpm-large-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `nginx-fpm-large-body-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `nginx-fpm-large-body-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |

### Results for `two-handles-form-post-small`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `6`<br>`first handle` = `"40 bytes, the body sent"`<br>`second handle` = `"40 bytes, the body sent"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `6`<br>`first handle` = `"40 bytes, the body sent"`<br>`second handle` = `"40 bytes, the body sent"` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `6`<br>`first handle` = `"40 bytes, the body sent"`<br>`second handle` = `"40 bytes, the body sent"` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `6`<br>`first handle` = `"40 bytes, the body sent"`<br>`second handle` = `"40 bytes, the body sent"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `6`<br>`first handle` = `"40 bytes, the body sent"`<br>`second handle` = `"40 bytes, the body sent"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `6`<br>`first handle` = `"40 bytes, the body sent"`<br>`second handle` = `"40 bytes, the body sent"` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `6`<br>`first handle` = `"40 bytes, the body sent"`<br>`second handle` = `"40 bytes, the body sent"` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `6`<br>`first handle` = `"40 bytes, the body sent"`<br>`second handle` = `"40 bytes, the body sent"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `6`<br>`first handle` = `"40 bytes, the body sent"`<br>`second handle` = `"40 bytes, the body sent"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `6`<br>`first handle` = `"40 bytes, the body sent"`<br>`second handle` = `"40 bytes, the body sent"` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `6`<br>`first handle` = `"40 bytes, the body sent"`<br>`second handle` = `"40 bytes, the body sent"` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `6`<br>`first handle` = `"40 bytes, the body sent"`<br>`second handle` = `"40 bytes, the body sent"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `6`<br>`first handle` = `"40 bytes, the body sent"`<br>`second handle` = `"40 bytes, the body sent"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `6`<br>`first handle` = `"40 bytes, the body sent"`<br>`second handle` = `"40 bytes, the body sent"` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `6`<br>`first handle` = `"40 bytes, the body sent"`<br>`second handle` = `"40 bytes, the body sent"` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `6`<br>`first handle` = `"40 bytes, the body sent"`<br>`second handle` = `"40 bytes, the body sent"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `6`<br>`first handle` = `"40 bytes, the body sent"`<br>`second handle` = `"40 bytes, the body sent"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `6`<br>`first handle` = `"40 bytes, the body sent"`<br>`second handle` = `"40 bytes, the body sent"` |
| `nginx-fpm-large-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `6`<br>`first handle` = `"40 bytes, the body sent"`<br>`second handle` = `"40 bytes, the body sent"` |
| `nginx-fpm-large-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `6`<br>`first handle` = `"40 bytes, the body sent"`<br>`second handle` = `"40 bytes, the body sent"` |
| `nginx-fpm-large-body-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `6`<br>`first handle` = `"40 bytes, the body sent"`<br>`second handle` = `"40 bytes, the body sent"` |
| `nginx-fpm-large-body-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `6`<br>`first handle` = `"40 bytes, the body sent"`<br>`second handle` = `"40 bytes, the body sent"` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `6`<br>`first handle` = `"40 bytes, the body sent"`<br>`second handle` = `"40 bytes, the body sent"` |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `6`<br>`first handle` = `"40 bytes, the body sent"`<br>`second handle` = `"40 bytes, the body sent"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `6`<br>`first handle` = `"40 bytes, the body sent"`<br>`second handle` = `"40 bytes, the body sent"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `6`<br>`first handle` = `"40 bytes, the body sent"`<br>`second handle` = `"40 bytes, the body sent"` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `6`<br>`first handle` = `"40 bytes, the body sent"`<br>`second handle` = `"40 bytes, the body sent"` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `6`<br>`first handle` = `"40 bytes, the body sent"`<br>`second handle` = `"40 bytes, the body sent"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |

### Results for `two-handles-form-post-1mib`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `nginx-fpm-large-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `nginx-fpm-large-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `nginx-fpm-large-body-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `nginx-fpm-large-body-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |

### Results for `two-handles-form-post-6mib`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `nginx-fpm-8.5` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `nginx-fpm-8.6` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `nginx-fpm-large-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `nginx-fpm-large-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `nginx-fpm-large-body-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `nginx-fpm-large-body-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |

### Results for `two-handles-multipart-put-small`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `25`<br>`first handle` = `"169 bytes, the body sent"`<br>`second handle` = `"169 bytes, the body sent"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `25`<br>`first handle` = `"169 bytes, the body sent"`<br>`second handle` = `"169 bytes, the body sent"` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `25`<br>`first handle` = `"169 bytes, the body sent"`<br>`second handle` = `"169 bytes, the body sent"` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `25`<br>`first handle` = `"169 bytes, the body sent"`<br>`second handle` = `"169 bytes, the body sent"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `25`<br>`first handle` = `"169 bytes, the body sent"`<br>`second handle` = `"169 bytes, the body sent"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `25`<br>`first handle` = `"169 bytes, the body sent"`<br>`second handle` = `"169 bytes, the body sent"` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `25`<br>`first handle` = `"169 bytes, the body sent"`<br>`second handle` = `"169 bytes, the body sent"` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `25`<br>`first handle` = `"169 bytes, the body sent"`<br>`second handle` = `"169 bytes, the body sent"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `25`<br>`first handle` = `"169 bytes, the body sent"`<br>`second handle` = `"169 bytes, the body sent"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `25`<br>`first handle` = `"169 bytes, the body sent"`<br>`second handle` = `"169 bytes, the body sent"` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `25`<br>`first handle` = `"169 bytes, the body sent"`<br>`second handle` = `"169 bytes, the body sent"` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `25`<br>`first handle` = `"169 bytes, the body sent"`<br>`second handle` = `"169 bytes, the body sent"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `25`<br>`first handle` = `"169 bytes, the body sent"`<br>`second handle` = `"169 bytes, the body sent"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `25`<br>`first handle` = `"169 bytes, the body sent"`<br>`second handle` = `"169 bytes, the body sent"` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `25`<br>`first handle` = `"169 bytes, the body sent"`<br>`second handle` = `"169 bytes, the body sent"` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `25`<br>`first handle` = `"169 bytes, the body sent"`<br>`second handle` = `"169 bytes, the body sent"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `25`<br>`first handle` = `"169 bytes, the body sent"`<br>`second handle` = `"169 bytes, the body sent"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `25`<br>`first handle` = `"169 bytes, the body sent"`<br>`second handle` = `"169 bytes, the body sent"` |
| `nginx-fpm-large-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `25`<br>`first handle` = `"169 bytes, the body sent"`<br>`second handle` = `"169 bytes, the body sent"` |
| `nginx-fpm-large-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `25`<br>`first handle` = `"169 bytes, the body sent"`<br>`second handle` = `"169 bytes, the body sent"` |
| `nginx-fpm-large-body-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `25`<br>`first handle` = `"169 bytes, the body sent"`<br>`second handle` = `"169 bytes, the body sent"` |
| `nginx-fpm-large-body-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `25`<br>`first handle` = `"169 bytes, the body sent"`<br>`second handle` = `"169 bytes, the body sent"` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `25`<br>`first handle` = `"169 bytes, the body sent"`<br>`second handle` = `"169 bytes, the body sent"` |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `25`<br>`first handle` = `"169 bytes, the body sent"`<br>`second handle` = `"169 bytes, the body sent"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `25`<br>`first handle` = `"169 bytes, the body sent"`<br>`second handle` = `"169 bytes, the body sent"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `25`<br>`first handle` = `"169 bytes, the body sent"`<br>`second handle` = `"169 bytes, the body sent"` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `25`<br>`first handle` = `"169 bytes, the body sent"`<br>`second handle` = `"169 bytes, the body sent"` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `25`<br>`first handle` = `"169 bytes, the body sent"`<br>`second handle` = `"169 bytes, the body sent"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |

### Results for `two-handles-multipart-put-1mib`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `nginx-fpm-large-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `nginx-fpm-large-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `nginx-fpm-large-body-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `nginx-fpm-large-body-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |

### Results for `two-handles-multipart-put-6mib`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `nginx-fpm-8.5` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `nginx-fpm-8.6` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `nginx-fpm-large-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `nginx-fpm-large-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `nginx-fpm-large-body-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `nginx-fpm-large-body-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |

### Results for `two-handles-multipart-post-small`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `0`<br>`first handle` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `0`<br>`first handle` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `25`<br>`first handle` = `"170 bytes, the body sent"`<br>`second handle` = `"170 bytes, the body sent"` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `25`<br>`first handle` = `"170 bytes, the body sent"`<br>`second handle` = `"170 bytes, the body sent"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `0`<br>`first handle` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `0`<br>`first handle` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `25`<br>`first handle` = `"170 bytes, the body sent"`<br>`second handle` = `"170 bytes, the body sent"` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `25`<br>`first handle` = `"170 bytes, the body sent"`<br>`second handle` = `"170 bytes, the body sent"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `0`<br>`first handle` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `0`<br>`first handle` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `25`<br>`first handle` = `"170 bytes, the body sent"`<br>`second handle` = `"170 bytes, the body sent"` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `25`<br>`first handle` = `"170 bytes, the body sent"`<br>`second handle` = `"170 bytes, the body sent"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `0`<br>`first handle` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `0`<br>`first handle` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `25`<br>`first handle` = `"170 bytes, the body sent"`<br>`second handle` = `"170 bytes, the body sent"` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `25`<br>`first handle` = `"170 bytes, the body sent"`<br>`second handle` = `"170 bytes, the body sent"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `0`<br>`first handle` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `0`<br>`first handle` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `nginx-fpm-large-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `0`<br>`first handle` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `nginx-fpm-large-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `0`<br>`first handle` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `nginx-fpm-large-body-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `25`<br>`first handle` = `"170 bytes, the body sent"`<br>`second handle` = `"170 bytes, the body sent"` |
| `nginx-fpm-large-body-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `25`<br>`first handle` = `"170 bytes, the body sent"`<br>`second handle` = `"170 bytes, the body sent"` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `25`<br>`first handle` = `"170 bytes, the body sent"`<br>`second handle` = `"170 bytes, the body sent"` |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `25`<br>`first handle` = `"170 bytes, the body sent"`<br>`second handle` = `"170 bytes, the body sent"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `0`<br>`first handle` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `0`<br>`first handle` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `25`<br>`first handle` = `"170 bytes, the body sent"`<br>`second handle` = `"170 bytes, the body sent"` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `25`<br>`first handle` = `"170 bytes, the body sent"`<br>`second handle` = `"170 bytes, the body sent"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |

### Results for `two-handles-multipart-post-1mib`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `0`<br>`first handle` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `0`<br>`first handle` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `0`<br>`first handle` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `0`<br>`first handle` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `0`<br>`first handle` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `0`<br>`first handle` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `0`<br>`first handle` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `0`<br>`first handle` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `0`<br>`first handle` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `0`<br>`first handle` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `nginx-fpm-large-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `0`<br>`first handle` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `nginx-fpm-large-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `0`<br>`first handle` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `nginx-fpm-large-body-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `nginx-fpm-large-body-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `0`<br>`first handle` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `0`<br>`first handle` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `128`<br>`first handle` = `"1048576 bytes, the body sent"`<br>`second handle` = `"1048576 bytes, the body sent"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |

### Results for `two-handles-multipart-post-6mib`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `0`<br>`first handle` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `0`<br>`first handle` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `0`<br>`first handle` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `0`<br>`first handle` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `0`<br>`first handle` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `0`<br>`first handle` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `0`<br>`first handle` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `0`<br>`first handle` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `nginx-fpm-8.5` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `nginx-fpm-8.6` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `nginx-fpm-large-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `0`<br>`first handle` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `nginx-fpm-large-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `0`<br>`first handle` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `nginx-fpm-large-body-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `nginx-fpm-large-body-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `0`<br>`first handle` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `0`<br>`first handle` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `rounds that read a byte` = `768`<br>`first handle` = `"6291456 bytes, the body sent"`<br>`second handle` = `"6291456 bytes, the body sent"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |

### Results for `seek-json-post-small`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `21`<br>`read after fseek()` = `"22 bytes, the body sent from that byte on"`<br>`second handle` = `"43 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"22 bytes, the body sent from that byte on"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `21`<br>`read after fseek()` = `"22 bytes, the body sent from that byte on"`<br>`second handle` = `"43 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"22 bytes, the body sent from that byte on"` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `21`<br>`read after fseek()` = `"22 bytes, the body sent from that byte on"`<br>`second handle` = `"43 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"22 bytes, the body sent from that byte on"` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `21`<br>`read after fseek()` = `"22 bytes, the body sent from that byte on"`<br>`second handle` = `"43 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"22 bytes, the body sent from that byte on"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `21`<br>`read after fseek()` = `"22 bytes, the body sent from that byte on"`<br>`second handle` = `"43 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"22 bytes, the body sent from that byte on"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `21`<br>`read after fseek()` = `"22 bytes, the body sent from that byte on"`<br>`second handle` = `"43 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"22 bytes, the body sent from that byte on"` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `21`<br>`read after fseek()` = `"22 bytes, the body sent from that byte on"`<br>`second handle` = `"43 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"22 bytes, the body sent from that byte on"` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `21`<br>`read after fseek()` = `"22 bytes, the body sent from that byte on"`<br>`second handle` = `"43 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"22 bytes, the body sent from that byte on"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `21`<br>`read after fseek()` = `"22 bytes, the body sent from that byte on"`<br>`second handle` = `"43 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"22 bytes, the body sent from that byte on"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `21`<br>`read after fseek()` = `"22 bytes, the body sent from that byte on"`<br>`second handle` = `"43 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"22 bytes, the body sent from that byte on"` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `21`<br>`read after fseek()` = `"22 bytes, the body sent from that byte on"`<br>`second handle` = `"43 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"22 bytes, the body sent from that byte on"` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `21`<br>`read after fseek()` = `"22 bytes, the body sent from that byte on"`<br>`second handle` = `"43 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"22 bytes, the body sent from that byte on"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `21`<br>`read after fseek()` = `"22 bytes, the body sent from that byte on"`<br>`second handle` = `"43 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"22 bytes, the body sent from that byte on"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `21`<br>`read after fseek()` = `"22 bytes, the body sent from that byte on"`<br>`second handle` = `"43 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"22 bytes, the body sent from that byte on"` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `21`<br>`read after fseek()` = `"22 bytes, the body sent from that byte on"`<br>`second handle` = `"43 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"22 bytes, the body sent from that byte on"` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `21`<br>`read after fseek()` = `"22 bytes, the body sent from that byte on"`<br>`second handle` = `"43 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"22 bytes, the body sent from that byte on"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `21`<br>`read after fseek()` = `"22 bytes, the body sent from that byte on"`<br>`second handle` = `"43 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"22 bytes, the body sent from that byte on"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `21`<br>`read after fseek()` = `"22 bytes, the body sent from that byte on"`<br>`second handle` = `"43 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"22 bytes, the body sent from that byte on"` |
| `nginx-fpm-large-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `21`<br>`read after fseek()` = `"22 bytes, the body sent from that byte on"`<br>`second handle` = `"43 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"22 bytes, the body sent from that byte on"` |
| `nginx-fpm-large-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `21`<br>`read after fseek()` = `"22 bytes, the body sent from that byte on"`<br>`second handle` = `"43 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"22 bytes, the body sent from that byte on"` |
| `nginx-fpm-large-body-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `21`<br>`read after fseek()` = `"22 bytes, the body sent from that byte on"`<br>`second handle` = `"43 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"22 bytes, the body sent from that byte on"` |
| `nginx-fpm-large-body-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `21`<br>`read after fseek()` = `"22 bytes, the body sent from that byte on"`<br>`second handle` = `"43 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"22 bytes, the body sent from that byte on"` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `21`<br>`read after fseek()` = `"22 bytes, the body sent from that byte on"`<br>`second handle` = `"43 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"22 bytes, the body sent from that byte on"` |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `21`<br>`read after fseek()` = `"22 bytes, the body sent from that byte on"`<br>`second handle` = `"43 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"22 bytes, the body sent from that byte on"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `21`<br>`read after fseek()` = `"22 bytes, the body sent from that byte on"`<br>`second handle` = `"43 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"22 bytes, the body sent from that byte on"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `21`<br>`read after fseek()` = `"22 bytes, the body sent from that byte on"`<br>`second handle` = `"43 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"22 bytes, the body sent from that byte on"` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `21`<br>`read after fseek()` = `"22 bytes, the body sent from that byte on"`<br>`second handle` = `"43 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"22 bytes, the body sent from that byte on"` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `21`<br>`read after fseek()` = `"22 bytes, the body sent from that byte on"`<br>`second handle` = `"43 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"22 bytes, the body sent from that byte on"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |

### Results for `seek-json-post-1mib`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"524288 bytes, the body sent from that byte on"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"524288 bytes, the body sent from that byte on"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"524288 bytes, the body sent from that byte on"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"524288 bytes, the body sent from that byte on"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"524288 bytes, the body sent from that byte on"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"524288 bytes, the body sent from that byte on"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"524288 bytes, the body sent from that byte on"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"524288 bytes, the body sent from that byte on"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"524288 bytes, the body sent from that byte on"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"524288 bytes, the body sent from that byte on"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `nginx-fpm-large-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"524288 bytes, the body sent from that byte on"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `nginx-fpm-large-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"524288 bytes, the body sent from that byte on"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `nginx-fpm-large-body-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `nginx-fpm-large-body-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"524288 bytes, the body sent from that byte on"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"524288 bytes, the body sent from that byte on"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |

### Results for `seek-json-post-6mib`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"3145728 bytes, the body sent from that byte on"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"3145728 bytes, the body sent from that byte on"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"3145728 bytes, the body sent from that byte on"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"3145728 bytes, the body sent from that byte on"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"3145728 bytes, the body sent from that byte on"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"3145728 bytes, the body sent from that byte on"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"3145728 bytes, the body sent from that byte on"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"3145728 bytes, the body sent from that byte on"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `nginx-fpm-8.5` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `nginx-fpm-8.6` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `nginx-fpm-large-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"3145728 bytes, the body sent from that byte on"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `nginx-fpm-large-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"3145728 bytes, the body sent from that byte on"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `nginx-fpm-large-body-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `nginx-fpm-large-body-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"3145728 bytes, the body sent from that byte on"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"3145728 bytes, the body sent from that byte on"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |

### Results for `seek-json-put-small`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `21`<br>`read after fseek()` = `"21 bytes, the body sent from that byte on"`<br>`second handle` = `"42 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"21 bytes, the body sent from that byte on"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `21`<br>`read after fseek()` = `"21 bytes, the body sent from that byte on"`<br>`second handle` = `"42 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"21 bytes, the body sent from that byte on"` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `21`<br>`read after fseek()` = `"21 bytes, the body sent from that byte on"`<br>`second handle` = `"42 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"21 bytes, the body sent from that byte on"` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `21`<br>`read after fseek()` = `"21 bytes, the body sent from that byte on"`<br>`second handle` = `"42 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"21 bytes, the body sent from that byte on"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `21`<br>`read after fseek()` = `"21 bytes, the body sent from that byte on"`<br>`second handle` = `"42 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"21 bytes, the body sent from that byte on"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `21`<br>`read after fseek()` = `"21 bytes, the body sent from that byte on"`<br>`second handle` = `"42 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"21 bytes, the body sent from that byte on"` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `21`<br>`read after fseek()` = `"21 bytes, the body sent from that byte on"`<br>`second handle` = `"42 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"21 bytes, the body sent from that byte on"` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `21`<br>`read after fseek()` = `"21 bytes, the body sent from that byte on"`<br>`second handle` = `"42 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"21 bytes, the body sent from that byte on"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `21`<br>`read after fseek()` = `"21 bytes, the body sent from that byte on"`<br>`second handle` = `"42 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"21 bytes, the body sent from that byte on"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `21`<br>`read after fseek()` = `"21 bytes, the body sent from that byte on"`<br>`second handle` = `"42 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"21 bytes, the body sent from that byte on"` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `21`<br>`read after fseek()` = `"21 bytes, the body sent from that byte on"`<br>`second handle` = `"42 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"21 bytes, the body sent from that byte on"` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `21`<br>`read after fseek()` = `"21 bytes, the body sent from that byte on"`<br>`second handle` = `"42 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"21 bytes, the body sent from that byte on"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `21`<br>`read after fseek()` = `"21 bytes, the body sent from that byte on"`<br>`second handle` = `"42 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"21 bytes, the body sent from that byte on"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `21`<br>`read after fseek()` = `"21 bytes, the body sent from that byte on"`<br>`second handle` = `"42 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"21 bytes, the body sent from that byte on"` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `21`<br>`read after fseek()` = `"21 bytes, the body sent from that byte on"`<br>`second handle` = `"42 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"21 bytes, the body sent from that byte on"` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `21`<br>`read after fseek()` = `"21 bytes, the body sent from that byte on"`<br>`second handle` = `"42 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"21 bytes, the body sent from that byte on"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `21`<br>`read after fseek()` = `"21 bytes, the body sent from that byte on"`<br>`second handle` = `"42 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"21 bytes, the body sent from that byte on"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `21`<br>`read after fseek()` = `"21 bytes, the body sent from that byte on"`<br>`second handle` = `"42 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"21 bytes, the body sent from that byte on"` |
| `nginx-fpm-large-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `21`<br>`read after fseek()` = `"21 bytes, the body sent from that byte on"`<br>`second handle` = `"42 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"21 bytes, the body sent from that byte on"` |
| `nginx-fpm-large-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `21`<br>`read after fseek()` = `"21 bytes, the body sent from that byte on"`<br>`second handle` = `"42 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"21 bytes, the body sent from that byte on"` |
| `nginx-fpm-large-body-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `21`<br>`read after fseek()` = `"21 bytes, the body sent from that byte on"`<br>`second handle` = `"42 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"21 bytes, the body sent from that byte on"` |
| `nginx-fpm-large-body-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `21`<br>`read after fseek()` = `"21 bytes, the body sent from that byte on"`<br>`second handle` = `"42 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"21 bytes, the body sent from that byte on"` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `21`<br>`read after fseek()` = `"21 bytes, the body sent from that byte on"`<br>`second handle` = `"42 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"21 bytes, the body sent from that byte on"` |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `21`<br>`read after fseek()` = `"21 bytes, the body sent from that byte on"`<br>`second handle` = `"42 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"21 bytes, the body sent from that byte on"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `21`<br>`read after fseek()` = `"21 bytes, the body sent from that byte on"`<br>`second handle` = `"42 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"21 bytes, the body sent from that byte on"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `21`<br>`read after fseek()` = `"21 bytes, the body sent from that byte on"`<br>`second handle` = `"42 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"21 bytes, the body sent from that byte on"` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `21`<br>`read after fseek()` = `"21 bytes, the body sent from that byte on"`<br>`second handle` = `"42 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"21 bytes, the body sent from that byte on"` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `21`<br>`read after fseek()` = `"21 bytes, the body sent from that byte on"`<br>`second handle` = `"42 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"21 bytes, the body sent from that byte on"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |

### Results for `seek-json-put-1mib`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `nginx-fpm-large-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `nginx-fpm-large-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `nginx-fpm-large-body-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `nginx-fpm-large-body-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |

### Results for `seek-json-put-6mib`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `nginx-fpm-8.5` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `nginx-fpm-8.6` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `nginx-fpm-large-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `nginx-fpm-large-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `nginx-fpm-large-body-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `nginx-fpm-large-body-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |

### Results for `seek-form-post-small`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `16`<br>`read after fseek()` = `"17 bytes, the body sent from that byte on"`<br>`second handle` = `"33 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"17 bytes, the body sent from that byte on"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `16`<br>`read after fseek()` = `"17 bytes, the body sent from that byte on"`<br>`second handle` = `"33 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"17 bytes, the body sent from that byte on"` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `16`<br>`read after fseek()` = `"17 bytes, the body sent from that byte on"`<br>`second handle` = `"33 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"17 bytes, the body sent from that byte on"` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `16`<br>`read after fseek()` = `"17 bytes, the body sent from that byte on"`<br>`second handle` = `"33 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"17 bytes, the body sent from that byte on"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `16`<br>`read after fseek()` = `"17 bytes, the body sent from that byte on"`<br>`second handle` = `"33 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"17 bytes, the body sent from that byte on"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `16`<br>`read after fseek()` = `"17 bytes, the body sent from that byte on"`<br>`second handle` = `"33 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"17 bytes, the body sent from that byte on"` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `16`<br>`read after fseek()` = `"17 bytes, the body sent from that byte on"`<br>`second handle` = `"33 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"17 bytes, the body sent from that byte on"` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `16`<br>`read after fseek()` = `"17 bytes, the body sent from that byte on"`<br>`second handle` = `"33 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"17 bytes, the body sent from that byte on"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `16`<br>`read after fseek()` = `"17 bytes, the body sent from that byte on"`<br>`second handle` = `"33 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"17 bytes, the body sent from that byte on"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `16`<br>`read after fseek()` = `"17 bytes, the body sent from that byte on"`<br>`second handle` = `"33 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"17 bytes, the body sent from that byte on"` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `16`<br>`read after fseek()` = `"17 bytes, the body sent from that byte on"`<br>`second handle` = `"33 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"17 bytes, the body sent from that byte on"` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `16`<br>`read after fseek()` = `"17 bytes, the body sent from that byte on"`<br>`second handle` = `"33 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"17 bytes, the body sent from that byte on"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `16`<br>`read after fseek()` = `"17 bytes, the body sent from that byte on"`<br>`second handle` = `"33 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"17 bytes, the body sent from that byte on"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `16`<br>`read after fseek()` = `"17 bytes, the body sent from that byte on"`<br>`second handle` = `"33 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"17 bytes, the body sent from that byte on"` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `16`<br>`read after fseek()` = `"17 bytes, the body sent from that byte on"`<br>`second handle` = `"33 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"17 bytes, the body sent from that byte on"` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `16`<br>`read after fseek()` = `"17 bytes, the body sent from that byte on"`<br>`second handle` = `"33 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"17 bytes, the body sent from that byte on"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `16`<br>`read after fseek()` = `"17 bytes, the body sent from that byte on"`<br>`second handle` = `"33 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"17 bytes, the body sent from that byte on"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `16`<br>`read after fseek()` = `"17 bytes, the body sent from that byte on"`<br>`second handle` = `"33 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"17 bytes, the body sent from that byte on"` |
| `nginx-fpm-large-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `16`<br>`read after fseek()` = `"17 bytes, the body sent from that byte on"`<br>`second handle` = `"33 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"17 bytes, the body sent from that byte on"` |
| `nginx-fpm-large-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `16`<br>`read after fseek()` = `"17 bytes, the body sent from that byte on"`<br>`second handle` = `"33 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"17 bytes, the body sent from that byte on"` |
| `nginx-fpm-large-body-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `16`<br>`read after fseek()` = `"17 bytes, the body sent from that byte on"`<br>`second handle` = `"33 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"17 bytes, the body sent from that byte on"` |
| `nginx-fpm-large-body-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `16`<br>`read after fseek()` = `"17 bytes, the body sent from that byte on"`<br>`second handle` = `"33 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"17 bytes, the body sent from that byte on"` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `16`<br>`read after fseek()` = `"17 bytes, the body sent from that byte on"`<br>`second handle` = `"33 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"17 bytes, the body sent from that byte on"` |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `16`<br>`read after fseek()` = `"17 bytes, the body sent from that byte on"`<br>`second handle` = `"33 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"17 bytes, the body sent from that byte on"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `16`<br>`read after fseek()` = `"17 bytes, the body sent from that byte on"`<br>`second handle` = `"33 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"17 bytes, the body sent from that byte on"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `16`<br>`read after fseek()` = `"17 bytes, the body sent from that byte on"`<br>`second handle` = `"33 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"17 bytes, the body sent from that byte on"` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `16`<br>`read after fseek()` = `"17 bytes, the body sent from that byte on"`<br>`second handle` = `"33 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"17 bytes, the body sent from that byte on"` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `16`<br>`read after fseek()` = `"17 bytes, the body sent from that byte on"`<br>`second handle` = `"33 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"17 bytes, the body sent from that byte on"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |

### Results for `seek-form-post-1mib`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"524288 bytes, the body sent from that byte on"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"524288 bytes, the body sent from that byte on"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"524288 bytes, the body sent from that byte on"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"524288 bytes, the body sent from that byte on"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"524288 bytes, the body sent from that byte on"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"524288 bytes, the body sent from that byte on"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"524288 bytes, the body sent from that byte on"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"524288 bytes, the body sent from that byte on"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"524288 bytes, the body sent from that byte on"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"524288 bytes, the body sent from that byte on"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `nginx-fpm-large-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"524288 bytes, the body sent from that byte on"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `nginx-fpm-large-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"524288 bytes, the body sent from that byte on"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `nginx-fpm-large-body-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `nginx-fpm-large-body-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"524288 bytes, the body sent from that byte on"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"524288 bytes, the body sent from that byte on"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |

### Results for `seek-form-post-6mib`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"3145728 bytes, the body sent from that byte on"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"3145728 bytes, the body sent from that byte on"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"3145728 bytes, the body sent from that byte on"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"3145728 bytes, the body sent from that byte on"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"3145728 bytes, the body sent from that byte on"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"3145728 bytes, the body sent from that byte on"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"3145728 bytes, the body sent from that byte on"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"3145728 bytes, the body sent from that byte on"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `nginx-fpm-8.5` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `nginx-fpm-8.6` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `nginx-fpm-large-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"3145728 bytes, the body sent from that byte on"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `nginx-fpm-large-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"3145728 bytes, the body sent from that byte on"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `nginx-fpm-large-body-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `nginx-fpm-large-body-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"3145728 bytes, the body sent from that byte on"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"3145728 bytes, the body sent from that byte on"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |

### Results for `seek-multipart-put-small`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `81`<br>`read after fseek()` = `"81 bytes, the body sent from that byte on"`<br>`second handle` = `"162 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"81 bytes, the body sent from that byte on"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `81`<br>`read after fseek()` = `"81 bytes, the body sent from that byte on"`<br>`second handle` = `"162 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"81 bytes, the body sent from that byte on"` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `81`<br>`read after fseek()` = `"81 bytes, the body sent from that byte on"`<br>`second handle` = `"162 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"81 bytes, the body sent from that byte on"` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `81`<br>`read after fseek()` = `"81 bytes, the body sent from that byte on"`<br>`second handle` = `"162 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"81 bytes, the body sent from that byte on"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `81`<br>`read after fseek()` = `"81 bytes, the body sent from that byte on"`<br>`second handle` = `"162 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"81 bytes, the body sent from that byte on"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `81`<br>`read after fseek()` = `"81 bytes, the body sent from that byte on"`<br>`second handle` = `"162 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"81 bytes, the body sent from that byte on"` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `81`<br>`read after fseek()` = `"81 bytes, the body sent from that byte on"`<br>`second handle` = `"162 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"81 bytes, the body sent from that byte on"` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `81`<br>`read after fseek()` = `"81 bytes, the body sent from that byte on"`<br>`second handle` = `"162 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"81 bytes, the body sent from that byte on"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `81`<br>`read after fseek()` = `"81 bytes, the body sent from that byte on"`<br>`second handle` = `"162 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"81 bytes, the body sent from that byte on"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `81`<br>`read after fseek()` = `"81 bytes, the body sent from that byte on"`<br>`second handle` = `"162 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"81 bytes, the body sent from that byte on"` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `81`<br>`read after fseek()` = `"81 bytes, the body sent from that byte on"`<br>`second handle` = `"162 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"81 bytes, the body sent from that byte on"` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `81`<br>`read after fseek()` = `"81 bytes, the body sent from that byte on"`<br>`second handle` = `"162 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"81 bytes, the body sent from that byte on"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `81`<br>`read after fseek()` = `"81 bytes, the body sent from that byte on"`<br>`second handle` = `"162 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"81 bytes, the body sent from that byte on"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `81`<br>`read after fseek()` = `"81 bytes, the body sent from that byte on"`<br>`second handle` = `"162 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"81 bytes, the body sent from that byte on"` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `81`<br>`read after fseek()` = `"81 bytes, the body sent from that byte on"`<br>`second handle` = `"162 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"81 bytes, the body sent from that byte on"` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `81`<br>`read after fseek()` = `"81 bytes, the body sent from that byte on"`<br>`second handle` = `"162 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"81 bytes, the body sent from that byte on"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `81`<br>`read after fseek()` = `"81 bytes, the body sent from that byte on"`<br>`second handle` = `"162 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"81 bytes, the body sent from that byte on"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `81`<br>`read after fseek()` = `"81 bytes, the body sent from that byte on"`<br>`second handle` = `"162 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"81 bytes, the body sent from that byte on"` |
| `nginx-fpm-large-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `81`<br>`read after fseek()` = `"81 bytes, the body sent from that byte on"`<br>`second handle` = `"162 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"81 bytes, the body sent from that byte on"` |
| `nginx-fpm-large-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `81`<br>`read after fseek()` = `"81 bytes, the body sent from that byte on"`<br>`second handle` = `"162 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"81 bytes, the body sent from that byte on"` |
| `nginx-fpm-large-body-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `81`<br>`read after fseek()` = `"81 bytes, the body sent from that byte on"`<br>`second handle` = `"162 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"81 bytes, the body sent from that byte on"` |
| `nginx-fpm-large-body-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `81`<br>`read after fseek()` = `"81 bytes, the body sent from that byte on"`<br>`second handle` = `"162 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"81 bytes, the body sent from that byte on"` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `81`<br>`read after fseek()` = `"81 bytes, the body sent from that byte on"`<br>`second handle` = `"162 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"81 bytes, the body sent from that byte on"` |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `81`<br>`read after fseek()` = `"81 bytes, the body sent from that byte on"`<br>`second handle` = `"162 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"81 bytes, the body sent from that byte on"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `81`<br>`read after fseek()` = `"81 bytes, the body sent from that byte on"`<br>`second handle` = `"162 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"81 bytes, the body sent from that byte on"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `81`<br>`read after fseek()` = `"81 bytes, the body sent from that byte on"`<br>`second handle` = `"162 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"81 bytes, the body sent from that byte on"` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `81`<br>`read after fseek()` = `"81 bytes, the body sent from that byte on"`<br>`second handle` = `"162 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"81 bytes, the body sent from that byte on"` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `81`<br>`read after fseek()` = `"81 bytes, the body sent from that byte on"`<br>`second handle` = `"162 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"81 bytes, the body sent from that byte on"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |

### Results for `seek-multipart-put-1mib`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `nginx-fpm-large-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `nginx-fpm-large-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `nginx-fpm-large-body-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `nginx-fpm-large-body-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |

### Results for `seek-multipart-put-6mib`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `nginx-fpm-8.5` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `nginx-fpm-8.6` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `nginx-fpm-large-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `nginx-fpm-large-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `nginx-fpm-large-body-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `nginx-fpm-large-body-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |

### Results for `seek-multipart-post-small`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `81`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"0 bytes"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"0 bytes"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `81`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"0 bytes"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"0 bytes"` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `81`<br>`read after fseek()` = `"82 bytes, the body sent from that byte on"`<br>`second handle` = `"163 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"82 bytes, the body sent from that byte on"` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `81`<br>`read after fseek()` = `"82 bytes, the body sent from that byte on"`<br>`second handle` = `"163 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"82 bytes, the body sent from that byte on"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `81`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"0 bytes"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"0 bytes"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `81`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"0 bytes"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"0 bytes"` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `81`<br>`read after fseek()` = `"82 bytes, the body sent from that byte on"`<br>`second handle` = `"163 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"82 bytes, the body sent from that byte on"` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `81`<br>`read after fseek()` = `"82 bytes, the body sent from that byte on"`<br>`second handle` = `"163 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"82 bytes, the body sent from that byte on"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `81`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"0 bytes"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"0 bytes"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `81`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"0 bytes"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"0 bytes"` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `81`<br>`read after fseek()` = `"82 bytes, the body sent from that byte on"`<br>`second handle` = `"163 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"82 bytes, the body sent from that byte on"` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `81`<br>`read after fseek()` = `"82 bytes, the body sent from that byte on"`<br>`second handle` = `"163 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"82 bytes, the body sent from that byte on"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `81`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"0 bytes"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"0 bytes"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `81`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"0 bytes"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"0 bytes"` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `81`<br>`read after fseek()` = `"82 bytes, the body sent from that byte on"`<br>`second handle` = `"163 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"82 bytes, the body sent from that byte on"` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `81`<br>`read after fseek()` = `"82 bytes, the body sent from that byte on"`<br>`second handle` = `"163 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"82 bytes, the body sent from that byte on"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `81`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"0 bytes"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"0 bytes"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `81`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"0 bytes"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"0 bytes"` |
| `nginx-fpm-large-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `81`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"0 bytes"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"0 bytes"` |
| `nginx-fpm-large-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `81`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"0 bytes"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"0 bytes"` |
| `nginx-fpm-large-body-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `81`<br>`read after fseek()` = `"82 bytes, the body sent from that byte on"`<br>`second handle` = `"163 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"82 bytes, the body sent from that byte on"` |
| `nginx-fpm-large-body-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `81`<br>`read after fseek()` = `"82 bytes, the body sent from that byte on"`<br>`second handle` = `"163 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"82 bytes, the body sent from that byte on"` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `81`<br>`read after fseek()` = `"82 bytes, the body sent from that byte on"`<br>`second handle` = `"163 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"82 bytes, the body sent from that byte on"` |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `81`<br>`read after fseek()` = `"82 bytes, the body sent from that byte on"`<br>`second handle` = `"163 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"82 bytes, the body sent from that byte on"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `81`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"0 bytes"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"0 bytes"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `81`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"0 bytes"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"0 bytes"` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `81`<br>`read after fseek()` = `"82 bytes, the body sent from that byte on"`<br>`second handle` = `"163 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"82 bytes, the body sent from that byte on"` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `81`<br>`read after fseek()` = `"82 bytes, the body sent from that byte on"`<br>`second handle` = `"163 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"82 bytes, the body sent from that byte on"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |

### Results for `seek-multipart-post-1mib`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"0 bytes"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"0 bytes"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"0 bytes"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"0 bytes"` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"0 bytes"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"0 bytes"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"0 bytes"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"0 bytes"` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"0 bytes"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"0 bytes"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"0 bytes"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"0 bytes"` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"0 bytes"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"0 bytes"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"0 bytes"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"0 bytes"` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"0 bytes"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"0 bytes"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"0 bytes"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"0 bytes"` |
| `nginx-fpm-large-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"0 bytes"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"0 bytes"` |
| `nginx-fpm-large-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"0 bytes"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"0 bytes"` |
| `nginx-fpm-large-body-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `nginx-fpm-large-body-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"0 bytes"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"0 bytes"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"0 bytes"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"0 bytes"` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `524288`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"1048576 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"524288 bytes, the body sent from that byte on"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |

### Results for `seek-multipart-post-6mib`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"0 bytes"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"0 bytes"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"0 bytes"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"0 bytes"` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"0 bytes"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"0 bytes"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"0 bytes"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"0 bytes"` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"0 bytes"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"0 bytes"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"0 bytes"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"0 bytes"` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"0 bytes"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"0 bytes"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"0 bytes"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"0 bytes"` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `nginx-fpm-8.5` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `nginx-fpm-8.6` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `nginx-fpm-large-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"0 bytes"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"0 bytes"` |
| `nginx-fpm-large-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"0 bytes"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"0 bytes"` |
| `nginx-fpm-large-body-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `nginx-fpm-large-body-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 413 Request Entity Too Large` | no |  |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"0 bytes"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"0 bytes"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"0 bytes"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"0 bytes"` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `fseek()` = `0`<br>`ftell() after fseek()` = `3145728`<br>`read after fseek()` = `"0 bytes"`<br>`second handle` = `"6291456 bytes, the body sent"`<br>`fseek() on the second handle` = `0`<br>`read after fseek() on the second handle` = `"3145728 bytes, the body sent from that byte on"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |

### Results for `no-body`

| Service | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- |
| `apache-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"0 bytes"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `apache-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"0 bytes"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `apache-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"0 bytes"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `apache-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"0 bytes"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `apache-mod-php-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"0 bytes"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `apache-mod-php-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"0 bytes"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `apache-mod-php-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"0 bytes"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `apache-mod-php-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"0 bytes"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `frankenphp-classic-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"0 bytes"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `frankenphp-classic-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"0 bytes"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `frankenphp-classic-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"0 bytes"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `frankenphp-classic-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"0 bytes"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `frankenphp-worker-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"0 bytes"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `frankenphp-worker-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.5`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"0 bytes"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `frankenphp-worker-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"0 bytes"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `frankenphp-worker-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.5`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"0 bytes"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `nginx-fpm-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"0 bytes"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `nginx-fpm-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"0 bytes"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `nginx-fpm-large-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"0 bytes"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `nginx-fpm-large-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"0 bytes"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `nginx-fpm-large-body-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"0 bytes"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `nginx-fpm-large-body-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"0 bytes"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `nginx-fpm-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"0 bytes"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `nginx-fpm-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"0 bytes"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `php-builtin-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"0 bytes"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `php-builtin-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"0 bytes"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `php-builtin-raw-body-8.5` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"0 bytes"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `php-builtin-raw-body-8.6` | `HTTP/1.1 200 OK` | yes | `memory_get_usage() at the start, in MiB` = `0.4`<br>`temporary files at the start` = `[]`<br>`stream_get_meta_data() before a read` = `{"timed_out":false,"blocked":true,"eof":false,"wrapper_type":"PHP","stream_type":"Input","mode":"rb","unread_bytes":0,"seekable":true,"uri":"php://input"}`<br>`first read` = `"0 bytes"`<br>`temporary files after the first read` = `[]`<br>`rewind()` = `true`<br>`read after rewind()` = `"0 bytes"`<br>`second handle` = `"0 bytes"` |
| `roadrunner-8.5` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |
| `roadrunner-8.6` | `HTTP/1.1 200 OK` | yes | `php://input` = `"not read"` |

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
| `frankenphp-worker-8.5` | 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20, 21, 22, 23, 24, 25, 26, 27, 28, 29, 30, 31, 32, 33, 34, 35, 36, 37, 38, 39, 40, 41, 42, 43, 44, 45, 46, 47 | nothing |
| `frankenphp-worker-8.6` | 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20, 21, 22, 23, 24, 25, 26, 27, 28, 29, 30, 31, 32, 33, 34, 35, 36, 37, 38, 39, 40, 41, 42, 43, 44, 45, 46, 47 | nothing |
| `frankenphp-worker-raw-body-8.5` | 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20, 21, 22, 23, 24, 25, 26, 27, 28, 29, 30, 31, 32, 33, 34, 35, 36, 37, 38, 39, 40, 41, 42, 43, 44, 45, 46, 47 | nothing |
| `frankenphp-worker-raw-body-8.6` | 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20, 21, 22, 23, 24, 25, 26, 27, 28, 29, 30, 31, 32, 33, 34, 35, 36, 37, 38, 39, 40, 41, 42, 43, 44, 45, 46, 47 | nothing |
| `nginx-fpm-8.5` | no worker script | `getallheaders()['Content-Length']` = `""`<br>`getallheaders()['Content-Type']` = `""` |
| `nginx-fpm-8.6` | no worker script | `getallheaders()['Content-Length']` = `""`<br>`getallheaders()['Content-Type']` = `""` |
| `nginx-fpm-large-body-8.5` | no worker script | `getallheaders()['Content-Length']` = `""`<br>`getallheaders()['Content-Type']` = `""` |
| `nginx-fpm-large-body-8.6` | no worker script | `getallheaders()['Content-Length']` = `""`<br>`getallheaders()['Content-Type']` = `""` |
| `nginx-fpm-large-body-raw-body-8.5` | no worker script | `getallheaders()['Content-Length']` = `""`<br>`getallheaders()['Content-Type']` = `""` |
| `nginx-fpm-large-body-raw-body-8.6` | no worker script | `getallheaders()['Content-Length']` = `""`<br>`getallheaders()['Content-Type']` = `""` |
| `nginx-fpm-raw-body-8.5` | no worker script | `getallheaders()['Content-Length']` = `""`<br>`getallheaders()['Content-Type']` = `""` |
| `nginx-fpm-raw-body-8.6` | no worker script | `getallheaders()['Content-Length']` = `""`<br>`getallheaders()['Content-Type']` = `""` |
| `php-builtin-8.5` | no worker script | nothing |
| `php-builtin-8.6` | no worker script | nothing |
| `php-builtin-raw-body-8.5` | no worker script | nothing |
| `php-builtin-raw-body-8.6` | no worker script | nothing |
| `roadrunner-8.5` | 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20, 21, 22, 23, 24, 25, 26, 27, 28, 29, 30, 31, 32, 33, 34, 35, 36, 37, 38, 39, 40, 41, 42, 43, 44, 45, 46, 47 | nothing |
| `roadrunner-8.6` | 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20, 21, 22, 23, 24, 25, 26, 27, 28, 29, 30, 31, 32, 33, 34, 35, 36, 37, 38, 39, 40, 41, 42, 43, 44, 45, 46, 47 | nothing |

<!-- /results -->

## What the results show

PHP 8.5 and PHP 8.6 gave the same results on every target, apart from one memory figure given at the end. The
six servers gave the same results as each other wherever the request reached PHP, apart from that same figure.
Results differed by the method, by the kind of body, by its size and by `enable_post_data_reading`.

**The handle.** `stream_get_meta_data()`, which the probe reports for each `reread` request and for `no-body`,
returned the same array wherever PHP ran. It has `seekable` as true, `stream_type` as `Input`, `mode` as `rb`,
`eof` as false and `unread_bytes` as 0.

**Reading again.** Every read gave the whole body sent. That is the first read, the read after `rewind()`, and
the read of a second handle opened once the first was at its end. `rewind()` returned true. This held on every
target where the probe read the stream, at all three sizes, for these requests.

- A JSON body with `POST` and with `PUT`.
- A URL-encoded body with `POST`.
- A multipart body with `PUT`.
- A multipart body with `POST` where `enable_post_data_reading` was off.

**A multipart `POST` at the defaults.** The stream was empty. Every read returned no bytes, at all three sizes
on every server.

**Two handles at once.** Each handle gave the whole body sent, for the same requests as above. A body of 1 MiB
took 128 rounds and a body of 6 MiB took 768, which is one round for every 8,192 bytes.

**`fseek()` before any read.** `fseek()` returned 0 and `ftell()` returned the byte asked for in every request.
That includes the empty stream of a multipart `POST` at the defaults. The read that followed depended on the
request.

- With a JSON or URL-encoded `POST` at the defaults, the read gave the body from that byte on, at all three
  sizes.
- With a body that had no padding, the read gave the body from that byte on, wherever the stream held the body.
- With a body of 1 MiB or 6 MiB sent with `PUT`, the read returned no bytes, at the defaults and with
  `enable_post_data_reading` off.
- With a body of 1 MiB or 6 MiB sent with `POST` where `enable_post_data_reading` was off, the read returned no
  bytes.

The body was not lost in the last two. The second handle then gave the whole body sent.

**`fseek()` after a read.** Once a handle had read the whole stream, `fseek()` to the middle byte returned 0 and
the read gave the body from that byte on. This held in every request where the stream held the body.

**nginx.** At nginx's default limit, the 15 requests with a body of 6 MiB got `413 Request Entity Too Large` on
its four targets, and PHP did not run. With `client_max_body_size 8m`, those requests gave the same results as
on the other servers.

**FrankenPHP in worker mode.** On each of its four targets, one worker handled the 47 requests in order. Every
read gave the body of the request in hand. `no-body` read no bytes after a body of 6 MiB. Apart from that one
memory figure, worker mode gave the same results as classic mode.

**Where the body was held.**

- As the script started, `memory_get_usage()` was 0.4 MiB wherever PHP ran, with the two exceptions that follow.
- For a URL-encoded or multipart `POST` at the defaults, it was 2.4 MiB with a body of 1 MiB and 12.4 MiB with a
  body of 6 MiB. That is 2 MiB and 12 MiB above the rest, or twice the length of the body.
- On PHP 8.6 in worker mode, `no-body` reported 0.5 MiB on both targets. It was the 47th request to each worker.
- For a JSON or URL-encoded `POST` of 1 MiB or 6 MiB at the defaults, one temporary file of exactly the body's
  length existed as the script started.
- For a body of 1 MiB or 6 MiB sent with `PUT`, or sent with `enable_post_data_reading` off, there was no
  temporary file as the script started. After the first read there was one, of exactly the body's length.
- No temporary file was listed for a body with no padding, or for a multipart `POST` at the defaults.