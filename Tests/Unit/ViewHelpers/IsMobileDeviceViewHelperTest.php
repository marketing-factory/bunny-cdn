<?php

declare(strict_types=1);

namespace Mfd\BunnyCdn\Tests\Unit\ViewHelpers;

use Mfd\BunnyCdn\Context\BunnyCdnAspect;
use Mfd\BunnyCdn\Middleware\CdnTagHeader;
use Mfd\BunnyCdn\ViewHelpers\IsMobileDeviceViewHelper;
use PHPUnit\Framework\Attributes\DataProvider;
use TYPO3\CMS\Core\Cache\CacheDataCollector;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;
use TYPO3Fluid\Fluid\Core\Rendering\RenderingContext;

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

        $viewHelper = new IsMobileDeviceViewHelper($context);
        $viewHelper->setRenderingContext($this->createMock(RenderingContext::class));

        self::assertSame($expected, $viewHelper->render());
    }

    public function testRenderMarksResponseAsVaryingOnMobileDevice(): void
    {
        $collector = new CacheDataCollector();
        $request = (new ServerRequest('https://example.com/'))->withAttribute('frontend.cache.collector', $collector);
        $renderingContext = $this->createMock(RenderingContext::class);
        $renderingContext->method('hasAttribute')->willReturn(true);
        $renderingContext->method('getAttribute')->willReturn($request);

        $context = new Context();
        $context->setAspect('bunnyCdn', new BunnyCdnAspect(true, true, null, null, null, null, true, null, null, null));
        $viewHelper = new IsMobileDeviceViewHelper($context);
        $viewHelper->setRenderingContext($renderingContext);
        $viewHelper->render();

        $names = array_map(static fn($tag) => $tag->name, $collector->getCacheTags());
        self::assertSame([CdnTagHeader::VARY_MOBILE_DEVICE_TAG], $names);
    }
}
