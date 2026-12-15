<?php

declare(strict_types=1);

namespace AlexandreBulete\DddMcpBundle;

use AlexandreBulete\DddMcpBundle\DependencyInjection\InstructionsPass;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\Compiler\PassConfig;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

/**
 * One MCP server for the application: IAM agents reach it with their API
 * token, call the use cases through the buses (so with the permissions of
 * their role), and read refusals they can act on. Every installed bundle of
 * the family ships its own tools; the application adds its namespaces.
 *
 * The firewall stays in the application's security.yaml: Symfony wants every
 * firewall in one file (see the README).
 *
 * @phpstan-type McpConfig array{path: string, description: string, instructions: string, tools: list<string>}
 */
final class DddMcpBundle extends AbstractBundle
{
    /** Every bundle of the family keeps its tools under this prefix. */
    public const string FAMILY = 'AlexandreBulete\\';

    protected string $extensionAlias = 'ddd_mcp';

    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->rootNode()
            ->children()
                ->scalarNode('path')
                    ->defaultValue('/mcp')
                    ->info('Where the server answers. The application\'s firewall must cover it (see the README).')
                ->end()
                ->scalarNode('description')
                    ->defaultValue('')
                    ->info('What the server gives access to, shown by the client when connecting.')
                ->end()
                ->scalarNode('instructions')
                    ->defaultValue('')
                    ->info('The application\'s own instructions to the client (what the site is, its voice, its own tools). The bundles\' paragraphs follow.')
                ->end()
                ->arrayNode('tools')
                    ->info('Namespaces of the application\'s own tools, exposed next to the bundles\'.')
                    ->example(['App\\Assistant\\Infrastructure\\Mcp\\'])
                    ->scalarPrototype()->cannotBeEmpty()->end()
                ->end()
            ->end();
    }

    /**
     * @param array<mixed> $config
     */
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        /** @var McpConfig $config */
        $container->import($this->getPath() . '/config/services.php');
        $container->parameters()
            ->set(InstructionsPass::APPLICATION, $config['instructions'])
            ->set(InstructionsPass::REGISTRY, self::registry($config['tools']));
    }

    public function build(ContainerBuilder $container): void
    {
        parent::build($container);

        // After the attributes have tagged the tools.
        $container->addCompilerPass(new InstructionsPass(), PassConfig::TYPE_BEFORE_OPTIMIZATION, -10);
    }

    public function prependExtension(ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $config = self::rawConfig($builder);
        $path = '/' . trim($config['path'], '/');

        $server = [
            'description' => $config['description'],
            'registry' => self::registry($config['tools']),
        ];
        // An application that sets its own registry (symfony/mcp-bundle's
        // recipe writes '*') keeps it: Symfony refuses '*' next to a list.
        if (self::applicationSetsRegistry($builder)) {
            unset($server['registry']);
        }
        $builder->prependExtensionConfig('mcp', [
            'servers' => [
                'default' => $server + [
                    'http' => [
                        'path' => $path,
                        // The host check guards unauthenticated servers on
                        // localhost against DNS rebinding. Here every request
                        // carries an agent's token, which a rebound page
                        // cannot add: the token keeps strangers out.
                        'allowed_hosts' => false,
                    ],
                    // Shared by the application's pods, serialized by the lock.
                    'session' => [
                        'store' => 'cache',
                        'cache_pool' => 'ddd_mcp.sessions.psr16',
                        'lock' => ['enabled' => true, 'factory' => 'lock.factory'],
                    ],
                ],
            ],
        ]);
        $builder->prependExtensionConfig('framework', [
            'cache' => ['pools' => ['ddd_mcp.sessions' => ['adapter' => 'cache.adapter.doctrine_dbal']]],
        ]);
    }

    private static function applicationSetsRegistry(ContainerBuilder $builder): bool
    {
        foreach ($builder->getExtensionConfig('mcp') as $part) {
            if (\is_array($part) && \is_array($part['servers'] ?? null) && \is_array($part['servers']['default'] ?? null)
                && \array_key_exists('registry', $part['servers']['default'])) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param list<string> $tools
     *
     * @return list<string>
     */
    private static function registry(array $tools): array
    {
        return array_values(array_unique([self::FAMILY, ...$tools]));
    }

    /**
     * The configuration as written, before the tree processes it: prepending
     * comes first.
     *
     * @return McpConfig
     */
    private static function rawConfig(ContainerBuilder $builder): array
    {
        $config = ['path' => '/mcp', 'description' => '', 'instructions' => '', 'tools' => []];
        foreach ($builder->getExtensionConfig('ddd_mcp') as $part) {
            if (!\is_array($part)) {
                continue;
            }
            foreach (['path', 'description', 'instructions'] as $key) {
                if (\is_string($part[$key] ?? null)) {
                    $config[$key] = $part[$key];
                }
            }
            if (\is_array($part['tools'] ?? null)) {
                foreach ($part['tools'] as $tool) {
                    if (\is_string($tool)) {
                        $config['tools'][] = $tool;
                    }
                }
            }
        }

        return $config;
    }
}
