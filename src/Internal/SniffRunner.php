<?php

declare(strict_types=1);

namespace Rlorenzo\MagoMoodle\Internal;

use Closure;
use Mago\Sdk\Syntax\SourceFile;
use Rlorenzo\MagoMoodle\Internal\Phpcs\Config;
use Rlorenzo\MagoMoodle\Internal\Phpcs\File;
use Rlorenzo\MagoMoodle\Internal\Phpcs\Message;
use Rlorenzo\MagoMoodle\Internal\Phpcs\Sniffs\Sniff;
use Throwable;

use function array_keys;
use function getcwd;
use function is_file;
use function ksort;
use function realpath;
use function str_starts_with;

/**
 * Runs the imported sniffs the way phpcs does: one tokenized File per source file, shared by
 * every rule, and each sniff's `process()` called for the tokens it registered, in order,
 * honouring the "skip to" position a sniff returns. Each sniff runs once per file; both
 * halves of a split rule read the same messages.
 *
 * @internal
 * @mago-expect lint:cyclomatic-complexity
 * @mago-expect lint:kan-defect
 */
final class SniffRunner
{
    private const TIME_LIMIT_SECONDS = 10;

    /** @var array<class-string, Sniff> */
    private array $sniffs = [];

    /** @var array<class-string, array<int|string, true>> the token codes each sniff registered */
    private array $registered = [];

    public function __construct(
        private readonly Settings $settings,
    ) {
        Config::setAll($settings->config);
    }

    /**
     * The messages a sniff records for the file.
     *
     * @param class-string<Sniff> $class
     * @return list<Message>
     */
    public function messages(SourceFile $source, string $class, string $sniffCode): array
    {
        return FileCache::remember($source, 'sniff:' . $class, function () use ($source, $class, $sniffCode): array {
            $file = $this->file($source);
            if ($file === null) {
                return [];
            }

            return $this->guarded($sniffCode, $source->path, fn(): array => $this->run(
                $file,
                $this->sniff($class),
                $sniffCode,
            ));
        });
    }

    /**
     * Whether this is the rule's first call for the file: a rule targets nodes a file can have
     * several of, but reports the file's messages once.
     */
    public function firstVisit(SourceFile $source, string $ruleCode): bool
    {
        $first = false;
        FileCache::remember($source, 'visited:' . $ruleCode, static function () use (&$first): bool {
            $first = true;

            return true;
        });

        return $first;
    }

    private function file(SourceFile $source): ?File
    {
        return FileCache::remember($source, 'phpcs-file', function () use ($source): ?File {
            try {
                $file = new File(
                    $this->absolutePath($source->path),
                    $source->contents,
                    $this->settings->standard->rules,
                    $this->settings->tabWidth,
                );
            } catch (Throwable) {
                // phpcs reports a tokenizer failure as an Internal warning and skips the file.
                return null;
            }

            foreach ($file->getTokens() as $token) {
                if ($token['code'] === T_PHPCS_IGNORE_FILE) {
                    return null;
                }
            }

            return $file;
        });
    }

    /**
     * Runs a sniff with a time limit where pcntl allows one, so a sniff that loops on some
     * unusual file is abandoned for that file instead of stalling the whole Mago run.
     *
     * @param Closure(): list<Message> $run
     * @return list<Message>
     */
    private function guarded(string $sniffCode, string $path, Closure $run): array
    {
        if (!function_exists('pcntl_alarm') || !function_exists('pcntl_async_signals')) {
            return $run();
        }

        pcntl_async_signals(true);
        pcntl_signal(SIGALRM, static function (): void {
            throw new SniffTimeout();
        });
        pcntl_alarm(self::TIME_LIMIT_SECONDS);
        try {
            return $run();
        } catch (SniffTimeout) {
            fwrite(
                STDERR,
                "mago-moodle: {$sniffCode} took over "
                . self::TIME_LIMIT_SECONDS
                . "s on {$path}; skipped it for this file.\n",
            );

            return [];
        } finally {
            pcntl_alarm(0);
        }
    }

    /** @return list<Message> */
    private function run(File $file, Sniff $sniff, string $sniffCode): array
    {
        $file->messages = [];
        $file->activeListener = $sniffCode;

        if (!array_key_exists($sniff::class, $this->registered)) {
            $this->registered[$sniff::class] = self::registeredCodes($sniff);
        }

        $wanted = $this->registered[$sniff::class];

        $positions = [];
        $index = $file->tokenIndex();
        foreach ($index as $code => $list) {
            if (!array_key_exists($code, $wanted)) {
                continue;
            }

            foreach ($list as $position) {
                $positions[$position] = true;
            }
        }

        // `// phpcs:set <sniff> <property> <value>` changes a property from that token on, as in
        // phpcs; the sniff's properties are restored after the file so it cannot leak into the next.
        $settings = [];
        foreach ($index[T_PHPCS_SET] ?? [] as $position) {
            if (($file->getTokens()[$position]['sniffCode'] ?? null) !== $sniffCode) {
                continue;
            }

            $settings[$position] = true;
            $positions[$position] = true;
        }

        $restore = $settings === [] ? null : get_object_vars($sniff);

        ksort($positions);
        $ignoreTo = 0;
        $tokens = $file->getTokens();
        foreach (array_keys($positions) as $stackPtr) {
            if (array_key_exists($stackPtr, $settings)) {
                /** @var array{code: int|string, sniffProperty: string, sniffPropertyValue: string} $token */
                $token = $tokens[$stackPtr];
                PhpcsProperty::set($sniff, $token['sniffProperty'], $token['sniffPropertyValue']);
                if (!array_key_exists($token['code'], $wanted)) {
                    continue;
                }
            }

            if ($stackPtr < $ignoreTo) {
                continue;
            }

            $next = $sniff->process($file, $stackPtr);
            if (is_int($next)) {
                $ignoreTo = $next;
            }
        }

        // @mago-expect analysis:mixed-assignment
        foreach ($restore ?? [] as $property => $value) {
            // @mago-expect analysis:string-member-selector
            $sniff->{$property} = $value;
        }

        $file->fixer->finish();
        $messages = $file->messages;
        $file->messages = [];
        $file->activeListener = '';

        return $messages;
    }

    /**
     * phpcs calls `register()` once, when it loads the ruleset; some sniffs (AbstractPatternSniff)
     * parse their patterns there and must not be asked again for every file.
     *
     * @return array<int|string, true>
     */
    private static function registeredCodes(Sniff $sniff): array
    {
        $codes = [];
        foreach ($sniff->register() as $code) {
            $codes[$code] = true;
        }

        return $codes;
    }

    /** @param class-string<Sniff> $class */
    private function sniff(string $class): Sniff
    {
        if (!array_key_exists($class, $this->sniffs)) {
            // @mago-expect analysis:unsafe-instantiation
            $sniff = new $class();
            // @mago-expect analysis:mixed-assignment
            foreach ($this->settings->standard->properties[$class] ?? [] as $property => $value) {
                // @mago-expect analysis:string-member-selector
                $sniff->{$property} = $value;
            }

            $this->sniffs[$class] = $sniff;
        }

        return $this->sniffs[$class];
    }

    /**
     * Mago passes a workspace-relative path; moodle-cs finds the Moodle root by walking up from
     * the file, so it needs the real one.
     */
    private function absolutePath(string $path): string
    {
        if (str_starts_with($path, '/') || preg_match('/^[A-Za-z]:[\\\\\/]/', $path) === 1) {
            return $path;
        }

        $cwd = getcwd();
        $candidate = ($cwd === false ? '.' : $cwd) . '/' . $path;

        $real = is_file($candidate) ? realpath($candidate) : false;

        return $real === false ? $candidate : $real;
    }
}
