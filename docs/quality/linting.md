# Linting

Linting reports problems in a document without changing it: skipped heading
levels, dead anchors, missing alt text, and 35 more checks across structure,
links, accessibility, code, and style.

## Lint a document

`lint()` runs a `LintConfig` and returns a `LintReport`. `recommended()`
enables the rules that suit most documents:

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

## Read the report

A report is iterable and countable. `isClean()` is true when it holds no
problem, and `hasErrors()` when at least one problem is an error:

```php
var_dump(count($report), $report->isClean(), $report->hasErrors());
```

```text
int(3)
bool(false)
bool(true)
```

Each `LintProblem` carries:

- `ruleId`: the rule that reported it;
- `severity`: `LintSeverity::Error` or `LintSeverity::Warning`;
- `message`: one sentence for a person;
- `range`: the byte offsets of the problem in the source;
- `fix`: a safe change that `fix()` applies, or `null`.

## Go further

- [Configuration](linting/configuration.md): choose rules, severities, and
  options.
- [Rules](rules.md): every rule, with examples run through it.
- [Fixing](fixing.md): apply the safe fixes of enabled rules.
- [Reports](linting/reports.md): turn offsets into lines and columns, and
  export JSON.
- [Cross-file links](linting/cross-file-links.md): check links to other files
  and their headings.
