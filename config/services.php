<?php

declare(strict_types=1);

use Symfony\Component\Cache\Psr16Cache;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

return static function (ContainerConfigurator $container): void {
    $services = $container->services();

    $services->defaults()
        ->autowire()
        ->autoconfigure();

    $services->load('AlexandreBulete\\DddMcpBundle\\Tool\\', dirname(__DIR__) . '/src/Tool/')
        ->exclude([dirname(__DIR__) . '/src/Tool/ToolsInstructions.php']);
    $services->load('AlexandreBulete\\DddMcpBundle\\Mcp\\', dirname(__DIR__) . '/src/Mcp/');

    // The SDK keeps its sessions through PSR-16, in the database: shared by
    // every pod of the application.
    $services->set('ddd_mcp.sessions.psr16', Psr16Cache::class)
        ->args([service('ddd_mcp.sessions')]);
};
