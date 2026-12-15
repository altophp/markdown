<!-- Generated from the rule registry. Do not edit. -->

# no-duplicate-headings

Markdown lint rule: disallow headings with duplicate text.

Two headings with the same text produce suffixed anchors (#usage, #usage-1) that readers cannot predict. With `siblings-only`, the same text under different parent headings is allowed, as in a changelog where each version has its own "Fixed" section.

## Example

{.rule-example}
- Reported

  ```markdown
  # Guide

  ## Usage

  ## Usage
  ```

  - `5:1` Duplicate heading "Usage".

- Accepted

  ```markdown
  # Guide

  ## Usage

  ## Advanced usage
  ```

## Options

### `siblings-only`

Type `bool`, default `false`.

Report a duplicate only when both headings have the same parent heading.

## Configuration

Enable the rule with its options:

```php
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Lint\Options\NoDuplicateHeadingsOptions;

$config = LintConfig::none()->withRule(
    'no-duplicate-headings',
    options: new NoDuplicateHeadingsOptions(siblingsOnly: false),
);
```

In `alto-markdown.yaml`, the configuration file of the
[command-line tool](https://github.com/altophp/markdown-cli):

```yaml
rules:
  no-duplicate-headings:
    siblings-only: false
```
