# Files and resources

Alto reads and writes files only when you ask: through `open()` and `save()`,
or through resource extensions you install with a resolver.

## Save files safely

```php
use Alto\Markdown\Markdown;
use Alto\Markdown\Operation\SaveOptions;
use Alto\Markdown\Operation\SymlinkPolicy;

$file = Markdown::github()->open('content/security-policy.md');
$file->section('Security')->append("Security review completed.\n");

$file->save(new SaveOptions(
    compareBeforeWrite: true,
    symlinks: SymlinkPolicy::Reject,
));
```

### Conflicts

`compareBeforeWrite: true` fails when another writer changed the file since it
was read. Atomic save and compare-before-write are no cross-process lock.

### Symbolic links

The final path component rejects symlinks by default. `SymlinkPolicy::Follow`
resolves the target first; filesystem races between check and write remain
possible.

### File types and paths

Reads and writes reject directories, FIFOs, sockets, and devices. A relative
path is anchored when opened or passed to `saveAs()`, so a later change of
working directory cannot redirect a save.

### Permissions

On POSIX, atomic replacement keeps permission and special mode bits, or fails
first. ACLs, ownership, and extended attributes are left to the platform. New
files use `0666 & ~umask`. On Windows, replacement can fail while the
destination is open.

## Read resources

`ImportExtension`, `SourceExtension`, `IncludeExtension`, and `EmbedExtension`
read resources while parsing, so `fromString()` and `toHtml()` can then
perform I/O. Install them with an authorized resolver and expected input.
Imports and source displays render escaped code; includes parse the returned
bytes as Markdown under the current profile and HTML policy.

### Filesystem resolver

`FilesystemResourceResolver` confines relative references to one root,
applies an extension allowlist and a byte limit, rejects every symlink
component, and checks the opened file's type, device, and inode. Use it rather
than joining paths in an extension.

PHP cannot make these checks atomic: a path can change between the check and
`fopen()`. When another hostile process can change the files, use a resolver
backed by an OS sandbox.

### Include limits

`IncludePolicy` bounds depth, resource count, total bytes, blocks, inlines,
references, and nesting for the whole include tree. Cycles are detected on
resolved resource IDs. Include directives are read only at the root, and
failures stay typed exceptions.

### Embeds

`EmbedPolicy` requires a host allowlist, matches whole DNS labels, defaults to
HTTPS, refuses credentials and non-default ports, and bounds URL and HTML
size. A disallowed URL never reaches the resolver, and `safe()` renders a
fallback link.

The resolver owns the network: redirects, private addresses, DNS rebinding,
response size, content type, timeouts, and credentials. Show resolved embed
HTML only behind a sanitizer built for the allowed providers and a strict
Content Security Policy.

[Errors](../errors.md) covers recovery, and [Save files](../editing/save.md)
the complete save flow.
