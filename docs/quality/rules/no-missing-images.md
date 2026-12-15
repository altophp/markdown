<!-- Generated from the rule registry. Do not edit. -->

# no-missing-images

Markdown lint rule: disallow images whose local file is missing.

An image source without a scheme, such as logo.png or ../assets/logo.svg, must name a file that exists, resolved from the directory of the document as [`no-dead-relative-links`](no-dead-relative-links.md) resolves links. Sources starting with / follow the root option, and are skipped by default. A source ending with / names no image and is reported. The rule needs the document path: without it, it reports nothing.

The rule checks other files: it needs a link context and reports nothing
without one. See [Cross-file links](../linting/cross-file-links.md).

## Example

The project holds `docs/guide.md`, with the headings Guide and Install, and
`assets/logo.png`.

{.rule-example}
- Reported

  ```markdown
  ![Project logo](assets/logo.svg)
  ```

  - `1:1` Image "assets/logo.svg" does not exist.

- Accepted

  ```markdown
  ![Project logo](assets/logo.png)
  ```

## Options

### `root`

Type `?string`, default `null`.

Directory, relative to the project root, that sources starting with / resolve from. Null skips them.

### `ignore`

Type `array`, default `[]`.

Glob patterns of image paths never checked, matched against the path as written; \* also matches /.

### `case-sensitive`

Type `bool`, default `true`.

Require the case of each path segment to match the name on disk, as on Linux and GitHub.

### `html`

Type `bool`, default `true`.

Also check the src of &lt;img&gt; and &lt;source&gt; elements in inline HTML and HTML blocks.

## Configuration

Enable the rule with its options:

```php
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Lint\Options\NoMissingImagesOptions;

$config = LintConfig::none()->withRule(
    'no-missing-images',
    options: new NoMissingImagesOptions(
        root: null,
        ignore: [],
        caseSensitive: true,
        html: true,
    ),
);
```

In `alto-markdown.yaml`, the configuration file of the
[command-line tool](https://github.com/altophp/markdown-cli):

```yaml
rules:
  no-missing-images:
    root: null
    ignore: []
    case-sensitive: true
    html: true
```
