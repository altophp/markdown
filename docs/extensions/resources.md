# Resources

Resource extensions bring content from files or services into a document
through a `ResourceResolver` that your application provides. Installing an
extension grants no access by itself: the resolver decides what is
available.

## Extensions

- [Embeds](resources/embeds.md): replace an allowed URL with rich HTML.
- [Import](resources/import.md): insert a file as an escaped code block.
- [Include](resources/include.md): expand Markdown files into the document.
- [Source](resources/source.md): show a file with its path, line numbers, and
  highlighted lines.

## Resolvers

A resolver implements `resolve(ResourceRequest $request): ResolvedResource`,
from `Alto\Markdown\Resource`:

- `ResourceRequest` carries the `reference` written in the document, the
  `purpose` of the request, and the `originId` of the resource that asks, or
  `null` for the document itself.
- `new ResolvedResource(string $id, string $bytes)` returns a stable id, used
  to detect include cycles, and the content.

Two resolvers ship with the package:

- `new FilesystemResourceResolver(string $root, array $allowedExtensions = ['md', 'markdown'], int $maxBytes = 1_048_576)`
  reads relative paths below `$root`, an existing directory. It rejects
  absolute paths, parent traversal, symlink components, other extensions,
  and files over `$maxBytes`.
- `new CallbackResourceResolver(callable $callback)` calls your function with
  the request; it must return a `ResolvedResource`.

Set origin, size, recursion, and content-type limits in the resolver, and read
[Security](../security.md) before you resolve resources for untrusted input.

## Check resource paths

Resolution happens while the document is parsed, so `fromString()`, `open()`,
or `toHtml()` throws. Every exception on this list extends
`ResourceResolutionException`, from `Alto\Markdown\Exception`:

- `ResourceNotFoundException`: the resource does not exist.
- `ResourceDeniedException`: the reference leaves the root, uses parent
  traversal or a symlink, or the file cannot be read.
- `UnsupportedResourceException`: the file extension is outside the allowed
  list.
- `ResourceTooLargeException`: the resource is over the byte limit.

```php
use Alto\Markdown\Exception\ResourceResolutionException;
use Alto\Markdown\Extension\Import\ImportExtension;
use Alto\Markdown\Markdown;
use Alto\Markdown\Resource\FilesystemResourceResolver;

$root = sys_get_temp_dir().'/resources-'.bin2hex(random_bytes(4));
mkdir($root);
file_put_contents($root.'/notes.md', "# Notes\n");

$markdown = Markdown::github()->with(new ImportExtension(
    new FilesystemResourceResolver(root: $root, allowedExtensions: ['php']),
));

foreach (['missing.php', '../secret.php', 'notes.md'] as $reference) {
    try {
        $markdown->toHtml('@import "'.$reference."\"\n");
    } catch (ResourceResolutionException $exception) {
        echo $exception::class.': '.$exception->getMessage()."\n";
    }
}
```

```text
Alto\Markdown\Exception\ResourceNotFoundException: Resource "missing.php" was not found.
Alto\Markdown\Exception\ResourceDeniedException: Resource "../secret.php" was denied: parent traversal is not allowed.
Alto\Markdown\Exception\UnsupportedResourceException: Resource "notes.md" is unsupported: file extension ".md" is not allowed.
```

To correct a rejected reference, check that the path is relative to the
resolver root, uses an allowed extension, and fits the byte limit. Keep the
root narrow while you fix the path, so untrusted references stay inside it.

Catch `ResourceResolutionException` to access the original `request`.
Use a fallback for `ResourceNotFoundException`. For `ResourceDeniedException`
or `UnsupportedResourceException`, check the path and the allowlist.
`ResourceTooLargeException` gives the configured `maxBytes` and the
resource's `actualBytes`.

Next, start with [Embeds](resources/embeds.md).
