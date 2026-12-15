# Builder

Build Markdown from PHP when the application owns the content, then insert it
into an existing document.

## Build a document

```php
use Alto\Markdown\Markdown;

$markdown = Markdown::github()
    ->builder()
    ->h1('Release notes')
    ->paragraph('Changes for the next version.')
    ->unorderedList(['Parser updates', 'Formatter fixes'])
    ->toMarkdown();
```

## Ensure sections

`ensure()` adds named sections to an existing document when they are missing:

```php
use Alto\Markdown\Markdown;

$document = Markdown::github()->fromString("# Guide\n");

$document
    ->ensure()
    ->section('Installation', 2)
    ->section('Changelog', 2)
    ->apply();
```

Running the same operation again leaves the document unchanged.

## Insert fragments

A fragment carries generated content into an existing document:

```php
use Alto\Markdown\Markdown;

$factory = Markdown::github();
$document = $factory->fromString("# Guide\n");
$fragment = $factory->fragment()
    ->paragraph('Install with Composer.')
    ->codeBlock('bash', 'composer install')
    ->toFragment();

$document->section('Guide')->append($fragment);
```

`raw()` adds Markdown bytes as they are. Call it only for content the
application already trusts and validates.
