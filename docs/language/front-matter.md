# Front matter

Front matter is a metadata block at the very start of a document, between two
`---` or `+++` fences. Alto keeps it as opaque text: it never renders, and it
is decoded only when you ask.

## Recognize front matter

### GitHub

The `github` profile reads any block that opens the document with `---` or
`+++` and closes with the same fence.

### GFM

The `gfm` profile also requires metadata: the first line that is neither
blank nor a `#` comment must be a key. That is `title: Guide` under `---`, or
`title = "Guide"` or `[params]` under `+++`. Any other block keeps its GFM
meaning, as the specification requires: `---`, `Foo`, `---` is a thematic
break and a heading.

### CommonMark

The `commonmark` profile has no front matter. The same bytes keep their
Markdown meaning.

## Read it

`frontMatter()` returns the block, or `null` when the document has none:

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

`content()` returns the text between the fences, `fence()` the fence, and
`text()` the whole block, fences included.

## Decode it

Alto ships no YAML or TOML parser. `decode()` hands the content and the fence
to a decoder you supply, and returns its result. This one reads JSON, which is
also valid YAML:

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

Implement `FrontMatterDecoder` to adapt the YAML or TOML library your
application already uses. Apply its limits and safe-loading options inside
the decoder.

### Errors

Decoder exceptions propagate unchanged, and decoding leaves the document as it
was.

## Change it

`replaceContent()` rewrites the content and keeps the fences:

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

## Lint it

Six rules check front matter: [front-matter-valid](../quality/rules/front-matter-valid.md),
[front-matter-no-duplicate-keys](../quality/rules/front-matter-no-duplicate-keys.md),
[front-matter-required-keys](../quality/rules/front-matter-required-keys.md),
[front-matter-allowed-keys](../quality/rules/front-matter-allowed-keys.md),
[front-matter-key-style](../quality/rules/front-matter-key-style.md), and
[front-matter-title-matches-h1](../quality/rules/front-matter-title-matches-h1.md).
