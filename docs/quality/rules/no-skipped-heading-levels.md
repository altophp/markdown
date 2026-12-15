<!-- Generated from the rule registry. Do not edit. -->

# no-skipped-heading-levels

Markdown lint rule: require heading levels to increase one level at a time.

Heading levels describe the outline. Going from level 1 to level 3 skips a level that tables of contents and assistive technologies expect.

## Example

{.rule-example}
- Reported

  ```markdown
  # Guide

  ### Details
  ```

  - `3:1` Heading level jumps from 1 to 3.

- Accepted

  ```markdown
  # Guide

  ## Details
  ```

## Configuration

Enable the rule:

```php
use Alto\Markdown\Lint\LintConfig;

$config = LintConfig::none()->withRule('no-skipped-heading-levels');
```

In `alto-markdown.yaml`, the configuration file of the
[command-line tool](https://github.com/altophp/markdown-cli):

```yaml
rules:
  no-skipped-heading-levels: true
```
