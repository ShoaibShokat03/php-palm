<?php

namespace App\Core\Security;

/**
 * Secure Session Management
 * 
 * Provides secure session configuration and management
 * 
 * Features:
 * - HttpOnly cookies
 * - Secure cookies (HTTPS only)
 * - SameSite attribute
 * - Session ID regeneration
 * - Session expiration
 * - Session fingerprinting
 */
class Session
{
    protected static bool $initialized = false;
    protected static int $lifetime = 604800; // 7 days default
    protected static int $idleTimeout = 604800; // 7 days default

    /**
     * Initialize secure session
     */
    public static function start(): void
    {
        if (self::$initialized) {
            return;
        }

        // Configure session settings before starting
        self::configure();

        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        // Validate and regenerate if needed
        self::validate();

        self::$initialized = true;
    }

    /**
     * Configure secure session settings
     */
    protected static function configure(): void
    {
        // Load settings from config if available (supports natural language strings like '7 days', '1 hour', etc.)
        if (class_exists('\App\Core\App')) {
            $configLifetime = \App\Core\App::config('session_lifetime');
            if ($configLifetime) {
                if (is_numeric($configLifetime)) {
                    self::$lifetime = (int)$configLifetime;
                } else {
                    // strtotime requires a '+' prefix for relative strings like '+7 days'
                    $str = ltrim($configLifetime, '+');
                    $parsed = strtotime('+' . $str);
                    self::$lifetime = ($parsed !== false && $parsed > time()) ? ($parsed - time()) : 604800;
                }
            }

            $configIdle = \App\Core\App::config('session_idle_timeout');
            if ($configIdle) {
                if (is_numeric($configIdle)) {
                    self::$idleTimeout = (int)$configIdle;
                } else {
                    $str = ltrim($configIdle, '+');
                    $parsed = strtotime('+' . $str);
                    self::$idleTimeout = ($parsed !== false && $parsed > time()) ? ($parsed - time()) : 604800;
                }
            }
        }

        // Cookie settings
        @ini_set('session.cookie_httponly', '1');
        @ini_set('session.cookie_secure', self::isHttps() ? '1' : '0');
        @ini_set('session.cookie_samesite', 'Lax');

        // Security settings
        @ini_set('session.use_strict_mode', '1');
        @ini_set('session.use_cookies', '1');
        @ini_set('session.use_only_cookies', '1');

        // Session lifetime
        @ini_set('session.gc_maxlifetime', (string)self::$lifetime);

        // Set cookie parameters
        $cookieParams = [
            'lifetime' => self::$lifetime,
            'path' => '/',
            'domain' => '',
            'secure' => self::isHttps(),
            'httponly' => true,
            'samesite' => 'Lax'
        ];

        @session_set_cookie_params($cookieParams);
    }

    /**
     * Check if request is over HTTPS
     */
    protected static function isHttps(): bool
    {
        return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')
            || (!empty($_SERVER['HTTP_X_FORWARDED_SSL']) && $_SERVER['HTTP_X_FORWARDED_SSL'] === 'on')
            || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443);
    }

    /**
     * Validate session (check expiration, idle timeout, fingerprint)
     */
    protected static function validate(): void
    {
        if (!isset($_SESSION)) {
            return;
        }

        // Check session expiration
        if (isset($_SESSION['_created_at']) && (time() - $_SESSION['_created_at']) > self::$lifetime) {
            self::destroy();
            return;
        }

        // Check idle timeout
        if (isset($_SESSION['_last_activity']) && (time() - $_SESSION['_last_activity']) > self::$idleTimeout) {
            self::destroy();
            return;
        }

        // Session fingerprinting (prevent session hijacking)
        // NOTE: We only use User-Agent for fingerprinting, NOT the IP address.
        // IP-based fingerprinting causes unexpected logouts on mobile networks,
        // behind CDNs (Cloudflare), or when ISPs rotate IPs between requests.
        $currentFingerprint = self::getFingerprint();
        if (isset($_SESSION['_fingerprint']) && $_SESSION['_fingerprint'] !== $currentFingerprint) {
            // Fingerprint mismatch  possible session hijack or IP rotation.
            // Regenerate session ID as a security measure but DON'T destroy the session,
            // to avoid false-positive logouts on legitimate IP changes.
            self::regenerateId();
            // Update fingerprint to new value so next request passes
            $_SESSION['_fingerprint'] = $currentFingerprint;
        }

        // Update last activity
        $_SESSION['_last_activity'] = time();

        // Set creation time if not set
        if (!isset($_SESSION['_created_at'])) {
            $_SESSION['_created_at'] = time();
        }

        // Update fingerprint
        $_SESSION['_fingerprint'] = $currentFingerprint;
    }

    /**
     * Get session fingerprint (User Agent only)
     *
     * We intentionally exclude the IP address from the fingerprint because:
     * - Mobile networks frequently rotate IPs mid-session
     * - CDNs (e.g. Cloudflare) can change the forwarded IP between requests
     * - This was the primary cause of unexpected logouts after login
     */
    protected static function getFingerprint(): string
    {
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
        return hash('sha256', $userAgent);
    }

    /**
     * Regenerate session ID (call after login or privilege escalation)
     */
    public static function regenerateId(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    /**
     * Get session value
     */
    public static function get(string $key, $default = null)
    {
        self::start();
        return $_SESSION[$key] ?? $default;
    }

    /**
     * Set session value
     */
    public static function set(string $key, $value): void
    {
        self::start();
        $_SESSION[$key] = $value;
    }

    /**
     * Set flash message (stored for only one next request)
     */
    public static function setFlash(string $key, $value): void
    {
        self::start();
        $_SESSION['_flash'][$key] = $value;
    }

    /**
     * Get flash message (removes it after reading)
     */
    public static function getFlash(string $key, $default = null)
    {
        self::start();
        if (!isset($_SESSION['_flash'][$key])) {
            return $default;
        }

        $value = $_SESSION['_flash'][$key];
        unset($_SESSION['_flash'][$key]);
        return $value;
    }

    /**
     * Check if session key exists
     */
    public static function has(string $key): bool
    {
        self::start();
        return isset($_SESSION[$key]);
    }

    /**
     * Remove session value
     */
    public static function remove(string $key): void
    {
        self::start();
        unset($_SESSION[$key]);
    }

    /**
     * Destroy session
     */
    public static function destroy(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION = [];

            if (isset($_COOKIE[session_name()])) {
                $params = session_get_cookie_params();
                setcookie(
                    session_name(),
                    '',
                    time() - 42000,
                    $params['path'],
                    $params['domain'],
                    $params['secure'],
                    $params['httponly']
                );
            }

            session_destroy();
        }

        self::$initialized = false;
    }

    /**
     * Set session lifetime
     */
    public static function setLifetime(int $seconds): void
    {
        self::$lifetime = $seconds;
    }

    /**
     * Set idle timeout
     */
    public static function setIdleTimeout(int $seconds): void
    {
        self::$idleTimeout = $seconds;
    }
}
