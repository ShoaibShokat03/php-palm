<?php

namespace Frontend\Palm;

/**
 * PWA Generator
 * 
 * Generates Progressive Web App files (manifest.json, service worker)
 */
class PwaGenerator
{
    protected static string $publicPath = '';
    protected static array $defaultManifest = [
        'name' => 'My App',
        'short_name' => 'App',
        'description' => 'Progressive Web App',
        'start_url' => '/',
        'display' => 'standalone',
        'background_color' => '#ffffff',
        'theme_color' => '#0d6efd',
        'orientation' => 'portrait',
        'icons' => [],
    ];

    /**
     * Initialize PWA generator
     */
    public static function init(string $baseDir): void
    {
        self::$publicPath = rtrim($baseDir, '/') . '/public';
    }

    /**
     * Generate manifest.json
     */
    public static function generateManifest(array $config = []): bool
    {
        $manifest = array_merge(self::$defaultManifest, $config);

        // Ensure icons array exists
        if (empty($manifest['icons'])) {
            $manifest['icons'] = self::generateDefaultIcons();
        }

        if (!is_dir(self::$publicPath)) {
            mkdir(self::$publicPath, 0755, true);
        }

        $manifestFile = self::$publicPath . '/manifest.json';
        $json = json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        return file_put_contents($manifestFile, $json) !== false;
    }

    /**
     * Generate service worker
     */
    public static function generateServiceWorker(array $config = []): bool
    {
        $cacheName = $config['cache_name'] ?? 'palm-cache-v1';
        $precacheFiles = $config['precache'] ?? ['/'];
        $offlinePage = $config['offline_page'] ?? '/offline.html';
        $version = $config['version'] ?? '1.0.0';
        $timestamp = date('Y-m-d H:i:s');

        $precacheJson = json_encode($precacheFiles, JSON_PRETTY_PRINT);

        $swContent = <<<JS
/**
 * PHP Palm Service Worker
 * Generated: {$timestamp}
 * Version: {$version}
 */

const CACHE_NAME = '{$cacheName}';
const OFFLINE_PAGE = '{$offlinePage}';

const PRECACHE_FILES = {$precacheJson};

// Install event - precache files
self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME)
            // Cache each file on its own: one missing file must not stop the install
            .then((cache) => Promise.allSettled(PRECACHE_FILES.map((url) => cache.add(url))))
            .then(() => self.skipWaiting())
    );
});

// Activate event - clean up old caches
self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((cacheNames) => {
            return Promise.all(
                cacheNames.map((cacheName) => {
                    if (cacheName !== CACHE_NAME) {
                        return caches.delete(cacheName);
                    }
                })
            );
        }).then(() => self.clients.claim())
    );
});

// Fetch event - Network-first with cache fallback
self.addEventListener('fetch', (event) => {
    if (event.request.method !== 'GET') return;
    if (!event.request.url.startsWith(self.location.origin)) return;

    event.respondWith(
        fetch(event.request)
            .then((response) => {
                // If successful, clone and cache
                if (response.status === 200) {
                    const responseToCache = response.clone();
                    caches.open(CACHE_NAME).then((cache) => {
                        cache.put(event.request, responseToCache);
                    });
                }
                return response;
            })
            .catch(() => {
                // Network failed, try cache
                return caches.match(event.request).then((cachedResponse) => {
                    if (cachedResponse) return cachedResponse;
                    
                    // Offline fallback for navigation
                    if (event.request.mode === 'navigate') {
                        return caches.match(OFFLINE_PAGE);
                    }
                });
            })
    );
});
JS;

        $swFile = self::$publicPath . '/sw.js';
        return file_put_contents($swFile, $swContent) !== false;
    }

    /**
     * Generate default icons configuration
     */
    protected static function generateDefaultIcons(): array
    {
        return [
            [
                'src' => '/favicon.ico',
                'sizes' => '32x32',
                'type' => 'image/x-icon',
            ],
            [
                'src' => '/icon-192.png',
                'sizes' => '192x192',
                'type' => 'image/png',
                'purpose' => 'any maskable',
            ],
            [
                'src' => '/icon-512.png',
                'sizes' => '512x512',
                'type' => 'image/png',
                'purpose' => 'any maskable',
            ],
        ];
    }

    /**
     * Generate PWA meta tags
     */
    public static function generateMetaTags(array $config = []): string
    {
        $name = htmlspecialchars($config['name'] ?? 'App');
        $shortName = htmlspecialchars($config['short_name'] ?? $name);
        $themeColor = htmlspecialchars($config['theme_color'] ?? '#000000');
        
        $html = "<!-- PWA Primary Tags -->\n";
        $html .= "    <meta name=\"mobile-web-app-capable\" content=\"yes\">\n";
        $html .= "    <meta name=\"apple-mobile-web-app-capable\" content=\"yes\">\n";
        $html .= "    <meta name=\"apple-mobile-web-app-status-bar-style\" content=\"default\">\n";
        $html .= "    <meta name=\"apple-mobile-web-app-title\" content=\"{$shortName}\">\n";
        $html .= "    <meta name=\"theme-color\" content=\"{$themeColor}\">\n";
        $html .= "    <link rel=\"manifest\" href=\"/manifest.json\">\n";
        
        // Use the first icon as apple-touch-icon if provided
        if (!empty($config['icons'])) {
            foreach ($config['icons'] as $icon) {
                if (isset($icon['sizes']) && $icon['sizes'] === '192x192') {
                    $html .= "    <link rel=\"apple-touch-icon\" href=\"{$icon['src']}\">\n";
                    break;
                }
            }
        }
        
        return $html;
    }

    /**
     * Register service worker script
     */
    public static function getServiceWorkerScript(): string
    {
        return <<<JS
<script id="palm-pwa-sw">
if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(err => console.log('SW registration failed:', err));
    });
}
</script>
JS;
    }
}

