<?php

/** @phpstan-ignore-file */

$summary = $summary ?? [];
$recentFiles = $recentFiles ?? [];
$message = $message ?? null;
$labels = ['palm' => 'View cache', 'components' => 'Component cache', 'total' => 'Total'];
?>

<header class="page-header">
    <div>
        <span class="eyebrow">Developer tools</span>
        <h1>Cache</h1>
        <p class="lead">Compiled views and components. Only shown while <code>APP_DEBUG</code> is on or <code>APP_ENV</code> is local.</p>
    </div>
</header>

<?php if ($message): ?>
    <div class="alert alert-success" role="status"><?= htmlspecialchars($message) ?></div>
<?php endif; ?>

<?php if (!empty($summary)): ?>
    <div class="grid mb-3">
        <?php foreach ($summary as $key => $stats): ?>
            <?php if (!is_array($stats)) continue; ?>
            <div class="feature">
                <p class="text-muted text-small mb-2"><?= htmlspecialchars($labels[$key] ?? ucfirst((string)$key)) ?></p>
                <p class="mb-0" style="font-size:1.5rem;font-weight:650;letter-spacing:-.02em"><?= htmlspecialchars((string)($stats['human_size'] ?? '0 B')) ?></p>
                <p class="text-muted text-small mb-0">
                    <?= (int)($stats['file_count'] ?? 0) ?> file(s)
                    <?php if (!empty($stats['last_modified'])): ?>&middot; updated <?= htmlspecialchars((string)$stats['last_modified']) ?><?php endif; ?>
                </p>
                <?php if (isset($stats['writable']) && !$stats['writable']): ?>
                    <span class="badge bg-danger mt-3">Folder is not writable</span>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="panel">
    <h2 class="panel-title">Clear cache</h2>
    <p class="text-muted">Files are rebuilt on the next request.</p>
    <form action="/cache-clear" method="post" class="cluster">
        <?= csrf_field() ?>
        <input type="hidden" name="redirect" value="cache">
        <button type="submit" name="target" value="all" class="btn btn-primary">Clear all</button>
        <button type="submit" name="target" value="views" class="btn btn-secondary">Views only</button>
        <button type="submit" name="target" value="components" class="btn btn-secondary">Components only</button>
    </form>
</div>

<?php if (!empty($recentFiles)): ?>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr><th scope="col">File</th><th scope="col">Type</th><th scope="col">Size</th><th scope="col">Updated</th></tr>
            </thead>
            <tbody>
                <?php foreach ($recentFiles as $file): ?>
                    <?php $file = is_array($file) ? $file : ['name' => (string)$file]; ?>
                    <tr>
                        <td><code><?= htmlspecialchars((string)($file['name'] ?? '')) ?></code></td>
                        <td class="text-muted"><?= htmlspecialchars((string)($file['bucket'] ?? '')) ?></td>
                        <td class="text-muted"><?= htmlspecialchars((string)($file['human_size'] ?? '')) ?></td>
                        <td class="text-muted"><?= htmlspecialchars((string)($file['last_modified'] ?? '')) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
