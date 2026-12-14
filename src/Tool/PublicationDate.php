<?php

declare(strict_types=1);

namespace AlexandreBulete\DddMcpBundle\Tool;

use Mcp\Exception\ToolCallException;

/**
 * The date a tool is asked to publish at: now when left out, otherwise an
 * ISO 8601 date-time (a future one schedules the publication).
 */
final class PublicationDate
{
    public static function parse(?string $at): ?\DateTimeImmutable
    {
        if (null === $at || '' === trim($at)) {
            return null;
        }

        try {
            return new \DateTimeImmutable($at);
        } catch (\Exception) {
            throw new ToolCallException(\sprintf('"%s" is not a date: give an ISO 8601 date-time, e.g. "2027-01-15T09:00:00+01:00".', $at));
        }
    }
}
