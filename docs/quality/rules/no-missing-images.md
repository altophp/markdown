<!-- Generated from the rule registry. Do not edit. -->

# no-missing-images

Markdown lint rule: disallow images whose local file is missing.

An image source without a scheme, such as logo.png or ../assets/logo.svg, must name a file that exists, resolved from the directory of the document as [`no-dead-relative-links`](no-dead-relative-links.md) resolves links. Sources starting with / follow the `root` option, and are skipped by default. A source ending with / names no image and is reported. The rule needs the document path: without it, it reports nothing.

The rule checks other files, so it reports only when the linter gets a link
context: see [Cross-file links](../linting/cross-file-links.md).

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
![Project logo](assets/logo.svg)
MD . "\n");

$config = LintConfig::none()->withRule('no-missing-images');
$document = Markdown::gfm()->open($root.'/README.md');
$resolver = new FilesystemLinkTargetResolver($root);
$report = new Linter($config)->lint($document, $resolver->context($document->path()));

foreach ($report->toArray()['problems'] as $problem) {
    echo $problem['line'].':'.$problem['column'].' '.$problem['message']."\n";
}
```

The output is:

```text
1:1 Image "assets/logo.svg" does not exist.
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

The PHP example above enables the rule. The same configuration in
`alto-markdown.yaml`, the configuration file of the
[command-line tool](https://github.com/altophp/markdown-cli), reads:

```yaml
rules:
  no-missing-images: true
```
