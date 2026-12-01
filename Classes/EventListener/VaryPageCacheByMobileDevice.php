<?php

declare(strict_types=1);

namespace Mfd\BunnyCdn\EventListener;

use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Frontend\Event\BeforePageCacheIdentifierIsHashedEvent;

/**
 * Splits the TYPO3 page cache into mobile and desktop variants, so content
 * rendered via `{bunny:isMobileDevice()}` is never served to the wrong device.
 * Requests without a `CDN-MobileDevice` header share a single cache entry.
 */
final readonly class VaryPageCacheByMobileDevice
{
    public function __construct(private Context $context) {}

    #[AsEventListener(identifier: 'mfd/bunny-cdn/vary-page-cache-by-mobile-device')]
    public function __invoke(BeforePageCacheIdentifierIsHashedEvent $event): void
    {
        $mobileDevice = $this->context->getPropertyFromAspect('bunnyCdn', 'mobileDevice', null);
        if ($mobileDevice === null) {
            return;
        }

        $event->setPageCacheIdentifierParameters([
            ...$event->getPageCacheIdentifierParameters(),
            'bunnyCdnMobileDevice' => $mobileDevice,
        ]);
    }
}
