<?php

use App\Core\App;
use Frontend\Palm\FastRender;
use Frontend\Palm\Route;

// Send <head> to the browser early so the stylesheet starts loading at once
FastRender::startHead();

$currentPath = $currentPath ?? Route::currentPath();
$asset = static function (string $file): string {
    $path = dirname(__DIR__) . '/assets/' . $file;
    return '/src/assets/' . $file . (is_file($path) ? '?v=' . filemtime($path) : '');
};
$navItems = [
    '/' => 'Home',
    '/about' => 'About',
    '/demo' => 'Components',
    '/users' => 'Users',
    '/contact' => 'Contact',
];
$isActive = static function (string $href) use ($currentPath): bool {
    return $href === '/' ? $currentPath === '/' : ($currentPath === $href || str_starts_with($currentPath, $href . '/'));
};
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($lang ?? 'en') ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light dark">
    <?= $metaTags ?? '' ?>
    <script>
        // Apply the saved theme before the page paints (no light/dark flash)
        try {
            var t = localStorage.getItem('palm_theme');
            if (t === 'dark' || t === 'light') document.documentElement.setAttribute('data-theme', t);
        } catch (e) {}
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
    <noscript><link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet"></noscript>
    <link rel="stylesheet" href="<?= $asset('palm.css') ?>">
    <script src="<?= $asset('palm.js') ?>" defer></script>
</head>
<?php FastRender::endHead(); ?>
<body>
    <a href="#main-content" class="skip-link">Skip to main content</a>

    <header class="site-header" role="banner">
        <div class="container">
            <a href="<?= App::route('/') ?>" class="brand" aria-label="PHP Palm home">
                <span class="brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 21V11" />
                        <path d="M12 11C10 7 6 6 3 7c3 0 6 1.5 9 4Z" />
                        <path d="M12 11c2-4 6-5 9-4-3 0-6 1.5-9 4Z" />
                        <path d="M12 11c-1-3.5 0-6.5 3-8-1.5 2.5-2 5-3 8Z" />
                    </svg>
                </span>
                <span>PHP Palm</span>
            </a>

            <nav id="site-nav" class="site-nav" aria-label="Main navigation">
                <?php foreach ($navItems as $href => $label): ?>
                    <a href="<?= App::route($href) ?>"<?= $isActive($href) ? ' class="is-active" aria-current="page"' : '' ?>><?= htmlspecialchars($label) ?></a>
                <?php endforeach; ?>
            </nav>

            <div class="header-actions">
                <button type="button" class="icon-btn theme-toggle" data-theme-toggle aria-label="Switch light or dark theme" title="Switch theme">
                    <svg class="icon-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8Z" /></svg>
                    <svg class="icon-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4" /><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4" /></svg>
                </button>
                <button type="button" class="icon-btn nav-toggle" data-nav-toggle aria-controls="site-nav" aria-expanded="false" aria-label="Open menu">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16" /></svg>
                </button>
            </div>
        </div>
    </header>

    <main id="main-content" class="site-main" role="main" tabindex="-1">
        <div class="container">
            <?= $content ?? '' ?>
        </div>
    </main>

    <footer class="site-footer" role="contentinfo">
        <div class="container">
            <p class="mb-0">&copy; <?= date('Y') ?> PHP Palm &middot; Fast, secure, server-rendered PHP.</p>
            <nav class="footer-links" aria-label="Footer">
                <a href="<?= App::route('/about') ?>">About</a>
                <a href="<?= App::route('/demo') ?>">Components</a>
                <a href="<?= App::route('/contact') ?>">Contact</a>
            </nav>
        </div>
    </footer>
</body>
</html>
