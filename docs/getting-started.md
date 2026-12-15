# Getting started

Open a README, read its structure, add a line to one section, save the file,
and render it as HTML. One document object does all four steps: each
snippet continues the same script.

## Open a file

Start from a Composer application with `alto/markdown` installed. The script
writes a small `README.md`, then `open()` reads and parses it once:

```php
<?php

require __DIR__.'/vendor/autoload.php';

use Alto\Markdown\Markdown;

file_put_contents(__DIR__.'/README.md', <<<'MD'
# Project

A PHP library for Markdown.

## Install

Run Composer.

## Usage

Call `render()`.

MD);

$readme = Markdown::github()->open(__DIR__.'/README.md');

echo $readme->title()?->text()."\n";

foreach ($readme->headings(level: 2) as $heading) {
    echo $heading->text()."\n";
}
```

```text
Project
Install
Usage
```

`open()` returns a `MarkdownFile`. `title()` returns the first level 1
`Heading`, or `null`. [Queries](documents/queries.md) lists every question a
document answers.

## Add content

Append a paragraph to the Install section and
preview the pending change:

```php
// Continued from the previous snippet.
$readme->section('Install')->append(
    "Then read the [guide](https://example.com/guide).\n",
);

echo $readme->diff()->toUnifiedString();
```

```diff
--- original
+++ edited
@@ -6,6 +6,8 @@
 
 Run Composer.
 
+Then read the [guide](https://example.com/guide).
+
 ## Usage
 
 Call `render()`.
```

The paragraph lands at the end of the section, before `## Usage`. The file on
disk stays as it was until you save.

## Save the file

```php
// Continued from the previous snippet.
$readme->save();

echo file_get_contents(__DIR__.'/README.md');
```

```markdown
# Project

A PHP library for Markdown.

## Install

Run Composer.

Then read the [guide](https://example.com/guide).

## Usage

Call `render()`.
```

Every block you did not touch keeps its original bytes.
[Save files](editing/save.md) covers conflict checks and symbolic links.

## Render HTML

```php
// Continued from the previous snippet.
echo $readme->toHtml();
```

```html preview
<h1>Project</h1>
<p>A PHP library for Markdown.</p>
<h2>Install</h2>
<p>Run Composer.</p>
<p>Then read the <a href="https://example.com/guide">guide</a>.</p>
<h2>Usage</h2>
<p>Call <code>render()</code>.</p>
```

`github()` reads GitHub Flavored Markdown plus alerts and front matter.
Continue with [Profiles](language/profiles.md) to choose the right profile.
