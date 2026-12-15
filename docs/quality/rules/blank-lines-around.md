<!-- Generated from the rule registry. Do not edit. -->

# blank-lines-around

Markdown lint rule: require blank lines around headings, lists, fenced code blocks and tables.

*fixable*{.rule-fixable}

A heading, list, fenced code block or table written against its neighbour is hard to spot in the source, and some renderers read it differently. Each of these blocks must be separated from the previous and next block of its container by a blank line, as markdownlint MD022, MD031, MD032 and MD058. The first and last blocks of a container, and a block right after the front matter, need none. The fix inserts the blank line between top-level blocks; inside a list item or a block quote, the problem is reported without a fix, since a blank line there can turn a tight list into a loose one.

## Example

{.rule-example}
- Reported

  ````markdown
  # Guide
  Run:
  ```sh
  composer install
  ```
  ````

  - `1:1` Heading must be followed by a blank line.
  - `3:1` Fenced code block must be preceded by a blank line.

- Fixed

  ````markdown
  # Guide

  Run:

  ```sh
  composer install
  ```
  ````

## Fix

`fix()` applies the rule's fix and returns the document; `toMarkdown()`
writes it back:

```php
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Markdown;

$source = <<<'MD'
# Guide
Run:
```sh
composer install
```
MD . "\n";

$config = LintConfig::none()->withRule('blank-lines-around');

echo Markdown::gfm()->fromString($source)->fix($config)->toMarkdown();
```

The output is:

````markdown
# Guide

Run:

```sh
composer install
```
````

## Options

### `headings`

Type `bool`, default `true`.

Check headings.

### `lists`

Type `bool`, default `true`.

Check lists.

### `fences`

Type `bool`, default `true`.

Check fenced code blocks.

### `tables`

Type `bool`, default `true`.

Check tables.

## Configuration

Enable the rule with its options:

```php
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Lint\Options\BlankLinesAroundOptions;

$config = LintConfig::none()->withRule(
    'blank-lines-around',
    options: new BlankLinesAroundOptions(
        headings: true,
        lists: true,
        fences: true,
        tables: true,
    ),
);
```

In `alto-markdown.yaml`, the configuration file of the
[command-line tool](https://github.com/altophp/markdown-cli):

```yaml
rules:
  blank-lines-around:
    headings: true
    lists: true
    fences: true
    tables: true
```
