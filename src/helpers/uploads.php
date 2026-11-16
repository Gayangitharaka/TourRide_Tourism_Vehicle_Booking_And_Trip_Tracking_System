<?php
/**
 * Store and remove images uploaded from the transport officer forms.
 */

function store_upload(array $file, string $folder): ?string
{
    $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($error === UPLOAD_ERR_NO_FILE || ($file['name'] ?? '') === '') {
        return null;
    }
    if ($error !== UPLOAD_ERR_OK) {
        throw new RuntimeException('The image could not be uploaded. Please try again.');
    }
    if ((int) ($file['size'] ?? 0) > 5 * 1024 * 1024) {
        throw new RuntimeException('Image must be 5MB or smaller.');
    }
    if (!is_uploaded_file((string) ($file['tmp_name'] ?? ''))) {
        throw new RuntimeException('The image could not be uploaded. Please try again.');
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file((string) $file['tmp_name']);
    $extensions = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    if (!isset($extensions[$mime]) || !in_array($folder, ['vehicles', 'drivers'], true)) {
        throw new RuntimeException('Use a JPG, PNG, or WebP image.');
    }

    $directory = dirname(__DIR__, 2) . '/public/uploads/' . $folder;
    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
        throw new RuntimeException('The image could not be stored.');
    }

    $relative = 'uploads/' . $folder . '/' . bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
    $destination = dirname(__DIR__, 2) . '/public/' . $relative;
    if (!move_uploaded_file((string) $file['tmp_name'], $destination)) {
        throw new RuntimeException('The image could not be stored.');
    }

    return $relative;
}

function remove_upload(?string $relative): void
{
    if ($relative === null || !preg_match('#^uploads/(vehicles|drivers)/[a-f0-9]{32}\.(jpg|png|webp)$#', $relative)) {
        return;
    }
    $path = dirname(__DIR__, 2) . '/public/' . $relative;
    if (is_file($path)) {
        unlink($path);
    }
}

function upload_url(?string $relative): string
{
    if ($relative === null || $relative === '') {
        return '';
    }

    return BASE_URL . '/' . ltrim($relative, '/');
}
