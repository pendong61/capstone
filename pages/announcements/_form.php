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
                    <h3>Announcement Details</h3>
                    <p>Published announcements appear on the front page of the system.</p>
                </div>
            </div>
            <div class="panel-body">
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label" for="title">Title</label>
                        <input type="text" class="form-control" id="title" name="title" value="<?= e($announcement['title']) ?>" maxlength="150" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="category">Category</label>
                        <select class="form-select" id="category" name="category" required>
                            <?php foreach (ANNOUNCEMENT_CATEGORY_OPTIONS as $option): ?>
                                <option value="<?= e($option) ?>" <?= $announcement['category'] === $option ? 'selected' : '' ?>><?= e($option) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="published_at">Publish date</label>
                        <input type="date" class="form-control" id="published_at" name="published_at" value="<?= e($announcement['published_at']) ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="status">Status</label>
                        <select class="form-select" id="status" name="status" required>
                            <?php foreach (ANNOUNCEMENT_STATUS_OPTIONS as $option): ?>
                                <option value="<?= e($option) ?>" <?= $announcement['status'] === $option ? 'selected' : '' ?>><?= e($option) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="body">Message</label>
                        <textarea class="form-control" id="body" name="body" rows="9" maxlength="4000" required><?= e($announcement['body']) ?></textarea>
                        <div class="form-text">Write the announcement the way it should be read by the residents.</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="panel">
            <div class="panel-header">
                <div>
                    <h3>Picture</h3>
                    <p>Optional. JPG, PNG, GIF, or WEBP up to <?= (int) (MAX_ANNOUNCEMENT_IMAGE_SIZE / 1048576) ?> MB.</p>
                </div>
            </div>
            <div class="panel-body">
                <?php $currentImage = announcement_image_url($announcement['image'] ?? null); ?>
                <div class="announcement-preview<?= $currentImage === '' ? ' empty' : '' ?>">
                    <?php if ($currentImage !== ''): ?>
                        <img src="<?= e($currentImage) ?>" alt="<?= e($announcement['title']) ?>">
                    <?php else: ?>
                        <span>No picture attached yet</span>
                    <?php endif; ?>
                </div>

                <label class="form-label mt-3" for="image">Upload a picture</label>
                <input type="file" class="form-control" id="image" name="image" accept="image/jpeg,image/png,image/gif,image/webp">

                <?php if ($currentImage !== ''): ?>
                    <div class="form-check mt-3">
                        <input class="form-check-input" type="checkbox" value="1" id="remove_image" name="remove_image">
                        <label class="form-check-label" for="remove_image">Remove the current picture</label>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="panel">
            <div class="panel-header">
                <div>
                    <h3>Where it appears</h3>
                    <p>How residents will see this post.</p>
                </div>
            </div>
            <div class="panel-body">
                <ul class="legend-list">
                    <li><span>Published</span><strong>Shown on the front page</strong></li>
                    <li><span>Draft</span><strong>Saved but hidden</strong></li>
                    <li><span>Future publish date</span><strong>Hidden until that day</strong></li>
                </ul>
            </div>
        </div>
    </div>
</div>

<div class="d-flex gap-2 mt-3 no-print">
    <button class="btn btn-primary" type="submit"><?= e($submitLabel) ?></button>
    <a class="btn btn-outline-line" href="<?= e(url('pages/announcements/index.php')) ?>">Cancel</a>
</div>
