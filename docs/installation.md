# Installation

Install ALTO Markdown in a PHP 8.4 or newer application, then run one smoke
test to confirm that Composer loads the package.

## Requirements

- PHP 8.4 or newer.
- `ext-ctype`, used by the parser. Most PHP builds enable it.
- `ext-mbstring`, used by the anchor and reference lint rules.
- `ext-dom`, optional, used only by `HtmlPolicy::curated()`.

The core has no runtime Composer dependencies. Check the extensions of the PHP
binary that runs your application:

```bash
php -m | grep -iE '^(ctype|mbstring|dom)$'
```

## Install the package

```bash
composer require alto/markdown
```

## Verify the installation

Save this file as `check.php` at the root of the application:

```php
<?php

require __DIR__.'/vendor/autoload.php';

use Alto\Markdown\Markdown;

echo Markdown::commonmark()->toHtml("# Ready\n");
```

Run `php check.php`. It prints:

```html
<h1>Ready</h1>
```

When Composer refuses the package, compare `php -v` with the requirements and
run `composer check-platform-reqs`.

Continue with [Getting started](getting-started.md).
