<?php

declare(strict_types=1);

namespace Rlorenzo\MagoMoodle\Internal\Phpcs;

/**
 * The slice of phpcs's `Config` the moodle-cs sniffs read: `Config::getConfigData()` for the
 * `moodle*` options (`--runtime-set moodleBranch 500` and friends), set here from the extension's
 * settings. Constructing one (MoodleUtil does, to parse version.php) does nothing.
 *
 * @internal
 */
final class Config
{
    /** @var array<string, string> */
    private static array $data = [];

    /** @param list<string> $cliArgs ignored */
    public function __construct(array $cliArgs = [])
    {
    }

    /** @param array<string, string> $data */
    public static function setAll(array $data): void
    {
        self::$data = $data;
    }

    public static function getConfigData(string $key): ?string
    {
        return self::$data[$key] ?? null;
    }

    public static function setConfigData(string $key, ?string $value, bool $temp = false): bool
    {
        if ($value === null) {
            unset(self::$data[$key]);
        } else {
            self::$data[$key] = $value;
        }

        return true;
    }
}
