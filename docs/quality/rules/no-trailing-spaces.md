<!-- Generated from the rule registry. Do not edit. -->

# no-trailing-spaces

Markdown lint rule: disallow trailing spaces except Markdown hard breaks.

*fixable*{.rule-fixable}

Trailing spaces are invisible and produce noisy diffs. Inside a paragraph, spaces before a line break are a hard break: exactly `hard-break-spaces` of them (2 by default) are allowed, as markdownlint MD009, and another count is reported and fixed to that count. The same holds between the lines of a setext heading. Spaces on the last line of a paragraph or heading, in an ATX heading and elsewhere are not a hard break; the fix removes them. With `hard-break-spaces` 0, the fix turns each space hard break into a backslash hard break. Code, HTML and front matter are left alone.

## Example

{.rule-example}
- Reported

  ```markdown
  Some text 
  ```

  - `1:10` Line must not contain trailing spaces.

- Fixed

  ```markdown
  Some text
  ```

## Fix

`fix()` applies the rule's fix and returns the document; `toMarkdown()`
writes it back:

```php
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Markdown;

$source = <<<'MD'
Some text 
MD . "\n";

$config = LintConfig::none()->withRule('no-trailing-spaces');

echo Markdown::gfm()->fromString($source)->fix($config)->toMarkdown();
```

The output is:

```markdown
Some text
```

## Options

### `hard-break-spaces`

Type `int`, default `2`.

Trailing spaces accepted as a hard break: 0, or 2 and more. 0 reports every space hard break and fixes it to a backslash.

## Configuration

Enable the rule with its options:

```php
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Lint\Options\NoTrailingSpacesOptions;

$config = LintConfig::none()->withRule(
    'no-trailing-spaces',
    options: new NoTrailingSpacesOptions(hardBreakSpaces: 2),
);
```

In `alto-markdown.yaml`, the configuration file of the
[command-line tool](https://github.com/altophp/markdown-cli):

```yaml
rules:
  no-trailing-spaces:
    hard-break-spaces: 2
```
