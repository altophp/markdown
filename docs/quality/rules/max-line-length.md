<!-- Generated from the rule registry. Do not edit. -->

# max-line-length

Markdown lint rule: limit the length of lines.

Long lines are hard to read in a terminal and produce wide diffs. Length counts Unicode code points. Front matter, link reference definitions and HTML blocks are never checked; headings are checked by default, code blocks and tables are not. With `ignore-urls`, a line whose overflow holds no whitespace and ends in a URL, an autolink or a link destination is accepted, since it cannot be broken there, as markdownlint MD013. A line that `ignore-pattern` matches is accepted.

## Example

{.rule-example}
- Reported

  ```markdown
  This sentence runs on and on, well past the eighty characters that the rule accepts by default.
  ```

  - `1:81` Line is 95 characters long, more than 80.

- Accepted

  ```markdown
  This sentence runs on and on, well past the eighty characters
  that the rule accepts by default.
  ```

## Options

### `max`

Type `int`, default `80`.

Longest line accepted, in code points.

### `headings`

Type `bool`, default `true`.

Check heading lines.

### `code-blocks`

Type `bool`, default `false`.

Check the lines of fenced and indented code blocks.

### `tables`

Type `bool`, default `false`.

Check table lines.

### `ignore-urls`

Type `bool`, default `true`.

Accept a line whose overflow is the end of a URL, an autolink or a link destination.

### `ignore-pattern`

Type `?string`, default `null`.

PCRE pattern, delimiters included, of lines never reported. Null checks every line.

## Configuration

Enable the rule with its options:

```php
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Lint\Options\MaxLineLengthOptions;

$config = LintConfig::none()->withRule(
    'max-line-length',
    options: new MaxLineLengthOptions(
        max: 80,
        headings: true,
        codeBlocks: false,
        tables: false,
        ignoreUrls: true,
        ignorePattern: null,
    ),
);
```

In `alto-markdown.yaml`, the configuration file of the
[command-line tool](https://github.com/altophp/markdown-cli):

```yaml
rules:
  max-line-length:
    max: 80
    headings: true
    code-blocks: false
    tables: false
    ignore-urls: true
    ignore-pattern: null
```
