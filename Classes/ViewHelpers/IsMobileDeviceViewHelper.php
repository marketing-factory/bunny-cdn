<?php

declare(strict_types=1);

namespace Mfd\BunnyCdn\ViewHelpers;

use Mfd\BunnyCdn\Middleware\CdnTagHeader;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Cache\CacheDataCollector;
use TYPO3\CMS\Core\Cache\CacheTag;
use TYPO3\CMS\Core\Context\Context;
use TYPO3Fluid\Fluid\Core\ViewHelper\AbstractViewHelper;

/**
 * Whether the client is using a mobile device.
 *
 * ```
 * <f:if condition="{bunny:isMobileDevice()}">...</f:if>
 * ```
 *
 * Calling it marks the response as device-dependent: {@see CdnTagHeader} then
 * sends `Vary: CDN-MobileDevice`, so Bunny caches mobile and desktop variants
 * separately. The mark travels as a cache tag, so it survives TYPO3 page cache hits.
 */
final class IsMobileDeviceViewHelper extends AbstractViewHelper
{
    public function __construct(private readonly Context $context) {}

    public function render(): bool
    {
        $this->markVaryOnMobileDevice();

        return (bool)$this->context->getPropertyFromAspect('bunnyCdn', 'mobileDevice', false);
    }

    private function markVaryOnMobileDevice(): void
    {
        if (!$this->renderingContext->hasAttribute(ServerRequestInterface::class)) {
            return;
        }

        $collector = $this->renderingContext->getAttribute(ServerRequestInterface::class)
            ->getAttribute('frontend.cache.collector');
        if ($collector instanceof CacheDataCollector) {
            $collector->addCacheTags(new CacheTag(CdnTagHeader::VARY_MOBILE_DEVICE_TAG));
        }
    }
}
