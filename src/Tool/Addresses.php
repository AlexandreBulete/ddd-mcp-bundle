<?php

declare(strict_types=1);

namespace AlexandreBulete\DddMcpBundle\Tool;

use AlexandreBulete\DddFoundation\Domain\ValueObject\StringVO;
use Mcp\Exception\ToolCallException;

/**
 * An address given by the client, in the kind of slug its content takes: an
 * invalid one is refused with the rule, before anything is written.
 */
final class Addresses
{
    /**
     * @template T of StringVO
     *
     * @param class-string<T> $type
     *
     * @return T
     */
    public static function slug(string $type, string $slug): StringVO
    {
        try {
            return $type::fromString($slug);
        } catch (\InvalidArgumentException $e) {
            throw new ToolCallException(\sprintf('Refused: %s', $e->getMessage()), 0, $e);
        }
    }
}
