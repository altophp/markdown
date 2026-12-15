<!-- Generated from the rule registry. Do not edit. -->

# no-dead-anchor

Markdown lint rule: disallow fragment links to missing headings or HTML anchors.

A fragment link (#section) must match the GitHub anchor of a heading in the same document, or an HTML anchor: the id attribute of any element, or the name attribute of an &lt;a&gt; element. Heading anchors follow GitHub: lowercase, punctuation removed, each space turned into a hyphen, duplicates suffixed with -1, -2. The empty fragment (#) is left to [`no-empty-links`](no-empty-links.md), and a fragment holding a template placeholder (\{\{, \{% or $\{) is skipped. Fragments match without case by default, as on GitHub, where #Usage reaches the usage heading; set `ignore-case` to false to match with case.

## Example

{.rule-example}
- Reported

  ```markdown
  # Guide

  See [usage](#usage).
  ```

  - `3:5` Link target "#usage" does not match any heading or HTML anchor.

- Accepted

  ```markdown
  # Guide

  ## Usage

  See [usage](#usage).
  ```

## Options

### `allow`

Type `array`, default `["top"]`.

Fragments always accepted, such as top, which browsers resolve to the top of the page.

### `html-anchors`

Type `bool`, default `true`.

Count HTML id attributes, and name attributes of &lt;a&gt; elements, as targets.

### `ignore-case`

Type `bool`, default `true`.

Compare fragments without case. False matches them with case, as a browser matches a plain id.

### `html`

Type `bool`, default `true`.

Also check the href of &lt;a&gt; elements in inline HTML and HTML blocks.

## Configuration

Enable the rule with its options:

```php
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Lint\Options\NoDeadAnchorOptions;

$config = LintConfig::none()->withRule(
    'no-dead-anchor',
    options: new NoDeadAnchorOptions(
        allow: ['top'],
        htmlAnchors: true,
        ignoreCase: true,
        html: true,
    ),
);
```

In `alto-markdown.yaml`, the configuration file of the
[command-line tool](https://github.com/altophp/markdown-cli):

```yaml
rules:
  no-dead-anchor:
    allow: ["top"]
    html-anchors: true
    ignore-case: true
    html: true
```
