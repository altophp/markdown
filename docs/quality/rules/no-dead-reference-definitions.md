<!-- Generated from the rule registry. Do not edit. -->

# no-dead-reference-definitions

Markdown lint rule: disallow unused link reference definitions.

*fixable*{.rule-fixable}

A link reference definition that no link uses is dead content, often left behind by an edit. A definition whose destination is # is the comment idiom (\[//\]: # (comment)) and is skipped unless `ignore-comments` is false. The fix removes a top-level definition when the lines around it parse the same without it.

## Example

{.rule-example}
- Reported

  ```markdown
  Read the guide.

  [guide]: https://example.com/guide
  ```

  - `3:1` Link reference definition "guide" is not used.

- Fixed

  ```markdown
  Read the guide.
  ```

## Fix

`fix()` applies the rule's fix and returns the document; `toMarkdown()`
writes it back:

```php
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Markdown;

$source = <<<'MD'
Read the guide.

[guide]: https://example.com/guide
MD . "\n";

$config = LintConfig::none()->withRule('no-dead-reference-definitions');

echo Markdown::gfm()->fromString($source)->fix($config)->toMarkdown();
```

The output is:

```markdown
Read the guide.
```

## Options

### `ignore-comments`

Type `bool`, default `true`.

Skip definitions whose destination is #, the comment idiom.

## Configuration

Enable the rule with its options:

```php
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Lint\Options\NoDeadReferenceDefinitionsOptions;

$config = LintConfig::none()->withRule(
    'no-dead-reference-definitions',
    options: new NoDeadReferenceDefinitionsOptions(ignoreComments: true),
);
```

In `alto-markdown.yaml`, the configuration file of the
[command-line tool](https://github.com/altophp/markdown-cli):

```yaml
rules:
  no-dead-reference-definitions:
    ignore-comments: true
```
