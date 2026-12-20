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

use Alto\Markdown\Exception\InvalidMarkdownArgumentException;
use Alto\Markdown\Exception\UnknownLintRuleException;
use Alto\Markdown\Lint\Link\FilesystemLinkTargetResolver;
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Lint\Linter;
use Alto\Markdown\Lint\LintRuleCategory;
use Alto\Markdown\Lint\LintRuleMetadata;
use Alto\Markdown\Lint\LintRuleOptions;
use Alto\Markdown\Lint\LintSeverity;
use Alto\Markdown\Lint\Options\RequireCodeBlockLanguageOptions;
use Alto\Markdown\Lint\RuleRegistry;
use Alto\Markdown\Markdown;
use Alto\Markdown\Parser\Instrumentation;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RuleRegistryTest extends TestCase
{
    private const array EXPECTED_IDS = [
        'single-h1',
        'no-skipped-heading-levels',
        'require-title',
        'no-duplicate-headings',
        'require-image-alt',
        'no-empty-links',
        'no-bare-urls',
        'no-undefined-references',
        'no-dead-reference-definitions',
        'no-duplicate-reference-definitions',
        'require-code-block-language',
        'code-fence-info-spacing',
        'prefer-fenced-code-blocks',
        'require-closed-code-fence',
        'consistent-table-columns',
        'no-trailing-spaces',
        'final-newline',
        'no-dead-anchor',
        'no-dead-relative-links',
        'no-missing-images',
        'no-dead-cross-file-anchors',
        'list-marker-style',
        'ordered-list-numbering',
        'list-indent',
        'max-line-length',
        'paragraph-layout',
        'no-multiple-blank-lines',
        'blank-lines-around',
        'max-heading-depth',
        'max-heading-length',
        'heading-punctuation',
        'no-emphasis-as-heading',
        'no-inline-html',
        'front-matter-valid',
        'front-matter-no-duplicate-keys',
        'front-matter-required-keys',
        'front-matter-allowed-keys',
        'front-matter-key-style',
        'front-matter-title-matches-h1',
    ];

    private const array RECOMMENDED_IDS = [
        'single-h1',
        'no-skipped-heading-levels',
        'require-image-alt',
        'no-empty-links',
        'no-dead-reference-definitions',
        'no-duplicate-reference-definitions',
        'require-closed-code-fence',
        'consistent-table-columns',
        'no-trailing-spaces',
        'final-newline',
        'no-dead-anchor',
        'no-dead-relative-links',
        'no-missing-images',
        'no-dead-cross-file-anchors',
        'list-marker-style',
        'paragraph-layout',
        'no-multiple-blank-lines',
        'blank-lines-around',
        'front-matter-valid',
    ];

    /**
     * Errors break the rendered output or navigation; the rest is style.
     */
    private const array ERROR_IDS = [
        'front-matter-valid',
        'require-image-alt',
        'no-empty-links',
        'no-undefined-references',
        'require-closed-code-fence',
        'consistent-table-columns',
        'no-dead-anchor',
        'no-dead-relative-links',
        'no-missing-images',
        'no-dead-cross-file-anchors',
    ];

    private const array FIXABLE_IDS = [
        'no-bare-urls',
        'no-dead-reference-definitions',
        'no-duplicate-reference-definitions',
        'require-code-block-language',
        'code-fence-info-spacing',
        'prefer-fenced-code-blocks',
        'require-closed-code-fence',
        'consistent-table-columns',
        'no-trailing-spaces',
        'final-newline',
        'list-marker-style',
        'ordered-list-numbering',
        'paragraph-layout',
        'no-multiple-blank-lines',
        'blank-lines-around',
        'heading-punctuation',
        'front-matter-no-duplicate-keys',
    ];

    public function testCatalogContainsMetadataForEveryBuiltInRule(): void
    {
        $registry = new RuleRegistry();
        $metadata = $registry->metadata();

        self::assertSame(self::EXPECTED_IDS, $registry->ids());
        self::assertSame(self::EXPECTED_IDS, array_column($metadata, 'id'));
        self::assertCount(\count(self::EXPECTED_IDS), array_unique(array_column($metadata, 'id')));

        foreach ($metadata as $rule) {
            self::assertNotSame('', $rule->summary);
            self::assertInstanceOf(LintRuleCategory::class, $rule->category);
            self::assertSame(
                \in_array($rule->id, self::ERROR_IDS, true) ? LintSeverity::Error : LintSeverity::Warning,
                $rule->defaultSeverity,
                $rule->id,
            );
            self::assertSame($rule->id, $registry->create($rule->id)?->id());
            self::assertEquals($rule, $registry->metadataFor($rule->id));
        }

        self::assertNull($registry->metadataFor('not-a-rule'));
    }

    public function testCatalogPublishesRuleCategoriesAndTypedOptionSchema(): void
    {
        $registry = new RuleRegistry();
        $language = $registry->metadataFor('require-code-block-language');

        self::assertNotNull($language);
        self::assertSame(LintRuleCategory::Code, $language->category);
        self::assertSame(RequireCodeBlockLanguageOptions::class, $language->optionsClass);
        self::assertNull($registry->metadataFor('final-newline')?->optionsClass);
    }

    public function testEveryRuleOptionHasADescription(): void
    {
        $missing = [];

        foreach (new RuleRegistry()->metadata() as $metadata) {
            foreach ($metadata->options as $option) {
                if ('' === $option->description) {
                    $missing[] = $metadata->id . ' ' . $option->name;
                }
            }
        }

        self::assertSame([], $missing);
    }

    public function testCreateReturnsNullForAnUnknownRule(): void
    {
        self::assertNull(new RuleRegistry()->create('not-a-rule'));
    }

    public function testRecommendedSelectionComesFromCatalogMetadata(): void
    {
        $registry = new RuleRegistry();

        self::assertSame(self::RECOMMENDED_IDS, $registry->recommendedIds());
        self::assertSame(self::RECOMMENDED_IDS, LintConfig::recommended()->enabledRules);
    }

    public function testCatalogDeclaresRulesThatCanEmitFixes(): void
    {
        $fixable = array_map(
            static fn($metadata): string => $metadata->id,
            array_filter(
                new RuleRegistry()->metadata(),
                static fn($metadata): bool => $metadata->fixable,
            ),
        );

        self::assertSame(self::FIXABLE_IDS, array_values($fixable));
    }

    public function testResolutionPreservesConfiguredOrderAndCreatesFreshInstances(): void
    {
        $registry = new RuleRegistry();
        $config = new LintConfig(['final-newline', 'require-title']);
        $first = $registry->resolve($config);
        $second = $registry->resolve($config);

        self::assertSame(['final-newline', 'require-title'], array_map(
            static fn($rule): string => $rule->id(),
            $first,
        ));
        self::assertCount(2, $first);
        self::assertNotSame($first[0], $second[0]);
        self::assertNotSame($first[1], $second[1]);
    }

    public function testResolutionRejectsDuplicateEnabledRulesBeforeTraversal(): void
    {
        $linter = new \Alto\Markdown\Lint\Linter(new LintConfig(['require-title', 'require-title']));

        Instrumentation::reset();

        try {
            $linter->lint(Markdown::github()->fromString("Body\n"));
            self::fail('Expected duplicate rule selection to fail.');
        } catch (InvalidMarkdownArgumentException $error) {
            self::assertSame('Duplicate lint rule "require-title".', $error->getMessage());
            self::assertSame(0, Instrumentation::$traversals);
        }
    }

    public function testResolutionRejectsUnknownEnabledRuleBeforeTraversal(): void
    {
        $linter = new \Alto\Markdown\Lint\Linter(new LintConfig(['not-a-rule']));

        Instrumentation::reset();

        try {
            $linter->lint(Markdown::github()->fromString("Body\n"));
            self::fail('Expected unknown rule selection to fail.');
        } catch (InvalidMarkdownArgumentException $error) {
            self::assertSame('Unknown lint rule "not-a-rule".', $error->getMessage());
            self::assertSame(0, Instrumentation::$traversals);
        }
    }

    public function testResolutionRejectsUnknownSeverityOnlyRuleBeforeTraversal(): void
    {
        $config = new LintConfig(
            enabledRules: ['require-title'],
            severityByRule: ['not-a-rule' => LintSeverity::Warning],
        );
        $linter = new \Alto\Markdown\Lint\Linter($config);

        Instrumentation::reset();

        try {
            $linter->lint(Markdown::github()->fromString("Body\n"));
            self::fail('Expected unknown severity override to fail.');
        } catch (InvalidMarkdownArgumentException $error) {
            self::assertSame('Unknown lint rule "not-a-rule" in severity overrides.', $error->getMessage());
            self::assertSame(0, Instrumentation::$traversals);
        }
    }

    public function testResolutionRejectsUnknownOptionOnlyRuleBeforeTraversal(): void
    {
        $config = new LintConfig(
            enabledRules: ['require-title'],
            optionsByRule: ['not-a-rule' => new UnsupportedRuleOptions()],
        );
        $linter = new \Alto\Markdown\Lint\Linter($config);

        Instrumentation::reset();

        try {
            $linter->lint(Markdown::github()->fromString("Body\n"));
            self::fail('Expected unknown option override to fail.');
        } catch (InvalidMarkdownArgumentException $error) {
            self::assertSame('Unknown lint rule "not-a-rule" in option overrides.', $error->getMessage());
            self::assertSame(0, Instrumentation::$traversals);
        }
    }

    public function testResolutionRejectsOptionsForRuleWithoutSchemaBeforeTraversal(): void
    {
        $config = new LintConfig(
            enabledRules: ['final-newline'],
            optionsByRule: ['final-newline' => new UnsupportedRuleOptions()],
        );
        $linter = new \Alto\Markdown\Lint\Linter($config);

        Instrumentation::reset();

        try {
            $linter->lint(Markdown::github()->fromString("Body\n"));
            self::fail('Expected unsupported options to fail.');
        } catch (InvalidMarkdownArgumentException $error) {
            self::assertSame('Lint rule "final-newline" does not accept options.', $error->getMessage());
            self::assertSame(0, Instrumentation::$traversals);
        }
    }

    public function testResolutionRejectsWrongTypedOptionsBeforeTraversal(): void
    {
        $config = new LintConfig(
            enabledRules: ['require-code-block-language'],
            optionsByRule: ['require-code-block-language' => new UnsupportedRuleOptions()],
        );
        $linter = new \Alto\Markdown\Lint\Linter($config);

        Instrumentation::reset();

        try {
            $linter->lint(Markdown::github()->fromString("```\ncode\n```\n"));
            self::fail('Expected mismatched options to fail.');
        } catch (InvalidMarkdownArgumentException $error) {
            self::assertStringContainsString('expects options of type ' . RequireCodeBlockLanguageOptions::class, $error->getMessage());
            self::assertSame(0, Instrumentation::$traversals);
        }
    }

    public function testEveryRuleDocumentsItselfWithAnExampleThatTheRuleChecks(): void
    {
        $registry = new RuleRegistry();
        // The examples of the rules that check other files link to these
        $root = sys_get_temp_dir() . '/alto-markdown-examples-' . bin2hex(random_bytes(6));
        @mkdir($root . '/docs', 0o777, true);
        @mkdir($root . '/assets', 0o777, true);
        file_put_contents($root . '/docs/guide.md', "# Guide\n\n## Install\n");
        file_put_contents($root . '/assets/logo.png', 'png');
        $context = new FilesystemLinkTargetResolver($root)->context($root . '/README.md');

        foreach ($registry->metadata() as $rule) {
            self::assertNotSame('', $rule->description, $rule->id);
            self::assertNotSame($rule->summary, $rule->description, $rule->id);
            self::assertNotNull($rule->example, $rule->id);

            $linter = new Linter(LintConfig::none()->withRule($rule->id, options: [] === $rule->example->options ? null : $registry->createOptions($rule->id, $rule->example->options)));
            $invalid = $linter->lint(Markdown::gfm()->fromString($rule->example->invalid), $rule->crossFile ? $context : null);
            $valid = $linter->lint(Markdown::gfm()->fromString($rule->example->valid), $rule->crossFile ? $context : null);

            self::assertGreaterThan(0, \count($invalid), $rule->id . ' must report its invalid example.');
            self::assertCount(0, $valid, $rule->id . ' must accept its valid example.');
        }

        unlink($root . '/docs/guide.md');
        unlink($root . '/assets/logo.png');
        rmdir($root . '/docs');
        rmdir($root . '/assets');
        rmdir($root);
    }

    public function testOptionSchemaIsReadFromTheOptionsClass(): void
    {
        $metadata = new RuleRegistry()->metadataFor('require-code-block-language');

        self::assertNotNull($metadata);
        self::assertCount(1, $metadata->options);
        $option = $metadata->options[0];
        self::assertSame('default-language', $option->name);
        self::assertSame('defaultLanguage', $option->parameter);
        self::assertSame('?string', $option->type);
        self::assertNull($option->default);
        self::assertNotSame('', $option->description);
        self::assertSame([], new RuleRegistry()->metadataFor('final-newline')?->options);
    }

    public function testDescriptionDefaultsToTheSummary(): void
    {
        $metadata = new LintRuleMetadata('x', 'Summary.', LintSeverity::Warning, false, false);

        self::assertSame('Summary.', $metadata->description);
        self::assertNull($metadata->example);
        self::assertSame([], $metadata->options);
    }

    public function testCreateOptionsFromConfigurationValues(): void
    {
        $registry = new RuleRegistry();

        $options = $registry->createOptions('require-code-block-language', ['default-language' => 'php']);
        self::assertEquals(new RequireCodeBlockLanguageOptions('php'), $options);

        $options = $registry->createOptions('require-code-block-language', ['default-language' => null]);
        self::assertEquals(new RequireCodeBlockLanguageOptions(null), $options);

        self::assertEquals(new RequireCodeBlockLanguageOptions(), $registry->createOptions('require-code-block-language', []));
    }

    /**
     * @param array<string, mixed> $values
     */
    #[DataProvider('provideInvalidOptionValues')]
    public function testCreateOptionsRejectsInvalidValues(string $ruleId, array $values, string $message): void
    {
        $this->expectException(InvalidMarkdownArgumentException::class);
        $this->expectExceptionMessage($message);

        new RuleRegistry()->createOptions($ruleId, $values);
    }

    /**
     * @return iterable<string, array{string, array<string, mixed>, string}>
     */
    public static function provideInvalidOptionValues(): iterable
    {
        yield 'unknown rule' => ['nope', [], 'Unknown lint rule "nope".'];
        yield 'rule without options' => ['final-newline', ['x' => 1], 'Lint rule "final-newline" does not accept options.'];
        yield 'unknown option' => ['require-code-block-language', ['language' => 'php'], 'Unknown option "language" for lint rule "require-code-block-language" (known options: default-language).'];
        yield 'wrong type' => ['require-code-block-language', ['default-language' => 3], 'Option "default-language" of lint rule "require-code-block-language" expects ?string, int given.'];
        yield 'rejected by the options class' => ['require-code-block-language', ['default-language' => 'two words'], 'Code block language must be a non-empty token'];
    }

    public function testAssertKnownSuggestsTheClosestId(): void
    {
        $registry = new RuleRegistry();
        $registry->assertKnown('single-h1');

        try {
            $registry->assertKnown('singel-h1');
            self::fail('Expected an unknown rule.');
        } catch (UnknownLintRuleException $error) {
            self::assertSame('single-h1', $error->suggestion);
        }

        try {
            $registry->assertKnown('completely-unrelated-identifier');
            self::fail('Expected an unknown rule.');
        } catch (UnknownLintRuleException $error) {
            self::assertNull($error->suggestion);
        }
    }

    public function testLintTimeErrorsSuggestExtensionAndBuiltInIds(): void
    {
        $linter = new \Alto\Markdown\Lint\Linter(new LintConfig(['no-dead-anchors']));

        $this->expectException(UnknownLintRuleException::class);
        $this->expectExceptionMessage('Unknown lint rule "no-dead-anchors". Did you mean "no-dead-anchor"?');

        $linter->lint(Markdown::gfm()->fromString("# A\n"));
    }
}

final readonly class UnsupportedRuleOptions implements LintRuleOptions {}
