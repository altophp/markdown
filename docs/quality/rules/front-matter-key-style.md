<!-- Generated from the rule registry. Do not edit. -->

# front-matter-key-style

Markdown lint rule: require one naming style for top-level front matter keys.

Mixed key styles make keys hard to guess and easy to misspell. Each top-level key must follow `style`: snake (publish\_date), kebab (publish-date) or camel (publishDate). Nested keys are not checked.

## Example

{.rule-example}
- Reported

  ```markdown
  ---
  publishDate: 2026-01-01
  ---
  ```

  - `2:1` Front matter key "publishDate" is not in snake\_case.

- Accepted

  ```markdown
  ---
  publish_date: 2026-01-01
  ---
  ```

## Lint

`lint()` returns a `LintReport`, and `toArray()` gives each problem its line and
column:

```php
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Markdown;

$source = <<<'MD'
---
publishDate: 2026-01-01
---
MD . "\n";

$config = LintConfig::none()->withRule('front-matter-key-style');
$report = Markdown::gfm()->fromString($source)->lint($config);

foreach ($report->toArray()['problems'] as $problem) {
    echo $problem['line'].':'.$problem['column'].' '.$problem['message']."\n";
}
```

The output is:

```text
2:1 Front matter key "publishDate" is not in snake_case.
```

## Options

### `style`

Type `string`, default `snake`.

Key style: snake, kebab or camel.

## Configuration

The PHP example above enables the rule. The same configuration in
`alto-markdown.yaml`, the configuration file of the
[command-line tool](https://github.com/altophp/markdown-cli), reads:

```yaml
rules:
  front-matter-key-style: true
```
