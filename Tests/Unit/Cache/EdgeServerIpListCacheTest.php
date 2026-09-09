<?php

declare(strict_types=1);

namespace Mfd\BunnyCdn\Tests\Unit\Cache;

use Mfd\BunnyCdn\Cache\EdgeServerIpListCache;
use Mfd\BunnyCdn\Http\EdgeServerListClient;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class EdgeServerIpListCacheTest extends UnitTestCase
{
    private string $compiledFile;

    protected function setUp(): void
    {
        parent::setUp();
        $this->compiledFile = Environment::getVarPath() . '/cache/code/bunny_cdn/edge_server_ips.php';
        @unlink($this->compiledFile);
        $this->resetProcessCache();
    }

    protected function tearDown(): void
    {
        @unlink($this->compiledFile);
        $this->resetProcessCache();
        parent::tearDown();
    }

    private function resetProcessCache(): void
    {
        $property = new \ReflectionProperty(EdgeServerIpListCache::class, 'processCache');
        $property->setValue(null, null);
    }

    public function testGetFetchesAndCompilesOnFirstCall(): void
    {
        $client = $this->createMock(EdgeServerListClient::class);
        $client->expects($this->once())->method('fetchIpRanges')->willReturn(['1.2.3.0/24']);

        $subject = new EdgeServerIpListCache($client);

        self::assertSame(['1.2.3.0/24'], $subject->get());
        self::assertFileExists($this->compiledFile);
    }

    public function testGetReadsFromCompiledFileWithoutRefetchingWhenFresh(): void
    {
        $client = $this->createMock(EdgeServerListClient::class);
        $client->expects($this->once())->method('fetchIpRanges')->willReturn(['1.2.3.0/24']);

        (new EdgeServerIpListCache($client))->get();
        $this->resetProcessCache();

        $secondCallClient = $this->createMock(EdgeServerListClient::class);
        $secondCallClient->expects($this->never())->method('fetchIpRanges');

        self::assertSame(['1.2.3.0/24'], (new EdgeServerIpListCache($secondCallClient))->get());
    }

    public function testGetFallsBackToStaleCompiledDataWhenRefetchFails(): void
    {
        $client = $this->createMock(EdgeServerListClient::class);
        $client->method('fetchIpRanges')->willReturn(['1.2.3.0/24']);
        (new EdgeServerIpListCache($client))->get();
        $this->resetProcessCache();

        // Force the compiled data to look expired.
        $stale = include $this->compiledFile;
        $stale['fetchedAt'] = 0;
        file_put_contents($this->compiledFile, "<?php\n\nreturn " . var_export($stale, true) . ';');

        $failingClient = $this->createMock(EdgeServerListClient::class);
        $failingClient->method('fetchIpRanges')->willThrowException(new \RuntimeException('boom'));

        self::assertSame(['1.2.3.0/24'], (new EdgeServerIpListCache($failingClient))->get());
    }
}
