# Linting

Linting reports problems in a document and keeps its source as it is: skipped
heading levels, dead anchors, missing alt text, and 35 more checks across
structure, links, accessibility, code, and style.

```php
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Markdown;

$document = Markdown::github()->fromString(<<<'MD'
# Guide

## Install

#### Requirements

Read the [usage](#usage) notes.
MD);

$report = $document->lint(LintConfig::recommended());

foreach ($report as $problem) {
    echo $problem->severity->value.' '.$problem->ruleId.': '.$problem->message."\n";
}
```

```text
warning no-skipped-heading-levels: Heading level jumps from 2 to 4.
error no-dead-anchor: Link target "#usage" does not match any heading or HTML anchor.
warning final-newline: Document must end with a newline.
```

## Rules, configs, and reports

`lint(LintConfig $config): LintReport` runs the rules that the config enables
and returns every problem they find.

- A rule checks one thing and has an id, such as `no-dead-anchor`. The
  [rule reference](rules.md) lists all 38.
- A `LintConfig` chooses the rules, their severities, and their options.
  `LintConfig::recommended()` enables the 18 rules that suit most documents;
  [Configuration](linting/configuration.md) covers the other presets.
- Each problem has the severity of its rule, `error` or `warning`, which the
  config can change.

Three recommended rules check other files: `no-dead-relative-links`,
`no-missing-images`, and `no-dead-cross-file-anchors`. They need a link
context that `lint()` lacks, so run them with `Linter`, as
[Cross-file links](linting/cross-file-links.md) shows.

## Read the report

A `LintReport` is iterable and countable. `isClean()` is true when it holds no
problem, and `hasErrors()` when at least one problem has the `error` severity:

```php
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Markdown;

$report = Markdown::github()
    ->fromString("# Guide\n\nRead the [usage](#usage) notes.")
    ->lint(LintConfig::recommended());

var_dump(count($report), $report->isClean(), $report->hasErrors());
```

```text
int(2)
bool(false)
bool(true)
```

Each `LintProblem` has these public properties:

- `ruleId` (`string`): the rule that reported it;
- `severity` (`LintSeverity`): `LintSeverity::Error` or `LintSeverity::Warning`,
  from `Alto\Markdown\Lint`;
- `message` (`string`): one sentence for a person;
- `range` (`SourceRange`): the byte offsets of the problem in the source, which
  [Reports](linting/reports.md) turns into lines and columns;
- `fix` (`?Operation`): the safe change that [`fix()`](fixing.md) applies, or
  `null`.

## Limits

- `lint()` reads the source that the document was parsed from. After `fix()`,
  `format()`, or an edit, the same object still reports the old problems. To
  lint the new source, parse `toMarkdown()` again, as
  [Fixing](fixing.md#lint-again-after-a-fix) shows.
- A misspelled built-in rule id throws `UnknownLintRuleException`, from
  `Alto\Markdown\Exception`, when you build the config. An extension rule id,
  such as `acme:product-name`, throws the same exception when `lint()` runs on
  a document whose profile lacks the extension.

## Go further

- [Configuration](linting/configuration.md): choose rules, severities, and
  options.
- [Rules](rules.md): every rule, with examples run through it.
- [Fixing](fixing.md): apply the safe fixes of enabled rules.
- [Reports](linting/reports.md): turn offsets into lines and columns, and
  export JSON.
- [Cross-file links](linting/cross-file-links.md): check links to other files
  and their headings.
- [Custom rules](linting/custom-rules.md): add your own rule from an extension.
