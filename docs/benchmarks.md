# Benchmarks

Measured 2026-12-05 on Moodle core main (6.0dev, build 20261203): 13,225 PHP files, with the 116
third-party library locations in its `thirdpartylibs.xml` files left out, as Moodle's own
`grunt ignorefiles` does. The machine had 2 vCPUs. phpcs ran with `--parallel=2` and Mago with
`threads = 2`, so both used both cores. PHP 8.3, phpcs 4.0.5, moodle-cs v3.9.2, Mago 1.65.0. Each
figure is one wall-clock run; the machine was shared, so expect a few seconds of noise.

## Linting

| Run | Time | vs phpcs |
|:--|--:|--:|
| phpcs, the full `moodle` standard (130 sniffs) | 175 s | |
| `mago lint` with `moodle.mago.toml` (the 56 `moodle/*` rules and the preset's native rules) | 84 s | 2.1× faster |
| phpcs, only the 37 `moodle.*` sniffs | 136 s | |
| `mago lint --only` the 56 `moodle/*` rules | 81 s | 1.7× faster |

The second pair compares like with like: the same sniffs, the same code, the same results (all
71,786 messages match). The first pair is what a project switching from phpcs gets: the preset
checks the moodle-cs sniffs plus the native rules that port the PSR-12 and Generic sniffs the
presets keep, but not the layout sniffs (see the README's Limits).

### Where the time goes

Inside the worker, about 40% of the time is tokenizing (a port of phpcs's tokenizer, about 1.2×
faster than phpcs's with JIT and fast paths for the commonest tokens), about 45% is the sniffs
themselves, which are moodle-cs's own code, and the rest is the protocol and issue reporting. On
the same files phpcs spends 53 s tokenizing alone. Mago's own parsing of all 13,225 files takes
half a second.

Two choices keep the worker's cost down:

- The rules target the opening tag, not the whole program, so Mago sends each file's text and
  comments rather than its syntax tree: 0.4 MB instead of 2.3 MB for `lib/moodlelib.php`.
- Each file is tokenized once and shared by all 56 rules, and each sniff runs once per file for
  both halves of a split rule.

## Static analysis

| Run | Time | Issues |
|:--|--:|--:|
| `mago analyze` | 12.5 s | 503,791 |
| `mago analyze` with the `moodle/params` and `moodle/globals` plugins | 19 s | 423,932 |

## Reproducing

```sh
# phpcs, as Moodle runs it
vendor/bin/phpcs --standard=phpcs.xml.dist --parallel=2 --report=summary .

# Mago with the preset
vendor/bin/mago lint --reporting-format count
```

Exclude the same third-party paths in both, or the counts will differ: phpcs treats `--ignore`
entries as regular expressions, so a library path such as `public/lib/requirejs` also skips
`public/lib/requirejs.php`.
