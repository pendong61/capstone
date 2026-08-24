<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
auth_require_login();

$page = max(1, get_int('page', 1));
$perPage = 10;
$offset = ($page - 1) * $perPage;

$announcements = announcement_get_all($pdo, $perPage, $offset);
$totalRecords = announcement_count_all($pdo);
$totalPages = max(1, (int) ceil($totalRecords / $perPage));

$published = 0;
$drafts = 0;
$withPicture = 0;
foreach (announcement_get_all($pdo, 500, 0) as $row) {
    $row['status'] === 'Published' ? $published++ : $drafts++;
    if (!empty($row['image'])) {
        $withPicture++;
    }
}

$pageTitle = 'Barangay Announcements';
$pageCrumb = 'Announcements';
include APP_ROOT . '/templates/header.php';
?>

<div class="stat-grid">
    <div class="stat-tile">
        <div class="label">Total Posts</div>
        <div class="value"><?= format_number($totalRecords) ?></div>
        <div class="caption">Announcements in the registry</div>
    </div>
    <div class="stat-tile tone-success">
        <div class="label">Published</div>
        <div class="value"><?= format_number($published) ?></div>
        <div class="caption">Visible on the front page</div>
    </div>
    <div class="stat-tile tone-amber">
        <div class="label">Drafts</div>
        <div class="value"><?= format_number($drafts) ?></div>
        <div class="caption">Saved but not yet shown</div>
    </div>
    <div class="stat-tile tone-indigo">
        <div class="label">With Picture</div>
        <div class="value"><?= format_number($withPicture) ?></div>
        <div class="caption">Posts carrying an image</div>
    </div>
</div>

<div class="panel">
    <div class="panel-header">
        <div>
            <h3>Posted Announcements</h3>
            <p><?= format_number($totalRecords) ?> announcement(s) recorded by the barangay staff.</p>
        </div>
        <div class="d-flex gap-2 no-print">
            <a class="btn btn-outline-line btn-sm" href="<?= e(url('index.php#announcements')) ?>" target="_blank">View front page</a>
            <a class="btn btn-primary btn-sm" href="<?= e(url('pages/announcements/add.php')) ?>">New announcement</a>
        </div>
    </div>

    <div class="table-wrapper">
        <table class="table-modern">
            <thead>
            <tr>
                <th style="width: 90px;">Picture</th>
                <th>Announcement</th>
                <th>Category</th>
                <th>Publish date</th>
                <th>Status</th>
                <th>Posted by</th>
                <th class="text-end">Actions</th>
            </tr>
            </thead>
            <tbody>
            <?php if (empty($announcements)): ?>
                <tr>
                    <td colspan="7" class="text-center py-4 text-muted">No announcement has been posted yet.</td>
                </tr>
            <?php endif; ?>

            <?php foreach ($announcements as $row): ?>
                <?php $thumb = announcement_image_url($row['image']); ?>
                <tr>
                    <td>
                        <div class="announcement-thumb<?= $thumb === '' ? ' empty' : '' ?>">
                            <?php if ($thumb !== ''): ?>
                                <img src="<?= e($thumb) ?>" alt="<?= e($row['title']) ?>">
                            <?php endif; ?>
                        </div>
                    </td>
                    <td>
                        <div class="name"><?= e($row['title']) ?></div>
                        <div class="meta"><?= e(text_preview($row['body'], 90)) ?></div>
                    </td>
                    <td><span class="announcement-tag tone-<?= e(strtolower($row['category'])) ?>"><?= e($row['category']) ?></span></td>
                    <td><?= e(format_date($row['published_at'])) ?></td>
                    <td>
                        <span class="<?= $row['status'] === 'Published' ? 'badge-soft-success' : 'badge-soft-warning' ?>"><?= e($row['status']) ?></span>
                    </td>
                    <td><?= e($row['posted_by_name'] ?: 'Unknown') ?></td>
                    <td class="text-end">
                        <div class="d-flex gap-1 justify-content-end">
                            <a class="btn btn-outline-line btn-sm" href="<?= e(url('pages/announcements/edit.php?id=' . $row['announcement_id'])) ?>">Edit</a>
                            <a class="btn btn-danger-soft btn-sm"
                               href="<?= e(url('pages/announcements/delete.php?id=' . $row['announcement_id'] . '&token=' . csrf_token())) ?>"
                               data-confirm="Delete the announcement <?= e($row['title']) ?>? This cannot be undone.">Delete</a>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalPages > 1): ?>
        <div class="panel-body no-print">
            <nav>
                <ul class="pagination mb-0">
                    <?php for ($index = 1; $index <= $totalPages; $index++): ?>
                        <li class="page-item <?= $index === $page ? 'active' : '' ?>">
                            <a class="page-link" href="<?= e(url('pages/announcements/index.php?page=' . $index)) ?>"><?= $index ?></a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </nav>
        </div>
    <?php endif; ?>
</div>

<?php include APP_ROOT . '/templates/footer.php'; ?>
