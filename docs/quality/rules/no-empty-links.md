<!-- Generated from the rule registry. Do not edit. -->

# no-empty-links

Markdown lint rule: disallow links and images with empty destinations.

A link without a destination, or with a lone "#", points at the current page. An image without a source shows nothing.

## Example

{.rule-example}
- Reported

  ```markdown
  [Documentation]()
  ```

  - `1:1` Link destination must not be empty.

- Accepted

  ```markdown
  [Documentation](https://example.com/docs)
  ```

## Lint

`lint()` returns a `LintReport`, and `toArray()` gives each problem its line and
column:

```php
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Markdown;

$source = <<<'MD'
[Documentation]()
MD . "\n";

$config = LintConfig::none()->withRule('no-empty-links');
$report = Markdown::gfm()->fromString($source)->lint($config);

foreach ($report->toArray()['problems'] as $problem) {
    echo $problem['line'].':'.$problem['column'].' '.$problem['message']."\n";
}
```

The output is:

```text
1:1 Link destination must not be empty.
```

## Configuration

The PHP example above enables the rule. The same configuration in
`alto-markdown.yaml`, the configuration file of the
[command-line tool](https://github.com/altophp/markdown-cli), reads:

```yaml
rules:
  no-empty-links: true
```
