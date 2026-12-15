<!-- Generated from the rule registry. Do not edit. -->

# code-fence-info-spacing

Markdown lint rule: disallow whitespace before a code fence info string.

*fixable*{.rule-fixable}

The info string should follow the opening fence directly. The fix removes the whitespace.

## Example

{.rule-example}
- Reported

  ````markdown
  ``` php
  echo 'Hello';
  ```
  ````

  - `1:4` Code fence info string must follow the marker without whitespace.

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
``` php
echo 'Hello';
```
MD . "\n";

$config = LintConfig::none()->withRule('code-fence-info-spacing');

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

$config = LintConfig::none()->withRule('code-fence-info-spacing');
```

In `alto-markdown.yaml`, the configuration file of the
[command-line tool](https://github.com/altophp/markdown-cli):

```yaml
rules:
  code-fence-info-spacing: true
```
