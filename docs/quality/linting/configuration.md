# Configuration

A `LintConfig` says which rules run, at which severity, and with which
options. It is immutable: every change returns a new config.

## Start from a preset

| Preset | Rules |
| --- | --- |
| `LintConfig::none()` | No rule |
| `LintConfig::recommended()` | The rules that suit most documents |
| `LintConfig::all()` | Every built-in rule |

`recommended()` leaves out rules that fit only some documents:
`require-title` reports README files that open with badges, and
`no-duplicate-headings` reports changelogs. Enable them where they apply.

## Change rules

```php
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Lint\LintSeverity;
use Alto\Markdown\Lint\Options\RequireCodeBlockLanguageOptions;

$config = LintConfig::recommended()
    ->withRule('require-title')
    ->withRule('require-code-block-language', options: new RequireCodeBlockLanguageOptions('text'))
    ->withSeverity('final-newline', LintSeverity::Error)
    ->withoutRule('single-h1');
```

- `withRule()` enables a rule, with an optional severity and options.
- `withSeverity()` sets the severity of a rule.
- `withoutRule()` disables a rule and drops its severity and options.

### Precedence

1. The preset gives the starting rule set.
2. Changes apply in call order. For one rule, the last change wins.
3. A severity or options set on a disabled rule are kept, and apply once the
   rule is enabled.
4. An enabled rule runs with its configured severity and options, else with
   its defaults.

### Unknown rules

A misspelled rule id fails as soon as the config is built, and the exception
suggests the closest id:

```php
use Alto\Markdown\Lint\LintConfig;

LintConfig::none()->withRule('no-bare-url');
```

```text
UnknownLintRuleException: Unknown lint rule "no-bare-url". Did you mean "no-bare-urls"?
```

Extension rule ids (`extension:rule`) are checked against the document
profile before the lint runs.

## Read a config file

A configuration file holds plain values. `select()` applies its lists of rules
in one call:

```php
use Alto\Markdown\Lint\LintConfig;

$config = LintConfig::recommended()->select(
    enable: ['require-title', 'no-bare-urls'],
    disable: ['single-h1'],
);
```

A rule listed in both throws `LintConfigConflictException`.

`createOptions()` turns plain option values into the typed options of a rule,
keyed by option name, and rejects unknown names and wrong types:

```php
use Alto\Markdown\Lint\RuleRegistry;

$options = new RuleRegistry()->createOptions('require-code-block-language', [
    'default-language' => 'text',
]);
```

## List the rules

`RuleRegistry` describes every built-in rule. Each `LintRuleMetadata` carries
the id, category, summary, description, default severity, whether the rule
is in `recommended()` and has a fix, its options, and examples:

```php
use Alto\Markdown\Lint\RuleRegistry;

$rule = new RuleRegistry()->metadataFor('require-code-block-language');

echo $rule->category->value.': '.$rule->summary."\n";

foreach ($rule->options ?? [] as $option) {
    echo $option->name.' '.$option->type."\n";
}
```

```text
code: Require a language on fenced code blocks.
default-language ?string
```

The [rule reference](../rules.md) is generated from this registry.
