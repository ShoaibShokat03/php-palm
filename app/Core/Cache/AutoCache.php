<?php

namespace App\Core\Cache;

use App\Core\Cache\Cache;

/**
 * Auto-Caching Helper
 * 
 * Automatically caches:
 * - DB queries
 * - Route compilation
 * - View rendering
 */
class AutoCache
{
    /** Tag on every cached query, forgotten when a write names no known table */
    private const ANY_TABLE = 'db:*';

    /**
     * Cache a database query result until one of its tables changes.
     *
     * Writes made through Db and the models are noticed. After a write made
     * directly on the PDO connection, call invalidateTable() yourself.
     *
     * @param string $scope Keeps equal queries on different databases apart
     */
    public static function cacheQuery(string $sql, array $tables, callable $callback, int $ttl = 3600, string $scope = '')
    {
        $cache = Cache::getInstance()->tag(self::ANY_TABLE);
        foreach ($tables as $table) {
            $cache = $cache->tag('db:' . strtolower($table));
        }
        return $cache->remember('db_query:' . md5($scope . '|' . $sql), $callback, $ttl);
    }

    /**
     * Invalidate every cached query
     */
    public static function invalidateAllTables(): void
    {
        Cache::getInstance()->forgetTag(self::ANY_TABLE);
    }

    /**
     * Cache route compilation
     */
    public static function cacheRoute(string $route, callable $callback, int $ttl = 86400)
    {
        $cacheKey = 'route:' . md5($route);
        return Cache::rememberStatic($cacheKey, $callback, $ttl);
    }

    /**
     * Cache view rendering
     */
    public static function cacheView(string $view, array $data, callable $callback, int $ttl = 3600)
    {
        $cacheKey = 'view:' . md5($view . serialize($data));
        return Cache::rememberStatic($cacheKey, $callback, $ttl);
    }

    /**
     * Invalidate cache for table
     */
    public static function invalidateTable(string $table): void
    {
        Cache::getInstance()->forgetTag('db:' . strtolower($table));
    }

    /**
     * Invalidate all route cache
     */
    public static function invalidateRoutes(): void
    {
        // Clear all route cache
        $cache = Cache::getInstance();
        // This would need to track route cache keys, simplified here
        Cache::deleteStatic('php_palm_routes');
    }

    /**
     * Invalidate view cache
     */
    public static function invalidateViews(): void
    {
        Cache::getInstance()->forgetTag('views');
    }
}

