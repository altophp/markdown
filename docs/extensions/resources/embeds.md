# Embeds

`EmbedExtension` replaces a URL that stands alone on a line, such as a video
link, with HTML that your resolver returns, for hosts you allow:

```php
use Alto\Markdown\Extension\Embed\EmbedExtension;
use Alto\Markdown\Extension\Embed\EmbedPolicy;
use Alto\Markdown\Markdown;
use Alto\Markdown\Render\HtmlPolicy;
use Alto\Markdown\Render\RenderOptions;
use Alto\Markdown\Resource\CallbackResourceResolver;
use Alto\Markdown\Resource\ResolvedResource;
use Alto\Markdown\Resource\ResourceRequest;

$resolver = new CallbackResourceResolver(
    static fn (ResourceRequest $request): ResolvedResource => new ResolvedResource(
        'embed:'.hash('sha256', $request->reference),
        '<iframe src="https://video.example/embed/1"></iframe>',
    ),
);

$markdown = Markdown::github()->with(
    new EmbedExtension($resolver, new EmbedPolicy(['video.example'])),
);

echo $markdown->toHtml(
    "Watch this:\n\nhttps://video.example/watch?v=1\n",
    renderOptions: new RenderOptions(htmlPolicy: HtmlPolicy::spec()),
);
```

```html
<p>Watch this:</p>
<iframe src="https://video.example/embed/1"></iframe>
```

The resolver receives a `ResourceRequest` whose `reference` is the URL and
whose `purpose` is `embed`.

## Syntax

An embed is one valid URL that fills a root-level line. Without user
information, it must use HTTPS on the default port, with a host from the
allowed list. `toMarkdown()` keeps the URL line.

## The HTML policy decides

Resolver HTML is raw HTML, so the active HTML policy decides whether it
reaches the output. Under the default safe policy, the embed falls back to a
link:

```php
use Alto\Markdown\Extension\Embed\EmbedExtension;
use Alto\Markdown\Extension\Embed\EmbedPolicy;
use Alto\Markdown\Markdown;
use Alto\Markdown\Resource\CallbackResourceResolver;
use Alto\Markdown\Resource\ResolvedResource;
use Alto\Markdown\Resource\ResourceRequest;

$resolver = new CallbackResourceResolver(
    static fn (ResourceRequest $request): ResolvedResource => new ResolvedResource(
        'embed:'.hash('sha256', $request->reference),
        '<iframe src="https://video.example/embed/1"></iframe>',
    ),
);

$markdown = Markdown::github()->with(
    new EmbedExtension($resolver, new EmbedPolicy(['video.example'])),
);

echo $markdown->toHtml("https://video.example/watch?v=1\n");
```

```html
<p><a href="https://video.example/watch?v=1">https://video.example/watch?v=1</a></p>
```

Use `HtmlPolicy::spec()` only when you trust the complete resolver output.
Otherwise keep the safe policy and attach a sanitizer that allows your embed
markup, as [Sanitize](../../security/sanitize.md) shows.

## Options

`new EmbedExtension(ResourceResolver $resolver, EmbedPolicy $policy)` takes a
policy:

- `allowedHosts` (`list<string>`, required, first argument): the hosts whose
  URLs become embeds;
- `includeSubdomains` (`bool`, default `false`): also allow subdomains of
  those hosts;
- `allowHttp` (`bool`, default `false`): also accept plain HTTP;
- `fallback` (`EmbedFallback`, default `EmbedFallback::Link`): what replaces an
  embed whose HTML cannot be emitted;
- `maxUrlBytes` (`int`, default `2048`): longest URL accepted;
- `maxHtmlBytes` (`int`, default `262144`): longest resolver HTML accepted.

## Limits and failures

- With `EmbedFallback::Remove`, every URL line that the policy or the HTML
  policy rejects disappears, including URLs of hosts outside `allowedHosts`.
  Keep `EmbedFallback::Link` when documents also hold plain URL lines.
- An empty `allowedHosts` throws `InvalidExtensionException`, from
  `Alto\Markdown\Exception`, when you create the policy.
- Exceptions from the resolver propagate, as
  [When a resource is rejected](../resources.md#when-a-resource-is-rejected)
  describes.

## Security

Host checks use exact DNS boundaries, and the extension grants no network or
file access: the resolver you inject does the fetching.

Next, [Import](import.md) inserts a file as code.
