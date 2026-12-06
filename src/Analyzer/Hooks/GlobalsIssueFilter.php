<?php

declare(strict_types=1);

namespace Rlorenzo\MagoMoodle\Analyzer\Hooks;

use Mago\Sdk\Analyzer\IssueFilterContext;
use Mago\Sdk\Analyzer\IssueFilterDecision;
use Mago\Sdk\Analyzer\IssueFilterHook;

use function max;
use function preg_match;
use function substr;

/**
 * Removes a `mixed-*` issue whose subject is a Moodle core global itself: the issue starts at the
 * global (`$CFG->wwwroot . '/x'`) or is about a member read or call on it (`$DB->get_record()`).
 *
 * @internal
 */
final class GlobalsIssueFilter implements IssueFilterHook
{
    /** The globals lib/setup.php sets up. */
    private const GLOBALS = 'CFG|DB|SESSION|USER|SITE|PAGE|COURSE|OUTPUT|FULLME|ME|FULLSCRIPT|SCRIPT';

    public function getCodes(): array
    {
        return [
            'mixed-argument',
            'mixed-array-access',
            'mixed-array-assignment',
            'mixed-array-index',
            'mixed-assignment',
            'mixed-clone',
            'mixed-method-access',
            'mixed-operand',
            'mixed-property-access',
            'mixed-property-type-coercion',
            'mixed-return-statement',
        ];
    }

    public function filterIssue(IssueFilterContext $context): IssueFilterDecision
    {
        $annotation = $context->issue->annotations[0] ?? null;
        if ($annotation === null) {
            return IssueFilterDecision::Keep;
        }

        $start = $annotation->span->start;
        $contents = $context->contents;

        // The issue's subject starts at the global: `$CFG->dirroot . '/lib.php'`.
        if (preg_match('/\G\$(?:' . self::GLOBALS . ')\b/', $contents, flags: 0, offset: $start) === 1) {
            return IssueFilterDecision::Remove;
        }

        // A member read or call on the global: the span is the member name after `$DB->`.
        $before = substr($contents, max(0, $start - 24), $start - max(0, $start - 24));
        if (preg_match('/\$(?:' . self::GLOBALS . ')\s*\??->\s*$/', $before) === 1) {
            return IssueFilterDecision::Remove;
        }

        return IssueFilterDecision::Keep;
    }
}
