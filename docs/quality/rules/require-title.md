<!-- Generated from the rule registry. Do not edit. -->

# require-title

Markdown lint rule: require the document to start with a top-level heading.

The first block of the document must be a level 1 heading. Front matter and leading HTML comments are skipped, and a non-empty front matter title (the `front-matter-title` key) counts as the title.

## Example

{.rule-example}
- Reported

  ```markdown
  Introduction.

  # Guide
  ```

  - `1:1` Document must start with a top-level heading.

- Accepted

  ```markdown
  # Guide

  Introduction.
  ```

## Lint

`lint()` returns a `LintReport`, and `toArray()` gives each problem its line and
column:

```php
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Markdown;

$source = <<<'MD'
Introduction.

# Guide
MD . "\n";

$config = LintConfig::none()->withRule('require-title');
$report = Markdown::gfm()->fromString($source)->lint($config);

foreach ($report->toArray()['problems'] as $problem) {
    echo $problem['line'].':'.$problem['column'].' '.$problem['message']."\n";
}
```

The output is:

```text
1:1 Document must start with a top-level heading.
```

## Options

### `front-matter-title`

Type `?string`, default `title`.

Front matter key that counts as the title. Null requires a heading.

### `front-matter-decoder`

Type `?Alto\Markdown\Extension\FrontMatter\FrontMatterDecoder`, default `null`.

Decoder that reads the front matter instead of the built-in line scan. PHP only.

## Configuration

The PHP example above enables the rule. The same configuration in
`alto-markdown.yaml`, the configuration file of the
[command-line tool](https://github.com/altophp/markdown-cli), reads:

```yaml
rules:
  require-title: true
```
