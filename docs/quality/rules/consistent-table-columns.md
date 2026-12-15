<!-- Generated from the rule registry. Do not edit. -->

# consistent-table-columns

Markdown lint rule: require table body rows to match the header width.

*fixable*{.rule-fixable}

A GFM table row with more or fewer cells than the header is padded or truncated when rendered, which hides content. The fix appends empty cells to a short row, as the renderer already shows it. A long row is reported without a fix: removing its extra cells would delete text.

## Example

{.rule-example}
- Reported

  ```markdown
  | Name | Value |
  | --- | --- |
  | a |
  ```

  - `3:1` Table row has 1 columns; expected 2.

- Fixed

  ```markdown
  | Name | Value |
  | --- | --- |
  | a | |
  ```

## Fix

`fix()` applies the fix and returns the document, and `toMarkdown()` returns
its source:

```php
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Markdown;

$source = <<<'MD'
| Name | Value |
| --- | --- |
| a |
MD . "\n";

$config = LintConfig::none()->withRule('consistent-table-columns');

echo Markdown::gfm()->fromString($source)->fix($config)->toMarkdown();
```

The output is:

```markdown
| Name | Value |
| --- | --- |
| a | |
```

## Configuration

The PHP example above enables the rule. The same configuration in
`alto-markdown.yaml`, the configuration file of the
[command-line tool](https://github.com/altophp/markdown-cli), reads:

```yaml
rules:
  consistent-table-columns: true
```
