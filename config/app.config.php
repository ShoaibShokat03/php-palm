<?php

return [
    'name' => 'PHP Palm',
    'env' => $_ENV['APP_ENV'] ?? 'local',
    'debug' => true,
    'url' => 'http://localhost:8000',
    'timezone' => 'UTC',
    'locale' => 'en',

    // User Model Class (Namespace)
    // Default: App\Modules\Users\Model::class
    'user_model' => \App\Modules\Users\Model::class,

    // Fast page navigation: links swap the page content without a full reload,
    // pages are prefetched on hover and refreshed in the background.
    // Added to every page automatically (no script tag needed in the layout).
    'page_router' => true,
    // 'page_router_exclude' => ['/admin', '/checkout/*'], // always load these in full

    // Installable app (PWA): colours and icons for the home screen
    'pwa_theme_color' => '#047857',
    'pwa_background_color' => '#f6faf7',
    'pwa_icons' => [
        ['src' => '/src/assets/icons/favicon.svg', 'sizes' => 'any', 'type' => 'image/svg+xml'],
        ['src' => '/src/assets/icons/icon-192.png', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any maskable'],
        ['src' => '/src/assets/icons/icon-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any maskable'],
    ],
];
