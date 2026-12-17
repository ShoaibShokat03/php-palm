<?php

namespace App\Core;

use App\Core\Security\Session;
use PhpPalm\Core\Request;
use App\Modules\Users\Module as UserModule;

/**
 * App Facade
 * 
 * Provides easy access to core application components.
 * 
 * Usage:
 * - App::session()->set('key', 'value');
 * - App::request()->get('param');
 * - App::config('app_name');
 * - App::user()->isLoggedIn(); (Conceptual, depends on UserModule imp)
 */
class App
{
    protected static ?Request $requestInstance = null;
    protected static array $config = [];
    protected static bool $configLoaded = false;

    /**
     * Get Session instance (Proxy)
     */
    public static function session()
    {
        return new class {
            public function set(string $key, $value): void
            {
                Session::set($key, $value);
            }

            public function get(string $key, $default = null)
            {
                return Session::get($key, $default);
            }

            public function setFlash(string $key, $value): void
            {
                Session::setFlash($key, $value);
            }

            public function getFlash(string $key, $default = null)
            {
                return Session::getFlash($key, $default);
            }

            public function remove(string $key): void
            {
                Session::remove($key);
            }

            public function destroy(): void
            {
                Session::destroy();
            }

            public function has(string $key): bool
            {
                return Session::has($key);
            }

            public function regenerate(): void
            {
                Session::regenerateId();
            }
        };
    }

    /**
     * Get Request instance
     */
    public static function request(): Request
    {
        if (self::$requestInstance === null) {
            self::$requestInstance = new Request();
        }
        return self::$requestInstance;
    }

    /**
     * Get User Access
     * Returns an object giving access to User related functionality
     */
    public static function user()
    {
        return new class {
            private static $cachedUser = null;

            /**
             * Get current logged in user
             * Usage: App::user()->get()
             */
            public function get()
            {
                if (self::$cachedUser !== null) return self::$cachedUser;

                // Get user ID from session
                $userId = Session::get('user_id');

                if (!$userId) {
                    // Fallback to 'user' key if 'user_id' not found (legacy support)
                    $user = Session::get('user');
                    if ($user && is_object($user)) {
                        return $user;
                    }
                    // If user is array and looks like a record, return as object/array
                    return $user;
                }

                // Get User Model Class from config
                $modelClass = App::config('user_model', \App\Modules\Users\Model::class);

                if (class_exists($modelClass) && method_exists($modelClass, 'find')) {
                    // Find user by ID using Model
                    self::$cachedUser = $modelClass::find($userId);
                    return self::$cachedUser;
                }

                return null;
            }

            /**
             * Set current logged in user
             * Usage: App::user()->set($userModel)
             */
            public function set($user)
            {
                if (is_object($user) && isset($user->id)) {
                    Session::set('user_id', $user->id);
                    // Also store basic info for quick access if needed
                    Session::set('user', $user->toArray());
                } elseif (is_array($user) && isset($user['id'])) {
                    Session::set('user_id', $user['id']);
                    Session::set('user', $user);
                } else {
                    // Just store what we got (legacy)
                    Session::set('user', $user);
                }
            }

            /**
             * Check if user is logged in
             */
            public function isLoggedIn(): bool
            {
                return Session::has('user_id') || Session::has('user');
            }

            /**
             * Logout user
             */
            public function logout(): void
            {
                Session::remove('user');
                Session::remove('user_id');
                Session::regenerateId();
            }
        };
    }

    /**
     * Whether error details may be shown in responses: APP_DEBUG=true, or a
     * local/development APP_ENV. Off when config/.env sets neither.
     */
    public static function isDebug(): bool
    {
        $debug = $_ENV['APP_DEBUG'] ?? null;
        if ($debug !== null) {
            return filter_var($debug, FILTER_VALIDATE_BOOLEAN);
        }
        return in_array(strtolower((string)($_ENV['APP_ENV'] ?? 'production')), ['local', 'dev', 'development'], true);
    }

    /**
     * Whether the app uses a database: DATABASE_ENABLED in config/.env.
     * Missing means on, so sites that never set it keep working.
     */
    public static function databaseEnabled(): bool
    {
        $value = $_ENV['DATABASE_ENABLED'] ?? getenv('DATABASE_ENABLED');
        if ($value === false || $value === null || $value === '') {
            return true;
        }
        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * Error details to add to an API error response: empty unless isDebug().
     */
    public static function errorDetails(\Throwable $e): array
    {
        return self::isDebug()
            ? ['error_detail' => $e->getMessage(), 'file' => $e->getFile(), 'line' => $e->getLine()]
            : [];
    }

    /**
     * Get Normalized Client IP
     */
    public static function ip(): string
    {
        return Request::ip() ?? '';
    }

    /**
     * Get current user ID (null if guest)
     */
    public static function getUserId(): ?int
    {
        $user = self::user()->get();
        return $user ? (int)($user->id ?? $user['id'] ?? null) : null;
    }

    public static function isLogin()
    {
        return self::user()->get() !== null;
    }


    public static function isAdmin()
    {
        if (!self::isLogin()) {
            return false;
        }
        return self::user()->get()->role === 'admin';
    }

    public static function isSuperAdmin()
    {
        if (!self::isLogin()) {
            return false;
        }
        return in_array(self::user()->get()->role ?? null, ['superadmin', 'super_admin'], true);
    }
    public static function isUser()
    {
        if (!self::isLogin()) {
            return false;
        }
        return self::user()->get()->role === 'user';
    }

    public static function isGuest()
    {
        return self::user()->get() === null;
    }
    /**
     * Get Application Setting from database
     * Usage: App::getAppSetting('delivery_charge', '0')
     */
    public static function getAppSetting(string $key, $default = null)
    {
        try {
            $setting = \App\Modules\ApplicationSettings\Model::where('key', $key)->one();
            return $setting ? $setting->value : $default;
        } catch (\Exception $e) {
            return $default;
        }
    }

    /**
     * Shorter alias for getAppSetting
     */
    public static function setting(string $key, $default = null)
    {
        return self::getAppSetting($key, $default);
    }

    /**
     * Get Config value
     * Usage: App::config('name', 'Default Name')
     */
    public static function config(string $key, $default = null)
    {
        self::loadConfig();

        // Support dot notation for nested keys (e.g. 'app.name')
        $array = self::$config;

        if (isset($array[$key])) {
            return $array[$key];
        }

        foreach (explode('.', $key) as $segment) {
            if (isset($array[$segment]) && is_array($array)) {
                $array = $array[$segment];
            } else {
                return $default;
            }
        }

        return $array;
    }

    /**
     * Generate URL with application base path included
     * 
     * Usage: 
     *   App::route('/dashboard') -> '/subfolder/dashboard'
     *   App::route('/users', ['page' => 2, 'search' => 'john']) -> '/subfolder/users?page=2&search=john'
     */
    public static function route(string $path, array $params = []): string
    {
        $basePath = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');

        // Ensure path starts with /
        if (!empty($path) && $path[0] !== '/') {
            $path = '/' . $path;
        }

        $url = $basePath . $path;

        // Add query parameters if provided
        if (!empty($params)) {
            $url .= '?' . http_build_query($params);
        }

        return $url;
    }

    /**
     * Redirect to a URL with optional query parameters
     * 
     * Usage:
     *   App::redirect('https://example.com')
     *   App::redirect('/dashboard', ['message' => 'Success'])
     */
    public static function redirect(string $url, array $params = []): never
    {
        // Add query parameters if provided
        if (!empty($params)) {
            $separator = strpos($url, '?') !== false ? '&' : '?';
            $url .= $separator . http_build_query($params);
        }

        header('Location: ' . $url);
        exit;
    }

    /**
     * Redirect to a route with base path and optional query parameters
     * 
     * Usage:
     *   App::redirectToRoute('/dashboard')
     *   App::redirectToRoute('/users', ['page' => 2, 'search' => 'john'])
     */
    public static function redirectToRoute(string $path, array $params = []): never
    {
        $url = self::route($path, $params);
        header('Location: ' . $url);
        exit;
    }

    /**
     * Get Database Instance
     */
    public static function db(): \App\Database\Db
    {
        return new \App\Database\Db();
    }
    protected static function loadConfig(): void
    {
        if (self::$configLoaded) {
            return;
        }

        $configPath = dirname(__DIR__, 2) . '/config';

        if (is_dir($configPath)) {
            $files = glob($configPath . '/*.config.php');
            foreach ($files as $file) {
                $config = require $file;
                if (is_array($config)) {
                    // Use filename as top-level key if not app.config.php
                    // or merge into main config? 
                    // Strategy: Merge 'app' config at top level, others scoped by filename

                    $filename = basename($file, '.config.php');
                    if ($filename === 'app') {
                        self::$config = array_merge(self::$config, $config);
                    } else {
                        self::$config[$filename] = $config;
                    }
                }
            }
        }

        self::$configLoaded = true;
    }
}
