<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
auth_require_admin();

$search = get_value('search');
$users = user_get_all($pdo, $search);

$pageTitle = 'User Accounts';
$pageCrumb = 'System Administration';
include APP_ROOT . '/templates/header.php';
?>

<div class="panel">
    <div class="panel-header">
        <div>
            <h3>System Users</h3>
            <p><?= format_number(count($users)) ?> account(s) registered. Only administrators can manage accounts.</p>
        </div>
        <a class="btn btn-primary btn-sm" href="<?= e(url('pages/users/add.php')) ?>">Add user account</a>
    </div>

    <div class="panel-body tight">
        <form method="get" class="filter-bar mb-3">
            <div>
                <label class="form-label" for="search">Search</label>
                <input type="search" class="form-control" id="search" name="search" value="<?= e($search) ?>" placeholder="Username, full name, or position">
            </div>
            <div class="d-flex gap-2">
                <button class="btn btn-dark-soft w-100" type="submit">Search</button>
                <a class="btn btn-outline-line" href="<?= e(url('pages/users/index.php')) ?>">Reset</a>
            </div>
        </form>
    </div>

    <div class="table-wrapper">
        <table class="table-modern">
            <thead>
            <tr><th>User</th><th>Username</th><th>Role</th><th>Status</th><th>Last sign in</th><th class="text-end">Actions</th></tr>
            </thead>
            <tbody>
            <?php foreach ($users as $user): ?>
                <tr>
                    <td>
                        <div class="person-cell">
                            <div class="person-avatar male"><?= e(strtoupper(substr($user['full_name'], 0, 2))) ?></div>
                            <div>
                                <div class="name"><?= e($user['full_name']) ?></div>
                                <div class="meta"><?= e($user['position'] ?: 'No position encoded') ?></div>
                            </div>
                        </div>
                    </td>
                    <td><?= e($user['username']) ?></td>
                    <td><span class="<?= $user['role'] === 'Admin' ? 'badge-soft-accent' : 'badge-soft-info' ?>"><?= e($user['role']) ?></span></td>
                    <td><span class="<?= e(status_badge_class($user['status'])) ?>"><?= e($user['status']) ?></span></td>
                    <td><?= e($user['last_login'] ? format_date($user['last_login'], 'M j, Y g:i A') : 'Never') ?></td>
                    <td class="text-end">
                        <div class="d-flex gap-1 justify-content-end">
                            <a class="btn btn-outline-line btn-sm" href="<?= e(url('pages/users/edit.php?id=' . $user['user_id'])) ?>">Edit</a>
                            <?php if ((int) $user['user_id'] !== auth_id()): ?>
                                <a class="btn btn-danger-soft btn-sm"
                                   href="<?= e(url('pages/users/delete.php?id=' . $user['user_id'] . '&token=' . csrf_token())) ?>"
                                   data-confirm="Delete the account of <?= e($user['full_name']) ?>?">Delete</a>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="panel">
    <div class="panel-header"><div><h3>Role Permissions</h3><p>Access control enforced by the system.</p></div></div>
    <div class="panel-body">
        <div class="table-wrapper">
            <table class="table-modern">
                <thead><tr><th>Module</th><th>Administrator</th><th>Encoder</th></tr></thead>
                <tbody>
                <tr><td>Resident and household registration</td><td>Full access</td><td>Full access</td></tr>
                <tr><td>Relationship encoding</td><td>Full access</td><td>Full access</td></tr>
                <tr><td>Family tree and analysis</td><td>Full access</td><td>Full access</td></tr>
                <tr><td>Reports and statistics</td><td>Full access</td><td>Full access</td></tr>
                <tr><td>Deleting records</td><td>Allowed</td><td>Not allowed</td></tr>
                <tr><td>User account management</td><td>Allowed</td><td>Not allowed</td></tr>
                <tr><td>Purok setup and maintenance</td><td>Allowed</td><td>Not allowed</td></tr>
                <tr><td>Audit trail and backup</td><td>Allowed</td><td>Not allowed</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include APP_ROOT . '/templates/footer.php'; ?>
