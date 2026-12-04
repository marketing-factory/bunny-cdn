<?php

declare(strict_types=1);

namespace Mfd\BunnyCdn\Tests\Unit\Cache\Backend\Fixtures;

use TYPO3\CMS\Core\Cache\Backend\TransientMemoryBackend;

/**
 * Mimics backends like RedisBackend: until initializeObject() was called (by CacheManager),
 * the backend is "not connected" and silently ignores reads and writes.
 */
final class InitializationRequiredBackend extends TransientMemoryBackend
{
    private bool $initialized = false;

    public function initializeObject(): void
    {
        $this->initialized = true;
    }

    public function set(string $entryIdentifier, mixed $data, array $tags = [], $lifetime = null): void
    {
        if ($this->initialized) {
            parent::set($entryIdentifier, $data, $tags, $lifetime);
        }
    }

    public function get(string $entryIdentifier): mixed
    {
        return $this->initialized ? parent::get($entryIdentifier) : false;
    }
}
