<?php

namespace App\Core\Security;

use App\Core\App;

/**
 * Request protection that ships with the core, so every site gets it by
 * upgrading app/ (no index.php or layout changes needed).
 *
 *  - frontend(): called by Frontend\Palm\Route::dispatch(). Every POST/PUT/
 *    PATCH/DELETE must come from this site and carry the session's CSRF token.
 *  - api(): called by App\Core\Router::executeRoute(). /api/* is admin-only
 *    except for the routes a site lists as public.
 *  - injectHead(): adds the token and the script that attaches it to the
 *    site's forms, fetch() and XMLHttpRequest calls to every HTML page.
 *
 * Optional keys in config/app.config.php:
 *   'csrf_protection'   => true,        // false switches the form check off
 *   'csrf_except'       => ['/webhook/*'], // paths other servers post to
 *   'csrf_failure'      => 'page',      // 'redirect' = back to the form with an 'error' flash
 *   'api_protection'    => true,        // false makes the whole API public
 *   'api_public_routes' => ['GET' => ['/api/cart'], 'PUT' => ['/api/cart/{id}']],
 */
class RequestGuard
{
    private const SAFE_METHODS = ['GET', 'HEAD', 'OPTIONS'];
    private const EXPIRED = 'Your session expired or the form was out of date. Please try again.';

    /** API routes that are public on every site */
    private const API_PUBLIC = ['GET' => ['/api', '/api/health']];

    /** @var array{0:string,1:?array}|null Verdict for the current HTTP request */
    private static ?array $apiVerdict = null;

    /**
     * Stop a frontend write that is cross-site or has no valid CSRF token.
     */
    public static function frontend(string $method, string $path): void
    {
        if (in_array(strtoupper($method), self::SAFE_METHODS, true)
            || App::config('csrf_protection', true) === false
            || self::matches($path, (array)App::config('csrf_except', []))) {
            return;
        }

        Session::start();
        $crossSite = self::isCrossSite();
        if (!$crossSite && CSRF::validate()) {
            return;
        }

        $wantsJson = $crossSite
            || !empty($_SERVER['HTTP_X_REQUESTED_WITH'])
            || !empty($_SERVER['HTTP_X_CSRF_TOKEN'])
            || stripos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false
            || stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false;

        if ($wantsJson) {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'status' => 'error', 'message' => self::EXPIRED]);
            self::stop();
        }

        if (App::config('csrf_failure', 'page') === 'redirect') {
            App::session()->setFlash('error', self::EXPIRED);
            http_response_code(303);
            header('Location: ' . self::backPath());
            self::stop();
        }

        // Going back in the browser keeps what the visitor typed.
        http_response_code(403);
        header('Content-Type: text/html; charset=utf-8');
        $back = htmlspecialchars(self::backPath(), ENT_QUOTES, 'UTF-8');
        echo '<!doctype html><html lang="en"><head><meta charset="utf-8">'
            . '<meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex">'
            . '<title>Please try again</title></head>'
            . '<body style="font-family:system-ui,sans-serif;max-width:32rem;margin:15vh auto;padding:0 1rem;text-align:center">'
            . '<h1 style="font-size:1.5rem">Please try again</h1><p>' . self::EXPIRED . '</p>'
            . '<p><a href="' . $back . '">Return to the form</a></p></body></html>';
        self::stop();
    }

    /**
     * Check an /api/* request. Returns null when allowed, or the error response.
     *
     * The verdict depends on the URL the visitor requested, not on the route
     * being executed: pages and modules also run API routes internally
     * (Module::get()), and those calls must keep working.
     */
    public static function api(): ?array
    {
        if (PHP_SAPI === 'cli' || App::config('api_protection', true) === false) {
            return null;
        }
        $path = self::requestPath();
        if (!preg_match('#(^|/)api(/|$)#i', $path)) {
            return null;
        }

        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $key = $method . ' ' . $path;
        if (self::$apiVerdict === null || self::$apiVerdict[0] !== $key || defined('PALM_WORKER')) {
            self::$apiVerdict = [$key, self::judgeApi($method, $path)];
        }
        if (self::$apiVerdict[1] === null) {
            return null;
        }
        http_response_code(self::$apiVerdict[1]['code']);
        return ['status' => 'error', 'message' => self::$apiVerdict[1]['message']];
    }

    private static function judgeApi(string $method, string $path): ?array
    {
        if (!in_array($method, self::SAFE_METHODS, true) && self::isCrossSite()) {
            return ['code' => 403, 'message' => 'Cross-site request blocked'];
        }
        $lookup = $method === 'HEAD' ? 'GET' : $method;
        $site = (array)App::config('api_public_routes', []);
        $public = array_merge(self::API_PUBLIC[$lookup] ?? [], (array)($site[$lookup] ?? []));
        if (self::matches($path, $public)) {
            return null;
        }
        try {
            if (App::isAdmin()) {
                return null;
            }
        } catch (\Throwable $e) {
            // No users table, no database...: nobody can be an admin.
        }
        return ['code' => 404, 'message' => 'Not found'];
    }

    /**
     * Start the session and create the token while headers can still be sent.
     */
    public static function prepareToken(): void
    {
        if (App::config('csrf_protection', true) !== false && !headers_sent()) {
            Session::start();
            CSRF::token();
        }
    }

    /**
     * Add the token and script to a page whose layout does not already have them.
     */
    public static function injectHead(string $html): string
    {
        if (App::config('csrf_protection', true) === false
            || session_status() !== PHP_SESSION_ACTIVE
            || empty($_SESSION[CSRF::tokenName()])
            || stripos($html, 'name="csrf-token"') !== false) {
            return $html;
        }
        $snippet = self::headSnippet();
        return preg_replace_callback('/<head(\s[^>]*)?>/i', fn($m) => $m[0] . "\n" . $snippet, $html, 1) ?? $html;
    }

    /**
     * The <meta> tag and script that make the site's own requests carry the token.
     */
    public static function headSnippet(): string
    {
        $token = CSRF::token();
        $meta = '<meta name="csrf-token" content="' . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
        return $meta . "\n<script>\n" . str_replace('__TOKEN__', json_encode($token), self::SCRIPT) . "\n</script>\n";
    }

    private static function isCrossSite(): bool
    {
        $fetchSite = strtolower($_SERVER['HTTP_SEC_FETCH_SITE'] ?? '');
        if ($fetchSite !== '' && !in_array($fetchSite, ['same-origin', 'none'], true)) {
            return true;
        }
        $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
        $host = ($origin !== '' && $origin !== 'null') ? self::hostOf($origin) : '';
        return $host !== '' && $host !== strtolower($_SERVER['HTTP_HOST'] ?? '');
    }

    private static function hostOf(string $url): string
    {
        $port = parse_url($url, PHP_URL_PORT);
        return strtolower((string)parse_url($url, PHP_URL_HOST)) . ($port ? ':' . $port : '');
    }

    /** Path of the page the visitor came from, if it was on this site. */
    private static function backPath(): string
    {
        $referer = $_SERVER['HTTP_REFERER'] ?? '';
        if ($referer === '' || self::hostOf($referer) !== strtolower($_SERVER['HTTP_HOST'] ?? '')) {
            return '/';
        }
        $query = parse_url($referer, PHP_URL_QUERY);
        // One leading slash only: "//host" would leave the site.
        return '/' . ltrim((string)parse_url($referer, PHP_URL_PATH), '/\\') . ($query ? '?' . $query : '');
    }

    /** Requested path without query string or install subfolder. */
    private static function requestPath(): string
    {
        $path = (string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        $script = $_SERVER['SCRIPT_NAME'] ?? '';
        $base = str_contains($script, '.php') ? rtrim(str_replace('\\', '/', dirname($script)), '/') : '';
        if ($base !== '' && str_starts_with($path, $base . '/')) {
            $path = substr($path, strlen($base));
        }
        return '/' . trim($path, '/');
    }

    /** Match a path against patterns: exact, {param} for one segment, trailing /* for anything below. */
    private static function matches(string $path, array $patterns): bool
    {
        $path = '/' . trim(strtolower($path), '/');
        foreach ($patterns as $pattern) {
            $regex = preg_quote('/' . trim(strtolower((string)$pattern), '/'), '#');
            $regex = preg_replace('/\\\\\{[^}]+\\\\\}/', '[^/]+', $regex);
            $regex = preg_replace('#/\\\\\*$#', '(/.*)?', $regex);
            if (preg_match('#^' . $regex . '$#D', $path)) {
                return true;
            }
        }
        return false;
    }

    private static function stop(): void
    {
        if (function_exists('palm_exit')) {
            palm_exit();
        }
        exit;
    }

    private const SCRIPT = <<<'JS'
(function () {
    var T = __TOKEN__;
    window.CSRF_TOKEN = T;
    var safe = /^(GET|HEAD|OPTIONS)$/i;
    function sameOrigin(url) {
        try { return new URL(url, location.href).origin === location.origin; } catch (e) { return false; }
    }
    if (window.fetch) {
        var f = window.fetch;
        window.fetch = function (input, init) {
            try {
                var req = (typeof Request !== 'undefined' && input instanceof Request) ? input : null;
                var method = (init && init.method) || (req && req.method) || 'GET';
                var url = req ? req.url : String(input);
                if (!safe.test(method) && sameOrigin(url)) {
                    init = init || {};
                    var h = new Headers(init.headers || (req ? req.headers : undefined));
                    if (!h.has('X-CSRF-Token')) h.set('X-CSRF-Token', T);
                    init.headers = h;
                }
            } catch (e) {}
            return f.call(this, input, init);
        };
    }
    var xo = XMLHttpRequest.prototype.open, xs = XMLHttpRequest.prototype.send;
    XMLHttpRequest.prototype.open = function (method, url) {
        this._csrf = !safe.test(method || 'GET') && sameOrigin(url);
        return xo.apply(this, arguments);
    };
    XMLHttpRequest.prototype.send = function () {
        if (this._csrf) { try { this.setRequestHeader('X-CSRF-Token', T); } catch (e) {} }
        return xs.apply(this, arguments);
    };
    function arm(form) {
        if (!form || (form.method || '').toLowerCase() !== 'post') return;
        var a = form.getAttribute('action');
        if (a && !sameOrigin(a)) return;
        var i = form.querySelector('input[name="csrf_token"]');
        if (!i) {
            i = document.createElement('input');
            i.type = 'hidden';
            i.name = 'csrf_token';
            form.appendChild(i);
        }
        i.value = T;
    }
    document.addEventListener('submit', function (e) { arm(e.target); }, true);
    var fs = HTMLFormElement.prototype.submit;
    HTMLFormElement.prototype.submit = function () { arm(this); return fs.apply(this, arguments); };
    document.addEventListener('DOMContentLoaded', function () {
        Array.prototype.forEach.call(document.forms, arm);
    });
})();
JS;
}
