# Import

`ImportExtension` reads a file through your resolver and renders its bytes as
an escaped code block, so `@import "hello.php"` shows the file as code:

```php
use Alto\Markdown\Extension\Import\ImportExtension;
use Alto\Markdown\Markdown;
use Alto\Markdown\Resource\FilesystemResourceResolver;

$root = sys_get_temp_dir().'/import-'.bin2hex(random_bytes(4));
mkdir($root);
file_put_contents($root.'/hello.php', "<?php\n\necho 'Hello';\n");

$markdown = Markdown::github()->with(new ImportExtension(
    new FilesystemResourceResolver(root: $root, allowedExtensions: ['php'], maxBytes: 100_000),
));

echo $markdown->toHtml("@import \"hello.php\" {lang: php}\n");
```

```html
<pre><code class="language-php">&lt;?php

echo &apos;Hello&apos;;
</code></pre>
```

## Syntax

`@import "reference"` starts at column zero, outside an open paragraph, and
may end with options in braces. The bytes are always code: Markdown in the
file stays as written.

## Options

Options follow the reference inside braces, as in
`{lines: 3-4, lang: php, indent: 4}`:

- `lines` (default: all lines): one 1-based line, such as `3`, or an
  inclusive range, such as `3-4`, up to 1,000,000;
- `lang` (default: none): adds the `language-*` class, up to 64 bytes;
- `indent` (default `0`): adds up to 32 spaces to every imported line.

```php
use Alto\Markdown\Extension\Import\ImportExtension;
use Alto\Markdown\Markdown;
use Alto\Markdown\Resource\FilesystemResourceResolver;

$root = sys_get_temp_dir().'/import-'.bin2hex(random_bytes(4));
mkdir($root);
file_put_contents($root.'/hello.php', "<?php\n\necho 'Hello';\necho 'World';\n");

$markdown = Markdown::github()->with(new ImportExtension(
    new FilesystemResourceResolver(root: $root, allowedExtensions: ['php']),
));

echo $markdown->toHtml("@import \"hello.php\" {lines: 3-4, lang: php, indent: 4}\n");
```

```html
<pre><code class="language-php">    echo &apos;Hello&apos;;
    echo &apos;World&apos;;</code></pre>
```

## Limits and failures

- The file is read once, while the document is parsed, and later renders
  reuse those bytes. `toMarkdown()` keeps the `@import` line.
- A directive with invalid options stays as literal text and reads nothing.
- A `lines` range past the end of the file renders an empty code block.
- A rejected reference throws, as
  [When a resource is rejected](../resources.md#when-a-resource-is-rejected)
  describes.

## Security

Imported bytes are always escaped as code, including under permissive HTML
policies. The resolver decides which files exist: `FilesystemResourceResolver`
keeps every read below its root.

Next, [Include](include.md) expands Markdown files into the document.
