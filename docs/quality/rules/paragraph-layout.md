# paragraph-layout

Markdown lint rule: disallow ignored indentation on paragraph lines, and optionally require a wrap width.

*fixable*{.rule-fixable}

Markdown ignores the whitespace before a paragraph and before its continuation lines, so it only adds noise. The fix removes it, keeping the prefix a quote or a list needs, and keeps the indentation of a line whose first word would otherwise open a block. With width (80 by default), the rule also reports a paragraph that is not wrapped at that many characters, and the fix joins its soft line breaks and breaks it before the first word that passes the width. A hard break, a code span, inline HTML, an image, an autolink, a link destination and a word longer than the width stay whole, and no line starts with a word that would open a block. Code, HTML, tables, headings and front matter are left alone.

## Example

{.rule-example}

- Reported

  ```markdown
  Some text
     on two lines
  ```

  - `1:10` Paragraph must be wrapped at 80 characters.

- Fixed

  ```markdown
  Some text on two lines
  ```

## Fix

`fix()` applies the fix and returns the document, and `toMarkdown()` returns
its source:

```php
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Markdown;

$source = <<<'MD'
Some text
   on two lines
MD . "\n";

$config = LintConfig::none()->withRule('paragraph-layout');

echo Markdown::gfm()->fromString($source)->fix($config)->toMarkdown();
```

The output is:

```markdown
Some text on two lines
```

## Options

### `width`

Type `?int`, default `80`.

Width paragraphs are wrapped at, in characters, 20 or more (80 by default). Null leaves line breaks alone.

### `indent`

Type `bool`, default `true`.

Report whitespace Markdown ignores at the start of paragraph lines.

## Configuration

The PHP example above enables the rule. The same configuration in
`alto-markdown.yaml`, the configuration file of the
[command-line tool](https://github.com/altophp/markdown-cli), reads:

```yaml
rules:
  paragraph-layout: true
```
