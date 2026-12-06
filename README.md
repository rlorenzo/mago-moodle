# mago-moodle

A [Mago](https://github.com/carthage-software/mago) extension for Moodle. It runs the
[moodle-cs](https://github.com/moodlehq/moodle-cs) coding standard as Mago linter rules, with the
same results as phpcs, and adds analyzer plugins for Moodle code.

- **The moodle-cs sniffs, unchanged.** All 37 sniffs of moodle-cs's `moodle` standard (v3.9.2) run
  as 56 `moodle/*` rules, on a port of phpcs's tokenizer. On Moodle core they report exactly what
  phpcs reports, and `mago lint --fix` makes exactly phpcbf's fixes (see [Parity](#parity)).
- **About twice as fast as phpcs.** On Moodle core the full preset takes 84 s, where phpcs with the
  `moodle` standard takes 175 s (see [Benchmarks](docs/benchmarks.md)).
- **Static analysis that knows Moodle.** `required_param()`, `optional_param()` and
  `clean_param()` return what their `PARAM_*` type cleans to, and the noise from Moodle's untyped
  core globals (`$DB`, `$CFG`, `$PAGE`, ...) is filtered out.
- **Drop-in for phpcs users.** `// phpcs:ignore`, `phpcs:disable`/`enable`, `phpcs:ignoreFile` and
  `phpcs:set` comments work as in phpcs, and the `moodle*` settings in your phpcs.xml are read.

## Install

```sh
composer require --dev carthage-software/mago rlorenzo/mago-moodle
```

Create `mago.toml` at the root of your plugin or Moodle checkout:

```toml
extends = "vendor/rlorenzo/mago-moodle/moodle.mago.toml"
php-version = "8.3"

[source]
paths = ["."]
excludes = ["vendor"]
```

Then:

```sh
vendor/bin/mago lint          # the moodle/* rules and the preset's native rules
vendor/bin/mago lint --fix    # apply the fixes phpcbf would make
vendor/bin/mago analyze       # static analysis, with the Moodle plugins
```

PHP 8.1 or newer and Mago 1.65 or newer are required. The `iconv` extension (for column numbers in
non-ASCII files, as phpcs counts them) and `pcntl` (see [Limits](#limits)) are recommended.

## Presets

| Preset | For |
|:--|:--|
| `moodle.mago.toml` | moodle-cs's `moodle` standard, the one Moodle core and most plugins use. |
| `moodle-extra.mago.toml` | moodle-cs's `moodle-extra`: also offers to make data providers static. |
| `moodle600.mago.toml` | moodle-cs's `moodle600`: also flags `$CFG->loginhttps` as deprecated. |

Each preset turns off the default Mago rules that moodle-cs does not run, so code that is clean
under phpcs starts clean. It keeps the few native rules that port a sniff of the `moodle` standard
(long array syntax, lowercase keywords and type hints, closing and short open tags, empty loops,
useless overrides and `final` modifiers) at phpcs's level. Turn rules on or off in your
`mago.toml` as usual.

## Rules

The rules, the moodle-cs sniff each runs and what each checks are listed in
[docs/rules.md](docs/rules.md). A sniff that reports both errors and warnings is two rules, since a
Mago rule has one level: `moodle/inline-comment` holds its errors and `moodle/inline-comment-warning`
its warnings.

Each issue names its moodle-cs message code in a note:

```
warning[moodle/inline-comment-warning]: Inline comments must end in full-stops, exclamation marks, or question marks
  = moodle-cs: moodle.Commenting.InlineComment.InvalidEndChar
```

## Settings

Settings go in your composer.json:

```json
{
    "extra": {
        "mago-moodle": {
            "standard": "moodle",
            "config": {
                "moodleBranch": "500",
                "moodleComponentsListPath": "/path/to/components.txt"
            },
            "exclude-patterns": {
                "moodle.Files.LineLength": ["*/tests/fixtures/*"]
            }
        }
    }
}
```

Checking a plugin outside a Moodle checkout? Set `moodleBranch`: the PHPUnit rules run only when
they know the branch, as in phpcs.

Without that block, the `<config>` entries and `tab-width` of your `phpcs.xml` (or `.phpcs.xml`,
`phpcs.xml.dist`, `.phpcs.xml.dist`) are used, so values you set there for phpcs carry over. See
[docs/configuration.md](docs/configuration.md) for every setting.

## Analyzer plugins

Both plugins are on by default.

- **`moodle/params`** gives `required_param()`, `optional_param()`, `required_param_array()`,
  `optional_param_array()`, `clean_param()` and `clean_param_array()` the type their `PARAM_*`
  argument cleans to: an int for `PARAM_INT`, 0 or 1 for `PARAM_BOOL`, a float for `PARAM_FLOAT`,
  and a string for the text types. `optional_param()` also returns its default's type.
- **`moodle/globals`** removes the `mixed-*` issues raised directly on Moodle's core globals
  (`$DB->get_record()`, `$CFG->wwwroot`). `global $DB;` makes `$DB` mixed, and Mago has no way yet
  to declare a global's type, so each of these issues only says the global is untyped. On Moodle
  core that is a fifth of all `mixed-*` issues. Issues further downstream are kept.

On Moodle core the two plugins take Mago's analyzer issue count from 503,791 to 423,932.

## Parity

The sniffs are moodle-cs's own code, imported by `bin/sync-upstream.php` with only their namespaces
rewritten. They run on a port of phpcs's tokenizer and `File` API (`src/Internal/Phpcs`). CI checks
the port against phpcs on every change:

- The tokenizer produces phpcs's token stack exactly: every field of every token, on moodle-cs's
  code and tests, and on all 13,225 PHP files of Moodle core.
- On moodle-cs's test fixtures, every report matches phpcs (1,586 messages), and `mago lint --fix`
  leaves every valid fixture byte-for-byte as phpcbf does (180 files). The fixtures for moodle-cs's
  own `MoodleUtil` tests, which fake several Moodle roots, are left out.
- On Moodle core, all 71,786 messages of the 37 sniffs match phpcs by file, line and code.

## Limits

- **The generic sniffs.** The `moodle` standard also runs about 90 PSR-12, Generic and Squiz
  sniffs. The presets cover those that a Mago rule ports (see [Presets](#presets)). The rest,
  mostly whitespace and layout, are not checked. Mago's formatter does not yet produce Moodle's
  layout exactly, so keep phpcs for those if you rely on them.
- **Fixes phpcbf leaves out stay out.** As in moodle-cs's `moodle` standard, the three
  `ValidVariableName` codes are reported without a fix. moodle-cs re-sorts language files only in a
  whole-file phpcbf pass, which has no per-issue equivalent, so `moodle/lang-files-ordering` reports
  without fixing.
- **phpcs's own warnings**, such as `Internal.NoCodeFound`, are not reported.
- **A runaway sniff is stopped.** If a sniff runs for more than 10 seconds on one file, it is skipped
  for that file with a note on stderr. This needs the `pcntl` extension.

## How it works

Mago sends each file to a PHP worker, where this extension tokenizes it once as phpcs would, then
runs each sniff over the token stack as phpcs's listener loop does. That includes registered
tokens, skip-to positions, `phpcs:set` and phpcs's ignore rules. The messages become Mago issues,
and the fixer's token edits become Mago text edits. The ported tokenizer is faster than phpcs's (it
skips work for the commonest tokens), and a whole run has none of phpcs's start-up and reporting
cost.

## Updating moodle-cs

```sh
php bin/sync-upstream.php /path/to/moodle-cs /path/to/PHPCSUtils
php bin/generate-rules.php
```

Then bump the pinned versions in composer.json and run `just check`. A sniff moodle-cs adds becomes
a rule, and its parity is checked against the new release's fixtures.

## Development

```sh
composer install
just check
```

`just check` validates composer.json, checks formatting, lint and analysis of this package's own
code, checks that the imported code and generated files are current, runs the corpus under
`tests/corpus`, runs the parity checks against phpcs, and builds and checks the package archive
(`build/mago-moodle.zip`, what Composer users download). CI runs the same steps as separate lint,
test and build jobs; the build job also installs the archive into a fresh project and lints with
the preset, and keeps the archive as a workflow artifact. See [AGENTS.md](AGENTS.md) for the layout.

## License

GPL-3.0-or-later, as moodle-cs. Third-party code and its licenses are listed in
[NOTICE.md](NOTICE.md).
