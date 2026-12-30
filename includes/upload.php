<?php
/**
 * Safe image upload validation.
 * Allowed: JPEG, PNG, WebP. SVG uploads are intentionally rejected (stored-XSS risk).
 */
declare(strict_types=1);

/**
 * @return array{ok:bool,path:string,error:string}
 */
function handle_image_upload(string $field, string $existing = ''): array
{
    if (!isset($_FILES[$field]) || !is_array($_FILES[$field])) {
        return ['ok' => true, 'path' => $existing, 'error' => ''];
    }

    $file = $_FILES[$field];
    $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($error === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'path' => $existing, 'error' => ''];
    }
    if ($error !== UPLOAD_ERR_OK) {
        $messages = [
            UPLOAD_ERR_INI_SIZE => 'The image is larger than the server allows.',
            UPLOAD_ERR_FORM_SIZE => 'The image is larger than the form allows.',
            UPLOAD_ERR_PARTIAL => 'The image only partially uploaded. Please try again.',
            UPLOAD_ERR_NO_FILE => 'No image was selected.',
            UPLOAD_ERR_EXTENSION => 'The upload was stopped by a server extension.',
        ];
        return ['ok' => false, 'path' => $existing, 'error' => $messages[$error] ?? 'The image could not be uploaded.'];
    }

    $tmp = (string) ($file['tmp_name'] ?? '');
    $size = (int) ($file['size'] ?? 0);
    $maxBytes = (int) config('uploads.max_bytes', 3 * 1024 * 1024);
    if ($size <= 0 || $size > $maxBytes) {
        return ['ok' => false, 'path' => $existing, 'error' => 'Images must be smaller than ' . round($maxBytes / 1048576, 1) . ' MB.'];
    }
    if ($tmp === '' || !is_uploaded_file($tmp)) {
        return ['ok' => false, 'path' => $existing, 'error' => 'The upload could not be verified.'];
    }

    $allowed = (array) config('uploads.allowed_mimes', [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ]);

    $mime = '';
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo) {
            $mime = (string) finfo_file($finfo, $tmp);
            finfo_close($finfo);
        }
    }
    if ($mime === '') {
        $info = @getimagesize($tmp);
        $mime = is_array($info) ? (string) ($info['mime'] ?? '') : '';
    }

    if (!isset($allowed[$mime])) {
        return ['ok' => false, 'path' => $existing, 'error' => 'Only JPEG, PNG and WebP images are accepted.'];
    }

    $imageInfo = @getimagesize($tmp);
    if ($imageInfo === false || (int) $imageInfo[0] < 10 || (int) $imageInfo[1] < 10) {
        return ['ok' => false, 'path' => $existing, 'error' => 'The file is not a valid image.'];
    }
    if ((int) $imageInfo[0] > 8000 || (int) $imageInfo[1] > 8000) {
        return ['ok' => false, 'path' => $existing, 'error' => 'Image dimensions are too large (maximum 8000 × 8000 px).'];
    }

    $extension = $allowed[$mime];
    $relativeDir = 'assets/uploads/' . date('Y/m');
    $targetDir = ROOT_PATH . '/' . $relativeDir;
    if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
        return ['ok' => false, 'path' => $existing, 'error' => 'The upload directory is not writable.'];
    }

    $filename = bin2hex(random_bytes(12)) . '.' . $extension;
    $target = $targetDir . '/' . $filename;
    if (!move_uploaded_file($tmp, $target)) {
        return ['ok' => false, 'path' => $existing, 'error' => 'The image could not be saved.'];
    }
    @chmod($target, 0644);

    return ['ok' => true, 'path' => $relativeDir . '/' . $filename, 'error' => ''];
}

/** Validate a media path typed into an admin form. */
function clean_media_path(string $path): string
{
    $path = trim($path);
    if ($path === '') {
        return '';
    }
    if (preg_match('#^https://#i', $path) && valid_url($path)) {
        return $path;
    }
    $path = ltrim($path, '/');
    if (preg_match('#^assets/(img|uploads)/[A-Za-z0-9._/\-]+$#', $path) && !str_contains($path, '..')) {
        return $path;
    }
    return '';
}
