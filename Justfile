set dotenv-load := false

# Set MAGO=/path/to/mago to run the checks against a different binary.
mago := env_var_or_default("MAGO", "vendor/bin/mago")

# A moodle-cs checkout with its tests (the Composer dist of moodle-cs leaves them out), at the
# version composer.json pins. `just moodle-cs` clones it.
moodle_cs := env_var_or_default("MOODLE_CS", "build/moodle-cs")

validate:
    composer validate --strict --no-check-publish --no-check-lock

lint:
    {{mago}} --config mago.toml --no-extensions lint

analyze:
    {{mago}} --config mago.toml --no-extensions analyze

format:
    {{mago}} --config mago.toml format

format-check:
    {{mago}} --config mago.toml format --check

# The imported moodle-cs and PHPCSUtils code, the rule map and the presets must be exactly what
# the generators produce from the pinned upstream versions and the installed Mago.
generated:
    php bin/sync-upstream.php vendor/moodlehq/moodle-cs vendor/phpcsstandards/phpcsutils --check
    php bin/generate-rules.php --check
    MAGO={{mago}} php bin/generate-presets.php --check

# Starts a real worker and checks the inline `@mago-expect` annotations: each rule's fixtures under
# tests/corpus/rules/<rule> with that rule alone, then the analyzer plugins on tests/corpus/analyzer.
# The first step pins the registered rule codes, since `--only` silently drops expectations for a
# rule that lost its registration.
test-corpus:
    {{mago}} --workspace tests/corpus extension list --json | php tests/check-registered-rules.php
    for dir in tests/corpus/rules/*/; do rule="moodle/$(basename "$dir")"; {{mago}} --workspace tests/corpus lint --only "$rule" "rules/$(basename "$dir")" || exit 1; done
    {{mago}} --workspace tests/corpus analyze analyzer

# Lints the whole corpus with every rule at once and checks only that the worker survives.
test-corpus-smoke:
    #!/usr/bin/env bash
    set -uo pipefail
    out=$({{mago}} --workspace tests/corpus lint --only "$(paste -sd, tests/corpus/expected-rules.txt)" --reporting-format count 2>&1)
    status=$?
    if (( status > 1 )) || grep -qiE 'extension host|worker (crashed|panicked|failed|exited|disconnected)' <<< "$out"; then
        echo "$out" >&2
        echo "corpus smoke run: the worker crashed (exit $status)" >&2
        exit 1
    fi
    echo "corpus smoke run: no crash (exit $status)"

moodle-cs:
    #!/usr/bin/env bash
    set -euo pipefail
    version=$(php -r 'echo json_decode(file_get_contents("composer.json"), true)["require-dev"]["moodlehq/moodle-cs"];')
    if [ ! -d "{{moodle_cs}}" ]; then
        git clone --quiet --depth 1 --branch "v$version" https://github.com/moodlehq/moodle-cs "{{moodle_cs}}"
    fi

# The port against upstream: the tokenizer token by token against phpcs, then every report and fix
# on moodle-cs's own test fixtures against phpcs and phpcbf.
test-parity: moodle-cs
    php tests/parity/tokenizer.php {{moodle_cs}}/Standards src
    php tests/parity/moodle-cs-fixtures.php {{moodle_cs}}

# The static checks: composer.json, formatting, generated files, and Mago's own lint and analyzer
# on this package's code.
lint-all: validate format-check generated lint analyze

# Everything that runs the extension: the corpus, the corpus smoke run, and parity with phpcs.
test: test-corpus test-corpus-smoke test-parity

# The package as Composer users get it: `git archive` of HEAD (which honours the export-ignore
# entries of .gitattributes, as GitHub's dist zip does) to build/mago-moodle.zip, checked for
# missing runtime files and shipped development files. Commit first: it archives HEAD.
build:
    #!/usr/bin/env bash
    set -euo pipefail
    mkdir -p build
    git archive --format=zip --output=build/mago-moodle.zip HEAD
    unzip -Z1 build/mago-moodle.zip | php tests/check-archive.php

check: lint-all test build
