<?php

declare(strict_types=1);

namespace AlexandreBulete\DddMcpBundle\Tests\Unit\DependencyInjection;

use AlexandreBulete\DddMcpBundle\DependencyInjection\InstructionsPass;
use AlexandreBulete\DddMcpBundle\Mcp\ContentTools;
use AlexandreBulete\DddMcpBundle\Tests\Unit\DependencyInjection\Fixture\HiddenTools;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;

final class InstructionsPassTest extends TestCase
{
    #[Test]
    public function theApplicationSpeaksFirstThenEachExposedClassOfTools(): void
    {
        $container = self::container('A blog about trees.', ['AlexandreBulete\\DddMcpBundle\\Mcp\\']);

        (new InstructionsPass())->process($container);

        self::assertSame(
            "A blog about trees.\n" . ContentTools::instructions(),
            self::instructions($container),
        );
    }

    #[Test]
    public function toolsTheServerDoesNotExposeSayNothing(): void
    {
        $container = self::container('', ['App\\Mcp\\']);

        (new InstructionsPass())->process($container);

        self::assertNull(self::instructions($container));
    }

    /**
     * @param list<string> $registry
     */
    private static function container(string $application, array $registry): ContainerBuilder
    {
        $container = new ContainerBuilder();
        $container->setParameter(InstructionsPass::APPLICATION, $application);
        $container->setParameter(InstructionsPass::REGISTRY, $registry);
        $container->register(InstructionsPass::BUILDER, \stdClass::class)
            ->addMethodCall('setInstructions', [null]);
        $container->register(ContentTools::class, ContentTools::class)->addTag('mcp.tool');
        $container->register(HiddenTools::class, HiddenTools::class)->addTag('mcp.tool');

        return $container;
    }

    private static function instructions(ContainerBuilder $container): mixed
    {
        foreach ($container->getDefinition(InstructionsPass::BUILDER)->getMethodCalls() as $call) {
            if (\is_array($call) && 'setInstructions' === ($call[0] ?? null) && \is_array($call[1] ?? null)) {
                return $call[1][0] ?? null;
            }
        }

        return false;
    }
}
