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
  | a | 1 | extra |
  ```

  - `3:1` Table row has 3 columns; expected 2.

- Accepted

  ```markdown
  | Name | Value |
  | --- | --- |
  | a | 1 |
  ```

## Configuration

Enable the rule:

```php
use Alto\Markdown\Lint\LintConfig;

$config = LintConfig::none()->withRule('consistent-table-columns');
```

In `alto-markdown.yaml`, the configuration file of the
[command-line tool](https://github.com/altophp/markdown-cli):

```yaml
rules:
  consistent-table-columns: true
```
