<?php

namespace App\Core\Cache;

/**
 * File-based Cache Store
 * Fallback cache store using filesystem
 */
class FileStore implements CacheStoreInterface
{
    protected string $cacheDir;

    public function __construct(string $cacheDir)
    {
        $this->cacheDir = rtrim($cacheDir, '/') . '/';
        if (!is_dir($this->cacheDir)) {
            mkdir($this->cacheDir, 0755, true);
        }
    }

    protected function getFilePath(string $key): string
    {
        $hash = md5($key);
        return $this->cacheDir . substr($hash, 0, 2) . '/' . $hash . '.cache';
    }

    /**
     * Read an entry. Null when missing, or unreadable because another request
     * is writing or deleting it right now.
     */
    private function read(string $key): ?array
    {
        $content = @file_get_contents($this->getFilePath($key));
        $data = $content ? @unserialize($content) : false;
        if (!is_array($data) || !array_key_exists('value', $data)) {
            return null;
        }
        if ($data['expires'] > 0 && $data['expires'] < time()) {
            $this->delete($key);
            return null;
        }
        return $data;
    }

    public function get(string $key, $default = null)
    {
        $data = $this->read($key);
        return $data === null ? $default : $data['value'];
    }

    public function set(string $key, $value, int $ttl = 3600): bool
    {
        $file = $this->getFilePath($key);
        $dir = dirname($file);
        
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $data = [
            'value' => $value,
            'expires' => $ttl > 0 ? time() + $ttl : 0,
            'created' => time()
        ];

        return file_put_contents($file, serialize($data), LOCK_EX) !== false;
    }

    public function has(string $key): bool
    {
        return $this->read($key) !== null;
    }

    public function delete(string $key): bool
    {
        $file = $this->getFilePath($key);
        
        if (file_exists($file)) {
            return @unlink($file) || !file_exists($file);
        }

        return true;
    }

    public function clear(): bool
    {
        $this->deleteDirectory($this->cacheDir);
        mkdir($this->cacheDir, 0755, true);
        return true;
    }

    public function forgetTag(string $tag): bool
    {
        return $this->delete('tag:' . $tag);
    }

    protected function deleteDirectory(string $dir): bool
    {
        if (!is_dir($dir)) {
            return false;
        }

        $files = array_diff(scandir($dir), ['.', '..']);
        
        foreach ($files as $file) {
            $path = $dir . '/' . $file;
            is_dir($path) ? $this->deleteDirectory($path) : unlink($path);
        }

        return rmdir($dir);
    }
}

