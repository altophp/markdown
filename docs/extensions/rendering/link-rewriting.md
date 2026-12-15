# Link rewriting

`LinkRewriterExtension` changes link, image, and autolink destinations while
rendering HTML, and keeps the Markdown source as written:

```php
use Alto\Markdown\Extension\LinkRewrite\LinkRewriter;
use Alto\Markdown\Extension\LinkRewrite\LinkRewriterExtension;
use Alto\Markdown\Markdown;

$markdown = Markdown::github()->with(new LinkRewriterExtension(LinkRewriter::map([
    '/guide' => '/v2/guide',
    '/logo.png' => 'https://cdn.example/logo.png',
])));

echo $markdown->toHtml("[Guide](/guide) ![Logo](/logo.png)\n");
```

```html
<p><a href="/v2/guide">Guide</a> <img src="https://cdn.example/logo.png" alt="Logo" /></p>
```

## Build a rewriter

`LinkRewriter` has four strategies, each a static constructor:

- `baseUri(string $baseUri)`: prefixes path-like destinations, and leaves
  empty, fragment-only, query-only, scheme-relative, and absolute ones as
  they are.
- `map(array $destinations)`: replaces exact destinations.
- `pattern(string $pattern, string $replacement)`: applies `preg_replace()`.
- `callback(callable $callback)`: calls
  `fn (LinkDestinationContext $context): string`. The context holds the
  `kind` (`link`, `image`, or `autolink`), the `destination`, and the source
  `range`.

### Compose strategies

`LinkRewriter::compose(LinkRewriter $first, LinkRewriter ...$rest)` and
`then(LinkRewriter $next)` chain strategies, and each one receives the result
of the previous one. Put `baseUri()` last, so `map()` and `pattern()` still
see the original paths.

```php
use Alto\Markdown\Extension\LinkRewrite\LinkDestinationContext;
use Alto\Markdown\Extension\LinkRewrite\LinkRewriter;
use Alto\Markdown\Extension\LinkRewrite\LinkRewriterExtension;
use Alto\Markdown\Markdown;

$rewriter = LinkRewriter::compose(
    LinkRewriter::map(['/old' => '/new']),
    LinkRewriter::pattern('~^/v1/~', '/v2/'),
    LinkRewriter::baseUri('https://docs.example/base'),
)->then(LinkRewriter::callback(
    static fn (LinkDestinationContext $context): string => 'image' === $context->kind
        ? $context->destination.'?w=640'
        : $context->destination,
));

$markdown = Markdown::github()->with(new LinkRewriterExtension($rewriter));

echo $markdown->toHtml("[Old](/old) [API](/v1/api) [Top](#top) ![Logo](/logo.png)\n");
```

```html
<p><a href="https://docs.example/base/new">Old</a> <a href="https://docs.example/base/v2/api">API</a> <a href="#top">Top</a> <img src="https://docs.example/base/logo.png?w=640" alt="Logo" /></p>
```

## Rewrite the source

To change the Markdown itself, without the extension, call
`rewriteDocument(MarkdownDocument $document): LinkRewriteResult` on the
rewriter. It edits inline links and images in place
and returns counts: `rewritten`, `unchanged`, `skippedReferences`, and
`skippedOverlaps`.

```php
use Alto\Markdown\Extension\LinkRewrite\LinkRewriter;
use Alto\Markdown\Markdown;

$document = Markdown::github()->fromString("[Guide](/guide) and [the reference][ref].\n\n[ref]: /guide\n");

$result = LinkRewriter::map(['/guide' => '/v2/guide'])->rewriteDocument($document);

echo $result->rewritten.' rewritten, '.$result->skippedReferences." reference skipped\n";
echo $document->toMarkdown();
```

```text
1 rewritten, 1 reference skipped
[Guide](/v2/guide) and [the reference][ref].

[ref]: /guide
```

Reference-style links keep their shared definition, and nested link and image
ranges that overlap stay as written.

## Limits and failures

- `rewriteDocument()` runs before any other edit of the document. After an
  edit, `fix()`, or `format()`, it throws `InvalidMarkdownOperationException`;
  on a document model other than the parsed one it throws
  `UnsupportedDocumentModelException`. Both live in `Alto\Markdown\Exception`.
- A result that is not a valid destination is percent-encoded, and a result
  with an unsafe scheme, such as `javascript:`, renders as `href=""` under the
  default HTML policy.

## Security

The active HTML policy escapes every rewritten URL and filters unsafe schemes
before output.

Next, [Table of contents](table-of-contents.md) builds an outline from a
marker.
