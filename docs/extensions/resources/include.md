# Include

`IncludeExtension` replaces an `@include "file.md"` line with the Markdown of
that file, parsed with the same profile as the document:

```php
use Alto\Markdown\Extension\Include\IncludeExtension;
use Alto\Markdown\Extension\Include\IncludePolicy;
use Alto\Markdown\Markdown;
use Alto\Markdown\Resource\FilesystemResourceResolver;

$root = sys_get_temp_dir().'/include-'.bin2hex(random_bytes(4));
mkdir($root.'/parts', 0o777, true);
file_put_contents($root.'/parts/setup.md', "## Install\n\nRun **Composer**.\n\n@include \"note.md\"\n");
file_put_contents($root.'/parts/note.md', "> Requires PHP 8.4.\n");

$markdown = Markdown::github()->with(new IncludeExtension(
    new FilesystemResourceResolver(root: $root, allowedExtensions: ['md'], maxBytes: 256_000),
    new IncludePolicy(maxDepth: 4, maxResources: 16),
));

echo $markdown->toHtml("Before.\n\n@include \"parts/setup.md\"\n\nAfter.\n");
```

```html preview
<p>Before.</p>
<h2>Install</h2>
<p>Run <strong>Composer</strong>.</p>
<blockquote>
<p>Requires PHP 8.4.</p>
</blockquote>
<p>After.</p>
```

## Syntax

`@include "reference"` takes no options and stands on its own line, outside
fenced code, raw HTML, and extension containers. A reference inside an
included file resolves relative to that file: `note.md` above is
`parts/note.md`.

A file may be included several times, and each inclusion counts toward
`maxResources`. `toMarkdown()` keeps the `@include` line, and the included
content follows the active HTML policy.

## Options

`new IncludeExtension(ResourceResolver $resolver, ?IncludePolicy $policy = null)`
takes a policy that bounds the whole expansion:

- `maxDepth` (`int`, default `8`): nested include levels, from 1 to 64;
- `maxResources` (`int`, default `64`): resources resolved per parse, from 1
  to 10000;
- `maxExpandedBytes` (`int`, default `1_048_576`): total bytes across included
  resources;
- `maxNestingDepth` (`int`, default `128`): block nesting in included content;
- `maxBlockCount` (`int`, default `50_000`): blocks in included content;
- `maxInlineCount` (`int`, default `200_000`): inline nodes in included
  content;
- `maxReferenceCount` (`int`, default `10_000`): link reference definitions in
  included content.

A value out of range throws `InvalidExtensionException`, from
`Alto\Markdown\Exception`, when you create the policy.

## Limits and failures

- A file that includes itself, directly or through others, throws
  `ResourceDeniedException` with "a recursive include cycle was detected".
- Going past `maxDepth` throws `ResourceDeniedException` too.
- A missing, denied, or unsupported file throws, as
  [When a resource is rejected](../resources.md#when-a-resource-is-rejected)
  describes.

## Security

The resolver owns access control and per-file size limits, and the policy
adds limits on the total expansion. With `FilesystemResourceResolver`, only
allowed files below the root are available.

Next, [Source](source.md) shows a file with its path and line numbers.
