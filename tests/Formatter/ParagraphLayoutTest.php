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

namespace Alto\Markdown\Tests\Formatter;

use Alto\Markdown\Exception\InvalidMarkdownArgumentException;
use Alto\Markdown\Extension\Footnote\FootnoteExtension;
use Alto\Markdown\Formatter\FormatterPassRegistry;
use Alto\Markdown\Formatter\ParagraphLayout;
use Alto\Markdown\Markdown;
use Alto\Markdown\Render\MarkdownStyle;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(ParagraphLayout::class)]
#[CoversClass(MarkdownStyle::class)]
final class ParagraphLayoutTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string}>
     */
    public static function indentation(): iterable
    {
        yield 'leading spaces of a top-level paragraph' => ["  one\n second\n   third\n", "one\nsecond\nthird\n"];
        yield 'a single indented line' => ["   alone\n", "alone\n"];
        yield 'two paragraphs' => ["  a\n  b\n\n   c\n", "a\nb\n\nc\n"];
        yield 'no indentation is left as written' => ["one\ntwo\n", "one\ntwo\n"];
        yield 'deeply indented continuation lines' => ["one\n            two\n", "one\ntwo\n"];
        yield 'hard break with spaces' => ["one  \n    two\nthree\n", "one  \ntwo\nthree\n"];
        yield 'hard break with a backslash' => ["one\\\n   two\n", "one\\\ntwo\n"];
        yield 'quote continuation' => ["> a\n>    b\n", "> a\n> b\n"];
        yield 'quote with extra spaces after the marker' => [">   c\n", "> c\n"];
        yield 'second paragraph in a quote' => ["> a\n>\n>    b\n", "> a\n>\n> b\n"];
        yield 'nested quote continuation' => ["> > a\n> >     b\n", "> > a\n> > b\n"];
        yield 'list continuation' => ["- a\n    b\n", "- a\n  b\n"];
        yield 'second paragraph in an item' => ["- a\n\n     b\n", "- a\n\n  b\n"];
        yield 'nested list continuation' => ["- a\n  - c\n      d\n", "- a\n  - c\n    d\n"];
        yield 'ordered item with two digits' => ["10. a\n       b\n", "10. a\n    b\n"];
        yield 'ordered item continuation' => ["1. x\n      y\n", "1. x\n   y\n"];
        yield 'list in a quote' => ["> - a\n>      b\n", "> - a\n>   b\n"];
        yield 'quote in a list' => ["- a\n\n  > b\n  >      c\n", "- a\n\n  > b\n  > c\n"];
        yield 'task list item' => ["- [ ] a\n      b\n", "- [ ] a\n  b\n"];
        yield 'item marker spacing is left alone' => ["-   a\n    b\n", "-   a\n    b\n"];
        yield 'lazy continuation is left alone' => ["> a\nb\n\n- x\ny\n", "> a\nb\n\n- x\ny\n"];
        yield 'tabs are left alone' => ["a\n\tb\n", "a\n\tb\n"];
        yield 'CRLF line endings' => ["  a\r\n   b\r\n", "a\r\nb\r\n"];
        yield 'a code span across lines keeps its content' => ["a `x\n     y` b\n   c\n", "a `x\n     y` b\nc\n"];
    }

    #[Test]
    #[DataProvider('indentation')]
    public function itDropsLeadingWhitespaceMarkdownIgnores(string $source, string $expected): void
    {
        self::assertFormats($source, $expected);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function indentationThatMatters(): iterable
    {
        yield 'thematic break' => ["Foo\n    ***\n"];
        yield 'ATX heading' => ["Foo\n    # bar\n"];
        yield 'bullet marker' => ["Foo\n    - x\n"];
        yield 'plus marker' => ["Foo\n    + x\n"];
        yield 'quote marker' => ["Foo\n    > q\n"];
        yield 'ordered marker' => ["Foo\n    1. x\n"];
        yield 'fence' => ["Foo\n    ```\n"];
        yield 'table row' => ["Foo\n    | a |\n"];
        yield 'HTML block' => ["Foo\n    <div>\n"];
        yield 'after a hard break' => ["Foo  \n    ***\n"];
    }

    #[Test]
    #[DataProvider('indentationThatMatters')]
    public function itKeepsIndentationWhenTheNextWordCouldOpenABlock(string $source): void
    {
        self::assertFormats($source, $source);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function untouched(): iterable
    {
        yield 'indented code' => ["    indented code\n    more   code\n"];
        yield 'fenced code' => ["```\n  fenced\n    code\n```\n"];
        yield 'HTML block' => ["<div>\n   html\n</div>\n"];
        yield 'ATX heading' => ["# A heading that is quite long and long\n"];
        yield 'setext heading' => ["Setext heading that is quite long\n===\n"];
        yield 'table' => ["| a long cell value | another long cell |\n| --- | --- |\n| x | y |\n"];
        yield 'thematic break' => ["a\n\n---\n\nb\n"];
        yield 'reference definition' => ["[ref]: http://example.com/a/very/long/url \"title\"\n"];
        yield 'code inside a list' => ["- item\n\n      code line   one\n      code line   two\n"];
        yield 'code inside a quote' => ["> ```\n>   a  b  c\n> ```\n"];
    }

    #[Test]
    #[DataProvider('untouched')]
    public function itLeavesOtherBlocksAlone(string $source): void
    {
        self::assertFormats($source, $source);
        self::assertFormats($source, $source, 20);
    }

    #[Test]
    public function itCanBeSwitchedOff(): void
    {
        $source = "  a\n   b\n";
        $document = Markdown::github()->fromString($source);

        $document->format(new MarkdownStyle(normalizeParagraphIndent: false, wrapWidth: 0));

        self::assertSame($source, $document->toMarkdown());
    }

    /**
     * @return iterable<string, array{string, int, string}>
     */
    public static function wrapping(): iterable
    {
        yield 'a long line is broken before the word that overflows' => [
            "aaa bbb ccc ddd eee fff ggg hhh iii jjj\n",
            20,
            "aaa bbb ccc ddd eee\nfff ggg hhh iii jjj\n",
        ];
        yield 'a line of exactly the width stays whole' => ["aaa bbb ccc ddd eee fff ggg\n", 27, "aaa bbb ccc ddd eee fff ggg\n"];
        yield 'a word that makes the line one too long moves down' => ["aaa bbb ccc ddd eee fff ggg\n", 23, "aaa bbb ccc ddd eee fff\nggg\n"];
        yield 'soft breaks are joined' => ["a\nb\nc\n\nd\ne\n", 80, "a b c\n\nd e\n"];
        yield 'blank lines still separate paragraphs' => ["aaa\n\nbbb\n", 80, "aaa\n\nbbb\n"];
        yield 'short lines are filled' => ["aaa bbb ccc\nddd eee fff ggg\nhhh\n", 24, "aaa bbb ccc ddd eee fff\nggg hhh\n"];
        yield 'already wrapped text is kept' => ["aaa bbb ccc ddd eee\nfff ggg hhh iii jjj\n", 20, "aaa bbb ccc ddd eee\nfff ggg hhh iii jjj\n"];
        yield 'a word longer than the width stays whole on its line' => [
            "see https://example.com/a/very/long/url/that/never/ends ok\n",
            20,
            "see\nhttps://example.com/a/very/long/url/that/never/ends\nok\n",
        ];
        yield 'leading spaces go with the wrap' => ["   aaa bbb ccc ddd eee fff ggg hhh iii jjj\n   kkk\n", 30, "aaa bbb ccc ddd eee fff ggg\nhhh iii jjj kkk\n"];
        yield 'width counts characters, not bytes' => ["été été été été été été\n", 20, "été été été été été\nété\n"];
        yield 'width counts characters in other scripts' => ["日本語 日本語 日本語 日本語\n", 20, "日本語 日本語 日本語 日本語\n"];
        yield 'extra spaces inside a line are kept' => ["aaa  bbb ccc\n", 80, "aaa  bbb ccc\n"];
        yield 'a space before a line break is dropped' => ["word \nnext\n", 80, "word next\n"];
        yield 'CRLF line endings' => ["aaa bbb ccc ddd eee fff ggg hhh\r\niii jjj\r\n", 20, "aaa bbb ccc ddd eee\r\nfff ggg hhh iii jjj\r\n"];
        yield 'emphasis is broken between words' => [
            "aaa *emphasized words here* ccc **strong text now** ddd\n",
            20,
            "aaa *emphasized\nwords here* ccc\n**strong text now**\nddd\n",
        ];
        yield 'escapes and entities stay whole' => ["aaa \\* bbb \\# ccc ddd eee fff\n", 20, "aaa \\* bbb \\# ccc\nddd eee fff\n"];
        yield 'entities stay whole' => ["aaa &amp; bbb &copy; ccc ddd eee fff\n", 20, "aaa &amp; bbb &copy;\nccc ddd eee fff\n"];
    }

    #[Test]
    #[DataProvider('wrapping')]
    public function itWrapsParagraphs(string $source, int $width, string $expected): void
    {
        self::assertFormats($source, $expected, $width);
    }

    /**
     * @return iterable<string, array{string, int, string}>
     */
    public static function hardBreaks(): iterable
    {
        yield 'two spaces' => [
            "aaa bbb ccc ddd eee fff ggg  \nhhh iii jjj kkk lll mmm nnn\n",
            25,
            "aaa bbb ccc ddd eee fff\nggg  \nhhh iii jjj kkk lll mmm\nnnn\n",
        ];
        yield 'a backslash' => [
            "aaa bbb ccc ddd eee fff ggg\\\nhhh iii jjj kkk lll mmm nnn\n",
            25,
            "aaa bbb ccc ddd eee fff\nggg\\\nhhh iii jjj kkk lll mmm\nnnn\n",
        ];
        yield 'a hard break is never joined' => ["a  \nb\n", 80, "a  \nb\n"];
        yield 'both kinds in one paragraph' => ["a  \nb\\\nc\nd\n", 80, "a  \nb\\\nc d\n"];
        yield 'in a quote' => ["> a  \n> b c\n> d\n", 80, "> a  \n> b c d\n"];
        yield 'in a list' => ["- a  \n  b\n  c\n", 80, "- a  \n  b c\n"];
    }

    #[Test]
    #[DataProvider('hardBreaks')]
    public function itKeepsHardBreaksAndWrapsEachSegment(string $source, int $width, string $expected): void
    {
        self::assertFormats($source, $expected, $width);
    }

    /**
     * @return iterable<string, array{string, int, string}>
     */
    public static function containers(): iterable
    {
        yield 'quote' => [
            "> aaa bbb ccc ddd eee fff ggg hhh iii jjj kkk lll\n> mmm\n",
            30,
            "> aaa bbb ccc ddd eee fff ggg\n> hhh iii jjj kkk lll mmm\n",
        ];
        yield 'nested quote' => ["> > aaa bbb ccc ddd eee fff ggg hhh iii jjj kkk lll\n", 30, "> > aaa bbb ccc ddd eee fff\n> > ggg hhh iii jjj kkk lll\n"];
        yield 'lazy continuation becomes explicit' => ["> aaa bbb ccc ddd eee fff ggg\nhhh iii jjj kkk lll mmm\n", 30, "> aaa bbb ccc ddd eee fff ggg\n> hhh iii jjj kkk lll mmm\n"];
        yield 'quote marker without a space' => [">aaa bbb ccc ddd eee fff ggg hhh iii jjj kkk lll\n", 30, ">aaa bbb ccc ddd eee fff ggg\n> hhh iii jjj kkk lll\n"];
        yield 'bullet item' => ["- aaa bbb ccc ddd eee fff ggg hhh iii jjj kkk lll\n- short\n", 30, "- aaa bbb ccc ddd eee fff ggg\n  hhh iii jjj kkk lll\n- short\n"];
        yield 'ordered item' => ["10. aaa bbb ccc ddd eee fff ggg hhh iii jjj kkk lll\n", 30, "10. aaa bbb ccc ddd eee fff\n    ggg hhh iii jjj kkk lll\n"];
        yield 'single digit ordered item' => ["1. aaa bbb ccc ddd eee fff ggg hhh iii jjj kkk lll\n", 30, "1. aaa bbb ccc ddd eee fff ggg\n   hhh iii jjj kkk lll\n"];
        yield 'nested list' => ["- top\n  - aaa bbb ccc ddd eee fff ggg hhh iii jjj kkk lll\n", 30, "- top\n  - aaa bbb ccc ddd eee fff\n    ggg hhh iii jjj kkk lll\n"];
        yield 'second paragraph of an item' => [
            "- aaa bbb ccc ddd eee fff ggg\n\n  hhh iii jjj kkk lll mmm nnn ooo ppp\n",
            30,
            "- aaa bbb ccc ddd eee fff ggg\n\n  hhh iii jjj kkk lll mmm nnn\n  ooo ppp\n",
        ];
        yield 'quote in a list' => ["- item\n\n  > aaa bbb ccc ddd eee fff ggg hhh iii jjj\n", 30, "- item\n\n  > aaa bbb ccc ddd eee fff\n  > ggg hhh iii jjj\n"];
        yield 'list in a quote' => ["> - aaa bbb ccc ddd eee fff ggg hhh iii jjj kkk\n", 30, "> - aaa bbb ccc ddd eee fff\n>   ggg hhh iii jjj kkk\n"];
        yield 'task list item' => ["- [ ] aaa bbb ccc ddd eee fff ggg hhh iii jjj kkk\n", 30, "- [ ] aaa bbb ccc ddd eee fff\n  ggg hhh iii jjj kkk\n"];
        yield 'item with several lines' => ["- aaa\n  bbb\n  ccc\n", 80, "- aaa bbb ccc\n"];
        yield 'tight and loose items' => ["- aaa\n  bbb\n\n- ccc\n  ddd\n", 80, "- aaa bbb\n\n- ccc ddd\n"];
        yield 'other bullet marker' => ["* aaa bbb ccc ddd eee fff ggg hhh iii\n", 30, "- aaa bbb ccc ddd eee fff ggg\n  hhh iii\n"];
        yield 'indent after the width of the marker counts' => ["- aaa bbb ccc ddd eee fff gg\n", 30, "- aaa bbb ccc ddd eee fff gg\n"];
        yield 'width of the quote prefix counts' => ["> aaa bbb ccc ddd eee fff ggg hhh\n", 30, "> aaa bbb ccc ddd eee fff ggg\n> hhh\n"];
    }

    #[Test]
    #[DataProvider('containers')]
    public function itWrapsInsideQuotesAndLists(string $source, int $width, string $expected): void
    {
        self::assertFormats($source, $expected, $width);
    }

    /**
     * @return iterable<string, array{string, int, string}>
     */
    public static function inlines(): iterable
    {
        yield 'code span is never broken' => ["aaa bbb `code with spaces` ccc ddd eee fff\n", 20, "aaa bbb\n`code with spaces`\nccc ddd eee fff\n"];
        yield 'a code span over several lines leaves the paragraph alone' => ["aaa bbb `code\nwith` ccc ddd eee fff ggg hhh\n", 20, "aaa bbb `code\nwith` ccc ddd eee fff ggg hhh\n"];
        yield 'inline HTML is never broken' => ["aaa bbb <span class=\"a b c\">x</span> ccc ddd eee fff\n", 20, "aaa bbb\n<span class=\"a b c\">x</span>\nccc ddd eee fff\n"];
        yield 'an image is never broken' => ["aaa bbb ![alt text here](img.png) ccc ddd eee fff\n", 20, "aaa bbb\n![alt text here](img.png)\nccc ddd eee fff\n"];
        yield 'a link text may be broken, its destination never' => [
            "aaa [link text here ok](http://a.b/c \"title words\") ccc ddd eee\n",
            25,
            "aaa [link text here\nok](http://a.b/c \"title words\")\nccc ddd eee\n",
        ];
        yield 'an autolink is never broken' => ["aaa bbb <https://a.b/c?x=1&y=2> ccc ddd\n", 20, "aaa bbb\n<https://a.b/c?x=1&y=2>\nccc ddd\n"];
        yield 'a reference link keeps its label' => [
            "aaa [text here][some ref] ccc ddd eee fff\n\n[some ref]: http://a.b\n",
            30,
            "aaa [text here][some ref] ccc\nddd eee fff\n\n[some ref]: http://a.b\n",
        ];
    }

    #[Test]
    #[DataProvider('inlines')]
    public function itKeepsInlineConstructsWhole(string $source, int $width, string $expected): void
    {
        self::assertFormats($source, $expected, $width);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function lineStarts(): iterable
    {
        foreach ([
            'bullet' => '-',
            'plus' => '+',
            'star' => '*',
            'ordered' => '1.',
            'ordered paren' => '2)',
            'big number' => '2024.',
            'heading' => '#',
            'quote' => '>',
            'quote with text' => '>quote',
            'setext' => '=',
            'thematic break' => '---',
            'table delimiter' => ':---:',
            'table pipe' => '|',
            'html' => '<div>',
            'fence' => '```',
            'tilde fence' => '~~~',
        ] as $name => $word) {
            yield $name => ['aaaa bbbbbbbbbbbbbbb ' . $word . ' c', $word];
        }
    }

    #[Test]
    #[DataProvider('lineStarts')]
    public function itNeverStartsALineWithSomethingThatOpensABlock(string $paragraph, string $word): void
    {
        $output = $this->format($paragraph . "\n", 20);

        foreach (explode("\n", rtrim($output)) as $line) {
            self::assertFalse(ParagraphLayout::opensABlock(explode(' ', $line)[0]), \sprintf('A line of %s starts with a block: "%s"', $word, $line));
        }

        self::assertSame($this->normalizedHtml($paragraph . "\n"), $this->normalizedHtml($output));
        self::assertSame($output, $this->format($output, 20));
    }

    #[Test]
    public function itMovesThePreviousWordDownWhenTheNextOneCannotStartALine(): void
    {
        self::assertSame("aaaa bbbb cccc\ndddd - eeee\n", $this->format("aaaa bbbb cccc dddd - eeee\n", 20));
        self::assertSame("aaaa bbbb cccc\nddddd 2024. eeee\n", $this->format("aaaa bbbb cccc ddddd 2024. eeee\n", 20));
    }

    #[Test]
    public function itLetsALineRunLongWhenNothingElseIsSafe(): void
    {
        self::assertSame("aaaaaaaaaaaaaaaaaaa -\nb\n", $this->format("aaaaaaaaaaaaaaaaaaa - b\n", 20));
    }

    #[Test]
    public function itJoinsALineThatCouldOtherwiseOpenABlock(): void
    {
        // "***" is text here, the paragraph's second line: joined, it stays text.
        self::assertSame("Foo ***\n", $this->format("Foo\n    ***\n", 80));
    }

    #[Test]
    public function itKeepsAParagraphNextToACodeBlock(): void
    {
        self::assertSame("aaa bbb\n\n    code  here\n\nccc ddd\n", $this->format("aaa\nbbb\n\n    code  here\n\nccc\nddd\n", 80));
    }

    #[Test]
    public function itLeavesAParagraphThatLooksLikeADefinitionAlone(): void
    {
        // Broken before "ok", the first line would become a link reference definition.
        $source = "[foo]: /url \"title\" ok\n";

        self::assertSame($source, $this->format($source, 20));
        self::assertSame("[^1]: a note that is long enough to be broken\n", $this->format("[^1]: a note that is long enough to be broken\n", 20));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function unsupportedShapes(): iterable
    {
        yield 'an item whose text starts on the next line' => ["-\n  aaa bbb ccc ddd eee fff ggg hhh iii jjj\n"];
        yield 'an item with a tab after the marker' => ["-\taaa bbb ccc ddd eee fff ggg hhh iii jjj kkk\n"];
    }

    #[Test]
    #[DataProvider('unsupportedShapes')]
    public function itSkipsParagraphsItCannotPlaceWithCertainty(string $source): void
    {
        self::assertSame($source, $this->format($source, 20));
    }

    #[Test]
    public function itSkipsParagraphsInOtherContainers(): void
    {
        $source = "Text[^1]\n\n[^1]: A footnote that is long enough to be wrapped\n    and goes on here.\n";
        $document = Markdown::github()->with(new FootnoteExtension())->fromString($source);

        $document->format(new MarkdownStyle(wrapWidth: 20));

        self::assertSame($source, $document->toMarkdown());
    }

    #[Test]
    public function itKeepsALinkedImageWhole(): void
    {
        self::assertSame(
            "aaa bbb\n[![alt text](img.png)](http://a.b/c)\nccc ddd eee fff\n",
            $this->format("aaa bbb [![alt text](img.png)](http://a.b/c) ccc ddd eee fff\n", 20),
        );
    }

    #[Test]
    public function itTrimsTheLineAfterAHardBreakWhenWrapping(): void
    {
        self::assertSame("aaa  \nbbb\n", $this->format("aaa  \n      bbb\n", 80));
    }

    #[Test]
    public function itWrapsASingleLineWithoutLineEnding(): void
    {
        self::assertSame("aaa bbb ccc ddd eee\nfff ggg hhh iii jjj\n", $this->format('aaa bbb ccc ddd eee fff ggg hhh iii jjj', 20));
    }

    #[Test]
    public function itDoesNothingWithoutAWidth(): void
    {
        $source = "aaa bbb ccc ddd eee fff ggg hhh iii jjj kkk lll mmm nnn ooo ppp\nqqq\n";

        self::assertSame($source, $this->format($source, 0));
    }

    #[Test]
    public function itRejectsAWidthTooNarrowToWrapAt(): void
    {
        $this->expectException(InvalidMarkdownArgumentException::class);

        new MarkdownStyle(wrapWidth: 10);
    }

    #[Test]
    public function itRejectsANegativeWidth(): void
    {
        $this->expectException(InvalidMarkdownArgumentException::class);

        new MarkdownStyle(wrapWidth: -1);
    }

    #[Test]
    public function itAcceptsTheNarrowestWidth(): void
    {
        self::assertSame(MarkdownStyle::MIN_WRAP_WIDTH, new MarkdownStyle(wrapWidth: MarkdownStyle::MIN_WRAP_WIDTH)->wrapWidth);
    }

    #[Test]
    public function itWorksAlongsideTheOtherPasses(): void
    {
        $source = "* aaa bbb ccc ddd eee fff ggg hhh iii \njjj\n\n\n\n#   Title\n\n1) one two three four five six seven eight\n";

        self::assertSame(
            "- aaa bbb ccc ddd eee fff ggg\n  hhh iii jjj\n\n# Title\n\n1. one two three four five six\n   seven eight\n",
            $this->format($source, 30),
        );
    }

    #[Test]
    public function itAbsorbsTheSpaceBeforeAJoinedBreakWhenTrailingSpacesAreKept(): void
    {
        $document = Markdown::github()->fromString("word \nnext\n");

        $document->format(new MarkdownStyle(removeTrailingSpaces: false, wrapWidth: 80));

        self::assertSame("word next\n", $document->toMarkdown());
    }

    #[Test]
    public function itPublishesBothPasses(): void
    {
        $registry = new FormatterPassRegistry();

        self::assertSame('normalizeParagraphIndent', $registry->metadataFor('paragraph-indent')?->styleField);
        self::assertSame('wrapWidth', $registry->metadataFor('paragraph-wrap')?->styleField);
    }

    /**
     * Wrapping a document that is wrapped again must change nothing.
     *
     * @return iterable<string, array{string}>
     */
    public static function documents(): iterable
    {
        yield 'mixed document' => [<<<'MD'
            # Title

            Intro paragraph with `inline code`, a [link](https://example.com/a/b "title"),
            and **strong text** that goes on for a while so that it must be wrapped somewhere.

            > A quote with a long line that has to be wrapped, with a second
            lazy line.

            - First item with a long line that has to be wrapped at the chosen width.
            - Second item
              with a continuation line.

                  code in an item

            1. Ordered item with a long line that has to be wrapped at the chosen width.

            | a | b |
            |---|---|
            | 1 | 2 |

            ```php
            echo 'a very long line of code that is never wrapped, whatever the width is';
            ```

            Final paragraph
            with a hard break and some more words to wrap around the width.
            MD];
    }

    #[Test]
    #[DataProvider('documents')]
    public function itIsStableAcrossWidths(string $source): void
    {
        foreach ([20, 30, 40, 60, 80, 120] as $width) {
            $once = $this->format($source, $width);

            self::assertSame($once, $this->format($once, $width), \sprintf('Width %d is not a fixed point.', $width));
            self::assertSame($this->normalizedHtml($source), $this->normalizedHtml($once), \sprintf('Width %d changed the rendering.', $width));

            foreach (explode("\n", $once) as $line) {
                if ($this->isProse($line)) {
                    self::assertLessThanOrEqual($width, ParagraphLayout::width($line), \sprintf('Width %d, line "%s".', $width, $line));
                }
            }
        }
    }

    private function isProse(string $line): bool
    {
        return !str_starts_with($line, '#')
            && !str_starts_with($line, '|')
            && !str_starts_with($line, '    ')
            && !str_starts_with($line, 'echo')
            && !str_contains($line, '](')
            && !str_contains($line, '`');
    }

    private function assertFormats(string $source, string $expected, int $width = 0): void
    {
        $output = $this->format($source, $width);

        self::assertSame($expected, $output);
        self::assertSame($output, $this->format($output, $width), 'A second format pass changed the output.');
        self::assertSame($this->normalizedHtml($source), $this->normalizedHtml($output), 'Formatting changed the rendering.');
    }

    private function format(string $source, int $width = 0): string
    {
        $document = Markdown::github()->fromString($source);
        $document->format(new MarkdownStyle(wrapWidth: $width));

        return $document->toMarkdown();
    }

    /**
     * The rendering with every run of whitespace reduced to one space: a
     * soft line break and a space render the same.
     */
    private function normalizedHtml(string $source): string
    {
        return (string) preg_replace('/\s+/', ' ', Markdown::github()->fromString($source)->toHtml());
    }
}
