<!-- Generated from the rule registry. Do not edit. -->

# max-heading-depth

Markdown lint rule: limit the depth of headings.

A heading deeper than max levels usually means the document needs splitting, and most tables of contents stop before it.

## Example

{.rule-example}
- Reported

  ```markdown
  # Guide

  ## Install

  ### Linux

  #### Debian

  ##### Bookworm
  ```

  - `9:1` Heading level 5 is deeper than the maximum of 4.

- Accepted

  ```markdown
  # Guide

  ## Install

  ### Linux

  #### Debian

  On Bookworm:
  ```

## Options

### `max`

Type `int`, default `4`.

Deepest heading level accepted, from 1 to 6.

## Configuration

Enable the rule with its options:

```php
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Lint\Options\MaxHeadingDepthOptions;

$config = LintConfig::none()->withRule(
    'max-heading-depth',
    options: new MaxHeadingDepthOptions(max: 4),
);
```

In `alto-markdown.yaml`, the configuration file of the
[command-line tool](https://github.com/altophp/markdown-cli):

```yaml
rules:
  max-heading-depth:
    max: 4
```
