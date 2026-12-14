<?php

declare(strict_types=1);

namespace AlexandreBulete\DddMcpBundle\Mcp;

use AlexandreBulete\DddFoundation\Application\Locale\LocalesInterface;
use AlexandreBulete\DddFoundation\Domain\ValueObject\LocaleVO;
use AlexandreBulete\DddMcpBundle\Tool\ToolsInstructions;
use Mcp\Capability\Attribute\McpTool;
use Mcp\Schema\ToolAnnotations;

/**
 * What holds for every content the bundles expose: the rules of drafts,
 * publication and translation, and the languages the application is
 * written in.
 */
final readonly class ContentTools implements ToolsInstructions
{
    public function __construct(
        private LocalesInterface $locales,
    ) {
    }

    public static function instructions(): string
    {
        return implode("\n", [
            'Texts are Markdown unless a tool says otherwise. What you write or create stays offline (draft). Publish (now or at a date) or unpublish only when the author asks you to, and only if your role may; otherwise the author publishes from the back office. A text online can only be changed with the publishing permission; say so rather than work around it.',
            'Before handing back a text, run its checks (the *_checks tools) and report what is still "review" or "missing".',
            'Each content exists per language: get_languages lists them, the default one first. To translate, create the version with the content\'s translate tool, then write it in that language; keep the original\'s meaning and Markdown structure, and give the translation its own address in its language ("slug"), not the original\'s.',
            'Write in the language of the content, in the author\'s voice; never invent facts.',
        ]);
    }

    /**
     * Lists the languages the site is written in: their codes, the default one first.
     *
     * @return array{default: string, enabled: list<string>}
     */
    #[McpTool(name: 'get_languages', annotations: new ToolAnnotations(readOnlyHint: true, openWorldHint: false))]
    public function languages(): array
    {
        $default = $this->locales->default()->value();
        $others = array_values(array_filter(
            array_map(static fn (LocaleVO $locale): string => $locale->value(), $this->locales->enabled()),
            static fn (string $code): bool => $code !== $default,
        ));

        return ['default' => $default, 'enabled' => [$default, ...$others]];
    }
}
