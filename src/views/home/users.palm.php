<?php

/** @phpstan-ignore-file */

use App\Core\App;
use Frontend\Palm\Render;

$search = (string)($_GET['search'] ?? '');
$roleFilter = (string)($_GET['role'] ?? '');
$sort = (string)($_GET['sort'] ?? '');
$order = (string)($_GET['order'] ?? 'desc');
$roles = ['admin' => 'Admin', 'manager' => 'Manager', 'editor' => 'Editor', 'user' => 'User', 'guest' => 'Guest'];

$sortLink = static function (string $column, string $label) use ($sort, $order): string {
    $active = $sort === $column;
    $next = $active && $order === 'asc' ? 'desc' : 'asc';
    $url = App::route('/users', array_merge($_GET, ['sort' => $column, 'order' => $next, 'page' => 1]));
    $arrow = $active ? ($order === 'asc' ? ' ↑' : ' ↓') : '';
    $aria = $active ? ' aria-sort="' . ($order === 'asc' ? 'ascending' : 'descending') . '"' : '';
    return '<a href="' . htmlspecialchars($url) . '"' . $aria . '>' . htmlspecialchars($label) . $arrow . '</a>';
};
?>

<header class="page-header">
    <div>
        <h1>Users</h1>
        <p class="lead">Search, sort, page, create, edit and delete: a complete module in <code>modules/Users</code>.</p>
    </div>
    <a href="<?= App::route('/users/create') ?>" class="btn btn-primary">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14" /></svg>
        New user
    </a>
</header>

<?php if (!empty($sampleData)): ?>
    <div class="alert alert-warning" role="status">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><ellipse cx="12" cy="5" rx="8" ry="3" /><path d="M4 5v14c0 1.7 3.6 3 8 3s8-1.3 8-3V5" /></svg>
        <div>
            <?php if (($notice ?? null) === 'readonly'): ?><strong>Not saved.</strong> <?php endif; ?>
            The database is off, so these are sample users from <code>database/data/users.json</code> and cannot be changed.
            To use a real database, set <code>DATABASE_ENABLED=true</code> in <code>config/.env</code> and run <code>php app/scripts/palm.php setup</code>.
        </div>
    </div>
<?php endif; ?>

<div class="table-wrap">
    <form method="GET" action="<?= App::route('/users') ?>" class="table-toolbar" role="search">
        <div class="cluster">
            <div class="input-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7" /><path d="m20 20-3.5-3.5" /></svg>
                <label for="user-search" class="visually-hidden">Search users</label>
                <input type="search" id="user-search" name="search" placeholder="Search name or email" value="<?= htmlspecialchars($search) ?>">
            </div>
            <label for="user-role" class="visually-hidden">Role</label>
            <select id="user-role" name="role" onchange="this.form.submit()" style="width:auto">
                <option value="">All roles</option>
                <?php foreach ($roles as $value => $label): ?>
                    <option value="<?= $value ?>"<?= $roleFilter === $value ? ' selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-secondary">Search</button>
            <?php if ($search !== '' || $roleFilter !== ''): ?>
                <a href="<?= App::route('/users') ?>" class="btn btn-ghost">Clear</a>
            <?php endif; ?>
        </div>
        <span class="text-muted text-small"><?= number_format((int)($meta['total'] ?? 0)) ?> users</span>
        <?php if (isset($_GET['per_page'])): ?>
            <input type="hidden" name="per_page" value="<?= (int)$_GET['per_page'] ?>">
        <?php endif; ?>
    </form>

    <?php if (empty($users)): ?>
        <div class="empty-state">
            <span class="empty-state-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" /><circle cx="9" cy="7" r="4" /><path d="M22 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8" /></svg>
            </span>
            <h3>No users found</h3>
            <p>Try another search or clear the filters.</p>
        </div>
    <?php else: ?>
        <table class="table table-list">
            <thead>
                <tr>
                    <th class="col-narrow" scope="col">#</th>
                    <th scope="col"><?= $sortLink('name', 'Name') ?></th>
                    <th scope="col"><?= $sortLink('email', 'Email') ?></th>
                    <th scope="col">Role</th>
                    <th class="col-narrow text-end" scope="col"><span class="visually-hidden">Actions</span></th>
                </tr>
            </thead>
            <tbody>
                <?php $row = (int)($meta['from'] ?? 1) - 1; ?>
                <?php foreach ($users as $user): $row++; ?>
                    <?php
                    $role = (string)($user['role'] ?? 'user');
                    $name = (string)($user['name'] ?? 'Unknown');
                    ?>
                    <tr>
                        <td class="text-muted cell-num"><?= $row ?></td>
                        <td class="cell-main">
                            <div class="identity">
                                <span class="avatar" aria-hidden="true"><?= htmlspecialchars(mb_strtoupper(mb_substr($name, 0, 1))) ?></span>
                                <span class="identity-name"><?= htmlspecialchars($name) ?></span>
                            </div>
                        </td>
                        <td class="text-muted cell-sub"><?= htmlspecialchars((string)($user['email'] ?? '-')) ?></td>
                        <td class="cell-tag"><span class="status-badge status-<?= htmlspecialchars($role) ?>"><?= htmlspecialchars(ucfirst($role)) ?></span></td>
                        <td class="text-end cell-actions">
                            <div class="cluster" style="gap:.25rem;flex-wrap:nowrap;justify-content:flex-end">
                                <a href="<?= App::route('/users/' . $user['id'] . '/edit') ?>" class="btn btn-ghost btn-icon btn-sm" title="Edit" aria-label="Edit <?= htmlspecialchars($name) ?>">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9" /><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z" /></svg>
                                </a>
                                <button type="button" class="btn btn-ghost btn-icon btn-sm" title="Delete" aria-label="Delete <?= htmlspecialchars($name) ?>"
                                        data-bs-toggle="modal" data-bs-target="#delete-user"
                                        data-modal-action="<?= App::route('/users/' . $user['id'] . '/delete') ?>"
                                        data-modal-text="<?= htmlspecialchars($name) ?>" style="color:var(--danger-text)">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6" /></svg>
                                </button>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <?php if (isset($meta)): ?>
            <div class="table-footer">
                <?php Render::component('Pagination', ['meta' => $meta]); ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<div class="modal" id="delete-user" tabindex="-1" aria-labelledby="delete-user-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <form class="modal-content" method="POST" action="">
            <div class="modal-header">
                <h2 class="modal-title" id="delete-user-title">Delete user?</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="mb-0"><strong data-modal-text></strong> will be removed. You cannot undo this.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-danger">Delete</button>
            </div>
        </form>
    </div>
</div>
