<?php

declare(strict_types=1);

/*
 * This file is part of the ALTO library.
 *
 * © 2026-present Simon André
 *
 * For full copyright and license information, please see
 * the LICENSE file distributed with this source code.
 */

namespace Alto\Markdown\Render;

use Alto\Markdown\Parser\Inline\PublicInlineParserAdapter;
use Alto\Markdown\Profile\CompiledProfile;

/**
 * @internal
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final readonly class MarkdownTextEscaper
{
    private const string PUNCTUATION = '!"#$%&\'()*+,-./:;<=>?@[\\]^_`{|}~';

    private string $inlineTriggers;

    private string $blockTriggers;

    /**
     * @var array<string, list<PublicInlineParserAdapter>>
     */
    private array $extensionParsers;

    /**
     * @var list<array{string, int}>
     */
    private array $scanTriggers;

    public function __construct(CompiledProfile $profile)
    {
        $this->inlineTriggers = str_replace(["\n", '!', '\\', '&', '<', '_'], '', $profile->inlineSpecialBytes);

        $extensionParsers = [];

        foreach ($profile->inlineConstructs() as $construct) {
            if ($construct instanceof PublicInlineParserAdapter) {
                $extensionParsers[$construct->triggerBytes()][] = $construct;
            }
        }

        $this->extensionParsers = $extensionParsers;

        $blockTriggers = '';

        foreach ($profile->blockConstructs() as $construct) {
            $blockTriggers .= $construct->triggerBytes() ?? '';
        }

        $this->blockTriggers = implode('', array_filter(
            array_unique(str_split($blockTriggers . '#>-+=')),
            static fn(string $byte): bool => str_contains(self::PUNCTUATION, $byte),
        ));

        $scanTriggers = [];

        foreach ($profile->contentScanTriggers as $trigger) {
            $offset = strcspn($trigger, self::PUNCTUATION);

            if ($offset < \strlen($trigger)) {
                $scanTriggers[] = [$trigger, $offset];
            }
        }

        $this->scanTriggers = $scanTriggers;
    }

    // Escapes a character only where it would start syntax of the profile: an inline
    // trigger anywhere, a block marker at a line start, or the start of an extended autolink.
    public function escape(string $text, bool $lineStart): string
    {
        if ('' === $text) {
            return '';
        }

        $escaped = [];
        $length = \strlen($text);

        for ($offset = 0; $offset < $length; ++$offset) {
            if ($this->escapesInline($text, $offset)) {
                $escaped[$offset] = true;
            }
        }

        foreach ($this->scanTriggers as [$trigger, $punctuation]) {
            $offset = 0;

            while (false !== ($found = strpos($text, $trigger, $offset))) {
                $escaped[$found + $punctuation] = true;
                $offset = $found + 1;
            }
        }

        $marker = $lineStart ? $this->lineStartMarker($text) : null;

        if (null !== $marker) {
            $escaped[$marker] = true;
        }

        if (1 === preg_match('/(?:^| )(#+)$/', $text, $closing, \PREG_OFFSET_CAPTURE)) {
            $escaped[$closing[1][1]] = true;
        }

        if ([] === $escaped) {
            return $text;
        }

        $result = '';

        for ($offset = 0; $offset < $length; ++$offset) {
            $result .= isset($escaped[$offset]) ? '\\' . $text[$offset] : $text[$offset];
        }

        return $result;
    }

    private function escapesInline(string $text, int $offset): bool
    {
        $byte = $text[$offset];
        $next = $text[$offset + 1] ?? '';

        return match ($byte) {
            '\\' => '' === $next || str_contains(self::PUNCTUATION, $next),
            '&' => 1 === preg_match('/\G&(?:#[0-9]{1,7}|#[xX][0-9a-fA-F]{1,6}|[A-Za-z][A-Za-z0-9]*);/', $text, offset: $offset),
            '<' => '' === $next || 1 === preg_match('/[A-Za-z\/!?]/', $next),
            '_' => !(
                $offset > 0
                && ctype_alnum($text[$offset - 1])
                && '' !== $next
                && ctype_alnum($next)
            ),
            default => isset($this->extensionParsers[$byte])
                ? $this->extensionMatchesAt($text, $offset)
                : str_contains($this->inlineTriggers, $byte),
        };
    }

    // An extension trigger is escaped only where its parser would transform the text.
    private function extensionMatchesAt(string $text, int $offset): bool
    {
        foreach ($this->extensionParsers[$text[$offset]] ?? [] as $parser) {
            if ($parser->matchesAt($text, $offset)) {
                return true;
            }
        }

        return false;
    }

    private function lineStartMarker(string $text): ?int
    {
        if (1 === preg_match('/^[0-9]{1,9}([.)])(?:[ \t]|$)/', $text, $match, \PREG_OFFSET_CAPTURE)) {
            return $match[1][1];
        }

        $byte = $text[0];

        if (!str_contains($this->blockTriggers, $byte)) {
            return null;
        }

        return match ($byte) {
            '#' => 1 === preg_match('/^#{1,6}(?:[ \t]|$)/', $text) ? 0 : null,
            '-', '+', '=' => 1 === preg_match('/^.(?:[ \t]|$)|^[-=+ \t]+$/', $text) ? 0 : null,
            '~' => str_starts_with($text, '~~~') ? 0 : null,
            default => 0,
        };
    }
}
