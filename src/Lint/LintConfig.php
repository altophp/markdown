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

namespace Alto\Markdown\Lint;

use Alto\Markdown\Exception\InvalidMarkdownArgumentException;
use Alto\Markdown\Exception\LintConfigConflictException;
use Alto\Markdown\Exception\UnknownLintRuleException;

/**
 * Immutable selection of lint rules with their severities and options.
 *
 * Build it from a preset, then apply changes; each method returns a new
 * config:
 *
 *     LintConfig::recommended()
 *         ->withRule('no-trailing-spaces', LintSeverity::Warning)
 *         ->withoutRule('single-h1')
 *         ->withOptions('require-code-block-language', new RequireCodeBlockLanguageOptions('text'));
 *
 * Precedence, the only one:
 *
 * 1. The preset gives the starting rule set: none(), recommended() or all().
 * 2. Changes apply in call order. For one rule, the last change wins:
 *    withRule() after withoutRule() enables it, withoutRule() after
 *    withRule() disables it and drops its severity and options.
 * 3. A severity or options object set on a rule that is not enabled is kept
 *    and applies once the rule is enabled.
 * 4. An enabled rule runs with its configured severity, else the rule's
 *    default severity, and with its configured options, else the defaults of
 *    its options class.
 *
 * select() applies one configuration source at once (a config file, a set of
 * command line flags) and rejects a rule that the source both enables and
 * disables.
 *
 * Built-in rule ids are checked when the config is built and fail with
 * UnknownLintRuleException, which suggests the closest id. Extension rule ids
 * ("extension:rule") are checked against the document profile at lint time.
 * The constructor checks nothing; rule ids passed to it fail at lint time.
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final readonly class LintConfig
{
    /**
     * @param list<string>                   $enabledRules
     * @param array<string, LintSeverity>    $severityByRule
     * @param array<string, LintRuleOptions> $optionsByRule
     */
    public function __construct(
        public array $enabledRules = [],
        public array $severityByRule = [],
        public array $optionsByRule = [],
    ) {}

    /**
     * No rule enabled.
     */
    public static function none(): self
    {
        return new self();
    }

    /**
     * The built-in rules flagged as recommended.
     */
    public static function recommended(): self
    {
        return new self(new RuleRegistry()->recommendedIds());
    }

    /**
     * Every built-in rule.
     */
    public static function all(): self
    {
        return new self(new RuleRegistry()->ids());
    }

    /**
     * Enable a rule, optionally setting its severity and options. Arguments
     * left null keep the values already configured for the rule.
     *
     * @throws UnknownLintRuleException          for an unknown built-in rule id
     * @throws InvalidMarkdownArgumentException when the options do not fit the rule
     */
    public function withRule(string $ruleId, ?LintSeverity $severity = null, ?LintRuleOptions $options = null): self
    {
        self::assertRule($ruleId, $options);

        $enabled = \in_array($ruleId, $this->enabledRules, true)
            ? $this->enabledRules
            : [...$this->enabledRules, $ruleId];
        $severities = null === $severity
            ? $this->severityByRule
            : [...$this->severityByRule, $ruleId => $severity];
        $optionsByRule = null === $options
            ? $this->optionsByRule
            : [...$this->optionsByRule, $ruleId => $options];

        if ($enabled === $this->enabledRules && $severities === $this->severityByRule && $optionsByRule === $this->optionsByRule) {
            return $this;
        }

        return new self($enabled, $severities, $optionsByRule);
    }

    /**
     * Disable a rule and drop its severity and options.
     *
     * @throws UnknownLintRuleException for an unknown built-in rule id
     */
    public function withoutRule(string $ruleId): self
    {
        self::assertRule($ruleId);

        $rules = array_values(array_filter(
            $this->enabledRules,
            static fn(string $enabled): bool => $enabled !== $ruleId,
        ));
        $severities = $this->severityByRule;
        unset($severities[$ruleId]);
        $options = $this->optionsByRule;
        unset($options[$ruleId]);

        return new self($rules, $severities, $options);
    }

    /**
     * Enable then disable rules from one configuration source.
     *
     * @param list<string> $enable
     * @param list<string> $disable
     *
     * @throws LintConfigConflictException when a rule is in both lists
     * @throws UnknownLintRuleException    for an unknown built-in rule id
     */
    public function select(array $enable = [], array $disable = []): self
    {
        $conflicts = array_values(array_intersect($enable, $disable));

        if ([] !== $conflicts) {
            throw new LintConfigConflictException($conflicts[0]);
        }

        $config = $this;

        foreach ($enable as $ruleId) {
            $config = $config->withRule($ruleId);
        }

        foreach ($disable as $ruleId) {
            $config = $config->withoutRule($ruleId);
        }

        return $config;
    }

    /**
     * Set the severity of a rule without enabling it.
     *
     * @throws UnknownLintRuleException for an unknown built-in rule id
     */
    public function withSeverity(string $ruleId, LintSeverity $severity): self
    {
        self::assertRule($ruleId);

        return new self(
            $this->enabledRules,
            [...$this->severityByRule, $ruleId => $severity],
            $this->optionsByRule,
        );
    }

    /**
     * Set the options of a rule without enabling it.
     *
     * @throws UnknownLintRuleException          for an unknown built-in rule id
     * @throws InvalidMarkdownArgumentException when the options do not fit the rule
     */
    public function withOptions(string $ruleId, LintRuleOptions $options): self
    {
        if (($this->optionsByRule[$ruleId] ?? null) === $options) {
            return $this;
        }

        self::assertRule($ruleId, $options);

        return new self(
            $this->enabledRules,
            $this->severityByRule,
            [...$this->optionsByRule, $ruleId => $options],
        );
    }

    public function isEnabled(string $ruleId): bool
    {
        return \in_array($ruleId, $this->enabledRules, true);
    }

    public function optionsFor(string $ruleId): ?LintRuleOptions
    {
        return $this->optionsByRule[$ruleId] ?? null;
    }

    /**
     * The configured severity, else the rule's default severity. Extension
     * rules without a configured severity resolve to their own default at
     * lint time; this method answers Error for them.
     */
    public function severityFor(string $ruleId): LintSeverity
    {
        return $this->severityByRule[$ruleId]
            ?? new RuleRegistry()->metadataFor($ruleId)->defaultSeverity
            ?? LintSeverity::Error;
    }

    /**
     * Enabled rules with their effective severity, in enabling order.
     *
     * @return array<string, LintSeverity>
     */
    public function enabledSeverities(): array
    {
        $severities = [];

        foreach ($this->enabledRules as $ruleId) {
            $severities[$ruleId] = $this->severityFor($ruleId);
        }

        return $severities;
    }

    private static function assertRule(string $ruleId, ?LintRuleOptions $options = null): void
    {
        // Extension rules are namespaced ("extension:rule") and only known to
        // the profile: the linter checks them before traversal.
        if (str_contains($ruleId, ':')) {
            return;
        }

        new RuleRegistry()->assertOptions($ruleId, $options);
    }
}
