<?php

/**
 * Imports the moodle-cs sniffs and the PHPCSUtils helpers they use, rewriting their namespaces
 * onto this package's phpcs-compatible layer (src/Internal/Phpcs). The imported code is not
 * hand-edited: re-run this to follow a new moodle-cs release, then regenerate the rule map.
 *
 *     php bin/sync-upstream.php /path/to/moodle-cs /path/to/PHPCSUtils
 *     php bin/sync-upstream.php /path/to/moodle-cs /path/to/PHPCSUtils --check
 *
 * moodle-cs: GPL-3.0-or-later. PHPCSUtils: LGPL-3.0-or-later. See NOTICE.md.
 */

declare(strict_types=1);

$args = array_values(array_filter(array_slice($argv, 1), static fn(string $a): bool => $a !== '--check'));
$check = in_array('--check', $argv, true);
if (count($args) !== 2) {
    fwrite(STDERR, "usage: php bin/sync-upstream.php <moodle-cs dir> <PHPCSUtils dir> [--check]\n");
    exit(2);
}

[$moodleCs, $phpcsUtils] = $args;
$root = dirname(__DIR__);

const REWRITES = [
    'MoodleHQ\\MoodleCS\\moodle\\' => 'Rlorenzo\\MagoMoodle\\Moodle\\',
    'PHP_CodeSniffer\\Files\\DummyFile' => 'Rlorenzo\\MagoMoodle\\Internal\\Phpcs\\DummyFile',
    'PHP_CodeSniffer\\Files\\LocalFile' => 'Rlorenzo\\MagoMoodle\\Internal\\Phpcs\\File',
    'PHP_CodeSniffer\\Files\\File' => 'Rlorenzo\\MagoMoodle\\Internal\\Phpcs\\File',
    'PHP_CodeSniffer\\Sniffs\\' => 'Rlorenzo\\MagoMoodle\\Internal\\Phpcs\\Sniffs\\',
    'PHP_CodeSniffer\\Util\\Tokens' => 'Rlorenzo\\MagoMoodle\\Internal\\Phpcs\\Tokens',
    'PHP_CodeSniffer\\Exceptions\\' => 'Rlorenzo\\MagoMoodle\\Internal\\Phpcs\\Exceptions\\',
    'PHP_CodeSniffer\\Config' => 'Rlorenzo\\MagoMoodle\\Internal\\Phpcs\\Config',
    'PHP_CodeSniffer\\Ruleset' => 'Rlorenzo\\MagoMoodle\\Internal\\Phpcs\\Ruleset',
    'PHP_CodeSniffer\\Standards\\Generic\\Sniffs\\Files\\' => 'Rlorenzo\\MagoMoodle\\Internal\\Phpcs\\Standards\\Generic\\',
    'PHP_CodeSniffer\\Standards\\Generic\\Sniffs\\PHP\\' => 'Rlorenzo\\MagoMoodle\\Internal\\Phpcs\\Standards\\Generic\\',
    'PHPCSUtils\\' => 'Rlorenzo\\MagoMoodle\\Internal\\PHPCSUtils\\',
];

/**
 * Fixes applied on top of the import, each for an upstream bug that would otherwise hang or
 * crash a Mago worker. The search text must match exactly once, so a changed upstream file
 * stops the import instead of silently dropping the fix.
 *
 * @var array<string, list<array{string, string, string}>> file => [search, replace, reason]
 */
const PATCHES = [
    'src/Moodle/Util/Docblocks.php' => [
        [
            "                \$stackPtr = \$phpcsFile->findNext(T_SEMICOLON, \$stackPtr + 1);\n                continue;",
            "                \$stackPtr = \$phpcsFile->findNext(T_SEMICOLON, \$stackPtr + 1);\n                if (\$stackPtr === false) {\n                    // mago-moodle patch: a curly-brace namespace with no `;` after it made\n                    // findNext() restart from the top of the file, looping forever.\n                    return null;\n                }\n\n                continue;",
            'getDocTagFromOpenTag() loops forever on a curly-brace namespace with no semicolon after it.',
        ],
    ],
];

/** @return array<string, string> relative path => rewritten content */
function collect(string $from, string $toPrefix, array $skipDirs): array
{
    $files = [];
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($from, FilesystemIterator::SKIP_DOTS));
    foreach ($iterator as $file) {
        $relative = substr($file->getPathname(), strlen($from) + 1);
        foreach ($skipDirs as $skip) {
            if (str_starts_with($relative, $skip . '/')) {
                continue 2;
            }
        }

        $extension = $file->getExtension();
        if ($extension !== 'php' && $extension !== 'json') {
            continue;
        }

        $content = file_get_contents($file->getPathname());
        if ($extension === 'php') {
            $content = strtr($content, REWRITES);

            // PHPCSUtils' own polyfill for the PHPUnit TestCase is not needed.
        }

        $files[$toPrefix . '/' . $relative] = $content;
    }

    ksort($files);

    return $files;
}

$wanted =
    collect($moodleCs . '/Standards/moodle/Sniffs', 'src/Moodle/Sniffs', [])
    + collect($moodleCs . '/Standards/moodle/Util', 'src/Moodle/Util', [])
    + collect($phpcsUtils . '/PHPCSUtils', 'src/Internal/PHPCSUtils', ['TestUtils', 'Fixers']);

foreach (PATCHES as $path => $patches) {
    foreach ($patches as [$search, $replace, $reason]) {
        if (substr_count($wanted[$path] ?? '', $search) !== 1) {
            fwrite(STDERR, "Patch no longer applies to {$path} ({$reason}): review it against upstream.\n");
            exit(1);
        }

        $wanted[$path] = str_replace($search, $replace, $wanted[$path]);
    }
}

// Record the upstream versions the import came from.
$version = static function (string $dir): string {
    $describe = trim((string) shell_exec('git -C ' . escapeshellarg($dir) . ' describe --tags --always 2>/dev/null'));

    return $describe === '' ? 'unknown' : $describe;
};
$wanted['src/Moodle/UPSTREAM'] = 'moodle-cs ' . $version($moodleCs) . "\nPHPCSUtils " . $version($phpcsUtils) . "\n";

$existing = [];
foreach (['src/Moodle', 'src/Internal/PHPCSUtils'] as $dir) {
    if (!is_dir($root . '/' . $dir)) {
        continue;
    }

    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(
        $root . '/' . $dir,
        FilesystemIterator::SKIP_DOTS,
    ));
    foreach ($iterator as $file) {
        $existing[substr($file->getPathname(), strlen($root) + 1)] = file_get_contents($file->getPathname());
    }
}

$stale = array_diff_key($existing, $wanted);
$changed = array_filter(
    $wanted,
    static fn(string $content, string $path): bool => ($existing[$path] ?? null) !== $content,
    ARRAY_FILTER_USE_BOTH,
);

if ($check) {
    // The UPSTREAM line depends on the checkout; compare the code only.
    unset($changed['src/Moodle/UPSTREAM']);
    if ($changed === [] && $stale === []) {
        echo "Imported code matches upstream.\n";
        exit(0);
    }

    foreach (array_keys($changed) as $path) {
        echo "differs: {$path}\n";
    }

    foreach (array_keys($stale) as $path) {
        echo "stale: {$path}\n";
    }

    exit(1);
}

foreach (array_keys($stale) as $path) {
    unlink($root . '/' . $path);
}

foreach ($changed as $path => $content) {
    if (!is_dir(dirname($root . '/' . $path))) {
        mkdir(dirname($root . '/' . $path), 0o777, true);
    }

    file_put_contents($root . '/' . $path, $content);
}

printf("Imported %d files (%d changed, %d removed).\n", count($wanted), count($changed), count($stale));
