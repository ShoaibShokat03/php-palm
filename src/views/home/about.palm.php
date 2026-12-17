<?php

/** @phpstan-ignore-file */

use App\Core\App;

$features = [
    ['SEO-first rendering', 'Every page is complete HTML from the server, with meta tags set per route.'],
    ['Clean routing', 'Groups, prefixes, middleware, resource routes and route names.'],
    ['Form helpers', 'FormBuilder, validation helpers and CSRF fields added for you.'],
    ['Reusable components', 'Render::component() for alerts, buttons, cards, modals and more.'],
    ['Built-in security', 'CSRF, XSS escaping, security headers, rate limits and a protected API.'],
    ['Performance', 'Route and view caching, early head flushing and compressed responses.'],
];
?>

<header class="page-header">
    <div>
        <span class="eyebrow">About</span>
        <h1>A PHP framework that stays out of your way</h1>
        <p class="lead">PHP Palm lets you build complete web apps with familiar PHP views. Pages are server-rendered with clean routing, so there is nothing to compile.</p>
    </div>
</header>

<div class="grid">
    <?php foreach ($features as [$name, $text]): ?>
        <article class="feature">
            <span class="feature-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 5 5L20 7" /></svg>
            </span>
            <h3><?= htmlspecialchars($name) ?></h3>
            <p><?= htmlspecialchars($text) ?></p>
        </article>
    <?php endforeach; ?>
</div>

<section class="section">
    <div class="panel">
        <h2 class="panel-title">Why PHP Palm?</h2>
        <p class="text-muted">PHP Palm is for developers who want a modern, fast and secure framework without JavaScript build tools. Everything is server-rendered, friendly to search engines and easy to read a year from now.</p>
        <div class="cluster mt-3">
            <a href="<?= App::route('/demo') ?>" class="btn btn-primary">See the components</a>
            <a href="<?= App::route('/contact') ?>" class="btn btn-secondary">Get in touch</a>
        </div>
    </div>
</section>
