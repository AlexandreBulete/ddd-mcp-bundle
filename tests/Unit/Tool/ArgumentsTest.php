<?php

declare(strict_types=1);

namespace AlexandreBulete\DddMcpBundle\Tests\Unit\Tool;

use AlexandreBulete\DddFoundation\Infrastructure\Locale\ConfiguredLocales;
use AlexandreBulete\DddMcpBundle\Tool\LiveText;
use AlexandreBulete\DddMcpBundle\Tool\Locales;
use AlexandreBulete\DddMcpBundle\Tool\PublicationDate;
use Mcp\Exception\ToolCallException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

final class ArgumentsTest extends TestCase
{
    #[Test]
    public function anUnknownLanguageIsRefusedWithTheEnabledOnes(): void
    {
        $locales = new Locales(new ConfiguredLocales(['fr', 'es'], 'fr'));

        self::assertSame('es', $locales->enabled('es')->value());

        $this->expectException(ToolCallException::class);
        $this->expectExceptionMessage('Unknown language "de". Enabled: fr, es.');
        $locales->enabled('de');
    }

    #[Test]
    public function aPublicationDateIsNowWhenLeftOutAndRefusedWhenUnreadable(): void
    {
        self::assertNull(PublicationDate::parse(null));
        self::assertNull(PublicationDate::parse(' '));
        self::assertSame('2027-01-15', PublicationDate::parse('2027-01-15T09:00:00+01:00')?->format('Y-m-d'));

        $this->expectException(ToolCallException::class);
        PublicationDate::parse('next tuesday-ish');
    }

    #[Test]
    public function aLiveTextNeedsThePermissionToPublish(): void
    {
        $denied = new LiveText(self::authorization(false));
        $denied->guard(false, 'page.publish_page', 'page');
        (new LiveText(self::authorization(true)))->guard(true, 'page.publish_page', 'page');

        $this->expectException(ToolCallException::class);
        $this->expectExceptionMessage('needs the permission "page.publish_page"');
        $denied->guard(true, 'page.publish_page', 'page');
    }

    private static function authorization(bool $granted): AuthorizationCheckerInterface
    {
        return new readonly class($granted) implements AuthorizationCheckerInterface {
            public function __construct(private bool $granted)
            {
            }

            public function isGranted(mixed $attribute, mixed $subject = null, ?\Symfony\Component\Security\Core\Authorization\AccessDecision $accessDecision = null): bool
            {
                return $this->granted;
            }
        };
    }
}
