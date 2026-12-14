<?php

declare(strict_types=1);

namespace AlexandreBulete\DddMcpBundle\Tool;

use Mcp\Exception\ToolCallException;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

/**
 * A text online (or scheduled) is what visitors and search engines read:
 * changing it takes the permission to publish it, not only to write it. A
 * role that may write drafts cannot rewrite the live site through a tool.
 */
final readonly class LiveText
{
    public function __construct(
        private AuthorizationCheckerInterface $authorization,
    ) {
    }

    public function guard(bool $live, string $publishPermission, string $what): void
    {
        if ($live && !$this->authorization->isGranted($publishPermission)) {
            throw new ToolCallException(\sprintf('Refused: this %s is online (or scheduled), and changing a live text needs the permission "%s". Unpublish it in the back office first, or ask an administrator.', $what, $publishPermission));
        }
    }
}
