# Formatting

Formatting rewrites Markdown syntax into one consistent style. Paragraphs are
rewrapped at 80 characters unless you set `wrapWidth: 0`, and code, raw HTML, inline code, and
front matter keep their bytes.

```php
use Alto\Markdown\Markdown;

$document = Markdown::github()->fromString("* One\n* Two");

$document->format();

echo $document->toMarkdown();
```

```markdown
- One
- Two
```

## Passes and style

`format(?MarkdownStyle $style = null): MarkdownDocument` runs twelve built-in
passes, then the passes of the extensions in the profile. Each pass reads its
choices from a `MarkdownStyle`; without one, `format()` uses
`new MarkdownStyle()`, whose defaults are listed in [Style](formatting/style.md).
It changes the document in place and returns the same object.

A pass changes the source only when the document keeps its meaning. It skips
list boundaries that could merge, nested table delimiters without a safe
source prefix, and multiline reference definitions.

Formatting is idempotent: a second `format()` with the same style returns the
same bytes.

## Choose a style

Pass a `MarkdownStyle` with the options you change:

```php
use Alto\Markdown\Markdown;
use Alto\Markdown\Render\MarkdownStyle;

$document = Markdown::github()->fromString("- One\n- Two\n");

$document->format(new MarkdownStyle(bulletMarker: '*'));

echo $document->toMarkdown();
```

```markdown
* One
* Two
```

`diff()->toUnifiedString()` shows the changes before you save, as
[Fixing](fixing.md#preview-the-changes) shows.

## Fix or format

Five lint rules and five passes cover the same ground:

- `no-trailing-spaces`: rule and pass;
- `final-newline`: rule and pass;
- `no-multiple-blank-lines`: rule, and the `blank-lines` pass;
- `list-marker-style`: rule, and the `bullet-marker` pass;
- `code-fence-info-spacing`: rule, and the `fence-info-spacing` pass.

Use [`fix()`](fixing.md) to repair what the enabled rules report and keep
every other choice of the author. Use `format()` to impose one style on the
whole source. When you run both, give them the same choices: the
`list-marker-style` rule expects the first marker of the document, while the
`bullet-marker` pass writes `bulletMarker`.

## After formatting

`format()` includes pending edits. You can render, query and
[lint the result](fixing.md#lint-again-after-a-fix) on the same document.
If formatting changed the source, fetch [node handles](../documents/nodes.md#handle-lifetimes)
again. The changes stay in memory until you save the file.

## Go further

- [Style](formatting/style.md): choose markers, table layout, and passes.
- [Passes](formatting/passes.md): what each pass changes.
- [Custom passes](formatting/custom-passes.md): add a pass from an extension.

To render normalized Markdown and keep the document as it is, see
[Markdown](../conversion/markdown.md).
