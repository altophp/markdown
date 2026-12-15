<!-- Generated from the rule registry. Do not edit. -->

# list-indent

Markdown lint rule: require list items to line up and nested lists to start at the parent content.

The items of one list must start their marker at the same column, as markdownlint MD005; ordered items may instead align the end of their number (9. and 10.). A nested list must start at the content column of its parent item: two columns under "- ", three under "1. ". Columns count from the start of the line, block quote markers included; a line with a tab before the marker is skipped.

## Example

{.rule-example}
- Reported

  ```markdown
  - Install
      - Composer
  ```

  - `2:5` Nested list must start at column 3, the content column of its parent item.

- Accepted

  ```markdown
  - Install
    - Composer
  ```

## Configuration

Enable the rule:

```php
use Alto\Markdown\Lint\LintConfig;

$config = LintConfig::none()->withRule('list-indent');
```

In `alto-markdown.yaml`, the configuration file of the
[command-line tool](https://github.com/altophp/markdown-cli):

```yaml
rules:
  list-indent: true
```
