<?php

/**
 * Ready-made worker entrypoint, so one TOML block adds this extension:
 *
 *     [extension-hosts.moodle]
 *     command = ["php", "vendor/rlorenzo/mago-moodle/resources/worker.php"]
 *
 * Settings come from the project's composer.json `extra.mago-moodle`, falling back to its
 * phpcs.xml `<config>` entries. An optional `--standard=moodle-extra` (or moodle600) argument
 * sets the default standard; the presets pass it.
 */

declare(strict_types=1);

use Mago\Sdk\Worker;
use Rlorenzo\MagoMoodle\Internal\Settings;
use Rlorenzo\MagoMoodle\MoodleExtension;

// stdout carries the protocol frames; errors go to stderr, which Mago shows when the worker exits.
// @mago-expect lint:no-ini-set
ini_set('display_errors', value: 'stderr');

// A large Moodle file (lib/moodlelib.php) and its token stack need more than PHP's default 128M.
$setting = ini_get('memory_limit');
$limit = (int) $setting
* match (strtoupper(substr($setting, -1))) {
    'G' => 1024 ** 3,
    'M' => 1024 ** 2,
    'K' => 1024,
    default => 1,
};
if ($limit !== -1 && $limit < (1024 * 1024 * 1024)) {
    // @mago-expect lint:no-ini-set
    ini_set('memory_limit', value: '1G');
}

(static function (): void {
    $cwd = getcwd();
    $cwd = $cwd === false ? '.' : $cwd;
    $standard = null;
    foreach ($_SERVER['argv'] ?? [] as $arg) {
        if (!str_starts_with($arg, '--standard=')) {
            continue;
        }

        // The last one wins: Mago appends a preset's command to the one it extends.
        $standard = substr($arg, offset: 11);
    }

    $candidates = [
        // The package is a dependency: vendor/rlorenzo/mago-moodle/resources.
        dirname(__DIR__, levels: 3) . '/autoload.php',
        // The package is a symlinked path repository; Mago starts the worker in the project.
        $cwd . '/vendor/autoload.php',
        // The worker runs from a clone of this package.
        dirname(__DIR__) . '/vendor/autoload.php',
    ];

    foreach ($candidates as $autoloader) {
        if (!is_file($autoloader)) {
            continue;
        }

        require $autoloader;
        if (!class_exists(Worker::class) || !class_exists(MoodleExtension::class)) {
            continue;
        }

        try {
            $settings = Settings::in($cwd, $standard);
        } catch (InvalidArgumentException $exception) {
            foreach (explode("\n", $exception->getMessage()) as $line) {
                fwrite(STDERR, "mago-moodle: invalid configuration: {$line}\n");
            }

            exit(2);
        }

        (new Worker(MoodleExtension::create($settings)))->run();

        return;
    }

    fwrite(
        STDERR,
        data: "mago-moodle: could not find a Composer autoloader with carthage-software/mago and rlorenzo/mago-moodle.\n",
    );
    exit(1);
})();
