# Cross-file links

A document alone cannot tell whether `guide.md` or `guide.md#usage` exists, so
three rules check links to other files when the linter gets a `LinkContext`:

- [no-dead-relative-links](../rules/no-dead-relative-links.md): the file or
  directory exists;
- [no-missing-images](../rules/no-missing-images.md): the image file exists;
- [no-dead-cross-file-anchors](../rules/no-dead-cross-file-anchors.md): the
  heading or HTML anchor exists in the other Markdown file.

All three are in `recommended()`. `$document->lint()` passes no context, so
there they report nothing and a single string still lints cleanly. To run
them, call `Linter::lint()` with the context of the document.

## Lint a project

This example writes a project with a `README.md` and a `docs/guide.md` that
has no `Usage` heading, then lints the README:

```php
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Lint\Linter;
use Alto\Markdown\Lint\Link\FilesystemLinkTargetResolver;
use Alto\Markdown\Markdown;

$root = sys_get_temp_dir().'/cross-file-'.bin2hex(random_bytes(4));
mkdir($root.'/docs', 0o777, true);
file_put_contents($root.'/docs/guide.md', "# Guide\n\n## Install\n");
file_put_contents(
    $root.'/README.md',
    "# Project\n\nRead the [guide](docs/guide.md#usage) and the [FAQ](docs/faq.md).\n",
);

$resolver = new FilesystemLinkTargetResolver($root);
$linter = new Linter(LintConfig::recommended());

$readme = Markdown::github()->open($root.'/README.md');
$report = $linter->lint($readme, $resolver->context($readme->path()));

foreach ($report as $problem) {
    echo $problem->ruleId.': '.$problem->message."\n";
}
```

```text
no-dead-cross-file-anchors: Link target "docs/guide.md#usage" does not match any heading or HTML anchor in that file.
no-dead-relative-links: Link target "docs/faq.md" does not exist.
```

- `new FilesystemLinkTargetResolver(string $root, ?MarkdownFactory $markdown = null)`
  answers from the files under `$root`, an absolute path. It parses other
  Markdown files with the given factory, or with the GFM profile.
- `context(string $documentPath): LinkContext` gives the context of one
  document, by absolute path.
- `Linter::lint(MarkdownDocument $document, ?LinkContext $links = null): LintReport`
  runs the config on the document.

## How paths resolve

A path resolves from the directory of the document, without its query and
fragment, and percent-decoded. A path ending with `/` names a directory.

The rules skip a path that leaves the project root, and a path or fragment
that holds a template placeholder (`{{`, `{%`, or `${`). A path starting with
`/` resolves from the `root` option of each rule, and the default `null`
skips such paths.

## Share the resolver

`FilesystemLinkTargetResolver` remembers every answer: create one per run and
share it between documents.

- Other Markdown files are read and parsed the first time a link asks for
  their anchors.
- `addDocument(string $path, MarkdownDocument $document)` registers a document
  you hold in memory, so it is parsed once. It also lets you check text that
  lives only in memory, such as standard input or a fixed version.

```php
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Lint\Linter;
use Alto\Markdown\Lint\Link\FilesystemLinkTargetResolver;
use Alto\Markdown\Markdown;

$root = sys_get_temp_dir().'/cross-file-'.bin2hex(random_bytes(4));
mkdir($root);
file_put_contents($root.'/README.md', "# Project\n\nRead the [guide](guide.md#usage).\n");

$resolver = new FilesystemLinkTargetResolver($root);
$guide = Markdown::github()->fromString("# Guide\n\n## Usage\n");
$resolver->addDocument($root.'/guide.md', $guide);

$readme = Markdown::github()->open($root.'/README.md');
$report = new Linter(LintConfig::recommended())->lint($readme, $resolver->context($readme->path()));

var_dump($report->isClean());
```

```text
bool(true)
```

### Other sources

Implement `LinkTargetResolver`, from `Alto\Markdown\Lint\Link`, to answer from
another source, such as a virtual file system. `LintRuleMetadata::$crossFile`
marks the rules that read the context.

A `DeferringLinkTargetResolver` can queue an `AnchorCheck` by returning
`true` from `defer()`. Each check carries the path of the document containing
the link in `$check->documentPath` and the linked file in `$check->target`.
When the target's anchors are available, call `$check->problemFor($anchors)`.
Report any problem against the linking document. Deferred results are
separate from the counts and problems in the original `LintReport`.

Next, [Reports](reports.md) turns the byte ranges of a report into lines and
columns.
