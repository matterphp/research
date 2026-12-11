# client-address

## The question

What does each server hand PHP as the client's address and port, for a connection over IPv4, over IPv6 and over
a Unix socket?

## Why it matters

The connection object in the design of the `matter/http` component checks the client's address and port when it
is created. The address has to be a valid IP address, and a port has to be from 1 to 65535 when one is given.
The answer shows which servers and which kinds of connection hand PHP a value that check would refuse.

## Method

`test.php` sends each request below to every target. Every line shown ends with CRLF, and a blank line follows
the last header. No request has a body. [test.php](test.php) defines the requests, and the list below is
generated from it.

**Where a request is sent from.** `baseline` goes through the port Docker publishes on the host, as in every
other case. The other five requests are sent from inside the container PHP runs in, by
[client.php](../../lib/http/client.php), to an address in that container. That container shares the network of
its web server where the two are separate containers. The client and the server are then on one machine, so the
address and port of the client's own socket are known. The client reads them with `stream_socket_get_name()` and
sends them in `X-Client-Socket`, in place of `{name}`. The results give them under "Client socket".

**Where a request is sent to.** Each of the five names an address.

| Request | Address |
| --- | --- |
| `ipv4-loopback` | `127.0.0.1`, port 80 |
| `ipv6-loopback` | `::1`, port 80 |
| `ipv6-unique-local` | The container's own IPv6 address on its Docker network, port 80. It is a unique local address, in `fd00::/8`. `{global}` stands for it, since its scope is global. |
| `ipv6-link-local` | The container's own link-local IPv6 address, in `fe80::/10`, with its interface as the zone, port 80. `{link-local}` stands for it. |
| `unix-socket` | The Unix socket at `/run/research/http.sock` |

The client connects to an address of its own container, so over TCP the client's address is the address it
connects to. No such connection leaves the container, and the server sees one of its own addresses as the
client's. The client does not bind its Unix socket, so that socket has no name. Where the client could not
connect, the results give the reason in place of a response. The results give the address with the container's
own address filled in, under "Sent to".

**Targets.** The case runs on 34 targets. Fourteen are the seven servers as every other case runs them, on a
Docker network without IPv6. Each of those containers has `::1` and no other IPv6 address. Ten more kinds of
target, each once per PHP version, are on a second Docker network that has IPv6. Each listens on IPv6 and on a
Unix socket where its server can and does not already.

| Target | What differs from the server as the other cases run it |
| --- | --- |
| `php-builtin-ipv6` | Started on `[::]:80` in place of `0.0.0.0:80` |
| `nginx-fpm-listeners` | `listen [::]:80` and `listen unix:/run/research/http.sock` beside `listen 80`, with [listeners.conf](../../servers/nginx-fpm/listeners.conf) |
| `nginx-fpm-unix-fpm` | The same, and PHP-FPM listens on a Unix socket in place of TCP port 9000, with [unix-fpm.conf](../../servers/nginx-fpm/unix-fpm.conf) and [fpm-unix.conf](../../servers/php/fpm-unix.conf) |
| `apache-mod-php-ipv6` | The network alone |
| `apache-fpm-ipv6` | The network alone |
| `apache-fpm-unix-fpm` | PHP-FPM listens on a Unix socket in place of TCP port 9000, with [unix-fpm.conf](../../servers/apache-fpm/unix-fpm.conf) and [fpm-unix.conf](../../servers/php/fpm-unix.conf) |
| `frankenphp-classic-unix` | The site a second time, bound to the Unix socket, with [unix.Caddyfile](../../servers/frankenphp-classic/unix.Caddyfile) |
| `frankenphp-worker-unix` | The site a second time, bound to the Unix socket, with [unix.Caddyfile](../../servers/frankenphp-worker/unix.Caddyfile) |
| `roadrunner-ipv6` | `http.address` is `[::]:80` in place of `0.0.0.0:80` |
| `roadrunner-unix` | `http.address` is the Unix socket |

RoadRunner listens on one address. `roadrunner-unix` therefore does not listen on TCP, and the harness sends its
`baseline` through the Unix socket, from inside the container. No target has the built-in server or Apache
listening on a Unix socket.

**What the results list.** For each request the results list `$_SERVER['REMOTE_ADDR']` and
`$_SERVER['REMOTE_HOST']` where they exist, and the `remote_addr` field of RoadRunner's context. RoadRunner's
context has no field for the port. The results do not list `$_SERVER['REMOTE_PORT']`, since it is a new number
on every connection. It is in `results.json`. [probe.php](probe.php) reports four checks in its place.

- What `filter_var()` returns for the address with `FILTER_VALIDATE_IP`. It returns the address when it accepts
  it and `false` when it does not.
- The address against the address of the client's socket. It is `the same`, or the same after `::ffff:`, or the
  same and then a zone, or `different`. The two are compared as text, so one address written in two ways would
  be `different`.
- What the port is. It is `absent` when `$_SERVER` has no `REMOTE_PORT`. Otherwise it is a string or an integer,
  and it is empty, not digits, zero, from 1 to 65535, or over 65535.
- The port against the port of the client's socket.

The last check and the second have nothing to compare with in `baseline`, which sends no `X-Client-Socket`, and
over the Unix socket, where the client's socket has no name.

<!-- requests -->

### `baseline`

A well-formed request, sent first. The PHP version and SAPI in the servers table are read from its report.

```http
GET /client-address/probe.php HTTP/1.1
Host: research.test
X-Baseline: 1
Connection: close

```

### `ipv4-loopback`

Sent to `tcp://127.0.0.1:80`, the IPv4 loopback address. The client puts the name of its own socket in place of `{name}`.

```http
GET /client-address/probe.php HTTP/1.1
Host: research.test
X-Client-Socket: {name}
Connection: close

```

### `ipv6-loopback`

Sent to `tcp://[::1]:80`, the IPv6 loopback address. The client puts the name of its own socket in place of `{name}`.

```http
GET /client-address/probe.php HTTP/1.1
Host: research.test
X-Client-Socket: {name}
Connection: close

```

### `ipv6-unique-local`

Sent to `tcp://[{global}]:80`, the container's own IPv6 address on the Docker network, which is a unique local address. The client puts the name of its own socket in place of `{name}`.

```http
GET /client-address/probe.php HTTP/1.1
Host: research.test
X-Client-Socket: {name}
Connection: close

```

### `ipv6-link-local`

Sent to `tcp://[{link-local}]:80`, the container's own link-local IPv6 address, with the interface as its zone. The client puts the name of its own socket in place of `{name}`.

```http
GET /client-address/probe.php HTTP/1.1
Host: research.test
X-Client-Socket: {name}
Connection: close

```

### `unix-socket`

Sent to `unix:///run/research/http.sock`, the Unix socket the server listens on, where it listens on one. The client puts the name of its own socket in place of `{name}`.

```http
GET /client-address/probe.php HTTP/1.1
Host: research.test
X-Client-Socket: {name}
Connection: close

```

<!-- /requests -->

## Results

<!-- results -->

Run on 2026-12-11 21:16 UTC with `php http/client-address/test.php`. Every report is in [results.json](results.json) in full.

### Servers

| Service | Server | Server version | PHP | SAPI | `getallheaders()` and `apache_request_headers()` |
| --- | --- | --- | --- | --- | --- |
| `apache-fpm-8.5` | Apache with PHP-FPM | `Server version: Apache/2.4.71 (Unix)` | 8.5.13 | `fpm-fcgi` | same entries, same order, in every report |
| `apache-fpm-8.6` | Apache with PHP-FPM | `Server version: Apache/2.4.71 (Unix)` | 8.6.0 | `fpm-fcgi` | same entries, same order, in every report |
| `apache-fpm-ipv6-8.5` | Apache with PHP-FPM, on a network with IPv6 | `Server version: Apache/2.4.71 (Unix)` | 8.5.13 | `fpm-fcgi` | same entries, same order, in every report |
| `apache-fpm-ipv6-8.6` | Apache with PHP-FPM, on a network with IPv6 | `Server version: Apache/2.4.71 (Unix)` | 8.6.0 | `fpm-fcgi` | same entries, same order, in every report |
| `apache-fpm-unix-fpm-8.5` | Apache with PHP-FPM, PHP-FPM on a Unix socket, on a network with IPv6 | `Server version: Apache/2.4.71 (Unix)` | 8.5.13 | `fpm-fcgi` | same entries, same order, in every report |
| `apache-fpm-unix-fpm-8.6` | Apache with PHP-FPM, PHP-FPM on a Unix socket, on a network with IPv6 | `Server version: Apache/2.4.71 (Unix)` | 8.6.0 | `fpm-fcgi` | same entries, same order, in every report |
| `apache-mod-php-8.5` | Apache with mod_php | `Server version: Apache/2.4.71 (Debian)` | 8.5.13 | `apache2handler` | same entries, same order, in every report |
| `apache-mod-php-8.6` | Apache with mod_php | `Server version: Apache/2.4.71 (Debian)` | 8.6.0 | `apache2handler` | same entries, same order, in every report |
| `apache-mod-php-ipv6-8.5` | Apache with mod_php, on a network with IPv6 | `Server version: Apache/2.4.71 (Debian)` | 8.5.13 | `apache2handler` | same entries, same order, in every report |
| `apache-mod-php-ipv6-8.6` | Apache with mod_php, on a network with IPv6 | `Server version: Apache/2.4.71 (Debian)` | 8.6.0 | `apache2handler` | same entries, same order, in every report |
| `frankenphp-classic-8.5` | FrankenPHP, classic mode | `FrankenPHP v1.14.1 PHP 8.5.13 Caddy v2.11.9 h1:bhZtcRKQOq0fuLvEgCdPYvUxXyGn9kzjG4lh2332DTE=` | 8.5.13 | `frankenphp` | same entries in every report, not always in the same order |
| `frankenphp-classic-8.6` | FrankenPHP, classic mode | `FrankenPHP v1.14.1 PHP 8.6.0 Caddy v2.11.9 h1:bhZtcRKQOq0fuLvEgCdPYvUxXyGn9kzjG4lh2332DTE=` | 8.6.0 | `frankenphp` | same entries, same order, in every report |
| `frankenphp-classic-unix-8.5` | FrankenPHP, classic mode, also bound to a Unix socket, on a network with IPv6 | `FrankenPHP v1.14.1 PHP 8.5.13 Caddy v2.11.9 h1:bhZtcRKQOq0fuLvEgCdPYvUxXyGn9kzjG4lh2332DTE=` | 8.5.13 | `frankenphp` | same entries in every report, not always in the same order |
| `frankenphp-classic-unix-8.6` | FrankenPHP, classic mode, also bound to a Unix socket, on a network with IPv6 | `FrankenPHP v1.14.1 PHP 8.6.0 Caddy v2.11.9 h1:bhZtcRKQOq0fuLvEgCdPYvUxXyGn9kzjG4lh2332DTE=` | 8.6.0 | `frankenphp` | same entries in every report, not always in the same order |
| `frankenphp-worker-8.5` | FrankenPHP, worker mode | `FrankenPHP v1.14.1 PHP 8.5.13 Caddy v2.11.9 h1:bhZtcRKQOq0fuLvEgCdPYvUxXyGn9kzjG4lh2332DTE=` | 8.5.13 | `frankenphp` | same entries in every report, not always in the same order |
| `frankenphp-worker-8.6` | FrankenPHP, worker mode | `FrankenPHP v1.14.1 PHP 8.6.0 Caddy v2.11.9 h1:bhZtcRKQOq0fuLvEgCdPYvUxXyGn9kzjG4lh2332DTE=` | 8.6.0 | `frankenphp` | same entries in every report, not always in the same order |
| `frankenphp-worker-unix-8.5` | FrankenPHP, worker mode, also bound to a Unix socket, on a network with IPv6 | `FrankenPHP v1.14.1 PHP 8.5.13 Caddy v2.11.9 h1:bhZtcRKQOq0fuLvEgCdPYvUxXyGn9kzjG4lh2332DTE=` | 8.5.13 | `frankenphp` | same entries in every report, not always in the same order |
| `frankenphp-worker-unix-8.6` | FrankenPHP, worker mode, also bound to a Unix socket, on a network with IPv6 | `FrankenPHP v1.14.1 PHP 8.6.0 Caddy v2.11.9 h1:bhZtcRKQOq0fuLvEgCdPYvUxXyGn9kzjG4lh2332DTE=` | 8.6.0 | `frankenphp` | same entries in every report, not always in the same order |
| `nginx-fpm-8.5` | nginx with PHP-FPM | `nginx version: nginx/1.31.10` | 8.5.13 | `fpm-fcgi` | same entries, same order, in every report |
| `nginx-fpm-8.6` | nginx with PHP-FPM | `nginx version: nginx/1.31.10` | 8.6.0 | `fpm-fcgi` | same entries, same order, in every report |
| `nginx-fpm-listeners-8.5` | nginx with PHP-FPM, `listen [::]:80` and `listen unix:`, on a network with IPv6 | `nginx version: nginx/1.31.10` | 8.5.13 | `fpm-fcgi` | same entries, same order, in every report |
| `nginx-fpm-listeners-8.6` | nginx with PHP-FPM, `listen [::]:80` and `listen unix:`, on a network with IPv6 | `nginx version: nginx/1.31.10` | 8.6.0 | `fpm-fcgi` | same entries, same order, in every report |
| `nginx-fpm-unix-fpm-8.5` | nginx with PHP-FPM, `listen [::]:80` and `listen unix:`, PHP-FPM on a Unix socket, on a network with IPv6 | `nginx version: nginx/1.31.10` | 8.5.13 | `fpm-fcgi` | same entries, same order, in every report |
| `nginx-fpm-unix-fpm-8.6` | nginx with PHP-FPM, `listen [::]:80` and `listen unix:`, PHP-FPM on a Unix socket, on a network with IPv6 | `nginx version: nginx/1.31.10` | 8.6.0 | `fpm-fcgi` | same entries, same order, in every report |
| `php-builtin-8.5` | PHP built-in server | `PHP 8.5.13` | 8.5.13 | `cli-server` | same entries, same order, in every report |
| `php-builtin-8.6` | PHP built-in server | `PHP 8.6.0` | 8.6.0 | `cli-server` | same entries, same order, in every report |
| `php-builtin-ipv6-8.5` | PHP built-in server on `[::]:80`, on a network with IPv6 | `PHP 8.5.13` | 8.5.13 | `cli-server` | same entries, same order, in every report |
| `php-builtin-ipv6-8.6` | PHP built-in server on `[::]:80`, on a network with IPv6 | `PHP 8.6.0` | 8.6.0 | `cli-server` | same entries, same order, in every report |
| `roadrunner-8.5` | RoadRunner | `rr version 3.3.2 (build time: 2026-12-03T05:52:16+0000, go1.27.4), OS: linux, arch: arm64` | 8.5.13 | `cli` | neither exists |
| `roadrunner-8.6` | RoadRunner | `rr version 3.3.2 (build time: 2026-12-03T05:52:16+0000, go1.27.4), OS: linux, arch: arm64` | 8.6.0 | `cli` | neither exists |
| `roadrunner-ipv6-8.5` | RoadRunner, `http.address` `[::]:80`, on a network with IPv6 | `rr version 3.3.2 (build time: 2026-12-03T05:52:16+0000, go1.27.4), OS: linux, arch: arm64` | 8.5.13 | `cli` | neither exists |
| `roadrunner-ipv6-8.6` | RoadRunner, `http.address` `[::]:80`, on a network with IPv6 | `rr version 3.3.2 (build time: 2026-12-03T05:52:16+0000, go1.27.4), OS: linux, arch: arm64` | 8.6.0 | `cli` | neither exists |
| `roadrunner-unix-8.5` | RoadRunner, `http.address` a Unix socket, on a network with IPv6 | `rr version 3.3.2 (build time: 2026-12-03T05:52:16+0000, go1.27.4), OS: linux, arch: arm64` | 8.5.13 | `cli` | neither exists |
| `roadrunner-unix-8.6` | RoadRunner, `http.address` a Unix socket, on a network with IPv6 | `rr version 3.3.2 (build time: 2026-12-03T05:52:16+0000, go1.27.4), OS: linux, arch: arm64` | 8.6.0 | `cli` | neither exists |

### Overview

Each cell is the status code of the response, or what happened in place of one. Bold marks a request that reached PHP.

| Request | `apache-fpm-8.5` | `apache-fpm-8.6` | `apache-fpm-ipv6-8.5` | `apache-fpm-ipv6-8.6` | `apache-fpm-unix-fpm-8.5` | `apache-fpm-unix-fpm-8.6` | `apache-mod-php-8.5` | `apache-mod-php-8.6` | `apache-mod-php-ipv6-8.5` | `apache-mod-php-ipv6-8.6` | `frankenphp-classic-8.5` | `frankenphp-classic-8.6` | `frankenphp-classic-unix-8.5` | `frankenphp-classic-unix-8.6` | `frankenphp-worker-8.5` | `frankenphp-worker-8.6` | `frankenphp-worker-unix-8.5` | `frankenphp-worker-unix-8.6` | `nginx-fpm-8.5` | `nginx-fpm-8.6` | `nginx-fpm-listeners-8.5` | `nginx-fpm-listeners-8.6` | `nginx-fpm-unix-fpm-8.5` | `nginx-fpm-unix-fpm-8.6` | `php-builtin-8.5` | `php-builtin-8.6` | `php-builtin-ipv6-8.5` | `php-builtin-ipv6-8.6` | `roadrunner-8.5` | `roadrunner-8.6` | `roadrunner-ipv6-8.5` | `roadrunner-ipv6-8.6` | `roadrunner-unix-8.5` | `roadrunner-unix-8.6` |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `baseline` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** |
| `ipv4-loopback` | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | no connection | no connection |
| `ipv6-loopback` | no connection | no connection | **200** | **200** | **200** | **200** | no connection | no connection | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | **200** | no connection | no connection | **200** | **200** | **200** | **200** | no connection | no connection | **200** | **200** | no connection | no connection | **200** | **200** | no connection | no connection |
| `ipv6-unique-local` | no connection | no connection | **200** | **200** | **200** | **200** | no connection | no connection | **200** | **200** | no connection | no connection | **200** | **200** | no connection | no connection | **200** | **200** | no connection | no connection | **200** | **200** | **200** | **200** | no connection | no connection | **200** | **200** | no connection | no connection | **200** | **200** | no connection | no connection |
| `ipv6-link-local` | no connection | no connection | **200** | **200** | **200** | **200** | no connection | no connection | **200** | **200** | no connection | no connection | **200** | **200** | no connection | no connection | **200** | **200** | no connection | no connection | **200** | **200** | **200** | **200** | no connection | no connection | **200** | **200** | no connection | no connection | **200** | **200** | no connection | no connection |
| `unix-socket` | no connection | no connection | no connection | no connection | no connection | no connection | no connection | no connection | no connection | no connection | no connection | no connection | **200** | **200** | no connection | no connection | **200** | **200** | no connection | no connection | **200** | **200** | **200** | **200** | no connection | no connection | no connection | no connection | no connection | no connection | no connection | no connection | **200** | **200** |

### Results for `baseline`

| Service | Sent to | Client socket | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- | --- | --- |
| `apache-fpm-8.5` | the published port |  | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"192.168.164.1"`<br>`the address against the client socket's` = `"the request gave no name"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the request gave no name"` |
| `apache-fpm-8.6` | the published port |  | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"192.168.164.1"`<br>`the address against the client socket's` = `"the request gave no name"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the request gave no name"` |
| `apache-fpm-ipv6-8.5` | the published port |  | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"192.168.165.1"`<br>`the address against the client socket's` = `"the request gave no name"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the request gave no name"` |
| `apache-fpm-ipv6-8.6` | the published port |  | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"192.168.165.1"`<br>`the address against the client socket's` = `"the request gave no name"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the request gave no name"` |
| `apache-fpm-unix-fpm-8.5` | the published port |  | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"192.168.165.1"`<br>`the address against the client socket's` = `"the request gave no name"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the request gave no name"` |
| `apache-fpm-unix-fpm-8.6` | the published port |  | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"192.168.165.1"`<br>`the address against the client socket's` = `"the request gave no name"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the request gave no name"` |
| `apache-mod-php-8.5` | the published port |  | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"192.168.164.1"`<br>`the address against the client socket's` = `"the request gave no name"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the request gave no name"` |
| `apache-mod-php-8.6` | the published port |  | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"192.168.164.1"`<br>`the address against the client socket's` = `"the request gave no name"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the request gave no name"` |
| `apache-mod-php-ipv6-8.5` | the published port |  | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"192.168.165.1"`<br>`the address against the client socket's` = `"the request gave no name"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the request gave no name"` |
| `apache-mod-php-ipv6-8.6` | the published port |  | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"192.168.165.1"`<br>`the address against the client socket's` = `"the request gave no name"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the request gave no name"` |
| `frankenphp-classic-8.5` | the published port |  | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"192.168.164.1"`<br>`the address against the client socket's` = `"the request gave no name"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the request gave no name"` |
| `frankenphp-classic-8.6` | the published port |  | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"192.168.164.1"`<br>`the address against the client socket's` = `"the request gave no name"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the request gave no name"` |
| `frankenphp-classic-unix-8.5` | the published port |  | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"192.168.165.1"`<br>`the address against the client socket's` = `"the request gave no name"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the request gave no name"` |
| `frankenphp-classic-unix-8.6` | the published port |  | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"192.168.165.1"`<br>`the address against the client socket's` = `"the request gave no name"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the request gave no name"` |
| `frankenphp-worker-8.5` | the published port |  | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"192.168.164.1"`<br>`the address against the client socket's` = `"the request gave no name"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the request gave no name"` |
| `frankenphp-worker-8.6` | the published port |  | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"192.168.164.1"`<br>`the address against the client socket's` = `"the request gave no name"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the request gave no name"` |
| `frankenphp-worker-unix-8.5` | the published port |  | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"192.168.165.1"`<br>`the address against the client socket's` = `"the request gave no name"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the request gave no name"` |
| `frankenphp-worker-unix-8.6` | the published port |  | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"192.168.165.1"`<br>`the address against the client socket's` = `"the request gave no name"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the request gave no name"` |
| `nginx-fpm-8.5` | the published port |  | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"192.168.164.1"`<br>`the address against the client socket's` = `"the request gave no name"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the request gave no name"` |
| `nginx-fpm-8.6` | the published port |  | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"192.168.164.1"`<br>`the address against the client socket's` = `"the request gave no name"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the request gave no name"` |
| `nginx-fpm-listeners-8.5` | the published port |  | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"192.168.165.1"`<br>`the address against the client socket's` = `"the request gave no name"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the request gave no name"` |
| `nginx-fpm-listeners-8.6` | the published port |  | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"192.168.165.1"`<br>`the address against the client socket's` = `"the request gave no name"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the request gave no name"` |
| `nginx-fpm-unix-fpm-8.5` | the published port |  | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"192.168.165.1"`<br>`the address against the client socket's` = `"the request gave no name"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the request gave no name"` |
| `nginx-fpm-unix-fpm-8.6` | the published port |  | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"192.168.165.1"`<br>`the address against the client socket's` = `"the request gave no name"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the request gave no name"` |
| `php-builtin-8.5` | the published port |  | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"192.168.164.1"`<br>`the address against the client socket's` = `"the request gave no name"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the request gave no name"` |
| `php-builtin-8.6` | the published port |  | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"192.168.164.1"`<br>`the address against the client socket's` = `"the request gave no name"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the request gave no name"` |
| `php-builtin-ipv6-8.5` | the published port |  | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"::ffff:192.168.165.1"`<br>`the address against the client socket's` = `"the request gave no name"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the request gave no name"` |
| `php-builtin-ipv6-8.6` | the published port |  | `HTTP/1.1 200 OK` | yes | `$_SERVER['HTTP_X_BASELINE']` = `"1"`<br>`getallheaders()['X-Baseline']` = `"1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"::ffff:192.168.165.1"`<br>`the address against the client socket's` = `"the request gave no name"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the request gave no name"` |
| `roadrunner-8.5` | the published port |  | `HTTP/1.1 200 OK` | yes | `payload header['X-Baseline']` = `["1"]`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"192.168.164.1"`<br>`the address against the client socket's` = `"the request gave no name"`<br>`the port` = `"absent"`<br>`the port against the client socket's` = `"no port"` |
| `roadrunner-8.6` | the published port |  | `HTTP/1.1 200 OK` | yes | `payload header['X-Baseline']` = `["1"]`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"192.168.164.1"`<br>`the address against the client socket's` = `"the request gave no name"`<br>`the port` = `"absent"`<br>`the port against the client socket's` = `"no port"` |
| `roadrunner-ipv6-8.5` | the published port |  | `HTTP/1.1 200 OK` | yes | `payload header['X-Baseline']` = `["1"]`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"192.168.165.1"`<br>`the address against the client socket's` = `"the request gave no name"`<br>`the port` = `"absent"`<br>`the port against the client socket's` = `"no port"` |
| `roadrunner-ipv6-8.6` | the published port |  | `HTTP/1.1 200 OK` | yes | `payload header['X-Baseline']` = `["1"]`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"192.168.165.1"`<br>`the address against the client socket's` = `"the request gave no name"`<br>`the port` = `"absent"`<br>`the port against the client socket's` = `"no port"` |
| `roadrunner-unix-8.5` | `unix:///run/research/http.sock` | no name | `HTTP/1.1 200 OK` | yes | `payload header['X-Baseline']` = `["1"]`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `false`<br>`the address against the client socket's` = `"the request gave no name"`<br>`the port` = `"absent"`<br>`the port against the client socket's` = `"no port"` |
| `roadrunner-unix-8.6` | `unix:///run/research/http.sock` | no name | `HTTP/1.1 200 OK` | yes | `payload header['X-Baseline']` = `["1"]`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `false`<br>`the address against the client socket's` = `"the request gave no name"`<br>`the port` = `"absent"`<br>`the port against the client socket's` = `"no port"` |

### Results for `ipv4-loopback`

| Service | Sent to | Client socket | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- | --- | --- |
| `apache-fpm-8.5` | `tcp://127.0.0.1:80` | `127.0.0.1:38730` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"127.0.0.1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"127.0.0.1"`<br>`the address against the client socket's` = `"the same"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `apache-fpm-8.6` | `tcp://127.0.0.1:80` | `127.0.0.1:38740` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"127.0.0.1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"127.0.0.1"`<br>`the address against the client socket's` = `"the same"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `apache-fpm-ipv6-8.5` | `tcp://127.0.0.1:80` | `127.0.0.1:38752` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"127.0.0.1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"127.0.0.1"`<br>`the address against the client socket's` = `"the same"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `apache-fpm-ipv6-8.6` | `tcp://127.0.0.1:80` | `127.0.0.1:38768` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"127.0.0.1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"127.0.0.1"`<br>`the address against the client socket's` = `"the same"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `apache-fpm-unix-fpm-8.5` | `tcp://127.0.0.1:80` | `127.0.0.1:38782` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"127.0.0.1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"127.0.0.1"`<br>`the address against the client socket's` = `"the same"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `apache-fpm-unix-fpm-8.6` | `tcp://127.0.0.1:80` | `127.0.0.1:38794` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"127.0.0.1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"127.0.0.1"`<br>`the address against the client socket's` = `"the same"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `apache-mod-php-8.5` | `tcp://127.0.0.1:80` | `127.0.0.1:38806` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"127.0.0.1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"127.0.0.1"`<br>`the address against the client socket's` = `"the same"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `apache-mod-php-8.6` | `tcp://127.0.0.1:80` | `127.0.0.1:38810` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"127.0.0.1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"127.0.0.1"`<br>`the address against the client socket's` = `"the same"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `apache-mod-php-ipv6-8.5` | `tcp://127.0.0.1:80` | `127.0.0.1:38820` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"127.0.0.1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"127.0.0.1"`<br>`the address against the client socket's` = `"the same"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `apache-mod-php-ipv6-8.6` | `tcp://127.0.0.1:80` | `127.0.0.1:38822` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"127.0.0.1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"127.0.0.1"`<br>`the address against the client socket's` = `"the same"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `frankenphp-classic-8.5` | `tcp://127.0.0.1:80` | `127.0.0.1:38830` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"127.0.0.1"`<br>`$_SERVER['REMOTE_HOST']` = `"127.0.0.1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"127.0.0.1"`<br>`the address against the client socket's` = `"the same"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `frankenphp-classic-8.6` | `tcp://127.0.0.1:80` | `127.0.0.1:38836` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"127.0.0.1"`<br>`$_SERVER['REMOTE_HOST']` = `"127.0.0.1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"127.0.0.1"`<br>`the address against the client socket's` = `"the same"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `frankenphp-classic-unix-8.5` | `tcp://127.0.0.1:80` | `127.0.0.1:38840` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"127.0.0.1"`<br>`$_SERVER['REMOTE_HOST']` = `"127.0.0.1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"127.0.0.1"`<br>`the address against the client socket's` = `"the same"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `frankenphp-classic-unix-8.6` | `tcp://127.0.0.1:80` | `127.0.0.1:38856` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"127.0.0.1"`<br>`$_SERVER['REMOTE_HOST']` = `"127.0.0.1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"127.0.0.1"`<br>`the address against the client socket's` = `"the same"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `frankenphp-worker-8.5` | `tcp://127.0.0.1:80` | `127.0.0.1:38870` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"127.0.0.1"`<br>`$_SERVER['REMOTE_HOST']` = `"127.0.0.1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"127.0.0.1"`<br>`the address against the client socket's` = `"the same"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `frankenphp-worker-8.6` | `tcp://127.0.0.1:80` | `127.0.0.1:38884` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"127.0.0.1"`<br>`$_SERVER['REMOTE_HOST']` = `"127.0.0.1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"127.0.0.1"`<br>`the address against the client socket's` = `"the same"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `frankenphp-worker-unix-8.5` | `tcp://127.0.0.1:80` | `127.0.0.1:38900` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"127.0.0.1"`<br>`$_SERVER['REMOTE_HOST']` = `"127.0.0.1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"127.0.0.1"`<br>`the address against the client socket's` = `"the same"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `frankenphp-worker-unix-8.6` | `tcp://127.0.0.1:80` | `127.0.0.1:38912` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"127.0.0.1"`<br>`$_SERVER['REMOTE_HOST']` = `"127.0.0.1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"127.0.0.1"`<br>`the address against the client socket's` = `"the same"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `nginx-fpm-8.5` | `tcp://127.0.0.1:80` | `127.0.0.1:38924` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"127.0.0.1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"127.0.0.1"`<br>`the address against the client socket's` = `"the same"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `nginx-fpm-8.6` | `tcp://127.0.0.1:80` | `127.0.0.1:38928` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"127.0.0.1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"127.0.0.1"`<br>`the address against the client socket's` = `"the same"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `nginx-fpm-listeners-8.5` | `tcp://127.0.0.1:80` | `127.0.0.1:38934` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"127.0.0.1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"127.0.0.1"`<br>`the address against the client socket's` = `"the same"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `nginx-fpm-listeners-8.6` | `tcp://127.0.0.1:80` | `127.0.0.1:38936` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"127.0.0.1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"127.0.0.1"`<br>`the address against the client socket's` = `"the same"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `nginx-fpm-unix-fpm-8.5` | `tcp://127.0.0.1:80` | `127.0.0.1:38940` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"127.0.0.1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"127.0.0.1"`<br>`the address against the client socket's` = `"the same"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `nginx-fpm-unix-fpm-8.6` | `tcp://127.0.0.1:80` | `127.0.0.1:38954` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"127.0.0.1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"127.0.0.1"`<br>`the address against the client socket's` = `"the same"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `php-builtin-8.5` | `tcp://127.0.0.1:80` | `127.0.0.1:38956` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"127.0.0.1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"127.0.0.1"`<br>`the address against the client socket's` = `"the same"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `php-builtin-8.6` | `tcp://127.0.0.1:80` | `127.0.0.1:38960` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"127.0.0.1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"127.0.0.1"`<br>`the address against the client socket's` = `"the same"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `php-builtin-ipv6-8.5` | `tcp://127.0.0.1:80` | `127.0.0.1:38962` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"::ffff:127.0.0.1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"::ffff:127.0.0.1"`<br>`the address against the client socket's` = `"the same, after `::ffff:`"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `php-builtin-ipv6-8.6` | `tcp://127.0.0.1:80` | `127.0.0.1:38972` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"::ffff:127.0.0.1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"::ffff:127.0.0.1"`<br>`the address against the client socket's` = `"the same, after `::ffff:`"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `roadrunner-8.5` | `tcp://127.0.0.1:80` | `127.0.0.1:38976` | `HTTP/1.1 200 OK` | yes | `payload remote_addr` = `"127.0.0.1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"127.0.0.1"`<br>`the address against the client socket's` = `"the same"`<br>`the port` = `"absent"`<br>`the port against the client socket's` = `"no port"` |
| `roadrunner-8.6` | `tcp://127.0.0.1:80` | `127.0.0.1:38992` | `HTTP/1.1 200 OK` | yes | `payload remote_addr` = `"127.0.0.1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"127.0.0.1"`<br>`the address against the client socket's` = `"the same"`<br>`the port` = `"absent"`<br>`the port against the client socket's` = `"no port"` |
| `roadrunner-ipv6-8.5` | `tcp://127.0.0.1:80` | `127.0.0.1:38994` | `HTTP/1.1 200 OK` | yes | `payload remote_addr` = `"127.0.0.1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"127.0.0.1"`<br>`the address against the client socket's` = `"the same"`<br>`the port` = `"absent"`<br>`the port against the client socket's` = `"no port"` |
| `roadrunner-ipv6-8.6` | `tcp://127.0.0.1:80` | `127.0.0.1:38998` | `HTTP/1.1 200 OK` | yes | `payload remote_addr` = `"127.0.0.1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"127.0.0.1"`<br>`the address against the client socket's` = `"the same"`<br>`the port` = `"absent"`<br>`the port against the client socket's` = `"no port"` |
| `roadrunner-unix-8.5` | `tcp://127.0.0.1:80` |  | no response, `Connection refused` | no |  |
| `roadrunner-unix-8.6` | `tcp://127.0.0.1:80` |  | no response, `Connection refused` | no |  |

### Results for `ipv6-loopback`

| Service | Sent to | Client socket | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- | --- | --- |
| `apache-fpm-8.5` | `tcp://[::1]:80` |  | no response, `Connection refused` | no |  |
| `apache-fpm-8.6` | `tcp://[::1]:80` |  | no response, `Connection refused` | no |  |
| `apache-fpm-ipv6-8.5` | `tcp://[::1]:80` | `[::1]:41612` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"::1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"::1"`<br>`the address against the client socket's` = `"the same"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `apache-fpm-ipv6-8.6` | `tcp://[::1]:80` | `[::1]:41628` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"::1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"::1"`<br>`the address against the client socket's` = `"the same"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `apache-fpm-unix-fpm-8.5` | `tcp://[::1]:80` | `[::1]:41640` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"::1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"::1"`<br>`the address against the client socket's` = `"the same"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `apache-fpm-unix-fpm-8.6` | `tcp://[::1]:80` | `[::1]:41656` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"::1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"::1"`<br>`the address against the client socket's` = `"the same"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `apache-mod-php-8.5` | `tcp://[::1]:80` |  | no response, `Connection refused` | no |  |
| `apache-mod-php-8.6` | `tcp://[::1]:80` |  | no response, `Connection refused` | no |  |
| `apache-mod-php-ipv6-8.5` | `tcp://[::1]:80` | `[::1]:41676` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"::1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"::1"`<br>`the address against the client socket's` = `"the same"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `apache-mod-php-ipv6-8.6` | `tcp://[::1]:80` | `[::1]:41688` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"::1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"::1"`<br>`the address against the client socket's` = `"the same"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `frankenphp-classic-8.5` | `tcp://[::1]:80` | `[::1]:41692` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"::1"`<br>`$_SERVER['REMOTE_HOST']` = `"::1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"::1"`<br>`the address against the client socket's` = `"the same"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `frankenphp-classic-8.6` | `tcp://[::1]:80` | `[::1]:41698` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"::1"`<br>`$_SERVER['REMOTE_HOST']` = `"::1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"::1"`<br>`the address against the client socket's` = `"the same"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `frankenphp-classic-unix-8.5` | `tcp://[::1]:80` | `[::1]:41708` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"::1"`<br>`$_SERVER['REMOTE_HOST']` = `"::1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"::1"`<br>`the address against the client socket's` = `"the same"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `frankenphp-classic-unix-8.6` | `tcp://[::1]:80` | `[::1]:35796` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"::1"`<br>`$_SERVER['REMOTE_HOST']` = `"::1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"::1"`<br>`the address against the client socket's` = `"the same"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `frankenphp-worker-8.5` | `tcp://[::1]:80` | `[::1]:35804` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"::1"`<br>`$_SERVER['REMOTE_HOST']` = `"::1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"::1"`<br>`the address against the client socket's` = `"the same"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `frankenphp-worker-8.6` | `tcp://[::1]:80` | `[::1]:35816` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"::1"`<br>`$_SERVER['REMOTE_HOST']` = `"::1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"::1"`<br>`the address against the client socket's` = `"the same"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `frankenphp-worker-unix-8.5` | `tcp://[::1]:80` | `[::1]:35828` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"::1"`<br>`$_SERVER['REMOTE_HOST']` = `"::1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"::1"`<br>`the address against the client socket's` = `"the same"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `frankenphp-worker-unix-8.6` | `tcp://[::1]:80` | `[::1]:35836` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"::1"`<br>`$_SERVER['REMOTE_HOST']` = `"::1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"::1"`<br>`the address against the client socket's` = `"the same"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `nginx-fpm-8.5` | `tcp://[::1]:80` |  | no response, `Connection refused` | no |  |
| `nginx-fpm-8.6` | `tcp://[::1]:80` |  | no response, `Connection refused` | no |  |
| `nginx-fpm-listeners-8.5` | `tcp://[::1]:80` | `[::1]:35874` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"::1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"::1"`<br>`the address against the client socket's` = `"the same"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `nginx-fpm-listeners-8.6` | `tcp://[::1]:80` | `[::1]:35876` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"::1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"::1"`<br>`the address against the client socket's` = `"the same"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `nginx-fpm-unix-fpm-8.5` | `tcp://[::1]:80` | `[::1]:35882` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"::1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"::1"`<br>`the address against the client socket's` = `"the same"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `nginx-fpm-unix-fpm-8.6` | `tcp://[::1]:80` | `[::1]:35892` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"::1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"::1"`<br>`the address against the client socket's` = `"the same"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `php-builtin-8.5` | `tcp://[::1]:80` |  | no response, `Connection refused` | no |  |
| `php-builtin-8.6` | `tcp://[::1]:80` |  | no response, `Connection refused` | no |  |
| `php-builtin-ipv6-8.5` | `tcp://[::1]:80` | `[::1]:35914` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"::1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"::1"`<br>`the address against the client socket's` = `"the same"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `php-builtin-ipv6-8.6` | `tcp://[::1]:80` | `[::1]:35922` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"::1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"::1"`<br>`the address against the client socket's` = `"the same"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `roadrunner-8.5` | `tcp://[::1]:80` |  | no response, `Connection refused` | no |  |
| `roadrunner-8.6` | `tcp://[::1]:80` |  | no response, `Connection refused` | no |  |
| `roadrunner-ipv6-8.5` | `tcp://[::1]:80` | `[::1]:35942` | `HTTP/1.1 200 OK` | yes | `payload remote_addr` = `"::1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"::1"`<br>`the address against the client socket's` = `"the same"`<br>`the port` = `"absent"`<br>`the port against the client socket's` = `"no port"` |
| `roadrunner-ipv6-8.6` | `tcp://[::1]:80` | `[::1]:35958` | `HTTP/1.1 200 OK` | yes | `payload remote_addr` = `"::1"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"::1"`<br>`the address against the client socket's` = `"the same"`<br>`the port` = `"absent"`<br>`the port against the client socket's` = `"no port"` |
| `roadrunner-unix-8.5` | `tcp://[::1]:80` |  | no response, `Connection refused` | no |  |
| `roadrunner-unix-8.6` | `tcp://[::1]:80` |  | no response, `Connection refused` | no |  |

### Results for `ipv6-unique-local`

| Service | Sent to | Client socket | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- | --- | --- |
| `apache-fpm-8.5` | `tcp://[{global}]:80` |  | no response, `the container has no such address` | no |  |
| `apache-fpm-8.6` | `tcp://[{global}]:80` |  | no response, `the container has no such address` | no |  |
| `apache-fpm-ipv6-8.5` | `tcp://[fd07:b51a:cc66:d000::10]:80` | `[fd07:b51a:cc66:d000::10]:38788` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"fd07:b51a:cc66:d000::10"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"fd07:b51a:cc66:d000::10"`<br>`the address against the client socket's` = `"the same"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `apache-fpm-ipv6-8.6` | `tcp://[fd07:b51a:cc66:d000::e]:80` | `[fd07:b51a:cc66:d000::e]:32914` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"fd07:b51a:cc66:d000::e"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"fd07:b51a:cc66:d000::e"`<br>`the address against the client socket's` = `"the same"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `apache-fpm-unix-fpm-8.5` | `tcp://[fd07:b51a:cc66:d000::5]:80` | `[fd07:b51a:cc66:d000::5]:43200` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"fd07:b51a:cc66:d000::5"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"fd07:b51a:cc66:d000::5"`<br>`the address against the client socket's` = `"the same"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `apache-fpm-unix-fpm-8.6` | `tcp://[fd07:b51a:cc66:d000::13]:80` | `[fd07:b51a:cc66:d000::13]:33140` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"fd07:b51a:cc66:d000::13"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"fd07:b51a:cc66:d000::13"`<br>`the address against the client socket's` = `"the same"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `apache-mod-php-8.5` | `tcp://[{global}]:80` |  | no response, `the container has no such address` | no |  |
| `apache-mod-php-8.6` | `tcp://[{global}]:80` |  | no response, `the container has no such address` | no |  |
| `apache-mod-php-ipv6-8.5` | `tcp://[fd07:b51a:cc66:d000::4]:80` | `[fd07:b51a:cc66:d000::4]:47828` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"fd07:b51a:cc66:d000::4"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"fd07:b51a:cc66:d000::4"`<br>`the address against the client socket's` = `"the same"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `apache-mod-php-ipv6-8.6` | `tcp://[fd07:b51a:cc66:d000::12]:80` | `[fd07:b51a:cc66:d000::12]:41844` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"fd07:b51a:cc66:d000::12"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"fd07:b51a:cc66:d000::12"`<br>`the address against the client socket's` = `"the same"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `frankenphp-classic-8.5` | `tcp://[{global}]:80` |  | no response, `the container has no such address` | no |  |
| `frankenphp-classic-8.6` | `tcp://[{global}]:80` |  | no response, `the container has no such address` | no |  |
| `frankenphp-classic-unix-8.5` | `tcp://[fd07:b51a:cc66:d000::f]:80` | `[fd07:b51a:cc66:d000::f]:51974` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"fd07:b51a:cc66:d000::f"`<br>`$_SERVER['REMOTE_HOST']` = `"fd07:b51a:cc66:d000::f"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"fd07:b51a:cc66:d000::f"`<br>`the address against the client socket's` = `"the same"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `frankenphp-classic-unix-8.6` | `tcp://[fd07:b51a:cc66:d000::14]:80` | `[fd07:b51a:cc66:d000::14]:42990` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"fd07:b51a:cc66:d000::14"`<br>`$_SERVER['REMOTE_HOST']` = `"fd07:b51a:cc66:d000::14"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"fd07:b51a:cc66:d000::14"`<br>`the address against the client socket's` = `"the same"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `frankenphp-worker-8.5` | `tcp://[{global}]:80` |  | no response, `the container has no such address` | no |  |
| `frankenphp-worker-8.6` | `tcp://[{global}]:80` |  | no response, `the container has no such address` | no |  |
| `frankenphp-worker-unix-8.5` | `tcp://[fd07:b51a:cc66:d000::a]:80` | `[fd07:b51a:cc66:d000::a]:55650` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"fd07:b51a:cc66:d000::a"`<br>`$_SERVER['REMOTE_HOST']` = `"fd07:b51a:cc66:d000::a"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"fd07:b51a:cc66:d000::a"`<br>`the address against the client socket's` = `"the same"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `frankenphp-worker-unix-8.6` | `tcp://[fd07:b51a:cc66:d000::15]:80` | `[fd07:b51a:cc66:d000::15]:48344` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"fd07:b51a:cc66:d000::15"`<br>`$_SERVER['REMOTE_HOST']` = `"fd07:b51a:cc66:d000::15"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"fd07:b51a:cc66:d000::15"`<br>`the address against the client socket's` = `"the same"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `nginx-fpm-8.5` | `tcp://[{global}]:80` |  | no response, `the container has no such address` | no |  |
| `nginx-fpm-8.6` | `tcp://[{global}]:80` |  | no response, `the container has no such address` | no |  |
| `nginx-fpm-listeners-8.5` | `tcp://[fd07:b51a:cc66:d000::d]:80` | `[fd07:b51a:cc66:d000::d]:38834` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"fd07:b51a:cc66:d000::d"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"fd07:b51a:cc66:d000::d"`<br>`the address against the client socket's` = `"the same"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `nginx-fpm-listeners-8.6` | `tcp://[fd07:b51a:cc66:d000::c]:80` | `[fd07:b51a:cc66:d000::c]:52948` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"fd07:b51a:cc66:d000::c"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"fd07:b51a:cc66:d000::c"`<br>`the address against the client socket's` = `"the same"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `nginx-fpm-unix-fpm-8.5` | `tcp://[fd07:b51a:cc66:d000::b]:80` | `[fd07:b51a:cc66:d000::b]:42908` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"fd07:b51a:cc66:d000::b"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"fd07:b51a:cc66:d000::b"`<br>`the address against the client socket's` = `"the same"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `nginx-fpm-unix-fpm-8.6` | `tcp://[fd07:b51a:cc66:d000::2]:80` | `[fd07:b51a:cc66:d000::2]:43604` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"fd07:b51a:cc66:d000::2"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"fd07:b51a:cc66:d000::2"`<br>`the address against the client socket's` = `"the same"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `php-builtin-8.5` | `tcp://[{global}]:80` |  | no response, `the container has no such address` | no |  |
| `php-builtin-8.6` | `tcp://[{global}]:80` |  | no response, `the container has no such address` | no |  |
| `php-builtin-ipv6-8.5` | `tcp://[fd07:b51a:cc66:d000::3]:80` | `[fd07:b51a:cc66:d000::3]:37918` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"fd07:b51a:cc66:d000::3"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"fd07:b51a:cc66:d000::3"`<br>`the address against the client socket's` = `"the same"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `php-builtin-ipv6-8.6` | `tcp://[fd07:b51a:cc66:d000::7]:80` | `[fd07:b51a:cc66:d000::7]:58818` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"fd07:b51a:cc66:d000::7"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"fd07:b51a:cc66:d000::7"`<br>`the address against the client socket's` = `"the same"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `roadrunner-8.5` | `tcp://[{global}]:80` |  | no response, `the container has no such address` | no |  |
| `roadrunner-8.6` | `tcp://[{global}]:80` |  | no response, `the container has no such address` | no |  |
| `roadrunner-ipv6-8.5` | `tcp://[fd07:b51a:cc66:d000::8]:80` | `[fd07:b51a:cc66:d000::8]:48878` | `HTTP/1.1 200 OK` | yes | `payload remote_addr` = `"fd07:b51a:cc66:d000::8"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"fd07:b51a:cc66:d000::8"`<br>`the address against the client socket's` = `"the same"`<br>`the port` = `"absent"`<br>`the port against the client socket's` = `"no port"` |
| `roadrunner-ipv6-8.6` | `tcp://[fd07:b51a:cc66:d000::6]:80` | `[fd07:b51a:cc66:d000::6]:48326` | `HTTP/1.1 200 OK` | yes | `payload remote_addr` = `"fd07:b51a:cc66:d000::6"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"fd07:b51a:cc66:d000::6"`<br>`the address against the client socket's` = `"the same"`<br>`the port` = `"absent"`<br>`the port against the client socket's` = `"no port"` |
| `roadrunner-unix-8.5` | `tcp://[fd07:b51a:cc66:d000::9]:80` |  | no response, `Connection refused` | no |  |
| `roadrunner-unix-8.6` | `tcp://[fd07:b51a:cc66:d000::11]:80` |  | no response, `Connection refused` | no |  |

### Results for `ipv6-link-local`

| Service | Sent to | Client socket | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- | --- | --- |
| `apache-fpm-8.5` | `tcp://[{link-local}]:80` |  | no response, `the container has no such address` | no |  |
| `apache-fpm-8.6` | `tcp://[{link-local}]:80` |  | no response, `the container has no such address` | no |  |
| `apache-fpm-ipv6-8.5` | `tcp://[fe80::78fe:71ff:fe9f:621%eth0]:80` | `[fe80::78fe:71ff:fe9f:621]:55708` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"fe80::78fe:71ff:fe9f:621%eth0"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `false`<br>`the address against the client socket's` = `"the same, then a zone"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `apache-fpm-ipv6-8.6` | `tcp://[fe80::b0d1:68ff:fe8a:ee1a%eth0]:80` | `[fe80::b0d1:68ff:fe8a:ee1a]:55150` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"fe80::b0d1:68ff:fe8a:ee1a%eth0"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `false`<br>`the address against the client socket's` = `"the same, then a zone"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `apache-fpm-unix-fpm-8.5` | `tcp://[fe80::b017:40ff:fe1b:1786%eth0]:80` | `[fe80::b017:40ff:fe1b:1786]:40386` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"fe80::b017:40ff:fe1b:1786%eth0"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `false`<br>`the address against the client socket's` = `"the same, then a zone"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `apache-fpm-unix-fpm-8.6` | `tcp://[fe80::fcf0:b7ff:fe8a:bbcf%eth0]:80` | `[fe80::fcf0:b7ff:fe8a:bbcf]:42410` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"fe80::fcf0:b7ff:fe8a:bbcf%eth0"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `false`<br>`the address against the client socket's` = `"the same, then a zone"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `apache-mod-php-8.5` | `tcp://[{link-local}]:80` |  | no response, `the container has no such address` | no |  |
| `apache-mod-php-8.6` | `tcp://[{link-local}]:80` |  | no response, `the container has no such address` | no |  |
| `apache-mod-php-ipv6-8.5` | `tcp://[fe80::a46d:c0ff:fe59:fb60%eth0]:80` | `[fe80::a46d:c0ff:fe59:fb60]:58480` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"fe80::a46d:c0ff:fe59:fb60%eth0"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `false`<br>`the address against the client socket's` = `"the same, then a zone"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `apache-mod-php-ipv6-8.6` | `tcp://[fe80::fcc8:5ff:fe26:9801%eth0]:80` | `[fe80::fcc8:5ff:fe26:9801]:50346` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"fe80::fcc8:5ff:fe26:9801%eth0"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `false`<br>`the address against the client socket's` = `"the same, then a zone"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `frankenphp-classic-8.5` | `tcp://[{link-local}]:80` |  | no response, `the container has no such address` | no |  |
| `frankenphp-classic-8.6` | `tcp://[{link-local}]:80` |  | no response, `the container has no such address` | no |  |
| `frankenphp-classic-unix-8.5` | `tcp://[fe80::1451:d4ff:fef0:e150%eth0]:80` | `[fe80::1451:d4ff:fef0:e150]:48980` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"fe80::1451:d4ff:fef0:e150%eth0"`<br>`$_SERVER['REMOTE_HOST']` = `"fe80::1451:d4ff:fef0:e150%eth0"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `false`<br>`the address against the client socket's` = `"the same, then a zone"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `frankenphp-classic-unix-8.6` | `tcp://[fe80::4847:65ff:fedc:8110%eth0]:80` | `[fe80::4847:65ff:fedc:8110]:44118` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"fe80::4847:65ff:fedc:8110%eth0"`<br>`$_SERVER['REMOTE_HOST']` = `"fe80::4847:65ff:fedc:8110%eth0"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `false`<br>`the address against the client socket's` = `"the same, then a zone"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `frankenphp-worker-8.5` | `tcp://[{link-local}]:80` |  | no response, `the container has no such address` | no |  |
| `frankenphp-worker-8.6` | `tcp://[{link-local}]:80` |  | no response, `the container has no such address` | no |  |
| `frankenphp-worker-unix-8.5` | `tcp://[fe80::2c02:dff:fe58:9ce8%eth0]:80` | `[fe80::2c02:dff:fe58:9ce8]:35874` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"fe80::2c02:dff:fe58:9ce8%eth0"`<br>`$_SERVER['REMOTE_HOST']` = `"fe80::2c02:dff:fe58:9ce8%eth0"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `false`<br>`the address against the client socket's` = `"the same, then a zone"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `frankenphp-worker-unix-8.6` | `tcp://[fe80::c03f:dfff:fede:3543%eth0]:80` | `[fe80::c03f:dfff:fede:3543]:51910` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"fe80::c03f:dfff:fede:3543%eth0"`<br>`$_SERVER['REMOTE_HOST']` = `"fe80::c03f:dfff:fede:3543%eth0"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `false`<br>`the address against the client socket's` = `"the same, then a zone"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `nginx-fpm-8.5` | `tcp://[{link-local}]:80` |  | no response, `the container has no such address` | no |  |
| `nginx-fpm-8.6` | `tcp://[{link-local}]:80` |  | no response, `the container has no such address` | no |  |
| `nginx-fpm-listeners-8.5` | `tcp://[fe80::4c9a:29ff:fe9a:e56%eth0]:80` | `[fe80::4c9a:29ff:fe9a:e56]:55634` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"fe80::4c9a:29ff:fe9a:e56"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"fe80::4c9a:29ff:fe9a:e56"`<br>`the address against the client socket's` = `"the same"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `nginx-fpm-listeners-8.6` | `tcp://[fe80::d0f1:1bff:fec5:15c8%eth0]:80` | `[fe80::d0f1:1bff:fec5:15c8]:53006` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"fe80::d0f1:1bff:fec5:15c8"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"fe80::d0f1:1bff:fec5:15c8"`<br>`the address against the client socket's` = `"the same"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `nginx-fpm-unix-fpm-8.5` | `tcp://[fe80::d491:62ff:fe0c:a82e%eth0]:80` | `[fe80::d491:62ff:fe0c:a82e]:56460` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"fe80::d491:62ff:fe0c:a82e"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"fe80::d491:62ff:fe0c:a82e"`<br>`the address against the client socket's` = `"the same"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `nginx-fpm-unix-fpm-8.6` | `tcp://[fe80::78e0:2fff:fe47:4f05%eth0]:80` | `[fe80::78e0:2fff:fe47:4f05]:49600` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"fe80::78e0:2fff:fe47:4f05"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"fe80::78e0:2fff:fe47:4f05"`<br>`the address against the client socket's` = `"the same"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `php-builtin-8.5` | `tcp://[{link-local}]:80` |  | no response, `the container has no such address` | no |  |
| `php-builtin-8.6` | `tcp://[{link-local}]:80` |  | no response, `the container has no such address` | no |  |
| `php-builtin-ipv6-8.5` | `tcp://[fe80::b06c:e4ff:fe68:b299%eth0]:80` | `[fe80::b06c:e4ff:fe68:b299]:40372` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"fe80::b06c:e4ff:fe68:b299"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"fe80::b06c:e4ff:fe68:b299"`<br>`the address against the client socket's` = `"the same"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `php-builtin-ipv6-8.6` | `tcp://[fe80::f474:66ff:fe0e:8ad3%eth0]:80` | `[fe80::f474:66ff:fe0e:8ad3]:35576` | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"fe80::f474:66ff:fe0e:8ad3"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `"fe80::f474:66ff:fe0e:8ad3"`<br>`the address against the client socket's` = `"the same"`<br>`the port` = `"a string, from 1 to 65535"`<br>`the port against the client socket's` = `"the same"` |
| `roadrunner-8.5` | `tcp://[{link-local}]:80` |  | no response, `the container has no such address` | no |  |
| `roadrunner-8.6` | `tcp://[{link-local}]:80` |  | no response, `the container has no such address` | no |  |
| `roadrunner-ipv6-8.5` | `tcp://[fe80::a8d0:75ff:fea6:28f3%eth0]:80` | `[fe80::a8d0:75ff:fea6:28f3]:60116` | `HTTP/1.1 200 OK` | yes | `payload remote_addr` = `"fe80::a8d0:75ff:fea6:28f3%eth0"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `false`<br>`the address against the client socket's` = `"the same, then a zone"`<br>`the port` = `"absent"`<br>`the port against the client socket's` = `"no port"` |
| `roadrunner-ipv6-8.6` | `tcp://[fe80::d4fc:6dff:fe58:5b07%eth0]:80` | `[fe80::d4fc:6dff:fe58:5b07]:34906` | `HTTP/1.1 200 OK` | yes | `payload remote_addr` = `"fe80::d4fc:6dff:fe58:5b07%eth0"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `false`<br>`the address against the client socket's` = `"the same, then a zone"`<br>`the port` = `"absent"`<br>`the port against the client socket's` = `"no port"` |
| `roadrunner-unix-8.5` | `tcp://[fe80::94f4:5bff:feb9:4511%eth0]:80` |  | no response, `Connection refused` | no |  |
| `roadrunner-unix-8.6` | `tcp://[fe80::2081:e9ff:fe74:b6fa%eth0]:80` |  | no response, `Connection refused` | no |  |

### Results for `unix-socket`

| Service | Sent to | Client socket | Response | PHP ran | What PHP was handed |
| --- | --- | --- | --- | --- | --- |
| `apache-fpm-8.5` | `unix:///run/research/http.sock` |  | no response, `No such file or directory` | no |  |
| `apache-fpm-8.6` | `unix:///run/research/http.sock` |  | no response, `No such file or directory` | no |  |
| `apache-fpm-ipv6-8.5` | `unix:///run/research/http.sock` |  | no response, `No such file or directory` | no |  |
| `apache-fpm-ipv6-8.6` | `unix:///run/research/http.sock` |  | no response, `No such file or directory` | no |  |
| `apache-fpm-unix-fpm-8.5` | `unix:///run/research/http.sock` |  | no response, `No such file or directory` | no |  |
| `apache-fpm-unix-fpm-8.6` | `unix:///run/research/http.sock` |  | no response, `No such file or directory` | no |  |
| `apache-mod-php-8.5` | `unix:///run/research/http.sock` |  | no response, `No such file or directory` | no |  |
| `apache-mod-php-8.6` | `unix:///run/research/http.sock` |  | no response, `No such file or directory` | no |  |
| `apache-mod-php-ipv6-8.5` | `unix:///run/research/http.sock` |  | no response, `No such file or directory` | no |  |
| `apache-mod-php-ipv6-8.6` | `unix:///run/research/http.sock` |  | no response, `No such file or directory` | no |  |
| `frankenphp-classic-8.5` | `unix:///run/research/http.sock` |  | no response, `No such file or directory` | no |  |
| `frankenphp-classic-8.6` | `unix:///run/research/http.sock` |  | no response, `No such file or directory` | no |  |
| `frankenphp-classic-unix-8.5` | `unix:///run/research/http.sock` | no name | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"@"`<br>`$_SERVER['REMOTE_HOST']` = `"@"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `false`<br>`the address against the client socket's` = `"the client socket has no name"`<br>`the port` = `"a string, empty"`<br>`the port against the client socket's` = `"the client socket has no name"` |
| `frankenphp-classic-unix-8.6` | `unix:///run/research/http.sock` | no name | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"@"`<br>`$_SERVER['REMOTE_HOST']` = `"@"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `false`<br>`the address against the client socket's` = `"the client socket has no name"`<br>`the port` = `"a string, empty"`<br>`the port against the client socket's` = `"the client socket has no name"` |
| `frankenphp-worker-8.5` | `unix:///run/research/http.sock` |  | no response, `No such file or directory` | no |  |
| `frankenphp-worker-8.6` | `unix:///run/research/http.sock` |  | no response, `No such file or directory` | no |  |
| `frankenphp-worker-unix-8.5` | `unix:///run/research/http.sock` | no name | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"@"`<br>`$_SERVER['REMOTE_HOST']` = `"@"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `false`<br>`the address against the client socket's` = `"the client socket has no name"`<br>`the port` = `"a string, empty"`<br>`the port against the client socket's` = `"the client socket has no name"` |
| `frankenphp-worker-unix-8.6` | `unix:///run/research/http.sock` | no name | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"@"`<br>`$_SERVER['REMOTE_HOST']` = `"@"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `false`<br>`the address against the client socket's` = `"the client socket has no name"`<br>`the port` = `"a string, empty"`<br>`the port against the client socket's` = `"the client socket has no name"` |
| `nginx-fpm-8.5` | `unix:///run/research/http.sock` |  | no response, `No such file or directory` | no |  |
| `nginx-fpm-8.6` | `unix:///run/research/http.sock` |  | no response, `No such file or directory` | no |  |
| `nginx-fpm-listeners-8.5` | `unix:///run/research/http.sock` | no name | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"unix:"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `false`<br>`the address against the client socket's` = `"the client socket has no name"`<br>`the port` = `"a string, empty"`<br>`the port against the client socket's` = `"the client socket has no name"` |
| `nginx-fpm-listeners-8.6` | `unix:///run/research/http.sock` | no name | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"unix:"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `false`<br>`the address against the client socket's` = `"the client socket has no name"`<br>`the port` = `"a string, empty"`<br>`the port against the client socket's` = `"the client socket has no name"` |
| `nginx-fpm-unix-fpm-8.5` | `unix:///run/research/http.sock` | no name | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"unix:"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `false`<br>`the address against the client socket's` = `"the client socket has no name"`<br>`the port` = `"a string, empty"`<br>`the port against the client socket's` = `"the client socket has no name"` |
| `nginx-fpm-unix-fpm-8.6` | `unix:///run/research/http.sock` | no name | `HTTP/1.1 200 OK` | yes | `$_SERVER['REMOTE_ADDR']` = `"unix:"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `false`<br>`the address against the client socket's` = `"the client socket has no name"`<br>`the port` = `"a string, empty"`<br>`the port against the client socket's` = `"the client socket has no name"` |
| `php-builtin-8.5` | `unix:///run/research/http.sock` |  | no response, `No such file or directory` | no |  |
| `php-builtin-8.6` | `unix:///run/research/http.sock` |  | no response, `No such file or directory` | no |  |
| `php-builtin-ipv6-8.5` | `unix:///run/research/http.sock` |  | no response, `No such file or directory` | no |  |
| `php-builtin-ipv6-8.6` | `unix:///run/research/http.sock` |  | no response, `No such file or directory` | no |  |
| `roadrunner-8.5` | `unix:///run/research/http.sock` |  | no response, `No such file or directory` | no |  |
| `roadrunner-8.6` | `unix:///run/research/http.sock` |  | no response, `No such file or directory` | no |  |
| `roadrunner-ipv6-8.5` | `unix:///run/research/http.sock` |  | no response, `No such file or directory` | no |  |
| `roadrunner-ipv6-8.6` | `unix:///run/research/http.sock` |  | no response, `No such file or directory` | no |  |
| `roadrunner-unix-8.5` | `unix:///run/research/http.sock` | no name | `HTTP/1.1 200 OK` | yes | `payload remote_addr` = `"@"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `false`<br>`the address against the client socket's` = `"the client socket has no name"`<br>`the port` = `"absent"`<br>`the port against the client socket's` = `"no port"` |
| `roadrunner-unix-8.6` | `unix:///run/research/http.sock` | no name | `HTTP/1.1 200 OK` | yes | `payload remote_addr` = `"@"`<br>`filter_var() of the address with FILTER_VALIDATE_IP` = `false`<br>`the address against the client socket's` = `"the client socket has no name"`<br>`the port` = `"absent"`<br>`the port against the client socket's` = `"no port"` |

### Carried over or added

The second column is the worker script's own count of requests handled, for each request of this case in order. The third column lists every header PHP reported under a name the request did not contain, every body reported for a request sent without one, and any query, form, file or cookie values reported for a request that carried none. For headers, names are compared and values are not.

| Service | Worker request numbers | Reported but not sent |
| --- | --- | --- |
| `apache-fpm-8.5` | no worker script | nothing |
| `apache-fpm-8.6` | no worker script | nothing |
| `apache-fpm-ipv6-8.5` | no worker script | nothing |
| `apache-fpm-ipv6-8.6` | no worker script | nothing |
| `apache-fpm-unix-fpm-8.5` | no worker script | nothing |
| `apache-fpm-unix-fpm-8.6` | no worker script | nothing |
| `apache-mod-php-8.5` | no worker script | nothing |
| `apache-mod-php-8.6` | no worker script | nothing |
| `apache-mod-php-ipv6-8.5` | no worker script | nothing |
| `apache-mod-php-ipv6-8.6` | no worker script | nothing |
| `frankenphp-classic-8.5` | no worker script | nothing |
| `frankenphp-classic-8.6` | no worker script | nothing |
| `frankenphp-classic-unix-8.5` | no worker script | nothing |
| `frankenphp-classic-unix-8.6` | no worker script | nothing |
| `frankenphp-worker-8.5` | 26, 27, 28 | nothing |
| `frankenphp-worker-8.6` | 26, 27, 28 | nothing |
| `frankenphp-worker-unix-8.5` | 31, 32, 33, 34, 35, 36 | nothing |
| `frankenphp-worker-unix-8.6` | 31, 32, 33, 34, 35, 36 | nothing |
| `nginx-fpm-8.5` | no worker script | `getallheaders()['Content-Length']` = `""`<br>`getallheaders()['Content-Type']` = `""` |
| `nginx-fpm-8.6` | no worker script | `getallheaders()['Content-Length']` = `""`<br>`getallheaders()['Content-Type']` = `""` |
| `nginx-fpm-listeners-8.5` | no worker script | `getallheaders()['Content-Length']` = `""`<br>`getallheaders()['Content-Type']` = `""` |
| `nginx-fpm-listeners-8.6` | no worker script | `getallheaders()['Content-Length']` = `""`<br>`getallheaders()['Content-Type']` = `""` |
| `nginx-fpm-unix-fpm-8.5` | no worker script | `getallheaders()['Content-Length']` = `""`<br>`getallheaders()['Content-Type']` = `""` |
| `nginx-fpm-unix-fpm-8.6` | no worker script | `getallheaders()['Content-Length']` = `""`<br>`getallheaders()['Content-Type']` = `""` |
| `php-builtin-8.5` | no worker script | nothing |
| `php-builtin-8.6` | no worker script | nothing |
| `php-builtin-ipv6-8.5` | no worker script | nothing |
| `php-builtin-ipv6-8.6` | no worker script | nothing |
| `roadrunner-8.5` | 22, 23 | nothing |
| `roadrunner-8.6` | 21, 22 | nothing |
| `roadrunner-ipv6-8.5` | 26, 27, 28, 29, 30 | nothing |
| `roadrunner-ipv6-8.6` | 26, 27, 28, 29, 30 | nothing |
| `roadrunner-unix-8.5` | 11, 12 | nothing |
| `roadrunner-unix-8.6` | 11, 12 | nothing |

<!-- /results -->

## What the results show

For every request, PHP 8.5.13 and PHP 8.6.0 gave the same response and held the same values on every kind of
target, apart from each container's own addresses and ports. A target is named below without its PHP version,
and stands for both.

**Where each target answered.**

| Request | Reached PHP on | Did not connect on |
| --- | --- | --- |
| `ipv4-loopback` | Every target but one | `roadrunner-unix`, which refused the connection |
| `ipv6-loopback` | The four FrankenPHP kinds of target, and the seven other kinds on the network with IPv6 that are not `roadrunner-unix` | `php-builtin`, `nginx-fpm`, `apache-mod-php`, `apache-fpm`, `roadrunner` and `roadrunner-unix`, which refused the connection |
| `ipv6-unique-local` and `ipv6-link-local` | The nine kinds on the network with IPv6 other than `roadrunner-unix` | The seven servers on the network without IPv6, whose containers have no such address, and `roadrunner-unix`, which refused the connection |
| `unix-socket` | `nginx-fpm-listeners`, `nginx-fpm-unix-fpm`, `frankenphp-classic-unix`, `frankenphp-worker-unix` and `roadrunner-unix` | The other 12 kinds, where the socket does not exist |

- Apache refused `::1` on the network without IPv6 and answered on it on the network with IPv6. Its
  configuration is the same on both.
- FrankenPHP answered on `::1` on both networks.

**The address.** Each cell is what PHP held as the client's address. "The address" is the address of the
client's socket, with no brackets and no port.

| Server | IPv4 loopback | IPv6 loopback and unique local | IPv6 link-local | Unix socket |
| --- | --- | --- | --- | --- |
| PHP's built-in server | The address on `0.0.0.0:80`. `::ffff:127.0.0.1` on `[::]:80`. | The address | The address, without a zone | No target |
| nginx with PHP-FPM | The address | The address | The address, without a zone | `unix:` |
| Apache with mod_php | The address | The address | The address, then `%eth0` | No target |
| Apache with PHP-FPM | The address | The address | The address, then `%eth0` | No target |
| FrankenPHP, in both modes | The address | The address | The address, then `%eth0` | `@` |
| RoadRunner | The address | The address | The address, then `%eth0` | `@` |

- `roadrunner-ipv6` listens on `[::]:80` as `php-builtin-ipv6` does, and held `127.0.0.1` for `ipv4-loopback`.
- FrankenPHP also set `$_SERVER['REMOTE_HOST']`, to the value of `REMOTE_ADDR`, in every request. No other
  server set it.
- No address had brackets or a port attached. No address was an empty string or the path of a socket. Every
  report from the six servers other than RoadRunner had `$_SERVER['REMOTE_ADDR']`.

**`filter_var()` with `FILTER_VALIDATE_IP`.**

- It returned `false` for every address with a zone. Those are the addresses of `ipv6-link-local` on
  `apache-mod-php-ipv6`, `apache-fpm-ipv6`, `apache-fpm-unix-fpm`, `frankenphp-classic-unix`,
  `frankenphp-worker-unix` and `roadrunner-ipv6`.
- It returned `false` for `unix:` and for `@`, which is every address held for a request over the Unix socket.
- It returned the address in every other report, `::ffff:127.0.0.1` included.

**The port.**

- Over TCP, `$_SERVER['REMOTE_PORT']` was a string of digits from 1 to 65535 on the six servers other than
  RoadRunner. In every request sent from inside the container it was the port of the client's socket.
- Over the Unix socket, `$_SERVER['REMOTE_PORT']` was an empty string on nginx and on FrankenPHP.
- RoadRunner handed PHP no port, over TCP or over the Unix socket.
- No report had `REMOTE_PORT` as an integer or as zero. No report from the six servers other than RoadRunner
  lacked it.

**PHP-FPM on a Unix socket.** `nginx-fpm-unix-fpm` gave what `nginx-fpm-listeners` gave for every request, and
`apache-fpm-unix-fpm` gave what `apache-fpm-ipv6` gave. The addresses that belong to each container and the
ports are set aside in that comparison.

**Through the published port.** For `baseline`, every target but two kinds held the IPv4 address of its Docker
network's gateway, `192.168.164.1` on the network without IPv6 and `192.168.165.1` on the network with it.
`php-builtin-ipv6` held `::ffff:192.168.165.1`. `roadrunner-unix` held `@`, since its `baseline` went through
the Unix socket.

**Carried over or added.** Neither worker reported anything that the request did not contain. On the six nginx
targets, `getallheaders()` reported `Content-Type` and `Content-Length` with empty values, as in the other
cases.

**For the decision.**

- A check with `FILTER_VALIDATE_IP` accepted every address held for a connection over IPv4, over IPv6 loopback
  and over a unique local IPv6 address, on every server.
- The same check refused the address of a link-local IPv6 connection on Apache, FrankenPHP and RoadRunner,
  because of the zone. nginx and the built-in server held that address without the zone.
- The same check refused the address of every connection over a Unix socket. nginx held `unix:`, and FrankenPHP
  and RoadRunner held `@`.
- A port was from 1 to 65535 on every TCP connection where the server gave one. It was an empty string over a
  Unix socket on nginx and FrankenPHP. RoadRunner gave none.

## What was not tested

- A client on another machine or in another container. Every request but `baseline` came from the server's own
  container. `baseline` came through Docker's published port over IPv4, and on `roadrunner-unix` from the
  container through the Unix socket.
- An IPv6 address that is not loopback, unique local or link-local, such as a global unicast address.
- A client that binds its Unix socket to a path or to an abstract name before it connects.
- The built-in server and Apache on a Unix socket. By hand, `php -S unix:///tmp/x.sock` stopped with
  `Invalid address`, and Apache 2.4.71 refused `Listen unix:/tmp/h.sock` with `Port must be specified`.
- A proxy in front of the server, a forwarded address in a header, the PROXY protocol, and a module that
  replaces the address, such as nginx's `realip` or Apache's `mod_remoteip`.
- nginx with one listener for both families, `listen [::]:80 ipv6only=off`.
- TLS, HTTP/2 and HTTP/3.
- An operating system other than Linux, and a zone that is a number and not the name of an interface.
- The `REMOTE_ADDR` that RoadRunner's own PHP packages build from the context. The case reads the context.
- Why a server holds the form it holds, and why Apache did not answer on `::1` on the network without IPv6.