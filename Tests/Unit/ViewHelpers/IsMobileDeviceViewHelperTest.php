<?php

declare(strict_types=1);

namespace Mfd\BunnyCdn\Tests\Unit\ViewHelpers;

use Mfd\BunnyCdn\Context\BunnyCdnAspect;
use Mfd\BunnyCdn\ViewHelpers\IsMobileDeviceViewHelper;
use PHPUnit\Framework\Attributes\DataProvider;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class IsMobileDeviceViewHelperTest extends UnitTestCase
{
    /**
     * @return array<string, array{?bool, bool}>
     */
    public static function mobileDeviceProvider(): array
    {
        return [
            'mobile' => [true, true],
            'not mobile' => [false, false],
            'header missing' => [null, false],
        ];
    }

    #[DataProvider('mobileDeviceProvider')]
    public function testRenderReflectsAspect(?bool $mobileDevice, bool $expected): void
    {
        $context = new Context();
        $context->setAspect('bunnyCdn', new BunnyCdnAspect(true, true, null, null, null, null, $mobileDevice, null, null, null));

        self::assertSame($expected, (new IsMobileDeviceViewHelper($context))->render());
    }
}
