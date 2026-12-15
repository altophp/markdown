<!-- Generated from the rule registry. Do not edit. -->

# no-empty-links

Markdown lint rule: disallow links and images with empty destinations.

A link without a destination, or with a lone "#", points at the current page. An image without a source shows nothing.

## Example

{.rule-example}
- Reported

  ```markdown
  [Documentation]()
  ```

  - `1:1` Link destination must not be empty.

- Accepted

  ```markdown
  [Documentation](https://example.com/docs)
  ```

## Configuration

Enable the rule:

```php
use Alto\Markdown\Lint\LintConfig;

$config = LintConfig::none()->withRule('no-empty-links');
```

In `alto-markdown.yaml`, the configuration file of the
[command-line tool](https://github.com/altophp/markdown-cli):

```yaml
rules:
  no-empty-links: true
```
