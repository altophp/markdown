<!-- Generated from the rule registry. Do not edit. -->

# no-dead-cross-file-anchors

Markdown lint rule: disallow links to missing headings or HTML anchors of another Markdown file.

A link such as guide.md#usage must match a heading anchor or an HTML anchor of guide.md, read as [`no-dead-anchor`](no-dead-anchor.md) reads the current document, with the same `allow`, `html-anchors` and `ignore-case` options. The target resolves as for [`no-dead-relative-links`](no-dead-relative-links.md), its .md extension omitted or not. A missing file is left to [`no-dead-relative-links`](no-dead-relative-links.md). A file that is not Markdown, a link with a query (guide.md?plain=1#L10) or ending with /, and a fragment holding a template placeholder are skipped. Documents linted together are parsed once. The rule needs the document path: without it, it reports nothing.

The rule checks other files, so it reports only when the linter gets a link
context: see [Cross-file links](../linting/cross-file-links.md).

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
See [installation](docs/guide.md#instal).
MD . "\n");

$config = LintConfig::none()->withRule('no-dead-cross-file-anchors');
$document = Markdown::gfm()->open($root.'/README.md');
$resolver = new FilesystemLinkTargetResolver($root);
$report = new Linter($config)->lint($document, $resolver->context($document->path()));

foreach ($report->toArray()['problems'] as $problem) {
    echo $problem['line'].':'.$problem['column'].' '.$problem['message']."\n";
}
```

The output is:

```text
1:5 Link target "docs/guide.md#instal" does not match any heading or HTML anchor in that file.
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

The PHP example above enables the rule. The same configuration in
`alto-markdown.yaml`, the configuration file of the
[command-line tool](https://github.com/altophp/markdown-cli), reads:

```yaml
rules:
  no-dead-cross-file-anchors: true
```
