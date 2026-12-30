# External links

`ExternalLinkExtension` sorts links into internal and external by host, and
adds the classes, `rel` values, and `target` you choose to each group:

```php
use Alto\Markdown\Extension\ExternalLink\ExternalLinkExtension;
use Alto\Markdown\Extension\ExternalLink\ExternalLinkPolicy;
use Alto\Markdown\Markdown;

$markdown = Markdown::github()->with(new ExternalLinkExtension(
    new ExternalLinkPolicy(internalHosts: ['internal.test']),
));

echo $markdown->toHtml("See [outside](https://outside.test/docs) and [inside](https://internal.test/docs).\n");
```

```html
<p>See <a rel="noopener noreferrer" href="https://outside.test/docs">outside</a> and <a href="https://internal.test/docs">inside</a>.</p>
```

## How links are classified

A destination with a host, absolute or scheme-relative, is external unless
its host is in `internalHosts`. Relative links, fragments, and email links
carry no host, so the extension leaves them as they are. Hosts compare
case-insensitively and ignore a trailing dot; a sibling domain such as
`notexample.com` stays external to `example.com`. Links, autolinks, and
extended autolinks are all classified.

## Options

`new ExternalLinkExtension(?ExternalLinkPolicy $policy = null)` takes a
policy:

- `internalHosts` (`list<string>`, default `[]`): host names of your
  application, without scheme;
- `includeSubdomains` (`bool`, default `false`): also treat subdomains of
  those hosts as internal;
- `openInNewWindow` (`bool`, default `false`): adds `target="_blank"` to
  external links;
- `htmlClass` (`string`, default `''`): class added to external links;
- `nofollow` (`ExternalLinkScope`, default `ExternalLinkScope::None`): links
  that receive `nofollow`;
- `noopener` (`ExternalLinkScope`, default `ExternalLinkScope::External`);
- `noreferrer` (`ExternalLinkScope`, default `ExternalLinkScope::External`).

Each scope is `ExternalLinkScope::None`, `All`, `Internal`, or `External`:

```php
use Alto\Markdown\Extension\ExternalLink\ExternalLinkExtension;
use Alto\Markdown\Extension\ExternalLink\ExternalLinkPolicy;
use Alto\Markdown\Extension\ExternalLink\ExternalLinkScope;
use Alto\Markdown\Markdown;

$markdown = Markdown::github()->with(new ExternalLinkExtension(new ExternalLinkPolicy(
    internalHosts: ['altophp.com'],
    includeSubdomains: true,
    openInNewWindow: true,
    htmlClass: 'external',
    nofollow: ExternalLinkScope::External,
)));

echo $markdown->toHtml("[GitHub](https://github.com) and [docs](https://docs.altophp.com).\n");
```

```html
<p><a class="external" rel="nofollow noopener noreferrer" target="_blank" href="https://github.com">GitHub</a> and <a href="https://docs.altophp.com">docs</a>.</p>
```

## Host names

A host that is not a valid host name, such as `http://altophp.com`, throws
`InvalidExtensionException`, from `Alto\Markdown\Exception`, when you create
the policy.

## Security

The extension sorts links and adds attributes; the active HTML policy filters
unsafe schemes and escapes the attributes. Keep `noopener` and `noreferrer`
on external links when you open them in a new window.

Next, [Heading levels](heading-levels.md) render headings at other levels.
