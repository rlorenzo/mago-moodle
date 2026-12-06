<?php

declare(strict_types=1);

namespace Rlorenzo\MagoMoodle\Linter;

use Mago\Sdk\Linter\LintContext;
use Mago\Sdk\Linter\Rule;
use Mago\Sdk\Linter\RuleDefinition;
use Mago\Sdk\Reporting\Issue;
use Mago\Sdk\Reporting\Level;
use Mago\Sdk\Reporting\Safety;
use Mago\Sdk\Reporting\TextEdit;
use Mago\Sdk\Span;
use Mago\Sdk\Syntax\NodeKind;
use Rlorenzo\MagoMoodle\Internal\Phpcs\Sniffs\Sniff;
use Rlorenzo\MagoMoodle\Internal\SniffRunner;

/**
 * A moodle-cs sniff run as a Mago rule. A sniff that reports both errors and warnings becomes
 * two rules, `moodle/<sniff>` (its errors) and `moodle/<sniff>-warning` (its warnings), since a
 * Mago rule has one level; both read the one run of the sniff.
 *
 * Each issue names the moodle-cs message code (such as
 * `moodle.Commenting.InlineComment.InvalidEndChar`) in a note, which is also the code a
 * `// phpcs:ignore` comment takes. Fixes phpcbf would make are offered as edits.
 *
 * @internal
 */
final class SniffRule implements Rule
{
    /**
     * The sniffs read the file's text, not its syntax tree, so the rule targets the small nodes
     * every file has at least one of (an opening tag, or inline HTML for a file with none) and runs
     * once per file. Targeting `Program` would make Mago serialize the whole tree for each file.
     */
    private const TARGETS = [NodeKind::FullOpeningTag, NodeKind::ShortOpeningTag, NodeKind::EchoTag, NodeKind::Inline];

    private readonly bool $errors;

    /**
     * @param class-string<Sniff> $sniffClass
     * @param RuleDefinition $definition an Error-level rule reports the sniff's errors, a
     *        Warning-level one its warnings
     */
    public function __construct(
        private readonly SniffRunner $runner,
        private readonly string $sniffClass,
        private readonly string $sniffCode,
        private readonly RuleDefinition $definition,
    ) {
        $this->errors = $definition->defaultLevel === Level::Error;
    }

    /**
     * The rule definition for one half of a sniff: an Error-level rule reports its errors, a
     * Warning-level one its warnings.
     */
    public static function definition(string $code, string $name, string $description, Level $level): RuleDefinition
    {
        return new RuleDefinition(
            code: $code,
            name: $name,
            description: $description,
            defaultLevel: $level,
            defaultEnabled: true,
            targets: self::TARGETS,
        );
    }

    public function getDefinition(): RuleDefinition
    {
        return $this->definition;
    }

    public function lint(LintContext $context): void
    {
        if (!$this->runner->firstVisit($context->file, $this->definition->code)) {
            return;
        }

        foreach ($this->runner->messages($context->file, $this->sniffClass, $this->sniffCode) as $message) {
            if ($message->error !== $this->errors) {
                continue;
            }

            $issue = Issue::new($message->message, new Span($message->start, $message->end))->withNote('moodle-cs: '
            . $message->source);

            foreach ($message->edits as [$start, $end, $text]) {
                $issue = $issue->withEdit(TextEdit::replace(new Span($start, $end), $text)->withSafety(Safety::Safe));
            }

            $context->report($issue);
        }
    }
}
