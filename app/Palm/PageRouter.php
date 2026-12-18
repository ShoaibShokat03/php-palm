<?php

namespace Frontend\Palm;

use App\Core\App;

/**
 * Fast page navigation without a single line in the layout.
 *
 * When 'page_router' => true is set in config/app.config.php, every full HTML
 * page gets one deferred <script> tag before </body> (added by
 * ProgressiveResourceLoader::injectOptimizations). The script is served by the
 * core from app/Palm/assets/router.js at /_palm/router.js with a versioned,
 * long-lived cache URL, so sites keep no copy of it.
 *
 * Optional keys in config/app.config.php:
 *   'page_router'            => true,             // off by default
 *   'page_router_exclude'    => ['/admin', '/checkout/*'], // paths that always load in full
 *   'page_router_revalidate' => true,             // refresh cached pages in the background
 *   'page_router_prefetch'   => true,             // prefetch on hover / press / focus
 */
final class PageRouter
{
    public const ASSET_PATH = '/_palm/router.js';

    public static function enabled(): bool
    {
        return filter_var(App::config('page_router', false), FILTER_VALIDATE_BOOLEAN);
    }

    public static function assetFile(): string
    {
        return __DIR__ . '/assets/router.js';
    }

    /**
     * Add the router script to a full HTML page (once).
     */
    public static function inject(string $html): string
    {
        if (!self::enabled()
            || stripos($html, 'data-palm-router') !== false
            || ($pos = strripos($html, '</body>')) === false
            || !is_file(self::assetFile())) {
            return $html;
        }

        $exclude = array_values(array_filter(array_map('strval', (array)App::config('page_router_exclude', []))));
        $attrs = [
            'src' => App::route(self::ASSET_PATH) . '?v=' . self::version(),
            'data-exclude' => implode(',', $exclude),
            'data-revalidate' => App::config('page_router_revalidate', true) ? '1' : '0',
            'data-prefetch' => App::config('page_router_prefetch', true) ? '1' : '0',
        ];
        $tag = '<script defer data-palm-router';
        foreach ($attrs as $name => $value) {
            $tag .= ' ' . $name . '="' . htmlspecialchars($value, ENT_QUOTES, 'UTF-8') . '"';
        }
        $tag .= '></script>';

        return substr($html, 0, $pos) . $tag . "\n" . substr($html, $pos);
    }

    /**
     * Serve the router script when it is requested. Returns false for any other path.
     */
    public static function serve(string $path): bool
    {
        $path = '/' . ltrim($path, '/');
        $base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
        if ($base !== '' && str_starts_with($path, $base . '/')) {
            $path = substr($path, strlen($base));
        }
        if ($path !== self::ASSET_PATH || !is_file(self::assetFile())) {
            return false;
        }

        $file = self::assetFile();
        $etag = '"' . self::version() . '"';
        header('Content-Type: application/javascript; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
        // The URL carries ?v=<version>, so a changed file always gets a new URL
        header('Cache-Control: ' . (isset($_GET['v']) ? 'public, max-age=31536000, immutable' : 'no-cache'));
        header('ETag: ' . $etag);
        if (trim($_SERVER['HTTP_IF_NONE_MATCH'] ?? '') === $etag) {
            http_response_code(304);
            return true;
        }

        $body = (string)file_get_contents($file);
        if (str_contains($_SERVER['HTTP_ACCEPT_ENCODING'] ?? '', 'gzip') && function_exists('gzencode')) {
            $gz = gzencode($body, 6);
            if ($gz !== false) {
                header('Content-Encoding: gzip');
                header('Vary: Accept-Encoding');
                $body = $gz;
            }
        }
        header('Content-Length: ' . strlen($body));
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'HEAD') {
            echo $body;
        }
        return true;
    }

    private static function version(): string
    {
        $file = self::assetFile();
        return substr(md5((string)@filemtime($file) . ':' . (string)@filesize($file)), 0, 10);
    }
}
