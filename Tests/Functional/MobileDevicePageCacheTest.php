<?php

declare(strict_types=1);

namespace Mfd\BunnyCdn\Tests\Functional;

use TYPO3\CMS\Core\Cache\Backend\Typo3DatabaseBackend;
use TYPO3\CMS\Core\Configuration\SiteWriter;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequest;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

final class MobileDevicePageCacheTest extends FunctionalTestCase
{
    protected array $testExtensionsToLoad = ['mfd/typo3-bunny-cdn'];

    /**
     * The testing framework nulls the page cache by default; this test is about it.
     */
    protected array $configurationToUseInTestInstance = [
        'SYS' => ['caching' => ['cacheConfigurations' => ['pages' => ['backend' => Typo3DatabaseBackend::class, 'options' => []]]]],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->importCSVDataSet(__DIR__ . '/Fixtures/pages.csv');
        $this->get(SiteWriter::class)->createNewBasicSite('test', 1, 'http://localhost/');
        $this->setUpFrontendRootPage(1, ['EXT:bunny_cdn/Tests/Functional/Fixtures/page.typoscript']);
    }

    private function fetch(?string $mobileDevice): \Psr\Http\Message\ResponseInterface
    {
        $request = new InternalRequest('http://localhost/');
        if ($mobileDevice !== null) {
            $request = $request->withHeader('CDN-MobileDevice', $mobileDevice);
        }

        return $this->executeFrontendSubRequest($request);
    }

    public function testPageCacheIsSplitByDeviceAndVaryHeaderSurvivesCacheHits(): void
    {
        foreach ([['true', 'MOBILE'], ['false', 'DESKTOP'], ['true', 'MOBILE'], ['false', 'DESKTOP']] as [$header, $expected]) {
            $response = $this->fetch($header);
            $body = (string)$response->getBody();
            self::assertStringContainsString($expected, $body);
            self::assertStringNotContainsString($expected === 'MOBILE' ? 'DESKTOP' : 'MOBILE', $body);
            self::assertSame('CDN-MobileDevice', $response->getHeaderLine('Vary'));
            self::assertStringNotContainsString('bunny_vary_mobile_device', $response->getHeaderLine('CDN-Tag'));
        }

        $entries = GeneralUtility::makeInstance(ConnectionPool::class)
            ->getConnectionForTable('cache_pages')
            ->count('*', 'cache_pages', []);
        self::assertSame(2, $entries);
    }
}
