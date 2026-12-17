<?php

/** @phpstan-ignore-file */

require_once dirname(__DIR__, 3) . '/app/Palm/helpers.php';

$prefill = $prefill ?? ['name' => '', 'message' => ''];
$flashType = $flashType ?? 'success';
?>

<header class="page-header">
    <div>
        <span class="eyebrow">Contact</span>
        <h1>Get in touch</h1>
        <p class="lead">Questions, feature ideas or bug reports? Send a note and we will reply soon.</p>
    </div>
</header>

<div class="grid grid-2">
    <div class="panel">
        <?php if (!empty($flash)): ?>
            <div class="alert alert-<?= $flashType === 'danger' ? 'danger' : 'success' ?>" role="<?= $flashType === 'danger' ? 'alert' : 'status' ?>">
                <?= htmlspecialchars($flash) ?>
            </div>
        <?php endif; ?>

        <form action="/contact" method="post" novalidate>
            <?= csrf_field() ?>

            <div class="form-group">
                <label for="name">Your name</label>
                <input type="text" id="name" name="name" autocomplete="name" required
                       value="<?= htmlspecialchars($prefill['name'] ?? '') ?>" placeholder="Jane Doe">
            </div>

            <div class="form-group">
                <label for="message">Message</label>
                <textarea id="message" name="message" rows="6" required
                          placeholder="How can we help?"><?= htmlspecialchars($prefill['message'] ?? '') ?></textarea>
                <p class="form-help">Please include the steps to reproduce if this is a bug.</p>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Send message</button>
            </div>
        </form>
    </div>

    <aside class="panel panel-muted" aria-label="Other ways to reach us">
        <h2 class="panel-title">Other ways to reach us</h2>
        <dl class="meta-list">
            <dt>Response time</dt>
            <dd>Within two working days</dd>
            <dt>Bug reports</dt>
            <dd>Include your PHP version</dd>
            <dt>Security issues</dt>
            <dd>Please report them privately</dd>
        </dl>
    </aside>
</div>
