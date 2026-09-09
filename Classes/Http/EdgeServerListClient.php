<?php

declare(strict_types=1);

namespace Mfd\BunnyCdn\Http;

use TYPO3\CMS\Core\Http\RequestFactory;

/**
 * Fetches Bunny.net's published edge server IP ranges (v4 + v6).
 *
 * @see https://bunnycdn.com/api/system/edgeserverlist
 * @see https://bunnycdn.com/api/system/edgeserverlist/IPv6
 */
class EdgeServerListClient
{
    private const IPV4_URL = 'https://bunnycdn.com/api/system/edgeserverlist';

    private const IPV6_URL = 'https://bunnycdn.com/api/system/edgeserverlist/IPv6';

    public function __construct(private readonly RequestFactory $requestFactory) {}

    /**
     * @return string[]
     */
    public function fetchIpRanges(): array
    {
        return [...$this->fetchList(self::IPV4_URL), ...$this->fetchList(self::IPV6_URL)];
    }

    /**
     * @return string[]
     */
    private function fetchList(string $url): array
    {
        $response = $this->requestFactory->request($url, 'GET', ['timeout' => 5]);
        if ($response->getStatusCode() !== 200) {
            throw new \RuntimeException("Bunny CDN edge server list request to {$url} failed with status {$response->getStatusCode()}", 7455584326);
        }

        $ips = json_decode((string)$response->getBody(), true);
        if (!is_array($ips)) {
            throw new \RuntimeException("Bunny CDN edge server list response from {$url} was not a JSON array", 9143769948);
        }

        return array_values(array_filter($ips, static fn(mixed $ip): bool => is_string($ip) && $ip !== ''));
    }
}
