<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
auth_require_admin();

if (get_value('action') === 'backup') {
    if (!hash_equals(csrf_token(), get_value('token'))) {
        set_flash('danger', 'Security token mismatch. The backup request was blocked.');
        redirect('pages/system/maintenance.php');
    }

    $sql = backup_generate_sql($pdo);
    audit_log($pdo, 'Maintenance', 'Backup', 'Downloaded a full database backup.');

    header('Content-Type: application/sql; charset=utf-8');
    header('Content-Disposition: attachment; filename=capstone_backup_' . date('Y_m_d_His') . '.sql');
    header('Content-Length: ' . strlen($sql));
    echo $sql;
    exit;
}

$errors = [];

if (is_post()) {
    if (!verify_csrf()) {
        $errors[] = 'Security token mismatch. Please reload the page and try again.';
    } else {
        $action = post_value('action');

        if ($action === 'settings') {
            $settings = [
                'barangay_name'     => post_value('barangay_name'),
                'city_name'         => post_value('city_name'),
                'province_name'     => post_value('province_name'),
                'region_name'       => post_value('region_name'),
                'barangay_captain'  => post_value('barangay_captain'),
                'system_title'      => post_value('system_title'),
            ];

            foreach ($settings as $key => $value) {
                if ($value !== '') {
                    settings_save($pdo, $key, $value);
                }
            }

            audit_log($pdo, 'Maintenance', 'Update', 'Updated the system settings of the barangay profile.');
            set_flash('success', 'The system settings were updated.');
            redirect('pages/system/maintenance.php');
        }

        if ($action === 'branding') {
            $backgroundUpload = handle_branding_upload($_FILES['background_image'] ?? [], 'barangay-bg');
            $logoUpload = handle_branding_upload($_FILES['logo_image'] ?? [], 'barangay-logo');
            $errors = array_merge($errors, $backgroundUpload['errors'], $logoUpload['errors']);

            $saved = array_filter([$backgroundUpload['saved'], $logoUpload['saved']]);

            if (empty($errors) && empty($saved)) {
                $errors[] = 'Please choose at least one image before saving.';
            }

            if (empty($errors)) {
                audit_log($pdo, 'Maintenance', 'Update', 'Uploaded barangay branding images: ' . implode(', ', $saved) . '.');
                set_flash('success', 'The barangay images were uploaded successfully.');
                redirect('pages/system/maintenance.php');
            }
        }

        if ($action === 'clear_logs') {
            $beforeDate = post_value('before_date');
            if ($beforeDate === '' || date_create($beforeDate) === false) {
                $errors[] = 'Please provide a valid cut off date.';
            } else {
                $deleted = audit_log_clear($pdo, $beforeDate);
                audit_log($pdo, 'Maintenance', 'Cleanup', 'Removed ' . $deleted . ' audit record(s) older than ' . $beforeDate . '.');
                set_flash('success', $deleted . ' audit record(s) were removed.');
                redirect('pages/system/maintenance.php');
            }
        }
    }
}

$settings = settings_get_all($pdo);
$tableSummary = backup_table_summary($pdo);
$currentBackground = barangay_background_url();
$currentLogo = barangay_logo_url();

$pageTitle = 'System Maintenance';
$pageCrumb = 'System Administration';
include APP_ROOT . '/templates/header.php';
?>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
        <ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="panel">
            <div class="panel-header">
                <div>
                    <h3>Barangay Profile Settings</h3>
                    <p>These values appear on the printed reports of the system.</p>
                </div>
            </div>
            <div class="panel-body">
                <form method="post" data-guard>
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="settings">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="barangay_name">Barangay name</label>
                            <input type="text" class="form-control" id="barangay_name" name="barangay_name" value="<?= e($settings['barangay_name'] ?? '') ?>" maxlength="120">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="city_name">City or municipality</label>
                            <input type="text" class="form-control" id="city_name" name="city_name" value="<?= e($settings['city_name'] ?? '') ?>" maxlength="120">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="province_name">Province</label>
                            <input type="text" class="form-control" id="province_name" name="province_name" value="<?= e($settings['province_name'] ?? '') ?>" maxlength="120">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="region_name">Republic heading</label>
                            <input type="text" class="form-control" id="region_name" name="region_name" value="<?= e($settings['region_name'] ?? '') ?>" maxlength="120">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="barangay_captain">Punong barangay</label>
                            <input type="text" class="form-control" id="barangay_captain" name="barangay_captain" value="<?= e($settings['barangay_captain'] ?? '') ?>" maxlength="120">
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="system_title">System title</label>
                            <input type="text" class="form-control" id="system_title" name="system_title" value="<?= e($settings['system_title'] ?? '') ?>" maxlength="150">
                        </div>
                        <div class="col-12">
                            <button class="btn btn-primary" type="submit" data-loading="Saving">Save settings</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="panel">
            <div class="panel-header">
                <div>
                    <h3>Barangay Images</h3>
                    <p>The background photograph and the official seal shown on the sign in page.</p>
                </div>
            </div>
            <div class="panel-body">
                <form method="post" enctype="multipart/form-data" data-guard>
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="branding">

                    <div class="row g-4">
                        <div class="col-md-6">
                            <label class="form-label" for="background_image">Background photograph</label>
                            <div class="branding-preview">
                                <?php if ($currentBackground !== ''): ?>
                                    <img src="<?= e($currentBackground) ?>" alt="Current background">
                                <?php else: ?>
                                    <span>No image uploaded yet</span>
                                <?php endif; ?>
                            </div>
                            <input type="file" class="form-control mt-2" id="background_image" name="background_image" accept="image/jpeg,image/png,image/gif,image/webp">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label" for="logo_image">Barangay seal</label>
                            <div class="branding-preview seal">
                                <?php if ($currentLogo !== ''): ?>
                                    <img src="<?= e($currentLogo) ?>" alt="Current seal">
                                <?php else: ?>
                                    <span>No image uploaded yet</span>
                                <?php endif; ?>
                            </div>
                            <input type="file" class="form-control mt-2" id="logo_image" name="logo_image" accept="image/jpeg,image/png,image/gif,image/webp">
                        </div>

                        <div class="col-12">
                            <div class="form-text mb-3">
                                JPG, PNG, GIF, or WEBP up to <?= (int) (MAX_BRANDING_SIZE / 1048576) ?> MB. The system renames and
                                stores the files for you, so the file name on your computer does not matter.
                            </div>
                            <button class="btn btn-primary" type="submit" data-loading="Uploading">Upload images</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="panel">
            <div class="panel-header">
                <div>
                    <h3>Audit Log Cleanup</h3>
                    <p>Remove old activity records to keep the audit table compact.</p>
                </div>
            </div>
            <div class="panel-body">
                <form method="post" class="row g-3 align-items-end" data-guard>
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="clear_logs">
                    <div class="col-md-6">
                        <label class="form-label" for="before_date">Delete records logged before</label>
                        <input type="date" class="form-control" id="before_date" name="before_date" value="<?= e(date('Y-m-d', strtotime('-6 months'))) ?>" required>
                    </div>
                    <div class="col-md-6">
                        <button class="btn btn-danger-soft" type="submit" data-confirm="Delete the audit records older than the selected date?">Clean audit trail</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="panel">
            <div class="panel-header">
                <div>
                    <h3>Database Backup</h3>
                    <p>Download a complete SQL dump of the Capstone database.</p>
                </div>
            </div>
            <div class="panel-body">
                <p class="small text-muted">
                    The generated file contains the table structures and all the records. It can be restored through
                    phpMyAdmin using the Import tab.
                </p>
                <a class="btn btn-primary" href="?action=backup&amp;token=<?= e(csrf_token()) ?>">Download backup file</a>
            </div>
        </div>

        <div class="panel">
            <div class="panel-header"><div><h3>Database Content</h3></div></div>
            <div class="table-wrapper">
                <table class="table-modern">
                    <thead><tr><th>Table</th><th>Records</th></tr></thead>
                    <tbody>
                    <?php foreach ($tableSummary as $table): ?>
                        <tr><td><?= e($table['table']) ?></td><td><?= format_number($table['rows']) ?></td></tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="panel">
            <div class="panel-header"><div><h3>System Information</h3></div></div>
            <div class="panel-body">
                <ul class="legend-list mb-0">
                    <li><span>Application version</span><strong><?= e(APP_VERSION) ?></strong></li>
                    <li><span>PHP version</span><strong><?= e(PHP_VERSION) ?></strong></li>
                    <li><span>Database name</span><strong><?= e(DB_NAME) ?></strong></li>
                    <li><span>Database host</span><strong><?= e(DB_HOST) ?></strong></li>
                    <li><span>Server time</span><strong><?= e(date('M j, Y g:i A')) ?></strong></li>
                    <li><span>Session timeout</span><strong><?= (int) (SESSION_TIMEOUT / 60) ?> minutes</strong></li>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php include APP_ROOT . '/templates/footer.php'; ?>
