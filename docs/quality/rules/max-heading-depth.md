<!-- Generated from the rule registry. Do not edit. -->

# max-heading-depth

Markdown lint rule: limit the depth of headings.

A heading deeper than `max` levels usually means the document needs splitting, and most tables of contents stop before it.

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

## Lint

`lint()` returns a `LintReport`, and `toArray()` gives each problem its line and
column:

```php
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Markdown;

$source = <<<'MD'
# Guide

## Install

### Linux

#### Debian

##### Bookworm
MD . "\n";

$config = LintConfig::none()->withRule('max-heading-depth');
$report = Markdown::gfm()->fromString($source)->lint($config);

foreach ($report->toArray()['problems'] as $problem) {
    echo $problem['line'].':'.$problem['column'].' '.$problem['message']."\n";
}
```

The output is:

```text
9:1 Heading level 5 is deeper than the maximum of 4.
```

## Options

### `max`

Type `int`, default `4`.

Deepest heading level accepted, from 1 to 6.

## Configuration

The PHP example above enables the rule. The same configuration in
`alto-markdown.yaml`, the configuration file of the
[command-line tool](https://github.com/altophp/markdown-cli), reads:

```yaml
rules:
  max-heading-depth: true
```
