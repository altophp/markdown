# Front matter

Front matter is a metadata block at the very start of a document, between two
`---` or `+++` fences. Alto keeps it as opaque text: it never renders, and it
is decoded only when you ask.

```php
use Alto\Markdown\Markdown;

$document = Markdown::github()->fromString(<<<'MD'
---
title: Guide
tags: [php, markdown]
---

# Guide
MD);

$frontMatter = $document->frontMatter();

echo $frontMatter?->fence()."\n";
echo $frontMatter?->content();
```

```text
---
title: Guide
tags: [php, markdown]
```

`frontMatter()` returns `null` when the profile skips front matter or the
document has none, and an `Alto\Markdown\Node\FrontMatter` otherwise. Its readers all return
a `string`:

- `content()`: the text between the fences.
- `fence()`: `---` or `+++`.
- `text()`: the whole block, fences included.

## Recognize front matter

The block must open on the first line of the document. A leading blank line
turns it into ordinary Markdown, while a UTF-8 BOM and CRLF line endings are
accepted. YAML's `...` never closes the block: the closing
fence repeats the opening one.

### GitHub

The `github` profile reads any block that opens the document with `---` or
`+++` and closes with the same fence.

### GFM

The `gfm` profile also requires metadata: the first line that is neither
blank nor a `#` comment must be a key. That is `title: Guide` under `---`, or
`title = "Guide"` or `[params]` under `+++`. Any other block keeps its GFM
meaning, so `---`, `Foo`, `---` stays a thematic break and a heading.

### CommonMark

The `commonmark` profile reads the same bytes as Markdown: a thematic break
and a setext heading.

## Decode it

Alto ships without a YAML or TOML parser: `decode()` hands the content and the
fence to a decoder you supply, and returns its result as `mixed`. This one
reads JSON, which is also valid YAML:

```php
use Alto\Markdown\Extension\FrontMatter\CallbackFrontMatterDecoder;
use Alto\Markdown\Markdown;

$decoder = new CallbackFrontMatterDecoder(
    static function (string $content, string $fence): array {
        if ('---' !== $fence) {
            throw new \DomainException('Expected YAML-compatible front matter.');
        }

        $value = json_decode($content, true, flags: JSON_THROW_ON_ERROR);

        return is_array($value) ? $value : [];
    },
);

$document = Markdown::github()->fromString(<<<'MD'
---
{"title": "Guide", "draft": false}
---

# Guide
MD);

var_dump($document->frontMatter()?->decode($decoder));
```

```text
array(2) {
  ["title"]=>
  string(5) "Guide"
  ["draft"]=>
  bool(false)
}
```

### Use your own library

Implement `Alto\Markdown\Extension\FrontMatter\FrontMatterDecoder` and its
single method `decode(string $content, string $fence): mixed` to adapt the
YAML or TOML library your application uses. Apply its limits and safe-loading
options inside the decoder.

### Custom decoder behavior

Exceptions thrown by the decoder reach your code unchanged, and the document
keeps its content.

## Replace it

`replaceContent(string $content)` rewrites the text between the fences, keeps
both fences, and returns the `FrontMatter` handle:

```php
use Alto\Markdown\Markdown;

$document = Markdown::github()->fromString(
    "---\ntitle: Guide\n---\n\n# Guide\n",
);

$document->frontMatter()?->replaceContent("title: User guide\n");

echo $document->toMarkdown();
```

```markdown
---
title: User guide
---

# Guide
```

- A missing final newline is added for you.
- Content with a line equal to the fence throws
  `Alto\Markdown\Exception\InvalidMarkdownArgumentException`.
- Moving, cloning, wrapping, or replacing the block through the generic
  [block operations](../editing/rearrange.md) throws the same exception.
- Inserting a new `---` block at the start of a document throws it too: Alto
  creates no front matter by insertion.

## Lint it

Six rules check front matter: [front-matter-valid](../quality/rules/front-matter-valid.md),
[front-matter-no-duplicate-keys](../quality/rules/front-matter-no-duplicate-keys.md),
[front-matter-required-keys](../quality/rules/front-matter-required-keys.md),
[front-matter-allowed-keys](../quality/rules/front-matter-allowed-keys.md),
[front-matter-key-style](../quality/rules/front-matter-key-style.md), and
[front-matter-title-matches-h1](../quality/rules/front-matter-title-matches-h1.md).

Continue with [Compliance](compliance.md).
