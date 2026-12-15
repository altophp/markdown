<!-- Generated from the rule registry. Do not edit. -->

# front-matter-allowed-keys

Markdown lint rule: restrict top-level front matter keys to a list.

A misspelled key is ignored by the tool that reads the front matter. Each top-level key not in keys is reported, with the closest allowed key when one is near. Null accepts any key.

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

## Options

### `keys`

Type `?array`, default `null`.

Top-level keys accepted. Null accepts any key.

## Configuration

Enable the rule with its options:

```php
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Lint\Options\FrontMatterAllowedKeysOptions;

$config = LintConfig::none()->withRule(
    'front-matter-allowed-keys',
    options: new FrontMatterAllowedKeysOptions(keys: ['title', 'description']),
);
```

In `alto-markdown.yaml`, the configuration file of the
[command-line tool](https://github.com/altophp/markdown-cli):

```yaml
rules:
  front-matter-allowed-keys:
    keys: ["title","description"]
```
