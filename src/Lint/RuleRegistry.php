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
use Alto\Markdown\Lint\Options\BlankLinesAroundOptions;
use Alto\Markdown\Lint\Options\FrontMatterAllowedKeysOptions;
use Alto\Markdown\Lint\Options\FrontMatterKeyStyleOptions;
use Alto\Markdown\Lint\Options\FrontMatterRequiredKeysOptions;
use Alto\Markdown\Lint\Options\FrontMatterTitleMatchesH1Options;
use Alto\Markdown\Lint\Options\FrontMatterValidOptions;
use Alto\Markdown\Lint\Options\HeadingPunctuationOptions;
use Alto\Markdown\Lint\Options\ListMarkerStyleOptions;
use Alto\Markdown\Lint\Options\MaxHeadingDepthOptions;
use Alto\Markdown\Lint\Options\MaxHeadingLengthOptions;
use Alto\Markdown\Lint\Options\MaxLineLengthOptions;
use Alto\Markdown\Lint\Options\NoDeadAnchorOptions;
use Alto\Markdown\Lint\Options\NoDeadCrossFileAnchorsOptions;
use Alto\Markdown\Lint\Options\NoDeadReferenceDefinitionsOptions;
use Alto\Markdown\Lint\Options\NoDeadRelativeLinksOptions;
use Alto\Markdown\Lint\Options\NoDuplicateHeadingsOptions;
use Alto\Markdown\Lint\Options\NoEmphasisAsHeadingOptions;
use Alto\Markdown\Lint\Options\NoInlineHtmlOptions;
use Alto\Markdown\Lint\Options\NoMissingImagesOptions;
use Alto\Markdown\Lint\Options\NoMultipleBlankLinesOptions;
use Alto\Markdown\Lint\Options\NoTrailingSpacesOptions;
use Alto\Markdown\Lint\Options\NoUndefinedReferencesOptions;
use Alto\Markdown\Lint\Options\OrderedListNumberingOptions;
use Alto\Markdown\Lint\Options\ParagraphLayoutOptions;
use Alto\Markdown\Lint\Options\RequireCodeBlockLanguageOptions;
use Alto\Markdown\Lint\Options\RequireImageAltOptions;
use Alto\Markdown\Lint\Options\RequireTitleOptions;
use Alto\Markdown\Lint\Options\SingleH1Options;
use Alto\Markdown\Lint\Rule\BlankLinesAroundRule;
use Alto\Markdown\Lint\Rule\CodeFenceInfoSpacingRule;
use Alto\Markdown\Lint\Rule\ConsistentTableColumnsRule;
use Alto\Markdown\Lint\Rule\FinalNewlineRule;
use Alto\Markdown\Lint\Rule\FrontMatterAllowedKeysRule;
use Alto\Markdown\Lint\Rule\FrontMatterKeyStyleRule;
use Alto\Markdown\Lint\Rule\FrontMatterNoDuplicateKeysRule;
use Alto\Markdown\Lint\Rule\FrontMatterRequiredKeysRule;
use Alto\Markdown\Lint\Rule\FrontMatterTitleMatchesH1Rule;
use Alto\Markdown\Lint\Rule\FrontMatterValidRule;
use Alto\Markdown\Lint\Rule\HeadingPunctuationRule;
use Alto\Markdown\Lint\Rule\ListIndentRule;
use Alto\Markdown\Lint\Rule\ListMarkerStyleRule;
use Alto\Markdown\Lint\Rule\MaxHeadingDepthRule;
use Alto\Markdown\Lint\Rule\MaxHeadingLengthRule;
use Alto\Markdown\Lint\Rule\MaxLineLengthRule;
use Alto\Markdown\Lint\Rule\NoBareUrlsRule;
use Alto\Markdown\Lint\Rule\NoDeadAnchorRule;
use Alto\Markdown\Lint\Rule\NoDeadCrossFileAnchorsRule;
use Alto\Markdown\Lint\Rule\NoDeadReferenceDefinitionsRule;
use Alto\Markdown\Lint\Rule\NoDeadRelativeLinksRule;
use Alto\Markdown\Lint\Rule\NoDuplicateHeadingsRule;
use Alto\Markdown\Lint\Rule\NoDuplicateReferenceDefinitionsRule;
use Alto\Markdown\Lint\Rule\NoEmphasisAsHeadingRule;
use Alto\Markdown\Lint\Rule\NoEmptyLinksRule;
use Alto\Markdown\Lint\Rule\NoInlineHtmlRule;
use Alto\Markdown\Lint\Rule\NoMissingImagesRule;
use Alto\Markdown\Lint\Rule\NoMultipleBlankLinesRule;
use Alto\Markdown\Lint\Rule\NoSkippedHeadingLevelsRule;
use Alto\Markdown\Lint\Rule\NoTrailingSpacesRule;
use Alto\Markdown\Lint\Rule\NoUndefinedReferencesRule;
use Alto\Markdown\Lint\Rule\OrderedListNumberingRule;
use Alto\Markdown\Lint\Rule\ParagraphLayoutRule;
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
     *     example: array{invalid: string, valid: string, options?: array<string, mixed>},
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
            'description' => 'A document has one title. A second top-level heading usually means a section was written at the wrong level. A non-empty front matter title (the front-matter-title key) is the title, so any level 1 heading after it is reported, as markdownlint MD025. An empty heading is not a title.',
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
            'description' => 'The first block of the document must be a level 1 heading. Front matter and leading HTML comments are skipped, and a non-empty front matter title (the front-matter-title key) counts as the title.',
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
            'optionsClass' => RequireImageAltOptions::class,
            'description' => 'Screen readers announce the alternative text of an image. An image without one is either skipped or read as its file name. With html, an <img> element of inline HTML or of an HTML block needs a non-empty alt attribute too, unless it has aria-hidden="true", as markdownlint MD045.',
            'options' => [
                'html' => 'Also check <img> elements in inline HTML and HTML blocks.',
            ],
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
            'fixable' => true,
            'optionsClass' => null,
            'description' => 'An unclosed fence turns the rest of its container into code: at the top level, the rest of the document. The fix appends the closing fence at the end of the document, where the block already ends, so the rendered output stays the same. Inside a list item or a block quote, the block ends with the container, and the problem is reported without a fix.',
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
            'fixable' => true,
            'optionsClass' => null,
            'description' => 'A GFM table row with more or fewer cells than the header is padded or truncated when rendered, which hides content. The fix appends empty cells to a short row, as the renderer already shows it. A long row is reported without a fix: removing its extra cells would delete text.',
            'options' => [],
            'example' => [
                'invalid' => "| Name | Value |\n| --- | --- |\n| a |\n",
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
            'description' => 'Trailing spaces are invisible and produce noisy diffs. Inside a paragraph, spaces before a line break are a hard break: exactly hard-break-spaces of them (2 by default) are allowed, as markdownlint MD009, and another count is reported and fixed to that count. The same holds between the lines of a setext heading. Spaces on the last line of a paragraph or heading, in an ATX heading and elsewhere are not a hard break; the fix removes them. With hard-break-spaces 0, the fix turns each space hard break into a backslash hard break. Code, HTML and front matter are left alone.',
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
            'description' => 'POSIX tools and most editors expect a text file to end with a line ending, and empty lines after it are noise. The fix adds the missing line ending or removes the extra empty lines; a last line of only spaces and tabs is removed rather than ended.',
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
            'description' => 'A fragment link (#section) must match the GitHub anchor of a heading in the same document, or an HTML anchor: the id attribute of any element, or the name attribute of an <a> element. Heading anchors follow GitHub: lowercase, punctuation removed, each space turned into a hyphen, duplicates suffixed with -1, -2. The empty fragment (#) is left to no-empty-links, and a fragment holding a template placeholder ({{, {% or ${) is skipped. Fragments match without case by default, as on GitHub, where #Usage reaches the usage heading; set ignore-case to false to match with case.',
            'options' => [
                'allow' => 'Fragments always accepted, such as top, which browsers resolve to the top of the page.',
                'htmlAnchors' => 'Count HTML id attributes, and name attributes of <a> elements, as targets.',
                'ignoreCase' => 'Compare fragments without case. False matches them with case, as a browser matches a plain id.',
                'html' => 'Also check the href of <a> elements in inline HTML and HTML blocks.',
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
            'description' => 'A link without a scheme, such as guide.md or ../src/, must name a file or directory that exists, resolved from the directory of the document. The query and fragment are ignored and the path is percent-decoded. A path starting with / resolves from the root option, relative to the project root; by default it is skipped, since / means the repository on GitHub and the site on a documentation site. When the target does not exist, the extensions option is tried: guide passes when guide.md exists. A link that resolves outside the project root, or whose path holds a template placeholder ({{, {% or ${), is skipped. A path ending with / names a directory: a file at that path is reported, as GitHub answers it with a 404. The case of each segment must match the name on disk unless case-sensitive is false. The rule needs the document path: without it, as for text read from standard input without a file name, it reports nothing.',
            'options' => [
                'root' => 'Directory, relative to the project root, that paths starting with / resolve from. Null skips them.',
                'extensions' => 'Extensions tried, in order, when the target does not exist: guide passes when guide.md exists.',
                'ignore' => 'Glob patterns of link paths never checked, matched against the path as written; * also matches /.',
                'allowDirectories' => 'Accept a link to a directory.',
                'caseSensitive' => 'Require the case of each path segment to match the name on disk, as on Linux and GitHub.',
                'html' => 'Also check the href of <a> elements in inline HTML and HTML blocks.',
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
            'description' => 'An image source without a scheme, such as logo.png or ../assets/logo.svg, must name a file that exists, resolved from the directory of the document as no-dead-relative-links resolves links. Sources starting with / follow the root option, and are skipped by default. A source ending with / names no image and is reported. The rule needs the document path: without it, it reports nothing.',
            'options' => [
                'root' => 'Directory, relative to the project root, that sources starting with / resolve from. Null skips them.',
                'ignore' => 'Glob patterns of image paths never checked, matched against the path as written; * also matches /.',
                'caseSensitive' => 'Require the case of each path segment to match the name on disk, as on Linux and GitHub.',
                'html' => 'Also check the src of <img> and <source> elements in inline HTML and HTML blocks.',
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
            'description' => 'A link such as guide.md#usage must match a heading anchor or an HTML anchor of guide.md, read as no-dead-anchor reads the current document, with the same allow, html-anchors and ignore-case options. The target resolves as for no-dead-relative-links, its .md extension omitted or not. A missing file is left to no-dead-relative-links. A file that is not Markdown, a link with a query (guide.md?plain=1#L10) or ending with /, and a fragment holding a template placeholder are skipped. Documents linted together are parsed once. The rule needs the document path: without it, it reports nothing.',
            'options' => [
                'allow' => 'Fragments always accepted, such as top, which browsers resolve to the top of the page.',
                'htmlAnchors' => 'Count HTML id attributes, and name attributes of <a> elements, as targets.',
                'ignoreCase' => 'Compare fragments without case. False matches them with case, as a browser matches a plain id.',
                'root' => 'Directory, relative to the project root, that paths starting with / resolve from. Null skips them.',
                'html' => 'Also check the href of <a> elements in inline HTML and HTML blocks.',
            ],
            'example' => [
                'invalid' => "See [installation](docs/guide.md#instal).\n",
                'valid' => "See [installation](docs/guide.md#install).\n",
            ],
            'crossFile' => true,
        ],
        'list-marker-style' => [
            'class' => ListMarkerStyleRule::class,
            'summary' => 'Require one bullet list marker.',
            'category' => LintRuleCategory::Style,
            'defaultSeverity' => LintSeverity::Warning,
            'recommended' => true,
            'fixable' => true,
            'optionsClass' => ListMarkerStyleOptions::class,
            'description' => 'Bullet list items marked with -, * and + render the same, so a mix only adds noise to the source. With the default style, consistent, the marker of the first bullet item of the document is the expected one, as markdownlint MD004. Ordered lists are left to ordered-list-numbering. The fix rewrites the marker, except where the change would merge two adjacent lists or turn a line into a thematic break.',
            'options' => [
                'style' => 'Expected marker: consistent (the first bullet marker of the document), dash, asterisk or plus.',
            ],
            'example' => [
                'invalid' => "- Install\n  * Composer\n- Configure\n",
                'valid' => "- Install\n  - Composer\n- Configure\n",
            ],
        ],
        'ordered-list-numbering' => [
            'class' => OrderedListNumberingRule::class,
            'summary' => 'Require ordered list items to follow one numbering style.',
            'category' => LintRuleCategory::Style,
            'defaultSeverity' => LintSeverity::Warning,
            'recommended' => false,
            'fixable' => true,
            'optionsClass' => OrderedListNumberingOptions::class,
            'description' => 'Renderers number the items of an ordered list from the first number, whatever the source says, so a source that says otherwise misleads its readers. The first number is the start of the list and is never reported. With ordered, the next items count up by one; with one, they repeat the first number; with the default, consistent, a list whose second item repeats the first number follows one, any other list follows ordered, as markdownlint MD029. The fix rewrites the number when it keeps its width or the item is one line long.',
            'options' => [
                'style' => 'Numbering after the first item: consistent (chosen per list), ordered (1, 2, 3) or one (1, 1, 1).',
            ],
            'example' => [
                'invalid' => "1. Install\n3. Configure\n",
                'valid' => "1. Install\n2. Configure\n",
            ],
        ],
        'list-indent' => [
            'class' => ListIndentRule::class,
            'summary' => 'Require list items to line up and nested lists to start at the parent content.',
            'category' => LintRuleCategory::Style,
            'defaultSeverity' => LintSeverity::Warning,
            'recommended' => false,
            'fixable' => false,
            'optionsClass' => null,
            'description' => 'The items of one list must start their marker at the same column, as markdownlint MD005; ordered items may instead align the end of their number (9. and 10.). A nested list must start at the content column of its parent item: two columns under "- ", three under "1. ". Columns count from the start of the line, block quote markers included; a line with a tab before the marker is skipped.',
            'options' => [],
            'example' => [
                'invalid' => "- Install\n    - Composer\n",
                'valid' => "- Install\n  - Composer\n",
            ],
        ],
        'max-line-length' => [
            'class' => MaxLineLengthRule::class,
            'summary' => 'Limit the length of lines.',
            'category' => LintRuleCategory::Style,
            'defaultSeverity' => LintSeverity::Warning,
            'recommended' => false,
            'fixable' => false,
            'optionsClass' => MaxLineLengthOptions::class,
            'description' => 'Long lines are hard to read in a terminal and produce wide diffs. Length counts Unicode code points. Front matter, link reference definitions and HTML blocks are never checked; headings are checked by default, code blocks and tables are not. With ignore-urls, a line whose overflow holds no whitespace and ends in a URL, an autolink or a link destination is accepted, since it cannot be broken there, as markdownlint MD013. A line that ignore-pattern matches is accepted.',
            'options' => [
                'max' => 'Longest line accepted, in code points.',
                'headings' => 'Check heading lines.',
                'codeBlocks' => 'Check the lines of fenced and indented code blocks.',
                'tables' => 'Check table lines.',
                'ignoreUrls' => 'Accept a line whose overflow is the end of a URL, an autolink or a link destination.',
                'ignorePattern' => 'PCRE pattern, delimiters included, of lines never reported. Null checks every line.',
            ],
            'example' => [
                'invalid' => "This sentence runs on and on, well past the eighty characters that the rule accepts by default.\n",
                'valid' => "This sentence runs on and on, well past the eighty characters\nthat the rule accepts by default.\n",
            ],
        ],
        'paragraph-layout' => [
            'class' => ParagraphLayoutRule::class,
            'summary' => 'Disallow ignored indentation on paragraph lines, and optionally require a wrap width.',
            'category' => LintRuleCategory::Style,
            'defaultSeverity' => LintSeverity::Warning,
            'recommended' => true,
            'fixable' => true,
            'optionsClass' => ParagraphLayoutOptions::class,
            'description' => 'Markdown ignores the whitespace before a paragraph and before its continuation lines, so it only adds noise. The fix removes it, keeping the prefix a quote or a list needs, and keeps the indentation of a line whose first word would otherwise open a block. With width (80 by default), the rule also reports a paragraph that is not wrapped at that many characters, and the fix joins its soft line breaks and breaks it before the first word that passes the width. A hard break, a code span, inline HTML, an image, an autolink, a link destination and a word longer than the width stay whole, and no line starts with a word that would open a block. Code, HTML, tables, headings and front matter are left alone.',
            'options' => [
                'width' => 'Width paragraphs are wrapped at, in characters, 20 or more (80 by default). Null leaves line breaks alone.',
                'indent' => 'Report whitespace Markdown ignores at the start of paragraph lines.',
            ],
            'example' => [
                'invalid' => "Some text\n   on two lines\n",
                'valid' => "Some text on two lines\n",
            ],
        ],
        'no-multiple-blank-lines' => [
            'class' => NoMultipleBlankLinesRule::class,
            'summary' => 'Disallow consecutive blank lines.',
            'category' => LintRuleCategory::Style,
            'defaultSeverity' => LintSeverity::Warning,
            'recommended' => true,
            'fixable' => true,
            'optionsClass' => NoMultipleBlankLinesOptions::class,
            'description' => 'More than max consecutive blank lines render as one and only add noise to the source, as markdownlint MD012. Blank lines inside code blocks, HTML blocks and front matter are content and are not counted. Blank lines at the end of the document are left to final-newline. The fix removes the extra lines.',
            'options' => [
                'max' => 'Consecutive blank lines accepted.',
            ],
            'example' => [
                'invalid' => "# Guide\n\n\nIntroduction.\n",
                'valid' => "# Guide\n\nIntroduction.\n",
            ],
        ],
        'blank-lines-around' => [
            'class' => BlankLinesAroundRule::class,
            'summary' => 'Require blank lines around headings, lists, fenced code blocks and tables.',
            'category' => LintRuleCategory::Style,
            'defaultSeverity' => LintSeverity::Warning,
            'recommended' => true,
            'fixable' => true,
            'optionsClass' => BlankLinesAroundOptions::class,
            'description' => 'A heading, list, fenced code block or table written against its neighbour is hard to spot in the source, and some renderers read it differently. Each of these blocks must be separated from the previous and next block of its container by a blank line, as markdownlint MD022, MD031, MD032 and MD058. The first and last blocks of a container, and a block right after the front matter, need none. The fix inserts the blank line between top-level blocks; inside a list item or a block quote, the problem is reported without a fix, since a blank line there can turn a tight list into a loose one.',
            'options' => [
                'headings' => 'Check headings.',
                'lists' => 'Check lists.',
                'fences' => 'Check fenced code blocks.',
                'tables' => 'Check tables.',
            ],
            'example' => [
                'invalid' => "# Guide\nRun:\n```sh\ncomposer install\n```\n",
                'valid' => "# Guide\n\nRun:\n\n```sh\ncomposer install\n```\n",
            ],
        ],
        'max-heading-depth' => [
            'class' => MaxHeadingDepthRule::class,
            'summary' => 'Limit the depth of headings.',
            'category' => LintRuleCategory::Structure,
            'defaultSeverity' => LintSeverity::Warning,
            'recommended' => false,
            'fixable' => false,
            'optionsClass' => MaxHeadingDepthOptions::class,
            'description' => 'A heading deeper than max levels usually means the document needs splitting, and most tables of contents stop before it.',
            'options' => [
                'max' => 'Deepest heading level accepted, from 1 to 6.',
            ],
            'example' => [
                'invalid' => "# Guide\n\n## Install\n\n### Linux\n\n#### Debian\n\n##### Bookworm\n",
                'valid' => "# Guide\n\n## Install\n\n### Linux\n\n#### Debian\n\nOn Bookworm:\n",
            ],
        ],
        'max-heading-length' => [
            'class' => MaxHeadingLengthRule::class,
            'summary' => 'Limit the length of heading text.',
            'category' => LintRuleCategory::Structure,
            'defaultSeverity' => LintSeverity::Warning,
            'recommended' => false,
            'fixable' => false,
            'optionsClass' => MaxHeadingLengthOptions::class,
            'description' => 'Long headings make long anchors and crowd tables of contents. The length is the one of the rendered text, in Unicode code points: markers, emphasis delimiters and link destinations do not count. per-level sets another maximum for some levels.',
            'options' => [
                'max' => 'Longest heading text accepted, in code points.',
                'perLevel' => 'Longest heading text accepted for some levels, keyed by level, such as {"1": 50}.',
            ],
            'example' => [
                'invalid' => "# How to install, configure and run the application on every supported platform\n",
                'valid' => "# Installation\n",
            ],
        ],
        'heading-punctuation' => [
            'class' => HeadingPunctuationRule::class,
            'summary' => 'Disallow trailing punctuation in headings.',
            'category' => LintRuleCategory::Style,
            'defaultSeverity' => LintSeverity::Warning,
            'recommended' => false,
            'fixable' => true,
            'optionsClass' => HeadingPunctuationOptions::class,
            'description' => 'A heading is a title, not a sentence: it does not end with a period, a comma, a semicolon, a colon or an exclamation mark, as markdownlint MD026. A question mark is accepted by default. Only plain text counts: a heading that ends with a code span, a link, emphasis or an entity reference (&amp;) is not reported. The fix removes the punctuation, except when it is escaped, is the whole heading text, or would leave a # run that closes an ATX heading (# Issue #.).',
            'options' => [
                'punctuation' => 'Characters a heading must not end with.',
            ],
            'example' => [
                'invalid' => "# Installation:\n",
                'valid' => "# Installation\n",
            ],
        ],
        'no-emphasis-as-heading' => [
            'class' => NoEmphasisAsHeadingRule::class,
            'summary' => 'Disallow emphasis used instead of a heading.',
            'category' => LintRuleCategory::Structure,
            'defaultSeverity' => LintSeverity::Warning,
            'recommended' => false,
            'fixable' => false,
            'optionsClass' => NoEmphasisAsHeadingOptions::class,
            'description' => 'A line in bold or italics looks like a heading but is not one: it gets no anchor and is missing from the outline. The rule reports a top-level paragraph of one line whose only content is one emphasis or strong span of plain text, as markdownlint MD036. A line ending with punctuation is a sentence and is not reported.',
            'options' => [
                'punctuation' => 'Characters that end a sentence: an emphasized line ending with one is not reported.',
            ],
            'example' => [
                'invalid' => "**Installation**\n\nRun composer.\n",
                'valid' => "## Installation\n\nRun composer.\n",
            ],
        ],
        'no-inline-html' => [
            'class' => NoInlineHtmlRule::class,
            'summary' => 'Disallow raw HTML elements.',
            'category' => LintRuleCategory::Style,
            'defaultSeverity' => LintSeverity::Warning,
            'recommended' => false,
            'fixable' => false,
            'optionsClass' => NoInlineHtmlOptions::class,
            'description' => 'Raw HTML ties the document to an HTML renderer: other outputs drop it or show it as text, and many sites strip it. The rule reports each opening tag, in inline HTML and in HTML blocks, whose element is not in allowed-elements, as markdownlint MD033. Comments and closing tags are never reported. The default list accepts the elements Markdown has no syntax for and that GitHub renders.',
            'options' => [
                'allowedElements' => 'Element names accepted, without case.',
            ],
            'example' => [
                'invalid' => "Press <b>Save</b>.\n",
                'valid' => "Press **Save**.\n",
            ],
        ],
        'front-matter-valid' => [
            'class' => FrontMatterValidRule::class,
            'summary' => 'Require front matter that decodes.',
            'category' => LintRuleCategory::Structure,
            'defaultSeverity' => LintSeverity::Error,
            'recommended' => true,
            'fixable' => false,
            'optionsClass' => FrontMatterValidOptions::class,
            'description' => 'Front matter that does not decode breaks site generators, or is silently read as nothing. With a decoder, an exception it throws is reported at the line it names (getParsedLine() of symfony/yaml, or "line N" in its message), else at the opening fence, and a value that is not a mapping at the opening fence. Without one, the rule checks the top-level line structure: each top-level line must be a key ("key: value" in --- front matter, "key = value" or a table header in +++ front matter), YAML lines must not be indented with a tab, and strings and brackets must be closed.',
            'options' => [
                'frontMatterDecoder' => 'Decoder that reads the front matter (alto/frontmatter, or any YAML or TOML library). Null checks the line structure only. PHP only.',
            ],
            'example' => [
                'invalid' => "---\ntitle: Guide\ndate 2026-01-01\n---\n\n# Guide\n",
                'valid' => "---\ntitle: Guide\n---\n\n# Guide\n",
            ],
        ],
        'front-matter-no-duplicate-keys' => [
            'class' => FrontMatterNoDuplicateKeysRule::class,
            'summary' => 'Disallow top-level front matter keys defined twice.',
            'category' => LintRuleCategory::Structure,
            'defaultSeverity' => LintSeverity::Warning,
            'recommended' => false,
            'fixable' => true,
            'optionsClass' => null,
            'description' => 'Decoders disagree on a repeated key: some keep the last value without a warning, others such as symfony/yaml reject the block, and TOML forbids it. The rule scans the raw block and reports each later definition of a top-level key. The fix removes a later line that repeats the same key with the same one-line value; when the values differ, only the author knows which one is right, and the problem is reported without a fix.',
            'options' => [],
            'example' => [
                'invalid' => "---\ntitle: Guide\ntitle: Guide\n---\n",
                'valid' => "---\ntitle: Guide\n---\n",
            ],
        ],
        'front-matter-required-keys' => [
            'class' => FrontMatterRequiredKeysRule::class,
            'summary' => 'Require top-level front matter keys.',
            'category' => LintRuleCategory::Structure,
            'defaultSeverity' => LintSeverity::Warning,
            'recommended' => false,
            'fixable' => false,
            'optionsClass' => FrontMatterRequiredKeysOptions::class,
            'description' => 'Site generators and documentation tools read some keys from every page. Each key of keys the front matter does not define is reported at the opening fence. A document without front matter is accepted, unless require-front-matter is set.',
            'options' => [
                'keys' => 'Top-level keys the front matter must define.',
                'requireFrontMatter' => 'Report a document without front matter when keys is not empty.',
            ],
            'example' => [
                'invalid' => "---\ntitle: Guide\n---\n",
                'valid' => "---\ntitle: Guide\ndescription: Install and configure.\n---\n",
                'options' => ['keys' => ['title', 'description']],
            ],
        ],
        'front-matter-allowed-keys' => [
            'class' => FrontMatterAllowedKeysRule::class,
            'summary' => 'Restrict top-level front matter keys to a list.',
            'category' => LintRuleCategory::Structure,
            'defaultSeverity' => LintSeverity::Warning,
            'recommended' => false,
            'fixable' => false,
            'optionsClass' => FrontMatterAllowedKeysOptions::class,
            'description' => 'A misspelled key is ignored by the tool that reads the front matter. Each top-level key not in keys is reported, with the closest allowed key when one is near. Null accepts any key.',
            'options' => [
                'keys' => 'Top-level keys accepted. Null accepts any key.',
            ],
            'example' => [
                'invalid' => "---\ntitel: Guide\n---\n",
                'valid' => "---\ntitle: Guide\n---\n",
                'options' => ['keys' => ['title', 'description']],
            ],
        ],
        'front-matter-key-style' => [
            'class' => FrontMatterKeyStyleRule::class,
            'summary' => 'Require one naming style for top-level front matter keys.',
            'category' => LintRuleCategory::Style,
            'defaultSeverity' => LintSeverity::Warning,
            'recommended' => false,
            'fixable' => false,
            'optionsClass' => FrontMatterKeyStyleOptions::class,
            'description' => 'Mixed key styles make keys hard to guess and easy to misspell. Each top-level key must follow style: snake (publish_date), kebab (publish-date) or camel (publishDate). Nested keys are not checked.',
            'options' => [
                'style' => 'Key style: snake, kebab or camel.',
            ],
            'example' => [
                'invalid' => "---\npublishDate: 2026-01-01\n---\n",
                'valid' => "---\npublish_date: 2026-01-01\n---\n",
            ],
        ],
        'front-matter-title-matches-h1' => [
            'class' => FrontMatterTitleMatchesH1Rule::class,
            'summary' => 'Require the front matter title to match the level 1 heading.',
            'category' => LintRuleCategory::Structure,
            'defaultSeverity' => LintSeverity::Warning,
            'recommended' => false,
            'fixable' => false,
            'optionsClass' => FrontMatterTitleMatchesH1Options::class,
            'description' => 'The front matter title feeds the page title and listings, the level 1 heading the page itself: when they differ, one of them is usually stale. When both exist, the first non-empty level 1 heading must have the same plain text as the title, after trimming, with case.',
            'options' => [
                'key' => 'Front matter key that holds the title.',
                'frontMatterDecoder' => 'Decoder that reads the front matter instead of the built-in line scan. PHP only.',
            ],
            'example' => [
                'invalid' => "---\ntitle: Install guide\n---\n\n# Installation\n",
                'valid' => "---\ntitle: Installation\n---\n\n# Installation\n",
            ],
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
     *     example: array{invalid: string, valid: string, options?: array<string, mixed>},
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
            example: new LintRuleExample($definition['example']['invalid'], $definition['example']['valid'], $definition['example']['options'] ?? []),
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
