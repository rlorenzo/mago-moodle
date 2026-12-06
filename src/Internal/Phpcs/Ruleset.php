<?php

declare(strict_types=1);

namespace Rlorenzo\MagoMoodle\Internal\Phpcs;

/**
 * Stands in for phpcs's `Ruleset` where moodle-cs builds one only to parse a file.
 *
 * @internal
 */
final class Ruleset
{
    public function __construct(Config $config)
    {
    }
}
