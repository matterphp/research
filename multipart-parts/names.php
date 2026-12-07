<?php

declare(strict_types=1);

// The groups of field names that test.php sends twice each, as a text field and as a file, and that
// probe.php gives to parse_str(). The text field and the file at position N in a group carry the
// number N: the field as its value and the file as its filename, `N.txt`.

return [
    'repeated'         => ['r', 'r'],
    'list-two'         => ['photos[]', 'photos[]'],
    'list-three'       => ['photos[]', 'photos[]', 'photos[]'],
    'nested'           => ['doc[a][b]', 'd[e][f][g][h]'],
    'indexes'          => ['i[0]', 'i[5]'],
    'index-then-empty' => ['j[5]', 'j[]'],
    'keyed-lists'      => ['k[][b]', 'k[][b]'],
    'value-then-array' => ['w', 'w[b]'],
    'array-then-value' => ['x[b]', 'x'],
    'names'            => ['a.b', 'c d', ' e', 'f[g', 'h[i.j]'],
    'collision'        => ['m.n', 'm_n', 'm n', 'm[n'],
    'malformed'        => ['m]n[', '[o]', 'p[q]r', 'y[[z]]'],

    // Names from the groups above, each alone in its request, and one of them followed by a plain name.
    'alone-open-bracket'       => ['f[g'],
    'alone-dot-in-brackets'    => ['h[i.j]'],
    'alone-close-first'        => ['m]n['],
    'alone-leading-bracket'    => ['[o]'],
    'alone-text-after-bracket' => ['p[q]r'],
    'alone-doubled-brackets'   => ['y[[z]]'],
    'open-bracket-then-plain'  => ['f[g', 'ok'],
];
