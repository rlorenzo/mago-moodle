<?php

declare(strict_types=1);

namespace Rlorenzo\MagoMoodle\Internal\Phpcs;

use function explode;
use function implode;
use function preg_match;
use function str_replace;
use function strtr;

/**
 * What a phpcs ruleset says about messages: `<severity>` and `<type>` overrides (by message,
 * sniff, category or standard code), `<exclude-pattern>`s, and the codes excluded from fixing
 * (`phpcbf-only` excludes), applied as phpcs's `File::addMessage()` applies them.
 *
 * @internal
 */
final class MessageRules
{
    /**
     * @param array<string, int> $severities code => severity (0 drops the message)
     * @param array<string, 'error'|'warning'> $types code => forced message type
     * @param array<string, list<string>> $excludePatterns code => phpcs exclude patterns
     * @param array<string, true> $noFix codes whose fixes are not offered
     */
    public function __construct(
        private readonly array $severities = [],
        private readonly array $types = [],
        private readonly array $excludePatterns = [],
        private readonly array $noFix = [],
    ) {}

    public static function none(): self
    {
        return new self();
    }

    /**
     * The message's type and severity after the ruleset, or null when it drops the message.
     *
     * @return null|array{bool, int} whether it is an error, and its severity
     */
    public function decide(string $code, bool $error, int $severity, string $path): ?array
    {
        $checkCodes = self::checkCodes($code);

        $opposite = $error ? 'warning' : 'error';
        foreach ($checkCodes as $checkCode) {
            if (($this->types[$checkCode] ?? null) === $opposite) {
                $error = !$error;
                break;
            }
        }

        foreach ($checkCodes as $checkCode) {
            if (isset($this->severities[$checkCode])) {
                $severity = $this->severities[$checkCode];
                break;
            }
        }

        // phpcs's default error and warning severity threshold is 5.
        if ($severity < 5) {
            return null;
        }

        if ($this->excludePatterns !== []) {
            $path = str_replace('\\', '/', $path);
            foreach ($checkCodes as $checkCode) {
                foreach ($this->excludePatterns[$checkCode] ?? [] as $pattern) {
                    $regex = '`' . strtr($pattern, ['\\,' => ',', '*' => '.*']) . '`i';
                    if (@preg_match($regex, $path) === 1) {
                        return null;
                    }
                }
            }
        }

        return [$error, $severity];
    }

    public function allowsFix(string $code): bool
    {
        foreach (self::checkCodes($code) as $checkCode) {
            if (isset($this->noFix[$checkCode])) {
                return false;
            }
        }

        return true;
    }

    /** @return list<string> the code, then its sniff, category and standard */
    private static function checkCodes(string $code): array
    {
        $parts = explode('.', $code);
        $codes = [$code];
        for ($length = count($parts) - 1; $length > 0; $length--) {
            $codes[] = implode('.', array_slice($parts, 0, $length));
        }

        return $codes;
    }
}
