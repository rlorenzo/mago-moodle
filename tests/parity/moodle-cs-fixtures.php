<?php

/**
 * Runs phpcs (with moodle-cs) and Mago (with this extension) over moodle-cs's own test fixtures
 * and fails on any difference:
 *
 *  - reports: every message, by file, line and moodle-cs code;
 *  - fixes: what `mago lint --fix` leaves against what phpcbf leaves, for every fixture that is
 *    valid PHP (Mago refuses edits to a file that does not parse, by design).
 *
 *     php tests/parity/moodle-cs-fixtures.php /path/to/moodle-cs-checkout
 *
 * The checkout must contain the tests (the Composer dist of moodle-cs does not). Set PHPCS,
 * PHPCBF and MAGO to use other binaries than vendor/bin/*.
 */

declare(strict_types=1);

$root = dirname(__DIR__, 2);
$checkout = $argv[1] ?? '';
$tests = rtrim($checkout, '/') . '/Standards/moodle/Tests';
if (!is_dir($tests)) {
    fwrite(STDERR, "usage: php tests/parity/moodle-cs-fixtures.php <moodle-cs checkout with Standards/moodle/Tests>\n");
    exit(2);
}

require $root . '/vendor/autoload.php';

use Rlorenzo\MagoMoodle\Internal\RuleMap;
use Rlorenzo\MagoMoodle\Internal\Settings;
use Rlorenzo\MagoMoodle\MoodleExtension;

// The tools run inside temporary workspaces, so a relative path given here is resolved first.
$binary = static function (string $variable, string $default): string {
    $path = getenv($variable) ?: $default;

    return realpath($path) ?: $path;
};
$phpcs = $binary('PHPCS', $root . '/vendor/bin/phpcs');
$phpcbf = $binary('PHPCBF', $root . '/vendor/bin/phpcbf');
$mago = $binary('MAGO', $root . '/vendor/bin/mago');

// Left out of the comparison:
//  - the curly_namespace fixtures hang phpcs itself (a moodle-cs loop on a curly-brace namespace
//    with no `;`, patched here, see bin/sync-upstream.php), so there is nothing to compare;
//  - Util/fixtures/moodleutil holds fake Moodle roots for MoodleUtil's own tests. moodle-cs caches
//    the first Moodle root it finds in a static, so with those present the results depend on which
//    file a process checks first, in phpcs and in Mago alike.
const SKIP = '#curly_namespace|^Util/fixtures/moodleutil/#';

$sniffs = implode(',', array_column(RuleMap::RULES, 'sniff'));
$codes = implode(',', array_map(
    static fn($rule): string => $rule->getDefinition()->code,
    MoodleExtension::rules(Settings::defaults()),
));

/** Copies the PHP fixtures into a fresh directory. */
$copy = static function (string $target) use ($tests): void {
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(
        $tests,
        FilesystemIterator::SKIP_DOTS,
    )) as $file) {
        $relative = substr($file->getPathname(), strlen($tests) + 1);
        if (
            !str_contains($relative, 'fixtures')
            || $file->getExtension() !== 'php'
            || preg_match(SKIP, $relative) === 1
        ) {
            continue;
        }

        @mkdir(dirname($target . '/' . $relative), 0o777, true);
        copy($file->getPathname(), $target . '/' . $relative);
    }
};

/** Writes a Mago workspace config that loads this extension. */
$workspace = static function (string $dir) use ($root): void {
    file_put_contents($dir . '/mago.toml', implode("\n", [
        'php-version = "8.3"',
        '[source]',
        'paths = ["."]',
        '[extension-hosts.moodle]',
        'command = ["php", ' . json_encode($root . '/resources/worker.php', JSON_UNESCAPED_SLASHES) . ']',
        '',
    ]));
};

$run = static function (string $command, string $cwd): string {
    $process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $cwd);
    $out = stream_get_contents($pipes[1]);
    $err = stream_get_contents($pipes[2]);
    proc_close($process);
    if (getenv('PARITY_DEBUG')) {
        fwrite(STDERR, "\$ {$command}\n" . substr((string) $err, 0, 2000) . "\n");
    }

    return (string) $out;
};

$base = sys_get_temp_dir() . '/mago-moodle-parity-' . getmypid();
$failed = false;

// Reports.
$reports = $base . '/reports';
mkdir($reports, 0o777, true);
$copy($reports);
$phpcsJson = json_decode(
    $run(
        escapeshellarg($phpcs) . ' --standard=moodle --sniffs=' . $sniffs . ' --extensions=php --report=json -q .',
        $reports,
    ),
    true,
);
$workspace($reports);
$magoJson = json_decode(
    $run(escapeshellarg($mago) . ' lint --only ' . escapeshellarg($codes) . ' --reporting-format json', $reports),
    true,
);
if (!is_array($phpcsJson) || !is_array($magoJson)) {
    fwrite(STDERR, 'could not read the ' . (is_array($phpcsJson) ? 'Mago' : 'phpcs') . " JSON report\n");
    exit(1);
}

$count = static function (array &$into, string $key): void {
    $into[$key] = ($into[$key] ?? 0) + 1;
};
$expected = [];
$internal = [];
foreach ($phpcsJson['files'] as $file => $data) {
    $relative = ltrim(str_starts_with($file, $reports) ? substr($file, strlen($reports)) : $file, './');
    foreach ($data['messages'] as $message) {
        if (str_starts_with($message['source'], 'Internal.')) {
            $internal[$message['source'] . ': ' . $message['message']] = $relative;
            continue;
        }

        $count($expected, "{$relative}:{$message['line']}:{$message['source']}");
    }
}

// phpcs's own failures (a sniff throwing, say) show up as Internal messages; a few are expected
// (Internal.NoCodeFound on fixtures without PHP code), many mean phpcs did not run the sniffs.
foreach (array_slice($internal, 0, 5, true) as $message => $file) {
    echo "phpcs internal message ({$file}): " . substr($message, 0, 300) . "\n";
}

$actual = [];
foreach ($magoJson['issues'] ?? [] as $issue) {
    foreach ($issue['notes'] ?? [] as $note) {
        if (!str_starts_with($note, 'moodle-cs: ')) {
            continue;
        }

        $span = $issue['annotations'][0]['span'];
        $count($actual, "{$span['file_id']['name']}:{$span['start']['line']}:" . substr($note, 11));
    }
}

$differences = 0;
foreach ($expected + $actual as $key => $_) {
    if (($expected[$key] ?? 0) === ($actual[$key] ?? 0)) {
        continue;
    }

    printf("report %s: phpcs %d, mago %d\n", $key, $expected[$key] ?? 0, $actual[$key] ?? 0);
    $differences++;
}

printf("Reports: phpcs %d, mago %d, %d differences.\n", array_sum($expected), array_sum($actual), $differences);
$failed = $failed || $differences > 0;

// Fixes.
$byPhpcbf = $base . '/phpcbf';
$byMago = $base . '/mago';
mkdir($byPhpcbf, 0o777, true);
mkdir($byMago, 0o777, true);
$copy($byPhpcbf);
$copy($byMago);
$run(escapeshellarg($phpcbf) . ' --standard=moodle --sniffs=' . $sniffs . ' --extensions=php -q .', $byPhpcbf);
$workspace($byMago);
for ($pass = 0; $pass < 10; $pass++) {
    // phpcbf runs its fixers until nothing changes; so does this.
    if (str_contains(
        $run(escapeshellarg($mago) . ' lint --only ' . escapeshellarg($codes) . ' --fix 2>&1', $byMago),
        'No fixes were applied',
    )) {
        break;
    }
}

$fixDifferences = 0;
$checked = 0;
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(
    $byPhpcbf,
    FilesystemIterator::SKIP_DOTS,
)) as $file) {
    $relative = substr($file->getPathname(), strlen($byPhpcbf) + 1);
    $original = $tests . '/' . $relative;
    exec('php -l ' . escapeshellarg($original) . ' 2>&1', $output, $status);
    if ($status !== 0) {
        continue;
    }

    $checked++;
    if (file_get_contents($file->getPathname()) !== file_get_contents($byMago . '/' . $relative)) {
        echo "fix differs: {$relative}\n";
        $fixDifferences++;
    }
}

printf("Fixes: %d valid fixtures compared, %d differences.\n", $checked, $fixDifferences);
$failed = $failed || $fixDifferences > 0;

exec('rm -rf ' . escapeshellarg($base));
exit($failed ? 1 : 0);
