<?php

declare(strict_types=1);

namespace AlexandreBulete\DddMcpBundle\Tool;

use AlexandreBulete\DddFoundation\Application\Locale\LocalesInterface;
use AlexandreBulete\DddFoundation\Domain\ValueObject\LocaleVO;
use Mcp\Exception\ToolCallException;

/**
 * A language asked by the client: one the site is written in, or a refusal
 * that lists them.
 */
final readonly class Locales
{
    public function __construct(
        private LocalesInterface $locales,
    ) {
    }

    public function enabled(string $code): LocaleVO
    {
        try {
            $locale = LocaleVO::fromString($code);
        } catch (\InvalidArgumentException) {
            $locale = null;
        }
        if (null === $locale || !$this->locales->isEnabled($locale)) {
            throw new ToolCallException(\sprintf('Unknown language "%s". Enabled: %s.', $code, implode(', ', array_map(static fn (LocaleVO $enabled): string => $enabled->value(), $this->locales->enabled()))));
        }

        return $locale;
    }
}
