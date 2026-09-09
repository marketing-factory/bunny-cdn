<?php

declare(strict_types=1);

namespace Mfd\BunnyCdn\Cache;

use Mfd\BunnyCdn\Http\EdgeServerListClient;
use Psr\Log\LoggerAwareInterface;
use Psr\Log\LoggerAwareTrait;
use TYPO3\CMS\Core\Core\Environment;

/**
 * Compiled-PHP-array cache for Bunny's edge server IP list, so it's served
 * from OPcache on every request instead of being re-fetched from Bunny's API.
 * Refetched at most once per TTL; a stale/missing/corrupt compiled file just
 * triggers one synchronous refetch rather than blocking the request forever —
 * a failed refetch falls back to whatever was last written (or an empty list).
 *
 * @see https://github.com/flowd/phirewall/blob/main/src/Support/CompiledDataCache.php
 */
class EdgeServerIpListCache implements LoggerAwareInterface
{
    use LoggerAwareTrait;

    private const TTL_SECONDS = 86400;

    private const COMPILED_FILE = 'code/bunny_cdn/edge_server_ips.php';

    /** @var string[]|null */
    private static ?array $processCache = null;

    public function __construct(private readonly EdgeServerListClient $client) {}

    /**
     * @return string[]
     */
    public function get(): array
    {
        if (self::$processCache !== null) {
            return self::$processCache;
        }

        $file = Environment::getVarPath() . '/cache/' . self::COMPILED_FILE;
        $compiled = $this->read($file);

        if ($compiled === null || time() - $compiled['fetchedAt'] > self::TTL_SECONDS) {
            $refetched = $this->fetch();
            if ($refetched !== null) {
                $compiled = ['fetchedAt' => time(), 'ips' => $refetched];
                $this->write($file, $compiled);
            }
        }

        return self::$processCache = $compiled['ips'] ?? [];
    }

    /**
     * @return string[]|null
     */
    private function fetch(): ?array
    {
        try {
            return $this->client->fetchIpRanges();
        } catch (\Exception $exception) {
            $this->logger?->error('Could not fetch Bunny CDN edge server list', ['exception' => $exception]);
            return null;
        }
    }

    /**
     * @return array{fetchedAt: int, ips: string[]}|null
     */
    private function read(string $file): ?array
    {
        $data = @include $file;
        if (!is_array($data) || !isset($data['fetchedAt'], $data['ips']) || !is_array($data['ips'])) {
            return null;
        }

        return $data;
    }

    /**
     * @param array{fetchedAt: int, ips: string[]} $data
     */
    private function write(string $file, array $data): void
    {
        $directory = dirname($file);
        if (!is_dir($directory) && !@mkdir($directory, 0775, true) && !is_dir($directory)) {
            return;
        }

        // ponytail: races between concurrent stale requests just refetch+overwrite twice, not worth locking for a once-a-day fetch
        $tmpFile = $file . '.' . bin2hex(random_bytes(8)) . '.tmp';
        if (@file_put_contents($tmpFile, "<?php\n\nreturn " . var_export($data, true) . ";\n") === false) {
            return;
        }

        @rename($tmpFile, $file);
        if (function_exists('opcache_invalidate')) {
            @opcache_invalidate($file, true);
        }
    }
}
