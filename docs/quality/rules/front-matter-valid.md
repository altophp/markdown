<!-- Generated from the rule registry. Do not edit. -->

# front-matter-valid

Markdown lint rule: require front matter that decodes.

Front matter that does not decode breaks site generators, or is silently read as nothing. With a decoder, an exception it throws is reported at the line it names (getParsedLine() of symfony/yaml, or "line N" in its message), else at the opening fence, and a value that is not a mapping at the opening fence. Without one, the rule checks the top-level line structure: each top-level line must be a key ("key: value" in --- front matter, "key = value" or a table header in +++ front matter), YAML lines must not be indented with a tab, and strings and brackets must be closed.

## Example

{.rule-example}
- Reported

  ```markdown
  ---
  title: Guide
  date 2026-01-01
  ---

  # Guide
  ```

  - `3:1` Front matter line is not a "key: value" line.

- Accepted

  ```markdown
  ---
  title: Guide
  ---

  # Guide
  ```

## Options

### `front-matter-decoder`

Type `?Alto\Markdown\Extension\FrontMatter\FrontMatterDecoder`, default `null`.

Decoder that reads the front matter (alto/frontmatter, or any YAML or TOML library). Null checks the line structure only. PHP only.

## Configuration

Enable the rule:

```php
use Alto\Markdown\Lint\LintConfig;

$config = LintConfig::none()->withRule('front-matter-valid');
```

In `alto-markdown.yaml`, the configuration file of the
[command-line tool](https://github.com/altophp/markdown-cli):

```yaml
rules:
  front-matter-valid: true
```
