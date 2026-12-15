<!-- Generated from the rule registry. Do not edit. -->

# front-matter-allowed-keys

Markdown lint rule: restrict top-level front matter keys to a list.

A misspelled key is ignored by the tool that reads the front matter. Each top-level key not in `keys` is reported, with the closest allowed key when one is near. Null accepts any key.

## Example

With `keys` set to `["title","description"]`:

{.rule-example}
- Reported

  ```markdown
  ---
  titel: Guide
  ---
  ```

  - `2:1` Front matter key "titel" is not allowed (did you mean "title"?).

- Accepted

  ```markdown
  ---
  title: Guide
  ---
  ```

## Lint

`lint()` returns a `LintReport`, and `toArray()` gives each problem its line and
column:

```php
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Markdown;
use Alto\Markdown\Lint\Options\FrontMatterAllowedKeysOptions;

$source = <<<'MD'
---
titel: Guide
---
MD . "\n";

$config = LintConfig::none()->withRule(
    'front-matter-allowed-keys',
    options: new FrontMatterAllowedKeysOptions(keys: ['title', 'description']),
);
$report = Markdown::gfm()->fromString($source)->lint($config);

foreach ($report->toArray()['problems'] as $problem) {
    echo $problem['line'].':'.$problem['column'].' '.$problem['message']."\n";
}
```

The output is:

```text
2:1 Front matter key "titel" is not allowed (did you mean "title"?).
```

## Options

### `keys`

Type `?array`, default `null`.

Top-level keys accepted. Null accepts any key.

## Configuration

The PHP example above enables the rule. The same configuration in
`alto-markdown.yaml`, the configuration file of the
[command-line tool](https://github.com/altophp/markdown-cli), reads:

```yaml
rules:
  front-matter-allowed-keys:
    keys: ["title","description"]
```
