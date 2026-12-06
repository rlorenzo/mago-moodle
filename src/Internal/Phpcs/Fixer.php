<?php

declare(strict_types=1);

namespace Rlorenzo\MagoMoodle\Internal\Phpcs;

/**
 * phpcs's fixer API as the sniffs call it right after `addFixable*()` returns true. The token
 * changes a sniff makes are collected for the message that asked for the fix and become byte
 * edits on the original source when the next message is recorded or the sniff finishes.
 *
 * `enabled` is false: it marks phpcbf runs, where a few sniffs do whole-file rewrites (such as
 * moodle.Files.LangFilesOrdering's re-sorting) that have no per-message equivalent.
 *
 * @internal
 */
final class Fixer
{
    public bool $enabled = false;

    /** Index into File::$messages of the message being fixed, or null. */
    private ?int $target = null;

    /** @var array<int, string> token index => new content */
    private array $changes = [];

    public function __construct(private readonly File $file) {}

    public function startFor(int $messageIndex): void
    {
        $this->finish();
        $this->target  = $messageIndex;
        $this->changes = [];
    }

    /** Turns the collected token changes into edits on the target message. */
    public function finish(): void
    {
        if ($this->target === null) {
            return;
        }

        $message = $this->file->messages[$this->target];
        if ($message->fixable) {
            ksort($this->changes);
            foreach ($this->changes as $stackPtr => $content) {
                [$start, $end] = $this->file->tokenSpan($stackPtr);
                if ($this->file->content === '' || substr($this->file->content, $start, $end - $start) !== $content) {
                    $message->edits[] = [$start, $end, $content];
                }
            }
        }

        $this->target  = null;
        $this->changes = [];
    }

    public function beginChangeset(): bool
    {
        return true;
    }

    public function endChangeset(): bool
    {
        return true;
    }

    public function rollbackChangeset(): void
    {
        $this->changes = [];
    }

    public function getTokenContent(int $stackPtr): string
    {
        return $this->changes[$stackPtr] ?? $this->originalContent($stackPtr);
    }

    public function replaceToken(int $stackPtr, string $content): bool
    {
        if ($this->target === null) {
            return false;
        }

        $this->changes[$stackPtr] = $content;

        return true;
    }

    public function addContent(int $stackPtr, string $content): bool
    {
        return $this->replaceToken($stackPtr, $this->getTokenContent($stackPtr) . $content);
    }

    public function addContentBefore(int $stackPtr, string $content): bool
    {
        return $this->replaceToken($stackPtr, $content . $this->getTokenContent($stackPtr));
    }

    public function addNewline(int $stackPtr): bool
    {
        return $this->addContent($stackPtr, $this->file->eolChar);
    }

    public function addNewlineBefore(int $stackPtr): bool
    {
        return $this->addContentBefore($stackPtr, $this->file->eolChar);
    }

    public function substrToken(int $stackPtr, int $start, ?int $length = null): bool
    {
        $current = $this->getTokenContent($stackPtr);

        return $this->replaceToken(
            $stackPtr,
            $length === null ? substr($current, $start) : substr($current, $start, $length),
        );
    }

    private function originalContent(int $stackPtr): string
    {
        $token = $this->file->getTokens()[$stackPtr];

        return $token['orig_content'] ?? $token['content'];
    }
}
