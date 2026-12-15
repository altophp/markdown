<!-- Generated from the rule registry. Do not edit. -->

# front-matter-required-keys

Markdown lint rule: require top-level front matter keys.

Site generators and documentation tools read some keys from every page. Each key of keys the front matter does not define is reported at the opening fence. A document without front matter is accepted, unless `require-front-matter` is set.

## Example

With `keys` set to `["title","description"]`:

{.rule-example}
- Reported

  ```markdown
  ---
  title: Guide
  ---
  ```

  - `1:1` Front matter is missing the required key "description".

- Accepted

  ```markdown
  ---
  title: Guide
  description: Install and configure.
  ---
  ```

## Options

### `keys`

Type `array`, default `[]`.

Top-level keys the front matter must define.

### `require-front-matter`

Type `bool`, default `false`.

Report a document without front matter when keys is not empty.

## Configuration

Enable the rule with its options:

```php
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Lint\Options\FrontMatterRequiredKeysOptions;

$config = LintConfig::none()->withRule(
    'front-matter-required-keys',
    options: new FrontMatterRequiredKeysOptions(
        keys: ['title', 'description'],
        requireFrontMatter: false,
    ),
);
```

In `alto-markdown.yaml`, the configuration file of the
[command-line tool](https://github.com/altophp/markdown-cli):

```yaml
rules:
  front-matter-required-keys:
    keys: ["title","description"]
    require-front-matter: false
```
