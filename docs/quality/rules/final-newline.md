<!-- Generated from the rule registry. Do not edit. -->

# final-newline

Markdown lint rule: require exactly one final newline.

*fixable*{.rule-fixable}

POSIX tools and most editors expect a text file to end with a line ending, and empty lines after it are noise. The fix adds the missing line ending or removes the extra empty lines; a last line of only spaces and tabs is removed rather than ended.

## Example

{.rule-example}
- Reported

  ```markdown
  Some text
  ```

  - `1:10` Document must end with a newline.

- Fixed

  ```markdown
  Some text
  ```

## Fix

`fix()` applies the fix and returns the document, and `toMarkdown()` returns
its source:

```php
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Markdown;

$source = <<<'MD'
Some text
MD;

$config = LintConfig::none()->withRule('final-newline');

echo Markdown::gfm()->fromString($source)->fix($config)->toMarkdown();
```

The output is:

```markdown
Some text
```

## Configuration

The PHP example above enables the rule. The same configuration in
`alto-markdown.yaml`, the configuration file of the
[command-line tool](https://github.com/altophp/markdown-cli), reads:

```yaml
rules:
  final-newline: true
```
