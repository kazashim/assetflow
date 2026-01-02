<?php

namespace App\Libraries\AssetFlow\Drivers;

use CodeIgniter\Cache\CacheFactory;
use CodeIgniter\Cache\Handlers\FileHandler;
use CodeIgniter\Config\BaseConfig;

/**
 * Cacher Driver
 *
 * Handles caching of compiled assets, HTML output, and configuration
 * to improve performance and reduce processing overhead.
 */
class Cacher
{
    /**
     * Cache configuration
     */
    private array $config = [
        'enabled' => true,
        'driver' => 'file', // file, redis, memcached, dummy
        'prefix' => 'assetflow_',
        'ttl' => 86400, // 24 hours in seconds
        'path' => WRITEPATH . 'cache/assetflow/',
    ];

    /**
     * Cache instance
     */
    private $cache = null;

    /**
     * Cache statistics
     */
    private array $stats = [
        'hits' => 0,
        'misses' => 0,
        'sets' => 0,
    ];

    /**
     * Constructor
     *
     * @param array $config Cache configuration
     */
    public function __construct(array $config = [])
    {
        $this->config = array_merge($this->config, $config);

        if ($this->config['enabled']) {
            $this->initializeCache();
        }
    }

    /**
     * Initialize the cache handler
     *
     * @return void
     */
    private function initializeCache(): void
    {
        $config = new BaseConfig();
        $config->cacheHandler = $this->config['driver'];
        $config->cachePrefix = $this->config['prefix'];

        try {
            $this->cache = CacheFactory::getHandler($config);
        } catch (\Exception $e) {
            // Fall back to file handler if configured driver fails
            $this->cache = new FileHandler($config);
        }
    }

    /**
     * Get cached value
     *
     * @param string $key Cache key
     * @return mixed|null Cached value or null if not found
     */
    public function get(string $key)
    {
        if (!$this->config['enabled']) {
            return null;
        }

        $fullKey = $this->buildKey($key);
        $value = $this->cache->get($fullKey);

        if ($value !== null) {
            $this->stats['hits']++;
            return $value;
        }

        $this->stats['misses']++;
        return null;
    }

    /**
     * Set cached value
     *
     * @param string $key Cache key
     * @param mixed $value Value to cache
     * @param int|null $ttl Time to live in seconds (uses default if null)
     * @return bool Success status
     */
    public function set(string $key, $value, ?int $ttl = null): bool
    {
        if (!$this->config['enabled']) {
            return false;
        }

        $fullKey = $this->buildKey($key);
        $ttl = $ttl ?? $this->config['ttl'];

        $result = $this->cache->save($fullKey, $value, $ttl);

        if ($result) {
            $this->stats['sets']++;
        }

        return $result;
    }

    /**
     * Delete cached value
     *
     * @param string $key Cache key
     * @return bool Success status
     */
    public function delete(string $key): bool
    {
        if (!$this->cache) {
            return false;
        }

        return $this->cache->delete($this->buildKey($key));
    }

    /**
     * Check if cache key exists
     *
     * @param string $key Cache key
     * @return bool
     */
    public function exists(string $key): bool
    {
        if (!$this->config['enabled']) {
            return false;
        }

        return $this->cache->get($this->buildKey($key)) !== null;
    }

    /**
     * Get or compute value (cache-aside pattern)
     *
     * @param string $key Cache key
     * @param callable $callback Function to compute value if not cached
     * @param int|null $ttl Time to live
     * @return mixed
     */
    public function getOrCompute(string $key, callable $callback, ?int $ttl = null)
    {
        $value = $this->get($key);

        if ($value !== null) {
            return $value;
        }

        $value = $callback();
        $this->set($key, $value, $ttl);

        return $value;
    }

    /**
     * Generate cache key from components
     *
     * @param string ...$parts Key parts
     * @return string Full cache key
     */
    public function buildKey(string ...$parts): string
    {
        return $this->config['prefix'] . md5(implode('_', $parts));
    }

    /**
     * Generate HTML cache key
     *
     * @param string $adapter Adapter name
     * @param string $version Version
     * @param array $theme Theme configuration
     * @param string $type 'head' or 'scripts'
     * @return string
     */
    public function buildHtmlKey(string $adapter, string $version, array $theme, string $type): string
    {
        $themeHash = !empty($theme) ? md5(json_encode($theme)) : 'default';
        return $this->buildKey($adapter, $version, $themeHash, $type);
    }

    /**
     * Invalidate all asset-related caches
     *
     * @return bool
     */
    public function invalidateAll(): bool
    {
        if (!$this->cache) {
            return false;
        }

        // Get all cache keys with our prefix
        $keys = $this->cache->getCacheInfo() ?? [];

        foreach ($keys as $key) {
            if (strpos($key, $this->config['prefix']) === 0) {
                $this->cache->delete($key);
            }
        }

        return true;
    }

    /**
     * Clean expired cache entries
     *
     * @return bool
     */
    public function clean(): bool
    {
        if ($this->cache && method_exists($this->cache, 'clean')) {
            return $this->cache->clean();
        }

        return false;
    }

    /**
     * Get cache statistics
     *
     * @return array
     */
    public function getStats(): array
    {
        return array_merge($this->stats, [
            'hit_rate' => $this->stats['hits'] + $this->stats['misses'] > 0
                ? round(($this->stats['hits'] / ($this->stats['hits'] + $this->stats['misses'])) * 100, 2) . '%'
                : '0%',
        ]);
    }

    /**
     * Update configuration
     *
     * @param array $config New configuration
     * @return self
     */
    public function setConfig(array $config): self
    {
        $this->config = array_merge($this->config, $config);
        return $this;
    }

    /**
     * Get current configuration
     *
     * @return array
     */
    public function getConfig(): array
    {
        return $this->config;
    }

    /**
     * Check if caching is enabled
     *
     * @return bool
     */
    public function isEnabled(): bool
    {
        return $this->config['enabled'];
    }

    /**
     * Disable caching
     *
     * @return self
     */
    public function disable(): self
    {
        $this->config['enabled'] = false;
        return $this;
    }

    /**
     * Enable caching
     *
     * @return self
     */
    public function enable(): self
    {
        $this->config['enabled'] = true;
        $this->initializeCache();
        return $this;
    }
}
