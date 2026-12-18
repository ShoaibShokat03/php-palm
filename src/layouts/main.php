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
// Menu: label and icon (SVG paths). On phones it becomes the bottom tab bar.
$navItems = [
    '/' => ['Home', '<path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h5v-6h4v6h5V9.5"/>'],
    '/about' => ['About', '<circle cx="12" cy="12" r="9"/><path d="M12 11v5"/><path d="M12 7.5h.01"/>'],
    '/demo' => ['Components', '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>'],
    '/users' => ['Users', '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c.8-3.5 3.3-5.5 6.5-5.5s5.7 2 6.5 5.5"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7"/><path d="M18 14.8c1.9.7 3 2.4 3.5 5.2"/>'],
    '/contact' => ['Contact', '<path d="M4 5h16v12H8l-4 3.5z"/>'],
];
$isActive = static function (string $href) use ($currentPath): bool {
    return $href === '/' ? $currentPath === '/' : ($currentPath === $href || str_starts_with($currentPath, $href . '/'));
};
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($lang ?? 'en') ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="color-scheme" content="light dark">
    <meta name="theme-color" content="#f6faf7" media="(prefers-color-scheme: light)">
    <meta name="theme-color" content="#0b1f17" media="(prefers-color-scheme: dark)">
    <?= $metaTags ?? '' ?>
    <script>
        // Apply the saved theme before the page paints (no light/dark flash)
        try {
            var t = localStorage.getItem('palm_theme');
            if (t === 'dark' || t === 'light') document.documentElement.setAttribute('data-theme', t);
        } catch (e) {}
    </script>
    <link rel="icon" href="<?= $asset('icons/favicon.ico') ?>" sizes="32x32">
    <link rel="icon" href="<?= $asset('icons/favicon.svg') ?>" type="image/svg+xml">
    <link rel="apple-touch-icon" href="<?= $asset('icons/apple-touch-icon.png') ?>">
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
                    <svg viewBox="0 0 100 100"><path d="M50 38C53.5 52 53.5 68 47 87" fill="none" stroke="currentColor" stroke-width="7.5" stroke-linecap="round"/><path d="M50 36C40 24 25 23 12 36C25 33.5 38 33.5 50 36ZM50 36C60 24 75 23 88 36C75 33.5 62 33.5 50 36ZM50 35C46 21 36 13 23 13C33 20.5 42 28 50 35ZM50 35C54 21 64 13 77 13C67 20.5 58 28 50 35ZM50 37C38 37 27 45 24 58C33.5 49 42 43 50 37ZM50 37C62 37 73 45 76 58C66.5 49 58 43 50 37Z" fill="currentColor"/><g fill="#fbbf24"><circle cx="45.5" cy="41.5" r="4.2"/><circle cx="54.5" cy="42" r="4.2"/></g></svg>
                </span>
                <span>PHP Palm</span>
            </a>

            <nav id="site-nav" class="site-nav" aria-label="Main navigation">
                <?php foreach ($navItems as $href => [$label, $icon]): ?>
                    <a href="<?= App::route($href) ?>"<?= $isActive($href) ? ' class="is-active" aria-current="page"' : '' ?>>
                        <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= $icon ?></svg>
                        <span><?= htmlspecialchars($label) ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>

            <div class="header-actions">
                <a class="icon-btn" href="https://github.com/ShoaibShokat03/php-palm" rel="external noopener" target="_blank" aria-label="PHP Palm on GitHub" title="GitHub">
                    <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2a10 10 0 0 0-3.2 19.5c.5.1.7-.2.7-.5v-1.7c-2.8.6-3.4-1.3-3.4-1.3-.5-1.2-1.1-1.5-1.1-1.5-.9-.6.1-.6.1-.6 1 .1 1.5 1 1.5 1 .9 1.6 2.4 1.1 3 .9.1-.7.4-1.1.6-1.4-2.2-.3-4.6-1.1-4.6-5 0-1.1.4-2 1-2.7-.1-.3-.4-1.3.1-2.7 0 0 .8-.3 2.7 1a9.4 9.4 0 0 1 5 0c1.9-1.3 2.7-1 2.7-1 .5 1.4.2 2.4.1 2.7.6.7 1 1.6 1 2.7 0 3.9-2.3 4.7-4.6 5 .4.3.7.9.7 1.9v2.8c0 .3.2.6.7.5A10 10 0 0 0 12 2Z"/></svg>
                </a>
                <button type="button" class="icon-btn theme-toggle" data-theme-toggle aria-label="Switch light or dark theme" title="Switch theme">
                    <svg class="icon-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8Z" /></svg>
                    <svg class="icon-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4" /><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4" /></svg>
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
            <p class="mb-0">&copy; <?= date('Y') ?> PHP Palm &middot; MIT licence</p>
            <nav class="footer-links" aria-label="Footer">
                <a href="<?= App::route('/about') ?>">About</a>
                <a href="<?= App::route('/demo') ?>">Components</a>
                <a href="https://github.com/ShoaibShokat03/php-palm" rel="external noopener" target="_blank">GitHub</a>
                <a href="https://packagist.org/packages/php-palm/project" rel="external noopener" target="_blank">Packagist</a>
            </nav>
        </div>
    </footer>
</body>
</html>
