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

`fix()` applies the fix and returns the document, and `toMarkdown()` returns
its source:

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

The PHP example above enables the rule. The same configuration in
`alto-markdown.yaml`, the configuration file of the
[command-line tool](https://github.com/altophp/markdown-cli), reads:

```yaml
rules:
  prefer-fenced-code-blocks: true
```
