<?php

namespace App\Core\Cache;

/**
 * Redis Cache Store
 * 
 * Note: Requires PHP redis extension
 * Falls back to FileStore if not available
 */
class RedisStore implements CacheStoreInterface
{
    protected ?\Redis $redis = null;
    protected string $prefix;

    public function __construct()
    {
        $this->prefix = Cache::sitePrefix();
        if (class_exists('\Redis')) {
            $this->redis = new \Redis();
            
            $host = $_ENV['REDIS_HOST'] ?? '127.0.0.1';
            $port = (int)($_ENV['REDIS_PORT'] ?? 6379);
            $password = $_ENV['REDIS_PASSWORD'] ?? null;
            
            try {
                if (!$this->redis->connect($host, $port, 2.0)) {
                    $this->redis = null;
                } elseif ($password !== null && $password !== '' && !$this->redis->auth($password)) {
                    $this->redis = null;
                }
            } catch (\Throwable $e) {
                $this->redis = null;
            }
        }
    }

    /**
     * True when the Redis server answered: used to pick the cache store.
     */
    public function isAvailable(): bool
    {
        if ($this->redis === null) {
            return false;
        }
        try {
            return (bool)$this->redis->ping();
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function get(string $key, $default = null)
    {
        if ($this->redis === null) {
            return $default;
        }

        $fullKey = $this->prefix . $key;
        $value = $this->redis->get($fullKey);
        
        if ($value === false) {
            return $default;
        }

        return unserialize($value);
    }

    public function set(string $key, $value, int $ttl = 3600): bool
    {
        if ($this->redis === null) {
            return false;
        }

        $fullKey = $this->prefix . $key;
        $serialized = serialize($value);
        
        if ($ttl > 0) {
            return $this->redis->setex($fullKey, $ttl, $serialized);
        }
        
        return $this->redis->set($fullKey, $serialized);
    }

    public function has(string $key): bool
    {
        if ($this->redis === null) {
            return false;
        }

        $fullKey = $this->prefix . $key;
        return $this->redis->exists($fullKey) > 0;
    }

    public function delete(string $key): bool
    {
        if ($this->redis === null) {
            return false;
        }

        $fullKey = $this->prefix . $key;
        return $this->redis->del($fullKey) > 0;
    }

    public function clear(): bool
    {
        if ($this->redis === null) {
            return false;
        }

        $keys = $this->redis->keys($this->prefix . '*');
        if (empty($keys)) {
            return true;
        }

        return $this->redis->del($keys) > 0;
    }

    public function forgetTag(string $tag): bool
    {
        if ($this->redis === null) {
            return false;
        }

        $this->delete('tag:' . $tag);
        return true;
    }
}

