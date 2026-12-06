<?php

declare(strict_types=1);

namespace Rlorenzo\MagoMoodle\Internal;

use InvalidArgumentException;
use Rlorenzo\MagoMoodle\Internal\Phpcs\MessageRules;
use Rlorenzo\MagoMoodle\Moodle\Sniffs\Deprecations\DeprecatedCFGPropertiesSniff;
use Rlorenzo\MagoMoodle\Moodle\Sniffs\PHPUnit\TestCaseProviderSniff;

/**
 * The moodle-cs standards (`moodle`, `moodle-extra`, `moodle600`) as their ruleset.xml files set
 * up the moodle.* sniffs: severity overrides, sniff properties, and the `phpcbf-only` excludes,
 * which here mean "report, but offer no fix".
 *
 * @internal
 */
final class Standard
{
    public const NAMES = ['moodle', 'moodle-extra', 'moodle600'];

    private const CFG_PROPERTIES = [
        'httpswwwroot' => 'wwwroot',
        'admin' => '',
    ];

    /**
     * @param array<class-string, array<string, mixed>> $properties sniff class => property => value
     */
    private function __construct(
        public readonly string $name,
        public readonly MessageRules $rules,
        public readonly array $properties,
    ) {}

    public static function named(string $name): self
    {
        $properties = [
            DeprecatedCFGPropertiesSniff::class => ['deprecatedProperties' => self::CFG_PROPERTIES],
        ];

        switch ($name) {
            case 'moodle':
                break;
            case 'moodle-extra':
                $properties[TestCaseProviderSniff::class] = ['autofixStaticProviders' => true];
                break;
            case 'moodle600':
                $properties[DeprecatedCFGPropertiesSniff::class] = [
                    'deprecatedProperties' => self::CFG_PROPERTIES + ['loginhttps' => ''],
                ];
                break;
            default:
                throw new InvalidArgumentException(
                    "standard: unknown standard `{$name}`; use " . implode(', ', self::NAMES) . '.',
                );
        }

        return new self($name, self::rules(), $properties);
    }

    /**
     * @param array<string, list<string>> $excludePatterns extra phpcs exclude patterns by code
     */
    public function withExcludePatterns(array $excludePatterns): self
    {
        return $excludePatterns === []
            ? $this
            : new self($this->name, self::rules($excludePatterns), $this->properties);
    }

    /** @param array<string, list<string>> $excludePatterns */
    private static function rules(array $excludePatterns = []): MessageRules
    {
        return new MessageRules(
            severities: ['moodle.Commenting.InlineComment.SpacingAfter' => 0],
            excludePatterns: $excludePatterns,
            noFix: [
                'moodle.NamingConventions.ValidVariableName.MemberNameUnderscore' => true,
                'moodle.NamingConventions.ValidVariableName.VariableNameUnderscore' => true,
                'moodle.NamingConventions.ValidVariableName.VariableNameLowerCase' => true,
            ],
        );
    }
}
