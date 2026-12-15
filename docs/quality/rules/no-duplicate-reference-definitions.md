<!-- Generated from the rule registry. Do not edit. -->

# no-duplicate-reference-definitions

Markdown lint rule: disallow a link reference definition whose label is already defined.

*fixable*{.rule-fixable}

CommonMark keeps the first definition of a label and ignores the later ones, so a link may not go where the later definition says. Labels match without case and with inner whitespace collapsed. Repeated comment definitions (\[//\]: # (comment)) are skipped. The fix removes the later definition when the lines around it parse the same without it.

## Example

{.rule-example}
- Reported

  ```markdown
  Read the [guide].

  [guide]: https://example.com/guide
  [Guide]: https://example.com/old-guide
  ```

  - `4:1` Link reference definition "guide" is already defined on line 3; this one is ignored.

- Fixed

  ```markdown
  Read the [guide].

  [guide]: https://example.com/guide
  ```

## Fix

`fix()` applies the rule's fix and returns the document; `toMarkdown()`
writes it back:

```php
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Markdown;

$source = <<<'MD'
Read the [guide].

[guide]: https://example.com/guide
[Guide]: https://example.com/old-guide
MD . "\n";

$config = LintConfig::none()->withRule('no-duplicate-reference-definitions');

echo Markdown::gfm()->fromString($source)->fix($config)->toMarkdown();
```

The output is:

```markdown
Read the [guide].

[guide]: https://example.com/guide
```

## Configuration

Enable the rule:

```php
use Alto\Markdown\Lint\LintConfig;

$config = LintConfig::none()->withRule('no-duplicate-reference-definitions');
```

In `alto-markdown.yaml`, the configuration file of the
[command-line tool](https://github.com/altophp/markdown-cli):

```yaml
rules:
  no-duplicate-reference-definitions: true
```
