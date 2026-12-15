<!-- Generated from the rule registry. Do not edit. -->

# front-matter-title-matches-h1

Markdown lint rule: require the front matter title to match the level 1 heading.

The front matter title feeds the page title and listings, the level 1 heading the page itself: when they differ, one of them is usually stale. When both exist, the first non-empty level 1 heading must have the same plain text as the title, after trimming, with case.

## Example

{.rule-example}
- Reported

  ```markdown
  ---
  title: Install guide
  ---

  # Installation
  ```

  - `5:1` Level 1 heading "Installation" does not match the front matter title "Install guide".

- Accepted

  ```markdown
  ---
  title: Installation
  ---

  # Installation
  ```

## Options

### `key`

Type `string`, default `title`.

Front matter key that holds the title.

### `front-matter-decoder`

Type `?Alto\Markdown\Extension\FrontMatter\FrontMatterDecoder`, default `null`.

Decoder that reads the front matter instead of the built-in line scan. PHP only.

## Configuration

Enable the rule with its options:

```php
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Lint\Options\FrontMatterTitleMatchesH1Options;

$config = LintConfig::none()->withRule(
    'front-matter-title-matches-h1',
    options: new FrontMatterTitleMatchesH1Options(key: 'title'),
);
```

In `alto-markdown.yaml`, the configuration file of the
[command-line tool](https://github.com/altophp/markdown-cli):

```yaml
rules:
  front-matter-title-matches-h1:
    key: title
```
