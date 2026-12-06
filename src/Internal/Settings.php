<?php

declare(strict_types=1);

namespace Rlorenzo\MagoMoodle\Internal;

use InvalidArgumentException;

use function array_filter;
use function array_is_list;
use function array_keys;
use function file_get_contents;
use function implode;
use function in_array;
use function is_array;
use function is_file;
use function is_int;
use function is_string;
use function json_decode;
use function libxml_use_internal_errors;
use function simplexml_load_string;
use function str_starts_with;

/**
 * The extension's settings: the moodle-cs standard to follow, the `moodle*` phpcs config values
 * (`moodleRoot`, `moodleBranch`, `moodleComponentsListPath`, `moodleTodoCommentRegex`,
 * `moodleLicenseRegex`), the tab width, and extra exclude patterns.
 *
 * They are read from composer.json `extra.mago-moodle`; without that block, the `<config>`
 * entries and `tab-width` argument of the project's phpcs.xml (or .phpcs.xml, phpcs.xml.dist,
 * .phpcs.xml.dist) are used, so a project that set `--runtime-set` values there keeps them.
 *
 * @internal
 * @mago-expect lint:cyclomatic-complexity
 * @mago-expect lint:kan-defect
 */
final class Settings
{
    private const KEYS = ['standard', 'config', 'tab-width', 'exclude-patterns'];

    private const PHPCS_FILES = ['.phpcs.xml', 'phpcs.xml', '.phpcs.xml.dist', 'phpcs.xml.dist'];

    private const DEFAULT_TAB_WIDTH = 4;

    /**
     * @param array<string, string> $config phpcs config values the sniffs read
     */
    private function __construct(
        public readonly Standard $standard,
        public readonly array $config,
        public readonly int $tabWidth,
    ) {}

    public static function defaults(string $standard = 'moodle'): self
    {
        return new self(Standard::named($standard), [], self::DEFAULT_TAB_WIDTH);
    }

    /**
     * @param null|string $standardArgument the worker's `--standard`, if a preset passed one
     *
     * @throws InvalidArgumentException with one line per problem
     */
    public static function in(string $directory, ?string $standardArgument): self
    {
        $defaultStandard = $standardArgument ?? 'moodle';
        $block = self::composerBlock($directory . '/composer.json');
        if ($block !== null) {
            return self::fromArray($block, $defaultStandard);
        }

        foreach (self::PHPCS_FILES as $name) {
            if (is_file($directory . '/' . $name)) {
                return self::fromPhpcsXml($directory . '/' . $name, $standardArgument);
            }
        }

        return self::defaults($defaultStandard);
    }

    /**
     * @param array<array-key, mixed> $block
     *
     * @throws InvalidArgumentException with one line per problem
     */
    public static function fromArray(array $block, string $defaultStandard = 'moodle'): self
    {
        $problems = [];
        foreach (array_keys($block) as $key) {
            if (in_array($key, self::KEYS, strict: true)) {
                continue;
            }

            $problems[] = "unknown key `{$key}`; use " . implode(', ', self::KEYS) . '.';
        }

        // @mago-expect analysis:mixed-assignment
        $standard = $block['standard'] ?? $defaultStandard;
        if (!is_string($standard) || !in_array($standard, Standard::NAMES, strict: true)) {
            $problems[] = '`standard` must be one of ' . implode(', ', Standard::NAMES) . '.';
            $standard = $defaultStandard;
        }

        $config = self::config($block['config'] ?? [], $problems);
        $excludes = self::excludePatterns($block['exclude-patterns'] ?? [], $problems);

        // @mago-expect analysis:mixed-assignment
        $tabWidth = $block['tab-width'] ?? self::DEFAULT_TAB_WIDTH;
        if (!is_int($tabWidth) || $tabWidth < 0) {
            $problems[] = '`tab-width` must be a non-negative integer.';
            $tabWidth = self::DEFAULT_TAB_WIDTH;
        }

        if ($problems !== []) {
            throw new InvalidArgumentException(implode("\n", $problems));
        }

        return new self(Standard::named($standard)->withExcludePatterns($excludes), $config, $tabWidth);
    }

    /**
     * The composer.json `extra.mago-moodle` block, or null when there is none.
     *
     * @return null|array<array-key, mixed>
     *
     * @throws InvalidArgumentException when the block is not an object
     */
    private static function composerBlock(string $path): ?array
    {
        if (!is_file($path)) {
            return null;
        }

        // @mago-expect analysis:mixed-assignment
        $json = json_decode((string) file_get_contents($path), associative: true);
        if (!is_array($json) || !is_array($json['extra'] ?? null) || !array_key_exists('mago-moodle', $json['extra'])) {
            return null;
        }

        // @mago-expect analysis:mixed-assignment
        $block = $json['extra']['mago-moodle'];
        if (!is_array($block) || !self::isObject($block)) {
            throw new InvalidArgumentException('composer.json extra.mago-moodle must be an object.');
        }

        return $block;
    }

    /**
     * @param list<string> $problems
     *
     * @return array<string, string>
     */
    private static function config(mixed $given, array &$problems): array
    {
        if (!is_array($given) || !self::isObject($given)) {
            $problems[] = '`config` must be an object of phpcs config names to values, such as {"moodleBranch": "500"}.';

            return [];
        }

        $config = [];
        // @mago-expect analysis:mixed-assignment
        foreach ($given as $name => $value) {
            if (!is_string($name) || !str_starts_with($name, 'moodle')) {
                $problems[] = "config: `{$name}` is not a moodle-cs option (they start with `moodle`).";
                continue;
            }

            if (!is_string($value) && !is_int($value)) {
                $problems[] = "config: `{$name}` must be a string.";
                continue;
            }

            $config[$name] = (string) $value;
        }

        return $config;
    }

    /**
     * @param list<string> $problems
     *
     * @return array<string, list<string>>
     */
    private static function excludePatterns(mixed $given, array &$problems): array
    {
        if (!is_array($given) || !self::isObject($given)) {
            $problems[] = '`exclude-patterns` must be an object of moodle-cs codes to lists of path patterns.';

            return [];
        }

        $excludes = [];
        // @mago-expect analysis:mixed-assignment
        foreach ($given as $code => $patterns) {
            if (
                !is_array($patterns)
                || !array_is_list($patterns)
                || array_filter($patterns, is_string(...)) !== $patterns
            ) {
                $problems[] = "exclude-patterns: `{$code}` must be a list of path patterns.";
                continue;
            }

            $excludes[(string) $code] = $patterns;
        }

        return $excludes;
    }

    /** @param array<array-key, mixed> $value */
    private static function isObject(array $value): bool
    {
        return $value === [] || !array_is_list($value);
    }

    /**
     * @param null|string $standardArgument the worker's `--standard`, which wins over the ruleset's
     */
    private static function fromPhpcsXml(string $path, ?string $standardArgument): self
    {
        $defaultStandard = $standardArgument ?? 'moodle';
        $previous = libxml_use_internal_errors(use_errors: true);
        $xml = simplexml_load_string((string) file_get_contents($path));
        libxml_use_internal_errors($previous);
        if ($xml === false) {
            return self::defaults($defaultStandard);
        }

        $config = [];
        foreach ($xml->config as $entry) {
            $name = (string) $entry['name'];
            if (!str_starts_with($name, 'moodle')) {
                continue;
            }

            $config[$name] = (string) $entry['value'];
        }

        $tabWidth = self::DEFAULT_TAB_WIDTH;
        foreach ($xml->arg as $arg) {
            if ((string) $arg['name'] !== 'tab-width') {
                continue;
            }

            $tabWidth = (int) (string) $arg['value'];
        }

        $standard = $defaultStandard;
        foreach ($standardArgument === null ? $xml->rule : [] as $rule) {
            $ref = (string) $rule['ref'];
            if (!in_array($ref, Standard::NAMES, strict: true)) {
                continue;
            }

            $standard = $ref;
        }

        return new self(Standard::named($standard), $config, $tabWidth);
    }
}
