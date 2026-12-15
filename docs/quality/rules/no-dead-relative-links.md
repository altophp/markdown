<!-- Generated from the rule registry. Do not edit. -->

# no-dead-relative-links

Markdown lint rule: disallow relative links to missing files.

A link without a scheme, such as guide.md or ../src/, must name a file or directory that exists, resolved from the directory of the document. The query and fragment are ignored and the path is percent-decoded. A path starting with / resolves from the `root` option, relative to the project root; by default it is skipped, since / means the repository on GitHub and the site on a documentation site. When the target does not exist, the `extensions` option is tried: guide passes when guide.md exists. A link that resolves outside the project root, or whose path holds a template placeholder (\{\{, \{% or $\{), is skipped. A path ending with / names a directory: a file at that path is reported, as GitHub answers it with a 404. The case of each segment must match the name on disk unless `case-sensitive` is false. The rule needs the document path: without it, as for text read from standard input without a file name, it reports nothing.

The rule checks other files, so it reports only when the linter gets a link
context: see [Cross-file links](../linting/cross-file-links.md).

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

## Lint

`Linter::lint()` takes the link context that `FilesystemLinkTargetResolver`
builds for the document. This example writes a small project first:

```php
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Lint\Linter;
use Alto\Markdown\Lint\Link\FilesystemLinkTargetResolver;
use Alto\Markdown\Markdown;

$root = sys_get_temp_dir().'/rule-example-'.bin2hex(random_bytes(4));
mkdir($root.'/docs', 0o777, true);
mkdir($root.'/assets');
file_put_contents($root.'/docs/guide.md', "# Guide\n\n## Install\n");
file_put_contents($root.'/assets/logo.png', "png");
file_put_contents($root.'/README.md', <<<'MD'
See the [guide](docs/gide.md).
MD . "\n");

$config = LintConfig::none()->withRule('no-dead-relative-links');
$document = Markdown::gfm()->open($root.'/README.md');
$resolver = new FilesystemLinkTargetResolver($root);
$report = new Linter($config)->lint($document, $resolver->context($document->path()));

foreach ($report->toArray()['problems'] as $problem) {
    echo $problem['line'].':'.$problem['column'].' '.$problem['message']."\n";
}
```

The output is:

```text
1:9 Link target "docs/gide.md" does not exist.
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

The PHP example above enables the rule. The same configuration in
`alto-markdown.yaml`, the configuration file of the
[command-line tool](https://github.com/altophp/markdown-cli), reads:

```yaml
rules:
  no-dead-relative-links: true
```
