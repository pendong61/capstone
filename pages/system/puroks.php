<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
auth_require_admin();

$editing = null;
$errors = [];

if (is_post()) {
    if (!verify_csrf()) {
        $errors[] = 'Security token mismatch. Please reload the page and try again.';
    } else {
        $action = post_value('action');
        $purokId = post_int('purok_id');
        $data = [
            'purok_name'  => post_value('purok_name'),
            'sitio'       => null_if_blank(post_value('sitio')),
            'description' => null_if_blank(post_value('description')),
        ];

        if ($data['purok_name'] === '') {
            $errors[] = 'The purok name is required.';
        } elseif (purok_name_exists($pdo, $data['purok_name'], $purokId)) {
            $errors[] = 'The purok name is already registered.';
        }

        if (empty($errors)) {
            try {
                if ($action === 'update' && $purokId > 0) {
                    purok_update($pdo, $purokId, $data);
                    audit_log($pdo, 'Puroks', 'Update', 'Updated the purok ' . $data['purok_name'] . '.');
                    set_flash('success', 'The purok was updated successfully.');
                } else {
                    purok_create($pdo, $data);
                    audit_log($pdo, 'Puroks', 'Create', 'Created the purok ' . $data['purok_name'] . '.');
                    set_flash('success', 'The purok was created successfully.');
                }
                redirect('pages/system/puroks.php');
            } catch (PDOException $exception) {
                $errors[] = 'The purok could not be saved: ' . $exception->getMessage();
            }
        }
    }
}

if (get_value('action') === 'delete') {
    $purokId = get_int('id');
    if (!hash_equals(csrf_token(), get_value('token'))) {
        set_flash('danger', 'Security token mismatch. The delete request was blocked.');
        redirect('pages/system/puroks.php');
    }
    $purok = purok_find_by_id($pdo, $purokId);
    if ($purok !== null) {
        try {
            purok_delete($pdo, $purokId);
            audit_log($pdo, 'Puroks', 'Delete', 'Deleted the purok ' . $purok['purok_name'] . '.');
            set_flash('success', 'The purok was deleted. Its households are now unassigned.');
        } catch (PDOException $exception) {
            set_flash('danger', 'The purok could not be deleted: ' . $exception->getMessage());
        }
    }
    redirect('pages/system/puroks.php');
}

if (get_int('edit') > 0) {
    $editing = purok_find_by_id($pdo, get_int('edit'));
}

$puroks = purok_get_all($pdo);

$pageTitle = 'Purok Setup';
$pageCrumb = 'System Administration';
include APP_ROOT . '/templates/header.php';
?>

<div class="row g-3">
    <div class="col-lg-5">
        <div class="panel">
            <div class="panel-header">
                <div>
                    <h3><?= $editing ? 'Edit Purok' : 'Add New Purok' ?></h3>
                    <p>Puroks group the households of the barangay.</p>
                </div>
            </div>
            <div class="panel-body">
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
                    </div>
                <?php endif; ?>

                <form method="post" data-guard>
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="<?= $editing ? 'update' : 'create' ?>">
                    <input type="hidden" name="purok_id" value="<?= (int) ($editing['purok_id'] ?? 0) ?>">

                    <div class="mb-3">
                        <label class="form-label" for="purok_name">Purok name</label>
                        <input type="text" class="form-control" id="purok_name" name="purok_name" value="<?= e($editing['purok_name'] ?? '') ?>" maxlength="80" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="sitio">Sitio</label>
                        <input type="text" class="form-control" id="sitio" name="sitio" value="<?= e($editing['sitio'] ?? '') ?>" maxlength="80">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="description">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="3" maxlength="255"><?= e($editing['description'] ?? '') ?></textarea>
                    </div>
                    <div class="d-flex gap-2">
                        <button class="btn btn-primary" type="submit" data-loading="Saving"><?= $editing ? 'Update purok' : 'Add purok' ?></button>
                        <?php if ($editing): ?>
                            <a class="btn btn-outline-line" href="<?= e(url('pages/system/puroks.php')) ?>">Cancel</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="panel">
            <div class="panel-header">
                <div>
                    <h3>Registered Puroks</h3>
                    <p><?= format_number(count($puroks)) ?> purok(s) configured in the system.</p>
                </div>
            </div>
            <div class="table-wrapper">
                <table class="table-modern">
                    <thead><tr><th>Purok</th><th>Sitio</th><th>Households</th><th>Residents</th><th class="text-end">Actions</th></tr></thead>
                    <tbody>
                    <?php if (empty($puroks)): ?>
                        <tr><td colspan="5" class="text-center text-muted py-4">No purok has been configured yet.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($puroks as $purok): ?>
                        <tr>
                            <td>
                                <div class="name"><?= e($purok['purok_name']) ?></div>
                                <div class="meta text-muted small"><?= e($purok['description'] ?: 'No description') ?></div>
                            </td>
                            <td><?= e($purok['sitio'] ?: '-') ?></td>
                            <td><span class="badge-soft-info"><?= (int) $purok['household_count'] ?></span></td>
                            <td><span class="badge-soft-accent"><?= (int) $purok['resident_count'] ?></span></td>
                            <td class="text-end">
                                <div class="d-flex gap-1 justify-content-end">
                                    <a class="btn btn-outline-line btn-sm" href="?edit=<?= (int) $purok['purok_id'] ?>">Edit</a>
                                    <a class="btn btn-danger-soft btn-sm"
                                       href="?action=delete&amp;id=<?= (int) $purok['purok_id'] ?>&amp;token=<?= e(csrf_token()) ?>"
                                       data-confirm="Delete the purok <?= e($purok['purok_name']) ?>? Its households will be unassigned.">Delete</a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include APP_ROOT . '/templates/footer.php'; ?>
