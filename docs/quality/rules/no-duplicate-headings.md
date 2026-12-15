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

## Lint

`lint()` returns a `LintReport`, and `toArray()` gives each problem its line and
column:

```php
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Markdown;

$source = <<<'MD'
# Guide

## Usage

## Usage
MD . "\n";

$config = LintConfig::none()->withRule('no-duplicate-headings');
$report = Markdown::gfm()->fromString($source)->lint($config);

foreach ($report->toArray()['problems'] as $problem) {
    echo $problem['line'].':'.$problem['column'].' '.$problem['message']."\n";
}
```

The output is:

```text
5:1 Duplicate heading "Usage".
```

## Options

### `siblings-only`

Type `bool`, default `false`.

Report a duplicate only when both headings have the same parent heading.

## Configuration

The PHP example above enables the rule. The same configuration in
`alto-markdown.yaml`, the configuration file of the
[command-line tool](https://github.com/altophp/markdown-cli), reads:

```yaml
rules:
  no-duplicate-headings: true
```
