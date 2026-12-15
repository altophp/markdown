# Cross-file links

A document alone cannot tell whether `guide.md` or `guide.md#usage` exists.
Three rules check links to other files when the linter gets a `LinkContext`:

- [no-dead-relative-links](../rules/no-dead-relative-links.md): the file or
  directory exists;
- [no-missing-images](../rules/no-missing-images.md): the image file exists;
- [no-dead-cross-file-anchors](../rules/no-dead-cross-file-anchors.md): the
  heading or HTML anchor exists in the other Markdown file.

They are in `recommended()`. Without a context they report nothing, so
`$document->lint()` keeps working on a single string.

## Lint a project

Given a project with a `README.md` and a `docs/guide.md` that has no `Usage`
heading and no `docs/faq.md`:

```markdown
# Project

Read the [guide](docs/guide.md#usage) and the [FAQ](docs/faq.md).
```

```php
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Lint\Linter;
use Alto\Markdown\Lint\Link\FilesystemLinkTargetResolver;
use Alto\Markdown\Markdown;

$resolver = new FilesystemLinkTargetResolver('/path/to/project');
$linter = new Linter(LintConfig::recommended());

$readme = Markdown::github()->open('/path/to/project/README.md');
$resolver->addDocument($readme->path(), $readme);

$report = $linter->lint($readme, $resolver->context($readme->path()));

foreach ($report as $problem) {
    echo $problem->ruleId.': '.$problem->message."\n";
}
```

```text
no-dead-cross-file-anchors: Link target "docs/guide.md#usage" does not match any heading or HTML anchor in that file.
no-dead-relative-links: Link target "docs/faq.md" does not exist.
```

## How paths resolve

A path resolves from the directory of the document, without its query and
fragment, and percent-decoded. A path ending with `/` names a directory.

The rules skip a path that leaves the project root, and a path or fragment
that holds a template placeholder (`{{`, `{%`, or `${`). A path starting with
`/` resolves from the `root` option of each rule.

## Share the resolver

`FilesystemLinkTargetResolver` remembers every answer: create one per run and
share it between documents.

### Documents in memory

A document passed to `addDocument()` gives its own anchors, so each document
is parsed once. This also checks text that is not on disk yet, such as
standard input or a fixed version.

### Other files

Other Markdown files are read and parsed the first time a link asks for their
anchors.

### Other sources

Implement `LinkTargetResolver` to answer from another source, such as a
virtual file system. `LintRuleMetadata::$crossFile` marks the rules that read
the context.
