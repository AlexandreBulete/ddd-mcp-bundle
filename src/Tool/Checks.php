<?php

declare(strict_types=1);

namespace AlexandreBulete\DddMcpBundle\Tool;

use AlexandreBulete\DddFoundation\Application\Check\ContentCheck;
use AlexandreBulete\DddFoundation\Application\Check\ContentChecks;
use AlexandreBulete\DddFoundation\Application\Check\FindContentChecksQuery;
use AlexandreBulete\DddFoundation\Application\Locale\LocalesInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * The content checks of one item (FindContentChecksQuery), worded as the back office words
 * them, for any kind of content.
 */
final readonly class Checks
{
    public function __construct(
        private UseCases $useCases,
        private TranslatorInterface $translator,
        private LocalesInterface $locales,
    ) {
    }

    /**
     * @return array{status: string, passed: int, total: int, checks: list<array{id: string, status: string, message: string}>}
     */
    public function of(string $kind, string $id): array
    {
        /** @var array<string, ContentChecks> $found */
        $found = $this->useCases->ask(new FindContentChecksQuery($kind, [$id]));
        $checks = $found[$id] ?? new ContentChecks();

        return [
            'status' => $checks->status()->value,
            'passed' => $checks->passed(),
            'total' => $checks->total(),
            'checks' => array_map(fn (ContentCheck $check): array => [
                'id' => $check->id,
                'status' => $check->status->value,
                'message' => $this->translator->trans($check->message, $check->parameters, 'messages', $this->locales->default()->value()),
            ], $checks->checks),
        ];
    }
}
