<!-- Generated from the rule registry. Do not edit. -->

# no-dead-relative-links

Markdown lint rule: disallow relative links to missing files.

A link without a scheme, such as guide.md or ../src/, must name a file or directory that exists, resolved from the directory of the document. The query and fragment are ignored and the path is percent-decoded. A path starting with / resolves from the root option, relative to the project root; by default it is skipped, since / means the repository on GitHub and the site on a documentation site. When the target does not exist, the extensions option is tried: guide passes when guide.md exists. A link that resolves outside the project root, or whose path holds a template placeholder (\{\{, \{% or $\{), is skipped. A path ending with / names a directory: a file at that path is reported, as GitHub answers it with a 404. The case of each segment must match the name on disk unless `case-sensitive` is false. The rule needs the document path: without it, as for text read from standard input without a file name, it reports nothing.

The rule checks other files: it needs a link context and reports nothing
without one. See [Cross-file links](../linting/cross-file-links.md).

## Example

The project holds `docs/guide.md`, with the headings Guide and Install, and
`assets/logo.png`.

{.rule-example}
- Reported

  ```markdown
  See the [guide](docs/gide.md).
  ```

  - `1:9` Link target "docs/gide.md" does not exist.

- Accepted

  ```markdown
  See the [guide](docs/guide.md).
  ```

## Options

### `root`

Type `?string`, default `null`.

Directory, relative to the project root, that paths starting with / resolve from. Null skips them.

### `extensions`

Type `array`, default `["md","markdown"]`.

Extensions tried, in order, when the target does not exist: guide passes when guide.md exists.

### `ignore`

Type `array`, default `[]`.

Glob patterns of link paths never checked, matched against the path as written; \* also matches /.

### `allow-directories`

Type `bool`, default `true`.

Accept a link to a directory.

### `case-sensitive`

Type `bool`, default `true`.

Require the case of each path segment to match the name on disk, as on Linux and GitHub.

### `html`

Type `bool`, default `true`.

Also check the href of &lt;a&gt; elements in inline HTML and HTML blocks.

## Configuration

Enable the rule with its options:

```php
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Lint\Options\NoDeadRelativeLinksOptions;

$config = LintConfig::none()->withRule(
    'no-dead-relative-links',
    options: new NoDeadRelativeLinksOptions(
        root: null,
        extensions: ['md', 'markdown'],
        ignore: [],
        allowDirectories: true,
        caseSensitive: true,
        html: true,
    ),
);
```

In `alto-markdown.yaml`, the configuration file of the
[command-line tool](https://github.com/altophp/markdown-cli):

```yaml
rules:
  no-dead-relative-links:
    root: null
    extensions: ["md","markdown"]
    ignore: []
    allow-directories: true
    case-sensitive: true
    html: true
```
