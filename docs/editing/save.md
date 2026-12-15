# Save files

Preview pending edits as a diff, then write them with an atomic replacement and
a check against concurrent changes.

## Preview changes

```php
use Alto\Markdown\Markdown;

$file = Markdown::github()->open('docs/installation.md');
$file->section('Run the first conversion')->append("\nMore details.\n");

if ($file->hasChanges()) {
    echo $file->diff()->toUnifiedString();
}
```

`diff()` shows every pending operation and leaves the file as it is.

## Save

```php
use Alto\Markdown\Exception\FileConflictException;
use Alto\Markdown\Markdown;
use Alto\Markdown\Operation\SaveOptions;
use Alto\Markdown\Operation\SymlinkPolicy;

$file = Markdown::github()->open('docs/installation.md');
$file->section('Run the first conversion')->append("\nMore details.\n");

try {
    $file->save(new SaveOptions(
        compareBeforeWrite: true,
        symlinks: SymlinkPolicy::Reject,
    ));
} catch (FileConflictException) {
    // The file changed after open(). The target and pending diff remain.
}
```

- The line-ending style and the UTF-8 BOM are kept.
- On POSIX, an existing file keeps its permission and special mode bits
  (`07777`); a new file gets `0666 & ~umask`. Alto stops before writing if it
  cannot read or apply the mode.
- After a save, Alto reparses the written source: query new handles.

`saveAs()` creates a new file and refuses to replace an existing file this
document did not open.

## Handle conflicts

`compareBeforeWrite` stops the save when another editor or process changed the
file since `open()`. It detects conflicts; it does not lock the file. The
option defaults to `false`.

After a conflict:

1. Keep the pending diff for review.
2. Reopen the file.
3. Apply the change again on its current content.

Turning comparison off only to force a stale write would erase the other
change.

## Symbolic links

- `SymlinkPolicy::Reject`, the default, refuses a final path component that is
  a symbolic link.
- `SymlinkPolicy::Follow` resolves it, then writes through it: the link stays.
- Dangling links, links to non-regular files, directories, FIFOs, sockets, and
  devices are always rejected.

The policy covers the final path component only. Validate the allowed
directory in the application. A relative path is anchored to its directory at
`open()`, so a later working-directory change cannot redirect `save()`.

## Atomic writes

`save()` writes a temporary file beside the target, then renames it over the
target.

- On POSIX, the rename replaces the path in one step.
- On Windows, replacing an open or existing file can fail, and mode handling is
  limited.
- The new file is a new inode: Alto keeps the mode bits, while ownership, ACLs,
  and extended attributes depend on the platform.

`atomic: false` keeps the existing inode and its metadata, at the risk of a
partial file after an I/O failure.

See [Errors](../errors.md) for conflicts, stale handles, missing sections,
and unsupported edits.
