<!-- Generated from the rule registry. Do not edit. -->

# no-undefined-references

Markdown lint rule: disallow references to undefined link labels.

A full reference \[text\]\[label\] or a collapsed reference \[label\]\[\] whose label has no link reference definition is not a link: it renders as the bracketed text. Labels match as in CommonMark, without case and with inner whitespace collapsed. The shortcut form \[label\] is checked only with `shortcut-syntax`, because brackets around plain words are common in prose. Brackets in code spans, autolinks and HTML are skipped, and so are footnote labels (^note).

## Example

{.rule-example}
- Reported

  ```markdown
  Read the [guide][docs].
  ```

  - `1:10` Reference "docs" is not defined.

- Accepted

  ```markdown
  Read the [guide][docs].

  [docs]: https://example.com/docs
  ```

## Options

### `shortcut-syntax`

Type `bool`, default `false`.

Also check the shortcut form \[label\].

### `ignored-labels`

Type `array`, default `["x"]`.

Labels never reported, such as x for a task list marker written outside a list.

## Configuration

Enable the rule with its options:

```php
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Lint\Options\NoUndefinedReferencesOptions;

$config = LintConfig::none()->withRule(
    'no-undefined-references',
    options: new NoUndefinedReferencesOptions(
        shortcutSyntax: false,
        ignoredLabels: ['x'],
    ),
);
```

In `alto-markdown.yaml`, the configuration file of the
[command-line tool](https://github.com/altophp/markdown-cli):

```yaml
rules:
  no-undefined-references:
    shortcut-syntax: false
    ignored-labels: ["x"]
```
