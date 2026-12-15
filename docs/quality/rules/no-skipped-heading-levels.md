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

## Lint

`lint()` returns a `LintReport`, and `toArray()` gives each problem its line and
column:

```php
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Markdown;

$source = <<<'MD'
# Guide

### Details
MD . "\n";

$config = LintConfig::none()->withRule('no-skipped-heading-levels');
$report = Markdown::gfm()->fromString($source)->lint($config);

foreach ($report->toArray()['problems'] as $problem) {
    echo $problem['line'].':'.$problem['column'].' '.$problem['message']."\n";
}
```

The output is:

```text
3:1 Heading level jumps from 1 to 3.
```

## Configuration

The PHP example above enables the rule. The same configuration in
`alto-markdown.yaml`, the configuration file of the
[command-line tool](https://github.com/altophp/markdown-cli), reads:

```yaml
rules:
  no-skipped-heading-levels: true
```
