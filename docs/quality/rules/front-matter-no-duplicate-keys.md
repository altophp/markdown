<!-- Generated from the rule registry. Do not edit. -->

# front-matter-no-duplicate-keys

Markdown lint rule: disallow top-level front matter keys defined twice.

*fixable*{.rule-fixable}

Decoders disagree on a repeated key: some keep the last value without a warning, others such as symfony/yaml reject the block, and TOML forbids it. The rule scans the raw block and reports each later definition of a top-level key. The fix removes a later line that repeats the same key with the same one-line value; when the values differ, only the author knows which one is right, and the problem is reported without a fix.

## Example

{.rule-example}
- Reported

  ```markdown
  ---
  title: Guide
  title: Guide
  ---
  ```

  - `3:1` Front matter key "title" is already defined on line 2.

- Fixed

  ```markdown
  ---
  title: Guide
  ---
  ```

## Fix

`fix()` applies the fix and returns the document, and `toMarkdown()` returns
its source:

```php
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Markdown;

$source = <<<'MD'
---
title: Guide
title: Guide
---
MD . "\n";

$config = LintConfig::none()->withRule('front-matter-no-duplicate-keys');

echo Markdown::gfm()->fromString($source)->fix($config)->toMarkdown();
```

The output is:

```markdown
---
title: Guide
---
```

## Configuration

The PHP example above enables the rule. The same configuration in
`alto-markdown.yaml`, the configuration file of the
[command-line tool](https://github.com/altophp/markdown-cli), reads:

```yaml
rules:
  front-matter-no-duplicate-keys: true
```
