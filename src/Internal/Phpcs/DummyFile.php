<?php

declare(strict_types=1);

namespace Rlorenzo\MagoMoodle\Internal\Phpcs;

/**
 * phpcs's `DummyFile`: a File over a string, as MoodleUtil uses to read version.php.
 *
 * @internal
 */
final class DummyFile extends File
{
    public function __construct(string $content, Ruleset $ruleset, Config $config)
    {
        parent::__construct('STDIN', $content);
    }
}
