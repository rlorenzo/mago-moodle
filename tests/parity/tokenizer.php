<?php

/**
 * Checks this package's port of the phpcs tokenizer against phpcs itself: every token of every
 * PHP file under the given paths must match phpcs's (type, content, line, column, level,
 * conditions, nesting, scope, parenthesis, bracket, comment and attribute pointers). The port
 * adds fast paths and an ASCII shortcut to phpcs's code, so this is what keeps them honest.
 *
 *     php tests/parity/tokenizer.php vendor/moodlehq/moodle-cs src
 */

declare(strict_types=1);

$root = dirname(__DIR__, 2);
$paths = array_slice($argv, 1);
if ($paths === []) {
    fwrite(STDERR, "usage: php tests/parity/tokenizer.php <path>...\n");
    exit(2);
}

// phpcs defines its token constants without guards, so it loads first; this package's are guarded.
require $root . '/vendor/squizlabs/php_codesniffer/autoload.php';
require $root . '/vendor/squizlabs/php_codesniffer/src/Util/Tokens.php';
define('PHP_CODESNIFFER_VERBOSITY', 0);
define('PHP_CODESNIFFER_CBF', false);
require $root . '/vendor/autoload.php';

use Rlorenzo\MagoMoodle\Internal\Phpcs\Tokenizers\PHP;

const KEYS = [
    'code',
    'type',
    'content',
    'line',
    'column',
    'length',
    'level',
    'conditions',
    'nested_parenthesis',
    'scope_condition',
    'scope_opener',
    'scope_closer',
    'parenthesis_owner',
    'parenthesis_opener',
    'parenthesis_closer',
    'bracket_opener',
    'bracket_closer',
    'comment_opener',
    'comment_closer',
    'comment_tags',
    'attribute_opener',
    'attribute_closer',
    'sniffCodes',
    'orig_content',
];

// PSR-12 sets tab-width 4, as the moodle standard inherits it.
$config = new PHP_CodeSniffer\Config(['--standard=PSR12', '-q']);
$ruleset = new PHP_CodeSniffer\Ruleset($config);

$files = [];
foreach ($paths as $path) {
    if (is_file($path)) {
        $files[] = $path;
        continue;
    }

    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(
        $path,
        FilesystemIterator::SKIP_DOTS,
    )) as $file) {
        if ($file->getExtension() !== 'php') {
            continue;
        }

        $files[] = $file->getPathname();
    }
}

sort($files);
$failures = 0;
foreach ($files as $path) {
    $content = (string) file_get_contents($path);
    $reference = new PHP_CodeSniffer\Files\LocalFile($path, $ruleset, $config);
    $reference->parse();
    $expected = $reference->getTokens();

    $eol = preg_match("/\r\n?|\n/", $content, $match) === 1 ? $match[0] : "\n";
    $actual = (new PHP($content, $eol, 4))->getTokens();

    if (count($expected) !== count($actual)) {
        echo "{$path}: phpcs has " . count($expected) . ' tokens, the port ' . count($actual) . "\n";
        $failures++;
        continue;
    }

    foreach ($expected as $i => $token) {
        foreach (KEYS as $key) {
            if (($token[$key] ?? null) === ($actual[$i][$key] ?? null)) {
                continue;
            }

            printf(
                "%s: token %d (%s %s) %s: phpcs %s, port %s\n",
                $path,
                $i,
                $token['type'],
                json_encode($token['content']),
                $key,
                json_encode($token[$key] ?? null),
                json_encode($actual[$i][$key] ?? null),
            );
            $failures++;
            continue 3;
        }
    }
}

printf("%d files, %d with differences.\n", count($files), $failures);
exit($failures === 0 ? 0 : 1);
