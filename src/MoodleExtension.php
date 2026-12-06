<?php

declare(strict_types=1);

namespace Rlorenzo\MagoMoodle;

use Mago\Sdk\Extension;
use Mago\Sdk\Linter\Rule;
use Mago\Sdk\Reporting\Level;
use Rlorenzo\MagoMoodle\Analyzer\MoodleGlobalsPlugin;
use Rlorenzo\MagoMoodle\Analyzer\MoodlePlugin;
use Rlorenzo\MagoMoodle\Internal\RuleMap;
use Rlorenzo\MagoMoodle\Internal\Settings;
use Rlorenzo\MagoMoodle\Internal\SniffRunner;
use Rlorenzo\MagoMoodle\Linter\SniffRule;

/**
 * The mago-moodle extension: the moodle-cs sniffs as `moodle/*` linter rules, and analyzer
 * plugins for Moodle's request-parameter API and core globals.
 */
final class MoodleExtension
{
    public const VERSION = '0.1.0';

    private function __construct() {}

    public static function create(?Settings $settings = null): Extension
    {
        $settings ??= Settings::defaults();

        return new Extension(
            identifier: 'rlorenzo/mago-moodle',
            name: 'Moodle',
            version: self::VERSION,
            linterRules: self::rules($settings),
            analyzerPlugins: [new MoodlePlugin(), new MoodleGlobalsPlugin()],
        );
    }

    /** @return list<Rule> */
    public static function rules(Settings $settings): array
    {
        $runner = new SniffRunner($settings);
        $rules = [];
        foreach (RuleMap::RULES as $entry) {
            $split = $entry['errors'] && $entry['warnings'];
            if ($entry['errors'] || !$entry['warnings']) {
                $rules[] = new SniffRule(
                    $runner,
                    $entry['class'],
                    $entry['sniff'],
                    SniffRule::definition($entry['code'], $entry['name'], $entry['description'], Level::Error),
                );
            }

            if (!$entry['warnings']) {
                continue;
            }

            $rules[] = new SniffRule(
                $runner,
                $entry['class'],
                $entry['sniff'],
                SniffRule::definition(
                    $split ? $entry['code'] . '-warning' : $entry['code'],
                    $split ? $entry['name'] . ' (warnings)' : $entry['name'],
                    $split ? 'The warnings of ' . $entry['code'] . ': ' . $entry['description'] : $entry['description'],
                    Level::Warning,
                ),
            );
        }

        return $rules;
    }
}
