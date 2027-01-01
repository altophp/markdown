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

namespace Alto\Markdown\Tests\Lint;

use Alto\Markdown\Document\ParsedDocumentModel;
use Alto\Markdown\Exception\InvalidMarkdownArgumentException;
use Alto\Markdown\Extension\FrontMatter\CallbackFrontMatterDecoder;
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Lint\LintProblem;
use Alto\Markdown\Lint\LintRuleOptions;
use Alto\Markdown\Lint\Options\FrontMatterAllowedKeysOptions;
use Alto\Markdown\Lint\Options\FrontMatterKeyStyleOptions;
use Alto\Markdown\Lint\Options\FrontMatterRequiredKeysOptions;
use Alto\Markdown\Lint\Options\FrontMatterTitleMatchesH1Options;
use Alto\Markdown\Lint\Options\FrontMatterValidOptions;
use Alto\Markdown\Lint\Rule\FrontMatterKey;
use Alto\Markdown\Lint\Rule\FrontMatterSource;
use Alto\Markdown\Lint\RuleRegistry;
use Alto\Markdown\Markdown;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class FrontMatterRulesTest extends TestCase
{
    /**
     * @param list<array{string, string}> $expected
     */
    #[DataProvider('validCases')]
    public function testFrontMatterValidScansTheLineStructure(string $markdown, array $expected): void
    {
        self::assertSame($expected, self::found($markdown, 'front-matter-valid'));
    }

    /**
     * @return iterable<string, array{string, list<array{string, string}>}>
     */
    public static function validCases(): iterable
    {
        yield 'no front matter' => ["# Guide\n", []];
        yield 'plain YAML with a bracket' => ["---\ntitle: see [docs\n---\n", []];
        yield 'plain YAML sequence item' => ["---\ntags:\n- see [docs\n---\n", []];
        yield 'valid YAML' => ["---\n# comment\ntitle: Guide\n\"quoted\": 'It''s'\n'single': x\ntags:\n  - a\n? complex\n<<: *base\nlist: [a,\n  \"b\"]\ntext: |\n  It's [open\n---\n", []];
        yield 'not a key' => ["---\ntitle: Guide\ntitle Guide\nnext Guide\n---\n", [['title Guide', 'Front matter line is not a "key: value" line.']]];
        yield 'key without a space' => ["---\ntitle:Guide\n---\n", [['title:Guide', 'Front matter line is not a "key: value" line.']]];
        yield 'block sequence at the key column' => ["---\ntags:\n- a\n- name: b\n  url: c\n-\ntitle: T\n---\n", []];
        yield 'sequence item after a scalar value' => ["---\ntitle: T\n- a\n---\n", [['- a', 'Front matter line is not a "key: value" line.']]];
        yield 'root list' => ["---\n- a\n---\n", [['- a', 'Front matter line is not a "key: value" line.']]];
        yield 'tab' => ["---\n\ttitle: Guide\n---\n", [["\ttitle: Guide", 'Front matter line is indented with a tab, which YAML does not accept.']]];
        yield 'unclosed bracket' => ["---\ntags: [a,\n  b\n---\n", [['tags: [a,', 'Front matter value opens a string or a bracket that is never closed.']]];
        yield 'unclosed string' => ["---\ntitle: \"Guide\n---\n", [['title: "Guide', 'Front matter value opens a string or a bracket that is never closed.']]];
        yield 'valid TOML' => ["+++\n# comment\ntitle = \"Guide\"\n  indented = 1\nsite.name = 'x'\n\"quoted key\" = 2\ntext = \"\"\"\nline [\n\"\"\"\nlist = [\n  1, # one\n]\n[params]\ndate = 1\n[[menu.main]]\nweight = 2\n+++\n", []];
        yield 'invalid TOML' => ["+++\ntitle: Guide\n+++\n", [['title: Guide', 'Front matter line is not a "key = value" line or a table header.']]];
        yield 'CRLF' => ["---\r\ntitle: Guide\r\nbad line\r\n---\r\n", [['bad line', 'Front matter line is not a "key: value" line.']]];
    }

    public function testSourceReadsTopLevelKeyNames(): void
    {
        $model = Markdown::github()->fromString("+++\n'single' = 1\n\"dou\\\"ble\" = 2\nbare.dotted = 3\n[table]\nnested = 4\n+++\n")->model();
        self::assertInstanceOf(ParsedDocumentModel::class, $model);
        $source = FrontMatterSource::of($model);
        self::assertNotNull($source);

        $names = array_map(static fn(FrontMatterKey $key): string => $key->name, $source->keys());

        self::assertSame(['single', 'dou"ble', 'bare', 'table'], $names);
        self::assertSame($source->keys(), $source->keys());
        self::assertNull($source->invalidLine());
        self::assertNull($source->contentLine(99));
    }

    public function testFrontMatterValidReportsDecoderErrors(): void
    {
        $markdown = "---\ntitle: Guide\ndate: [\n---\n";
        $throws = static fn(\Exception $exception): FrontMatterValidOptions => new FrontMatterValidOptions(new CallbackFrontMatterDecoder(static fn(): never => throw $exception));

        self::assertSame(
            [['date: [', 'Front matter does not decode: Malformed inline sequence.']],
            self::found($markdown, 'front-matter-valid', $throws(new ParsedLineException('Malformed inline sequence.', 2))),
        );
        self::assertSame(
            [['title: Guide', 'Front matter does not decode: Unexpected token at line 1, column 6.']],
            self::found($markdown, 'front-matter-valid', $throws(new \RuntimeException('Unexpected token at line 1, column 6'))),
        );
        self::assertSame(
            [['---', 'Front matter does not decode: Broken.']],
            self::found($markdown, 'front-matter-valid', $throws(new ParsedLineException('Broken', -1))),
        );
        self::assertSame(
            [['---', 'Front matter does not decode: Error on line 9.']],
            self::found($markdown, 'front-matter-valid', $throws(new \RuntimeException('Error on line 9.'))),
        );
        self::assertSame(
            [['---', 'Front matter does not decode.']],
            self::found($markdown, 'front-matter-valid', $throws(new \RuntimeException(' '))),
        );
    }

    public function testFrontMatterValidReadsTheDecodedValue(): void
    {
        $decoder = static fn(mixed $value): FrontMatterValidOptions => new FrontMatterValidOptions(new CallbackFrontMatterDecoder(static fn(): mixed => $value));
        $markdown = "---\nnot a key\n---\n";

        self::assertSame([['---', 'Front matter does not decode to a mapping of keys.']], self::found($markdown, 'front-matter-valid', $decoder('text')));
        self::assertSame([], self::found($markdown, 'front-matter-valid', $decoder(['title' => 'Guide'])));
        self::assertSame([], self::found($markdown, 'front-matter-valid', $decoder(null)));
    }

    public function testFrontMatterValidIsRecommendedAndAnError(): void
    {
        $registry = new RuleRegistry();

        self::assertContains('front-matter-valid', $registry->recommendedIds());
        self::assertSame('error', $registry->metadataFor('front-matter-valid')?->defaultSeverity->value);
    }

    public function testNoDuplicateKeysReportsLaterDefinitions(): void
    {
        self::assertSame(
            [['title', 'Front matter key "title" is already defined on line 2.'], ['"title"', 'Front matter key "title" is already defined on line 2.']],
            self::found("---\ntitle: a\ntags: [x]\ntitle: b\n\"title\": c\n---\n", 'front-matter-no-duplicate-keys'),
        );
        self::assertSame(
            [['params', 'Front matter key "params" is already defined on line 2.']],
            self::found("+++\nparams = 1\nsite.a = 1\nsite.b = 2\n[params]\n[[menu]]\n[[menu]]\n[site.c]\n+++\n", 'front-matter-no-duplicate-keys'),
        );
        self::assertSame([], self::found("# Guide\n", 'front-matter-no-duplicate-keys'));
    }

    #[DataProvider('repeatedKeyFixes')]
    public function testNoDuplicateKeysFixRemovesAnIdenticalRepeat(string $source, string $expected): void
    {
        $config = LintConfig::none()->withRule('front-matter-no-duplicate-keys');

        self::assertSame($expected, Markdown::gfm()->fromString($source)->fix($config)->toMarkdown());
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function repeatedKeyFixes(): iterable
    {
        yield 'same value' => ["---\ntitle: Guide\ntitle: Guide\n---\n", "---\ntitle: Guide\n---\n"];
        yield 'comment and other key between' => ["---\ntitle: Guide # a\nlayout: page\ntitle: Guide\n---\n", "---\ntitle: Guide # a\nlayout: page\n---\n"];
        yield 'three times' => ["---\na: 1\na: 1\na: 1\n---\n", "---\na: 1\n---\n"];
        yield 'toml' => ["+++\ntitle = \"Guide\"\ntitle = \"Guide\"\n+++\n", "+++\ntitle = \"Guide\"\n+++\n"];
        yield 'crlf' => ["---\r\na: 1\r\na: 1\r\n---\r\n", "---\r\na: 1\r\n---\r\n"];
        yield 'different values' => ["---\ntitle: Guide\ntitle: Usage\n---\n", "---\ntitle: Guide\ntitle: Usage\n---\n"];
        yield 'different quoting' => ["---\ntitle: Guide\ntitle: 'Guide'\n---\n", "---\ntitle: Guide\ntitle: 'Guide'\n---\n"];
        yield 'nested values' => ["---\ntags:\n  - a\ntags:\n  - a\n---\n", "---\ntags:\n  - a\ntags:\n  - a\n---\n"];
        yield 'block scalar' => ["---\ntext: |\n  a\ntext: |\n  a\n---\n", "---\ntext: |\n  a\ntext: |\n  a\n---\n"];
        yield 'continued plain scalar' => ["---\na: 1\na: 1\n  b\n---\n", "---\na: 1\na: 1\n  b\n---\n"];
        yield 'toml table headers' => ["+++\n[a]\nx = 1\n[a]\ny = 2\n+++\n", "+++\n[a]\nx = 1\n[a]\ny = 2\n+++\n"];
    }

    public function testRequiredKeys(): void
    {
        $options = new FrontMatterRequiredKeysOptions(['title', 'description', 'title']);

        self::assertSame(
            [['---', 'Front matter is missing the required key "description".']],
            self::found("---\ntitle: Guide\n---\n", 'front-matter-required-keys', $options),
        );
        self::assertSame([], self::found("# Guide\n", 'front-matter-required-keys', $options));
        self::assertSame(
            [['', 'Document has no front matter, which must define "title", "description".']],
            self::found("# Guide\n", 'front-matter-required-keys', new FrontMatterRequiredKeysOptions(['title', 'description'], true)),
        );
        self::assertSame([], self::found("# Guide\n", 'front-matter-required-keys', new FrontMatterRequiredKeysOptions([], true)));
        self::assertSame(
            ['keys' => [], 'require-front-matter' => false],
            self::defaults('front-matter-required-keys'),
        );
    }

    public function testAllowedKeys(): void
    {
        $markdown = "---\ntitle: a\ntitel: b\nlayout: c\n---\n";

        self::assertSame([], self::found($markdown, 'front-matter-allowed-keys'));
        self::assertSame(
            [
                ['titel', 'Front matter key "titel" is not allowed (did you mean "title"?).'],
                ['layout', 'Front matter key "layout" is not allowed.'],
            ],
            self::found($markdown, 'front-matter-allowed-keys', new FrontMatterAllowedKeysOptions(['title', 'description'])),
        );
    }

    public function testKeyStyle(): void
    {
        $markdown = "---\ntitle: a\npublish_date: b\npublish-date: c\npublishDate: d\nPublish: e\n---\n";

        self::assertSame(
            [
                ['publish-date', 'Front matter key "publish-date" is not in snake_case.'],
                ['publishDate', 'Front matter key "publishDate" is not in snake_case.'],
                ['Publish', 'Front matter key "Publish" is not in snake_case.'],
            ],
            self::found($markdown, 'front-matter-key-style'),
        );
        self::assertSame(
            ['publish_date', 'publishDate', 'Publish'],
            array_column(self::found($markdown, 'front-matter-key-style', new FrontMatterKeyStyleOptions('kebab')), 0),
        );
        self::assertSame(
            ['publish_date', 'publish-date', 'Publish'],
            array_column(self::found($markdown, 'front-matter-key-style', new FrontMatterKeyStyleOptions('camel')), 0),
        );
    }

    public function testKeyStyleRejectsAnUnknownStyle(): void
    {
        $this->expectException(InvalidMarkdownArgumentException::class);
        $this->expectExceptionMessage('Front matter key style must be snake, kebab or camel, "pascal" given.');

        new FrontMatterKeyStyleOptions('pascal');
    }

    /**
     * @param list<array{string, string}> $expected
     */
    #[DataProvider('titleCases')]
    public function testTitleMatchesH1(string $markdown, array $expected, ?FrontMatterTitleMatchesH1Options $options = null): void
    {
        self::assertSame($expected, self::found($markdown, 'front-matter-title-matches-h1', $options));
    }

    /**
     * @return iterable<string, array{0: string, 1: list<array{string, string}>, 2?: FrontMatterTitleMatchesH1Options}>
     */
    public static function titleCases(): iterable
    {
        $mismatch = static fn(string $heading, string $title): array => [['# ' . $heading, \sprintf('Level 1 heading "%s" does not match the front matter title "%s".', $heading, $title)]];

        yield 'same' => ["---\ntitle: Guide # comment\n---\n\n# Guide\n", []];
        yield 'different' => ["---\ntitle: Install\n---\n\n## Usage\n\n#\n\n# Installation\n\n# Install\n", $mismatch('Installation', 'Install')];
        yield 'case' => ["---\ntitle: guide\n---\n\n# Guide\n", $mismatch('Guide', 'guide')];
        yield 'escaped YAML character' => ["---\ntitle: \"Caf\\u00e9\"\n---\n\n# Café\n", []];
        yield 'escaped YAML byte' => ["---\ntitle: \"Caf\\xE9\"\n---\n\n# Café\n", []];
        yield 'escaped TOML character' => ["+++\ntitle = \"\\U0001F332\"\n+++\n\n# \u{1F332}\n", []];
        yield 'out of range' => ["---\ntitle: \"\\U00110000\"\n---\n\n# \\U00110000\n", []];
        yield 'surrogate' => ["---\ntitle: \"\\uD800\"\n---\n\n# \\uD800\n", []];
        yield 'escaped key' => ["---\n\"titl\\u0065\": Install\n---\n\n# Guide\n", $mismatch('Guide', 'Install')];
        yield 'escaped backslash' => ["---\ntitle: \"Caf\\\\u00e9\"\n---\n\n# Caf\\u00e9\n", []];
        yield 'double quoted' => ["---\ntitle: \"A \\\"B\\\"\"\n---\n\n# A \"B\"\n", []];
        yield 'single quoted' => ["---\ntitle: 'It''s'\n---\n\n# It's\n", []];
        yield 'TOML literal' => ["+++\ntitle = 'A\\B'\n+++\n\n# A\\B\n", []];
        yield 'block scalar' => ["---\ntitle: >\n  Guide\n---\n\n# Other\n", []];
        yield 'null' => ["---\ntitle: ~\n---\n\n# Other\n", []];
        yield 'quoted null' => ["---\ntitle: \"null\"\n---\n\n# Other\n", $mismatch('Other', 'null')];
        yield 'empty' => ["---\ntitle:\n---\n\n# Other\n", []];
        yield 'unclosed quote' => ["---\ntitle: \"Guide\n---\n\n# Other\n", []];
        yield 'no title' => ["---\nname: Guide\n---\n\n# Other\n", []];
        yield 'no front matter' => ["# Other\n", []];
        yield 'other key' => ["---\nname: Guide\n---\n\n# Other\n", $mismatch('Other', 'Guide'), new FrontMatterTitleMatchesH1Options('name')];
        yield 'decoded' => ["---\ntitle: Guide\n---\n\n# Decoded\n", [], new FrontMatterTitleMatchesH1Options(frontMatterDecoder: new CallbackFrontMatterDecoder(static fn(): array => ['title' => 'Decoded']))];
        yield 'decoded non-string' => ["---\ntitle: Guide\n---\n\n# Other\n", [], new FrontMatterTitleMatchesH1Options(frontMatterDecoder: new CallbackFrontMatterDecoder(static fn(): array => ['title' => 3]))];
        yield 'decoder fails' => ["---\ntitle: Guide\n---\n\n# Other\n", $mismatch('Other', 'Guide'), new FrontMatterTitleMatchesH1Options(frontMatterDecoder: new CallbackFrontMatterDecoder(static fn(): never => throw new \RuntimeException('no')))];
        yield 'decoded scalar' => ["---\ntitle: Guide\n---\n\n# Other\n", $mismatch('Other', 'Guide'), new FrontMatterTitleMatchesH1Options(frontMatterDecoder: new CallbackFrontMatterDecoder(static fn(): string => 'text'))];
    }

    public function testTitleMatchesH1RejectsAnInvalidKey(): void
    {
        $this->expectException(InvalidMarkdownArgumentException::class);

        new FrontMatterTitleMatchesH1Options('a key');
    }

    public function testOptionsFromConfiguration(): void
    {
        $registry = new RuleRegistry();

        $options = $registry->createOptions('front-matter-allowed-keys', ['keys' => ['title']]);
        self::assertInstanceOf(FrontMatterAllowedKeysOptions::class, $options);
        self::assertSame(['title'], $options->keys);
        self::assertSame(['front-matter-decoder' => null], self::defaults('front-matter-valid'));
        self::assertSame(['keys' => null], self::defaults('front-matter-allowed-keys'));
        self::assertSame(['style' => 'snake'], self::defaults('front-matter-key-style'));
        self::assertSame(['key' => 'title', 'front-matter-decoder' => null], self::defaults('front-matter-title-matches-h1'));

        $this->expectException(InvalidMarkdownArgumentException::class);
        $registry->createOptions('front-matter-required-keys', ['keys' => [1]]);
    }

    /**
     * @return array<string, mixed>
     */
    private static function defaults(string $id): array
    {
        $defaults = [];

        foreach (new RuleRegistry()->metadataFor($id)->options ?? [] as $option) {
            $defaults[$option->name] = $option->default;
        }

        return $defaults;
    }

    /**
     * @return list<array{string, string}> text of the range and message of each problem
     */
    private static function found(string $markdown, string $rule, ?LintRuleOptions $options = null): array
    {
        $problems = Markdown::github()->fromString($markdown)->lint(LintConfig::none()->withRule($rule, options: $options))->problems;

        return array_values(array_map(
            static fn(LintProblem $problem): array => [substr($markdown, $problem->range->startOffset, $problem->range->endOffset - $problem->range->startOffset), $problem->message],
            array_filter($problems, static fn(LintProblem $problem): bool => $rule === $problem->ruleId),
        ));
    }
}

final class ParsedLineException extends \RuntimeException
{
    public function __construct(string $message, private readonly int $parsedLine)
    {
        parent::__construct($message);
    }

    public function getParsedLine(): int
    {
        return $this->parsedLine;
    }
}
