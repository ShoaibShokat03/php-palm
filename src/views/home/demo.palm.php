<?php

/** @phpstan-ignore-file */

use Frontend\Palm\Breadcrumb;
use Frontend\Palm\FlashMessage;
use Frontend\Palm\FormBuilder;
use Frontend\Palm\Render;

require_once dirname(__DIR__, 3) . '/app/Palm/helpers.php';

$sections = [
    'buttons' => 'Buttons',
    'alerts' => 'Alerts',
    'badges' => 'Badges',
    'cards' => 'Cards',
    'forms' => 'Forms',
    'modal' => 'Modal',
    'feedback' => 'Spinners',
    'navigation' => 'Pagination & breadcrumb',
];

// Each example shows its output and the PHP call that produced it
$example = static function (string $code): string {
    return '<details class="example-code"><summary>Code</summary><pre><code>' . htmlspecialchars(trim($code)) . '</code></pre></details>';
};
?>

<header class="page-header">
    <div>
        <span class="eyebrow">UI components</span>
        <h1>Components</h1>
        <p class="lead">Every element below is rendered by PHP Palm's own builders: <code>Render::component()</code>, <code>FormBuilder</code>, <code>FlashMessage</code> and <code>Breadcrumb</code>. They all share the styles in <code>src/assets/palm.css</code>.</p>
    </div>
</header>

<div class="docs">
    <nav class="docs-nav" aria-label="Components">
        <?php foreach ($sections as $id => $label): ?>
            <a href="#<?= $id ?>"><?= htmlspecialchars($label) ?></a>
        <?php endforeach; ?>
    </nav>

    <div class="docs-body">
        <section id="buttons" class="panel">
            <h2 class="panel-title">Buttons</h2>
            <div class="cluster">
                <?php Render::component('Button', ['text' => 'Primary']); ?>
                <?php Render::component('Button', ['text' => 'Secondary', 'type' => 'secondary']); ?>
                <?php Render::component('Button', ['text' => 'Danger', 'type' => 'danger']); ?>
                <?php Render::component('Button', ['text' => 'Outline', 'type' => 'primary', 'outline' => true]); ?>
                <?php Render::component('Button', ['text' => 'Link', 'type' => 'link']); ?>
                <?php Render::component('Button', ['text' => 'Disabled', 'disabled' => true]); ?>
            </div>
            <div class="cluster mt-3">
                <?php Render::component('Button', ['text' => 'Small', 'size' => 'sm']); ?>
                <?php Render::component('Button', ['text' => 'Default']); ?>
                <?php Render::component('Button', ['text' => 'Large', 'size' => 'lg']); ?>
                <?php Render::component('Button', ['text' => 'As a link', 'type' => 'secondary', 'href' => '#buttons']); ?>
            </div>
            <?= $example("Render::component('Button', ['text' => 'Save']);\nRender::component('Button', ['text' => 'Delete', 'type' => 'danger', 'size' => 'sm']);\nRender::component('Button', ['text' => 'Docs', 'type' => 'primary', 'outline' => true, 'href' => '/docs']);") ?>
        </section>

        <section id="alerts" class="panel">
            <h2 class="panel-title">Alerts</h2>
            <?= FlashMessage::render('success') ?>
            <?php Render::component('Alert', ['type' => 'success', 'message' => 'Your changes were saved.']); ?>
            <?php Render::component('Alert', ['type' => 'info', 'message' => 'A new version is available.']); ?>
            <?php Render::component('Alert', ['type' => 'warning', 'message' => 'Your trial ends in 3 days.']); ?>
            <?php Render::component('Alert', ['type' => 'error', 'message' => 'We could not save your changes. Try again.', 'dismissible' => true]); ?>
            <?= $example("Render::component('Alert', ['type' => 'success', 'message' => 'Saved.']);\nRender::component('Alert', ['type' => 'error', 'message' => 'Failed.', 'dismissible' => true]);\n\n// Flash message for the next page\nFlashMessage::success('Saved.');\necho FlashMessage::render('success');") ?>
        </section>

        <section id="badges" class="panel">
            <h2 class="panel-title">Badges</h2>
            <div class="cluster">
                <?php Render::component('Badge', ['text' => 'Active', 'type' => 'success']); ?>
                <?php Render::component('Badge', ['text' => 'Pending', 'type' => 'warning']); ?>
                <?php Render::component('Badge', ['text' => 'Failed', 'type' => 'danger']); ?>
                <?php Render::component('Badge', ['text' => 'Beta', 'type' => 'info']); ?>
                <?php Render::component('Badge', ['text' => 'Draft', 'type' => 'secondary']); ?>
                <?php Render::component('Badge', ['text' => '12 new', 'type' => 'primary', 'pill' => true]); ?>
            </div>
            <?= $example("Render::component('Badge', ['text' => 'Active', 'type' => 'success']);\nRender::component('Badge', ['text' => '12 new', 'pill' => true]);") ?>
        </section>

        <section id="cards" class="panel">
            <h2 class="panel-title">Cards</h2>
            <div class="grid">
                <?php Render::component('Card', ['title' => 'Monthly report', 'subtitle' => 'Updated today'], [
                    'default' => '<p class="text-muted">Cards group related content. The body takes any HTML.</p>',
                    'footer' => '<a href="#cards" class="btn btn-secondary btn-sm">Open report</a>',
                ]); ?>
                <?php Render::component('Card', ['title' => 'Storage'], [
                    'default' => '<p class="mb-2"><strong>2.4 GB</strong> of 10 GB used</p><p class="text-muted text-small">Upgrade for more space.</p>',
                ]); ?>
            </div>
            <?= $example("Render::component('Card', ['title' => 'Report', 'subtitle' => 'Updated today'], [\n    'default' => '<p>Body HTML</p>',\n    'footer'  => '<a href=\"/report\" class=\"btn btn-secondary btn-sm\">Open</a>',\n]);") ?>
        </section>

        <section id="forms" class="panel">
            <h2 class="panel-title">Forms</h2>
            <p class="text-muted">Built with <code>FormBuilder</code>. Submit it empty to see validation errors.</p>
            <?php $form = new FormBuilder('/demo#forms', 'POST', ['novalidate' => 'novalidate']); ?>
            <?= $form->open() ?>
                <div class="form-row">
                    <?= $form->group('name', 'Full name', 'text', \Frontend\Palm\old('name'), ['placeholder' => 'Jane Doe', 'autocomplete' => 'name']) ?>
                    <?= $form->group('email', 'Email address', 'email', \Frontend\Palm\old('email'), ['placeholder' => 'jane@example.com', 'autocomplete' => 'email']) ?>
                </div>
                <div class="form-group">
                    <?= $form->label('plan', 'Plan') ?>
                    <?= $form->select('plan', ['free' => 'Free', 'team' => 'Team', 'business' => 'Business'], \Frontend\Palm\old('plan', 'team')) ?>
                </div>
                <?= $form->group('notes', 'Notes', 'textarea', \Frontend\Palm\old('notes'), ['rows' => 3, 'placeholder' => 'Anything we should know?']) ?>
                <div class="form-check">
                    <?= $form->checkbox('terms', '1', (bool)\Frontend\Palm\old('terms'), ['id' => 'terms']) ?>
                    <?= $form->label('terms', 'I agree to the terms') ?>
                </div>
                <div class="form-actions">
                    <?= $form->submit('Create account', ['class' => 'btn btn-primary']) ?>
                    <?= $form->button('Cancel', 'reset', ['class' => 'btn btn-secondary']) ?>
                </div>
            <?= $form->close() ?>
            <?= $example("\$form = new FormBuilder('/signup');\necho \$form->open();\necho \$form->group('name', 'Full name');\necho \$form->group('email', 'Email address', 'email');\necho \$form->submit('Create account', ['class' => 'btn btn-primary']);\necho \$form->close();") ?>
        </section>

        <section id="modal" class="panel">
            <h2 class="panel-title">Modal</h2>
            <p class="text-muted">Opens with <code>data-bs-toggle="modal"</code>. Closes with Escape, the close button or a click outside.</p>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#demo-modal">Open modal</button>
            <?php Render::component('Modal', ['id' => 'demo-modal', 'title' => 'Delete project?', 'centered' => true], [
                'body' => '<p class="mb-0">This removes the project and its files. You cannot undo this.</p>',
                'footer' => '<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button type="button" class="btn btn-danger" data-bs-dismiss="modal">Delete</button>',
            ]); ?>
            <?= $example("<button class=\"btn btn-primary\" data-bs-toggle=\"modal\" data-bs-target=\"#confirm\">Open</button>\n\nRender::component('Modal', ['id' => 'confirm', 'title' => 'Delete project?', 'centered' => true], [\n    'body'   => '<p>You cannot undo this.</p>',\n    'footer' => '<button class=\"btn btn-secondary\" data-bs-dismiss=\"modal\">Cancel</button>',\n]);\n\n// From JavaScript: PalmUI.openModal('confirm');") ?>
        </section>

        <section id="feedback" class="panel">
            <h2 class="panel-title">Spinners</h2>
            <div class="cluster">
                <?php Render::component('Spinner'); ?>
                <?php Render::component('Spinner', ['size' => 'sm']); ?>
                <?php Render::component('Spinner', ['type' => 'grow']); ?>
                <?php Render::component('Spinner', ['size' => 'sm', 'text' => 'Loading...']); ?>
            </div>
            <?= $example("Render::component('Spinner');\nRender::component('Spinner', ['size' => 'sm', 'text' => 'Loading...']);") ?>
        </section>

        <section id="navigation" class="panel">
            <h2 class="panel-title">Pagination &amp; breadcrumb</h2>
            <?php
            Breadcrumb::set([
                ['label' => 'Home', 'url' => '/'],
                ['label' => 'Projects', 'url' => '/demo#navigation'],
                ['label' => 'PHP Palm', 'url' => null],
            ]);
            echo Breadcrumb::render();
            ?>
            <?php Render::component('Pagination', ['meta' => ['total' => 128, 'page' => 3, 'per_page' => 10, 'last_page' => 13, 'from' => 21, 'to' => 30], 'options' => ['base_url' => '/demo']]); ?>
            <?= $example("Breadcrumb::add('Projects', '/projects');\nBreadcrumb::add('PHP Palm');\necho Breadcrumb::render();\n\nRender::component('Pagination', ['meta' => \$result['meta']]);") ?>
        </section>
    </div>
</div>
<?php
// Errors and old input are shown once
unset($_SESSION['_validation_errors'], $_SESSION['_old_input']);
