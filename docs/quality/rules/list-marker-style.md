<!-- Generated from the rule registry. Do not edit. -->

# list-marker-style

Markdown lint rule: require one bullet list marker.

*fixable*{.rule-fixable}

Bullet list items marked with -, \* and + render the same, so a mix only adds noise to the source. With the default style, consistent, the marker of the first bullet item of the document is the expected one, as markdownlint MD004. Ordered lists are left to [`ordered-list-numbering`](ordered-list-numbering.md). The fix rewrites the marker, except where the change would merge two adjacent lists or turn a line into a thematic break.

## Example

{.rule-example}
- Reported

  ```markdown
  - Install
    * Composer
  - Configure
  ```

  - `2:3` List marker must be "-", not "\*".

- Fixed

  ```markdown
  - Install
    - Composer
  - Configure
  ```

## Fix

`fix()` applies the fix and returns the document, and `toMarkdown()` returns
its source:

```php
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Markdown;

$source = <<<'MD'
- Install
  * Composer
- Configure
MD . "\n";

$config = LintConfig::none()->withRule('list-marker-style');

echo Markdown::gfm()->fromString($source)->fix($config)->toMarkdown();
```

The output is:

```markdown
- Install
  - Composer
- Configure
```

## Options

### `style`

Type `string`, default `consistent`.

Expected marker: consistent (the first bullet marker of the document), dash, asterisk or plus.

## Configuration

The PHP example above enables the rule. The same configuration in
`alto-markdown.yaml`, the configuration file of the
[command-line tool](https://github.com/altophp/markdown-cli), reads:

```yaml
rules:
  list-marker-style: true
```
