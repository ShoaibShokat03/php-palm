<?php

/** @phpstan-ignore-file */

use App\Core\App;

// Version from composer.json, shown next to the install commands
$palmVersion = $version ?? null;
if ($palmVersion === null) {
    $composerFile = dirname(__DIR__, 3) . '/composer.json';
    $composerData = is_file($composerFile) ? json_decode((string)file_get_contents($composerFile), true) : null;
    $palmVersion = is_array($composerData) ? ($composerData['version'] ?? null) : null;
}

// Install commands: [tab id, tab label, lines]. Each line gets its own copy button.
$installTabs = [
    ['composer', 'Composer', [
        'composer create-project php-palm/project my-app',
        'cd my-app',
        'palm serve',
    ]],
    ['github', 'GitHub', [
        'git clone https://github.com/ShoaibShokat03/php-palm.git my-app',
        'cd my-app && composer install',
        'palm serve',
    ]],
];

$features = [
    ['Pages in plain PHP', 'A route and a view file. The HTML is ready for search engines on the first request.'],
    ['Fast navigation', 'Links swap the page without a reload, with prefetch and a background refresh.'],
    ['Security on from the start', 'CSRF on every form, escaped output, security headers, an admin-only API.'],
    ['Database when you need it', 'Starts without one. Set DATABASE_ENABLED=true for MySQL, migrations and seeders.'],
    ['Components', 'Alerts, buttons, cards, modals, tables and pagination in one shared style.'],
    ['Palm CLI', 'Generate modules, views and migrations. Run the dev server with readable logs.'],
];
?>

<section class="hero">
    <div class="hero-text">
        <p class="hero-meta">
            <?php if ($palmVersion): ?><span class="pill">v<?= htmlspecialchars($palmVersion) ?></span><?php endif; ?>
            <span>PHP 8.1+</span><span aria-hidden="true">&middot;</span><span>MIT</span>
        </p>
        <h1>A small PHP framework for real websites.</h1>
        <p class="lead"><?= htmlspecialchars($message ?? 'Routes, views, a CLI and security that is on from the start. No build step, and no database needed to begin.') ?></p>
        <div class="cluster hero-actions">
            <a href="<?= App::route('/about') ?>" class="btn btn-primary btn-lg">Learn more</a>
            <a href="https://github.com/ShoaibShokat03/php-palm" class="btn btn-secondary btn-lg" rel="external noopener" target="_blank">View on GitHub</a>
        </div>
    </div>

    <div class="install" data-tabs>
        <div class="install-head">
            <span class="install-title">Install</span>
            <div class="install-tabs" role="tablist" aria-label="Install method">
                <?php foreach ($installTabs as $i => [$id, $label]): ?>
                    <button type="button" role="tab" id="tab-<?= $id ?>" aria-controls="panel-<?= $id ?>" aria-selected="<?= $i === 0 ? 'true' : 'false' ?>"<?= $i === 0 ? '' : ' tabindex="-1"' ?>><?= htmlspecialchars($label) ?></button>
                <?php endforeach; ?>
            </div>
        </div>
        <?php foreach ($installTabs as $i => [$id, $label, $lines]): ?>
            <div class="install-panel" role="tabpanel" id="panel-<?= $id ?>" aria-labelledby="tab-<?= $id ?>"<?= $i === 0 ? '' : ' hidden' ?>>
                <ol class="cmd-list">
                    <?php foreach ($lines as $line): ?>
                        <li class="cmd">
                            <code><?= htmlspecialchars($line) ?></code>
                            <button type="button" class="copy-btn" data-copy="<?= htmlspecialchars($line) ?>" aria-label="Copy: <?= htmlspecialchars($line) ?>">Copy</button>
                        </li>
                    <?php endforeach; ?>
                </ol>
                <button type="button" class="copy-all" data-copy="<?= htmlspecialchars(implode("\n", $lines)) ?>">Copy all <?= count($lines) ?> lines</button>
            </div>
        <?php endforeach; ?>
        <p class="install-note">Then open the address it prints, usually <code>http://localhost:8000</code>.<br>
            <code>palm</code> works in Windows CMD. In PowerShell use <code>.\palm serve</code>, on macOS and Linux <code>php palm serve</code>.</p>
    </div>
</section>

<section class="section" aria-labelledby="start-title">
    <h2 id="start-title">Where things live</h2>
    <ul class="file-list">
        <li><code>src/routes/web.php</code><span>Every page URL and what it shows</span></li>
        <li><code>src/views/home/index.palm.php</code><span>This page. Plain PHP with your data</span></li>
        <li><code>src/layouts/main.php</code><span>Header, menu and footer around each page</span></li>
        <li><code>modules/</code><span>Your modules: model, service, controller (palm make module Name)</span></li>
    </ul>
</section>

<section class="section" aria-labelledby="features-title">
    <h2 id="features-title">What comes with it</h2>
    <dl class="feature-list">
        <?php foreach ($features as [$name, $text]): ?>
            <div>
                <dt><?= htmlspecialchars($name) ?></dt>
                <dd><?= htmlspecialchars($text) ?></dd>
            </div>
        <?php endforeach; ?>
    </dl>
</section>
