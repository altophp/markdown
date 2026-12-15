<!-- Generated from the rule registry. Do not edit. -->

# no-bare-urls

Markdown lint rule: require bare URLs to be explicit links.

*fixable*{.rule-fixable}

In the gfm and github profiles, a bare URL (www., http://, https://, ftp:// or an e-mail address) is an extended autolink: GFM renderers show a link, CommonMark renderers show plain text. The rule reports these URLs so the link survives any renderer. The commonmark profile does not recognize bare URLs, so the rule reports nothing there. The fix writes an angle-bracket autolink, or an inline link for a www. address or an e-mail address that CommonMark autolinks reject, so the rendered link stays the same.

## Example

{.rule-example}
- Reported

  ```markdown
  See https://example.com
  ```

  - `1:5` Bare URL should be an explicit link.

- Fixed

  ```markdown
  See <https://example.com>
  ```

## Fix

`fix()` applies the rule's fix and returns the document; `toMarkdown()`
writes it back:

```php
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Markdown;

$source = <<<'MD'
See https://example.com
MD . "\n";

$config = LintConfig::none()->withRule('no-bare-urls');

echo Markdown::gfm()->fromString($source)->fix($config)->toMarkdown();
```

The output is:

```markdown
See <https://example.com>
```

## Configuration

Enable the rule:

```php
use Alto\Markdown\Lint\LintConfig;

$config = LintConfig::none()->withRule('no-bare-urls');
```

In `alto-markdown.yaml`, the configuration file of the
[command-line tool](https://github.com/altophp/markdown-cli):

```yaml
rules:
  no-bare-urls: true
```
