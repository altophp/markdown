<!-- Generated from the rule registry. Do not edit. -->

# no-emphasis-as-heading

Markdown lint rule: disallow emphasis used instead of a heading.

A line in bold or italics looks like a heading but is not one: it gets no anchor and is missing from the outline. The rule reports a top-level paragraph of one line whose only content is one emphasis or strong span of plain text, as markdownlint MD036. A line ending with punctuation is a sentence and is not reported.

## Example

{.rule-example}
- Reported

  ```markdown
  **Installation**

  Run composer.
  ```

  - `1:1` Emphasis must not be used as a heading.

- Accepted

  ```markdown
  ## Installation

  Run composer.
  ```

## Lint

`lint()` returns a `LintReport`, and `toArray()` gives each problem its line and
column:

```php
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Markdown;

$source = <<<'MD'
**Installation**

Run composer.
MD . "\n";

$config = LintConfig::none()->withRule('no-emphasis-as-heading');
$report = Markdown::gfm()->fromString($source)->lint($config);

foreach ($report->toArray()['problems'] as $problem) {
    echo $problem['line'].':'.$problem['column'].' '.$problem['message']."\n";
}
```

The output is:

```text
1:1 Emphasis must not be used as a heading.
```

## Options

### `punctuation`

Type `string`, default `".,;:!?"`.

Characters that end a sentence: an emphasized line ending with one is not reported.

## Configuration

The PHP example above enables the rule. The same configuration in
`alto-markdown.yaml`, the configuration file of the
[command-line tool](https://github.com/altophp/markdown-cli), reads:

```yaml
rules:
  no-emphasis-as-heading: true
```
