<!-- Generated from the rule registry. Do not edit. -->

# prefer-fenced-code-blocks

Markdown lint rule: prefer fenced code blocks over indented code blocks.

*fixable*{.rule-fixable}

Indented code blocks cannot declare a language and are easy to create by accident. The fix rewrites a top-level block as a fenced block, with a fence longer than any backtick run in the code. It writes the `default-language` of [`require-code-block-language`](require-code-block-language.md) when that rule is enabled with one. Blocks in lists and block quotes are reported without a fix.

## Example

{.rule-example}
- Reported

  ```markdown
  Run:

      composer install
  ```

  - `3:1` Prefer fenced code blocks over indented code blocks.

- Fixed

  ````markdown
  Run:

  ```
  composer install
  ```
  ````

## Fix

`fix()` applies the rule's fix and returns the document; `toMarkdown()`
writes it back:

```php
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Markdown;

$source = <<<'MD'
Run:

    composer install
MD . "\n";

$config = LintConfig::none()->withRule('prefer-fenced-code-blocks');

echo Markdown::gfm()->fromString($source)->fix($config)->toMarkdown();
```

The output is:

````markdown
Run:

```
composer install
```
````

## Configuration

Enable the rule:

```php
use Alto\Markdown\Lint\LintConfig;

$config = LintConfig::none()->withRule('prefer-fenced-code-blocks');
```

In `alto-markdown.yaml`, the configuration file of the
[command-line tool](https://github.com/altophp/markdown-cli):

```yaml
rules:
  prefer-fenced-code-blocks: true
```
