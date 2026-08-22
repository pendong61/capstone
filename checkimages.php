<?php
require_once __DIR__ . '/includes/bootstrap.php';

$directory = APP_ROOT . '/assets/img';
$backgroundUrl = barangay_background_url();
$logoUrl = barangay_logo_url();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Image check</title>
    <style>
        body { font-family: "Segoe UI", Arial, sans-serif; background: #0b2038; color: #e6edf7; padding: 26px; }
        h1 { font-size: 1.2rem; margin: 0 0 6px; }
        p { color: #93a4bd; font-size: 0.9rem; margin: 0 0 18px; }
        .box { background: #101d30; border: 1px solid #223550; border-radius: 10px; padding: 16px 18px; margin-bottom: 14px; }
        .ok { color: #35c08a; font-weight: 700; }
        .bad { color: #f4776b; font-weight: 700; }
        table { border-collapse: collapse; width: 100%; font-size: 0.85rem; }
        th, td { text-align: left; padding: 7px 10px; border-bottom: 1px solid #223550; }
        th { color: #93a4bd; font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.1em; }
        code { background: #16253c; padding: 2px 6px; border-radius: 4px; }
        img { max-width: 320px; border: 1px solid #223550; border-radius: 8px; display: block; margin-top: 10px; }
    </style>
</head>
<body>

<h1>Image check</h1>
<p>This page reports what PHP actually finds inside the image folder. Delete this file once the images are working.</p>

<div class="box">
    <strong>Folder</strong><br>
    <code><?= e($directory) ?></code><br><br>
    Exists: <?= is_dir($directory) ? '<span class="ok">yes</span>' : '<span class="bad">no</span>' ?><br>
    Readable: <?= is_readable($directory) ? '<span class="ok">yes</span>' : '<span class="bad">no</span>' ?>
</div>

<div class="box">
    <strong>Files inside the folder</strong>
    <table>
        <tr><th>Real file name</th><th>Extension</th><th>Size</th></tr>
        <?php foreach (scandir($directory) ?: [] as $entry): ?>
            <?php if ($entry === '.' || $entry === '..') { continue; } ?>
            <tr>
                <td><code><?= e($entry) ?></code></td>
                <td><?= e(strtolower(pathinfo($entry, PATHINFO_EXTENSION))) ?></td>
                <td><?= e(number_format((int) @filesize($directory . '/' . $entry))) ?> bytes</td>
            </tr>
        <?php endforeach; ?>
    </table>
</div>

<div class="box">
    <strong>Background</strong><br>
    Resolved: <?= $backgroundUrl !== '' ? '<span class="ok">' . e($backgroundUrl) . '</span>' : '<span class="bad">not found</span>' ?>
    <?php if ($backgroundUrl !== ''): ?>
        <img src="<?= e($backgroundUrl) ?>" alt="Background test">
    <?php endif; ?>
</div>

<div class="box">
    <strong>Seal</strong><br>
    Resolved: <?= $logoUrl !== '' ? '<span class="ok">' . e($logoUrl) . '</span>' : '<span class="bad">not found</span>' ?>
    <?php if ($logoUrl !== ''): ?>
        <img src="<?= e($logoUrl) ?>" alt="Seal test">
    <?php endif; ?>
</div>

<div class="box">
    <strong>Base URL</strong><br>
    <code><?= e(BASE_URL) ?></code>
</div>

</body>
</html>
