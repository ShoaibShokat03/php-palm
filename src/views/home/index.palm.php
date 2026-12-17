<?php

/** @phpstan-ignore-file */

use App\Core\App;

$features = [
    ['Server-rendered', 'Plain PHP views, fast first paint and SEO-ready pages. No JavaScript build step.', '<path d="M4 5h16v10H4z"/><path d="M8 19h8M12 15v4"/>'],
    ['Simple routing', 'Closures or controllers, route groups, middleware and named routes in one file.', '<path d="M6 3v12"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="6" r="3"/><path d="M18 9a9 9 0 0 1-9 9"/>'],
    ['Secure by default', 'CSRF on every form, XSS escaping, security headers and an admin-only API.', '<path d="M12 3 4 6v6c0 5 3.5 8 8 9 4.5-1 8-4 8-9V6z"/><path d="m9 12 2 2 4-4"/>'],
    ['UI components', 'Alerts, buttons, cards, modals, pagination and forms that share one style.', '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>'],
    ['Database optional', 'Start without one. Turn on MySQL with DATABASE_ENABLED=true when you are ready.', '<ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v6c0 1.7 3.6 3 8 3s8-1.3 8-3V5"/><path d="M4 11v6c0 1.7 3.6 3 8 3s8-1.3 8-3v-6"/>'],
    ['Palm CLI', 'Generate modules, views and migrations, and run the dev server with tidy logs.', '<path d="m4 17 6-5-6-5"/><path d="M12 19h8"/>'],
];
?>

<section class="hero">
    <div>
        <span class="eyebrow">PHP framework</span>
        <h1>Build fast, secure PHP apps without a build step.</h1>
        <p class="lead"><?= htmlspecialchars($message ?? 'Routing, views, components and security in plain PHP. Edit a file, refresh, done.') ?></p>
        <div class="cluster">
            <a href="<?= App::route('/demo') ?>" class="btn btn-primary btn-lg">Explore components</a>
            <a href="<?= App::route('/users') ?>" class="btn btn-secondary btn-lg">See a CRUD example</a>
        </div>
    </div>

    <div class="code-window" aria-label="Example route">
        <div class="code-window-bar"><span>src/routes/web.php</span><span>PHP</span></div>
<pre><code><span class="c">// A page is one route and one view</span>
Route::<span class="k">get</span>('/hello', function () {
    Route::<span class="k">render</span>('home.hello', [
        'name' =&gt; 'Palm',
    ]);
});

<span class="c">// src/views/home/hello.palm.php</span>
&lt;h1&gt;Hello, &lt;?= htmlspecialchars($name) ?&gt;&lt;/h1&gt;</code></pre>
    </div>
</section>

<section class="section" aria-labelledby="start-title">
    <div class="section-header">
        <h2 id="start-title">Start here</h2>
        <p>Three files shape every page of this app.</p>
    </div>
    <ol class="steps">
        <li>
            <h3>Edit this page</h3>
            <p>Views are plain PHP with your data passed in.</p>
            <code>src/views/home/index.palm.php</code>
        </li>
        <li>
            <h3>Add a route</h3>
            <p>Map a URL to a view or a controller.</p>
            <code>src/routes/web.php</code>
        </li>
        <li>
            <h3>Change the layout</h3>
            <p>Header, navigation and footer for every page.</p>
            <code>src/layouts/main.php</code>
        </li>
    </ol>
</section>

<section class="section" aria-labelledby="features-title">
    <div class="section-header">
        <h2 id="features-title">What you get</h2>
        <p>Everything a small or large PHP site needs, without extra packages.</p>
    </div>
    <div class="grid">
        <?php foreach ($features as [$name, $text, $icon]): ?>
            <article class="feature">
                <span class="feature-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><?= $icon ?></svg>
                </span>
                <h3><?= htmlspecialchars($name) ?></h3>
                <p><?= htmlspecialchars($text) ?></p>
            </article>
        <?php endforeach; ?>
    </div>
</section>
