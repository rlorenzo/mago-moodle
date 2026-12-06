<?php

declare(strict_types=1);

namespace Rlorenzo\MagoMoodle\Internal\Phpcs;

/**
 * One message a sniff recorded, with its byte span and any fix.
 *
 * @internal
 */
final class Message
{
    /**
     * @param list<array{int, int, string}> $edits byte start, byte end, replacement
     */
    public function __construct(
        public readonly bool $error,
        public readonly string $message,
        public readonly string $source,
        public readonly int $line,
        public readonly int $column,
        public readonly int $start,
        public readonly int $end,
        public readonly int $severity,
        public readonly bool $fixable,
        public array $edits = [],
    ) {}
}
