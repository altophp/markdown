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
use Alto\Markdown\Exception\LintConfigConflictException;
use Alto\Markdown\Exception\UnknownLintRuleException;
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Lint\LintSeverity;
use Alto\Markdown\Lint\Options\RequireCodeBlockLanguageOptions;
use Alto\Markdown\Lint\RuleRegistry;
use Alto\Markdown\Markdown;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(LintConfig::class)]
#[CoversClass(UnknownLintRuleException::class)]
#[CoversClass(LintConfigConflictException::class)]
final class LintConfigTest extends TestCase
{
    public function testPresets(): void
    {
        $registry = new RuleRegistry();

        self::assertSame([], LintConfig::none()->enabledRules);
        self::assertSame($registry->recommendedIds(), LintConfig::recommended()->enabledRules);
        self::assertSame($registry->ids(), LintConfig::all()->enabledRules);
    }

    /**
     * The CLI bug: one rule set in a config file replaced the whole
     * recommended set. Enabling a rule adds it to the preset.
     */
    public function testEnablingARuleKeepsThePreset(): void
    {
        $config = LintConfig::recommended()->withRule('no-bare-urls', LintSeverity::Error);

        self::assertSame([...new RuleRegistry()->recommendedIds(), 'no-bare-urls'], $config->enabledRules);
        self::assertSame(LintSeverity::Error, $config->severityFor('no-bare-urls'));

        $report = Markdown::gfm()->fromString("# A\n\n# B https://example.com\n")->lint($config);

        self::assertSame(['single-h1', 'no-bare-urls'], array_map(
            static fn($problem): string => $problem->ruleId,
            $report->problems,
        ));
        self::assertSame(LintSeverity::Error, $report->problems[1]->severity);
    }

    public function testEnableSetsSeverityAndOptionsAndKeepsThemWhenOmitted(): void
    {
        $options = new RequireCodeBlockLanguageOptions('php');
        $config = LintConfig::none()
            ->withRule('require-code-block-language', LintSeverity::Warning, $options)
            ->withRule('require-code-block-language');

        self::assertSame(['require-code-block-language'], $config->enabledRules);
        self::assertSame(LintSeverity::Warning, $config->severityFor('require-code-block-language'));
        self::assertSame($options, $config->optionsFor('require-code-block-language'));
        self::assertTrue($config->isEnabled('require-code-block-language'));
    }

    public function testEnablingAnEnabledRuleWithoutChangesReturnsTheSameConfig(): void
    {
        $config = LintConfig::recommended();

        self::assertSame($config, $config->withRule('single-h1'));
        self::assertNotSame($config, $config->withRule('single-h1', LintSeverity::Warning));
    }

    public function testLastChangeWins(): void
    {
        $config = LintConfig::recommended()
            ->withRule('single-h1', LintSeverity::Error)
            ->withoutRule('single-h1');

        self::assertFalse($config->isEnabled('single-h1'));
        self::assertArrayNotHasKey('single-h1', $config->severityByRule);

        $config = $config->withRule('single-h1');

        self::assertTrue($config->isEnabled('single-h1'));
        self::assertSame(LintSeverity::Warning, $config->severityFor('single-h1'));
    }

    public function testSeverityAndOptionsOnADisabledRuleApplyOnceEnabled(): void
    {
        $options = new RequireCodeBlockLanguageOptions(null);
        $config = LintConfig::none()
            ->withSeverity('require-code-block-language', LintSeverity::Warning)
            ->withOptions('require-code-block-language', $options);

        self::assertFalse($config->isEnabled('require-code-block-language'));
        self::assertSame([], $config->enabledSeverities());

        $config = $config->withRule('require-code-block-language');

        self::assertSame(['require-code-block-language' => LintSeverity::Warning], $config->enabledSeverities());
        self::assertSame($options, $config->optionsFor('require-code-block-language'));
    }

    public function testSettingTheSameOptionsReturnsTheSameConfig(): void
    {
        $options = new RequireCodeBlockLanguageOptions();
        $config = LintConfig::none()->withOptions('require-code-block-language', $options);

        self::assertSame($config, $config->withOptions('require-code-block-language', $options));
    }

    public function testSeverityFallsBackToTheRuleDefault(): void
    {
        $config = LintConfig::recommended();

        self::assertSame(LintSeverity::Warning, $config->severityFor('single-h1'));
        self::assertSame(LintSeverity::Error, $config->severityFor('no-dead-anchor'));
        self::assertSame(LintSeverity::Error, $config->severityFor('example:custom'));
        self::assertSame(
            array_map(
                static fn(string $id): LintSeverity => new RuleRegistry()->metadataFor($id)->defaultSeverity ?? LintSeverity::Error,
                array_combine(new RuleRegistry()->recommendedIds(), new RuleRegistry()->recommendedIds()),
            ),
            $config->enabledSeverities(),
        );
    }

    public function testSelectEnablesThenDisables(): void
    {
        $config = LintConfig::recommended()->select(
            enable: ['final-newline', 'no-bare-urls'],
            disable: ['single-h1'],
        );

        self::assertTrue($config->isEnabled('final-newline'));
        self::assertTrue($config->isEnabled('no-bare-urls'));
        self::assertFalse($config->isEnabled('single-h1'));
    }

    public function testSelectRejectsARuleBothEnabledAndDisabled(): void
    {
        try {
            LintConfig::recommended()->select(enable: ['final-newline'], disable: ['single-h1', 'final-newline']);
            self::fail('Expected a conflict.');
        } catch (LintConfigConflictException $error) {
            self::assertSame('final-newline', $error->ruleId);
            self::assertSame('Lint rule "final-newline" cannot be both enabled and disabled.', $error->getMessage());
            self::assertInstanceOf(InvalidMarkdownArgumentException::class, $error);
        }
    }

    public function testUnknownBuiltInRuleFailsWithASuggestion(): void
    {
        try {
            LintConfig::recommended()->withRule('no-trailing-space');
            self::fail('Expected an unknown rule.');
        } catch (UnknownLintRuleException $error) {
            self::assertSame('no-trailing-space', $error->ruleId);
            self::assertSame('no-trailing-spaces', $error->suggestion);
            self::assertSame('Unknown lint rule "no-trailing-space". Did you mean "no-trailing-spaces"?', $error->getMessage());
        }
    }

    public function testEveryMutatorChecksBuiltInIds(): void
    {
        $attempts = [
            static fn(): LintConfig => LintConfig::none()->withoutRule('nope'),
            static fn(): LintConfig => LintConfig::none()->withSeverity('nope', LintSeverity::Warning),
            static fn(): LintConfig => LintConfig::none()->withOptions('nope', new RequireCodeBlockLanguageOptions()),
            static fn(): LintConfig => LintConfig::none()->select(enable: ['nope']),
            static fn(): LintConfig => LintConfig::none()->withoutRule('nope'),
        ];

        foreach ($attempts as $attempt) {
            try {
                $attempt();
                self::fail('Expected an unknown rule.');
            } catch (UnknownLintRuleException $error) {
                self::assertSame('Unknown lint rule "nope".', $error->getMessage());
            }
        }
    }

    public function testOptionsMustFitTheRule(): void
    {
        $this->expectException(InvalidMarkdownArgumentException::class);
        $this->expectExceptionMessage('Lint rule "final-newline" does not accept options.');

        LintConfig::none()->withRule('final-newline', options: new RequireCodeBlockLanguageOptions());
    }

    public function testExtensionRuleIdsAreCheckedAtLintTime(): void
    {
        $config = LintConfig::none()->withRule('example:missing', LintSeverity::Warning);

        self::assertTrue($config->isEnabled('example:missing'));

        $this->expectException(UnknownLintRuleException::class);
        $this->expectExceptionMessage('Unknown lint rule "example:missing".');

        Markdown::gfm()->fromString("# A\n")->lint($config);
    }
}
