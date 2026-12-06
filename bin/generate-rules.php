<?php

/**
 * Generates src/Internal/RuleMap.php from the imported sniffs (src/Moodle/Sniffs): one Mago rule
 * per sniff, `moodle/<sniff-name>`, plus a `moodle/<sniff-name>-warning` companion for a sniff that
 * reports warnings (a Mago rule has one level). Descriptions come from each sniff's docblock.
 *
 *     php bin/generate-rules.php          # write
 *     php bin/generate-rules.php --check  # fail if the committed map is out of date
 */

declare(strict_types=1);

$root = dirname(__DIR__);
$check = in_array('--check', $argv, true);

/** @return array{errors: bool, warnings: bool} which message types the class (and its parents in this package) can report */
function messageTypes(string $source, string $root): array
{
    $errors = preg_match('/->add(Fixable)?Error(OnLine)?\(/', $source) === 1;
    $warnings = preg_match('/->add(Fixable)?Warning(OnLine)?\(/', $source) === 1;

    if (
        preg_match('/^use ([^;]+) as (\w+);/m', $source, $alias) === 1
        && preg_match('/\bextends ' . preg_quote($alias[2], '/') . '\b/', $source) === 1
    ) {
        $parent = $alias[1];
    } elseif (preg_match('/\bextends (\w+)/', $source, $extends) === 1) {
        $parent = null;
        if (preg_match('/^use ([^;]*\\\\' . preg_quote($extends[1], '/') . ');/m', $source, $use) === 1) {
            $parent = $use[1];
        } elseif (preg_match('/^namespace ([^;]+);/m', $source, $namespace) === 1) {
            $parent = $namespace[1] . '\\' . $extends[1];
        }
    } else {
        $parent = null;
    }

    if ($parent !== null && str_starts_with($parent, 'Rlorenzo\\MagoMoodle\\')) {
        $path = $root . '/src/' . str_replace('\\', '/', substr($parent, strlen('Rlorenzo\\MagoMoodle\\'))) . '.php';
        if (is_file($path)) {
            $inherited = messageTypes(file_get_contents($path), $root);
            $errors = $errors || $inherited['errors'];
            $warnings = $warnings || $inherited['warnings'];
        }
    }

    return ['errors' => $errors, 'warnings' => $warnings];
}

function kebab(string $name): string
{
    return strtolower(preg_replace('/(?<=[a-z0-9])(?=[A-Z])|(?<=[A-Z])(?=[A-Z][a-z])/', '-', $name));
}

/** The first paragraph of the class docblock, as one line. */
function description(string $source): string
{
    if (preg_match('#/\*\*(.*?)\*/\s*(?:abstract\s+|final\s+)?class#s', $source, $match) !== 1) {
        return '';
    }

    $lines = [];
    foreach (explode("\n", $match[1]) as $line) {
        $line = trim(ltrim(trim($line), '*'));
        if ($line === '' && $lines !== []) {
            break;
        }

        if ($line === '' || str_starts_with($line, '@')) {
            if (str_starts_with($line, '@')) {
                break;
            }

            continue;
        }

        $lines[] = $line;
    }

    return preg_replace('/\s+/', ' ', implode(' ', $lines));
}

/**
 * One-line descriptions, hand-written from each sniff's behaviour (some upstream docblocks are
 * copied from other sniffs). A sniff missing here falls back to its docblock.
 */
const DESCRIPTIONS = [
    'moodle.Commenting.Category' => 'Checks that @category tags name a valid Moodle API (lib/apis.json).',
    'moodle.Commenting.ConstructorReturn' => 'Disallows @return tags in constructor docblocks.',
    'moodle.Commenting.DocblockDescription' => 'Requires a one-line description in the docblocks of classes, interfaces, traits, enums, functions and methods.',
    'moodle.Commenting.FileExpectedTags' => 'Requires @copyright and a GPL @license tag in the file docblock, or in the docblock of a file\'s only class or function.',
    'moodle.Commenting.InlineComment' => 'Checks inline comments: `//` style, one space after the marker, a capital letter at the start and punctuation at the end, no empty comments, and inline @var type hints in the right form.',
    'moodle.Commenting.MissingDocblock' => 'Requires docblocks on files, classes, interfaces, traits, enums, functions, methods and constants.',
    'moodle.Commenting.Package' => 'Checks @package tags: present where required, not repeated, and matching the file\'s Moodle component.',
    'moodle.Commenting.TodoComment' => 'Requires TODO comments and @todo tags to reference a tracker issue (MDL-NNNN by default; see the moodleTodoCommentRegex setting).',
    'moodle.Commenting.ValidTags' => 'Flags docblock tags Moodle does not support or recommend, suggesting the correct tag where there is one.',
    'moodle.Commenting.VariableComment' => 'Checks member variable docblocks: present, in /** style, with one leading @var tag of a valid type and no disallowed tags.',
    'moodle.ControlStructures.ControlSignature' => 'Requires control structure signatures in the form `if (...) {`: one space after the keyword and before the brace.',
    'moodle.Deprecations.DeprecatedCFGProperties' => 'Flags deprecated $CFG properties, such as $CFG->httpswwwroot and $CFG->admin, naming the replacement.',
    'moodle.Files.BoilerplateComment' => 'Requires the Moodle GPL boilerplate comment right after the opening <?php tag, followed by a blank line.',
    'moodle.Files.LangFilesOrdering' => 'Requires the strings of language files (lang/xx/*.php) in alphabetical order of key, without stray comments.',
    'moodle.Files.LineLength' => 'Warns on lines over 132 characters and reports lines over 180 as errors; language files are exempt.',
    'moodle.Files.MoodleInternal' => 'Requires `defined(\'MOODLE_INTERNAL\') || die();` (or a config.php include) in files with side effects or several artifacts, and flags it where it is not needed or in its old form.',
    'moodle.Files.RequireLogin' => 'Warns when a script that includes config.php does not follow it with a login check (require_login(), require_course_login(), require_admin() or admin_externalpage_setup()).',
    'moodle.Methods.MethodDeclarationSpacing' => 'Checks method declaration spacing: one space after each modifier and none between the name and its parenthesis.',
    'moodle.Namespaces.NamespaceStatement' => 'Disallows a leading backslash in namespace declarations.',
    'moodle.NamingConventions.ValidFunctionName' => 'Requires lower-case function and method names, and keeps the double-underscore prefix for PHP magic methods.',
    'moodle.NamingConventions.ValidVariableName' => 'Requires lower-case variable and member names without underscores, and explicit visibility instead of `var`.',
    'moodle.PHP.DeprecatedFunctions' => 'Flags calls to deprecated functions, such as print_error(), naming the replacement.',
    'moodle.PHP.ForbiddenFunctions' => 'Flags functions Moodle forbids, such as error_log(), print_r(), extract() and unserialize(), naming the alternative where there is one.',
    'moodle.PHP.ForbiddenGlobalUse' => 'Disallows `global $PAGE` and `global $OUTPUT` in renderers, and `global $PAGE` in blocks, which have $this->page and $this->output.',
    'moodle.PHP.ForbiddenTokens' => 'Forbids eval(), goto and its labels, and backtick shell execution.',
    'moodle.PHP.IncludingFile' => 'Requires include and require to be followed by a parenthesis, and require_once or require for files included unconditionally.',
    'moodle.PHP.MemberVarScope' => 'Requires a visibility modifier on member variables.',
    'moodle.PHPUnit.ParentSetUpTearDown' => 'Requires setUp(), tearDown(), setUpBeforeClass() and tearDownAfterClass() in unit tests to call their parent method.',
    'moodle.PHPUnit.TestCaseCovers' => 'Requires coverage information (@covers, @coversDefaultClass or the PHPUnit attributes) on unit test methods or their class.',
    'moodle.PHPUnit.TestCaseNames' => 'Checks unit test classes: a _test or _testcase name matching the file name, a namespace matching the location, and no duplicates.',
    'moodle.PHPUnit.TestCaseProvider' => 'Checks data providers: they exist, are public, are not named test_*, and return an array, a Generator or an iterable (optionally fixing them to be static).',
    'moodle.PHPUnit.TestCasesAbstract' => 'Requires testcase base classes (named *_testcase) to be abstract.',
    'moodle.PHPUnit.TestClassesFinal' => 'Recommends declaring unit test classes final.',
    'moodle.PHPUnit.TestReturnType' => 'Requires unit test methods to declare a return type.',
    'moodle.Strings.ForbiddenStrings' => 'Flags SQL table aliases with AS, the /e regular expression modifier, and backticks in strings.',
    'moodle.WhiteSpace.SpaceAfterComma' => 'Requires whitespace after every comma.',
    'moodle.WhiteSpace.WhiteSpaceInStrings' => 'Flags trailing whitespace and tab indentation inside multi-line strings.',
];

$rules = [];
$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(
    $root . '/src/Moodle/Sniffs',
    FilesystemIterator::SKIP_DOTS,
));
foreach ($iterator as $file) {
    if (!str_ends_with($file->getFilename(), 'Sniff.php')) {
        continue;
    }

    $source = file_get_contents($file->getPathname());
    if (preg_match('/^abstract class/m', $source) === 1) {
        continue;
    }

    $relative = substr($file->getPathname(), strlen($root . '/src/Moodle/Sniffs/'), -strlen('Sniff.php'));
    [$category, $sniff] = explode('/', $relative);
    $types = messageTypes($source, $root);
    $description = DESCRIPTIONS["moodle.{$category}.{$sniff}"] ?? description($source);
    if ($description === '') {
        $description = "Ports moodle-cs's moodle.{$category}.{$sniff} sniff.";
    }

    $rules[] = [
        'class' => 'Rlorenzo\\MagoMoodle\\Moodle\\Sniffs\\' . $category . '\\' . $sniff . 'Sniff',
        'sniff' => "moodle.{$category}.{$sniff}",
        'code' => 'moodle/' . kebab($sniff),
        'name' => trim(preg_replace('/(?<=[a-z0-9])(?=[A-Z])|(?<=[A-Z])(?=[A-Z][a-z])/', ' ', $sniff)),
        'description' => $description,
        'errors' => $types['errors'],
        'warnings' => $types['warnings'],
    ];
}

usort($rules, static fn(array $a, array $b): int => strcmp($a['sniff'], $b['sniff']));

$codes = array_column($rules, 'code');
if (count($codes) !== count(array_unique($codes))) {
    fwrite(STDERR, "Two sniffs map to the same rule code.\n");
    exit(1);
}

$entries = '';
foreach ($rules as $rule) {
    $entries .= sprintf(
        "        [\n            'class' => %s,\n            'sniff' => %s,\n            'code' => %s,\n            'name' => %s,\n            'description' => %s,\n            'errors' => %s,\n            'warnings' => %s,\n        ],\n",
        var_export($rule['class'], true),
        var_export($rule['sniff'], true),
        var_export($rule['code'], true),
        var_export($rule['name'], true),
        var_export($rule['description'], true),
        $rule['errors'] ? 'true' : 'false',
        $rule['warnings'] ? 'true' : 'false',
    );
}

$php = <<<PHP
    <?php

    declare(strict_types=1);

    namespace Rlorenzo\\MagoMoodle\\Internal;

    /**
     * The imported moodle-cs sniffs and the Mago rules they run as.
     *
     * GENERATED by bin/generate-rules.php from src/Moodle/Sniffs; do not edit.
     *
     * @internal
     */
    final class RuleMap
    {
        /**
         * @var list<array{class: class-string<\\Rlorenzo\\MagoMoodle\\Internal\\Phpcs\\Sniffs\\Sniff>, sniff: string, code: string, name: string, description: string, errors: bool, warnings: bool}>
         */
        public const RULES = [
    {$entries}    ];
    }

    PHP;

$upstream = trim((string) @file_get_contents($root . '/src/Moodle/UPSTREAM'));
$moodleCs = preg_match('/^moodle-cs (\S+)/m', $upstream, $match) === 1 ? $match[1] : 'the imported version';

$table = '';
foreach ($rules as $rule) {
    $codes = match (true) {
        $rule['errors'] && $rule['warnings'] => ['`' . $rule['code'] . '` (error)', '`' . $rule['code'] . '-warning` (warning)'],
        $rule['errors'] => ['`' . $rule['code'] . '` (error)'],
        default => ['`' . $rule['code'] . '` (warning)'],
    };

    $table .= sprintf("| %s | `%s` | %s |\n", implode('<br>', $codes), $rule['sniff'], str_replace('|', '\\|', $rule['description']));
}

$docs = <<<MD
# Rules

GENERATED by `bin/generate-rules.php`; do not edit.

Each moodle-cs sniff of the `moodle` standard ({$moodleCs}) runs as a Mago rule. A sniff that reports both
errors and warnings is two rules, since a Mago rule has one level: `moodle/<sniff>` for its errors
and `moodle/<sniff>-warning` for its warnings. Every issue names its moodle-cs message code in a
note (`moodle-cs: moodle.Commenting.InlineComment.InvalidEndChar`), which is also the code
`// phpcs:ignore` and `// phpcs:disable` take.

Turn a rule off or change its level in your `mago.toml` like any Mago rule:

```toml
[linter.rules]
"moodle/line-length-warning" = { enabled = false }
"moodle/todo-comment" = { level = "error" }
```

| Rule | moodle-cs sniff | Checks |
|:--|:--|:--|
{$table}
MD;

$outputs = [
    'src/Internal/RuleMap.php' => $php,
    'docs/rules.md' => $docs,
];

if ($check) {
    $stale = [];
    foreach ($outputs as $path => $content) {
        if (!is_file($root . '/' . $path) || file_get_contents($root . '/' . $path) !== $content) {
            $stale[] = $path;
        }
    }

    if ($stale !== []) {
        fwrite(STDERR, implode(', ', $stale) . " out of date: run php bin/generate-rules.php\n");
        exit(1);
    }

    echo "RuleMap and docs/rules.md are up to date.\n";
    exit(0);
}

@mkdir($root . '/docs');
foreach ($outputs as $path => $content) {
    file_put_contents($root . '/' . $path, $content);
}

printf("Wrote %d rules to src/Internal/RuleMap.php and docs/rules.md.\n", count($rules));
