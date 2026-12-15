# Getting started

Open a README, read its structure, add a line to one section, save the file,
and render it as HTML. The same document object does all five steps.

## Open a file

Start from a Composer application with `alto/markdown` installed, and this
`README.md` beside the script:

```markdown
# Project

A PHP library for Markdown.

## Install

Run Composer.

## Usage

Call `render()`.
```

`open()` reads and parses the file once:

```php
<?php

require __DIR__.'/vendor/autoload.php';

use Alto\Markdown\Markdown;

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

[Queries](documents/queries.md) lists every question a document answers.

## Add content

Append a paragraph to the Install section:

```php
$readme->section('Install')->append(
    "Then read the [guide](https://example.com/guide).\n",
);
```

The change lands at the end of that section, before `## Usage`. Nothing else
in the file moves.

## Save the file

```php
$readme->save();
```

`README.md` now contains:

```markdown
# Project

A PHP library for Markdown.

## Install

Run Composer.

Then read the [guide](https://example.com/guide).

## Usage

Call `render()`.
```

Only the new lines are written: the original bytes of every other block stay
as they were. [Save files](editing/save.md) covers previews and conflicts.

## Render HTML

```php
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
[Profiles](language/profiles.md) compares it with the other profiles, and
[Editing](editing.md) shows every change a document accepts.
