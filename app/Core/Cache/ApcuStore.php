<?php

namespace App\Core\Cache;

/**
 * APCu Cache Store
 * Fastest cache store using PHP's APCu extension
 */
class ApcuStore implements CacheStoreInterface
{
    protected string $prefix;

    public function __construct()
    {
        $this->prefix = Cache::sitePrefix();
    }

    public function get(string $key, $default = null)
    {
        $fullKey = $this->prefix . $key;
        $success = false;
        $value = apcu_fetch($fullKey, $success);
        return $success ? $value : $default;
    }

    public function set(string $key, $value, int $ttl = 3600): bool
    {
        $fullKey = $this->prefix . $key;
        return apcu_store($fullKey, $value, $ttl);
    }

    public function has(string $key): bool
    {
        $fullKey = $this->prefix . $key;
        return apcu_exists($fullKey);
    }

    public function delete(string $key): bool
    {
        $fullKey = $this->prefix . $key;
        return apcu_delete($fullKey);
    }

    public function clear(): bool
    {
        // Only this site's entries: other sites may share the same APCu memory
        return apcu_delete(new \APCUIterator('/^' . preg_quote($this->prefix, '/') . '/'));
    }

    public function forgetTag(string $tag): bool
    {
        $this->delete('tag:' . $tag);
        return true;
    }
}

