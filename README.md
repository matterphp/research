<picture>
  <source media="(prefers-color-scheme: dark)" srcset=".github/readme-header-dark.svg">
  <img alt="Matter" src=".github/readme-header-light.svg">
</picture>

# Matter research

Matter is a PHP framework. Its designs are recorded as RFCs in the `matterphp/spec` repository. Some of those
designs depend on facts about the outside world, such as what a web server hands to PHP when a client repeats a
header. This repository holds the tests that establish those facts, and their results.

It holds two kinds of test. A case records what a server and PHP do with a request. A benchmark records how
long PHP code takes and how much memory it uses. The two are kept apart, because a time is a fact about the
machine that measured it and not about a server.

## What a case is

A case asks one question, runs a test that answers it, and records the result. Each case is a directory under
`http/`:

```
http/receiving-headers/
  README.md       the question, why it matters, the method, the results, what the results show
  probe.php       runs inside the thing under test and reports what it sees
  test.php        runs the test and writes the results
  results.json    everything the test collected, in full
```

A case observes and records. It holds no expected values and cannot fail, apart from the thing under test being
unreachable. Its results are committed, so a design document can cite one result at a fixed commit. Running a
case again replaces its results, and git keeps the history.

## Running a case

The host needs Docker with Compose, and PHP 8.5 or later. The `split-cookies` case also needs PHP's curl
extension, built against a libcurl that speaks HTTP/2. The `writing-in-pieces` case takes about fifteen minutes,
and while it runs each container PHP runs in holds a file of 200 MiB. Bringing the services up needs a Docker
that can give a network IPv6, for the targets of the `client-address` case.

```
docker compose up -d --build
php http/receiving-headers/test.php
```

The test prints its results, and rewrites the generated parts of the case's `README.md` and its `results.json`.
The written parts of the README are not regenerated. After a run, read "What the results show" against the new
tables.

A case's results name the command that produced them. Results from before the cases moved under `http/` name
it without `http/`.

## The cases

| Case | Question |
| --- | --- |
| [receiving-headers](http/receiving-headers/README.md) | How do request headers reach PHP on each server? |
| [repeated-host-and-length](http/repeated-host-and-length/README.md) | What does each server do when `Host` or `Content-Length` is repeated? |
| [request-methods](http/request-methods/README.md) | Which request methods reach PHP on each server, and what happens to the rest? |
| [parameter-names](http/parameter-names/README.md) | How do query and form field names that contain a dot, a space or a bracket arrive in PHP on each server? |
| [repeated-parameters](http/repeated-parameters/README.md) | What does each server hand PHP when a query or form parameter is sent more than once? |
| [form-body-methods](http/form-body-methods/README.md) | Which request methods have their form body parsed before PHP code runs on each server, and when can the body as sent still be read? |
| [request-parse-body](http/request-parse-body/README.md) | What does PHP's `request_parse_body()` return on each server, and what does it leave behind? |
| [array-names](http/array-names/README.md) | What does each server hand PHP for query and form parameter names that use brackets? |
| [parse-str](http/parse-str/README.md) | Does `parse_str()` give exactly what PHP puts in `$_GET` and `$_POST`? |
| [input-limits](http/input-limits/README.md) | What do each server and PHP do when a request passes one of PHP's input limits, and can PHP code tell that input was dropped? |
| [cookies](http/cookies/README.md) | Does the `Cookie` header reach PHP as the client sent it on each server, and what does `$_COOKIE` hold by comparison? |
| [multipart-parts](http/multipart-parts/README.md) | What do PHP and each server make of the parts of a multipart body, and what does `$_FILES` hold? |
| [split-cookies](http/split-cookies/README.md) | When a client sends its cookies over HTTP/2 as separate `cookie` fields, what does each server hand to PHP? |
| [rereading-input](http/rereading-input/README.md) | Can a script read `php://input` more than once on each server, by rewinding a handle, by opening a second handle or by seeking, and where does PHP hold the body while the script runs? |
| [leftover-uploads](http/leftover-uploads/README.md) | Does `request_parse_body()` leave uploaded files behind in PHP's temporary directory, and does anything remove them later? |
| [writing-in-pieces](http/writing-in-pieces/README.md) | When PHP writes a large response in pieces, how much memory does it use on each server, how is the response framed, and do the pieces reach the client as they are written? |
| [client-address](http/client-address/README.md) | What does each server hand PHP as the client's address and port, for a connection over IPv4, over IPv6 and over a Unix socket? |

## HTTP cases

Every case is about HTTP. The code the cases share is in `lib/http/` and `lib/shared.php`, and it is not part
of what a case is.

```
compose.yaml       the target services
servers/           each server's own configuration
http/              the cases
lib/shared.php     runs Docker and writes a README's tables, for the cases and the benchmarks
lib/http/
  harness.php      finds the running targets, sends the requests, writes the results
  client.php       sends a request from inside a target's container
  probe.php        reports everything PHP was handed for a request, as JSON
  check.php        checks the harness's own parsing
  pairs.php        compares two pairs of targets across every case
```

Every server's document root is the `http` directory, so a case's probe is at `/<case>/probe.php` on every
server.

### Targets

Each server in the table below runs once per PHP version. The image tags are in `compose.yaml`, each pinned to
an exact version.
The versions a result ran against are read from the running containers and recorded with the result.

| Service | Server | Configuration |
| --- | --- | --- |
| `php-builtin-*` | PHP's built-in server, `php -S` | none |
| `nginx-fpm-*` | nginx, with PHP-FPM in `nginx-fpm-*-php` | `servers/nginx-fpm/` |
| `apache-mod-php-*` | Apache with mod_php | none, the image's own |
| `apache-fpm-*` | Apache, with PHP-FPM in `apache-fpm-*-php` | `servers/apache-fpm/` |
| `frankenphp-classic-*` | FrankenPHP in classic mode | `servers/frankenphp-classic/` |
| `frankenphp-worker-*` | FrankenPHP in worker mode | `servers/frankenphp-worker/` |
| `roadrunner-*` | RoadRunner | `servers/roadrunner/` |

Every server in this table runs on its defaults, with the least configuration that makes it run PHP, and loads
no `php.ini`. The two worker servers run one worker each, so consecutive requests reach the same
PHP process.

RoadRunner does not fill PHP's superglobals. It hands each request to a worker as a payload of two strings, a
context and a body, and the context is a protobuf message. The worker in `servers/roadrunner/` reports the
context twice: as the bytes that arrived, base64 encoded, and as the fields those bytes decode to under
RoadRunner's own message definition. No request object is built from it. The worker needs two packages to do
this, pinned in `servers/roadrunner/composer.lock`. The worker sends a probe's output as the response body once
the probe returns. It also gives a probe a function that sends one part of a body while the probe runs.

Further targets change a server's configuration or its network, again once per PHP version. They run only in the
cases named here, and the README of such a case says so. The `raw-body` targets change one setting each. It is
given on the command line for the built-in server and for RoadRunner, and the other five servers load it from
`servers/php/raw-body.ini`. The `h2` targets change what their server needs to accept HTTP/2 on its cleartext
port. The `large-body` targets raise nginx's limit on the size of a request body. The `output-buffering` targets
set `output_buffering` to 4096, on the command line for the built-in server and from
`servers/php/output-buffering.ini` for the other five. The `flushpackets` targets set `flushpackets=on` on
Apache's connection to PHP-FPM, with `servers/apache-fpm/flushpackets.conf`.

The last ten rows of the table are the targets of the `client-address` case. They are on a second Docker
network, `ipv6`, which has IPv6. The network every other target is on has none. Each of the ten also listens on
IPv6 and on a Unix socket at `/run/research/http.sock`, where its server can and does not already. The
`unix-fpm` targets also have PHP-FPM listen on a Unix socket, with `servers/php/fpm-unix.conf`.

| Service | Server | Setting changed | Cases |
| --- | --- | --- | --- |
| `php-builtin-raw-body-*` | PHP's built-in server | `enable_post_data_reading` off | `parameter-names`, `repeated-parameters`, `form-body-methods`, `request-parse-body`, `input-limits`, `rereading-input`, `leftover-uploads` |
| `nginx-fpm-raw-body-*` | nginx with PHP-FPM | `enable_post_data_reading` off | `form-body-methods`, `request-parse-body`, `input-limits`, `rereading-input`, `leftover-uploads` |
| `apache-mod-php-raw-body-*` | Apache with mod_php | `enable_post_data_reading` off | `form-body-methods`, `request-parse-body`, `input-limits`, `rereading-input`, `leftover-uploads` |
| `apache-fpm-raw-body-*` | Apache with PHP-FPM | `enable_post_data_reading` off | `form-body-methods`, `request-parse-body`, `input-limits`, `rereading-input`, `leftover-uploads` |
| `frankenphp-classic-raw-body-*` | FrankenPHP in classic mode | `enable_post_data_reading` off | `form-body-methods`, `request-parse-body`, `input-limits`, `rereading-input`, `leftover-uploads` |
| `frankenphp-worker-raw-body-*` | FrankenPHP in worker mode | `enable_post_data_reading` off | `form-body-methods`, `request-parse-body`, `input-limits`, `rereading-input`, `leftover-uploads` |
| `roadrunner-raw-body-*` | RoadRunner | `http.raw_body` on | `parameter-names`, `repeated-parameters`, `form-body-methods`, `request-parse-body`, `input-limits`, `multipart-parts` |
| `nginx-fpm-h2-*` | nginx with PHP-FPM | `http2 on` | `split-cookies` |
| `apache-fpm-h2-*` | Apache with PHP-FPM | `mod_http2` loaded, `Protocols h2c http/1.1` | `split-cookies` |
| `apache-mod-php-h2-*` | Apache with mod_php | `mod_http2` enabled, `Protocols h2c http/1.1` | `split-cookies` |
| `apache-mod-php-h2-no-stack-limit-*` | Apache with mod_php | The same, and `zend.max_allowed_stack_size` -1 | `split-cookies` |
| `roadrunner-h2-*` | RoadRunner | `http.http2.h2c` on | `split-cookies` |
| `nginx-fpm-large-body-*` | nginx with PHP-FPM | `client_max_body_size 8m` | `rereading-input` |
| `nginx-fpm-large-body-raw-body-*` | nginx with PHP-FPM | `client_max_body_size 8m`, `enable_post_data_reading` off | `rereading-input` |
| `php-builtin-output-buffering-*` | PHP's built-in server | `output_buffering` 4096 | `writing-in-pieces` |
| `nginx-fpm-output-buffering-*` | nginx with PHP-FPM | `output_buffering` 4096 | `writing-in-pieces` |
| `apache-mod-php-output-buffering-*` | Apache with mod_php | `output_buffering` 4096 | `writing-in-pieces` |
| `apache-fpm-output-buffering-*` | Apache with PHP-FPM | `output_buffering` 4096 | `writing-in-pieces` |
| `frankenphp-classic-output-buffering-*` | FrankenPHP in classic mode | `output_buffering` 4096 | `writing-in-pieces` |
| `frankenphp-worker-output-buffering-*` | FrankenPHP in worker mode | `output_buffering` 4096 | `writing-in-pieces` |
| `apache-fpm-flushpackets-*` | Apache with PHP-FPM | `flushpackets=on` | `writing-in-pieces` |
| `php-builtin-ipv6-*` | PHP's built-in server | Started on `[::]:80` | `client-address` |
| `nginx-fpm-listeners-*` | nginx with PHP-FPM | `listen [::]:80` and `listen unix:` added | `client-address` |
| `nginx-fpm-unix-fpm-*` | nginx with PHP-FPM | The same, and PHP-FPM on a Unix socket | `client-address` |
| `apache-mod-php-ipv6-*` | Apache with mod_php | The network alone | `client-address` |
| `apache-fpm-ipv6-*` | Apache with PHP-FPM | The network alone | `client-address` |
| `apache-fpm-unix-fpm-*` | Apache with PHP-FPM | PHP-FPM on a Unix socket | `client-address` |
| `frankenphp-classic-unix-*` | FrankenPHP in classic mode | The site a second time, bound to a Unix socket | `client-address` |
| `frankenphp-worker-unix-*` | FrankenPHP in worker mode | The site a second time, bound to a Unix socket | `client-address` |
| `roadrunner-ipv6-*` | RoadRunner | `http.address` is `[::]:80` | `client-address` |
| `roadrunner-unix-*` | RoadRunner | `http.address` is a Unix socket | `client-address` |

### How an HTTP case works

- `test.php` lists the case's requests as raw lines. The harness joins them with CRLF and writes the bytes to a
  socket, which is a TCP socket on the host unless the request names an address. No HTTP client is involved, so
  a malformed request arrives as written.
- A request whose first line ends in `HTTP/2` is the exception. libcurl sends it over HTTP/2 in cleartext,
  through PHP's curl extension, with the `Host` line as `:authority` and each other line after the first as
  one header field. libcurl logs the fields it puts on the stream. The harness stops the run unless they are the
  fields listed, and `results.json` holds them under `sent`. Where libcurl gets no HTTP/2 response, the results
  quote its error.
- Every target the case runs on gets every request, in order. Before the case's own requests, each target gets
  a well-formed `baseline` request.
- A case can send a request more than once to each target, for a request whose result is not the same every
  time. The results then count the sends that gave each result, and `results.json` keeps one full response for
  each distinct result.
- A case can have the container PHP runs in restarted on every target before a request. The harness then sends
  that request until it reaches PHP. The `leftover-uploads` case does this.
- A case can name the address a request is sent to. `lib/http/client.php` then runs inside the container PHP
  runs in, connects to that address there and writes the request. It reports the address and port of its own
  socket, and puts them in the request where the request holds `{name}`. An address can name the container's
  own link-local IPv6 address as `{link-local}` and its IPv6 address of global scope as `{global}`. Where the
  client cannot connect, the results give the reason. The `client-address` case does this, to reach a server
  over IPv6 and over a Unix socket.
- A case can have a response read as it arrives, where the response is a body the probe writes and not the
  probe's report. The harness keeps such a body only when it is 4,096 bytes or less. It records how the
  response framed the body, and the body's length and SHA-1, and it reads the probe's report from the file the
  probe leaves. A case can also have the harness record when the body's bytes arrived, and wait before the
  first read. The `writing-in-pieces` case does both.
- The harness reads until the server closes the connection, or until five seconds pass with nothing received. It
  records the status line and whether PHP ran. A server's own error page, a closed connection and a timeout
  are all results.
- A server can answer and close the connection before it has read a large request, and the close can discard
  the answer before the client reads it. The harness writes a request in pieces of 64 KiB and reads whatever has
  arrived after each piece. When nothing came back, it sends a request over 64 KiB again, up to three more
  times.
- PHP can write a warning into a response before the probe's report. The harness finds the report after it, and
  the results quote the first 200 characters of the text that came first.
- In `results.json`, the request and the probe's report have every string over 4,096 bytes cut to its first 64
  bytes and a note of its length, and every array over 256 entries cut to its first 8 and a note of its count.
- `probe.php` also leaves each report in a file inside the container. When a response does not carry the
  report back, the harness reads that file to find out whether PHP ran. The response to `HEAD` is one such
  response. "PHP ran" means the probe produced a report for the request, by either route.
- A run stops without writing results when a target is not running, when the `baseline` request does not reach
  PHP on a target, or when the report file cannot be read.
- `probe.php` reports everything PHP was handed, not only the field under test: `$_SERVER`, `$_GET`, `$_POST`,
  `$_COOKIE`, `$_FILES`, `getallheaders()` and `apache_request_headers()` where they exist, the body from
  `php://input`, and RoadRunner's payload. All of it goes into `results.json`.
- A case's probe can also act on the request and report what it found. The `request-parse-body` case calls a
  function this way.
- The results open with an overview, one row per request and one column per target. The tables after it pick
  out the headers and fields the case names, wherever they surfaced in the report.
  A last table lists what PHP reported that the request did not contain. A worker that carried state from one
  request into the next would show there. For headers, the table compares names and not values.

### Server and SAPI pairs

Two pairs of targets separate the web server from the way it runs PHP. nginx with PHP-FPM and Apache with
PHP-FPM run PHP the same way behind different servers. Apache with mod_php and Apache with PHP-FPM run PHP in
different ways behind Apache. The two Apache targets use different images, and their configuration differs.

The table lists, for each case, the requests on which the two targets of a pair gave different rows in the
case's results table, on either PHP version. The order of the entries in a row counts.
`php lib/http/pairs.php` generates it from each case's `results.json`. It does not compare the table of what
was carried over or added. It records agreement only. No case has tested why a pair differs.

<!-- pairs -->

| Case | nginx with PHP-FPM, Apache with PHP-FPM | Apache with mod_php, Apache with PHP-FPM |
| --- | --- | --- |
| [array-names](http/array-names/README.md) | agree on all 25 requests | agree on all 25 requests |
| [client-address](http/client-address/README.md) | agree on all 6 requests | agree on all 6 requests |
| [cookies](http/cookies/README.md) | differ on 1 of 15: `two-headers` | agree on all 15 requests |
| [form-body-methods](http/form-body-methods/README.md) | agree on all 9 requests | agree on all 9 requests |
| [input-limits](http/input-limits/README.md) | differ on 13 of 26: `query-8192`, `query-16384`, `query-32768`, `query-65536`, `query-131072`, `query-262144`, `query-524288`, `query-1048576`, `query-2097152`, `body-form-2mib`, `body-multipart-2mib`, `body-form-9mib`, `body-multipart-9mib` | agree on all 26 requests |
| [leftover-uploads](http/leftover-uploads/README.md) | agree on all 17 requests | agree on all 17 requests |
| [multipart-parts](http/multipart-parts/README.md) | differ on 4 of 87: `post-large-file`, `post-large-field`, `put-large-file`, `put-large-field` | agree on all 87 requests |
| [parameter-names](http/parameter-names/README.md) | agree on all 9 requests | agree on all 9 requests |
| [parse-str](http/parse-str/README.md) | agree on all 49 requests | agree on all 49 requests |
| [receiving-headers](http/receiving-headers/README.md) | differ on 1 of 9: `repeated-single-header` | differ on 4 of 9: `mixed-case`, `colliding-names`, `order`, `order-again` |
| [repeated-host-and-length](http/repeated-host-and-length/README.md) | agree on all 8 requests | agree on all 8 requests |
| [repeated-parameters](http/repeated-parameters/README.md) | agree on all 7 requests | agree on all 7 requests |
| [request-methods](http/request-methods/README.md) | differ on 3 of 16: `trace`, `lowercase`, `mixed-case` | differ on 1 of 16: `trace` |
| [request-parse-body](http/request-parse-body/README.md) | agree on all 11 requests | differ on 1 of 11: `baseline` |
| [rereading-input](http/rereading-input/README.md) | differ on 15 of 47: `reread-json-post-6mib`, `reread-json-put-6mib`, `reread-form-post-6mib`, `reread-multipart-put-6mib`, `reread-multipart-post-6mib`, `two-handles-json-post-6mib`, `two-handles-json-put-6mib`, `two-handles-form-post-6mib`, `two-handles-multipart-put-6mib`, `two-handles-multipart-post-6mib`, `seek-json-post-6mib`, `seek-json-put-6mib`, `seek-form-post-6mib`, `seek-multipart-put-6mib`, `seek-multipart-post-6mib` | agree on all 47 requests |
| [split-cookies](http/split-cookies/README.md) | differ on 1 of 7: `http1-two` | differ on 1 of 7: `http1-two` |
| [writing-in-pieces](http/writing-in-pieces/README.md) | differ on 4 of 18: `generator-length`, `file-length`, `events-flush-no-buffers-accel`, `paused` | differ on 8 of 18: `generator-length`, `file-length`, `buffered`, `one-string`, `events`, `events-flush`, `events-flush-no-buffers`, `events-flush-no-buffers-accel` |

<!-- /pairs -->

### Adding a server

Add a service to `compose.yaml` and, where the server needs configuration, a directory under `servers/`. The
service listens for HTTP on container port 80, publishes that port, and serves the `http` directory as its
document root. It mounts the repository, or the `http` and `lib` directories where its image fixes the document
root. It carries two labels: `research.http.server` describes it, and `research.http.version` is a command that
prints its version inside the container. A server that does not run PHP files by path needs a worker script
that runs `/<case>/probe.php` for a request to that path, as the two worker servers have. No case changes.

A target that changes a setting of a server already listed carries a third label, `research.http.cases`. It
holds the names of the cases the target runs in, separated by spaces. Every other case leaves the target out.

A target that does not listen on port 80 carries `research.http.address`, the address it listens on inside its
container. The harness then sends that target every request that names no address from inside the container,
to that address. The two `roadrunner-unix` targets carry it.

The FrankenPHP worker and the RoadRunner worker each load `lib/http/probe.php` once. After a change to that
file, restart the services with `docker compose restart`.

### Adding an HTTP case

Add a directory under `http/` with a `probe.php` and a `test.php` copied from an existing case, and a
`README.md` holding the written sections and the two generated regions, `<!-- requests -->` and
`<!-- results -->`.

## Benchmarks

A benchmark asks how long PHP code takes or how much memory it uses, measures it, and records the measurement.
No web server is involved. Each benchmark is a directory under `benchmarks/`:

```
benchmarks/json-check-versus-decode/
  README.md       the question, why it matters, the method, the results, what they show, what was not tested
  bench.php       runs inside a PHP image and prints what it measured
  run.php         runs bench.php in each image under each setting, and writes the results
  results.json    every sample, in full
```

A time belongs to the machine that measured it. The results name the CPU and the host's system, and for each
run the PHP version, the kernel, the architecture, whether the build is thread safe, and whether opcache and the
JIT were on. A finding is given as a ratio between two times of one run wherever a ratio answers the question.
A time given on its own is that machine's time.

### Running a benchmark

The host needs Docker with Compose, and PHP 8.5 or later. No service has to be up.

```
php benchmarks/json-check-versus-decode/run.php
```

`run.php` rewrites the generated part of the benchmark's `README.md` and its `results.json`. The written parts
of the README are not regenerated. After that, read "What the results show" against the new tables.

### The benchmarks

| Benchmark | Question |
| --- | --- |
| [json-check-versus-decode](benchmarks/json-check-versus-decode/README.md) | How long does `json_validate()` take against `json_decode()` on the same text, and how much memory does the decoded data hold against the size of the text? |

### How a benchmark works

- `bench.php` runs in the `bench-8.5` and `bench-8.6` services of `compose.yaml`, which use the PHP CLI images
  of the built-in server targets. They carry the `bench` profile, so `docker compose up` does not start them.
- Each service runs `bench.php` three times, as three PHP processes. Each process is one run. The first has
  the image's defaults, where opcache is off for the CLI. The second sets `opcache.enable_cli=1`. The third
  also sets `opcache.jit=tracing` and `opcache.jit_buffer_size=64M`. All three set `memory_limit=-1`. Each
  process reports whether opcache and the JIT were on, and the results give what it reported.
- `lib/benchmarks/measure.php` runs inside the image. Its `compare()` times several functions against each
  other. A timing is a loop of calls to one function, read with `hrtime()`, and a sample is that timing divided
  by the number of calls. The number of calls is fixed for each function before the first sample, as the number
  that makes its loop last about 5 ms. A function that takes longer than that is called once for each sample.
- `compare()` takes 30 samples of each function in 30 rounds. A round times each function once, in the same
  order, so a change in the machine during one comparison falls on every function in it. Times from two
  comparisons do not have that.
- The tables give each time as the median of the samples, then the least and the greatest sample. A ratio is
  between two medians of one run.
- `memory()` in the same file calls a function once, so that nothing is allocated for the first time in what
  follows. It then reads `memory_get_usage()`, resets the peak with `memory_reset_peak_usage()`, calls the
  function again and keeps the result, and reads `memory_get_usage()` and `memory_get_peak_usage()`. It reports
  both as bytes above the first reading.
- `lib/benchmarks/harness.php` runs on the host. It starts each process with `docker compose run`, writes
  `results.json`, and fills the `<!-- results -->` region of the README with a table of the runs and the
  benchmark's own tables. `php lib/benchmarks/check.php` checks its arithmetic and the timing.

### Adding a benchmark

Add a directory under `benchmarks/` with a `bench.php` that prints one JSON object holding `environment()` and
its measurements, a `run.php` that turns the record into tables, and a `README.md` holding the written sections
and the generated region `<!-- results -->`.
