<?php

declare(strict_types=1);

namespace Rlorenzo\MagoMoodle\Internal;

use Closure;
use Mago\Sdk\Syntax\SourceFile;

/**
 * Values derived from the file being linted, kept until the worker moves on to the next file.
 *
 * A worker lints one file at a time, so one slot is enough, and a value is recomputed if files
 * ever interleave. A single strong slot avoids the PHP 8.4 heap corruption seen with several
 * WeakMaps keyed by the same SourceFile.
 *
 * Adapted from rlorenzo/mago-wordpress (MIT, see NOTICE.md).
 *
 * @internal
 */
final class FileCache
{
    private static ?SourceFile $file = null;

    /** @var array<string, mixed> */
    private static array $values = [];

    private function __construct() {}

    /**
     * @template T
     *
     * @param Closure(): T $compute
     *
     * @return T
     */
    public static function remember(SourceFile $file, string $key, Closure $compute): mixed
    {
        if (self::$file !== $file) {
            self::$file = $file;
            self::$values = [];
        }

        if (!array_key_exists($key, self::$values)) {
            self::$values[$key] = $compute();
        }

        /** @var T */
        return self::$values[$key];
    }
}
