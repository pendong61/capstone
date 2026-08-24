<?php

function photo_upload_ready(): bool
{
    if (!is_dir(PHOTO_UPLOAD_DIR)) {
        return @mkdir(PHOTO_UPLOAD_DIR, 0775, true);
    }
    return is_writable(PHOTO_UPLOAD_DIR);
}

function handle_photo_upload(array $file, ?string $existingPhoto = null): array
{
    $result = ['photo' => $existingPhoto, 'errors' => []];

    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return $result;
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $result['errors'][] = match ($file['error']) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'The photo is larger than the size allowed by the server.',
            UPLOAD_ERR_PARTIAL => 'The photo was only partially uploaded. Please try again.',
            UPLOAD_ERR_NO_TMP_DIR, UPLOAD_ERR_CANT_WRITE => 'The server could not store the photo. Check the folder permissions.',
            default => 'The photo could not be uploaded.',
        };
        return $result;
    }

    if (!is_uploaded_file($file['tmp_name'])) {
        $result['errors'][] = 'The photo upload could not be verified.';
        return $result;
    }

    if ($file['size'] > MAX_PHOTO_SIZE) {
        $result['errors'][] = 'The photo must not be larger than ' . (int) (MAX_PHOTO_SIZE / 1048576) . ' MB.';
        return $result;
    }

    $imageInfo = @getimagesize($file['tmp_name']);
    if ($imageInfo === false || !isset(ALLOWED_PHOTO_TYPES[$imageInfo[2]])) {
        $result['errors'][] = 'Only JPG, PNG, GIF, and WEBP photos are accepted.';
        return $result;
    }

    if (!photo_upload_ready()) {
        $result['errors'][] = 'The upload folder is missing or not writable: uploads/residents';
        return $result;
    }

    $extension = ALLOWED_PHOTO_TYPES[$imageInfo[2]];
    $filename = 'resident_' . date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $extension;
    $destination = PHOTO_UPLOAD_DIR . DIRECTORY_SEPARATOR . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        $result['errors'][] = 'The photo could not be saved to the upload folder.';
        return $result;
    }

    @chmod($destination, 0644);
    delete_resident_photo($existingPhoto);
    $result['photo'] = $filename;

    return $result;
}

function delete_resident_photo(?string $photo): void
{
    if (empty($photo)) {
        return;
    }

    $safeName = basename($photo);
    $path = PHOTO_UPLOAD_DIR . DIRECTORY_SEPARATOR . $safeName;

    if (is_file($path)) {
        @unlink($path);
    }
}

function branding_upload_ready(): bool
{
    $directory = APP_ROOT . '/assets/img';

    if (!is_dir($directory)) {
        return @mkdir($directory, 0775, true);
    }

    return is_writable($directory);
}

function handle_branding_upload(array $file, string $baseName): array
{
    $result = ['saved' => null, 'errors' => []];

    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return $result;
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $result['errors'][] = 'The image could not be uploaded. Please try a smaller file.';
        return $result;
    }

    if (!is_uploaded_file($file['tmp_name'])) {
        $result['errors'][] = 'The image upload could not be verified.';
        return $result;
    }

    if ($file['size'] > MAX_BRANDING_SIZE) {
        $result['errors'][] = 'The image must not be larger than ' . (int) (MAX_BRANDING_SIZE / 1048576) . ' MB.';
        return $result;
    }

    $imageInfo = @getimagesize($file['tmp_name']);
    if ($imageInfo === false || !isset(ALLOWED_PHOTO_TYPES[$imageInfo[2]])) {
        $result['errors'][] = 'Only JPG, PNG, GIF, and WEBP images are accepted.';
        return $result;
    }

    if (!branding_upload_ready()) {
        $result['errors'][] = 'The image folder is missing or not writable: assets/img';
        return $result;
    }

    $directory = APP_ROOT . '/assets/img';

    foreach (scandir($directory) ?: [] as $entry) {
        if ($entry === '.' || $entry === '..') {
            continue;
        }
        if (stripos($entry, $baseName) === 0 && is_file($directory . '/' . $entry)) {
            @unlink($directory . '/' . $entry);
        }
    }

    $extension = ALLOWED_PHOTO_TYPES[$imageInfo[2]];
    $destination = $directory . DIRECTORY_SEPARATOR . $baseName . '.' . $extension;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        $result['errors'][] = 'The image could not be saved into assets/img.';
        return $result;
    }

    @chmod($destination, 0644);
    $result['saved'] = $baseName . '.' . $extension;

    return $result;
}

function announcement_upload_ready(): bool
{
    if (!is_dir(ANNOUNCEMENT_UPLOAD_DIR)) {
        return @mkdir(ANNOUNCEMENT_UPLOAD_DIR, 0775, true);
    }

    return is_writable(ANNOUNCEMENT_UPLOAD_DIR);
}

function handle_announcement_upload(array $file, ?string $existingImage = null): array
{
    $result = ['image' => $existingImage, 'errors' => []];

    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return $result;
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $result['errors'][] = match ($file['error']) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'The picture is larger than the size allowed by the server.',
            UPLOAD_ERR_PARTIAL => 'The picture was only partially uploaded. Please try again.',
            UPLOAD_ERR_NO_TMP_DIR, UPLOAD_ERR_CANT_WRITE => 'The server could not store the picture. Check the folder permissions.',
            default => 'The picture could not be uploaded.',
        };
        return $result;
    }

    if (!is_uploaded_file($file['tmp_name'])) {
        $result['errors'][] = 'The picture upload could not be verified.';
        return $result;
    }

    if ($file['size'] > MAX_ANNOUNCEMENT_IMAGE_SIZE) {
        $result['errors'][] = 'The picture must not be larger than ' . (int) (MAX_ANNOUNCEMENT_IMAGE_SIZE / 1048576) . ' MB.';
        return $result;
    }

    $imageInfo = @getimagesize($file['tmp_name']);
    if ($imageInfo === false || !isset(ALLOWED_PHOTO_TYPES[$imageInfo[2]])) {
        $result['errors'][] = 'Only JPG, PNG, GIF, and WEBP pictures are accepted.';
        return $result;
    }

    if (!announcement_upload_ready()) {
        $result['errors'][] = 'The upload folder is missing or not writable: uploads/announcements';
        return $result;
    }

    $extension = ALLOWED_PHOTO_TYPES[$imageInfo[2]];
    $filename = 'announcement_' . date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $extension;
    $destination = ANNOUNCEMENT_UPLOAD_DIR . DIRECTORY_SEPARATOR . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        $result['errors'][] = 'The picture could not be saved to the upload folder.';
        return $result;
    }

    @chmod($destination, 0644);
    delete_announcement_image($existingImage);
    $result['image'] = $filename;

    return $result;
}

function delete_announcement_image(?string $image): void
{
    if (empty($image)) {
        return;
    }

    $path = ANNOUNCEMENT_UPLOAD_DIR . DIRECTORY_SEPARATOR . basename($image);

    if (is_file($path)) {
        @unlink($path);
    }
}
