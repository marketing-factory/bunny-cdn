<?php

declare(strict_types=1);

namespace Mfd\BunnyCdn\Tests\Unit\Middleware;

use Mfd\BunnyCdn\Cache\EdgeServerIpListCache;
use Mfd\BunnyCdn\Middleware\BunnyEdgeServerIpMiddleware;
use Psr\Http\Server\RequestHandlerInterface;
use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;
use TYPO3\CMS\Core\Http\Response;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class BunnyEdgeServerIpMiddlewareTest extends UnitTestCase
{
    private ?string $originalReverseProxyIp;

    protected function setUp(): void
    {
        parent::setUp();
        $this->originalReverseProxyIp = $GLOBALS['TYPO3_CONF_VARS']['SYS']['reverseProxyIP'] ?? null;
    }

    protected function tearDown(): void
    {
        $GLOBALS['TYPO3_CONF_VARS']['SYS']['reverseProxyIP'] = $this->originalReverseProxyIp;
        parent::tearDown();
    }

    private function createHandler(): RequestHandlerInterface
    {
        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->method('handle')->willReturn(new Response());

        return $handler;
    }

    private function createExtensionConfiguration(bool $trustEdgeServerIps): ExtensionConfiguration
    {
        $extensionConfiguration = $this->createMock(ExtensionConfiguration::class);
        $extensionConfiguration->method('get')->willReturnMap([
            ['bunny_cdn', 'trustEdgeServerIps', $trustEdgeServerIps],
        ]);

        return $extensionConfiguration;
    }

    public function testAppendsEdgeServerIpsToExistingReverseProxyIp(): void
    {
        $GLOBALS['TYPO3_CONF_VARS']['SYS']['reverseProxyIP'] = '10.0.0.0/8';

        $cache = $this->createMock(EdgeServerIpListCache::class);
        $cache->method('get')->willReturn(['1.2.3.0/24', '2a01:1::/32']);

        (new BunnyEdgeServerIpMiddleware($cache, $this->createExtensionConfiguration(true)))
            ->process(new ServerRequest('https://example.com/'), $this->createHandler());

        self::assertSame(
            '10.0.0.0/8,1.2.3.0/24,2a01:1::/32',
            $GLOBALS['TYPO3_CONF_VARS']['SYS']['reverseProxyIP'],
        );
    }

    public function testLeavesReverseProxyIpUntouchedWhenCacheIsEmpty(): void
    {
        $GLOBALS['TYPO3_CONF_VARS']['SYS']['reverseProxyIP'] = '10.0.0.0/8';

        $cache = $this->createMock(EdgeServerIpListCache::class);
        $cache->method('get')->willReturn([]);

        (new BunnyEdgeServerIpMiddleware($cache, $this->createExtensionConfiguration(true)))
            ->process(new ServerRequest('https://example.com/'), $this->createHandler());

        self::assertSame('10.0.0.0/8', $GLOBALS['TYPO3_CONF_VARS']['SYS']['reverseProxyIP']);
    }

    public function testDoesNothingWhenDisabled(): void
    {
        $GLOBALS['TYPO3_CONF_VARS']['SYS']['reverseProxyIP'] = '10.0.0.0/8';

        $cache = $this->createMock(EdgeServerIpListCache::class);
        $cache->expects($this->never())->method('get');

        (new BunnyEdgeServerIpMiddleware($cache, $this->createExtensionConfiguration(false)))
            ->process(new ServerRequest('https://example.com/'), $this->createHandler());

        self::assertSame('10.0.0.0/8', $GLOBALS['TYPO3_CONF_VARS']['SYS']['reverseProxyIP']);
    }
}
