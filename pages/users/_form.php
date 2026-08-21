<?php
if (!defined('APP_NAME')) {
    exit('Direct access is not allowed.');
}
?>
<div class="row g-3">
    <div class="col-lg-7">
        <div class="panel">
            <div class="panel-header">
                <div>
                    <h3>Account Information</h3>
                    <p>Accounts are used to sign in to the profiling system.</p>
                </div>
            </div>
            <div class="panel-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="full_name">Full name</label>
                        <input type="text" class="form-control" id="full_name" name="full_name" value="<?= e($user['full_name']) ?>" maxlength="120" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="position">Position</label>
                        <input type="text" class="form-control" id="position" name="position" value="<?= e($user['position']) ?>" maxlength="80" placeholder="Barangay Secretary">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="username">Username</label>
                        <input type="text" class="form-control" id="username" name="username" value="<?= e($user['username']) ?>" maxlength="50" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="contact_number">Contact number</label>
                        <input type="text" class="form-control" id="contact_number" name="contact_number" value="<?= e($user['contact_number']) ?>" maxlength="20">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="role">Role</label>
                        <select class="form-select" id="role" name="role" required>
                            <?php foreach (USER_ROLE_OPTIONS as $option): ?>
                                <option value="<?= e($option) ?>" <?= $user['role'] === $option ? 'selected' : '' ?>><?= e($option) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="status">Account status</label>
                        <select class="form-select" id="status" name="status" required>
                            <option value="Active" <?= $user['status'] === 'Active' ? 'selected' : '' ?>>Active</option>
                            <option value="Disabled" <?= $user['status'] === 'Disabled' ? 'selected' : '' ?>>Disabled</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label" for="password">Password</label>
                        <input type="password" class="form-control" id="password" name="password" <?= !empty($requirePassword) ? 'required' : '' ?>>
                        <?php if (empty($requirePassword)): ?>
                            <div class="form-text">Leave blank to keep the current password.</div>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="confirm_password">Confirm password</label>
                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" <?= !empty($requirePassword) ? 'required' : '' ?>>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="panel">
            <div class="panel-header"><div><h3>Account Policy</h3></div></div>
            <div class="panel-body">
                <ul class="legend-list mb-0">
                    <li><span>Minimum password length</span><strong>6 characters</strong></li>
                    <li><span>Password storage</span><strong>Bcrypt hashing</strong></li>
                    <li><span>Session timeout</span><strong><?= (int) (SESSION_TIMEOUT / 60) ?> minutes</strong></li>
                    <li><span>Administrator privileges</span><strong>Delete and maintain</strong></li>
                    <li><span>Encoder privileges</span><strong>Encode and report</strong></li>
                </ul>
            </div>
        </div>

        <div class="panel">
            <div class="panel-body d-grid gap-2">
                <button class="btn btn-primary" type="submit" data-loading="Saving"><?= e($submitLabel) ?></button>
                <a class="btn btn-outline-line" href="<?= e(url('pages/users/index.php')) ?>">Cancel</a>
            </div>
        </div>
    </div>
</div>
