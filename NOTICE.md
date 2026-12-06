# Third-party code

mago-moodle is licensed under the GNU General Public License v3 or later (see [LICENSE](LICENSE)),
because most of what it runs is moodle-cs, which is.

## moodle-cs

`src/Moodle/` is imported from [moodlehq/moodle-cs](https://github.com/moodlehq/moodle-cs)
(GPL-3.0-or-later, Copyright the Moodle contributors) by `bin/sync-upstream.php`, which rewrites
its namespaces onto this package's phpcs-compatible layer and applies the patches listed in that
script. `src/Moodle/UPSTREAM` records the version imported. The rule descriptions in
`bin/generate-rules.php` are written for this package.

## PHPCSUtils

`src/Internal/PHPCSUtils/` is imported from
[PHPCSStandards/PHPCSUtils](https://github.com/PHPCSStandards/PHPCSUtils) (LGPL-3.0-or-later,
Copyright Juliette Reinders Folmer and contributors) by `bin/sync-upstream.php`, with its namespace
rewritten. Its license text is in [licenses/PHPCSUtils-LGPL-3.0.txt](licenses/PHPCSUtils-LGPL-3.0.txt).

## PHP_CodeSniffer

`src/Internal/Phpcs/` is adapted from
[PHPCSStandards/PHP_CodeSniffer](https://github.com/PHPCSStandards/PHP_CodeSniffer) 4.0.4
(BSD-3-Clause, Copyright Squiz Pty Ltd and PHPCSStandards and contributors): the tokenizer
(`Tokenizers/`, with its debug output removed and fast paths added for the commonest tokens),
`Tokens.php`, `IgnoreList.php`, the token constants (`constants.php`), the helper methods of
`File.php`, the abstract sniffs (`Sniffs/`) and three Generic sniffs moodle-cs extends
(`Standards/Generic/`). Its license text is in
[licenses/PHP_CodeSniffer-BSD-3-Clause.txt](licenses/PHP_CodeSniffer-BSD-3-Clause.txt).

## mago-wordpress

`src/Internal/FileCache.php` is adapted from
[rlorenzo/mago-wordpress](https://github.com/rlorenzo/mago-wordpress) (MIT, Copyright 2026
Rex Lorenzo).
