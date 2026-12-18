<?php

use App\Modules\Users\Service as UserService;
use Frontend\Palm\Route;
use Frontend\Palm\PalmCache;
use PhpPalm\Core\Request;
use Frontend\Palm\Page;
use App\Core\App;

// The cache tools show server details and clear caches, so they work only in
// local/debug mode (APP_DEBUG=true or APP_ENV=local). Elsewhere they are a 404.
$cacheToolsAllowed = function (): bool {
    if (App::isDebug()) {
        return true;
    }
    http_response_code(404);
    Route::render('home.error', [
        'title' => '404 - Page Not Found',
        'message' => 'Page not found',
        'suggested_routes' => [],
    ]);
    return false;
};

Route::get('/cache', function () use ($cacheToolsAllowed) {
    if (!$cacheToolsAllowed()) return;
    $cache = new PalmCache();

    Route::render('home.cache', [
        'title' => 'Palm Cache Manager',
        'summary' => $cache->summary(),
        'recentFiles' => $cache->recentFiles(),
        'message' => $_GET['message'] ?? null,
    ]);
});

Route::get('/cache-clear', function () use ($cacheToolsAllowed) {
    if (!$cacheToolsAllowed()) return;
    $target = $_GET['target'] ?? 'all';
    $format = strtolower($_GET['format'] ?? '');
    $cache = new PalmCache();
    $result = $cache->clear($target);

    if ($format === 'html') {
        Route::render('home.cache', [
            'title' => 'Palm Cache Manager',
            'summary' => $result['summary'],
            'recentFiles' => $result['recent_files'],
            'message' => $result['message'],
        ]);
        return;
    }

    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
});

Route::post('/cache-clear', function () use ($cacheToolsAllowed) {
    if (!$cacheToolsAllowed()) return;
    $target = $_POST['target'] ?? 'all';
    $cache = new PalmCache();
    $result = $cache->clear($target);

    if (isset($_POST['redirect']) && $_POST['redirect'] === 'cache') {
        App::redirectToRoute('/cache', [
            'message' => $result['message'],
            'target' => $result['target'],
        ]);
    }

    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
});

// Home page
Route::get('/', Route::view('home.index', [
    'title' => 'PHP Palm',
    'message' => 'Routes, views, a CLI and security that is on from the start. No build step, and no database needed to begin.',
]), 'home');

// About page
Route::get('/about', function () {
    // Both syntaxes work! Just ensure Page::meta is initialized first
    // The fluent API automatically initializes if needed:
    Page::title('About PHP Palm - Modern Framework');
    Page::description('Learn about PHP Palm, a modern, fast, and elegant PHP framework for building web applications.');
    Page::keywords(['php framework', 'palm', 'web development', 'modern php']);
    Page::ogImage('/assets/images/palm-og.jpg');

    // Or use direct property access (auto-initializes via ensureInitialized):
    // Page::$meta->title = 'About PHP Palm - Modern Framework';
    // Page::$meta->description = 'Learn about PHP Palm...';

    Route::render('home.about', [
        'title' => 'About',
    ]);
}, 'about');

// Users list page
Route::get('/users', function () {
    $service = new UserService();
    $result = $service->getAll();

    $data = $result['data'];
    $users = is_array($data) ? $data : $data->toArray(); // JSON sample data is a plain array
    $meta = $result['meta'];

    Route::render('home.users', [
        'title' => 'Users',
        'users' => $users,
        'meta' => $meta,
        'sampleData' => UserService::usesSampleData(),
        'notice' => $_GET['notice'] ?? null,
    ]);
}, 'users');

// Create User Form
Route::get('/users/create', function () {
    Route::render('home.users_form', [
        'title' => 'Create User',
        'isEdit' => false,
        'user' => [],
    ]);
}, 'users.create');

// Store User
Route::post('/users', function () {
    $data = [
        'name' => $_POST['name'] ?? '',
        'email' => $_POST['email'] ?? '',
        'role' => $_POST['role'] ?? 'user',
    ];
    $service = new UserService();
    $result = $service->create($data);

    if ($result['success']) {
        App::redirectToRoute('/users');
    }

    // Handle error (simple redirect for now, ideally flash message)
    Route::render('home.users_form', [
        'title' => 'Create User',
        'isEdit' => false,
        'user' => $data,
        'error' => $result['message'] ?? 'Failed to create user',
    ]);
}, 'users.store');


// Edit User Form
Route::get('/users/{id}/edit', function (int $id) {
    $service = new UserService();
    $user = $service->getById($id);

    if (!$user) {
        App::redirectToRoute('/users');
    }

    Route::render('home.users_form', [
        'title' => 'Edit User',
        'isEdit' => true,
        'user' => $user,
    ]);
}, 'users.edit');

// Update User
Route::post('/users/{id}/update', function ($id) {
    $data = [
        'name' => $_POST['name'] ?? '',
        'email' => $_POST['email'] ?? '',
        'role' => $_POST['role'] ?? 'user',
    ];
    $service = new UserService();
    $result = $service->update((int)$id, $data);

    if ($result['success']) {
        App::redirectToRoute('/users');
    }

    Route::render('home.users_form', [
        'title' => 'Edit User',
        'isEdit' => true,
        'user' => array_merge($data, ['id' => $id]),
        'error' => $result['message'] ?? 'Failed to update user',
    ]);
}, 'users.update');

// Delete User
Route::post('/users/{id}/delete', function ($id) {
    $service = new UserService();
    $result = $service->delete((int)$id);
    if (empty($result['success']) && UserService::usesSampleData()) {
        App::redirectToRoute('/users', ['notice' => 'readonly']);
    }
    App::redirectToRoute('/users');
}, 'users.delete');


// Demo page
Route::get('/demo', function () {
    // Fluent API example with Open Graph
    Page::title('Components - PHP Palm')
        ->description('Buttons, alerts, badges, cards, forms, modals and pagination built with PHP Palm.')
        ->keywords(['components', 'ui', 'php palm'])
        ->ogImage('/assets/images/demo-screenshot.jpg');

    // Both methods work! Route::view() returns ViewHandler which is auto-invoked
    // You can use either:
    return Route::view('home.demo', [
        'title' => 'Components',
    ]);

    // Or just call Route::render() directly (no return needed):
    // Route::render('home.demo', ['title' => 'Demo Page']);
}, 'demo');

// Components page: FormBuilder example with server-side validation
Route::post('/demo', function () {
    $input = [
        'name' => trim((string)($_POST['name'] ?? '')),
        'email' => trim((string)($_POST['email'] ?? '')),
        'plan' => (string)($_POST['plan'] ?? 'team'),
        'notes' => trim((string)($_POST['notes'] ?? '')),
        'terms' => isset($_POST['terms']) ? '1' : '',
    ];

    $errors = [];
    if (mb_strlen($input['name']) < 2) {
        $errors['name'] = 'Enter your full name.';
    }
    if (!filter_var($input['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Enter a valid email address.';
    }

    if ($errors) {
        $_SESSION['_validation_errors'] = $errors;
        $_SESSION['_old_input'] = $input;
    } else {
        \Frontend\Palm\FlashMessage::success('Account created for ' . $input['name'] . '. (Example only: nothing was saved.)');
    }
    App::redirect('/demo#' . ($errors ? 'forms' : 'alerts'));
}, 'demo.submit');
// Contact page
Route::get('/contact', function () {
    // Set SEO meta tags
    Page::title('Contact Us - PHP Palm')
        ->description('Get in touch with the PHP Palm team. We\'re here to help!')
        ->keywords(['contact', 'support', 'php palm', 'help']);

    Route::render('home.contact', [
        'title' => 'Contact',
    ]);
}, 'contact');

// Contact form submission
Route::post('/contact', function () {
    require_once dirname(__DIR__, 2) . '/app/Palm/helpers.php';

    $name = trim($_POST['name'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if (empty($name) || empty($message)) {
        Route::render('home.contact', [
            'title' => 'Contact',
            'flash' => 'Please fill in all fields.',
            'flashType' => 'danger',
            'prefill' => ['name' => $name, 'message' => $message],
        ]);
        return;
    }

    Route::render('home.contact', [
        'title' => 'Contact',
        'flash' => 'Thanks for reaching out! We will reply soon.',
        'prefill' => ['name' => '', 'message' => ''],
    ]);
}, 'contact.submit');


// Google Auth routes (automatically initialized in index.php)
// Google login - redirect to Google
Route::get('/auth/google', function () {
    try {
        google_auth_redirect();
    } catch (\Exception $e) {
        Route::render('home.error', [
            'title' => 'Authentication Error',
            'message' => 'Google authentication is not configured. Please set GOOGLE_CLIENT_ID, GOOGLE_CLIENT_SECRET, and GOOGLE_REDIRECT_URI in your .env file.',
        ]);
    }
}, 'auth.google');

// Google callback - handle OAuth response
Route::get('/auth/google/callback', function () {
    try {
        $user = \Frontend\Palm\GoogleAuth::handleCallback();

        // Redirect to dashboard or home
        $redirect = $_GET['redirect'] ?? '/';
        App::redirect($redirect);
    } catch (\Exception $e) {
        Route::render('home.error', [
            'title' => 'Authentication Error',
            'message' => 'Failed to authenticate with Google: ' . htmlspecialchars($e->getMessage()),
        ]);
    }
}, 'auth.google.callback');

// Google logout
Route::get('/auth/google/logout', function () {
    google_auth_logout();
    App::redirectToRoute('/');
}, 'auth.google.logout');
