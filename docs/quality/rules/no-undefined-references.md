<!-- Generated from the rule registry. Do not edit. -->

# no-undefined-references

Markdown lint rule: disallow references to undefined link labels.

A full reference \[text\]\[label\] or a collapsed reference \[label\]\[\] whose label has no link reference definition is not a link: it renders as the bracketed text. Labels match as in CommonMark, without case and with inner whitespace collapsed. The shortcut form \[label\] is checked only with `shortcut-syntax`, because brackets around plain words are common in prose. Brackets in code spans, autolinks and HTML are skipped, and so are footnote labels (^note).

## Example

{.rule-example}
- Reported

  ```markdown
  Read the [guide][docs].
  ```

  - `1:10` Reference "docs" is not defined.

- Accepted

  ```markdown
  Read the [guide][docs].

  [docs]: https://example.com/docs
  ```

## Lint

`lint()` returns a `LintReport`, and `toArray()` gives each problem its line and
column:

```php
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Markdown;

$source = <<<'MD'
Read the [guide][docs].
MD . "\n";

$config = LintConfig::none()->withRule('no-undefined-references');
$report = Markdown::gfm()->fromString($source)->lint($config);

foreach ($report->toArray()['problems'] as $problem) {
    echo $problem['line'].':'.$problem['column'].' '.$problem['message']."\n";
}
```

The output is:

```text
1:10 Reference "docs" is not defined.
```

## Options

### `shortcut-syntax`

Type `bool`, default `false`.

Also check the shortcut form \[label\].

### `ignored-labels`

Type `array`, default `["x"]`.

Labels never reported, such as x for a task list marker written outside a list.

## Configuration

The PHP example above enables the rule. The same configuration in
`alto-markdown.yaml`, the configuration file of the
[command-line tool](https://github.com/altophp/markdown-cli), reads:

```yaml
rules:
  no-undefined-references: true
```
