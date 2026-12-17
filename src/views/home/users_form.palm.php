<?php

/** @phpstan-ignore-file */
/** @var array $user */
/** @var bool $isEdit */
/** @var string $title */

use App\Core\App;
use App\Modules\Users\Service as UsersService;

$readOnly = class_exists(UsersService::class) && method_exists(UsersService::class, 'usesSampleData') && UsersService::usesSampleData();
$currentRole = (string)($user['role'] ?? 'user');
$roles = ['user' => 'User', 'editor' => 'Editor', 'manager' => 'Manager', 'admin' => 'Admin', 'guest' => 'Guest'];
?>

<nav aria-label="Breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= App::route('/users') ?>">Users</a></li>
        <li class="breadcrumb-item active" aria-current="page"><?= $isEdit ? 'Edit' : 'New user' ?></li>
    </ol>
</nav>

<header class="page-header">
    <div>
        <h1><?= htmlspecialchars($title ?? ($isEdit ? 'Edit user' : 'New user')) ?></h1>
        <p class="lead"><?= $isEdit ? 'Update this user\'s details and role.' : 'Add a new user and choose their role.' ?></p>
    </div>
</header>

<div class="panel" style="max-width:640px">
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger" role="alert"><?= htmlspecialchars($error) ?></div>
    <?php elseif ($readOnly): ?>
        <div class="alert alert-warning" role="status">The database is off, so changes here will not be saved.</div>
    <?php endif; ?>

    <form method="POST" action="<?= $isEdit ? App::route('/users/' . $user['id'] . '/update') : App::route('/users') ?>">
        <div class="form-group">
            <label for="name">Full name</label>
            <input type="text" id="name" name="name" value="<?= htmlspecialchars((string)($user['name'] ?? '')) ?>" required autocomplete="name" placeholder="Jane Doe">
        </div>

        <div class="form-group">
            <label for="email">Email address</label>
            <input type="email" id="email" name="email" value="<?= htmlspecialchars((string)($user['email'] ?? '')) ?>" required autocomplete="email" placeholder="jane@example.com">
        </div>

        <div class="form-group">
            <label for="role">Role</label>
            <select id="role" name="role" aria-describedby="role-help">
                <?php foreach ($roles as $value => $label): ?>
                    <option value="<?= $value ?>"<?= $currentRole === $value ? ' selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
            </select>
            <p class="form-help" id="role-help">Admins can manage every part of the app.</p>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Save changes' : 'Create user' ?></button>
            <a href="<?= App::route('/users') ?>" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>
