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
];
