<!-- Generated from the rule registry. Do not edit. -->

# max-heading-length

Markdown lint rule: limit the length of heading text.

Long headings make long anchors and crowd tables of contents. The length is the one of the rendered text, in Unicode code points: markers, emphasis delimiters and link destinations do not count. `per-level` sets another maximum for some levels.

## Example

{.rule-example}
- Reported

  ```markdown
  # How to install, configure and run the application on every supported platform
  ```

  - `1:1` Heading is 77 characters long, more than 60.

- Accepted

  ```markdown
  # Installation
  ```

## Options

### `max`

Type `int`, default `60`.

Longest heading text accepted, in code points.

### `per-level`

Type `array`, default `[]`.

Longest heading text accepted for some levels, keyed by level, such as \{"1": 50}.

## Configuration

Enable the rule with its options:

```php
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Lint\Options\MaxHeadingLengthOptions;

$config = LintConfig::none()->withRule(
    'max-heading-length',
    options: new MaxHeadingLengthOptions(
        max: 60,
        perLevel: [],
    ),
);
```

In `alto-markdown.yaml`, the configuration file of the
[command-line tool](https://github.com/altophp/markdown-cli):

```yaml
rules:
  max-heading-length:
    max: 60
    per-level: []
```
