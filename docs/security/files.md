# Files and resources

Alto reads and writes files only when you ask: through `open()` and `save()`,
or through resource extensions you install with a resolver.

```php
use Alto\Markdown\Exception\ResourceResolutionException;
use Alto\Markdown\Extension\Include\IncludeExtension;
use Alto\Markdown\Markdown;
use Alto\Markdown\Resource\FilesystemResourceResolver;

@mkdir(__DIR__.'/content');
file_put_contents(__DIR__.'/content/setup.md', "Run **Composer**.\n");
file_put_contents(__DIR__.'/secret.md', "Secret.\n");

$markdown = Markdown::github()->with(new IncludeExtension(
    new FilesystemResourceResolver(root: __DIR__.'/content', allowedExtensions: ['md']),
));

echo $markdown->toHtml("@include \"setup.md\"\n");

try {
    $markdown->toHtml("@include \"../secret.md\"\n");
} catch (ResourceResolutionException $exception) {
    echo $exception::class."\n";
}
```

```text
<p>Run <strong>Composer</strong>.</p>
Alto\Markdown\Exception\ResourceDeniedException
```

The resolver is the boundary: it decides which bytes an extension may read,
and every refusal is a typed exception.

## Save files

Saves are atomic by default, reject symbolic links, and detect concurrent
changes with `compareBeforeWrite: true`. [Save files](../editing/save.md)
covers every option and its limits.

## Read resources

`ImportExtension`, `SourceExtension`, `IncludeExtension`, and
`EmbedExtension` read resources while parsing, so `fromString()` and
`toHtml()` perform I/O once they are installed. Install them with an
authorized resolver and the input you expect.

- Imports and source displays render escaped code.
- Includes parse the returned bytes as Markdown under the current profile and
  HTML policy.

### Filesystem resolver

`Alto\Markdown\Resource\FilesystemResourceResolver` takes a `root`, an
`allowedExtensions` list (`['md', 'markdown']` by default), and `maxBytes`
(1 MiB by default). It confines relative references to the root, rejects
every symbolic link component, and checks the opened file's type, device, and
inode. Use it in place of path joins inside an extension.

PHP cannot make these checks atomic: a path can change between the check and
`fopen()`. When a hostile process can change the files, use a resolver backed
by an OS sandbox.

### Include limits

`IncludePolicy` bounds depth, resource count, total bytes, blocks, inlines,
references, and nesting for the whole include tree. Cycles are detected on
resolved resource IDs, and failures stay typed exceptions.
[Include](../extensions/resources/include.md) lists the options.

### Embeds

`EmbedPolicy` requires a host allowlist, matches whole DNS labels, defaults to
HTTPS, refuses credentials and non-default ports, and bounds URL and HTML
size. A disallowed URL stays away from the resolver, and `safe()` renders a
fallback link.

The resolver owns the network: redirects, private addresses, DNS rebinding,
response size, content type, timeouts, and credentials. Show resolved embed
HTML only behind a sanitizer built for the allowed providers and a strict
Content Security Policy.

See [Check resource paths](../extensions/resources.md#check-resource-paths) to inspect a reference before retrying.
