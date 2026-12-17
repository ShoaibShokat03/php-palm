<?php

namespace Frontend\Palm;

use App\Core\App;

/**
 * PWA Support
 * 
 * Automates PWA integration for PHP PALM framework:
 * - Auto-detects app name, short name, and theme color
 * - Auto-detects icons (favicon/logo) from settings
 * - Manages manifest.json and sw.js generation
 * - Injects meta tags and service worker scripts
 */
class PwaSupport
{
    protected static bool $initialized = false;
    protected static array $resolvedConfig = [];

    /**
     * Bootstrap PWA support
     */
    public static function bootstrap(): void
    {
        if (self::$initialized) {
            return;
        }

        // Check if PWA is enabled in config
        if (!App::config('pwa_enabled', true)) {
            return;
        }

        self::$initialized = true;

        // Ensure PwaGenerator is initialized
        require_once __DIR__ . '/PwaGenerator.php';
        PwaGenerator::init(defined('PALM_ROOT') ? PALM_ROOT : __DIR__ . '/../..');

        // Resolve configuration from framework state
        self::resolveConfig();

        // Regenerate PWA files if needed
        self::syncFiles();
    }

    /**
     * Resolve PWA configuration from application settings
     */
    protected static function resolveConfig(): void
    {
        // 1. Get Application Name
        $appName = App::config('name', 'PHP Palm App');
        
        // 2. Try to get branding from database settings if available
        $settings = [];
        try {
            if (class_exists('\App\Modules\ApplicationSettings\Model')) {
                $allSettings = \App\Modules\ApplicationSettings\Model::where()->all();
                foreach ($allSettings as $s) {
                    $settings[$s->key] = $s->value;
                }
            }
        } catch (\Throwable $e) {
            // Silently fail if DB or settings not ready
        }

        $fullName = $settings['store_name'] ?? $appName;
        $shortName = substr($fullName, 0, 12); // PWA short name limit
        
        // 3. Resolve Icons
        $icons = [];
        $favicon = $settings['store_favicon'] ?? '/favicon.ico';
        $logo = $settings['store_logo'] ?? '';
        
        $icons[] = [
            'src' => $favicon,
            'sizes' => '32x32',
            'type' => str_ends_with($favicon, '.ico') ? 'image/x-icon' : 'image/png'
        ];

        if ($logo) {
            $icons[] = [
                'src' => $logo,
                'sizes' => '192x192',
                'type' => 'image/png',
                'purpose' => 'any maskable'
            ];
            $icons[] = [
                'src' => $logo,
                'sizes' => '512x512',
                'type' => 'image/png',
                'purpose' => 'any maskable'
            ];
        } else {
            // Default Palm icons if no logo provided
            $icons[] = [
                'src' => '/icon-192.png',
                'sizes' => '192x192',
                'type' => 'image/png',
                'purpose' => 'any maskable'
            ];
            $icons[] = [
                'src' => '/icon-512.png',
                'sizes' => '512x512',
                'type' => 'image/png',
                'purpose' => 'any maskable'
            ];
        }

        self::$resolvedConfig = [
            'name' => $fullName,
            'short_name' => $shortName,
            'theme_color' => $settings['theme_color'] ?? '#000000',
            'background_color' => '#ffffff',
            'display' => 'standalone',
            'start_url' => '/',
            'icons' => $icons
        ];
    }

    /**
     * Ensure manifest.json and sw.js exist and are up to date
     */
    public static function syncFiles(): void
    {
        $publicPath = defined('PALM_ROOT') ? PALM_ROOT . '/public' : __DIR__ . '/../../public';
        $manifestPath = $publicPath . '/manifest.json';
        $swPath = $publicPath . '/sw.js';

        // Always update manifest to keep in sync with dynamic settings
        PwaGenerator::generateManifest(self::$resolvedConfig);

        // Generate SW if not exists
        if (!file_exists($swPath)) {
            PwaGenerator::generateServiceWorker();
        }
    }

    /**
     * Inject PWA tags into HTML
     */
    public static function inject(string $html): string
    {
        self::bootstrap();

        if (!self::$initialized) {
            return $html;
        }

        // 1. Inject Meta Tags in <head>
        $metaTags = PwaGenerator::generateMetaTags(self::$resolvedConfig);
        if (preg_match('/<head[^>]*>/i', $html)) {
            $html = preg_replace('/(<head[^>]*>)/i', '$1' . "\n    " . trim($metaTags), $html, 1);
        }

        // 2. Inject Service Worker Registration script before </body>
        $swScript = PwaGenerator::getServiceWorkerScript();
        if (stripos($html, '</body>') !== false) {
            $html = str_ireplace('</body>', "\n    " . trim($swScript) . "\n</body>", $html);
        }

        return $html;
    }
}
