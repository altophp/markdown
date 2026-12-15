<!-- Generated from the rule registry. Do not edit. -->

# require-closed-code-fence

Markdown lint rule: require fenced code blocks to have a closing fence.

*fixable*{.rule-fixable}

An unclosed fence turns the rest of its container into code: at the top level, the rest of the document. The fix appends the closing fence at the end of the document, where the block already ends, so the rendered output stays the same. Inside a list item or a block quote, the block ends with the container, and the problem is reported without a fix.

## Example

{.rule-example}
- Reported

  ````markdown
  ```php
  echo 'Hello';
  ````

  - `1:1` Fenced code block must have a closing fence.

- Fixed

  ````markdown
  ```php
  echo 'Hello';
  ```
  ````

## Fix

`fix()` applies the rule's fix and returns the document; `toMarkdown()`
writes it back:

```php
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Markdown;

$source = <<<'MD'
```php
echo 'Hello';
MD . "\n";

$config = LintConfig::none()->withRule('require-closed-code-fence');

echo Markdown::gfm()->fromString($source)->fix($config)->toMarkdown();
```

The output is:

````markdown
```php
echo 'Hello';
```
````

## Configuration

Enable the rule:

```php
use Alto\Markdown\Lint\LintConfig;

$config = LintConfig::none()->withRule('require-closed-code-fence');
```

In `alto-markdown.yaml`, the configuration file of the
[command-line tool](https://github.com/altophp/markdown-cli):

```yaml
rules:
  require-closed-code-fence: true
```
