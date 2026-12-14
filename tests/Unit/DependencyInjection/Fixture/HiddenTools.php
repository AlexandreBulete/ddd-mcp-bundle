<?php

declare(strict_types=1);

namespace AlexandreBulete\DddMcpBundle\Tests\Unit\DependencyInjection\Fixture;

use AlexandreBulete\DddMcpBundle\Tool\ToolsInstructions;

/**
 * Tools outside every namespace a test server exposes.
 */
final class HiddenTools implements ToolsInstructions
{
    public static function instructions(): string
    {
        return 'Never shown.';
    }
}
