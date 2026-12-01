<?php

declare(strict_types=1);

namespace Mfd\BunnyCdn\Tests\Unit\EventListener;

use Mfd\BunnyCdn\Context\BunnyCdnAspect;
use Mfd\BunnyCdn\EventListener\VaryPageCacheByMobileDevice;
use PHPUnit\Framework\Attributes\DataProvider;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Frontend\Event\BeforePageCacheIdentifierIsHashedEvent;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class VaryPageCacheByMobileDeviceTest extends UnitTestCase
{
    /**
     * @return array<string, array{?bool, array<string, mixed>}>
     */
    public static function mobileDeviceProvider(): array
    {
        return [
            'mobile' => [true, ['page' => 1, 'bunnyCdnMobileDevice' => true]],
            'desktop' => [false, ['page' => 1, 'bunnyCdnMobileDevice' => false]],
            'header missing' => [null, ['page' => 1]],
        ];
    }

    /**
     * @param array<string, mixed> $expected
     */
    #[DataProvider('mobileDeviceProvider')]
    public function testAddsDeviceDimension(?bool $mobileDevice, array $expected): void
    {
        $context = new Context();
        $context->setAspect('bunnyCdn', new BunnyCdnAspect(true, true, null, null, null, null, $mobileDevice, null, null, null));
        $event = new BeforePageCacheIdentifierIsHashedEvent(new ServerRequest('https://example.com/'), ['page' => 1]);

        (new VaryPageCacheByMobileDevice($context))($event);

        self::assertSame($expected, $event->getPageCacheIdentifierParameters());
    }
}
