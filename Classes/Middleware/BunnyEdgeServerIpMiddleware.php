<?php

declare(strict_types=1);

namespace Mfd\BunnyCdn\Middleware;

use Mfd\BunnyCdn\Cache\EdgeServerIpListCache;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;

/**
 * Appends Bunny's edge server IPs to SYS/reverseProxyIP so TYPO3 trusts their
 * X-Forwarded-* headers when resolving the real client IP. Runs in the
 * 'core' stack, before normalized-params-attribute — that's the middleware
 * that actually reads reverseProxyIP, so this has to land before it.
 */
class BunnyEdgeServerIpMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly EdgeServerIpListCache $cache,
        private readonly ExtensionConfiguration $extensionConfiguration,
    ) {}

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if (!$this->isEnabled()) {
            return $handler->handle($request);
        }

        $edgeServerIps = $this->cache->get();
        if ($edgeServerIps !== []) {
            $configured = trim((string)($GLOBALS['TYPO3_CONF_VARS']['SYS']['reverseProxyIP'] ?? ''));
            $configuredIps = $configured !== '' ? explode(',', $configured) : [];

            $GLOBALS['TYPO3_CONF_VARS']['SYS']['reverseProxyIP'] = implode(',', [...$configuredIps, ...$edgeServerIps]);
        }

        return $handler->handle($request);
    }

    private function isEnabled(): bool
    {
        try {
            return (bool)$this->extensionConfiguration->get('bunny_cdn', 'trustEdgeServerIps');
        } catch (\Exception) {
            return false;
        }
    }
}
