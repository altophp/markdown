<!-- Generated from the rule registry. Do not edit. -->

# list-marker-style

Markdown lint rule: require one bullet list marker.

*fixable when configured*{.rule-fixable}

Bullet list items marked with -, \* and + render the same, so a mix only adds noise to the source. With the default style, consistent, the marker of the first bullet item of the document is the expected one, as markdownlint MD004. Ordered lists are left to [`ordered-list-numbering`](ordered-list-numbering.md). The fix rewrites the marker, except where the change would merge two adjacent lists or turn a line into a thematic break.

## Example

{.rule-example}
- Reported

  ```markdown
  - Install
  * Configure
  ```

  - `2:1` List marker must be "-", not "\*".

- Accepted

  ```markdown
  - Install
  - Configure
  ```

## Options

### `style`

Type `string`, default `consistent`.

Expected marker: consistent (the first bullet marker of the document), dash, asterisk or plus.

## Configuration

Enable the rule with its options:

```php
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Lint\Options\ListMarkerStyleOptions;

$config = LintConfig::none()->withRule(
    'list-marker-style',
    options: new ListMarkerStyleOptions(style: 'consistent'),
);
```

In `alto-markdown.yaml`, the configuration file of the
[command-line tool](https://github.com/altophp/markdown-cli):

```yaml
rules:
  list-marker-style:
    style: consistent
```
