<?php

namespace App\Core\Cache;

/**
 * Unified Cache Interface
 * 
 * Supports multiple cache stores:
 * - File cache (default)
 * - APCu (when available)
 * - In-memory cache
 * 
 * Features:
 * - Tag-based cache invalidation
 * - Configurable TTL
 * - Auto cache DB queries
 */
class Cache
{
    /** Marks a stored value that carries tag versions */
    private const TAGGED = '__palm_tags';

    protected static Cache $instance;
    protected CacheStoreInterface $store;
    protected array $tags = [];

    /**
     * Get cache instance
     */
    public static function getInstance(): Cache
    {
        if (!isset(self::$instance)) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor - auto-selects best cache store
     * Priority: Redis > Memcached > APCu > File
     */
    public function __construct()
    {
        // Try Redis first (if configured and available)
        if (class_exists('\Redis') && !empty($_ENV['REDIS_HOST'] ?? '')) {
            $redisStore = new RedisStore();
            if ($redisStore->isAvailable()) {
                $this->store = $redisStore;
                return;
            }
        }
        
        // Try Memcached (if configured and available)
        if (class_exists('\Memcached') && !empty($_ENV['MEMCACHED_SERVERS'] ?? '')) {
            $memcachedStore = new MemcachedStore();
            if ($memcachedStore->isAvailable()) {
                $this->store = $memcachedStore;
                return;
            }
        }
        
        // Try APCu (fastest in-memory)
        if (function_exists('apcu_enabled') && apcu_enabled()) {
            $this->store = new ApcuStore();
            return;
        }
        
        // Fallback to file cache
        $cacheDir = __DIR__ . '/../../../storage/cache';
        if (!is_dir($cacheDir)) {
            mkdir($cacheDir, 0755, true);
        }
        $this->store = new FileStore($cacheDir);
    }

    /**
     * Get value from cache
     */
    public function get(string $key, $default = null)
    {
        $value = $this->store->get($key, $default);
        if (is_array($value) && isset($value[self::TAGGED])) {
            foreach ($value[self::TAGGED] as $tag => $version) {
                if ($this->store->get('tag:' . $tag) !== $version) {
                    return $default;
                }
            }
            return $value['value'];
        }
        return $value;
    }

    /**
     * Set value in cache
     */
    public function set(string $key, $value, int $ttl = 3600): bool
    {
        return $this->store->set($key, $this->wrap($value, $this->tagVersions($this->tags)), $ttl);
    }

    /**
     * Check if key exists
     */
    public function has(string $key): bool
    {
        $miss = new \stdClass();
        return $this->get($key, $miss) !== $miss;
    }

    /**
     * Delete key from cache
     */
    public function delete(string $key): bool
    {
        return $this->store->delete($key);
    }

    /**
     * Clear all cache
     */
    public function clear(): bool
    {
        return $this->store->clear();
    }

    /**
     * Remember - get or compute and cache
     */
    public function remember(string $key, callable $callback, int $ttl = 3600)
    {
        $miss = new \stdClass();
        $cached = $this->get($key, $miss);
        if ($cached !== $miss) {
            return $cached;
        }

        // Versions are read before the callback runs: if a tag is forgotten
        // while it runs, the value is stored as already out of date.
        $versions = $this->tagVersions($this->tags);
        $value = $callback();
        $this->store->set($key, $this->wrap($value, $versions), $ttl);
        return $value;
    }

    /**
     * Tag the entries that are stored through the returned instance.
     *
     * Usage: Cache::getInstance()->tag('products')->set('top', $rows);
     *        Cache::getInstance()->forgetTag('products'); // 'top' is gone
     *
     * Every tag has a version. An entry keeps the versions it was stored with
     * and stops being valid when one of them changes, so this works the same
     * way in every store.
     */
    public function tag(string $tag): self
    {
        $tagged = clone $this;
        $tagged->tags[] = $tag;
        return $tagged;
    }

    /**
     * Current version of each tag (a tag without one gets a new version).
     */
    private function tagVersions(array $tags): array
    {
        $versions = [];
        foreach (array_unique($tags) as $tag) {
            $version = $this->store->get('tag:' . $tag);
            if (!is_string($version)) {
                $version = bin2hex(random_bytes(8));
                $this->store->set('tag:' . $tag, $version, 0);
            }
            $versions[$tag] = $version;
        }
        return $versions;
    }

    private function wrap($value, array $versions)
    {
        return $versions ? [self::TAGGED => $versions, 'value' => $value] : $value;
    }

    /**
     * Invalidate cache by tag
     */
    public function forgetTag(string $tag): bool
    {
        return $this->store->forgetTag($tag);
    }

    /**
     * Key prefix for stores shared by several sites on one server.
     */
    public static function sitePrefix(): string
    {
        return 'php_palm_cache:' . substr(md5(dirname(__DIR__, 3)), 0, 8) . ':';
    }

    /**
     * Static helper methods
     */
    public static function getStatic(string $key, $default = null)
    {
        return self::getInstance()->get($key, $default);
    }

    public static function setStatic(string $key, $value, int $ttl = 3600): bool
    {
        return self::getInstance()->set($key, $value, $ttl);
    }

    public static function hasStatic(string $key): bool
    {
        return self::getInstance()->has($key);
    }

    public static function deleteStatic(string $key): bool
    {
        return self::getInstance()->delete($key);
    }

    public static function rememberStatic(string $key, callable $callback, int $ttl = 3600)
    {
        return self::getInstance()->remember($key, $callback, $ttl);
    }
}

