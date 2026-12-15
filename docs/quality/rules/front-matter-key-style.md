<!-- Generated from the rule registry. Do not edit. -->

# front-matter-key-style

Markdown lint rule: require one naming style for top-level front matter keys.

Mixed key styles make keys hard to guess and easy to misspell. Each top-level key must follow style: snake (publish\_date), kebab (publish-date) or camel (publishDate). Nested keys are not checked.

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

## Options

### `style`

Type `string`, default `snake`.

Key style: snake, kebab or camel.

## Configuration

Enable the rule with its options:

```php
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Lint\Options\FrontMatterKeyStyleOptions;

$config = LintConfig::none()->withRule(
    'front-matter-key-style',
    options: new FrontMatterKeyStyleOptions(style: 'snake'),
);
```

In `alto-markdown.yaml`, the configuration file of the
[command-line tool](https://github.com/altophp/markdown-cli):

```yaml
rules:
  front-matter-key-style:
    style: snake
```
