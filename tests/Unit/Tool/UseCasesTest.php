<?php

declare(strict_types=1);

namespace AlexandreBulete\DddMcpBundle\Tests\Unit\Tool;

use AlexandreBulete\DddFoundation\Application\Command\CommandBusInterface;
use AlexandreBulete\DddFoundation\Application\Command\CommandInterface;
use AlexandreBulete\DddFoundation\Application\Query\QueryBusInterface;
use AlexandreBulete\DddFoundation\Application\Query\QueryInterface;
use AlexandreBulete\DddMcpBundle\Tool\UseCases;
use AlexandreBulete\DddSymfonyBundle\Messenger\Authorization\PermissionDenied;
use AlexandreBulete\DddSymfonyBundle\Messenger\Tracing\Actor;
use Mcp\Exception\ToolCallException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Exception\HandlerFailedException;

final class UseCasesTest extends TestCase
{
    #[Test]
    public function aMissingPermissionNamesThePermissionToGrant(): void
    {
        $useCases = self::failingWith(new PermissionDenied(Actor::agent('a1', 'Claude'), 'page.publish_page', 'PublishPage'));

        $this->expectException(ToolCallException::class);
        $this->expectExceptionMessage('lacks the permission "page.publish_page"');

        $useCases->dispatch(new class implements CommandInterface {});
    }

    #[Test]
    public function aDomainRefusalWrappedByMessengerIsReadable(): void
    {
        $refusal = new \DomainException('A published page cannot be renamed.');
        $useCases = self::failingWith(new HandlerFailedException(new Envelope(new \stdClass()), [$refusal]));

        $this->expectException(ToolCallException::class);
        $this->expectExceptionMessage('Refused: A published page cannot be renamed.');

        $useCases->ask(new class implements QueryInterface {});
    }

    #[Test]
    public function anUnexpectedFailureIsNotDisguised(): void
    {
        $useCases = self::failingWith(new \RuntimeException('database is gone'));

        $this->expectException(\RuntimeException::class);

        $useCases->ask(new class implements QueryInterface {});
    }

    private static function failingWith(\Throwable $failure): UseCases
    {
        return new UseCases(
            new readonly class($failure) implements QueryBusInterface {
                public function __construct(private \Throwable $failure)
                {
                }

                public function ask(QueryInterface $query): mixed
                {
                    throw $this->failure;
                }
            },
            new readonly class($failure) implements CommandBusInterface {
                public function __construct(private \Throwable $failure)
                {
                }

                public function dispatch(CommandInterface $command): mixed
                {
                    throw $this->failure;
                }
            },
        );
    }
}
