<!-- Generated from the rule registry. Do not edit. -->

# heading-punctuation

Markdown lint rule: disallow trailing punctuation in headings.

*fixable*{.rule-fixable}

A heading is a title, not a sentence: it does not end with a period, a comma, a semicolon, a colon or an exclamation mark, as markdownlint MD026. A question mark is accepted by default. Only plain text counts: a heading that ends with a code span, a link, emphasis or an entity reference (&amp;amp;) is not reported. The fix removes the punctuation, except when it is escaped, is the whole heading text, or would leave a # run that closes an ATX heading (# Issue #.).

## Example

{.rule-example}
- Reported

  ```markdown
  # Installation:
  ```

  - `1:15` Heading must not end with punctuation ":".

- Fixed

  ```markdown
  # Installation
  ```

## Fix

`fix()` applies the fix and returns the document, and `toMarkdown()` returns
its source:

```php
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Markdown;

$source = <<<'MD'
# Installation:
MD . "\n";

$config = LintConfig::none()->withRule('heading-punctuation');

echo Markdown::gfm()->fromString($source)->fix($config)->toMarkdown();
```

The output is:

```markdown
# Installation
```

## Options

### `punctuation`

Type `string`, default `".,;:!"`.

Characters a heading must not end with.

## Configuration

The PHP example above enables the rule. The same configuration in
`alto-markdown.yaml`, the configuration file of the
[command-line tool](https://github.com/altophp/markdown-cli), reads:

```yaml
rules:
  heading-punctuation: true
```
