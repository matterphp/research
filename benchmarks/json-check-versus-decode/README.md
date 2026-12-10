# json-check-versus-decode

## The question

How long does `json_validate()` take against `json_decode()` on the same text, and how much memory does the
decoded data hold against the size of the text?

## Why it matters

The `matter/http` component could read a JSON request body lazily. It would check the body with
`json_validate()` when the request arrives, and decode it with `json_decode()` only when the body is first read.
That costs a check on every request and saves a decode on the requests that never read the body. It saves time
only when the check costs less than the decode times the share of requests that never read the body. The answer
gives the cost of the check against the decode, and what the decoded data costs in memory.

## Method

`run.php` runs `bench.php` in the two PHP CLI images, under three settings in each. No web server is involved.
The root README says [how a benchmark is timed](../../README.md#how-a-benchmark-works). [bench.php](bench.php)
holds the documents and the functions below, and [measure.php](../../lib/benchmarks/measure.php) holds the
timing and the reading of memory.

**Documents.** A document is JSON text of one shape and about one size. There are five shapes at five sizes
each. `bench.php` builds a text by adding items until it is at least 200, 10,000, 100,000, 1,000,000 or
4,000,000 bytes long. No text has white space between its tokens. The Documents table gives each length and the
SHA-1 of each text.

| Shape | What the text holds |
| --- | --- |
| `records` | An array of objects with seven fields each. The fields are an integer `id`, two strings, a boolean, a number with two decimal places, an array of two strings, and a date as a string. |
| `records with big ids` | The same records, where each `id` is an integer of 20 digits, which is above `PHP_INT_MAX`. |
| `flat` | One object. Each key is 9 characters long. The values alternate between a string of 12 characters and an integer. |
| `nested` | An array of chains. A chain is an object that holds an integer and the next object, 200 objects deep. In the smallest document a chain is 10 deep. |
| `strings` | An array of strings of 4,096 ASCII characters each, with no character that JSON escapes. The smallest document is one string of 200 characters. |

**What is timed.** Each document has 13 functions timed against each other in one comparison. Seven are on the
text as it is.

- An empty call, which is a function that returns `null`. It gives what the loop and the call cost. That time is
  not taken off the others.
- `json_validate()`.
- `json_decode()` four ways: as arrays and as objects, each with and without `JSON_BIGINT_AS_STRING`. Every
  decode has a depth of 512 and `JSON_THROW_ON_ERROR`.
- `json_validate()` then `json_decode()`, as arrays with `JSON_BIGINT_AS_STRING`.

Nothing keeps the result of a call, so the time of a decode includes freeing the decoded data.

**Memory.** The figures come from `memory_get_usage()` and `memory_get_peak_usage()` without `real_usage`. They
count the bytes PHP's allocator has handed out, and not the memory PHP has taken from the operating system.

- What the decoded data holds is the growth in use across one `json_decode()`, while its result is kept.
- A peak is the most that was in use during one call, above what was in use before it.
- The same two figures are taken for an empty call.

**Invalid text.** Each document is made invalid in two ways. One has a comma put in after its first byte, so the
error is near the start. The other loses its last byte, so the error is at the very end. Three functions are
timed on each, in the same comparison as the seven above.

- `json_validate()`, which returns `false`.
- `json_decode()` without `JSON_THROW_ON_ERROR`, which returns `null`.
- `json_decode()` with `JSON_THROW_ON_ERROR`, inside a `try` that catches the `JsonException`.

Both decodes are as arrays with `JSON_BIGINT_AS_STRING`. The time with `JSON_THROW_ON_ERROR` includes building
the exception and its stack trace, which is as deep as the benchmark's own calls. No `php.ini` is loaded, so
`zend.exception_ignore_args` is off and the trace holds arguments.

**Runs.** The Runs table lists the six runs and what each PHP process reported about itself. The host runs
macOS, so the containers run in a Linux virtual machine, on the kernel the table names. The PHP 8.5.13 image is
not a thread safe build and the PHP 8.6.0 image is, so a difference between the two versions can come from
either the version or the build.

## Results

<!-- results -->

Run on 2026-12-10 23:44 UTC with `php benchmarks/json-check-versus-decode/run.php`, on Apple M1 Max under Darwin 27.2.0. Everything measured is in [results.json](results.json).

### Runs

Each run is one PHP process in a container. The kernel is the one the container reported, which is not the host's where Docker runs in a virtual machine. The times of two runs are comparable only as far as the machine was doing the same work during both.

| Run | Service | Kernel | Architecture | CPUs | Thread safe | Debug build | Opcache | JIT | `memory_limit` |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| PHP 8.5.13, defaults | `bench-8.5` | `7.2.12-orbstack-00394-gbecdd6130068` | `aarch64` | 10 | no | no | off | off | `-1` |
| PHP 8.5.13, opcache | `bench-8.5` | `7.2.12-orbstack-00394-gbecdd6130068` | `aarch64` | 10 | no | no | on | off | `-1` |
| PHP 8.5.13, opcache and JIT | `bench-8.5` | `7.2.12-orbstack-00394-gbecdd6130068` | `aarch64` | 10 | no | no | on | on | `-1` |
| PHP 8.6.0, defaults | `bench-8.6` | `7.2.12-orbstack-00394-gbecdd6130068` | `aarch64` | 10 | yes | no | off | off | `-1` |
| PHP 8.6.0, opcache | `bench-8.6` | `7.2.12-orbstack-00394-gbecdd6130068` | `aarch64` | 10 | yes | no | on | off | `-1` |
| PHP 8.6.0, opcache and JIT | `bench-8.6` | `7.2.12-orbstack-00394-gbecdd6130068` | `aarch64` | 10 | yes | no | on | on | `-1` |

### Documents

Every run made the same documents. The SHA-1 is of the text.

| Document | SHA-1 |
| --- | --- |
| `records`, 276 bytes | `ae4d05b3f699038cd8cc919a7463d8a16b764135` |
| `records`, 10,003 bytes | `04770dd59998a2e4f76ba18f8851b007d26a4703` |
| `records`, 100,120 bytes | `ee33878aa702c7ff84865d06d9b9bee072ede354` |
| `records`, 1,000,075 bytes | `20ed0c535e1be12386df265a9922120246d4f0b0` |
| `records`, 4,000,094 bytes | `c77ad77ad585c760a0326df9dfcb345a9f6a801d` |
| `records with big ids`, 314 bytes | `21bd13c545585319b732b9063896f5abcb01242e` |
| `records with big ids`, 10,047 bytes | `b8616a07cb852acc8667a82dee80adfdac035057` |
| `records with big ids`, 100,109 bytes | `e5860f6fa1d3c4e8776791158eafdbc5dde6c3a0` |
| `records with big ids`, 1,000,035 bytes | `013acaea34e6c272faadc849a748fb2b809a09a4` |
| `records with big ids`, 4,000,017 bytes | `87099aefcce688a0359b23dc1224e3dcfa7bece6` |
| `flat`, 207 bytes | `3b4e921fd975ca83ac54c8036d08744fd3945c67` |
| `flat`, 10,010 bytes | `ea30162ee4f95235b57a9b8de48b14308797accc` |
| `flat`, 100,016 bytes | `9b9898977300362a9983973c5e00af2df1902d6b` |
| `flat`, 1,000,002 bytes | `eab110e8179f727abfa0a7216949f640cabea2dd` |
| `flat`, 4,000,022 bytes | `af69870a57a0d205a2541a07fec95fcee0cb0529` |
| `nested`, 393 bytes | `dd013f850cc17782faeaae878b45c18e056b53e0` |
| `nested`, 12,292 bytes | `87e12a2aa4ae50b72ee36dbf33f22577e6041002` |
| `nested`, 102,426 bytes | `7edf4ef3054b273916299b25edd6e5fbd216b619` |
| `nested`, 1,003,766 bytes | `b96ab75cdc8c3314ad3a3e9b4b34caddd2e807f0` |
| `nested`, 4,002,770 bytes | `0d26d3ad6b53046691984d36fd1d8d22d3c132fa` |
| `strings`, 204 bytes | `949626375867d449d4dc0aebe1d0bf6239415c1a` |
| `strings`, 12,298 bytes | `1ceeebc95443a8974c0d8eb0df75220d3b37d9c1` |
| `strings`, 102,476 bytes | `1232d0cc4aea2c3db9ca9f47b8d2acb66b96f43e` |
| `strings`, 1,000,157 bytes | `9749706a92cd00925ec44093f793aee8816193c6` |
| `strings`, 4,000,625 bytes | `bf61e74e8672237423b2e476eb62867c9ff97e24` |

### The check as a share of the decode

Each cell is the median time of `json_validate()` as a percentage of the median time of `json_decode()` as arrays with `JSON_BIGINT_AS_STRING`, in one run.

| Document | PHP 8.5.13, defaults | PHP 8.5.13, opcache | PHP 8.5.13, opcache and JIT | PHP 8.6.0, defaults | PHP 8.6.0, opcache | PHP 8.6.0, opcache and JIT |
| --- | --- | --- | --- | --- | --- | --- |
| `records`, 276 bytes | 88% | 88% | 89% | 84% | 83% | 84% |
| `records`, 10,003 bytes | 89% | 89% | 88% | 86% | 86% | 85% |
| `records`, 100,120 bytes | 86% | 88% | 88% | 85% | 84% | 85% |
| `records`, 1,000,075 bytes | 87% | 88% | 88% | 84% | 86% | 85% |
| `records`, 4,000,094 bytes | 86% | 84% | 85% | 81% | 82% | 82% |
| `records with big ids`, 314 bytes | 100% | 100% | 100% | 96% | 95% | 96% |
| `records with big ids`, 10,047 bytes | 100% | 100% | 100% | 96% | 98% | 98% |
| `records with big ids`, 100,109 bytes | 100% | 99% | 99% | 96% | 97% | 97% |
| `records with big ids`, 1,000,035 bytes | 100% | 100% | 100% | 95% | 97% | 97% |
| `records with big ids`, 4,000,017 bytes | 98% | 98% | 97% | 95% | 95% | 94% |
| `flat`, 207 bytes | 88% | 87% | 88% | 87% | 87% | 87% |
| `flat`, 10,010 bytes | 78% | 78% | 79% | 84% | 85% | 84% |
| `flat`, 100,016 bytes | 78% | 78% | 81% | 84% | 84% | 84% |
| `flat`, 1,000,002 bytes | 74% | 74% | 77% | 81% | 81% | 80% |
| `flat`, 4,000,022 bytes | 72% | 73% | 76% | 80% | 80% | 80% |
| `nested`, 393 bytes | 87% | 87% | 89% | 85% | 84% | 84% |
| `nested`, 12,292 bytes | 82% | 82% | 83% | 82% | 82% | 82% |
| `nested`, 102,426 bytes | 83% | 83% | 84% | 83% | 83% | 82% |
| `nested`, 1,003,766 bytes | 60% | 60% | 62% | 61% | 57% | 60% |
| `nested`, 4,002,770 bytes | 44% | 44% | 45% | 47% | 46% | 47% |
| `strings`, 204 bytes | 96% | 97% | 96% | 96% | 96% | 95% |
| `strings`, 12,298 bytes | 100% | 100% | 100% | 100% | 100% | 100% |
| `strings`, 102,476 bytes | 100% | 99% | 100% | 100% | 99% | 100% |
| `strings`, 1,000,157 bytes | 100% | 99% | 99% | 99% | 99% | 100% |
| `strings`, 4,000,625 bytes | 91% | 92% | 91% | 90% | 90% | 91% |

### The check as a share of the decode without `JSON_BIGINT_AS_STRING`

Each cell is the median time of `json_validate()` as a percentage of the median time of `json_decode()` as arrays without `JSON_BIGINT_AS_STRING`, in one run.

| Document | PHP 8.5.13, defaults | PHP 8.5.13, opcache | PHP 8.5.13, opcache and JIT | PHP 8.6.0, defaults | PHP 8.6.0, opcache | PHP 8.6.0, opcache and JIT |
| --- | --- | --- | --- | --- | --- | --- |
| `records`, 276 bytes | 88% | 88% | 89% | 84% | 83% | 83% |
| `records`, 10,003 bytes | 88% | 88% | 88% | 86% | 85% | 85% |
| `records`, 100,120 bytes | 88% | 88% | 88% | 84% | 84% | 85% |
| `records`, 1,000,075 bytes | 88% | 87% | 88% | 83% | 85% | 85% |
| `records`, 4,000,094 bytes | 83% | 83% | 83% | 81% | 81% | 81% |
| `records with big ids`, 314 bytes | 89% | 89% | 89% | 85% | 84% | 85% |
| `records with big ids`, 10,047 bytes | 90% | 90% | 89% | 86% | 86% | 87% |
| `records with big ids`, 100,109 bytes | 89% | 89% | 89% | 85% | 86% | 86% |
| `records with big ids`, 1,000,035 bytes | 88% | 88% | 88% | 83% | 85% | 85% |
| `records with big ids`, 4,000,017 bytes | 86% | 86% | 85% | 82% | 83% | 83% |
| `flat`, 207 bytes | 88% | 87% | 87% | 87% | 87% | 86% |
| `flat`, 10,010 bytes | 77% | 77% | 79% | 84% | 85% | 84% |
| `flat`, 100,016 bytes | 78% | 77% | 80% | 84% | 84% | 84% |
| `flat`, 1,000,002 bytes | 74% | 74% | 77% | 80% | 80% | 80% |
| `flat`, 4,000,022 bytes | 70% | 71% | 75% | 79% | 78% | 79% |
| `nested`, 393 bytes | 87% | 87% | 88% | 85% | 84% | 84% |
| `nested`, 12,292 bytes | 82% | 82% | 83% | 82% | 82% | 81% |
| `nested`, 102,426 bytes | 83% | 83% | 84% | 83% | 83% | 82% |
| `nested`, 1,003,766 bytes | 58% | 54% | 57% | 56% | 53% | 59% |
| `nested`, 4,002,770 bytes | 43% | 43% | 44% | 45% | 45% | 45% |
| `strings`, 204 bytes | 97% | 96% | 96% | 96% | 96% | 95% |
| `strings`, 12,298 bytes | 100% | 100% | 100% | 100% | 100% | 100% |
| `strings`, 102,476 bytes | 99% | 100% | 100% | 100% | 99% | 100% |
| `strings`, 1,000,157 bytes | 100% | 99% | 99% | 99% | 98% | 100% |
| `strings`, 4,000,625 bytes | 91% | 90% | 91% | 89% | 88% | 90% |

### The check then the decode as a share of the decode alone

Each cell is the median time of `json_validate()` then `json_decode()` as a percentage of the median time of that `json_decode()` alone, in one run. Both decode as arrays with `JSON_BIGINT_AS_STRING`.

| Document | PHP 8.5.13, defaults | PHP 8.5.13, opcache | PHP 8.5.13, opcache and JIT | PHP 8.6.0, defaults | PHP 8.6.0, opcache | PHP 8.6.0, opcache and JIT |
| --- | --- | --- | --- | --- | --- | --- |
| `records`, 276 bytes | 191% | 190% | 191% | 186% | 186% | 185% |
| `records`, 10,003 bytes | 188% | 189% | 189% | 189% | 187% | 187% |
| `records`, 100,120 bytes | 185% | 188% | 187% | 185% | 185% | 186% |
| `records`, 1,000,075 bytes | 189% | 187% | 188% | 184% | 186% | 185% |
| `records`, 4,000,094 bytes | 186% | 184% | 185% | 182% | 182% | 181% |
| `records with big ids`, 314 bytes | 202% | 204% | 203% | 198% | 197% | 199% |
| `records with big ids`, 10,047 bytes | 200% | 200% | 201% | 198% | 201% | 201% |
| `records with big ids`, 100,109 bytes | 200% | 199% | 199% | 196% | 199% | 197% |
| `records with big ids`, 1,000,035 bytes | 200% | 201% | 200% | 195% | 197% | 195% |
| `records with big ids`, 4,000,017 bytes | 200% | 198% | 199% | 196% | 195% | 198% |
| `flat`, 207 bytes | 187% | 187% | 190% | 186% | 186% | 187% |
| `flat`, 10,010 bytes | 178% | 178% | 180% | 185% | 185% | 184% |
| `flat`, 100,016 bytes | 178% | 181% | 180% | 184% | 184% | 184% |
| `flat`, 1,000,002 bytes | 174% | 175% | 178% | 181% | 180% | 181% |
| `flat`, 4,000,022 bytes | 174% | 173% | 176% | 181% | 181% | 181% |
| `nested`, 393 bytes | 188% | 188% | 190% | 187% | 185% | 185% |
| `nested`, 12,292 bytes | 183% | 182% | 182% | 182% | 182% | 182% |
| `nested`, 102,426 bytes | 183% | 183% | 184% | 183% | 183% | 182% |
| `nested`, 1,003,766 bytes | 162% | 163% | 164% | 161% | 157% | 161% |
| `nested`, 4,002,770 bytes | 148% | 146% | 148% | 150% | 149% | 150% |
| `strings`, 204 bytes | 194% | 193% | 197% | 193% | 193% | 195% |
| `strings`, 12,298 bytes | 200% | 199% | 200% | 200% | 199% | 200% |
| `strings`, 102,476 bytes | 200% | 199% | 200% | 199% | 200% | 200% |
| `strings`, 1,000,157 bytes | 199% | 199% | 199% | 200% | 200% | 199% |
| `strings`, 4,000,625 bytes | 192% | 193% | 192% | 191% | 191% | 193% |

### Times, PHP 8.5.13, defaults

Each cell is the median of 30 samples, then the least and the greatest sample. The four columns of `json_decode()` give how it decoded.

| Document | An empty call | `json_validate()` | `json_decode()`, arrays | `json_decode()`, arrays, big integers as strings | `json_decode()`, objects | `json_decode()`, objects, big integers as strings | `json_validate()` then `json_decode()` |
| --- | --- | --- | --- | --- | --- | --- | --- |
| `records`, 276 bytes | 13.4 ns (13.1 to 14.5) | 1.18 µs (1.15 to 1.24) | 1.34 µs (1.31 to 1.42) | 1.34 µs (1.31 to 1.48) | 1.45 µs (1.40 to 1.54) | 1.43 µs (1.40 to 1.51) | 2.56 µs (2.48 to 2.69) |
| `records`, 10,003 bytes | 13.2 ns (13.1 to 17.6) | 39.7 µs (39.0 to 42.5) | 45.0 µs (44.2 to 48.2) | 44.7 µs (44.0 to 47.3) | 47.9 µs (47.4 to 57.9) | 48.1 µs (47.6 to 51.2) | 84.0 µs (83.3 to 90.4) |
| `records`, 100,120 bytes | 13.0 ns (12.8 to 15.3) | 391 µs (388 to 416) | 447 µs (442 to 514) | 454 µs (441 to 657) | 488 µs (477 to 530) | 484 µs (477 to 519) | 839 µs (830 to 903) |
| `records`, 1,000,075 bytes | 12.9 ns (12.8 to 14.5) | 3.88 ms (3.85 to 4.10) | 4.43 ms (4.40 to 4.78) | 4.44 ms (4.40 to 5.32) | 4.82 ms (4.74 to 5.42) | 4.80 ms (4.74 to 5.38) | 8.40 ms (8.25 to 9.50) |
| `records`, 4,000,094 bytes | 13.2 ns (13.1 to 15.4) | 15.5 ms (15.4 to 15.9) | 18.5 ms (17.9 to 19.3) | 18.1 ms (17.9 to 19.5) | 19.5 ms (19.3 to 20.6) | 19.4 ms (19.3 to 20.9) | 33.6 ms (33.4 to 37.3) |
| `records with big ids`, 314 bytes | 13.1 ns (13.1 to 14.1) | 1.33 µs (1.32 to 1.45) | 1.50 µs (1.47 to 1.61) | 1.33 µs (1.32 to 1.41) | 1.58 µs (1.57 to 1.66) | 1.42 µs (1.40 to 1.54) | 2.70 µs (2.67 to 2.89) |
| `records with big ids`, 10,047 bytes | 13.0 ns (12.8 to 13.7) | 40.2 µs (39.8 to 43.9) | 44.8 µs (44.4 to 48.6) | 40.1 µs (39.5 to 43.7) | 47.6 µs (47.1 to 53.3) | 42.8 µs (42.3 to 45.6) | 80.4 µs (79.7 to 83.6) |
| `records with big ids`, 100,109 bytes | 13.1 ns (13.1 to 15.1) | 398 µs (396 to 451) | 447 µs (444 to 525) | 398 µs (396 to 478) | 477 µs (474 to 595) | 428 µs (426 to 517) | 798 µs (792 to 932) |
| `records with big ids`, 1,000,035 bytes | 12.9 ns (12.8 to 13.9) | 4.01 ms (3.98 to 4.34) | 4.54 ms (4.48 to 4.90) | 4.00 ms (3.97 to 4.30) | 4.85 ms (4.78 to 5.29) | 4.31 ms (4.28 to 4.90) | 8.02 ms (7.95 to 8.85) |
| `records with big ids`, 4,000,017 bytes | 13.0 ns (12.9 to 13.2) | 16.1 ms (15.9 to 16.6) | 18.6 ms (18.3 to 19.4) | 16.4 ms (16.2 to 17.5) | 19.8 ms (19.5 to 21.9) | 17.7 ms (17.5 to 18.7) | 32.7 ms (32.2 to 34.2) |
| `flat`, 207 bytes | 12.9 ns (12.8 to 13.3) | 671 ns (669 to 689) | 766 ns (759 to 792) | 767 ns (754 to 808) | 802 ns (799 to 848) | 803 ns (792 to 849) | 1.44 µs (1.42 to 1.54) |
| `flat`, 10,010 bytes | 13.2 ns (13.0 to 13.9) | 27.7 µs (27.5 to 28.6) | 36.0 µs (35.3 to 37.8) | 35.6 µs (35.3 to 37.6) | 36.5 µs (36.0 to 37.5) | 36.3 µs (36.0 to 40.5) | 63.2 µs (62.9 to 114) |
| `flat`, 100,016 bytes | 13.1 ns (13.1 to 15.7) | 271 µs (269 to 293) | 348 µs (345 to 365) | 347 µs (346 to 367) | 352 µs (351 to 385) | 352 µs (351 to 368) | 618 µs (616 to 660) |
| `flat`, 1,000,002 bytes | 12.9 ns (12.8 to 13.4) | 2.67 ms (2.65 to 2.84) | 3.60 ms (3.56 to 4.07) | 3.60 ms (3.57 to 3.88) | 3.65 ms (3.62 to 4.05) | 3.63 ms (3.61 to 4.20) | 6.25 ms (6.22 to 7.01) |
| `flat`, 4,000,022 bytes | 13.0 ns (12.8 to 14.3) | 10.6 ms (10.5 to 11.4) | 15.1 ms (14.5 to 19.6) | 14.7 ms (14.5 to 17.2) | 14.9 ms (14.6 to 16.6) | 14.8 ms (14.6 to 17.4) | 25.6 ms (25.0 to 27.5) |
| `nested`, 393 bytes | 12.9 ns (12.8 to 14.0) | 2.63 µs (2.59 to 3.55) | 3.01 µs (2.99 to 5.50) | 3.01 µs (2.99 to 4.05) | 3.35 µs (3.33 to 3.70) | 3.35 µs (3.33 to 3.56) | 5.65 µs (5.63 to 5.96) |
| `nested`, 12,292 bytes | 13.1 ns (13.0 to 14.1) | 75.2 µs (74.7 to 78.8) | 91.3 µs (90.7 to 104) | 91.1 µs (90.8 to 99.2) | 107 µs (106 to 115) | 108 µs (107 to 116) | 167 µs (165 to 179) |
| `nested`, 102,426 bytes | 13.1 ns (13.0 to 13.8) | 623 µs (618 to 655) | 754 µs (751 to 823) | 754 µs (750 to 871) | 882 µs (879 to 1,109) | 882 µs (878 to 978) | 1.38 ms (1.37 to 1.55) |
| `nested`, 1,003,766 bytes | 12.9 ns (12.8 to 13.8) | 6.11 ms (6.04 to 6.38) | 10.6 ms (10.0 to 15.4) | 10.2 ms (9.95 to 13.8) | 11.1 ms (10.8 to 15.4) | 11.0 ms (10.8 to 14.9) | 16.5 ms (16.1 to 24.2) |
| `nested`, 4,002,770 bytes | 13.1 ns (13.1 to 14.1) | 24.4 ms (24.2 to 27.2) | 57.0 ms (54.8 to 60.1) | 55.9 ms (52.2 to 58.5) | 59.1 ms (56.5 to 62.5) | 59.1 ms (56.3 to 62.0) | 82.6 ms (80.1 to 85.6) |
| `strings`, 204 bytes | 12.9 ns (12.8 to 13.6) | 288 ns (287 to 304) | 298 ns (297 to 314) | 299 ns (297 to 321) | 298 ns (297 to 317) | 299 ns (297 to 319) | 580 ns (577 to 605) |
| `strings`, 12,298 bytes | 12.9 ns (12.8 to 13.9) | 12.0 µs (11.9 to 12.8) | 12.0 µs (11.9 to 12.2) | 12.0 µs (11.9 to 12.8) | 12.0 µs (11.9 to 12.8) | 12.0 µs (11.9 to 12.3) | 24.0 µs (23.9 to 24.7) |
| `strings`, 102,476 bytes | 12.9 ns (12.8 to 13.6) | 99.1 µs (98.8 to 102) | 99.7 µs (99.2 to 105) | 99.5 µs (99.2 to 106) | 99.6 µs (99.3 to 104) | 99.7 µs (99.3 to 106) | 199 µs (198 to 233) |
| `strings`, 1,000,157 bytes | 13.1 ns (13.1 to 14.0) | 969 µs (961 to 983) | 973 µs (970 to 1,056) | 973 µs (969 to 1,043) | 973 µs (970 to 1,018) | 973 µs (970 to 1,045) | 1.94 ms (1.93 to 2.07) |
| `strings`, 4,000,625 bytes | 13.1 ns (13.1 to 15.4) | 3.86 ms (3.85 to 4.34) | 4.27 ms (4.23 to 4.76) | 4.24 ms (4.21 to 4.69) | 4.25 ms (4.21 to 4.71) | 4.23 ms (4.21 to 4.83) | 8.12 ms (8.08 to 9.01) |

### Times, PHP 8.5.13, opcache

Each cell is the median of 30 samples, then the least and the greatest sample. The four columns of `json_decode()` give how it decoded.

| Document | An empty call | `json_validate()` | `json_decode()`, arrays | `json_decode()`, arrays, big integers as strings | `json_decode()`, objects | `json_decode()`, objects, big integers as strings | `json_validate()` then `json_decode()` |
| --- | --- | --- | --- | --- | --- | --- | --- |
| `records`, 276 bytes | 12.5 ns (12.5 to 12.9) | 1.16 µs (1.15 to 1.26) | 1.32 µs (1.30 to 1.39) | 1.32 µs (1.31 to 1.38) | 1.41 µs (1.40 to 1.51) | 1.41 µs (1.39 to 1.46) | 2.50 µs (2.47 to 2.58) |
| `records`, 10,003 bytes | 12.5 ns (12.5 to 12.9) | 39.3 µs (39.1 to 41.1) | 44.6 µs (44.1 to 46.5) | 44.4 µs (44.1 to 47.1) | 47.6 µs (47.5 to 50.4) | 47.7 µs (47.5 to 51.6) | 83.8 µs (83.2 to 86.8) |
| `records`, 100,120 bytes | 12.4 ns (12.3 to 13.4) | 390 µs (388 to 405) | 443 µs (441 to 483) | 443 µs (441 to 462) | 478 µs (476 to 518) | 479 µs (476 to 510) | 833 µs (829 to 880) |
| `records`, 1,000,075 bytes | 12.4 ns (12.3 to 22.4) | 3.89 ms (3.86 to 4.06) | 4.48 ms (4.39 to 5.15) | 4.43 ms (4.39 to 6.02) | 4.77 ms (4.74 to 4.98) | 4.76 ms (4.73 to 5.28) | 8.29 ms (8.25 to 10.3) |
| `records`, 4,000,094 bytes | 12.6 ns (12.5 to 13.4) | 15.6 ms (15.4 to 16.4) | 18.7 ms (17.9 to 25.1) | 18.5 ms (17.9 to 23.1) | 20.0 ms (19.3 to 23.8) | 20.0 ms (19.3 to 26.3) | 34.1 ms (33.5 to 38.9) |
| `records with big ids`, 314 bytes | 12.5 ns (12.5 to 15.3) | 1.33 µs (1.32 to 1.64) | 1.50 µs (1.47 to 1.85) | 1.33 µs (1.31 to 1.47) | 1.58 µs (1.56 to 1.76) | 1.42 µs (1.40 to 1.64) | 2.71 µs (2.66 to 3.44) |
| `records with big ids`, 10,047 bytes | 12.4 ns (12.3 to 13.3) | 40.0 µs (39.7 to 42.5) | 44.4 µs (44.1 to 46.2) | 39.8 µs (39.5 to 41.8) | 47.2 µs (46.8 to 48.9) | 42.5 µs (42.3 to 44.9) | 79.7 µs (79.4 to 93.3) |
| `records with big ids`, 100,109 bytes | 12.5 ns (12.5 to 13.3) | 397 µs (394 to 423) | 446 µs (443 to 482) | 399 µs (396 to 410) | 478 µs (475 to 521) | 428 µs (426 to 471) | 796 µs (791 to 848) |
| `records with big ids`, 1,000,035 bytes | 12.4 ns (12.3 to 13.0) | 3.99 ms (3.97 to 4.16) | 4.53 ms (4.48 to 4.97) | 4.00 ms (3.96 to 4.25) | 4.81 ms (4.78 to 5.17) | 4.32 ms (4.27 to 4.71) | 8.02 ms (7.93 to 8.41) |
| `records with big ids`, 4,000,017 bytes | 12.4 ns (12.4 to 13.2) | 16.1 ms (15.9 to 17.9) | 18.7 ms (18.3 to 22.1) | 16.4 ms (16.2 to 18.5) | 19.7 ms (19.5 to 22.2) | 17.8 ms (17.5 to 19.1) | 32.5 ms (32.2 to 33.8) |
| `flat`, 207 bytes | 12.4 ns (12.3 to 13.1) | 666 ns (660 to 679) | 766 ns (759 to 807) | 765 ns (756 to 798) | 803 ns (793 to 878) | 803 ns (797 to 835) | 1.43 µs (1.42 to 1.47) |
| `flat`, 10,010 bytes | 12.5 ns (12.5 to 13.2) | 27.5 µs (27.4 to 29.5) | 35.7 µs (35.3 to 38.0) | 35.5 µs (35.2 to 36.9) | 36.1 µs (35.9 to 38.9) | 36.1 µs (35.9 to 38.1) | 63.0 µs (62.7 to 68.1) |
| `flat`, 100,016 bytes | 12.6 ns (12.5 to 13.5) | 271 µs (269 to 292) | 352 µs (347 to 417) | 348 µs (346 to 400) | 355 µs (351 to 404) | 353 µs (350 to 448) | 631 µs (615 to 718) |
| `flat`, 1,000,002 bytes | 12.4 ns (12.3 to 13.0) | 2.67 ms (2.65 to 3.25) | 3.62 ms (3.56 to 4.07) | 3.59 ms (3.55 to 3.90) | 3.63 ms (3.61 to 3.84) | 3.64 ms (3.59 to 4.00) | 6.28 ms (6.22 to 6.95) |
| `flat`, 4,000,022 bytes | 12.4 ns (12.4 to 12.9) | 10.6 ms (10.5 to 11.1) | 14.9 ms (14.4 to 19.5) | 14.6 ms (14.3 to 16.8) | 14.7 ms (14.5 to 16.9) | 14.7 ms (14.5 to 15.9) | 25.2 ms (24.9 to 27.6) |
| `nested`, 393 bytes | 12.4 ns (12.3 to 14.5) | 2.62 µs (2.61 to 3.04) | 3.01 µs (2.98 to 4.27) | 3.01 µs (2.98 to 3.46) | 3.34 µs (3.33 to 5.15) | 3.35 µs (3.33 to 6.58) | 5.64 µs (5.61 to 7.63) |
| `nested`, 12,292 bytes | 12.5 ns (12.5 to 12.8) | 75.1 µs (74.9 to 76.9) | 91.4 µs (90.9 to 98.0) | 91.4 µs (90.9 to 94.8) | 107 µs (107 to 115) | 107 µs (106 to 112) | 166 µs (166 to 173) |
| `nested`, 102,426 bytes | 12.5 ns (12.5 to 13.2) | 623 µs (619 to 660) | 753 µs (749 to 892) | 752 µs (748 to 968) | 881 µs (876 to 1,049) | 881 µs (877 to 985) | 1.38 ms (1.37 to 1.65) |
| `nested`, 1,003,766 bytes | 12.4 ns (12.3 to 13.4) | 6.11 ms (6.04 to 6.66) | 11.3 ms (10.0 to 14.3) | 10.2 ms (9.94 to 14.1) | 11.0 ms (10.8 to 16.2) | 11.1 ms (10.8 to 14.7) | 16.7 ms (16.2 to 21.0) |
| `nested`, 4,002,770 bytes | 12.5 ns (12.5 to 13.6) | 24.5 ms (24.3 to 24.9) | 57.0 ms (54.5 to 60.4) | 55.8 ms (54.2 to 59.8) | 59.4 ms (57.1 to 62.6) | 58.8 ms (56.9 to 61.0) | 81.4 ms (78.5 to 86.3) |
| `strings`, 204 bytes | 12.6 ns (12.4 to 20.2) | 292 ns (284 to 526) | 305 ns (297 to 376) | 301 ns (297 to 504) | 300 ns (297 to 398) | 299 ns (297 to 615) | 580 ns (576 to 671) |
| `strings`, 12,298 bytes | 12.4 ns (12.3 to 28.4) | 12.0 µs (11.9 to 13.8) | 12.0 µs (11.9 to 12.8) | 12.0 µs (11.9 to 13.3) | 12.0 µs (11.9 to 13.5) | 12.0 µs (11.9 to 12.4) | 24.0 µs (23.9 to 26.3) |
| `strings`, 102,476 bytes | 12.4 ns (12.3 to 13.2) | 99.3 µs (98.9 to 113) | 99.8 µs (99.2 to 106) | 99.8 µs (99.2 to 105) | 99.7 µs (99.3 to 106) | 99.7 µs (99.2 to 106) | 199 µs (198 to 211) |
| `strings`, 1,000,157 bytes | 12.5 ns (12.5 to 13.4) | 967 µs (961 to 1,040) | 973 µs (970 to 1,050) | 974 µs (969 to 1,035) | 972 µs (969 to 1,061) | 973 µs (970 to 1,066) | 1.94 ms (1.93 to 2.10) |
| `strings`, 4,000,625 bytes | 12.5 ns (12.5 to 13.1) | 3.87 ms (3.85 to 4.80) | 4.29 ms (4.23 to 5.10) | 4.23 ms (4.21 to 4.74) | 4.24 ms (4.21 to 4.65) | 4.25 ms (4.21 to 4.84) | 8.17 ms (8.09 to 9.10) |

### Times, PHP 8.5.13, opcache and JIT

Each cell is the median of 30 samples, then the least and the greatest sample. The four columns of `json_decode()` give how it decoded.

| Document | An empty call | `json_validate()` | `json_decode()`, arrays | `json_decode()`, arrays, big integers as strings | `json_decode()`, objects | `json_decode()`, objects, big integers as strings | `json_validate()` then `json_decode()` |
| --- | --- | --- | --- | --- | --- | --- | --- |
| `records`, 276 bytes | 4.74 ns (4.71 to 4.96) | 1.16 µs (1.15 to 1.20) | 1.31 µs (1.30 to 1.41) | 1.31 µs (1.30 to 1.38) | 1.40 µs (1.39 to 1.49) | 1.41 µs (1.39 to 1.46) | 2.50 µs (2.47 to 2.71) |
| `records`, 10,003 bytes | 4.73 ns (4.71 to 5.66) | 39.6 µs (39.2 to 42.9) | 44.8 µs (44.2 to 49.1) | 44.8 µs (44.3 to 48.2) | 48.1 µs (47.6 to 51.8) | 48.2 µs (47.6 to 53.6) | 84.6 µs (83.9 to 101) |
| `records`, 100,120 bytes | 4.76 ns (4.70 to 5.00) | 392 µs (387 to 412) | 448 µs (441 to 468) | 446 µs (441 to 483) | 480 µs (476 to 511) | 479 µs (476 to 504) | 835 µs (831 to 895) |
| `records`, 1,000,075 bytes | 4.72 ns (4.70 to 5.07) | 3.88 ms (3.86 to 3.98) | 4.43 ms (4.40 to 4.82) | 4.43 ms (4.40 to 4.69) | 4.77 ms (4.74 to 5.37) | 4.78 ms (4.74 to 5.23) | 8.31 ms (8.25 to 8.75) |
| `records`, 4,000,094 bytes | 4.76 ns (4.71 to 5.20) | 15.6 ms (15.4 to 16.8) | 18.8 ms (18.1 to 21.0) | 18.4 ms (18.0 to 25.9) | 19.6 ms (19.3 to 22.9) | 19.6 ms (19.4 to 21.6) | 34.1 ms (33.4 to 38.1) |
| `records with big ids`, 314 bytes | 4.73 ns (4.71 to 4.89) | 1.32 µs (1.30 to 1.35) | 1.48 µs (1.47 to 1.54) | 1.31 µs (1.30 to 1.36) | 1.57 µs (1.55 to 1.67) | 1.40 µs (1.39 to 1.48) | 2.67 µs (2.64 to 2.80) |
| `records with big ids`, 10,047 bytes | 4.72 ns (4.70 to 5.03) | 39.9 µs (39.7 to 42.8) | 44.6 µs (44.4 to 45.5) | 39.8 µs (39.5 to 43.9) | 47.4 µs (47.2 to 48.5) | 42.6 µs (42.3 to 45.2) | 79.9 µs (79.4 to 82.5) |
| `records with big ids`, 100,109 bytes | 4.73 ns (4.71 to 5.03) | 396 µs (394 to 414) | 447 µs (444 to 478) | 398 µs (395 to 404) | 477 µs (475 to 518) | 427 µs (426 to 453) | 793 µs (790 to 833) |
| `records with big ids`, 1,000,035 bytes | 4.72 ns (4.70 to 4.91) | 3.99 ms (3.96 to 4.14) | 4.52 ms (4.48 to 4.88) | 4.00 ms (3.97 to 4.26) | 4.82 ms (4.80 to 5.13) | 4.30 ms (4.27 to 5.05) | 7.98 ms (7.93 to 8.61) |
| `records with big ids`, 4,000,017 bytes | 4.72 ns (4.70 to 4.98) | 16.0 ms (15.9 to 16.4) | 18.7 ms (18.3 to 19.7) | 16.4 ms (16.2 to 17.6) | 19.8 ms (19.5 to 21.0) | 17.7 ms (17.4 to 18.9) | 32.7 ms (32.1 to 34.6) |
| `flat`, 207 bytes | 4.71 ns (4.70 to 4.85) | 681 ns (655 to 731) | 784 ns (754 to 845) | 776 ns (753 to 816) | 823 ns (810 to 860) | 822 ns (807 to 891) | 1.47 µs (1.43 to 1.55) |
| `flat`, 10,010 bytes | 4.73 ns (4.71 to 5.05) | 28.8 µs (27.9 to 30.1) | 36.5 µs (35.5 to 38.3) | 36.4 µs (35.6 to 38.8) | 37.5 µs (36.5 to 39.7) | 37.5 µs (36.5 to 40.1) | 65.4 µs (64.3 to 67.6) |
| `flat`, 100,016 bytes | 4.74 ns (4.71 to 5.02) | 282 µs (270 to 297) | 351 µs (347 to 373) | 350 µs (346 to 371) | 358 µs (352 to 384) | 362 µs (351 to 386) | 629 µs (618 to 665) |
| `flat`, 1,000,002 bytes | 4.71 ns (4.70 to 4.99) | 2.77 ms (2.66 to 2.91) | 3.60 ms (3.57 to 3.96) | 3.60 ms (3.57 to 4.06) | 3.73 ms (3.68 to 4.05) | 3.73 ms (3.66 to 4.15) | 6.39 ms (6.21 to 7.12) |
| `flat`, 4,000,022 bytes | 4.74 ns (4.70 to 5.77) | 11.1 ms (10.8 to 11.4) | 14.8 ms (14.4 to 16.8) | 14.6 ms (14.3 to 16.9) | 15.1 ms (14.7 to 16.3) | 14.9 ms (14.7 to 17.1) | 25.7 ms (25.4 to 27.3) |
| `nested`, 393 bytes | 4.71 ns (4.70 to 4.92) | 2.73 µs (2.65 to 2.90) | 3.09 µs (3.03 to 3.18) | 3.07 µs (2.98 to 3.27) | 3.43 µs (3.37 to 3.73) | 3.43 µs (3.35 to 3.56) | 5.83 µs (5.74 to 8.74) |
| `nested`, 12,292 bytes | 4.75 ns (4.71 to 5.55) | 80.0 µs (77.2 to 85.1) | 96.3 µs (92.1 to 111) | 96.2 µs (91.1 to 103) | 113 µs (109 to 121) | 111 µs (107 to 120) | 175 µs (167 to 213) |
| `nested`, 102,426 bytes | 4.73 ns (4.70 to 5.02) | 656 µs (631 to 703) | 783 µs (758 to 993) | 780 µs (759 to 975) | 912 µs (887 to 1,106) | 907 µs (892 to 1,101) | 1.43 ms (1.40 to 1.65) |
| `nested`, 1,003,766 bytes | 4.74 ns (4.70 to 4.95) | 6.40 ms (6.15 to 6.60) | 11.3 ms (10.2 to 15.1) | 10.3 ms (9.98 to 14.7) | 11.1 ms (10.8 to 15.1) | 11.2 ms (10.8 to 14.6) | 16.9 ms (16.5 to 21.9) |
| `nested`, 4,002,770 bytes | 4.74 ns (4.71 to 5.13) | 25.6 ms (24.8 to 26.8) | 57.8 ms (55.4 to 61.4) | 56.2 ms (54.2 to 59.3) | 60.3 ms (58.3 to 62.2) | 60.6 ms (58.4 to 63.5) | 83.2 ms (80.8 to 86.5) |
| `strings`, 204 bytes | 4.72 ns (4.70 to 5.06) | 275 ns (274 to 312) | 287 ns (286 to 313) | 287 ns (285 to 321) | 288 ns (286 to 306) | 288 ns (286 to 302) | 565 ns (564 to 585) |
| `strings`, 12,298 bytes | 4.72 ns (4.70 to 5.13) | 12.0 µs (11.9 to 12.7) | 12.0 µs (11.9 to 12.5) | 12.0 µs (11.9 to 14.2) | 12.0 µs (11.9 to 13.1) | 12.0 µs (11.9 to 12.5) | 24.0 µs (23.8 to 25.3) |
| `strings`, 102,476 bytes | 4.72 ns (4.70 to 4.96) | 99.3 µs (98.7 to 103) | 99.6 µs (99.2 to 105) | 99.7 µs (99.2 to 104) | 99.6 µs (99.3 to 106) | 99.5 µs (99.2 to 132) | 199 µs (198 to 208) |
| `strings`, 1,000,157 bytes | 4.71 ns (4.70 to 4.99) | 967 µs (963 to 993) | 975 µs (971 to 1,047) | 975 µs (970 to 1,029) | 973 µs (970 to 1,056) | 975 µs (969 to 1,063) | 1.94 ms (1.93 to 2.05) |
| `strings`, 4,000,625 bytes | 4.73 ns (4.71 to 5.03) | 3.87 ms (3.84 to 4.10) | 4.27 ms (4.24 to 4.72) | 4.25 ms (4.22 to 4.68) | 4.25 ms (4.22 to 4.52) | 4.25 ms (4.21 to 4.66) | 8.15 ms (8.10 to 9.14) |

### Times, PHP 8.6.0, defaults

Each cell is the median of 30 samples, then the least and the greatest sample. The four columns of `json_decode()` give how it decoded.

| Document | An empty call | `json_validate()` | `json_decode()`, arrays | `json_decode()`, arrays, big integers as strings | `json_decode()`, objects | `json_decode()`, objects, big integers as strings | `json_validate()` then `json_decode()` |
| --- | --- | --- | --- | --- | --- | --- | --- |
| `records`, 276 bytes | 13.6 ns (13.3 to 14.1) | 1.17 µs (1.15 to 1.23) | 1.40 µs (1.35 to 1.48) | 1.39 µs (1.34 to 1.51) | 1.42 µs (1.38 to 1.76) | 1.43 µs (1.38 to 1.52) | 2.59 µs (2.54 to 2.78) |
| `records`, 10,003 bytes | 13.6 ns (13.3 to 14.1) | 39.5 µs (39.2 to 41.9) | 46.0 µs (45.2 to 47.1) | 45.9 µs (45.1 to 47.0) | 48.5 µs (47.5 to 53.2) | 48.7 µs (47.4 to 51.7) | 87.0 µs (85.7 to 95.2) |
| `records`, 100,120 bytes | 13.6 ns (13.3 to 14.2) | 392 µs (389 to 419) | 467 µs (448 to 498) | 462 µs (445 to 485) | 482 µs (474 to 509) | 477 µs (474 to 500) | 854 µs (836 to 909) |
| `records`, 1,000,075 bytes | 13.6 ns (13.5 to 13.9) | 3.88 ms (3.86 to 4.03) | 4.66 ms (4.45 to 4.95) | 4.63 ms (4.45 to 4.89) | 4.88 ms (4.73 to 5.27) | 4.85 ms (4.71 to 5.18) | 8.51 ms (8.34 to 9.18) |
| `records`, 4,000,094 bytes | 13.6 ns (13.3 to 14.2) | 15.5 ms (15.4 to 15.9) | 19.2 ms (18.6 to 20.3) | 19.1 ms (18.2 to 20.4) | 20.0 ms (19.3 to 21.2) | 20.1 ms (19.2 to 21.0) | 34.8 ms (33.7 to 36.8) |
| `records with big ids`, 314 bytes | 13.5 ns (13.2 to 14.4) | 1.35 µs (1.34 to 1.41) | 1.59 µs (1.53 to 1.67) | 1.41 µs (1.36 to 1.48) | 1.62 µs (1.58 to 1.92) | 1.44 µs (1.41 to 1.57) | 2.79 µs (2.74 to 4.96) |
| `records with big ids`, 10,047 bytes | 13.5 ns (13.4 to 14.0) | 40.7 µs (40.4 to 43.8) | 47.5 µs (45.7 to 50.7) | 42.2 µs (40.5 to 49.3) | 49.0 µs (47.9 to 57.8) | 43.8 µs (42.6 to 47.9) | 83.3 µs (82.2 to 88.5) |
| `records with big ids`, 100,109 bytes | 13.5 ns (13.2 to 14.8) | 403 µs (400 to 424) | 473 µs (452 to 530) | 421 µs (401 to 661) | 495 µs (479 to 589) | 440 µs (427 to 649) | 826 µs (810 to 1,454) |
| `records with big ids`, 1,000,035 bytes | 13.5 ns (13.2 to 14.0) | 4.05 ms (4.03 to 4.42) | 4.87 ms (4.60 to 5.22) | 4.28 ms (4.03 to 4.63) | 4.99 ms (4.82 to 5.77) | 4.43 ms (4.28 to 5.16) | 8.32 ms (8.15 to 9.01) |
| `records with big ids`, 4,000,017 bytes | 13.5 ns (13.3 to 14.5) | 16.4 ms (16.1 to 16.7) | 19.8 ms (19.0 to 21.0) | 17.2 ms (16.6 to 18.2) | 20.4 ms (19.7 to 22.0) | 18.2 ms (17.5 to 19.2) | 33.7 ms (32.9 to 34.6) |
| `flat`, 207 bytes | 13.5 ns (13.2 to 14.1) | 732 ns (723 to 772) | 837 ns (831 to 888) | 837 ns (832 to 899) | 843 ns (840 to 888) | 843 ns (838 to 887) | 1.56 µs (1.55 to 1.63) |
| `flat`, 10,010 bytes | 13.5 ns (13.2 to 13.8) | 30.9 µs (30.5 to 32.5) | 36.7 µs (36.4 to 39.1) | 36.6 µs (36.3 to 38.8) | 37.4 µs (37.2 to 42.4) | 37.4 µs (37.2 to 41.0) | 67.6 µs (66.8 to 79.8) |
| `flat`, 100,016 bytes | 13.4 ns (13.3 to 13.7) | 300 µs (298 to 310) | 358 µs (355 to 378) | 356 µs (355 to 383) | 361 µs (360 to 392) | 361 µs (360 to 376) | 657 µs (652 to 698) |
| `flat`, 1,000,002 bytes | 13.4 ns (13.2 to 14.1) | 2.97 ms (2.94 to 3.15) | 3.71 ms (3.68 to 4.35) | 3.68 ms (3.66 to 3.94) | 3.76 ms (3.71 to 4.28) | 3.75 ms (3.70 to 4.39) | 6.67 ms (6.61 to 7.47) |
| `flat`, 4,000,022 bytes | 13.5 ns (13.2 to 13.9) | 11.8 ms (11.7 to 13.0) | 15.1 ms (14.8 to 17.0) | 14.8 ms (14.6 to 16.4) | 15.0 ms (14.8 to 20.0) | 15.0 ms (14.8 to 17.2) | 26.9 ms (26.4 to 27.9) |
| `nested`, 393 bytes | 13.5 ns (13.2 to 18.8) | 2.61 µs (2.60 to 2.78) | 3.09 µs (3.03 to 3.29) | 3.08 µs (3.03 to 3.36) | 3.36 µs (3.34 to 3.56) | 3.39 µs (3.34 to 3.62) | 5.76 µs (5.69 to 6.16) |
| `nested`, 12,292 bytes | 13.4 ns (13.3 to 14.2) | 75.1 µs (74.8 to 78.1) | 91.4 µs (91.0 to 94.9) | 91.5 µs (91.0 to 97.8) | 108 µs (107 to 115) | 108 µs (107 to 115) | 166 µs (166 to 179) |
| `nested`, 102,426 bytes | 13.5 ns (13.2 to 14.3) | 622 µs (615 to 649) | 751 µs (746 to 1,091) | 750 µs (746 to 801) | 890 µs (885 to 995) | 889 µs (886 to 1,013) | 1.37 ms (1.36 to 1.48) |
| `nested`, 1,003,766 bytes | 13.5 ns (13.2 to 14.3) | 6.10 ms (6.03 to 6.44) | 11.0 ms (9.42 to 15.0) | 10.0 ms (9.30 to 12.8) | 11.1 ms (10.9 to 15.1) | 11.2 ms (10.8 to 14.7) | 16.1 ms (15.4 to 21.5) |
| `nested`, 4,002,770 bytes | 13.5 ns (13.3 to 14.2) | 24.3 ms (24.0 to 24.8) | 54.0 ms (51.7 to 57.3) | 52.0 ms (49.5 to 57.3) | 59.5 ms (56.8 to 61.6) | 59.5 ms (57.1 to 61.9) | 77.9 ms (76.0 to 81.8) |
| `strings`, 204 bytes | 13.4 ns (13.2 to 14.0) | 292 ns (290 to 318) | 303 ns (301 to 317) | 303 ns (302 to 318) | 303 ns (302 to 314) | 303 ns (302 to 330) | 586 ns (583 to 610) |
| `strings`, 12,298 bytes | 13.5 ns (13.3 to 14.4) | 12.0 µs (11.9 to 12.8) | 12.0 µs (12.0 to 12.7) | 12.0 µs (11.9 to 12.9) | 12.0 µs (11.9 to 17.7) | 12.0 µs (11.9 to 14.6) | 24.0 µs (23.9 to 25.8) |
| `strings`, 102,476 bytes | 13.4 ns (13.2 to 16.2) | 99.3 µs (98.9 to 116) | 99.7 µs (99.3 to 117) | 99.7 µs (99.3 to 107) | 99.6 µs (99.3 to 107) | 99.6 µs (99.3 to 104) | 199 µs (198 to 211) |
| `strings`, 1,000,157 bytes | 13.5 ns (13.2 to 20.4) | 968 µs (963 to 1,280) | 975 µs (968 to 2,044) | 974 µs (968 to 1,600) | 974 µs (967 to 1,094) | 971 µs (967 to 1,156) | 1.95 ms (1.93 to 2.21) |
| `strings`, 4,000,625 bytes | 13.5 ns (13.3 to 28.2) | 3.87 ms (3.85 to 4.44) | 4.33 ms (4.28 to 4.82) | 4.28 ms (4.23 to 4.74) | 4.28 ms (4.22 to 4.98) | 4.28 ms (4.22 to 4.87) | 8.19 ms (8.11 to 8.80) |

### Times, PHP 8.6.0, opcache

Each cell is the median of 30 samples, then the least and the greatest sample. The four columns of `json_decode()` give how it decoded.

| Document | An empty call | `json_validate()` | `json_decode()`, arrays | `json_decode()`, arrays, big integers as strings | `json_decode()`, objects | `json_decode()`, objects, big integers as strings | `json_validate()` then `json_decode()` |
| --- | --- | --- | --- | --- | --- | --- | --- |
| `records`, 276 bytes | 13.0 ns (12.9 to 14.7) | 1.16 µs (1.15 to 1.43) | 1.41 µs (1.36 to 1.48) | 1.40 µs (1.35 to 1.50) | 1.42 µs (1.38 to 1.54) | 1.43 µs (1.38 to 1.51) | 2.60 µs (2.54 to 2.70) |
| `records`, 10,003 bytes | 12.9 ns (12.9 to 14.0) | 39.4 µs (39.2 to 45.2) | 46.2 µs (45.2 to 48.3) | 46.1 µs (44.9 to 49.5) | 47.8 µs (47.5 to 50.1) | 47.9 µs (47.4 to 49.9) | 86.1 µs (85.4 to 88.4) |
| `records`, 100,120 bytes | 12.9 ns (12.9 to 13.9) | 391 µs (388 to 437) | 464 µs (448 to 488) | 465 µs (445 to 490) | 490 µs (474 to 516) | 487 µs (475 to 533) | 862 µs (838 to 901) |
| `records`, 1,000,075 bytes | 13.0 ns (12.9 to 13.5) | 3.88 ms (3.86 to 4.04) | 4.57 ms (4.44 to 5.01) | 4.53 ms (4.43 to 4.85) | 4.80 ms (4.72 to 5.11) | 4.77 ms (4.72 to 5.19) | 8.44 ms (8.31 to 9.11) |
| `records`, 4,000,094 bytes | 13.0 ns (12.9 to 13.5) | 15.6 ms (15.4 to 16.0) | 19.2 ms (18.2 to 20.4) | 19.0 ms (18.1 to 20.0) | 19.9 ms (19.2 to 20.9) | 19.9 ms (19.3 to 21.0) | 34.7 ms (33.7 to 36.3) |
| `records with big ids`, 314 bytes | 13.2 ns (13.1 to 13.9) | 1.34 µs (1.33 to 1.38) | 1.59 µs (1.54 to 1.70) | 1.42 µs (1.36 to 1.50) | 1.61 µs (1.58 to 1.73) | 1.44 µs (1.40 to 1.55) | 2.79 µs (2.75 to 3.06) |
| `records with big ids`, 10,047 bytes | 13.2 ns (13.1 to 13.7) | 40.9 µs (40.5 to 42.8) | 47.5 µs (45.5 to 50.0) | 41.6 µs (40.2 to 44.1) | 48.9 µs (47.9 to 57.4) | 43.5 µs (42.6 to 46.1) | 83.4 µs (82.2 to 89.4) |
| `records with big ids`, 100,109 bytes | 13.3 ns (13.1 to 15.4) | 404 µs (400 to 438) | 472 µs (453 to 510) | 416 µs (400 to 589) | 497 µs (480 to 706) | 441 µs (428 to 479) | 825 µs (810 to 1,460) |
| `records with big ids`, 1,000,035 bytes | 13.2 ns (13.1 to 14.2) | 4.06 ms (4.03 to 4.35) | 4.78 ms (4.60 to 5.18) | 4.21 ms (4.04 to 4.63) | 5.00 ms (4.82 to 5.64) | 4.42 ms (4.28 to 4.73) | 8.29 ms (8.13 to 9.43) |
| `records with big ids`, 4,000,017 bytes | 13.2 ns (13.0 to 13.4) | 16.3 ms (16.2 to 17.6) | 19.6 ms (19.1 to 20.5) | 17.2 ms (16.5 to 18.3) | 20.1 ms (19.7 to 21.2) | 17.9 ms (17.5 to 19.2) | 33.5 ms (32.7 to 37.2) |
| `flat`, 207 bytes | 13.2 ns (13.1 to 14.6) | 724 ns (719 to 754) | 833 ns (829 to 864) | 834 ns (824 to 885) | 841 ns (838 to 882) | 843 ns (838 to 915) | 1.55 µs (1.54 to 1.69) |
| `flat`, 10,010 bytes | 13.2 ns (13.1 to 13.6) | 31.1 µs (30.5 to 32.7) | 36.6 µs (36.4 to 38.8) | 36.6 µs (36.4 to 45.8) | 37.4 µs (37.2 to 39.7) | 37.5 µs (37.2 to 40.4) | 67.8 µs (66.7 to 74.7) |
| `flat`, 100,016 bytes | 13.2 ns (13.1 to 14.6) | 300 µs (298 to 327) | 357 µs (355 to 376) | 356 µs (355 to 376) | 361 µs (360 to 395) | 361 µs (360 to 384) | 657 µs (652 to 715) |
| `flat`, 1,000,002 bytes | 13.2 ns (13.1 to 13.9) | 2.97 ms (2.94 to 3.16) | 3.70 ms (3.66 to 4.08) | 3.69 ms (3.66 to 4.17) | 3.74 ms (3.72 to 4.22) | 3.73 ms (3.71 to 4.19) | 6.65 ms (6.60 to 7.36) |
| `flat`, 4,000,022 bytes | 13.2 ns (13.1 to 13.7) | 11.9 ms (11.7 to 12.5) | 15.1 ms (14.8 to 16.4) | 14.8 ms (14.7 to 15.8) | 14.9 ms (14.8 to 16.7) | 15.0 ms (14.8 to 16.4) | 26.9 ms (26.5 to 28.5) |
| `nested`, 393 bytes | 13.2 ns (13.1 to 13.8) | 2.61 µs (2.60 to 2.79) | 3.09 µs (3.05 to 3.20) | 3.10 µs (3.07 to 3.27) | 3.35 µs (3.34 to 3.56) | 3.35 µs (3.34 to 3.44) | 5.73 µs (5.71 to 6.11) |
| `nested`, 12,292 bytes | 13.2 ns (13.1 to 16.1) | 75.3 µs (74.8 to 81.4) | 92.1 µs (91.4 to 98.3) | 92.0 µs (91.3 to 99.8) | 110 µs (108 to 117) | 109 µs (108 to 118) | 168 µs (166 to 179) |
| `nested`, 102,426 bytes | 13.2 ns (13.1 to 14.1) | 623 µs (614 to 664) | 754 µs (750 to 927) | 753 µs (746 to 785) | 896 µs (890 to 993) | 893 µs (889 to 987) | 1.37 ms (1.36 to 1.54) |
| `nested`, 1,003,766 bytes | 13.2 ns (13.1 to 15.2) | 6.14 ms (6.03 to 6.42) | 11.5 ms (9.32 to 19.7) | 10.9 ms (9.22 to 16.1) | 11.9 ms (10.9 to 21.4) | 11.8 ms (10.9 to 16.3) | 17.0 ms (15.4 to 24.3) |
| `nested`, 4,002,770 bytes | 13.2 ns (13.1 to 13.8) | 24.4 ms (24.0 to 26.0) | 53.6 ms (51.2 to 61.8) | 52.4 ms (50.2 to 56.0) | 60.0 ms (57.1 to 63.3) | 59.9 ms (56.9 to 62.1) | 78.0 ms (75.8 to 80.6) |
| `strings`, 204 bytes | 13.2 ns (13.1 to 14.9) | 289 ns (288 to 311) | 300 ns (299 to 322) | 302 ns (299 to 322) | 302 ns (300 to 314) | 302 ns (300 to 312) | 583 ns (580 to 633) |
| `strings`, 12,298 bytes | 13.2 ns (13.1 to 14.1) | 12.0 µs (11.9 to 12.7) | 12.0 µs (11.9 to 12.9) | 12.0 µs (11.9 to 12.9) | 12.0 µs (11.9 to 12.3) | 12.0 µs (12.0 to 12.5) | 24.0 µs (23.9 to 25.7) |
| `strings`, 102,476 bytes | 13.2 ns (13.1 to 14.0) | 99.5 µs (98.9 to 104) | 100 µs (99.5 to 105) | 100 µs (99.4 to 107) | 99.7 µs (99.3 to 106) | 99.9 µs (99.3 to 112) | 201 µs (198 to 316) |
| `strings`, 1,000,157 bytes | 13.2 ns (13.1 to 14.4) | 967 µs (963 to 1,033) | 986 µs (970 to 1,065) | 975 µs (971 to 1,065) | 980 µs (971 to 1,326) | 975 µs (970 to 1,071) | 1.95 ms (1.93 to 2.15) |
| `strings`, 4,000,625 bytes | 13.2 ns (13.1 to 14.1) | 3.87 ms (3.86 to 4.01) | 4.38 ms (4.29 to 4.75) | 4.28 ms (4.23 to 4.64) | 4.27 ms (4.23 to 4.91) | 4.26 ms (4.23 to 4.76) | 8.17 ms (8.11 to 8.85) |

### Times, PHP 8.6.0, opcache and JIT

Each cell is the median of 30 samples, then the least and the greatest sample. The four columns of `json_decode()` give how it decoded.

| Document | An empty call | `json_validate()` | `json_decode()`, arrays | `json_decode()`, arrays, big integers as strings | `json_decode()`, objects | `json_decode()`, objects, big integers as strings | `json_validate()` then `json_decode()` |
| --- | --- | --- | --- | --- | --- | --- | --- |
| `records`, 276 bytes | 5.25 ns (5.23 to 5.52) | 1.15 µs (1.14 to 1.24) | 1.38 µs (1.34 to 1.44) | 1.38 µs (1.34 to 1.45) | 1.40 µs (1.38 to 1.49) | 1.40 µs (1.38 to 1.51) | 2.55 µs (2.52 to 2.67) |
| `records`, 10,003 bytes | 5.26 ns (5.23 to 5.64) | 39.5 µs (39.2 to 42.9) | 46.3 µs (45.2 to 48.6) | 46.5 µs (45.0 to 50.3) | 48.1 µs (47.3 to 51.5) | 48.5 µs (47.4 to 51.8) | 86.7 µs (85.0 to 127) |
| `records`, 100,120 bytes | 5.25 ns (5.23 to 5.57) | 390 µs (388 to 411) | 460 µs (445 to 492) | 459 µs (445 to 487) | 478 µs (473 to 504) | 477 µs (475 to 511) | 852 µs (832 to 870) |
| `records`, 1,000,075 bytes | 5.25 ns (5.23 to 5.62) | 3.88 ms (3.87 to 4.38) | 4.60 ms (4.45 to 4.90) | 4.59 ms (4.43 to 5.08) | 4.87 ms (4.73 to 5.19) | 4.86 ms (4.72 to 5.28) | 8.48 ms (8.30 to 8.98) |
| `records`, 4,000,094 bytes | 5.26 ns (5.24 to 5.68) | 15.5 ms (15.4 to 17.0) | 19.1 ms (18.2 to 20.0) | 18.9 ms (18.1 to 19.7) | 19.5 ms (19.2 to 21.1) | 20.1 ms (19.3 to 21.7) | 34.3 ms (33.7 to 36.9) |
| `records with big ids`, 314 bytes | 5.23 ns (5.22 to 5.52) | 1.33 µs (1.32 to 1.40) | 1.56 µs (1.52 to 1.65) | 1.39 µs (1.35 to 1.47) | 1.60 µs (1.57 to 1.70) | 1.43 µs (1.40 to 1.51) | 2.76 µs (2.71 to 2.94) |
| `records with big ids`, 10,047 bytes | 5.23 ns (5.22 to 5.82) | 40.6 µs (40.3 to 43.4) | 46.9 µs (45.6 to 49.8) | 41.4 µs (40.3 to 45.1) | 48.3 µs (47.8 to 52.8) | 43.0 µs (42.5 to 45.2) | 83.2 µs (82.0 to 90.6) |
| `records with big ids`, 100,109 bytes | 5.24 ns (5.22 to 5.42) | 403 µs (400 to 414) | 467 µs (452 to 503) | 415 µs (401 to 443) | 482 µs (479 to 527) | 429 µs (426 to 462) | 818 µs (813 to 913) |
| `records with big ids`, 1,000,035 bytes | 5.25 ns (5.22 to 5.74) | 4.10 ms (4.03 to 5.74) | 4.83 ms (4.60 to 5.19) | 4.24 ms (4.05 to 4.51) | 4.99 ms (4.83 to 6.06) | 4.41 ms (4.27 to 4.62) | 8.28 ms (8.08 to 9.30) |
| `records with big ids`, 4,000,017 bytes | 5.24 ns (5.22 to 5.57) | 16.3 ms (16.1 to 20.9) | 19.7 ms (18.8 to 24.8) | 17.3 ms (16.6 to 21.7) | 20.3 ms (19.7 to 24.5) | 18.2 ms (17.4 to 22.5) | 34.1 ms (32.8 to 36.7) |
| `flat`, 207 bytes | 5.25 ns (5.22 to 5.59) | 714 ns (707 to 767) | 827 ns (822 to 865) | 824 ns (811 to 874) | 829 ns (826 to 888) | 830 ns (825 to 904) | 1.54 µs (1.52 to 1.62) |
| `flat`, 10,010 bytes | 5.24 ns (5.22 to 5.43) | 30.8 µs (30.4 to 31.8) | 36.6 µs (36.3 to 38.5) | 36.6 µs (36.3 to 38.6) | 37.4 µs (37.1 to 39.9) | 37.4 µs (37.1 to 39.1) | 67.4 µs (66.6 to 72.3) |
| `flat`, 100,016 bytes | 5.25 ns (5.22 to 5.71) | 300 µs (298 to 307) | 358 µs (355 to 381) | 356 µs (354 to 384) | 362 µs (360 to 473) | 361 µs (359 to 401) | 658 µs (655 to 735) |
| `flat`, 1,000,002 bytes | 5.23 ns (5.22 to 5.51) | 2.96 ms (2.94 to 3.09) | 3.70 ms (3.67 to 4.13) | 3.68 ms (3.66 to 3.96) | 3.75 ms (3.71 to 4.02) | 3.75 ms (3.71 to 4.02) | 6.68 ms (6.61 to 7.54) |
| `flat`, 4,000,022 bytes | 5.24 ns (5.22 to 5.69) | 11.9 ms (11.7 to 12.3) | 15.0 ms (14.8 to 16.4) | 14.8 ms (14.7 to 16.0) | 15.1 ms (14.9 to 16.8) | 15.1 ms (14.9 to 16.9) | 26.8 ms (26.5 to 28.5) |
| `nested`, 393 bytes | 5.25 ns (5.22 to 5.71) | 2.60 µs (2.57 to 2.91) | 3.09 µs (3.07 to 3.29) | 3.10 µs (3.08 to 3.46) | 3.36 µs (3.34 to 3.67) | 3.37 µs (3.34 to 3.63) | 5.74 µs (5.67 to 6.12) |
| `nested`, 12,292 bytes | 5.25 ns (5.22 to 5.54) | 75.1 µs (74.8 to 80.0) | 92.1 µs (91.7 to 98.8) | 92.0 µs (91.5 to 96.3) | 108 µs (108 to 110) | 108 µs (108 to 113) | 167 µs (166 to 178) |
| `nested`, 102,426 bytes | 5.24 ns (5.22 to 6.37) | 623 µs (617 to 666) | 758 µs (751 to 1,018) | 758 µs (752 to 946) | 895 µs (889 to 987) | 894 µs (887 to 1,082) | 1.38 ms (1.37 to 1.71) |
| `nested`, 1,003,766 bytes | 5.24 ns (5.22 to 8.80) | 6.11 ms (6.05 to 6.75) | 10.4 ms (9.37 to 14.1) | 10.2 ms (9.19 to 13.4) | 11.1 ms (10.9 to 15.0) | 11.2 ms (10.9 to 14.9) | 16.3 ms (15.4 to 30.9) |
| `nested`, 4,002,770 bytes | 5.23 ns (5.22 to 5.55) | 24.3 ms (24.2 to 25.0) | 53.6 ms (51.9 to 56.4) | 52.2 ms (50.2 to 60.7) | 59.5 ms (56.8 to 62.9) | 59.9 ms (57.1 to 62.4) | 78.3 ms (76.9 to 82.2) |
| `strings`, 204 bytes | 5.24 ns (5.22 to 5.58) | 279 ns (277 to 283) | 292 ns (291 to 304) | 292 ns (291 to 304) | 292 ns (291 to 310) | 292 ns (291 to 301) | 569 ns (566 to 586) |
| `strings`, 12,298 bytes | 5.25 ns (5.22 to 5.54) | 12.0 µs (11.9 to 12.8) | 12.0 µs (11.9 to 12.6) | 12.0 µs (11.9 to 12.5) | 12.0 µs (11.9 to 12.8) | 12.0 µs (11.9 to 12.4) | 24.0 µs (23.9 to 24.9) |
| `strings`, 102,476 bytes | 5.23 ns (5.22 to 5.55) | 99.1 µs (98.8 to 102) | 99.6 µs (99.3 to 108) | 99.6 µs (99.3 to 104) | 99.5 µs (99.3 to 106) | 99.9 µs (99.3 to 105) | 199 µs (198 to 206) |
| `strings`, 1,000,157 bytes | 5.23 ns (5.22 to 5.57) | 971 µs (964 to 1,013) | 973 µs (970 to 1,041) | 975 µs (970 to 1,051) | 975 µs (970 to 1,035) | 974 µs (970 to 1,060) | 1.94 ms (1.93 to 2.25) |
| `strings`, 4,000,625 bytes | 5.25 ns (5.22 to 5.69) | 3.88 ms (3.85 to 4.05) | 4.33 ms (4.26 to 4.66) | 4.26 ms (4.23 to 4.68) | 4.25 ms (4.22 to 4.65) | 4.26 ms (4.21 to 4.58) | 8.21 ms (8.09 to 9.03) |

### Memory, PHP 8.5.13, defaults

The four columns of `json_decode()` give what the decoded data held. A peak is the most that was in use during the call, above what was in use before it.

These runs gave the same table.

- PHP 8.5.13, opcache
- PHP 8.5.13, opcache and JIT

| Document | `json_decode()`, arrays | `json_decode()`, arrays, big integers as strings | `json_decode()`, objects | `json_decode()`, objects, big integers as strings | Peak during an empty call | Peak during `json_validate()` | Peak during `json_decode()`, arrays, big integers as strings |
| --- | --- | --- | --- | --- | --- | --- | --- |
| `records`, 276 bytes | 2,232 bytes, 8.1 times the text | 2,232 bytes, 8.1 times the text | 2,312 bytes, 8.4 times the text | 2,312 bytes, 8.4 times the text | 376 bytes | 376 bytes | 2,232 bytes, 8.1 times the text |
| `records`, 10,003 bytes | 75,192 bytes, 7.5 times the text | 75,192 bytes, 7.5 times the text | 78,072 bytes, 7.8 times the text | 78,072 bytes, 7.8 times the text | 376 bytes | 376 bytes | 75,192 bytes, 7.5 times the text |
| `records`, 100,120 bytes | 741,256 bytes, 7.4 times the text | 741,256 bytes, 7.4 times the text | 769,856 bytes, 7.7 times the text | 769,856 bytes, 7.7 times the text | 376 bytes | 376 bytes | 741,256 bytes, 7.4 times the text |
| `records`, 1,000,075 bytes | 7,282,952 bytes, 7.3 times the text | 7,282,952 bytes, 7.3 times the text | 7,566,592 bytes, 7.6 times the text | 7,566,592 bytes, 7.6 times the text | 376 bytes | 376 bytes | 7,282,952 bytes, 7.3 times the text |
| `records`, 4,000,094 bytes | 28,964,120 bytes, 7.2 times the text | 28,964,120 bytes, 7.2 times the text | 30,092,520 bytes, 7.5 times the text | 30,092,520 bytes, 7.5 times the text | 376 bytes | 376 bytes | 28,964,120 bytes, 7.2 times the text |
| `records with big ids`, 314 bytes | 2,232 bytes, 7.1 times the text | 2,328 bytes, 7.4 times the text | 2,312 bytes, 7.4 times the text | 2,408 bytes, 7.7 times the text | 376 bytes | 376 bytes | 2,328 bytes, 7.4 times the text |
| `records with big ids`, 10,047 bytes | 65,848 bytes, 6.6 times the text | 68,920 bytes, 6.9 times the text | 68,408 bytes, 6.8 times the text | 71,480 bytes, 7.1 times the text | 376 bytes | 376 bytes | 68,920 bytes, 6.9 times the text |
| `records with big ids`, 100,109 bytes | 662,632 bytes, 6.6 times the text | 693,208 bytes, 6.9 times the text | 688,112 bytes, 6.9 times the text | 718,688 bytes, 7.2 times the text | 376 bytes | 376 bytes | 693,208 bytes, 6.9 times the text |
| `records with big ids`, 1,000,035 bytes | 6,548,120 bytes, 6.5 times the text | 6,853,496 bytes, 6.9 times the text | 6,802,600 bytes, 6.8 times the text | 7,107,976 bytes, 7.1 times the text | 376 bytes | 376 bytes | 6,853,496 bytes, 6.9 times the text |
| `records with big ids`, 4,000,017 bytes | 26,179,016 bytes, 6.5 times the text | 27,400,472 bytes, 6.9 times the text | 27,196,896 bytes, 6.8 times the text | 28,418,352 bytes, 7.1 times the text | 376 bytes | 376 bytes | 27,400,472 bytes, 6.9 times the text |
| `flat`, 207 bytes | 1,296 bytes, 6.3 times the text | 1,296 bytes, 6.3 times the text | 1,336 bytes, 6.5 times the text | 1,336 bytes, 6.5 times the text | 376 bytes | 376 bytes | 1,576 bytes, 7.6 times the text |
| `flat`, 10,010 bytes | 48,616 bytes, 4.9 times the text | 48,616 bytes, 4.9 times the text | 48,656 bytes, 4.9 times the text | 48,656 bytes, 4.9 times the text | 376 bytes | 376 bytes | 48,616 bytes, 4.9 times the text |
| `flat`, 100,016 bytes | 602,016 bytes, 6.0 times the text | 602,016 bytes, 6.0 times the text | 602,056 bytes, 6.0 times the text | 602,056 bytes, 6.0 times the text | 376 bytes | 376 bytes | 737,416 bytes, 7.4 times the text |
| `flat`, 1,000,002 bytes | 5,303,000 bytes, 5.3 times the text | 5,303,000 bytes, 5.3 times the text | 5,303,040 bytes, 5.3 times the text | 5,303,040 bytes, 5.3 times the text | 376 bytes | 376 bytes | 5,898,400 bytes, 5.9 times the text |
| `flat`, 4,000,022 bytes | 21,065,600 bytes, 5.3 times the text | 21,065,600 bytes, 5.3 times the text | 21,065,640 bytes, 5.3 times the text | 21,065,640 bytes, 5.3 times the text | 376 bytes | 376 bytes | 23,593,144 bytes, 5.9 times the text |
| `nested`, 393 bytes | 9,016 bytes, 22.9 times the text | 9,016 bytes, 22.9 times the text | 9,816 bytes, 25.0 times the text | 9,816 bytes, 25.0 times the text | 376 bytes | 376 bytes | 9,016 bytes, 22.9 times the text |
| `nested`, 12,292 bytes | 264,216 bytes, 21.5 times the text | 264,216 bytes, 21.5 times the text | 288,216 bytes, 23.4 times the text | 288,216 bytes, 23.4 times the text | 376 bytes | 376 bytes | 264,216 bytes, 21.5 times the text |
| `nested`, 102,426 bytes | 2,200,696 bytes, 21.5 times the text | 2,200,696 bytes, 21.5 times the text | 2,400,696 bytes, 23.4 times the text | 2,400,696 bytes, 23.4 times the text | 376 bytes | 376 bytes | 2,200,696 bytes, 21.5 times the text |
| `nested`, 1,003,766 bytes | 21,568,248 bytes, 21.5 times the text | 21,568,248 bytes, 21.5 times the text | 23,528,248 bytes, 23.4 times the text | 23,528,248 bytes, 23.4 times the text | 376 bytes | 376 bytes | 21,568,248 bytes, 21.5 times the text |
| `nested`, 4,002,770 bytes | 85,996,536 bytes, 21.5 times the text | 85,996,536 bytes, 21.5 times the text | 93,812,536 bytes, 23.4 times the text | 93,812,536 bytes, 23.4 times the text | 376 bytes | 376 bytes | 85,996,536 bytes, 21.5 times the text |
| `strings`, 204 bytes | 472 bytes, 2.3 times the text | 472 bytes, 2.3 times the text | 472 bytes, 2.3 times the text | 472 bytes, 2.3 times the text | 376 bytes | 376 bytes | 472 bytes, 2.3 times the text |
| `strings`, 12,298 bytes | 24,792 bytes, 2.0 times the text | 24,792 bytes, 2.0 times the text | 24,792 bytes, 2.0 times the text | 24,792 bytes, 2.0 times the text | 376 bytes | 8,192 bytes | 24,792 bytes, 2.0 times the text |
| `strings`, 102,476 bytes | 205,496 bytes, 2.0 times the text | 205,496 bytes, 2.0 times the text | 205,496 bytes, 2.0 times the text | 205,496 bytes, 2.0 times the text | 376 bytes | 8,192 bytes | 205,496 bytes, 2.0 times the text |
| `strings`, 1,000,157 bytes | 2,007,096 bytes, 2.0 times the text | 2,007,096 bytes, 2.0 times the text | 2,007,096 bytes, 2.0 times the text | 2,007,096 bytes, 2.0 times the text | 376 bytes | 8,192 bytes | 2,007,096 bytes, 2.0 times the text |
| `strings`, 4,000,625 bytes | 8,015,928 bytes, 2.0 times the text | 8,015,928 bytes, 2.0 times the text | 8,015,928 bytes, 2.0 times the text | 8,015,928 bytes, 2.0 times the text | 376 bytes | 8,192 bytes | 8,015,928 bytes, 2.0 times the text |

### Memory, PHP 8.6.0, defaults

The four columns of `json_decode()` give what the decoded data held. A peak is the most that was in use during the call, above what was in use before it.

These runs gave the same table.

- PHP 8.6.0, opcache
- PHP 8.6.0, opcache and JIT

| Document | `json_decode()`, arrays | `json_decode()`, arrays, big integers as strings | `json_decode()`, objects | `json_decode()`, objects, big integers as strings | Peak during an empty call | Peak during `json_validate()` | Peak during `json_decode()`, arrays, big integers as strings |
| --- | --- | --- | --- | --- | --- | --- | --- |
| `records`, 276 bytes | 2,232 bytes, 8.1 times the text | 2,232 bytes, 8.1 times the text | 2,312 bytes, 8.4 times the text | 2,312 bytes, 8.4 times the text | 376 bytes | 376 bytes | 2,232 bytes, 8.1 times the text |
| `records`, 10,003 bytes | 75,192 bytes, 7.5 times the text | 75,192 bytes, 7.5 times the text | 78,072 bytes, 7.8 times the text | 78,072 bytes, 7.8 times the text | 376 bytes | 376 bytes | 75,192 bytes, 7.5 times the text |
| `records`, 100,120 bytes | 741,256 bytes, 7.4 times the text | 741,256 bytes, 7.4 times the text | 769,856 bytes, 7.7 times the text | 769,856 bytes, 7.7 times the text | 376 bytes | 376 bytes | 741,256 bytes, 7.4 times the text |
| `records`, 1,000,075 bytes | 7,282,952 bytes, 7.3 times the text | 7,282,952 bytes, 7.3 times the text | 7,566,592 bytes, 7.6 times the text | 7,566,592 bytes, 7.6 times the text | 376 bytes | 376 bytes | 7,282,952 bytes, 7.3 times the text |
| `records`, 4,000,094 bytes | 28,964,120 bytes, 7.2 times the text | 28,964,120 bytes, 7.2 times the text | 30,092,520 bytes, 7.5 times the text | 30,092,520 bytes, 7.5 times the text | 376 bytes | 376 bytes | 28,964,120 bytes, 7.2 times the text |
| `records with big ids`, 314 bytes | 2,232 bytes, 7.1 times the text | 2,328 bytes, 7.4 times the text | 2,312 bytes, 7.4 times the text | 2,408 bytes, 7.7 times the text | 376 bytes | 376 bytes | 2,328 bytes, 7.4 times the text |
| `records with big ids`, 10,047 bytes | 65,848 bytes, 6.6 times the text | 68,920 bytes, 6.9 times the text | 68,408 bytes, 6.8 times the text | 71,480 bytes, 7.1 times the text | 376 bytes | 376 bytes | 68,920 bytes, 6.9 times the text |
| `records with big ids`, 100,109 bytes | 662,632 bytes, 6.6 times the text | 693,208 bytes, 6.9 times the text | 688,112 bytes, 6.9 times the text | 718,688 bytes, 7.2 times the text | 376 bytes | 376 bytes | 693,208 bytes, 6.9 times the text |
| `records with big ids`, 1,000,035 bytes | 6,548,120 bytes, 6.5 times the text | 6,853,496 bytes, 6.9 times the text | 6,802,600 bytes, 6.8 times the text | 7,107,976 bytes, 7.1 times the text | 376 bytes | 376 bytes | 6,853,496 bytes, 6.9 times the text |
| `records with big ids`, 4,000,017 bytes | 26,179,016 bytes, 6.5 times the text | 27,400,472 bytes, 6.9 times the text | 27,196,896 bytes, 6.8 times the text | 28,418,352 bytes, 7.1 times the text | 376 bytes | 376 bytes | 27,400,472 bytes, 6.9 times the text |
| `flat`, 207 bytes | 1,296 bytes, 6.3 times the text | 1,296 bytes, 6.3 times the text | 1,336 bytes, 6.5 times the text | 1,336 bytes, 6.5 times the text | 376 bytes | 376 bytes | 1,576 bytes, 7.6 times the text |
| `flat`, 10,010 bytes | 48,616 bytes, 4.9 times the text | 48,616 bytes, 4.9 times the text | 48,656 bytes, 4.9 times the text | 48,656 bytes, 4.9 times the text | 376 bytes | 376 bytes | 48,616 bytes, 4.9 times the text |
| `flat`, 100,016 bytes | 602,016 bytes, 6.0 times the text | 602,016 bytes, 6.0 times the text | 602,056 bytes, 6.0 times the text | 602,056 bytes, 6.0 times the text | 376 bytes | 376 bytes | 737,416 bytes, 7.4 times the text |
| `flat`, 1,000,002 bytes | 5,303,008 bytes, 5.3 times the text | 5,303,008 bytes, 5.3 times the text | 5,303,048 bytes, 5.3 times the text | 5,303,048 bytes, 5.3 times the text | 376 bytes | 376 bytes | 5,898,408 bytes, 5.9 times the text |
| `flat`, 4,000,022 bytes | 21,065,608 bytes, 5.3 times the text | 21,065,608 bytes, 5.3 times the text | 21,065,648 bytes, 5.3 times the text | 21,065,648 bytes, 5.3 times the text | 376 bytes | 376 bytes | 23,593,160 bytes, 5.9 times the text |
| `nested`, 393 bytes | 9,016 bytes, 22.9 times the text | 9,016 bytes, 22.9 times the text | 9,816 bytes, 25.0 times the text | 9,816 bytes, 25.0 times the text | 376 bytes | 376 bytes | 9,016 bytes, 22.9 times the text |
| `nested`, 12,292 bytes | 264,216 bytes, 21.5 times the text | 264,216 bytes, 21.5 times the text | 288,216 bytes, 23.4 times the text | 288,216 bytes, 23.4 times the text | 376 bytes | 376 bytes | 264,216 bytes, 21.5 times the text |
| `nested`, 102,426 bytes | 2,200,696 bytes, 21.5 times the text | 2,200,696 bytes, 21.5 times the text | 2,400,696 bytes, 23.4 times the text | 2,400,696 bytes, 23.4 times the text | 376 bytes | 376 bytes | 2,200,696 bytes, 21.5 times the text |
| `nested`, 1,003,766 bytes | 21,568,248 bytes, 21.5 times the text | 21,568,248 bytes, 21.5 times the text | 23,528,248 bytes, 23.4 times the text | 23,528,248 bytes, 23.4 times the text | 376 bytes | 376 bytes | 21,568,248 bytes, 21.5 times the text |
| `nested`, 4,002,770 bytes | 85,996,536 bytes, 21.5 times the text | 85,996,536 bytes, 21.5 times the text | 93,812,536 bytes, 23.4 times the text | 93,812,536 bytes, 23.4 times the text | 376 bytes | 376 bytes | 85,996,536 bytes, 21.5 times the text |
| `strings`, 204 bytes | 472 bytes, 2.3 times the text | 472 bytes, 2.3 times the text | 472 bytes, 2.3 times the text | 472 bytes, 2.3 times the text | 376 bytes | 376 bytes | 472 bytes, 2.3 times the text |
| `strings`, 12,298 bytes | 24,792 bytes, 2.0 times the text | 24,792 bytes, 2.0 times the text | 24,792 bytes, 2.0 times the text | 24,792 bytes, 2.0 times the text | 376 bytes | 8,192 bytes | 24,792 bytes, 2.0 times the text |
| `strings`, 102,476 bytes | 205,496 bytes, 2.0 times the text | 205,496 bytes, 2.0 times the text | 205,496 bytes, 2.0 times the text | 205,496 bytes, 2.0 times the text | 376 bytes | 8,192 bytes | 205,496 bytes, 2.0 times the text |
| `strings`, 1,000,157 bytes | 2,007,096 bytes, 2.0 times the text | 2,007,096 bytes, 2.0 times the text | 2,007,096 bytes, 2.0 times the text | 2,007,096 bytes, 2.0 times the text | 376 bytes | 8,192 bytes | 2,007,096 bytes, 2.0 times the text |
| `strings`, 4,000,625 bytes | 8,015,928 bytes, 2.0 times the text | 8,015,928 bytes, 2.0 times the text | 8,015,928 bytes, 2.0 times the text | 8,015,928 bytes, 2.0 times the text | 376 bytes | 8,192 bytes | 8,015,928 bytes, 2.0 times the text |

### Invalid JSON, PHP 8.5.13, defaults

Each cell is the median of 30 samples, then the least and the greatest sample.

| Document | Where the text is invalid | `json_validate()` | `json_decode()` | `json_decode()` with `JSON_THROW_ON_ERROR` |
| --- | --- | --- | --- | --- |
| `records`, 276 bytes | after the first byte | 62.1 ns (60.2 to 74.3) | 61.6 ns (60.3 to 72.7) | 383 ns (373 to 452) |
| `records`, 276 bytes | at the end | 1.17 µs (1.14 to 1.45) | 1.31 µs (1.30 to 1.43) | 1.69 µs (1.64 to 1.80) |
| `records`, 10,003 bytes | after the first byte | 60.3 ns (59.5 to 63.1) | 60.9 ns (60.2 to 65.5) | 377 ns (371 to 401) |
| `records`, 10,003 bytes | at the end | 39.4 µs (39.1 to 43.5) | 44.6 µs (44.2 to 47.4) | 45.0 µs (44.5 to 48.7) |
| `records`, 100,120 bytes | after the first byte | 60.1 ns (59.7 to 65.3) | 60.6 ns (60.2 to 64.8) | 376 ns (369 to 419) |
| `records`, 100,120 bytes | at the end | 391 µs (388 to 429) | 446 µs (440 to 486) | 447 µs (441 to 500) |
| `records`, 1,000,075 bytes | after the first byte | 60.8 ns (60.3 to 65.1) | 60.6 ns (60.2 to 69.0) | 376 ns (372 to 438) |
| `records`, 1,000,075 bytes | at the end | 3.89 ms (3.85 to 4.18) | 4.49 ms (4.41 to 4.73) | 4.42 ms (4.39 to 4.79) |
| `records`, 4,000,094 bytes | after the first byte | 60.7 ns (60.2 to 63.7) | 60.4 ns (60.2 to 63.3) | 381 ns (375 to 415) |
| `records`, 4,000,094 bytes | at the end | 15.4 ms (15.3 to 16.2) | 18.6 ms (18.0 to 19.2) | 18.1 ms (17.8 to 21.7) |
| `records with big ids`, 314 bytes | after the first byte | 59.7 ns (59.5 to 63.0) | 60.4 ns (60.2 to 63.8) | 380 ns (374 to 398) |
| `records with big ids`, 314 bytes | at the end | 1.32 µs (1.31 to 1.39) | 1.32 µs (1.30 to 1.38) | 1.64 µs (1.62 to 1.77) |
| `records with big ids`, 10,047 bytes | after the first byte | 60.8 ns (60.3 to 64.8) | 61.3 ns (60.9 to 65.4) | 382 ns (374 to 464) |
| `records with big ids`, 10,047 bytes | at the end | 40.1 µs (39.8 to 48.5) | 40.1 µs (39.4 to 43.5) | 40.3 µs (39.8 to 44.6) |
| `records with big ids`, 100,109 bytes | after the first byte | 59.9 ns (59.6 to 70.3) | 61.1 ns (60.9 to 69.6) | 372 ns (369 to 406) |
| `records with big ids`, 100,109 bytes | at the end | 400 µs (396 to 430) | 401 µs (397 to 437) | 399 µs (396 to 444) |
| `records with big ids`, 1,000,035 bytes | after the first byte | 60.0 ns (59.6 to 63.8) | 61.1 ns (60.8 to 66.3) | 377 ns (372 to 405) |
| `records with big ids`, 1,000,035 bytes | at the end | 4.01 ms (3.98 to 4.38) | 4.04 ms (3.98 to 4.48) | 4.00 ms (3.97 to 5.41) |
| `records with big ids`, 4,000,017 bytes | after the first byte | 60.3 ns (59.9 to 63.5) | 61.1 ns (60.9 to 65.3) | 382 ns (374 to 403) |
| `records with big ids`, 4,000,017 bytes | at the end | 16.1 ms (16.0 to 16.8) | 16.7 ms (16.2 to 17.5) | 16.4 ms (16.2 to 17.6) |
| `flat`, 207 bytes | after the first byte | 60.7 ns (60.4 to 63.0) | 60.9 ns (60.5 to 64.2) | 374 ns (371 to 387) |
| `flat`, 207 bytes | at the end | 653 ns (646 to 717) | 747 ns (740 to 792) | 1.09 µs (1.09 to 1.18) |
| `flat`, 10,010 bytes | after the first byte | 60.9 ns (60.5 to 66.7) | 61.0 ns (60.6 to 65.6) | 376 ns (371 to 407) |
| `flat`, 10,010 bytes | at the end | 27.7 µs (27.6 to 29.5) | 35.6 µs (35.3 to 37.4) | 36.0 µs (35.6 to 37.7) |
| `flat`, 100,016 bytes | after the first byte | 60.0 ns (59.8 to 64.2) | 60.8 ns (60.5 to 64.7) | 378 ns (373 to 418) |
| `flat`, 100,016 bytes | at the end | 271 µs (269 to 295) | 348 µs (346 to 381) | 348 µs (346 to 380) |
| `flat`, 1,000,002 bytes | after the first byte | 60.1 ns (59.8 to 63.6) | 60.8 ns (60.5 to 63.3) | 379 ns (375 to 402) |
| `flat`, 1,000,002 bytes | at the end | 2.67 ms (2.65 to 2.80) | 3.67 ms (3.56 to 3.99) | 3.62 ms (3.57 to 4.14) |
| `flat`, 4,000,022 bytes | after the first byte | 60.4 ns (59.9 to 65.7) | 61.0 ns (60.6 to 90.5) | 376 ns (371 to 426) |
| `flat`, 4,000,022 bytes | at the end | 10.6 ms (10.5 to 11.2) | 14.9 ms (14.5 to 17.4) | 14.9 ms (14.4 to 16.1) |
| `nested`, 393 bytes | after the first byte | 60.5 ns (60.2 to 62.7) | 61.6 ns (61.4 to 67.1) | 375 ns (371 to 390) |
| `nested`, 393 bytes | at the end | 2.61 µs (2.57 to 2.75) | 2.98 µs (2.97 to 3.81) | 3.33 µs (3.31 to 4.26) |
| `nested`, 12,292 bytes | after the first byte | 60.6 ns (60.3 to 66.8) | 61.1 ns (60.9 to 63.9) | 377 ns (372 to 388) |
| `nested`, 12,292 bytes | at the end | 75.1 µs (74.5 to 77.9) | 91.2 µs (90.8 to 98.7) | 91.6 µs (91.1 to 97.0) |
| `nested`, 102,426 bytes | after the first byte | 60.0 ns (59.6 to 63.7) | 61.0 ns (60.9 to 65.0) | 377 ns (371 to 389) |
| `nested`, 102,426 bytes | at the end | 624 µs (621 to 652) | 766 µs (750 to 858) | 753 µs (750 to 865) |
| `nested`, 1,003,766 bytes | after the first byte | 60.7 ns (60.4 to 65.9) | 61.2 ns (60.9 to 65.7) | 378 ns (374 to 401) |
| `nested`, 1,003,766 bytes | at the end | 6.13 ms (6.03 to 6.43) | 12.2 ms (10.1 to 17.0) | 10.8 ms (9.96 to 14.6) |
| `nested`, 4,002,770 bytes | after the first byte | 60.0 ns (59.7 to 65.1) | 61.1 ns (60.9 to 65.0) | 380 ns (372 to 410) |
| `nested`, 4,002,770 bytes | at the end | 24.4 ms (24.3 to 25.8) | 57.6 ms (55.4 to 63.3) | 56.2 ms (52.1 to 59.7) |
| `strings`, 204 bytes | after the first byte | 60.0 ns (59.7 to 66.7) | 61.0 ns (60.8 to 63.3) | 376 ns (372 to 394) |
| `strings`, 204 bytes | at the end | 275 ns (274 to 286) | 286 ns (285 to 308) | 600 ns (595 to 616) |
| `strings`, 12,298 bytes | after the first byte | 60.0 ns (59.7 to 62.2) | 61.1 ns (60.9 to 64.7) | 376 ns (373 to 395) |
| `strings`, 12,298 bytes | at the end | 12.0 µs (11.9 to 12.9) | 12.0 µs (11.9 to 12.4) | 12.3 µs (12.2 to 13.1) |
| `strings`, 102,476 bytes | after the first byte | 60.6 ns (60.2 to 63.1) | 61.0 ns (60.8 to 64.7) | 374 ns (371 to 384) |
| `strings`, 102,476 bytes | at the end | 99.1 µs (98.7 to 109) | 99.6 µs (99.3 to 108) | 100 µs (99.6 to 107) |
| `strings`, 1,000,157 bytes | after the first byte | 60.5 ns (60.2 to 61.6) | 61.0 ns (60.8 to 66.9) | 377 ns (374 to 396) |
| `strings`, 1,000,157 bytes | at the end | 967 µs (962 to 1,052) | 974 µs (970 to 1,039) | 974 µs (970 to 1,053) |
| `strings`, 4,000,625 bytes | after the first byte | 60.0 ns (59.6 to 63.5) | 61.1 ns (60.9 to 66.4) | 376 ns (373 to 446) |
| `strings`, 4,000,625 bytes | at the end | 3.87 ms (3.85 to 4.18) | 4.32 ms (4.24 to 4.77) | 4.24 ms (4.22 to 7.08) |

### Invalid JSON, PHP 8.5.13, opcache

Each cell is the median of 30 samples, then the least and the greatest sample.

| Document | Where the text is invalid | `json_validate()` | `json_decode()` | `json_decode()` with `JSON_THROW_ON_ERROR` |
| --- | --- | --- | --- | --- |
| `records`, 276 bytes | after the first byte | 58.5 ns (58.2 to 60.3) | 60.1 ns (59.8 to 63.7) | 354 ns (353 to 394) |
| `records`, 276 bytes | at the end | 1.15 µs (1.14 to 1.18) | 1.30 µs (1.29 to 1.38) | 1.63 µs (1.62 to 1.71) |
| `records`, 10,003 bytes | after the first byte | 58.2 ns (57.8 to 61.2) | 60.0 ns (59.8 to 62.2) | 354 ns (351 to 383) |
| `records`, 10,003 bytes | at the end | 39.3 µs (39.1 to 42.3) | 44.5 µs (44.2 to 47.1) | 44.7 µs (44.5 to 50.1) |
| `records`, 100,120 bytes | after the first byte | 58.2 ns (57.7 to 59.0) | 60.1 ns (59.8 to 64.2) | 352 ns (349 to 374) |
| `records`, 100,120 bytes | at the end | 390 µs (388 to 406) | 444 µs (441 to 459) | 443 µs (441 to 450) |
| `records`, 1,000,075 bytes | after the first byte | 58.5 ns (58.1 to 68.5) | 60.0 ns (59.8 to 71.2) | 355 ns (352 to 380) |
| `records`, 1,000,075 bytes | at the end | 3.87 ms (3.86 to 4.21) | 4.42 ms (4.40 to 4.74) | 4.42 ms (4.40 to 4.93) |
| `records`, 4,000,094 bytes | after the first byte | 58.7 ns (58.3 to 63.4) | 60.1 ns (59.8 to 70.3) | 363 ns (360 to 396) |
| `records`, 4,000,094 bytes | at the end | 15.7 ms (15.4 to 16.0) | 18.7 ms (18.0 to 20.8) | 18.2 ms (17.9 to 20.2) |
| `records with big ids`, 314 bytes | after the first byte | 59.3 ns (57.9 to 67.3) | 60.4 ns (59.8 to 65.1) | 359 ns (354 to 407) |
| `records with big ids`, 314 bytes | at the end | 1.32 µs (1.30 to 1.61) | 1.31 µs (1.30 to 1.65) | 1.62 µs (1.60 to 1.81) |
| `records with big ids`, 10,047 bytes | after the first byte | 58.5 ns (58.0 to 62.0) | 60.2 ns (59.9 to 65.0) | 355 ns (352 to 399) |
| `records with big ids`, 10,047 bytes | at the end | 40.0 µs (39.7 to 42.7) | 39.9 µs (39.6 to 42.8) | 40.1 µs (39.8 to 42.4) |
| `records with big ids`, 100,109 bytes | after the first byte | 58.2 ns (57.8 to 60.8) | 60.2 ns (59.9 to 66.7) | 355 ns (352 to 383) |
| `records with big ids`, 100,109 bytes | at the end | 397 µs (394 to 430) | 399 µs (396 to 476) | 398 µs (396 to 418) |
| `records with big ids`, 1,000,035 bytes | after the first byte | 58.3 ns (57.9 to 61.1) | 60.1 ns (59.9 to 63.2) | 357 ns (355 to 371) |
| `records with big ids`, 1,000,035 bytes | at the end | 3.99 ms (3.96 to 4.21) | 4.02 ms (3.97 to 4.33) | 3.99 ms (3.97 to 4.30) |
| `records with big ids`, 4,000,017 bytes | after the first byte | 58.3 ns (57.9 to 60.9) | 60.2 ns (59.9 to 67.4) | 361 ns (356 to 502) |
| `records with big ids`, 4,000,017 bytes | at the end | 16.1 ms (15.9 to 17.6) | 16.6 ms (16.3 to 19.1) | 16.4 ms (16.2 to 17.8) |
| `flat`, 207 bytes | after the first byte | 58.6 ns (58.3 to 60.7) | 59.8 ns (59.6 to 63.1) | 356 ns (354 to 365) |
| `flat`, 207 bytes | at the end | 648 ns (644 to 694) | 745 ns (738 to 797) | 1.07 µs (1.07 to 1.11) |
| `flat`, 10,010 bytes | after the first byte | 59.0 ns (58.5 to 61.7) | 59.8 ns (59.6 to 64.3) | 356 ns (354 to 370) |
| `flat`, 10,010 bytes | at the end | 27.5 µs (27.4 to 28.9) | 35.5 µs (35.2 to 36.8) | 35.8 µs (35.5 to 38.9) |
| `flat`, 100,016 bytes | after the first byte | 58.5 ns (58.1 to 62.7) | 60.1 ns (59.6 to 64.4) | 356 ns (351 to 383) |
| `flat`, 100,016 bytes | at the end | 271 µs (269 to 296) | 351 µs (346 to 390) | 348 µs (346 to 384) |
| `flat`, 1,000,002 bytes | after the first byte | 58.5 ns (58.1 to 61.3) | 63.5 ns (59.6 to 69.9) | 356 ns (353 to 454) |
| `flat`, 1,000,002 bytes | at the end | 2.66 ms (2.65 to 2.76) | 3.67 ms (3.58 to 3.89) | 3.60 ms (3.57 to 3.97) |
| `flat`, 4,000,022 bytes | after the first byte | 58.4 ns (58.1 to 61.8) | 59.9 ns (59.6 to 61.2) | 354 ns (352 to 378) |
| `flat`, 4,000,022 bytes | at the end | 10.6 ms (10.5 to 11.0) | 14.8 ms (14.4 to 15.7) | 14.5 ms (14.4 to 16.3) |
| `nested`, 393 bytes | after the first byte | 58.4 ns (58.0 to 64.7) | 60.2 ns (59.9 to 62.4) | 353 ns (351 to 374) |
| `nested`, 393 bytes | at the end | 2.61 µs (2.59 to 2.75) | 2.98 µs (2.96 to 3.41) | 3.31 µs (3.29 to 3.87) |
| `nested`, 12,292 bytes | after the first byte | 58.4 ns (58.1 to 59.8) | 60.1 ns (59.9 to 65.2) | 356 ns (351 to 379) |
| `nested`, 12,292 bytes | at the end | 75.2 µs (74.9 to 79.2) | 91.5 µs (91.2 to 96.6) | 91.9 µs (91.4 to 97.1) |
| `nested`, 102,426 bytes | after the first byte | 58.1 ns (57.8 to 61.8) | 60.1 ns (59.9 to 63.6) | 353 ns (350 to 373) |
| `nested`, 102,426 bytes | at the end | 623 µs (620 to 669) | 754 µs (750 to 917) | 753 µs (750 to 868) |
| `nested`, 1,003,766 bytes | after the first byte | 58.5 ns (58.2 to 61.1) | 60.2 ns (59.9 to 65.6) | 357 ns (353 to 375) |
| `nested`, 1,003,766 bytes | at the end | 6.13 ms (6.08 to 6.47) | 11.9 ms (10.2 to 14.9) | 10.5 ms (9.98 to 14.5) |
| `nested`, 4,002,770 bytes | after the first byte | 58.3 ns (58.0 to 63.0) | 60.2 ns (59.9 to 64.1) | 357 ns (355 to 376) |
| `nested`, 4,002,770 bytes | at the end | 24.4 ms (24.3 to 25.4) | 56.8 ms (55.3 to 60.1) | 55.8 ms (52.1 to 60.3) |
| `strings`, 204 bytes | after the first byte | 58.2 ns (57.9 to 67.8) | 60.5 ns (59.9 to 66.8) | 358 ns (354 to 554) |
| `strings`, 204 bytes | at the end | 280 ns (272 to 290) | 291 ns (284 to 312) | 581 ns (574 to 623) |
| `strings`, 12,298 bytes | after the first byte | 58.3 ns (58.1 to 62.3) | 60.2 ns (59.9 to 74.0) | 355 ns (353 to 410) |
| `strings`, 12,298 bytes | at the end | 12.0 µs (11.9 to 12.9) | 12.0 µs (11.9 to 13.5) | 12.3 µs (12.2 to 17.0) |
| `strings`, 102,476 bytes | after the first byte | 58.5 ns (58.2 to 62.1) | 60.1 ns (59.9 to 63.6) | 355 ns (352 to 371) |
| `strings`, 102,476 bytes | at the end | 99.3 µs (98.8 to 103) | 99.8 µs (99.2 to 103) | 99.9 µs (99.6 to 106) |
| `strings`, 1,000,157 bytes | after the first byte | 58.4 ns (58.0 to 60.0) | 60.1 ns (59.9 to 64.5) | 355 ns (353 to 380) |
| `strings`, 1,000,157 bytes | at the end | 966 µs (962 to 1,114) | 975 µs (970 to 1,037) | 974 µs (969 to 1,017) |
| `strings`, 4,000,625 bytes | after the first byte | 58.3 ns (58.0 to 62.5) | 60.1 ns (59.9 to 64.7) | 356 ns (355 to 374) |
| `strings`, 4,000,625 bytes | at the end | 3.87 ms (3.85 to 4.19) | 4.29 ms (4.23 to 4.64) | 4.25 ms (4.22 to 4.69) |

### Invalid JSON, PHP 8.5.13, opcache and JIT

Each cell is the median of 30 samples, then the least and the greatest sample.

| Document | Where the text is invalid | `json_validate()` | `json_decode()` | `json_decode()` with `JSON_THROW_ON_ERROR` |
| --- | --- | --- | --- | --- |
| `records`, 276 bytes | after the first byte | 52.6 ns (52.3 to 55.5) | 51.3 ns (51.0 to 53.2) | 350 ns (347 to 374) |
| `records`, 276 bytes | at the end | 1.15 µs (1.14 to 1.20) | 1.30 µs (1.29 to 1.35) | 1.65 µs (1.64 to 1.76) |
| `records`, 10,003 bytes | after the first byte | 52.8 ns (52.4 to 61.8) | 51.3 ns (51.0 to 60.0) | 349 ns (345 to 377) |
| `records`, 10,003 bytes | at the end | 39.5 µs (39.2 to 42.4) | 44.7 µs (44.2 to 46.5) | 45.2 µs (44.8 to 48.2) |
| `records`, 100,120 bytes | after the first byte | 52.7 ns (52.2 to 57.8) | 51.2 ns (51.0 to 54.4) | 349 ns (346 to 365) |
| `records`, 100,120 bytes | at the end | 391 µs (388 to 410) | 446 µs (442 to 469) | 447 µs (444 to 470) |
| `records`, 1,000,075 bytes | after the first byte | 52.6 ns (52.3 to 54.8) | 51.2 ns (51.0 to 52.5) | 351 ns (345 to 359) |
| `records`, 1,000,075 bytes | at the end | 3.88 ms (3.86 to 4.05) | 4.43 ms (4.41 to 4.72) | 4.43 ms (4.41 to 4.76) |
| `records`, 4,000,094 bytes | after the first byte | 52.7 ns (52.5 to 56.0) | 51.3 ns (51.0 to 53.8) | 355 ns (350 to 368) |
| `records`, 4,000,094 bytes | at the end | 15.5 ms (15.4 to 16.4) | 18.5 ms (18.0 to 19.9) | 18.5 ms (17.9 to 23.3) |
| `records with big ids`, 314 bytes | after the first byte | 52.6 ns (52.3 to 56.0) | 51.2 ns (51.0 to 53.9) | 353 ns (347 to 374) |
| `records with big ids`, 314 bytes | at the end | 1.31 µs (1.29 to 1.35) | 1.30 µs (1.29 to 1.37) | 1.61 µs (1.59 to 1.69) |
| `records with big ids`, 10,047 bytes | after the first byte | 52.6 ns (52.3 to 55.0) | 51.1 ns (51.0 to 53.0) | 349 ns (345 to 375) |
| `records with big ids`, 10,047 bytes | at the end | 39.9 µs (39.7 to 52.8) | 39.9 µs (39.5 to 42.9) | 40.1 µs (39.8 to 42.3) |
| `records with big ids`, 100,109 bytes | after the first byte | 52.6 ns (52.4 to 53.0) | 51.1 ns (51.0 to 54.6) | 350 ns (346 to 378) |
| `records with big ids`, 100,109 bytes | at the end | 396 µs (394 to 410) | 398 µs (396 to 404) | 398 µs (397 to 423) |
| `records with big ids`, 1,000,035 bytes | after the first byte | 52.7 ns (52.3 to 54.3) | 51.1 ns (51.0 to 53.3) | 352 ns (348 to 367) |
| `records with big ids`, 1,000,035 bytes | at the end | 3.99 ms (3.97 to 4.21) | 4.03 ms (3.97 to 4.33) | 4.00 ms (3.97 to 4.42) |
| `records with big ids`, 4,000,017 bytes | after the first byte | 52.7 ns (52.3 to 56.1) | 51.2 ns (51.0 to 52.2) | 354 ns (349 to 362) |
| `records with big ids`, 4,000,017 bytes | at the end | 16.0 ms (15.9 to 16.4) | 16.6 ms (16.3 to 17.9) | 16.4 ms (16.2 to 17.5) |
| `flat`, 207 bytes | after the first byte | 52.8 ns (52.5 to 61.8) | 50.9 ns (50.7 to 59.1) | 352 ns (351 to 422) |
| `flat`, 207 bytes | at the end | 665 ns (643 to 814) | 763 ns (748 to 861) | 1.07 µs (1.07 to 1.11) |
| `flat`, 10,010 bytes | after the first byte | 52.7 ns (52.5 to 56.0) | 50.9 ns (50.7 to 54.7) | 350 ns (348 to 372) |
| `flat`, 10,010 bytes | at the end | 28.7 µs (28.0 to 29.3) | 36.2 µs (35.4 to 38.4) | 36.0 µs (35.8 to 38.0) |
| `flat`, 100,016 bytes | after the first byte | 52.6 ns (52.5 to 54.3) | 50.9 ns (50.7 to 53.6) | 350 ns (348 to 381) |
| `flat`, 100,016 bytes | at the end | 281 µs (269 to 296) | 350 µs (347 to 366) | 351 µs (347 to 365) |
| `flat`, 1,000,002 bytes | after the first byte | 52.8 ns (52.6 to 55.7) | 50.8 ns (50.7 to 53.3) | 349 ns (346 to 370) |
| `flat`, 1,000,002 bytes | at the end | 2.78 ms (2.66 to 2.93) | 3.65 ms (3.58 to 4.08) | 3.61 ms (3.57 to 3.88) |
| `flat`, 4,000,022 bytes | after the first byte | 53.0 ns (52.5 to 56.0) | 50.9 ns (50.8 to 56.5) | 352 ns (349 to 364) |
| `flat`, 4,000,022 bytes | at the end | 11.0 ms (10.6 to 11.3) | 14.8 ms (14.4 to 16.0) | 14.8 ms (14.4 to 16.1) |
| `nested`, 393 bytes | after the first byte | 52.8 ns (52.3 to 60.7) | 51.3 ns (51.0 to 59.2) | 351 ns (347 to 586) |
| `nested`, 393 bytes | at the end | 2.72 µs (2.60 to 2.87) | 3.08 µs (3.02 to 3.63) | 3.43 µs (3.39 to 5.64) |
| `nested`, 12,292 bytes | after the first byte | 53.5 ns (52.3 to 74.0) | 52.1 ns (51.0 to 56.7) | 349 ns (345 to 558) |
| `nested`, 12,292 bytes | at the end | 79.4 µs (76.8 to 120) | 95.4 µs (92.1 to 158) | 95.5 µs (94.3 to 108) |
| `nested`, 102,426 bytes | after the first byte | 52.6 ns (52.3 to 54.6) | 51.2 ns (51.0 to 53.7) | 353 ns (349 to 362) |
| `nested`, 102,426 bytes | at the end | 655 µs (631 to 685) | 780 µs (761 to 915) | 780 µs (763 to 890) |
| `nested`, 1,003,766 bytes | after the first byte | 52.6 ns (52.3 to 55.1) | 51.3 ns (51.0 to 54.7) | 352 ns (349 to 362) |
| `nested`, 1,003,766 bytes | at the end | 6.38 ms (6.11 to 6.71) | 11.6 ms (10.2 to 14.9) | 10.4 ms (10.0 to 13.5) |
| `nested`, 4,002,770 bytes | after the first byte | 52.8 ns (52.5 to 56.1) | 51.4 ns (51.0 to 54.7) | 353 ns (349 to 366) |
| `nested`, 4,002,770 bytes | at the end | 25.5 ms (24.9 to 28.3) | 57.3 ms (56.3 to 63.2) | 56.1 ms (54.0 to 58.3) |
| `strings`, 204 bytes | after the first byte | 52.7 ns (52.2 to 56.9) | 51.2 ns (51.0 to 52.8) | 351 ns (348 to 368) |
| `strings`, 204 bytes | at the end | 267 ns (266 to 277) | 276 ns (275 to 296) | 571 ns (568 to 619) |
| `strings`, 12,298 bytes | after the first byte | 52.7 ns (52.2 to 56.2) | 51.2 ns (51.0 to 52.8) | 351 ns (348 to 367) |
| `strings`, 12,298 bytes | at the end | 12.0 µs (11.9 to 12.5) | 12.0 µs (11.9 to 12.9) | 12.3 µs (12.2 to 13.3) |
| `strings`, 102,476 bytes | after the first byte | 52.6 ns (52.2 to 55.3) | 51.2 ns (51.0 to 53.0) | 349 ns (347 to 380) |
| `strings`, 102,476 bytes | at the end | 99.4 µs (98.8 to 114) | 99.6 µs (99.2 to 106) | 100 µs (99.6 to 106) |
| `strings`, 1,000,157 bytes | after the first byte | 52.6 ns (52.2 to 54.8) | 51.2 ns (51.0 to 53.2) | 351 ns (348 to 360) |
| `strings`, 1,000,157 bytes | at the end | 967 µs (962 to 1,015) | 976 µs (971 to 1,068) | 974 µs (970 to 1,039) |
| `strings`, 4,000,625 bytes | after the first byte | 52.7 ns (52.4 to 56.2) | 51.2 ns (51.0 to 53.4) | 350 ns (347 to 367) |
| `strings`, 4,000,625 bytes | at the end | 3.86 ms (3.85 to 4.07) | 4.30 ms (4.25 to 4.71) | 4.26 ms (4.23 to 5.11) |

### Invalid JSON, PHP 8.6.0, defaults

Each cell is the median of 30 samples, then the least and the greatest sample.

| Document | Where the text is invalid | `json_validate()` | `json_decode()` | `json_decode()` with `JSON_THROW_ON_ERROR` |
| --- | --- | --- | --- | --- |
| `records`, 276 bytes | after the first byte | 62.7 ns (62.4 to 64.0) | 70.3 ns (70.1 to 74.4) | 498 ns (488 to 541) |
| `records`, 276 bytes | at the end | 1.26 µs (1.24 to 1.33) | 1.50 µs (1.44 to 1.60) | 1.97 µs (1.94 to 2.16) |
| `records`, 10,003 bytes | after the first byte | 62.7 ns (62.5 to 66.4) | 70.5 ns (70.1 to 75.4) | 501 ns (490 to 527) |
| `records`, 10,003 bytes | at the end | 42.9 µs (42.7 to 45.4) | 49.8 µs (48.7 to 54.4) | 50.9 µs (49.3 to 53.4) |
| `records`, 100,120 bytes | after the first byte | 62.7 ns (62.4 to 66.1) | 70.5 ns (70.0 to 75.2) | 502 ns (491 to 524) |
| `records`, 100,120 bytes | at the end | 426 µs (424 to 455) | 500 µs (481 to 534) | 503 µs (484 to 545) |
| `records`, 1,000,075 bytes | after the first byte | 62.7 ns (62.3 to 66.6) | 70.3 ns (70.2 to 73.4) | 502 ns (488 to 520) |
| `records`, 1,000,075 bytes | at the end | 4.22 ms (4.21 to 5.03) | 4.99 ms (4.78 to 5.40) | 4.94 ms (4.77 to 5.45) |
| `records`, 4,000,094 bytes | after the first byte | 62.9 ns (62.5 to 70.3) | 70.4 ns (70.1 to 85.8) | 503 ns (494 to 1,128) |
| `records`, 4,000,094 bytes | at the end | 16.9 ms (16.8 to 17.5) | 20.7 ms (20.0 to 21.3) | 20.5 ms (19.7 to 22.2) |
| `records with big ids`, 314 bytes | after the first byte | 62.5 ns (62.2 to 66.8) | 70.3 ns (69.8 to 75.8) | 505 ns (494 to 543) |
| `records with big ids`, 314 bytes | at the end | 1.46 µs (1.44 to 1.67) | 1.54 µs (1.48 to 2.00) | 1.99 µs (1.95 to 2.14) |
| `records with big ids`, 10,047 bytes | after the first byte | 62.5 ns (62.0 to 64.3) | 70.6 ns (70.3 to 75.8) | 502 ns (493 to 531) |
| `records with big ids`, 10,047 bytes | at the end | 44.1 µs (43.8 to 47.2) | 46.0 µs (43.8 to 50.0) | 46.6 µs (44.9 to 51.2) |
| `records with big ids`, 100,109 bytes | after the first byte | 62.5 ns (62.0 to 79.5) | 70.7 ns (70.3 to 144) | 499 ns (487 to 533) |
| `records with big ids`, 100,109 bytes | at the end | 438 µs (435 to 489) | 456 µs (434 to 558) | 459 µs (438 to 497) |
| `records with big ids`, 1,000,035 bytes | after the first byte | 62.6 ns (62.2 to 69.4) | 70.9 ns (70.3 to 80.7) | 502 ns (486 to 830) |
| `records with big ids`, 1,000,035 bytes | at the end | 4.43 ms (4.38 to 6.74) | 4.61 ms (4.43 to 7.00) | 4.58 ms (4.38 to 4.91) |
| `records with big ids`, 4,000,017 bytes | after the first byte | 62.7 ns (61.9 to 64.2) | 70.6 ns (70.3 to 73.0) | 504 ns (492 to 539) |
| `records with big ids`, 4,000,017 bytes | at the end | 17.7 ms (17.6 to 18.1) | 19.0 ms (18.1 to 22.0) | 18.8 ms (18.0 to 19.8) |
| `flat`, 207 bytes | after the first byte | 62.2 ns (61.9 to 65.9) | 70.5 ns (70.2 to 73.4) | 501 ns (490 to 535) |
| `flat`, 207 bytes | at the end | 801 ns (789 to 861) | 899 ns (885 to 951) | 1.36 µs (1.34 to 1.44) |
| `flat`, 10,010 bytes | after the first byte | 62.5 ns (62.0 to 67.0) | 70.6 ns (70.2 to 75.7) | 500 ns (488 to 526) |
| `flat`, 10,010 bytes | at the end | 34.7 µs (34.0 to 36.2) | 40.0 µs (39.7 to 43.0) | 40.5 µs (40.3 to 43.5) |
| `flat`, 100,016 bytes | after the first byte | 62.2 ns (62.0 to 63.3) | 70.3 ns (70.1 to 75.8) | 499 ns (488 to 526) |
| `flat`, 100,016 bytes | at the end | 335 µs (333 to 350) | 393 µs (389 to 417) | 393 µs (390 to 405) |
| `flat`, 1,000,002 bytes | after the first byte | 62.3 ns (62.0 to 64.5) | 70.4 ns (70.1 to 74.7) | 500 ns (487 to 530) |
| `flat`, 1,000,002 bytes | at the end | 3.33 ms (3.29 to 3.55) | 4.13 ms (4.01 to 4.45) | 4.04 ms (4.01 to 4.59) |
| `flat`, 4,000,022 bytes | after the first byte | 62.3 ns (62.1 to 66.0) | 70.5 ns (70.0 to 74.2) | 499 ns (491 to 539) |
| `flat`, 4,000,022 bytes | at the end | 13.3 ms (13.1 to 16.4) | 16.5 ms (16.2 to 17.8) | 16.4 ms (16.1 to 17.9) |
| `nested`, 393 bytes | after the first byte | 62.6 ns (62.0 to 67.0) | 70.6 ns (70.0 to 75.5) | 503 ns (491 to 534) |
| `nested`, 393 bytes | at the end | 2.76 µs (2.73 to 2.95) | 3.20 µs (3.15 to 3.44) | 3.69 µs (3.64 to 3.92) |
| `nested`, 12,292 bytes | after the first byte | 62.5 ns (62.3 to 66.2) | 70.6 ns (70.2 to 76.8) | 499 ns (493 to 541) |
| `nested`, 12,292 bytes | at the end | 79.5 µs (79.0 to 82.0) | 95.9 µs (95.2 to 103) | 96.4 µs (95.9 to 102) |
| `nested`, 102,426 bytes | after the first byte | 62.5 ns (62.1 to 64.6) | 70.5 ns (70.3 to 74.4) | 500 ns (487 to 527) |
| `nested`, 102,426 bytes | at the end | 659 µs (652 to 699) | 786 µs (783 to 925) | 788 µs (784 to 961) |
| `nested`, 1,003,766 bytes | after the first byte | 62.5 ns (62.3 to 65.3) | 70.5 ns (70.3 to 76.2) | 500 ns (489 to 528) |
| `nested`, 1,003,766 bytes | at the end | 6.46 ms (6.38 to 6.84) | 11.4 ms (9.69 to 14.8) | 10.4 ms (9.61 to 14.4) |
| `nested`, 4,002,770 bytes | after the first byte | 62.6 ns (62.1 to 67.3) | 70.6 ns (70.1 to 73.3) | 500 ns (484 to 541) |
| `nested`, 4,002,770 bytes | at the end | 25.8 ms (25.4 to 27.2) | 55.3 ms (53.0 to 60.1) | 53.9 ms (51.8 to 57.7) |
| `strings`, 204 bytes | after the first byte | 62.5 ns (62.2 to 67.5) | 70.7 ns (70.3 to 76.5) | 498 ns (488 to 526) |
| `strings`, 204 bytes | at the end | 364 ns (359 to 384) | 375 ns (374 to 395) | 815 ns (804 to 866) |
| `strings`, 12,298 bytes | after the first byte | 62.6 ns (61.9 to 97.1) | 70.7 ns (70.3 to 92.2) | 503 ns (487 to 529) |
| `strings`, 12,298 bytes | at the end | 16.2 µs (16.1 to 17.3) | 16.4 µs (16.2 to 17.3) | 16.8 µs (16.6 to 18.1) |
| `strings`, 102,476 bytes | after the first byte | 62.4 ns (61.8 to 66.4) | 70.7 ns (70.3 to 75.6) | 500 ns (490 to 543) |
| `strings`, 102,476 bytes | at the end | 135 µs (134 to 143) | 136 µs (135 to 156) | 136 µs (136 to 158) |
| `strings`, 1,000,157 bytes | after the first byte | 62.5 ns (62.1 to 86.2) | 70.6 ns (70.3 to 113) | 501 ns (488 to 604) |
| `strings`, 1,000,157 bytes | at the end | 1.32 ms (1.32 to 1.45) | 1.33 ms (1.32 to 1.44) | 1.33 ms (1.32 to 1.42) |
| `strings`, 4,000,625 bytes | after the first byte | 62.5 ns (62.3 to 68.3) | 70.8 ns (70.3 to 76.9) | 503 ns (481 to 675) |
| `strings`, 4,000,625 bytes | at the end | 5.29 ms (5.26 to 5.91) | 5.92 ms (5.70 to 6.60) | 5.74 ms (5.67 to 7.03) |

### Invalid JSON, PHP 8.6.0, opcache

Each cell is the median of 30 samples, then the least and the greatest sample.

| Document | Where the text is invalid | `json_validate()` | `json_decode()` | `json_decode()` with `JSON_THROW_ON_ERROR` |
| --- | --- | --- | --- | --- |
| `records`, 276 bytes | after the first byte | 61.1 ns (60.8 to 65.4) | 62.5 ns (61.9 to 65.2) | 484 ns (469 to 559) |
| `records`, 276 bytes | at the end | 1.26 µs (1.24 to 1.94) | 1.50 µs (1.45 to 1.63) | 1.98 µs (1.95 to 2.63) |
| `records`, 10,003 bytes | after the first byte | 60.9 ns (60.7 to 63.3) | 62.3 ns (62.0 to 64.8) | 483 ns (474 to 496) |
| `records`, 10,003 bytes | at the end | 42.9 µs (42.7 to 45.2) | 49.3 µs (48.6 to 54.0) | 50.4 µs (49.1 to 52.9) |
| `records`, 100,120 bytes | after the first byte | 60.9 ns (60.6 to 65.2) | 62.4 ns (62.1 to 63.8) | 484 ns (472 to 573) |
| `records`, 100,120 bytes | at the end | 426 µs (423 to 505) | 505 µs (486 to 577) | 508 µs (484 to 533) |
| `records`, 1,000,075 bytes | after the first byte | 60.9 ns (60.7 to 73.4) | 62.4 ns (62.0 to 66.1) | 484 ns (475 to 517) |
| `records`, 1,000,075 bytes | at the end | 4.24 ms (4.21 to 4.48) | 5.01 ms (4.81 to 5.48) | 4.92 ms (4.77 to 5.54) |
| `records`, 4,000,094 bytes | after the first byte | 61.0 ns (60.7 to 66.1) | 62.4 ns (62.0 to 68.9) | 486 ns (480 to 526) |
| `records`, 4,000,094 bytes | at the end | 16.9 ms (16.8 to 18.3) | 20.6 ms (20.0 to 21.7) | 20.5 ms (19.6 to 23.6) |
| `records with big ids`, 314 bytes | after the first byte | 60.9 ns (60.7 to 62.1) | 62.3 ns (62.0 to 64.5) | 485 ns (475 to 519) |
| `records with big ids`, 314 bytes | at the end | 1.45 µs (1.44 to 1.49) | 1.52 µs (1.48 to 1.71) | 1.97 µs (1.92 to 2.15) |
| `records with big ids`, 10,047 bytes | after the first byte | 61.4 ns (61.0 to 66.7) | 62.4 ns (61.8 to 114) | 488 ns (479 to 518) |
| `records with big ids`, 10,047 bytes | at the end | 44.2 µs (43.8 to 47.7) | 45.5 µs (44.0 to 48.2) | 47.2 µs (44.6 to 50.6) |
| `records with big ids`, 100,109 bytes | after the first byte | 61.4 ns (60.8 to 65.3) | 62.2 ns (61.9 to 106) | 487 ns (478 to 526) |
| `records with big ids`, 100,109 bytes | at the end | 438 µs (435 to 674) | 458 µs (434 to 495) | 459 µs (440 to 501) |
| `records with big ids`, 1,000,035 bytes | after the first byte | 61.3 ns (61.0 to 65.7) | 62.2 ns (61.9 to 64.8) | 484 ns (475 to 536) |
| `records with big ids`, 1,000,035 bytes | at the end | 4.40 ms (4.38 to 5.20) | 4.60 ms (4.39 to 4.94) | 4.57 ms (4.42 to 4.84) |
| `records with big ids`, 4,000,017 bytes | after the first byte | 61.2 ns (61.0 to 62.6) | 62.1 ns (61.7 to 66.6) | 487 ns (482 to 507) |
| `records with big ids`, 4,000,017 bytes | at the end | 17.7 ms (17.6 to 18.4) | 18.9 ms (18.4 to 19.8) | 18.6 ms (17.9 to 20.0) |
| `flat`, 207 bytes | after the first byte | 60.8 ns (60.6 to 64.0) | 61.7 ns (61.5 to 64.4) | 484 ns (477 to 509) |
| `flat`, 207 bytes | at the end | 794 ns (788 to 819) | 880 ns (874 to 914) | 1.35 µs (1.34 to 1.45) |
| `flat`, 10,010 bytes | after the first byte | 61.1 ns (60.7 to 63.7) | 61.8 ns (61.5 to 63.8) | 483 ns (475 to 514) |
| `flat`, 10,010 bytes | at the end | 34.3 µs (33.6 to 35.5) | 40.1 µs (39.9 to 42.8) | 40.6 µs (40.5 to 41.8) |
| `flat`, 100,016 bytes | after the first byte | 60.9 ns (60.6 to 62.6) | 61.7 ns (61.4 to 63.7) | 484 ns (475 to 515) |
| `flat`, 100,016 bytes | at the end | 335 µs (333 to 350) | 393 µs (389 to 418) | 392 µs (390 to 430) |
| `flat`, 1,000,002 bytes | after the first byte | 61.0 ns (60.7 to 65.5) | 61.8 ns (61.4 to 66.9) | 484 ns (476 to 516) |
| `flat`, 1,000,002 bytes | at the end | 3.33 ms (3.30 to 3.70) | 4.07 ms (4.01 to 4.58) | 4.03 ms (4.00 to 4.40) |
| `flat`, 4,000,022 bytes | after the first byte | 61.1 ns (60.7 to 64.0) | 61.8 ns (61.5 to 64.3) | 483 ns (476 to 520) |
| `flat`, 4,000,022 bytes | at the end | 13.2 ms (13.1 to 13.9) | 16.5 ms (16.2 to 17.5) | 16.3 ms (16.1 to 17.6) |
| `nested`, 393 bytes | after the first byte | 60.8 ns (60.6 to 62.8) | 62.1 ns (61.6 to 65.9) | 485 ns (479 to 618) |
| `nested`, 393 bytes | at the end | 2.74 µs (2.73 to 3.00) | 3.21 µs (3.18 to 4.30) | 3.69 µs (3.65 to 3.85) |
| `nested`, 12,292 bytes | after the first byte | 61.2 ns (60.9 to 64.8) | 62.6 ns (61.7 to 65.2) | 483 ns (474 to 512) |
| `nested`, 12,292 bytes | at the end | 79.6 µs (79.2 to 128) | 97.0 µs (95.7 to 103) | 97.9 µs (96.2 to 164) |
| `nested`, 102,426 bytes | after the first byte | 61.2 ns (60.8 to 65.5) | 62.1 ns (61.8 to 66.1) | 483 ns (475 to 518) |
| `nested`, 102,426 bytes | at the end | 658 µs (651 to 699) | 789 µs (778 to 927) | 789 µs (784 to 923) |
| `nested`, 1,003,766 bytes | after the first byte | 61.3 ns (60.7 to 64.1) | 62.2 ns (61.8 to 91.4) | 486 ns (476 to 554) |
| `nested`, 1,003,766 bytes | at the end | 6.45 ms (6.39 to 10.3) | 11.1 ms (9.76 to 17.7) | 10.4 ms (9.66 to 14.5) |
| `nested`, 4,002,770 bytes | after the first byte | 61.2 ns (61.0 to 65.8) | 62.2 ns (61.7 to 65.7) | 486 ns (474 to 514) |
| `nested`, 4,002,770 bytes | at the end | 25.7 ms (25.4 to 28.3) | 55.0 ms (52.8 to 58.0) | 53.9 ms (52.1 to 58.1) |
| `strings`, 204 bytes | after the first byte | 61.1 ns (60.8 to 64.9) | 62.2 ns (61.8 to 65.5) | 486 ns (473 to 523) |
| `strings`, 204 bytes | at the end | 358 ns (356 to 376) | 372 ns (370 to 386) | 799 ns (794 to 839) |
| `strings`, 12,298 bytes | after the first byte | 61.1 ns (60.8 to 62.6) | 62.2 ns (61.7 to 64.9) | 485 ns (477 to 499) |
| `strings`, 12,298 bytes | at the end | 16.3 µs (16.2 to 16.9) | 16.3 µs (16.2 to 17.5) | 16.7 µs (16.6 to 17.9) |
| `strings`, 102,476 bytes | after the first byte | 61.4 ns (60.9 to 64.9) | 62.5 ns (61.8 to 66.9) | 488 ns (478 to 526) |
| `strings`, 102,476 bytes | at the end | 135 µs (134 to 190) | 136 µs (135 to 253) | 137 µs (135 to 146) |
| `strings`, 1,000,157 bytes | after the first byte | 61.1 ns (60.8 to 65.2) | 62.3 ns (61.8 to 66.3) | 487 ns (477 to 523) |
| `strings`, 1,000,157 bytes | at the end | 1.32 ms (1.32 to 1.41) | 1.34 ms (1.32 to 1.44) | 1.33 ms (1.32 to 1.55) |
| `strings`, 4,000,625 bytes | after the first byte | 61.2 ns (60.9 to 64.6) | 62.1 ns (61.7 to 64.6) | 491 ns (483 to 523) |
| `strings`, 4,000,625 bytes | at the end | 5.28 ms (5.26 to 5.64) | 5.77 ms (5.69 to 6.54) | 5.70 ms (5.65 to 6.43) |

### Invalid JSON, PHP 8.6.0, opcache and JIT

Each cell is the median of 30 samples, then the least and the greatest sample.

| Document | Where the text is invalid | `json_validate()` | `json_decode()` | `json_decode()` with `JSON_THROW_ON_ERROR` |
| --- | --- | --- | --- | --- |
| `records`, 276 bytes | after the first byte | 54.3 ns (54.0 to 57.8) | 53.5 ns (53.1 to 55.4) | 486 ns (478 to 514) |
| `records`, 276 bytes | at the end | 1.25 µs (1.24 to 1.32) | 1.48 µs (1.44 to 2.01) | 1.96 µs (1.92 to 2.09) |
| `records`, 10,003 bytes | after the first byte | 54.3 ns (54.1 to 58.9) | 53.3 ns (53.1 to 63.9) | 485 ns (476 to 1,120) |
| `records`, 10,003 bytes | at the end | 43.0 µs (42.6 to 45.4) | 49.8 µs (48.8 to 53.7) | 50.6 µs (49.3 to 55.1) |
| `records`, 100,120 bytes | after the first byte | 54.3 ns (54.1 to 58.5) | 53.3 ns (53.1 to 55.4) | 486 ns (476 to 517) |
| `records`, 100,120 bytes | at the end | 426 µs (423 to 445) | 493 µs (481 to 523) | 493 µs (487 to 515) |
| `records`, 1,000,075 bytes | after the first byte | 54.3 ns (54.1 to 56.6) | 53.3 ns (53.1 to 55.7) | 486 ns (481 to 516) |
| `records`, 1,000,075 bytes | at the end | 4.23 ms (4.21 to 4.37) | 5.01 ms (4.78 to 5.38) | 4.96 ms (4.79 to 5.38) |
| `records`, 4,000,094 bytes | after the first byte | 54.4 ns (54.1 to 56.4) | 53.4 ns (53.1 to 56.2) | 487 ns (479 to 518) |
| `records`, 4,000,094 bytes | at the end | 16.9 ms (16.8 to 17.6) | 20.7 ms (19.7 to 21.8) | 20.4 ms (19.7 to 21.3) |
| `records with big ids`, 314 bytes | after the first byte | 54.3 ns (54.1 to 57.9) | 53.4 ns (53.1 to 69.0) | 487 ns (478 to 782) |
| `records with big ids`, 314 bytes | at the end | 1.45 µs (1.43 to 1.93) | 1.51 µs (1.46 to 1.58) | 1.96 µs (1.91 to 2.02) |
| `records with big ids`, 10,047 bytes | after the first byte | 54.3 ns (54.1 to 56.4) | 53.4 ns (53.1 to 56.4) | 491 ns (481 to 509) |
| `records with big ids`, 10,047 bytes | at the end | 44.2 µs (43.8 to 47.2) | 45.5 µs (44.2 to 48.9) | 46.2 µs (44.9 to 48.9) |
| `records with big ids`, 100,109 bytes | after the first byte | 54.4 ns (54.1 to 57.4) | 53.3 ns (53.1 to 55.1) | 487 ns (479 to 506) |
| `records with big ids`, 100,109 bytes | at the end | 436 µs (435 to 457) | 449 µs (436 to 478) | 452 µs (439 to 487) |
| `records with big ids`, 1,000,035 bytes | after the first byte | 54.5 ns (54.1 to 58.5) | 53.5 ns (53.1 to 70.1) | 491 ns (484 to 542) |
| `records with big ids`, 1,000,035 bytes | at the end | 4.43 ms (4.39 to 5.90) | 4.63 ms (4.40 to 6.71) | 4.57 ms (4.42 to 5.17) |
| `records with big ids`, 4,000,017 bytes | after the first byte | 54.6 ns (54.2 to 57.9) | 53.5 ns (53.1 to 56.7) | 491 ns (482 to 618) |
| `records with big ids`, 4,000,017 bytes | at the end | 17.7 ms (17.6 to 20.9) | 19.1 ms (18.1 to 21.7) | 18.8 ms (17.9 to 23.3) |
| `flat`, 207 bytes | after the first byte | 54.1 ns (53.9 to 59.2) | 52.7 ns (52.5 to 55.6) | 486 ns (477 to 511) |
| `flat`, 207 bytes | at the end | 790 ns (779 to 826) | 872 ns (869 to 902) | 1.34 µs (1.33 to 1.45) |
| `flat`, 10,010 bytes | after the first byte | 54.1 ns (53.8 to 57.4) | 52.8 ns (52.5 to 54.3) | 487 ns (473 to 517) |
| `flat`, 10,010 bytes | at the end | 34.3 µs (33.8 to 37.5) | 40.1 µs (39.8 to 42.1) | 40.6 µs (40.3 to 42.2) |
| `flat`, 100,016 bytes | after the first byte | 54.1 ns (53.8 to 60.7) | 52.7 ns (52.4 to 55.4) | 487 ns (472 to 512) |
| `flat`, 100,016 bytes | at the end | 334 µs (333 to 354) | 393 µs (389 to 420) | 393 µs (390 to 414) |
| `flat`, 1,000,002 bytes | after the first byte | 54.1 ns (53.8 to 57.2) | 52.6 ns (52.4 to 53.6) | 486 ns (480 to 509) |
| `flat`, 1,000,002 bytes | at the end | 3.33 ms (3.29 to 3.53) | 4.10 ms (4.03 to 4.54) | 4.06 ms (4.02 to 4.42) |
| `flat`, 4,000,022 bytes | after the first byte | 54.2 ns (54.0 to 57.0) | 52.7 ns (52.4 to 55.8) | 486 ns (478 to 536) |
| `flat`, 4,000,022 bytes | at the end | 13.3 ms (13.1 to 13.7) | 16.4 ms (16.1 to 18.3) | 16.2 ms (16.1 to 18.4) |
| `nested`, 393 bytes | after the first byte | 54.3 ns (54.1 to 58.3) | 53.3 ns (53.1 to 57.4) | 486 ns (480 to 505) |
| `nested`, 393 bytes | at the end | 2.73 µs (2.70 to 3.04) | 3.22 µs (3.20 to 3.40) | 3.68 µs (3.66 to 4.04) |
| `nested`, 12,292 bytes | after the first byte | 54.4 ns (53.8 to 56.9) | 53.3 ns (53.1 to 56.1) | 486 ns (478 to 514) |
| `nested`, 12,292 bytes | at the end | 79.3 µs (78.5 to 83.1) | 96.2 µs (95.7 to 101) | 96.6 µs (96.3 to 105) |
| `nested`, 102,426 bytes | after the first byte | 54.3 ns (54.2 to 56.6) | 53.4 ns (53.1 to 56.4) | 490 ns (481 to 514) |
| `nested`, 102,426 bytes | at the end | 660 µs (650 to 690) | 816 µs (787 to 1,290) | 793 µs (788 to 909) |
| `nested`, 1,003,766 bytes | after the first byte | 54.5 ns (54.2 to 171) | 53.4 ns (53.2 to 141) | 488 ns (480 to 535) |
| `nested`, 1,003,766 bytes | at the end | 6.48 ms (6.40 to 9.57) | 12.7 ms (9.67 to 17.1) | 10.5 ms (9.57 to 22.0) |
| `nested`, 4,002,770 bytes | after the first byte | 54.4 ns (54.0 to 67.6) | 53.3 ns (53.1 to 55.2) | 490 ns (478 to 513) |
| `nested`, 4,002,770 bytes | at the end | 25.7 ms (25.4 to 26.2) | 55.5 ms (53.5 to 59.1) | 53.8 ms (51.6 to 58.2) |
| `strings`, 204 bytes | after the first byte | 54.3 ns (54.1 to 55.5) | 53.3 ns (53.0 to 56.1) | 486 ns (478 to 505) |
| `strings`, 204 bytes | at the end | 351 ns (349 to 379) | 363 ns (361 to 386) | 807 ns (796 to 858) |
| `strings`, 12,298 bytes | after the first byte | 54.3 ns (54.1 to 57.8) | 53.4 ns (53.1 to 55.7) | 485 ns (478 to 528) |
| `strings`, 12,298 bytes | at the end | 16.3 µs (16.1 to 17.4) | 16.2 µs (16.2 to 17.4) | 16.7 µs (16.6 to 17.7) |
| `strings`, 102,476 bytes | after the first byte | 54.4 ns (54.1 to 58.3) | 53.3 ns (53.1 to 58.4) | 488 ns (480 to 525) |
| `strings`, 102,476 bytes | at the end | 135 µs (134 to 143) | 136 µs (135 to 148) | 136 µs (135 to 141) |
| `strings`, 1,000,157 bytes | after the first byte | 54.5 ns (54.2 to 63.2) | 53.4 ns (53.1 to 56.7) | 487 ns (479 to 511) |
| `strings`, 1,000,157 bytes | at the end | 1.32 ms (1.31 to 1.35) | 1.33 ms (1.32 to 1.37) | 1.33 ms (1.32 to 1.33) |
| `strings`, 4,000,625 bytes | after the first byte | 54.5 ns (54.3 to 58.3) | 53.4 ns (53.1 to 64.0) | 490 ns (479 to 520) |
| `strings`, 4,000,625 bytes | at the end | 5.30 ms (5.27 to 6.99) | 5.88 ms (5.69 to 6.56) | 5.71 ms (5.66 to 6.55) |

<!-- /results -->

## What the results show

A share below is one median time as a percentage of another in the same run. Each range is over the six runs.
"The decode" is `json_decode()` as arrays with `JSON_BIGINT_AS_STRING` unless the sentence says otherwise.

**The check against the decode.** `json_validate()` took between 44% and 100% of the decode. The share depended
on the shape of the document and on its size.

| Shape | The check as a share of the decode |
| --- | --- |
| `records` | 81% to 89%, at every size |
| `records with big ids` | 94% to 100%, at every size. Against a decode without `JSON_BIGINT_AS_STRING` it was 82% to 90%. |
| `flat` | 87% to 88% at 207 bytes, and 72% to 85% at the four larger sizes |
| `nested` | 82% to 89% up to 102,426 bytes, 57% to 62% at 1,003,766 bytes, and 44% to 47% at 4,002,770 bytes |
| `strings` | 95% to 100% up to 1,000,157 bytes, and 90% to 92% at 4,000,625 bytes |

**The check then the decode.** `json_validate()` then `json_decode()` took 173% to 204% of the decode alone. The
two largest `nested` documents are the exception, at 146% to 164%.

**How the text is decoded.**

- Decoding as objects took 97% to 119% of the time of decoding as arrays where neither had
  `JSON_BIGINT_AS_STRING`, and 100% to 119% where both had it. `nested` gave the highest figures, at 97% to 119%
  and 105% to 119%.
- In `records with big ids`, a decode with `JSON_BIGINT_AS_STRING` took 87% to 90% of the same decode without
  it.
- The other four shapes hold no integer above `PHP_INT_MAX`. There a decode with the flag took 97% to 103% of
  the same decode without it, and 90% to 101% in the two largest `nested` documents.

**Memory.** The table gives what the decoded data held, as a multiple of the length of the text. Each range is
over the five sizes.

| Shape | Decoded as arrays | Decoded as objects |
| --- | --- | --- |
| `records` | 7.2 to 8.1 | 7.5 to 8.4 |
| `records with big ids`, with `JSON_BIGINT_AS_STRING` | 6.9 to 7.4 | 7.1 to 7.7 |
| `records with big ids`, without it | 6.5 to 7.1 | 6.8 to 7.4 |
| `flat` | 4.9 to 6.3 | 4.9 to 6.5 |
| `nested` | 21.5 to 22.9 | 23.4 to 25.0 |
| `strings` | 2.0 to 2.3 | 2.0 to 2.3 |

- In the four shapes other than `records with big ids`, the data held the same with `JSON_BIGINT_AS_STRING` as
  without it.
- The three runs of one PHP version gave the same Memory table. The two versions differed only in the two
  largest `flat` documents, by 16 bytes at most.
- The peak during `json_validate()` was 376 bytes, which is also the peak of an empty call. The four `strings`
  documents of 12,298 bytes and more are the exception, at 8,192 bytes.
- The peak during the decode was what the decoded data held. Four `flat` documents are the exception, those of
  207, 100,016, 1,000,002 and 4,000,022 bytes, where the peak was 5.9 to 7.6 times the length of the text.

**Invalid text.**

- With the error after the first byte, `json_validate()` and `json_decode()` without `JSON_THROW_ON_ERROR` each
  took between 51 and 71 ns on every document, whatever its size. `json_decode()` with `JSON_THROW_ON_ERROR`
  took 349 to 383 ns on PHP 8.5.13 and 483 to 505 ns on PHP 8.6.0.
- With the error at the end on PHP 8.5.13, `json_validate()` and `json_decode()` without `JSON_THROW_ON_ERROR`
  each took 95% to 103% of the time it took on the valid text. The decode of the two largest `nested` documents
  is the exception, at 102% to 120%.
- With the error at the end on PHP 8.6.0, each took 104% to 112% of the time it took on the valid text, and 123%
  to 138% in `strings`. The decode of the two largest `nested` documents took 102% to 125%.

**Settings and versions.**

- Within one PHP version, the check's share of the decode differed by at most 4 points between the three
  settings.
- An empty call took 12.4 to 13.6 ns without the JIT and 4.7 to 5.3 ns with it. The shortest of the other times
  in the Times tables is 275 ns.
- The check's share of the decode in `records` was 84% to 89% on PHP 8.5.13 and 81% to 86% on PHP 8.6.0. In
  `flat` at the four larger sizes it was 72% to 81% on PHP 8.5.13 and 80% to 85% on PHP 8.6.0.

**Spread.** In 754 of the 1,050 cells of the Times tables, the greatest sample was within 10% of the median.

## What was not tested

- Another machine or another architecture. Every time here is from one CPU, in a Linux virtual machine on macOS.
- PHP under a web server. Every run is a CLI process.
- Text with white space between its tokens, strings that hold escapes or characters outside ASCII, and a
  document that is mostly numbers.
- Nesting deeper than 200, which includes nesting at and past the depth limit of 512. Documents over 4 MB.
- An error in the middle of the text.
- The time to free the decoded data apart from the time to build it. Every decode time holds both.
- The cost of `JSON_THROW_ON_ERROR` at another depth of calls, or with `zend.exception_ignore_args` on.
- Memory taken from the operating system. The figures are of PHP's allocator.
- The other flags of `json_decode()` and `json_validate()`.
- Why any figure is what it is. That covers the check's share with big integers, the fall of the share in the
  large `nested` documents, and the longer times on PHP 8.6.0 for text that is invalid at its end.
- Whether the two PHP versions differ because of the version or because one build is thread safe.
- A second process for each run. Each run is one process, so the tables do not show how a figure moves from one
  process to the next.