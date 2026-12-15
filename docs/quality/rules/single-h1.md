<!-- Generated from the rule registry. Do not edit. -->

# single-h1

Markdown lint rule: allow only one top-level heading.

A document has one title. A second top-level heading usually means a section was written at the wrong level. A non-empty front matter title (the `front-matter-title` key) is the title, so any level 1 heading after it is reported, as markdownlint MD025. An empty heading is not a title.

## Example

{.rule-example}
- Reported

  ```markdown
  # Guide

  # Usage
  ```

  - `3:1` Document must contain a single top-level heading.

- Accepted

  ```markdown
  # Guide

  ## Usage
  ```

## Options

### `front-matter-title`

Type `?string`, default `title`.

Front matter key that counts as the level 1 heading. Null counts headings only.

### `front-matter-decoder`

Type `?Alto\Markdown\Extension\FrontMatter\FrontMatterDecoder`, default `null`.

Decoder that reads the front matter instead of the built-in line scan. PHP only.

## Configuration

Enable the rule with its options:

```php
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Lint\Options\SingleH1Options;

$config = LintConfig::none()->withRule(
    'single-h1',
    options: new SingleH1Options(frontMatterTitle: 'title'),
);
```

In `alto-markdown.yaml`, the configuration file of the
[command-line tool](https://github.com/altophp/markdown-cli):

```yaml
rules:
  single-h1:
    front-matter-title: title
```
