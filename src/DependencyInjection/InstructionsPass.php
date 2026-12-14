<?php

declare(strict_types=1);

namespace AlexandreBulete\DddMcpBundle\DependencyInjection;

use AlexandreBulete\DddMcpBundle\Tool\ToolsInstructions;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * The server's instructions: the application's own paragraph, then one per
 * class of tools that documents itself (ToolsInstructions). Only the tools
 * the server exposes speak: their namespace matches its registry.
 */
final class InstructionsPass implements CompilerPassInterface
{
    public const string BUILDER = 'mcp.server.default.builder';
    public const string APPLICATION = 'ddd_mcp.instructions';
    public const string REGISTRY = 'ddd_mcp.registry';

    public function process(ContainerBuilder $container): void
    {
        if (!$container->hasDefinition(self::BUILDER) || !$container->hasParameter(self::APPLICATION) || !$container->hasParameter(self::REGISTRY)) {
            return;
        }
        $application = $container->getParameter(self::APPLICATION);
        /** @var list<string> $registry */
        $registry = $container->getParameter(self::REGISTRY);

        $paragraphs = [];
        foreach (array_keys($container->findTaggedServiceIds('mcp.tool')) as $id) {
            $class = $container->getParameterBag()->resolveValue($container->getDefinition($id)->getClass() ?? $id);
            if (!\is_string($class) || !is_subclass_of($class, ToolsInstructions::class) || !self::exposed($class, $registry)) {
                continue;
            }
            $paragraphs[$class] = trim($class::instructions());
        }
        // Stable whatever the order bundles are registered in.
        ksort($paragraphs);

        $text = implode("\n", array_filter([trim(\is_string($application) ? $application : ''), ...array_values($paragraphs)], static fn (string $p): bool => '' !== $p));

        $builder = $container->getDefinition(self::BUILDER);
        $calls = [];
        foreach ($builder->getMethodCalls() as $call) {
            if (\is_array($call) && 'setInstructions' !== ($call[0] ?? null)) {
                $calls[] = $call;
            }
        }
        $calls[] = ['setInstructions', ['' === $text ? null : $text]];
        $builder->setMethodCalls($calls);
    }

    /**
     * @param list<string> $registry
     */
    private static function exposed(string $class, array $registry): bool
    {
        foreach ($registry as $prefix) {
            if (str_starts_with($class, ltrim($prefix, '\\'))) {
                return true;
            }
        }

        return false;
    }
}
