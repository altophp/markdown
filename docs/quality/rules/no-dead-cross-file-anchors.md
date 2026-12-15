<!-- Generated from the rule registry. Do not edit. -->

# no-dead-cross-file-anchors

Markdown lint rule: disallow links to missing headings or HTML anchors of another Markdown file.

A link such as guide.md#usage must match a heading anchor or an HTML anchor of guide.md, read as [`no-dead-anchor`](no-dead-anchor.md) reads the current document, with the same allow, `html-anchors` and `ignore-case` options. The target resolves as for [`no-dead-relative-links`](no-dead-relative-links.md), its .md extension omitted or not. A missing file is left to [`no-dead-relative-links`](no-dead-relative-links.md). A file that is not Markdown, a link with a query (guide.md?plain=1#L10) or ending with /, and a fragment holding a template placeholder are skipped. Documents linted together are parsed once. The rule needs the document path: without it, it reports nothing.

The rule checks other files: it needs a link context and reports nothing
without one. See [Cross-file links](../linting/cross-file-links.md).

## Example

The project holds `docs/guide.md`, with the headings Guide and Install, and
`assets/logo.png`.

{.rule-example}
- Reported

  ```markdown
  See [installation](docs/guide.md#instal).
  ```

  - `1:5` Link target "docs/guide.md#instal" does not match any heading or HTML anchor in that file.

- Accepted

  ```markdown
  See [installation](docs/guide.md#install).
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

### `root`

Type `?string`, default `null`.

Directory, relative to the project root, that paths starting with / resolve from. Null skips them.

### `html`

Type `bool`, default `true`.

Also check the href of &lt;a&gt; elements in inline HTML and HTML blocks.

## Configuration

Enable the rule with its options:

```php
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Lint\Options\NoDeadCrossFileAnchorsOptions;

$config = LintConfig::none()->withRule(
    'no-dead-cross-file-anchors',
    options: new NoDeadCrossFileAnchorsOptions(
        allow: ['top'],
        htmlAnchors: true,
        ignoreCase: true,
        root: null,
        html: true,
    ),
);
```

In `alto-markdown.yaml`, the configuration file of the
[command-line tool](https://github.com/altophp/markdown-cli):

```yaml
rules:
  no-dead-cross-file-anchors:
    allow: ["top"]
    html-anchors: true
    ignore-case: true
    root: null
    html: true
```
