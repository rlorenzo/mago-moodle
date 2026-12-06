<?php

/**
 * Checks the package archive (what Composer users download: `git archive`, which honours the
 * `export-ignore` entries of .gitattributes, as GitHub's dist zip does). Reads the archive's file
 * list on stdin; `just build` runs it:
 *
 *     unzip -Z1 build/mago-moodle.zip | php tests/check-archive.php
 *
 * Fails if a file the extension needs at runtime is missing, or if development-only files
 * (tests, generators, CI config) are shipped.
 */

declare(strict_types=1);

(static function (): void {
    $files = array_values(array_filter(
        array_map('trim', explode("\n", (string) stream_get_contents(STDIN))),
        static fn(string $line): bool => $line !== '' && !str_ends_with($line, '/'),
    ));

    $required = [
        'composer.json',
        'LICENSE',
        'NOTICE.md',
        'README.md',
        'licenses/PHPCSUtils-LGPL-3.0.txt',
        'licenses/PHP_CodeSniffer-BSD-3-Clause.txt',
        'moodle.mago.toml',
        'moodle-extra.mago.toml',
        'moodle600.mago.toml',
        'resources/worker.php',
        'src/MoodleExtension.php',
        'src/Internal/RuleMap.php',
        'src/Internal/Phpcs/constants.php',
        'src/Internal/Phpcs/Tokenizers/PHP.php',
        'src/Moodle/UPSTREAM',
        'src/Moodle/Util/apis.json',
    ];

    $forbidden = ['tests/', 'bin/', 'docs/', '.github/', '.githooks/', 'vendor/', 'build/', 'Justfile', 'mago.toml', 'AGENTS.md', 'CLAUDE.md'];

    $problems = [];
    foreach ($required as $path) {
        if (!in_array($path, $files, strict: true)) {
            $problems[] = "missing: {$path}";
        }
    }

    foreach ($files as $path) {
        foreach ($forbidden as $prefix) {
            if ($path === $prefix || str_starts_with($path, $prefix)) {
                $problems[] = "should not ship: {$path}";
                break;
            }
        }
    }

    $sniffs = count(array_filter($files, static fn(string $path): bool => str_starts_with($path, 'src/Moodle/Sniffs/') && str_ends_with($path, 'Sniff.php')));
    if ($sniffs === 0) {
        $problems[] = 'no moodle-cs sniffs under src/Moodle/Sniffs';
    }

    if ($problems !== []) {
        fwrite(STDERR, "The package archive is wrong:\n  " . implode("\n  ", $problems) . "\n");
        exit(1);
    }

    printf("Package archive: %d files, %d sniff classes, nothing development-only.\n", count($files), $sniffs);
})();
