<?php

declare(strict_types=1);

namespace AlexandreBulete\DddMcpBundle\Tool;

use AlexandreBulete\DddFoundation\Application\Command\CommandBusInterface;
use AlexandreBulete\DddFoundation\Application\Command\CommandInterface;
use AlexandreBulete\DddFoundation\Application\Query\QueryBusInterface;
use AlexandreBulete\DddFoundation\Application\Query\QueryInterface;
use AlexandreBulete\DddFoundation\Domain\Exception\EntityNotFoundException;
use AlexandreBulete\DddSymfonyBundle\Messenger\Authorization\PermissionDenied;
use Mcp\Exception\ToolCallException;
use Symfony\Component\Messenger\Exception\HandlerFailedException;

/**
 * The buses, as every tool reaches them: a refusal the client can act on (a
 * permission, a domain rule, a record not found, an invalid value) becomes a
 * tool error naming its cause, instead of the SDK's opaque "internal error".
 */
final readonly class UseCases
{
    public function __construct(
        private QueryBusInterface $queryBus,
        private CommandBusInterface $commandBus,
    ) {
    }

    /**
     * @template T
     *
     * @param QueryInterface<T> $query
     *
     * @return T
     */
    public function ask(QueryInterface $query): mixed
    {
        try {
            return $this->queryBus->ask($query);
        } catch (\Throwable $e) {
            throw self::explained($e);
        }
    }

    /**
     * @template T
     *
     * @param CommandInterface<T> $command
     *
     * @return T
     */
    public function dispatch(CommandInterface $command): mixed
    {
        try {
            return $this->commandBus->dispatch($command);
        } catch (\Throwable $e) {
            throw self::explained($e);
        }
    }

    /**
     * Any other call that reaches the use cases (a port the application
     * implements over the buses): its refusals read the same.
     *
     * @template T
     *
     * @param \Closure(): T $call
     *
     * @return T
     */
    public function attempt(\Closure $call): mixed
    {
        try {
            return $call();
        } catch (\Throwable $e) {
            throw self::explained($e);
        }
    }

    private static function explained(\Throwable $e): \Throwable
    {
        $cause = $e instanceof HandlerFailedException ? ($e->getWrappedExceptions()[0] ?? $e) : $e;
        if ($cause instanceof PermissionDenied) {
            return new ToolCallException(\sprintf('Refused: this agent\'s role lacks the permission "%s". Ask an administrator to grant it in the back office (Administration → Roles).', $cause->permission), 0, $e);
        }

        // The domain saying no (a rule, a missing record, an invalid value):
        // its message is what the client must read to correct its call.
        if ($cause instanceof \DomainException || $cause instanceof EntityNotFoundException || $cause instanceof \InvalidArgumentException) {
            return new ToolCallException(\sprintf('Refused: %s', $cause->getMessage()), 0, $e);
        }

        return $e;
    }
}
