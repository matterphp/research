<?php

declare(strict_types=1);

// The groups of names that test.php sends and that probe.php feeds to parse_str(). Each group has
// the pairs it holds, as a client would hold them before encoding. A group with `raw` is sent in a
// query string and in a URL-encoded body as that exact string, because the string itself is what
// the group tests. Any other group is sent with each name passed through rawurlencode().

return [
    'names' => [
        'about'  => 'The five names of the `parameter-names` case: a dot, a space, a leading space, an opening bracket that is never closed, and a dot inside brackets.',
        'fields' => [['a.b', 'dot'], ['c d', 'space'], [' e', 'leading-space'], ['f[g', 'open-bracket'], ['h[i.j]', 'dot-in-brackets']],
    ],
    'collision' => [
        'about'  => 'The four names of the `parameter-names` case that PHP gives one key.',
        'fields' => [['m.n', 'dot'], ['m_n', 'underscore'], ['m n', 'space'], ['m[n', 'open-bracket']],
    ],
    'repeated' => [
        'about'  => 'The repeated names of the `repeated-parameters` case: a plain name, a name that ends in `[]` and a name with a key, each sent twice.',
        'fields' => [['r', 'one'], ['r', 'two'], ['s[]', 'one'], ['s[]', 'two'], ['t[k]', 'one'], ['t[k]', 'two']],
    ],
    'mixed' => [
        'about'  => 'The mixed names of the `repeated-parameters` case: a plain name then the same name with `[]`, and the reverse.',
        'fields' => [['u', 'one'], ['u[]', 'two'], ['v[]', 'one'], ['v', 'two']],
    ],
    'lists' => [
        'about'  => 'The `lists` names of the `array-names` case.',
        'fields' => [['s[]', 'one'], ['s[]', 'two'], ['r', 'one'], ['r', 'two'], ['r', 'three'], ['l[]', 'one'], ['l[]', 'two'], ['l[]', 'three']],
    ],
    'nested' => [
        'about'  => 'The `nested` names of the `array-names` case.',
        'fields' => [['a[b][c]', 'two-deep'], ['d[e][f][g][h]', 'four-deep']],
    ],
    'indexes' => [
        'about'  => 'The `indexes` names of the `array-names` case.',
        'fields' => [['i[0]', 'zero'], ['i[5]', 'five']],
    ],
    'index-then-empty' => [
        'about'  => 'The `index-then-empty` names of the `array-names` case.',
        'fields' => [['j[5]', 'five'], ['j[]', 'next']],
    ],
    'keyed-lists' => [
        'about'  => 'The `keyed-lists` names of the `array-names` case.',
        'fields' => [['k[][b]', 'one'], ['k[][b]', 'two']],
    ],
    'value-then-array' => [
        'about'  => 'The `value-then-array` names of the `array-names` case.',
        'fields' => [['w', 'one'], ['w[b]', 'two']],
    ],
    'array-then-value' => [
        'about'  => 'The `array-then-value` names of the `array-names` case.',
        'fields' => [['x[b]', 'one'], ['x', 'two']],
    ],
    'malformed' => [
        'about'  => 'The `malformed` names of the `array-names` case.',
        'fields' => [['m]n[', 'one'], ['[o]', 'two'], ['p[q]r', 'three'], ['y[[z]]', 'four']],
    ],
    'encoding' => [
        'about'  => 'Values and names that hold a space, a plus sign, an ampersand, an equals sign and a percent sign. The raw string sends a space as `+` and as `%20`, sends the others percent-encoded, sends an equals sign as itself inside a value, and has two percent signs that no hex digits follow.',
        'raw'    => 'plus=a+b&space=a%20b&encoded-plus=a%2Bb&ampersand=a%26b&equals=a%3Db&bare-equals=a=b&percent=a%2520b&cut-short=100%&not-hex=%zz&g+h=plus-in-name&i%2Bj=encoded-plus-in-name&k%26l=ampersand-in-name&o%3Dp=equals-in-name',
        'fields' => [
            ['plus', 'a b'], ['space', 'a b'], ['encoded-plus', 'a+b'], ['ampersand', 'a&b'], ['equals', 'a=b'], ['bare-equals', 'a=b'],
            ['percent', 'a%20b'], ['cut-short', '100%'], ['not-hex', '%zz'],
            ['g h', 'plus-in-name'], ['i+j', 'encoded-plus-in-name'], ['k&l', 'ampersand-in-name'], ['o=p', 'equals-in-name'],
        ],
    ],
    'odd-pairs' => [
        'about'  => 'A pair with no equals sign, a pair with an empty name, a pair with an empty value, and a last pair. The raw string also has two ampersands together and an ampersand at the end.',
        'raw'    => 'bare&=nameless&empty=&&last=one&',
        'fields' => [['bare', ''], ['', 'nameless'], ['empty', ''], ['last', 'one']],
    ],
    'nul-bytes' => [
        'about'  => 'A NUL byte inside a name and inside a value.',
        'raw'    => 'nu%00l=in-name&value=in%00value',
        'fields' => [["nu\0l", 'in-name'], ['value', "in\0value"]],
    ],
    'invalid-utf8' => [
        'about'  => 'Bytes that are not valid UTF-8: `FF` at the start of a name, `FF` inside a value, and `C3 28` as a value.',
        'raw'    => '%FFname=in-name&value=in%FFvalue&pair=%C3%28',
        'fields' => [["\xFFname", 'in-name'], ['value', "in\xFFvalue"], ['pair', "\xC3("]],
    ],
];
