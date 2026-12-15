<!-- Generated from the rule registry. Do not edit. -->

# ordered-list-numbering

Markdown lint rule: require ordered list items to follow one numbering style.

*fixable*{.rule-fixable}

Renderers number the items of an ordered list from the first number, whatever the source says, so a source that says otherwise misleads its readers. The first number is the start of the list and is never reported. With ordered, the next items count up by one; with one, they repeat the first number; with the default, consistent, a list whose second item repeats the first number follows one, any other list follows ordered, as markdownlint MD029. The fix rewrites the number when it keeps its width or the item is one line long.

## Example

{.rule-example}
- Reported

  ```markdown
  1. Install
  3. Configure
  ```

  - `2:1` Ordered list item must be numbered 2, not 3.

- Fixed

  ```markdown
  1. Install
  2. Configure
  ```

## Fix

`fix()` applies the rule's fix and returns the document; `toMarkdown()`
writes it back:

```php
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Markdown;

$source = <<<'MD'
1. Install
3. Configure
MD . "\n";

$config = LintConfig::none()->withRule('ordered-list-numbering');

echo Markdown::gfm()->fromString($source)->fix($config)->toMarkdown();
```

The output is:

```markdown
1. Install
2. Configure
```

## Options

### `style`

Type `string`, default `consistent`.

Numbering after the first item: consistent (chosen per list), ordered (1, 2, 3) or one (1, 1, 1).

## Configuration

Enable the rule with its options:

```php
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Lint\Options\OrderedListNumberingOptions;

$config = LintConfig::none()->withRule(
    'ordered-list-numbering',
    options: new OrderedListNumberingOptions(style: 'consistent'),
);
```

In `alto-markdown.yaml`, the configuration file of the
[command-line tool](https://github.com/altophp/markdown-cli):

```yaml
rules:
  ordered-list-numbering:
    style: consistent
```
