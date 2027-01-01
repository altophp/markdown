# Save files

Preview the pending changes of a file as a diff, then write them with an
atomic replacement and an optional check against concurrent changes.

```php
use Alto\Markdown\Markdown;

file_put_contents(__DIR__.'/guide.md', "# Guide\n\n## Install\n\nRun Composer.\n\n## Usage\n\nCall render.\n");

$file = Markdown::github()->open(__DIR__.'/guide.md');
$file->section('Install')->append("Then clear the cache.\n");

echo $file->diff()->toUnifiedString();
```

```diff
--- original
+++ edited
@@ -4,6 +4,8 @@
 
 Run Composer.
 
+Then clear the cache.
+
 ## Usage
 
 Call render.
```

A `MarkdownFile` holds pending changes in memory until you call `save()`.
`hasChanges(): bool` tells whether anything is pending, and `diff()` returns an
`Alto\Markdown\Operation\Diff` without touching the file: `toUnifiedString()`,
`isEmpty()`, and `hunks()`.

## Save

`save(?SaveOptions $options = null): void` writes the pending changes to the
path you opened:

```php
use Alto\Markdown\Markdown;

file_put_contents(__DIR__.'/guide.md', "# Guide\n\n## Install\n\nRun Composer.\n\n## Usage\n\nCall render.\n");

$file = Markdown::github()->open(__DIR__.'/guide.md');
$file->section('Install')->append("Then clear the cache.\n");
$file->save();

var_dump($file->hasChanges());
echo $file->section('Install')->title()."\n";
```

```text
bool(false)
Install
```

- When nothing is pending, `save()` returns at once and leaves the file as it
  is.
- Every block you did not change keeps its bytes. The UTF-8 BOM and the line
  ending style of the file are kept.
- After a save, Alto reparses the written source and every handle you stored
  is stale. Query the document again.

## Save options

`Alto\Markdown\Operation\SaveOptions` takes five named arguments:

- `compareBeforeWrite: false`: set it to `true` to detect concurrent changes.
- `symlinks: SymlinkPolicy::Reject`: the policy for a symbolic link target.
- `atomic: true`: write a temporary file, then rename it over the target.
- `preserveBom: true`: set it to `false` to drop a UTF-8 BOM.
- `preserveEol: true`: set it to `false` to rewrite every line ending to the
  dominant style of the file.

## Handle conflicts

With `compareBeforeWrite: true`, `save()` throws
`Alto\Markdown\Exception\FileConflictException` when another editor or process
changed the file since `open()`:

```php
use Alto\Markdown\Exception\FileConflictException;
use Alto\Markdown\Markdown;
use Alto\Markdown\Operation\SaveOptions;

file_put_contents(__DIR__.'/guide.md', "# Guide\n\nRun Composer.\n");

$file = Markdown::github()->open(__DIR__.'/guide.md');
$file->title()?->rename('User guide');

file_put_contents(__DIR__.'/guide.md', "# Guide\n\nRun Composer twice.\n");

try {
    $file->save(new SaveOptions(compareBeforeWrite: true));
} catch (FileConflictException $exception) {
    echo basename($exception->path)." changed after open()\n";
    var_dump($file->hasChanges());
}
```

```text
guide.md changed after open()
bool(true)
```

The file keeps the other writer's content, and your changes stay pending.
The check detects conflicts; add your own lock for exclusive access. After a
conflict:

1. Keep `diff()` for review.
2. Open the file again.
3. Apply the change again on its current content.

Without the option, `save()` overwrites the other writer's change.

## Save as another file

`saveAs(string $path, ?SaveOptions $options = null): void` writes the whole
document to a new path, and `path()` then returns that path. With
`compareBeforeWrite: true`, an existing target that this document did not open
throws `FileConflictException`. Without the option, `saveAs()` replaces it.

## Symbolic links

- `SymlinkPolicy::Reject`, the default, refuses a final path component that is
  a symbolic link and throws `Alto\Markdown\Exception\FileWriteException`.
- `SymlinkPolicy::Follow` resolves the link, then writes through it: the link
  stays.
- Alto always rejects dangling links, links to non-regular files,
  directories, FIFOs, sockets, and devices.

The policy covers the final path component. Validate the allowed directory in
your application. A relative path is anchored to its directory at `open()`, so
a later working directory change leaves `save()` on the same file.

## Atomic writes

By default, `save()` writes a temporary file beside the target, then renames
it over the target.

- On POSIX, the rename replaces the path in one step. An existing file keeps
  its permission and special mode bits (`07777`), and a new file gets
  `0666 & ~umask`. When Alto cannot read or apply the mode, it throws
  `FileWriteException` before replacing anything.
- The new file is a new inode: ownership, ACLs, and extended attributes depend
  on the platform.
- On Windows, replacing an open file can fail, and mode handling is limited.

`atomic: false` keeps the existing inode and its metadata, at the risk of a
partial file after an I/O failure.

## Retry a save

`Alto\Markdown\Exception\FileException` exposes the original `path`.
For `FileReadException`, check that the source is a regular file and
readable. For `FileWriteException`, check permissions and the symbolic
link policy. Pending edits remain available. On `FileConflictException`,
reopen the current file and reapply the changes before saving.
