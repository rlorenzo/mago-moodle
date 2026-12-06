# Configuration

## Where settings are read from

1. **composer.json `extra.mago-moodle`**, when your composer.json has that block.
2. Otherwise, the first of `.phpcs.xml`, `phpcs.xml`, `.phpcs.xml.dist` and `phpcs.xml.dist` in the
   project root. Its `<config name="moodle..." value="..."/>` entries, its `tab-width` argument,
   and a `<rule ref="moodle-extra"/>` (or `moodle`, `moodle600`) choose the settings.
3. Otherwise, the defaults: the `moodle` standard, tab width 4 (which the `moodle` standard
   inherits from PSR-12), and no phpcs config values.

The worker reads them once, when Mago starts it. An invalid setting stops the run with one line per
problem.

## Settings

| Key | Default | Meaning |
|:--|:--|:--|
| `standard` | the preset's | `moodle`, `moodle-extra` or `moodle600`. The presets set it; composer.json overrides it. |
| `config` | `{}` | phpcs config values the moodle-cs sniffs read, by name (below). |
| `tab-width` | `4` | Spaces per tab when counting columns, as phpcs's `--tab-width`. |
| `exclude-patterns` | `{}` | Extra phpcs `<exclude-pattern>`s, by moodle-cs code: a message, sniff, category or standard code, mapped to a list of path patterns (`*` matches anything). |

### `config`

These are the values you would pass to phpcs with `--runtime-set` or `<config>`:

| Name | Used by | Meaning |
|:--|:--|:--|
| `moodleRoot` | `moodle/moodle-internal`, `moodle/package`, `moodle/category`, `moodle/test-case-names`, and the branch check below | The Moodle checkout's root, when it cannot be found by walking up from the file. |
| `moodleBranch` | `moodle/test-case-covers`, `moodle/test-case-provider`, `moodle/test-classes-final`, `moodle/test-return-type`, `moodle/test-cases-abstract` | The Moodle branch as a number (`500` for 5.0), instead of reading the root's version.php. These rules run only for Moodle 4.0 or 4.4 and later, so they stay silent when the branch is unknown: set this when you check a plugin outside a Moodle checkout. |
| `moodleComponentsListPath` | `moodle/package`, `moodle/test-case-names` | A components list as `moodle-local_ci/list_valid_components` writes it, for checking a plugin without Moodle's full source. |
| `moodleTodoCommentRegex` | `moodle/todo-comment` | The pattern a TODO must contain (default `MDL-[0-9]+`). |
| `moodleLicenseRegex` | `moodle/file-expected-tags` | The pattern a `@license` tag must match. |

## Turning rules off or re-levelling them

The rules are ordinary Mago rules:

```toml
[linter.rules]
"moodle/test-classes-final" = { enabled = false }
"moodle/todo-comment" = { level = "error" }
"moodle/line-length-warning" = { exclude = ["tests/fixtures/"] }
```

## Analyzer plugins

Both plugins are on by default. To run only one of them:

```toml
[analyzer]
disable-default-plugins = true
plugins = ["moodle/params"]
```

`disable-default-plugins` also turns off Mago's built-in plugins, so list any of those you want too.

## The worker

The presets start the worker as:

```toml
[extension-hosts.moodle]
command = ["php", "-d", "opcache.enable_cli=1", "-d", "opcache.jit=tracing", "-d", "opcache.jit_buffer_size=64M", "vendor/rlorenzo/mago-moodle/resources/worker.php", "--standard=moodle"]
```

The opcache and JIT settings make the worker's tokenizing about 30% faster. Override `command` in your
`mago.toml` to use another PHP binary or ini settings; keep the `--standard` argument.
