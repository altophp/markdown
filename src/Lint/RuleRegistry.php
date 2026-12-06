<?php

declare(strict_types=1);

/*
 * This file is part of the ALTO library.
 *
 * © 2026-present Simon André
 *
 * For full copyright and license information, please see
 * the LICENSE file distributed with this source code.
 */

namespace Alto\Markdown\Lint;

use Alto\Markdown\Exception\InvalidMarkdownArgumentException;
use Alto\Markdown\Exception\UnknownLintRuleException;
use Alto\Markdown\Extension\Lint\LintRuleDefinition;
use Alto\Markdown\Lint\Options\NoDeadAnchorOptions;
use Alto\Markdown\Lint\Options\NoDeadCrossFileAnchorsOptions;
use Alto\Markdown\Lint\Options\NoDeadReferenceDefinitionsOptions;
use Alto\Markdown\Lint\Options\NoDeadRelativeLinksOptions;
use Alto\Markdown\Lint\Options\NoDuplicateHeadingsOptions;
use Alto\Markdown\Lint\Options\NoMissingImagesOptions;
use Alto\Markdown\Lint\Options\NoTrailingSpacesOptions;
use Alto\Markdown\Lint\Options\NoUndefinedReferencesOptions;
use Alto\Markdown\Lint\Options\RequireCodeBlockLanguageOptions;
use Alto\Markdown\Lint\Options\RequireTitleOptions;
use Alto\Markdown\Lint\Options\SingleH1Options;
use Alto\Markdown\Lint\Rule\CodeFenceInfoSpacingRule;
use Alto\Markdown\Lint\Rule\ConsistentTableColumnsRule;
use Alto\Markdown\Lint\Rule\FinalNewlineRule;
use Alto\Markdown\Lint\Rule\NoBareUrlsRule;
use Alto\Markdown\Lint\Rule\NoDeadAnchorRule;
use Alto\Markdown\Lint\Rule\NoDeadCrossFileAnchorsRule;
use Alto\Markdown\Lint\Rule\NoDeadReferenceDefinitionsRule;
use Alto\Markdown\Lint\Rule\NoDeadRelativeLinksRule;
use Alto\Markdown\Lint\Rule\NoDuplicateHeadingsRule;
use Alto\Markdown\Lint\Rule\NoDuplicateReferenceDefinitionsRule;
use Alto\Markdown\Lint\Rule\NoEmptyLinksRule;
use Alto\Markdown\Lint\Rule\NoMissingImagesRule;
use Alto\Markdown\Lint\Rule\NoSkippedHeadingLevelsRule;
use Alto\Markdown\Lint\Rule\NoTrailingSpacesRule;
use Alto\Markdown\Lint\Rule\NoUndefinedReferencesRule;
use Alto\Markdown\Lint\Rule\PreferFencedCodeBlocksRule;
use Alto\Markdown\Lint\Rule\RequireClosedCodeFenceRule;
use Alto\Markdown\Lint\Rule\RequireCodeBlockLanguageRule;
use Alto\Markdown\Lint\Rule\RequireImageAltRule;
use Alto\Markdown\Lint\Rule\RequireTitleRule;
use Alto\Markdown\Lint\Rule\SingleH1Rule;

/**
 * @author Simon André <smn.andre@gmail.com>
 */
final class RuleRegistry
{
    /**
     * @var array<string, array{
     *     class: class-string<Rule>,
     *     summary: string,
     *     category: LintRuleCategory,
     *     defaultSeverity: LintSeverity,
     *     recommended: bool,
     *     fixable: bool,
     *     optionsClass: class-string<LintRuleOptions>|null,
     *     description: string,
     *     options: array<string, string>,
     *     example: array{invalid: string, valid: string},
     *     crossFile?: bool
     * }>
     */
    private const array RULES = [
        'single-h1' => [
            'class' => SingleH1Rule::class,
            'summary' => 'Allow only one top-level heading.',
            'category' => LintRuleCategory::Structure,
            'defaultSeverity' => LintSeverity::Warning,
            'recommended' => true,
            'fixable' => false,
            'optionsClass' => SingleH1Options::class,
            'description' => 'A document has one title. A second top-level heading usually means a section was written at the wrong level. A non-empty front matter title (the front-matter-title key) is the title, so any level 1 heading after it is reported. An empty heading is not a title.',
            'options' => [
                'frontMatterTitle' => 'Front matter key that counts as the level 1 heading. Null counts headings only.',
                'frontMatterDecoder' => 'Decoder that reads the front matter instead of the built-in line scan. PHP only.',
            ],
            'example' => [
                'invalid' => "# Guide\n\n# Usage\n",
                'valid' => "# Guide\n\n## Usage\n",
            ],
        ],
        'no-skipped-heading-levels' => [
            'class' => NoSkippedHeadingLevelsRule::class,
            'summary' => 'Require heading levels to increase one level at a time.',
            'category' => LintRuleCategory::Structure,
            'defaultSeverity' => LintSeverity::Warning,
            'recommended' => true,
            'fixable' => false,
            'optionsClass' => null,
            'description' => 'Heading levels describe the outline. Going from level 1 to level 3 skips a level that tables of contents and assistive technologies expect.',
            'options' => [],
            'example' => [
                'invalid' => "# Guide\n\n### Details\n",
                'valid' => "# Guide\n\n## Details\n",
            ],
        ],
        'require-title' => [
            'class' => RequireTitleRule::class,
            'summary' => 'Require the document to start with a top-level heading.',
            'category' => LintRuleCategory::Structure,
            'defaultSeverity' => LintSeverity::Warning,
            'recommended' => false,
            'fixable' => false,
            'optionsClass' => RequireTitleOptions::class,
            'description' => 'The first block of the document must be a level 1 heading. Front matter is skipped, and a non-empty front matter title (the front-matter-title key) counts as the title.',
            'options' => [
                'frontMatterTitle' => 'Front matter key that counts as the title. Null requires a heading.',
                'frontMatterDecoder' => 'Decoder that reads the front matter instead of the built-in line scan. PHP only.',
            ],
            'example' => [
                'invalid' => "Introduction.\n\n# Guide\n",
                'valid' => "# Guide\n\nIntroduction.\n",
            ],
        ],
        'no-duplicate-headings' => [
            'class' => NoDuplicateHeadingsRule::class,
            'summary' => 'Disallow headings with duplicate text.',
            'category' => LintRuleCategory::Structure,
            'defaultSeverity' => LintSeverity::Warning,
            'recommended' => false,
            'fixable' => false,
            'optionsClass' => NoDuplicateHeadingsOptions::class,
            'description' => 'Two headings with the same text produce suffixed anchors (#usage, #usage-1) that readers cannot predict. With siblings-only, the same text under different parent headings is allowed, as in a changelog where each version has its own "Fixed" section.',
            'options' => [
                'siblingsOnly' => 'Report a duplicate only when both headings have the same parent heading.',
            ],
            'example' => [
                'invalid' => "# Guide\n\n## Usage\n\n## Usage\n",
                'valid' => "# Guide\n\n## Usage\n\n## Advanced usage\n",
            ],
        ],
        'require-image-alt' => [
            'class' => RequireImageAltRule::class,
            'summary' => 'Require images to have alternative text.',
            'category' => LintRuleCategory::Accessibility,
            'defaultSeverity' => LintSeverity::Error,
            'recommended' => true,
            'fixable' => false,
            'optionsClass' => null,
            'description' => 'Screen readers announce the alternative text of an image. An image without one is either skipped or read as its file name.',
            'options' => [],
            'example' => [
                'invalid' => "![](logo.png)\n",
                'valid' => "![Project logo](logo.png)\n",
            ],
        ],
        'no-empty-links' => [
            'class' => NoEmptyLinksRule::class,
            'summary' => 'Disallow links and images with empty destinations.',
            'category' => LintRuleCategory::Links,
            'defaultSeverity' => LintSeverity::Error,
            'recommended' => true,
            'fixable' => false,
            'optionsClass' => null,
            'description' => 'A link without a destination, or with a lone "#", points at the current page. An image without a source shows nothing.',
            'options' => [],
            'example' => [
                'invalid' => "[Documentation]()\n",
                'valid' => "[Documentation](https://example.com/docs)\n",
            ],
        ],
        'no-bare-urls' => [
            'class' => NoBareUrlsRule::class,
            'summary' => 'Require bare URLs to be explicit links.',
            'category' => LintRuleCategory::Links,
            'defaultSeverity' => LintSeverity::Warning,
            'recommended' => false,
            'fixable' => true,
            'optionsClass' => null,
            'description' => 'In the gfm and github profiles, a bare URL (www., http://, https://, ftp:// or an e-mail address) is an extended autolink: GFM renderers show a link, CommonMark renderers show plain text. The rule reports these URLs so the link survives any renderer. The commonmark profile does not recognize bare URLs, so the rule reports nothing there. The fix writes an angle-bracket autolink, or an inline link for a www. address or an e-mail address that CommonMark autolinks reject, so the rendered link stays the same.',
            'options' => [],
            'example' => [
                'invalid' => "See https://example.com\n",
                'valid' => "See <https://example.com>\n",
            ],
        ],
        'no-undefined-references' => [
            'class' => NoUndefinedReferencesRule::class,
            'summary' => 'Disallow references to undefined link labels.',
            'category' => LintRuleCategory::Links,
            'defaultSeverity' => LintSeverity::Error,
            'recommended' => false,
            'fixable' => false,
            'optionsClass' => NoUndefinedReferencesOptions::class,
            'description' => 'A full reference [text][label] or a collapsed reference [label][] whose label has no link reference definition is not a link: it renders as the bracketed text. Labels match as in CommonMark, without case and with inner whitespace collapsed. The shortcut form [label] is checked only with shortcut-syntax, because brackets around plain words are common in prose. Brackets in code spans, autolinks and HTML are skipped, and so are footnote labels (^note).',
            'options' => [
                'shortcutSyntax' => 'Also check the shortcut form [label].',
                'ignoredLabels' => 'Labels never reported, such as x for a task list marker written outside a list.',
            ],
            'example' => [
                'invalid' => "Read the [guide][docs].\n",
                'valid' => "Read the [guide][docs].\n\n[docs]: https://example.com/docs\n",
            ],
        ],
        'no-dead-reference-definitions' => [
            'class' => NoDeadReferenceDefinitionsRule::class,
            'summary' => 'Disallow unused link reference definitions.',
            'category' => LintRuleCategory::Links,
            'defaultSeverity' => LintSeverity::Warning,
            'recommended' => true,
            'fixable' => true,
            'optionsClass' => NoDeadReferenceDefinitionsOptions::class,
            'description' => 'A link reference definition that no link uses is dead content, often left behind by an edit. A definition whose destination is # is the comment idiom ([//]: # (comment)) and is skipped unless ignore-comments is false. The fix removes a top-level definition when the lines around it parse the same without it.',
            'options' => [
                'ignoreComments' => 'Skip definitions whose destination is #, the comment idiom.',
            ],
            'example' => [
                'invalid' => "Read the guide.\n\n[guide]: https://example.com/guide\n",
                'valid' => "Read the [guide].\n\n[guide]: https://example.com/guide\n",
            ],
        ],
        'no-duplicate-reference-definitions' => [
            'class' => NoDuplicateReferenceDefinitionsRule::class,
            'summary' => 'Disallow a link reference definition whose label is already defined.',
            'category' => LintRuleCategory::Links,
            'defaultSeverity' => LintSeverity::Warning,
            'recommended' => true,
            'fixable' => true,
            'optionsClass' => null,
            'description' => 'CommonMark keeps the first definition of a label and ignores the later ones, so a link may not go where the later definition says. Labels match without case and with inner whitespace collapsed. Repeated comment definitions ([//]: # (comment)) are skipped. The fix removes the later definition when the lines around it parse the same without it.',
            'options' => [],
            'example' => [
                'invalid' => "Read the [guide].\n\n[guide]: https://example.com/guide\n[Guide]: https://example.com/old-guide\n",
                'valid' => "Read the [guide].\n\n[guide]: https://example.com/guide\n",
            ],
        ],
        'require-code-block-language' => [
            'class' => RequireCodeBlockLanguageRule::class,
            'summary' => 'Require a language on fenced code blocks.',
            'category' => LintRuleCategory::Code,
            'defaultSeverity' => LintSeverity::Warning,
            'recommended' => false,
            'fixable' => true,
            'optionsClass' => RequireCodeBlockLanguageOptions::class,
            'description' => 'A fenced code block without a language gets no syntax highlighting. The fix writes the default-language option. Its default is null: the problem is reported without a fix, because writing a placeholder such as text would only silence the rule.',
            'options' => [
                'defaultLanguage' => 'Language the fix writes on a fence without one. Null reports the problem without a fix.',
            ],
            'example' => [
                'invalid' => "```\necho 'Hello';\n```\n",
                'valid' => "```php\necho 'Hello';\n```\n",
            ],
        ],
        'code-fence-info-spacing' => [
            'class' => CodeFenceInfoSpacingRule::class,
            'summary' => 'Disallow whitespace before a code fence info string.',
            'category' => LintRuleCategory::Code,
            'defaultSeverity' => LintSeverity::Warning,
            'recommended' => false,
            'fixable' => true,
            'optionsClass' => null,
            'description' => 'The info string should follow the opening fence directly. The fix removes the whitespace.',
            'options' => [],
            'example' => [
                'invalid' => "``` php\necho 'Hello';\n```\n",
                'valid' => "```php\necho 'Hello';\n```\n",
            ],
        ],
        'prefer-fenced-code-blocks' => [
            'class' => PreferFencedCodeBlocksRule::class,
            'summary' => 'Prefer fenced code blocks over indented code blocks.',
            'category' => LintRuleCategory::Code,
            'defaultSeverity' => LintSeverity::Warning,
            'recommended' => false,
            'fixable' => true,
            'optionsClass' => null,
            'description' => 'Indented code blocks cannot declare a language and are easy to create by accident. The fix rewrites a top-level block as a fenced block, with a fence longer than any backtick run in the code. It writes the default-language of require-code-block-language when that rule is enabled with one. Blocks in lists and block quotes are reported without a fix.',
            'options' => [],
            'example' => [
                'invalid' => "Run:\n\n    composer install\n",
                'valid' => "Run:\n\n```\ncomposer install\n```\n",
            ],
        ],
        'require-closed-code-fence' => [
            'class' => RequireClosedCodeFenceRule::class,
            'summary' => 'Require fenced code blocks to have a closing fence.',
            'category' => LintRuleCategory::Code,
            'defaultSeverity' => LintSeverity::Error,
            'recommended' => true,
            'fixable' => false,
            'optionsClass' => null,
            'description' => 'An unclosed fence turns the rest of the document into code.',
            'options' => [],
            'example' => [
                'invalid' => "```php\necho 'Hello';\n",
                'valid' => "```php\necho 'Hello';\n```\n",
            ],
        ],
        'consistent-table-columns' => [
            'class' => ConsistentTableColumnsRule::class,
            'summary' => 'Require table body rows to match the header width.',
            'category' => LintRuleCategory::Structure,
            'defaultSeverity' => LintSeverity::Error,
            'recommended' => true,
            'fixable' => false,
            'optionsClass' => null,
            'description' => 'A GFM table row with more or fewer cells than the header is padded or truncated when rendered, which hides content.',
            'options' => [],
            'example' => [
                'invalid' => "| Name | Value |\n| --- | --- |\n| a | 1 | extra |\n",
                'valid' => "| Name | Value |\n| --- | --- |\n| a | 1 |\n",
            ],
        ],
        'no-trailing-spaces' => [
            'class' => NoTrailingSpacesRule::class,
            'summary' => 'Disallow trailing spaces except Markdown hard breaks.',
            'category' => LintRuleCategory::Style,
            'defaultSeverity' => LintSeverity::Warning,
            'recommended' => true,
            'fixable' => true,
            'optionsClass' => NoTrailingSpacesOptions::class,
            'description' => 'Trailing spaces are invisible and produce noisy diffs. Inside a paragraph, spaces before a line break are a hard break: exactly hard-break-spaces of them (2 by default) are allowed, and another count is reported and fixed to that count. Spaces on the last line of a paragraph, in headings and elsewhere are not a hard break; the fix removes them. With hard-break-spaces 0, the fix turns each space hard break into a backslash hard break. Code, HTML and front matter are left alone.',
            'options' => [
                'hardBreakSpaces' => 'Trailing spaces accepted as a hard break: 0, or 2 and more. 0 reports every space hard break and fixes it to a backslash.',
            ],
            'example' => [
                'invalid' => "Some text \n",
                'valid' => "Some text\n",
            ],
        ],
        'final-newline' => [
            'class' => FinalNewlineRule::class,
            'summary' => 'Require exactly one final newline.',
            'category' => LintRuleCategory::Style,
            'defaultSeverity' => LintSeverity::Warning,
            'recommended' => true,
            'fixable' => true,
            'optionsClass' => null,
            'description' => 'POSIX tools and most editors expect a text file to end with a line ending, and empty lines after it are noise. The fix adds the missing line ending or removes the extra empty lines.',
            'options' => [],
            'example' => [
                'invalid' => "Some text",
                'valid' => "Some text\n",
            ],
        ],
        'no-dead-anchor' => [
            'class' => NoDeadAnchorRule::class,
            'summary' => 'Disallow fragment links to missing headings or HTML anchors.',
            'category' => LintRuleCategory::Links,
            'defaultSeverity' => LintSeverity::Error,
            'recommended' => true,
            'fixable' => false,
            'optionsClass' => NoDeadAnchorOptions::class,
            'description' => 'A fragment link (#section) must match the GitHub anchor of a heading in the same document, or an HTML anchor: the id attribute of any element, or the name attribute of an <a> element. Heading anchors follow GitHub: lowercase, punctuation removed, each space turned into a hyphen, duplicates suffixed with -1, -2. The empty fragment (#) is left to no-empty-links. Fragments match without case by default, as on GitHub, where #Usage reaches the usage heading; set ignore-case to false to match with case.',
            'options' => [
                'allow' => 'Fragments always accepted, such as top, which browsers resolve to the top of the page.',
                'htmlAnchors' => 'Count HTML id attributes, and name attributes of <a> elements, as targets.',
                'ignoreCase' => 'Compare fragments without case. False matches them with case, as a browser matches a plain id.',
            ],
            'example' => [
                'invalid' => "# Guide\n\nSee [usage](#usage).\n",
                'valid' => "# Guide\n\n## Usage\n\nSee [usage](#usage).\n",
            ],
        ],
        'no-dead-relative-links' => [
            'class' => NoDeadRelativeLinksRule::class,
            'summary' => 'Disallow relative links to missing files.',
            'category' => LintRuleCategory::Links,
            'defaultSeverity' => LintSeverity::Error,
            'recommended' => true,
            'fixable' => false,
            'optionsClass' => NoDeadRelativeLinksOptions::class,
            'description' => 'A link without a scheme, such as guide.md or ../src/, must name a file or directory that exists, resolved from the directory of the document. The query and fragment are ignored and the path is percent-decoded. A path starting with / resolves from the root option, relative to the project root; by default it is skipped, since / means the repository on GitHub and the site on a documentation site. When the target does not exist, the extensions option is tried: guide passes when guide.md exists. A link that resolves outside the project root, or whose path holds a template placeholder ({{, {% or ${), is skipped. The case of each segment must match the name on disk unless case-sensitive is false. The rule needs the document path: without it, as for text read from standard input without a file name, it reports nothing.',
            'options' => [
                'root' => 'Directory, relative to the project root, that paths starting with / resolve from. Null skips them.',
                'extensions' => 'Extensions tried, in order, when the target does not exist: guide passes when guide.md exists.',
                'ignore' => 'Glob patterns of link paths never checked, matched against the path as written; * also matches /.',
                'allowDirectories' => 'Accept a link to a directory.',
                'caseSensitive' => 'Require the case of each path segment to match the name on disk, as on Linux and GitHub.',
            ],
            'example' => [
                'invalid' => "See the [guide](docs/gide.md).\n",
                'valid' => "See the [guide](docs/guide.md).\n",
            ],
            'crossFile' => true,
        ],
        'no-missing-images' => [
            'class' => NoMissingImagesRule::class,
            'summary' => 'Disallow images whose local file is missing.',
            'category' => LintRuleCategory::Links,
            'defaultSeverity' => LintSeverity::Error,
            'recommended' => true,
            'fixable' => false,
            'optionsClass' => NoMissingImagesOptions::class,
            'description' => 'An image source without a scheme, such as logo.png or ../assets/logo.svg, must name a file that exists, resolved from the directory of the document as no-dead-relative-links resolves links. Sources starting with / follow the root option, and are skipped by default. The rule needs the document path: without it, it reports nothing.',
            'options' => [
                'root' => 'Directory, relative to the project root, that sources starting with / resolve from. Null skips them.',
                'ignore' => 'Glob patterns of image paths never checked, matched against the path as written; * also matches /.',
                'caseSensitive' => 'Require the case of each path segment to match the name on disk, as on Linux and GitHub.',
            ],
            'example' => [
                'invalid' => "![Project logo](assets/logo.svg)\n",
                'valid' => "![Project logo](assets/logo.png)\n",
            ],
            'crossFile' => true,
        ],
        'no-dead-cross-file-anchors' => [
            'class' => NoDeadCrossFileAnchorsRule::class,
            'summary' => 'Disallow links to missing headings or HTML anchors of another Markdown file.',
            'category' => LintRuleCategory::Links,
            'defaultSeverity' => LintSeverity::Error,
            'recommended' => true,
            'fixable' => false,
            'optionsClass' => NoDeadCrossFileAnchorsOptions::class,
            'description' => 'A link such as guide.md#usage must match a heading anchor or an HTML anchor of guide.md, read as no-dead-anchor reads the current document, with the same allow, html-anchors and ignore-case options. The target resolves as for no-dead-relative-links, its .md extension omitted or not. A missing file is left to no-dead-relative-links. A file that is not Markdown, and a link with a query (guide.md?plain=1#L10), are skipped. Documents linted together are parsed once. The rule needs the document path: without it, it reports nothing.',
            'options' => [
                'allow' => 'Fragments always accepted, such as top, which browsers resolve to the top of the page.',
                'htmlAnchors' => 'Count HTML id attributes, and name attributes of <a> elements, as targets.',
                'ignoreCase' => 'Compare fragments without case. False matches them with case, as a browser matches a plain id.',
                'root' => 'Directory, relative to the project root, that paths starting with / resolve from. Null skips them.',
            ],
            'example' => [
                'invalid' => "See [installation](docs/guide.md#instal).\n",
                'valid' => "See [installation](docs/guide.md#install).\n",
            ],
            'crossFile' => true,
        ],
    ];

    /**
     * @return list<string>
     */
    public function ids(): array
    {
        return array_keys(self::RULES);
    }

    public function has(string $id): bool
    {
        return isset(self::RULES[$id]);
    }

    /**
     * Fail unless the id names a built-in rule.
     *
     * @throws UnknownLintRuleException with the closest known id as suggestion
     */
    public function assertKnown(string $id): void
    {
        if (!$this->has($id)) {
            throw new UnknownLintRuleException($id, $this->suggest($id));
        }
    }

    /**
     * Fail unless the options fit a built-in rule: the rule takes options and
     * they are of its options class. Null always fits.
     */
    public function assertOptions(string $id, ?LintRuleOptions $options): void
    {
        $this->assertKnown($id);
        $this->validateOptions($id, self::RULES[$id]['optionsClass'], $options);
    }

    /**
     * Build a rule's options object from configuration values keyed by
     * option name (kebab-case, see LintRuleMetadata::$options). Missing
     * options keep their defaults.
     *
     * @param array<string, mixed> $values
     *
     * @throws UnknownLintRuleException          when the rule does not exist
     * @throws InvalidMarkdownArgumentException when the rule takes no options, an
     *                                          option is unknown, or a value has
     *                                          the wrong type or is rejected by
     *                                          the options class
     */
    public function createOptions(string $id, array $values): LintRuleOptions
    {
        $this->assertKnown($id);
        $metadata = $this->metadataFrom($id, self::RULES[$id]);
        $class = $metadata->optionsClass;

        if (null === $class) {
            throw new InvalidMarkdownArgumentException(\sprintf('Lint rule "%s" does not accept options.', $id));
        }

        $byName = [];

        foreach ($metadata->options as $option) {
            $byName[$option->name] = $option;
        }

        $arguments = [];

        foreach ($values as $name => $value) {
            $option = $byName[$name] ?? throw new InvalidMarkdownArgumentException(\sprintf(
                'Unknown option "%s" for lint rule "%s" (known options: %s).',
                $name,
                $id,
                implode(', ', array_keys($byName)),
            ));

            if (!self::matchesType($value, $option->type)) {
                throw new InvalidMarkdownArgumentException(\sprintf(
                    'Option "%s" of lint rule "%s" expects %s, %s given.',
                    $name,
                    $id,
                    $option->type,
                    get_debug_type($value),
                ));
            }

            $arguments[$option->parameter] = $value;
        }

        return new $class(...$arguments);
    }

    /**
     * @return list<LintRuleMetadata>
     */
    public function metadata(): array
    {
        $metadata = [];

        foreach (self::RULES as $id => $definition) {
            $metadata[] = $this->metadataFrom($id, $definition);
        }

        return $metadata;
    }

    public function metadataFor(string $id): ?LintRuleMetadata
    {
        $definition = self::RULES[$id] ?? null;

        return null === $definition ? null : $this->metadataFrom($id, $definition);
    }

    /**
     * @return list<string>
     */
    public function recommendedIds(): array
    {
        $ids = [];

        foreach ($this->metadata() as $metadata) {
            if ($metadata->recommended) {
                $ids[] = $metadata->id;
            }
        }

        return $ids;
    }

    public function create(string $id, ?LintRuleOptions $options = null): ?Rule
    {
        $definition = self::RULES[$id] ?? null;

        if (null === $definition) {
            return null;
        }

        $this->validateOptions($id, $definition['optionsClass'], $options);
        $class = $definition['class'];

        if (is_subclass_of($class, ConfigurableRule::class)) {
            return $class::fromOptions($options);
        }

        return new $class();
    }

    /**
     * @return list<Rule>
     */
    public function resolve(LintConfig $config): array
    {
        return $this->resolveConfigured($config)->builtIns;
    }

    /**
     * @param array<string, LintRuleDefinition> $customDefinitions
     */
    public function resolveConfigured(LintConfig $config, array $customDefinitions = []): ResolvedLintRules
    {
        $seen = [];

        foreach ($config->enabledRules as $id) {
            if (isset($seen[$id])) {
                throw new InvalidMarkdownArgumentException(\sprintf('Duplicate lint rule "%s".', $id));
            }

            if (!$this->has($id) && !isset($customDefinitions[$id])) {
                throw new UnknownLintRuleException($id, $this->suggest($id, array_keys($customDefinitions)));
            }

            $seen[$id] = true;
        }

        foreach (array_keys($config->severityByRule) as $id) {
            if (!$this->has($id) && !isset($customDefinitions[$id])) {
                throw new UnknownLintRuleException($id, $this->suggest($id, array_keys($customDefinitions)), 'in severity overrides');
            }
        }

        foreach ($config->optionsByRule as $id => $options) {
            if (!$this->has($id)) {
                if (isset($customDefinitions[$id])) {
                    throw new InvalidMarkdownArgumentException(\sprintf('Custom lint rule "%s" does not declare typed options.', $id));
                }

                throw new UnknownLintRuleException($id, $this->suggest($id), 'in option overrides');
            }

            $this->validateOptions($id, self::RULES[$id]['optionsClass'], $options);
        }

        $builtIns = [];
        $custom = [];

        foreach ($config->enabledRules as $id) {
            $definition = $customDefinitions[$id] ?? null;

            if ($definition instanceof LintRuleDefinition) {
                $custom[] = new ConfiguredLintRule($id, $definition, $definition->create());

                continue;
            }

            $rule = $this->create($id, $config->optionsFor($id));

            if (!$rule instanceof Rule) {
                throw new \LogicException(\sprintf('Registered lint rule "%s" cannot be created.', $id));
            }

            $builtIns[] = $rule;
        }

        return new ResolvedLintRules($builtIns, $custom);
    }

    /**
     * @param array{
     *     class: class-string<Rule>,
     *     summary: string,
     *     category: LintRuleCategory,
     *     defaultSeverity: LintSeverity,
     *     recommended: bool,
     *     fixable: bool,
     *     optionsClass: class-string<LintRuleOptions>|null,
     *     description: string,
     *     options: array<string, string>,
     *     example: array{invalid: string, valid: string},
     *     crossFile?: bool
     * } $definition
     */
    private function metadataFrom(string $id, array $definition): LintRuleMetadata
    {
        return new LintRuleMetadata(
            id: $id,
            summary: $definition['summary'],
            category: $definition['category'],
            defaultSeverity: $definition['defaultSeverity'],
            recommended: $definition['recommended'],
            fixable: $definition['fixable'],
            optionsClass: $definition['optionsClass'],
            description: $definition['description'],
            example: new LintRuleExample($definition['example']['invalid'], $definition['example']['valid']),
            options: $this->optionSchema($definition['optionsClass'], $definition['options']),
            crossFile: $definition['crossFile'] ?? false,
        );
    }

    /**
     * Option schema of an options class, read from its constructor: one
     * entry per parameter, with its type and default value.
     *
     * @param class-string<LintRuleOptions>|null $class
     * @param array<string, string>              $descriptions
     *
     * @return list<LintRuleOption>
     */
    private function optionSchema(?string $class, array $descriptions): array
    {
        if (null === $class) {
            return [];
        }

        $constructor = new \ReflectionClass($class)->getConstructor();
        $options = [];

        foreach ($constructor?->getParameters() ?? [] as $parameter) {
            $options[] = new LintRuleOption(
                name: strtolower((string) preg_replace('/[A-Z]/', '-$0', $parameter->getName())),
                parameter: $parameter->getName(),
                type: (string) $parameter->getType(),
                default: $parameter->isDefaultValueAvailable() ? $parameter->getDefaultValue() : null,
                description: $descriptions[$parameter->getName()] ?? '',
            );
        }

        return $options;
    }

    /**
     * Closest known rule id within a small edit distance, for error messages.
     *
     * @param list<string> $extraIds
     */
    private function suggest(string $id, array $extraIds = []): ?string
    {
        $best = null;
        $bestDistance = max(2, intdiv(\strlen($id), 4)) + 1;

        foreach ([...$this->ids(), ...$extraIds] as $candidate) {
            $distance = levenshtein($id, $candidate);

            if ($distance < $bestDistance) {
                $best = $candidate;
                $bestDistance = $distance;
            }
        }

        return $best;
    }

    private static function matchesType(mixed $value, string $type): bool
    {
        $nullable = str_starts_with($type, '?');
        $name = ltrim($type, '?');

        if (null === $value) {
            return $nullable || 'mixed' === $name;
        }

        $actual = get_debug_type($value);

        return $actual === $name
            || 'mixed' === $name
            || ('float' === $name && 'int' === $actual)
            || $value instanceof $name;
    }

    /**
     * @param class-string<LintRuleOptions>|null $expected
     */
    private function validateOptions(string $id, ?string $expected, ?LintRuleOptions $options): void
    {
        if (null === $options) {
            return;
        }

        if (null === $expected) {
            throw new InvalidMarkdownArgumentException(\sprintf('Lint rule "%s" does not accept options.', $id));
        }

        if ($options::class !== $expected) {
            throw new InvalidMarkdownArgumentException(\sprintf('Lint rule "%s" expects options of type %s, %s given.', $id, $expected, $options::class));
        }
    }
}
