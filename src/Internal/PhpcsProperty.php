<?php

declare(strict_types=1);

namespace Rlorenzo\MagoMoodle\Internal;

use Rlorenzo\MagoMoodle\Internal\Phpcs\Sniffs\Sniff;

use function explode;
use function method_exists;
use function property_exists;
use function str_contains;
use function str_ends_with;
use function strtolower;
use function substr;
use function trim;

/**
 * Sets a sniff property from a `// phpcs:set <sniff> <property> <value>` comment, parsing the value
 * as phpcs's `Ruleset::setSniffProperty()` does: `true`, `false` and `null`, an empty value as
 * null, and a `name[]` property as a comma-separated list of values or `key=>value` pairs.
 *
 * @internal
 */
final class PhpcsProperty
{
    private function __construct() {}

    public static function set(Sniff $sniff, string $name, string $value): void
    {
        $name = trim($name);
        $isList = str_ends_with($name, '[]');
        $property = $isList ? substr($name, offset: 0, length: -2) : $name;
        if (!property_exists($sniff, $property) && !method_exists($sniff, '__set')) {
            return;
        }

        // @mago-expect analysis:string-member-selector
        $sniff->{$property} = $isList ? self::listValue($value) : self::value($value);
    }

    /** @return array<array-key, mixed> */
    private static function listValue(string $value): array
    {
        $values = [];
        if (trim($value) === '') {
            return $values;
        }

        foreach (explode(',', $value) as $item) {
            if (!str_contains($item, '=>')) {
                $values[] = self::value($item);
                continue;
            }

            [$key, $itemValue] = explode('=>', $item, limit: 2);
            $values[trim($key)] = self::value($itemValue);
        }

        return $values;
    }

    private static function value(string $value): mixed
    {
        $value = trim($value);

        return match (strtolower($value)) {
            '', 'null' => null,
            'true' => true,
            'false' => false,
            default => $value,
        };
    }
}
