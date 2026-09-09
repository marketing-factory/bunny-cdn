<?php

declare(strict_types=1);

namespace Mfd\BunnyCdn\Tests\Unit\Http;

use Mfd\BunnyCdn\Http\EdgeServerListClient;
use TYPO3\CMS\Core\Http\RequestFactory;
use TYPO3\CMS\Core\Http\Response;
use TYPO3\CMS\Core\Http\Stream;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class EdgeServerListClientTest extends UnitTestCase
{
    public function testFetchIpRangesMergesIpv4AndIpv6Lists(): void
    {
        $requestFactory = $this->createMock(RequestFactory::class);
        $requestFactory->method('request')->willReturnMap([
            [
                'https://bunnycdn.com/api/system/edgeserverlist',
                'GET',
                ['timeout' => 5],
                new Response(body: $this->jsonStream(['1.2.3.0/24', '5.6.7.0/24'])),
            ],
            [
                'https://bunnycdn.com/api/system/edgeserverlist/IPv6',
                'GET',
                ['timeout' => 5],
                new Response(body: $this->jsonStream(['2a01:1::/32'])),
            ],
        ]);

        $subject = new EdgeServerListClient($requestFactory);

        self::assertSame(
            ['1.2.3.0/24', '5.6.7.0/24', '2a01:1::/32'],
            $subject->fetchIpRanges(),
        );
    }

    public function testFetchIpRangesDropsNonStringEntries(): void
    {
        $requestFactory = $this->createMock(RequestFactory::class);
        $requestFactory->method('request')->willReturn(new Response(body: $this->jsonStream(['1.2.3.0/24', null, 42, ''])));

        $subject = new EdgeServerListClient($requestFactory);

        // Same mocked response for both the v4 and v6 request, so the entry legitimately appears twice.
        self::assertSame(['1.2.3.0/24', '1.2.3.0/24'], $subject->fetchIpRanges());
    }

    public function testFetchIpRangesThrowsOnNonSuccessStatus(): void
    {
        $requestFactory = $this->createMock(RequestFactory::class);
        $requestFactory->method('request')->willReturn(new Response(statusCode: 500));

        $this->expectException(\RuntimeException::class);

        (new EdgeServerListClient($requestFactory))->fetchIpRanges();
    }

    public function testFetchIpRangesThrowsOnNonArrayBody(): void
    {
        $requestFactory = $this->createMock(RequestFactory::class);
        $requestFactory->method('request')->willReturn(new Response(body: $this->jsonStream('not-an-array')));

        $this->expectException(\RuntimeException::class);

        (new EdgeServerListClient($requestFactory))->fetchIpRanges();
    }

    private function jsonStream(mixed $data): Stream
    {
        $stream = new Stream('php://temp', 'rw');
        $stream->write(json_encode($data, JSON_THROW_ON_ERROR));
        $stream->rewind();

        return $stream;
    }
}
