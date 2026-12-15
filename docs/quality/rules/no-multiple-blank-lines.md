<!-- Generated from the rule registry. Do not edit. -->

# no-multiple-blank-lines

Markdown lint rule: disallow consecutive blank lines.

*fixable*{.rule-fixable}

More than max consecutive blank lines render as one and only add noise to the source, as markdownlint MD012. Blank lines inside code blocks, HTML blocks and front matter are content and are not counted. Blank lines at the end of the document are left to [`final-newline`](final-newline.md). The fix removes the extra lines.

## Example

{.rule-example}
- Reported

  ```markdown
  # Guide


  Introduction.
  ```

  - `3:1` Expected at most 1 consecutive blank line, found 2.

- Fixed

  ```markdown
  # Guide

  Introduction.
  ```

## Fix

`fix()` applies the rule's fix and returns the document; `toMarkdown()`
writes it back:

```php
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Markdown;

$source = <<<'MD'
# Guide


Introduction.
MD . "\n";

$config = LintConfig::none()->withRule('no-multiple-blank-lines');

echo Markdown::gfm()->fromString($source)->fix($config)->toMarkdown();
```

The output is:

```markdown
# Guide

Introduction.
```

## Options

### `max`

Type `int`, default `1`.

Consecutive blank lines accepted.

## Configuration

Enable the rule with its options:

```php
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Lint\Options\NoMultipleBlankLinesOptions;

$config = LintConfig::none()->withRule(
    'no-multiple-blank-lines',
    options: new NoMultipleBlankLinesOptions(max: 1),
);
```

In `alto-markdown.yaml`, the configuration file of the
[command-line tool](https://github.com/altophp/markdown-cli):

```yaml
rules:
  no-multiple-blank-lines:
    max: 1
```
