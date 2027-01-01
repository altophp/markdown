# Configuration

A `LintConfig` says which rules run, at which severity, and with which
options:

```php
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Lint\LintSeverity;
use Alto\Markdown\Lint\Options\RequireCodeBlockLanguageOptions;

$config = LintConfig::none()
    ->withRule('no-bare-urls', LintSeverity::Error)
    ->withRule(
        'require-code-block-language',
        options: new RequireCodeBlockLanguageOptions(defaultLanguage: 'text'),
    );

foreach ($config->enabledSeverities() as $ruleId => $severity) {
    echo $ruleId.': '.$severity->value."\n";
}
```

```text
no-bare-urls: error
require-code-block-language: warning
```

A config is immutable: every method returns a new config, and the one you
call keeps its settings. All classes on this page live in `Alto\Markdown\Lint`,
and the options classes in `Alto\Markdown\Lint\Options`.

## Start from a preset

- `LintConfig::none()`: no rule.
- `LintConfig::recommended()`: the 19 rules that suit most documents.
- `LintConfig::all()`: all 39 built-in rules.

`recommended()` leaves out rules that fit only some documents. For example,
`require-title` reports README files that open with badges, and
`no-duplicate-headings` reports changelogs that repeat `### Added` under each
version. `RuleRegistry` lists the recommended ids:

```php
use Alto\Markdown\Lint\RuleRegistry;

echo implode("\n", new RuleRegistry()->recommendedIds())."\n";
```

```text
single-h1
no-skipped-heading-levels
require-image-alt
no-empty-links
no-dead-reference-definitions
no-duplicate-reference-definitions
require-closed-code-fence
consistent-table-columns
no-trailing-spaces
final-newline
no-dead-anchor
no-dead-relative-links
no-missing-images
no-dead-cross-file-anchors
list-marker-style
paragraph-layout
no-multiple-blank-lines
blank-lines-around
front-matter-valid
```

## Change rules

- `withRule(string $ruleId, ?LintSeverity $severity = null, ?LintRuleOptions $options = null)`
  enables a rule. A `null` argument keeps the current value of the rule.
- `withoutRule(string $ruleId)` disables a rule and drops its severity and
  options.
- `withSeverity(string $ruleId, LintSeverity $severity)` sets the severity of
  a rule and leaves its enabled state as it is.
- `withOptions(string $ruleId, LintRuleOptions $options)` sets the options of
  a rule and leaves its enabled state as it is.

Each one returns a new `LintConfig`. To read a config, call
`isEnabled($ruleId)`, `severityFor($ruleId)`, `optionsFor($ruleId)`, or
`enabledSeverities()`, which maps each enabled rule to its effective severity
in enabling order.

### Precedence

1. The preset gives the starting rule set.
2. Changes apply in call order. For one rule, the last change wins.
3. A severity or options set on a disabled rule are kept, and apply once the
   rule is enabled.
4. An enabled rule runs with its configured severity and options, else with
   the defaults of the rule.

```php
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Lint\LintSeverity;

$config = LintConfig::recommended()
    ->withSeverity('max-line-length', LintSeverity::Error)
    ->withoutRule('single-h1');

var_dump($config->isEnabled('max-line-length'));

$config = $config->withRule('max-line-length');

var_dump($config->isEnabled('max-line-length'), $config->severityFor('max-line-length')->value);
```

```text
bool(false)
bool(true)
string(5) "error"
```

## Set options

Each rule that takes options has a class named after it, such as
`MaxLineLengthOptions` for `max-line-length`. Its constructor arguments are
the options in camelCase, each with a default, so you pass only the ones you
change. The [rule reference](../rules.md) lists them in kebab-case, the
spelling of configuration files:

```php
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Lint\Options\MaxLineLengthOptions;
use Alto\Markdown\Markdown;

$config = LintConfig::none()->withRule(
    'max-line-length',
    options: new MaxLineLengthOptions(max: 20),
);

$report = Markdown::github()->fromString("A line longer than twenty characters.\n")->lint($config);

foreach ($report as $problem) {
    echo $problem->message."\n";
}
```

```text
Line is 37 characters long, more than 20.
```

## Read a config file

A configuration file holds plain values. `select(array $enable = [], array $disable = [])`
enables, then disables, lists of rule ids in one call, and
`RuleRegistry::createOptions(string $ruleId, array $values)` builds the
options object of a rule from values keyed by kebab-case option name. This
array is what a YAML parser returns for the `rules:` key of a file:

```php
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Lint\Options\MaxLineLengthOptions;
use Alto\Markdown\Lint\RuleRegistry;

$rules = [
    'no-bare-urls' => true,
    'single-h1' => false,
    'max-line-length' => ['max' => 100, 'tables' => true],
];

$registry = new RuleRegistry();
$config = LintConfig::recommended()->select(
    enable: array_keys(array_filter($rules, static fn (mixed $value): bool => false !== $value)),
    disable: array_keys(array_filter($rules, static fn (mixed $value): bool => false === $value)),
);

foreach ($rules as $ruleId => $values) {
    if (is_array($values)) {
        $config = $config->withOptions($ruleId, $registry->createOptions($ruleId, $values));
    }
}

$options = $config->optionsFor('max-line-length');
if ($options instanceof MaxLineLengthOptions) {
    var_dump($config->isEnabled('single-h1'), $options->max);
}
```

```text
bool(false)
int(100)
```

`createOptions()` keeps the default of every option missing from the array.

## List the rules

`RuleRegistry::metadataFor(string $id): ?LintRuleMetadata` describes a
built-in rule, and `metadata()` returns them all. Each `LintRuleMetadata`
carries the id, category, summary, description, default severity, whether the
rule is in `recommended()`, whether it has a fix, whether it checks other
files (`crossFile`), its options, and an example:

```php
use Alto\Markdown\Lint\RuleRegistry;

$rule = new RuleRegistry()->metadataFor('require-code-block-language')
    ?? throw new \LogicException('Missing rule metadata.');

echo $rule->category->value.': '.$rule->summary."\n";

foreach ($rule->options as $option) {
    echo $option->name.' '.$option->type."\n";
}
```

```text
code: Require a language on fenced code blocks.
default-language ?string
```

The [rule reference](../rules.md) is generated from this registry.

## Check rule settings

Every exception on this list lives in `Alto\Markdown\Exception`:

- An unknown built-in rule id throws `UnknownLintRuleException` as soon as you
  build the config, and the message suggests the closest id.
- `select()` throws `LintConfigConflictException` for a rule listed in both
  lists.
- Options of the wrong class, an unknown option name, or a value of the wrong
  type throw `InvalidMarkdownArgumentException`.
- Extension rule ids, such as `acme:product-name`, are checked when `lint()`
  runs, against the extensions of the document profile.
- `new LintConfig()` checks nothing: an unknown id passed to the constructor
  fails when `lint()` runs.

```php
use Alto\Markdown\Exception\InvalidMarkdownArgumentException;
use Alto\Markdown\Exception\UnknownLintRuleException;
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Lint\RuleRegistry;

try {
    LintConfig::none()->withRule('no-bare-url');
} catch (UnknownLintRuleException $exception) {
    echo $exception->getMessage()."\n";
}

try {
    new RuleRegistry()->createOptions('max-line-length', ['maximum' => 100]);
} catch (InvalidMarkdownArgumentException $exception) {
    echo $exception->getMessage()."\n";
}
```

```text
Unknown lint rule "no-bare-url". Did you mean "no-bare-urls"?
Unknown option "maximum" for lint rule "max-line-length" (known options: max, headings, code-blocks, tables, ignore-urls, ignore-pattern).
```

Next, browse the [rule reference](../rules.md) to choose the rules your
documents need.
