<?php

/** @phpstan-ignore-file */

$code = (int)(http_response_code() ?: 500);
$heading = preg_replace('/^\d{3}\s*-\s*/', '', (string)($title ?? 'Something went wrong'));
$suggestions = array_slice(array_filter((array)($suggested_routes ?? []), 'is_string'), 0, 4);
?>
<div class="empty-state">
    <span class="empty-state-icon" aria-hidden="true">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9" /><path d="M12 8v5M12 16h.01" /></svg>
    </span>
    <h1><?= htmlspecialchars($heading) ?></h1>
    <p><?= htmlspecialchars($message ?? 'An unexpected error occurred. Please try again later.') ?></p>
    <p class="text-small text-muted">Error <?= (int)$code ?></p>
    <?php if ($suggestions): ?>
        <p class="text-small">Did you mean:
            <?php foreach ($suggestions as $i => $route): ?><?= $i ? ', ' : '' ?><a href="<?= htmlspecialchars($route) ?>"><?= htmlspecialchars($route) ?></a><?php endforeach; ?>
        </p>
    <?php endif; ?>
    <div class="cluster">
        <a href="/" class="btn btn-primary">Back to home</a>
        <button type="button" class="btn btn-secondary" onclick="history.back()">Go back</button>
    </div>
</div>
