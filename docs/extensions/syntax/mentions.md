# Mentions

`MentionExtension` turns identifiers such as `@ada` into links, resolved by
rules your application defines:

```php
use Alto\Markdown\Extension\Mention\MentionDefinition;
use Alto\Markdown\Extension\Mention\MentionExtension;
use Alto\Markdown\Markdown;

$markdown = Markdown::github()->with(new MentionExtension(
    MentionDefinition::links(
        type: 'user',
        prefix: '@',
        pattern: '[a-z0-9](?:[a-z0-9-]{0,38})',
        urlTemplate: 'https://github.com/%s',
    ),
));

echo $markdown->toHtml("Ask @Ada-Lovelace.\n");
```

```html
<p>Ask <a href="https://github.com/Ada-Lovelace">@Ada-Lovelace</a>.</p>
```

## Syntax

A mention is the prefix of a definition followed by an identifier that its
pattern matches. A mention starts at a word boundary, so `mail@ada` stays
text, and mentions inside links, code spans, or after a backslash stay as
written.

## Define a mention type

### From a URL template

`MentionDefinition::links(string $type, string $prefix, string $pattern, string $urlTemplate, int $maxIdentifierBytes = 128)`
links every match. The template holds exactly one `%s`, which receives the
URL-encoded identifier, and the link text is the source, such as
`@Ada-Lovelace`.

### From your own resolver

`new MentionDefinition(string $type, string $prefix, string $pattern, MentionResolver $resolver, int $maxIdentifierBytes = 128)`
asks your resolver. `resolve(Mention $mention): ?MentionTarget` receives the
`type`, `prefix`, and `identifier`, and returns
`new MentionTarget(string $url, ?string $label = null, ?string $title = null)`,
or `null` to let the next definition with the same prefix try:

```php
use Alto\Markdown\Extension\Mention\Mention;
use Alto\Markdown\Extension\Mention\MentionDefinition;
use Alto\Markdown\Extension\Mention\MentionExtension;
use Alto\Markdown\Extension\Mention\MentionResolver;
use Alto\Markdown\Extension\Mention\MentionTarget;
use Alto\Markdown\Markdown;

final readonly class TeamResolver implements MentionResolver
{
    /**
     * @param array<string, string> $members
     */
    public function __construct(private array $members) {}

    public function resolve(Mention $mention): ?MentionTarget
    {
        $name = $this->members[strtolower($mention->identifier)] ?? null;

        return null === $name ? null : new MentionTarget(
            url: '/team/'.rawurlencode(strtolower($mention->identifier)),
            label: $name,
            title: 'Team member',
        );
    }
}

$markdown = Markdown::github()->with(new MentionExtension(
    new MentionDefinition(
        type: 'member',
        prefix: '@',
        pattern: '[a-z][a-z0-9-]*',
        resolver: new TeamResolver(['ada' => 'Ada Lovelace']),
    ),
    MentionDefinition::links(
        type: 'user',
        prefix: '@',
        pattern: '[a-z0-9](?:[a-z0-9-]{0,38})',
        urlTemplate: 'https://github.com/%s',
    ),
));

echo $markdown->toHtml("Ask @ada or @octocat.\n");
```

```html
<p>Ask <a href="/team/ada" title="Team member">Ada Lovelace</a> or <a href="https://github.com/octocat">@octocat</a>.</p>
```

### Arguments

- `type` (`string`): a lowercase name, unique in the extension; the node kind
  is `mention:type`.
- `prefix` (`string`): the trigger, such as `@`, `@@`, or `#`.
- `pattern` (`string`): a PCRE fragment, without delimiters, matched right
  after the prefix. It is compiled case-insensitively, so `[a-z]` also
  matches `A`.
- `maxIdentifierBytes` (`int`, default `128`): longer candidates stay text
  without reaching the resolver.

Definitions are tried in the order you pass them.

## Validate definitions

`InvalidExtensionException`, from `Alto\Markdown\Exception`, is thrown when
you create the definitions or the extension:

- for a type that is not lowercase letters, digits, and hyphens, or a type
  registered twice;
- for a pattern that is not valid PCRE, or a template without exactly one
  `%s`;
- for a `MentionExtension` created with zero definitions.

## Security

Resolved URLs pass through the active URL policy, and labels and titles are
escaped. A custom resolver is trusted application code: it enforces any
authorization its data source needs.

Next, [Paired delimiters](paired-delimiters.md) define inline elements of your
own.
