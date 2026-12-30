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

/* -------------------------------------------------------------------------
 * Episode video uploads (MP4, M4V, WebM, OGV, MOV)
 * ---------------------------------------------------------------------- */

/** Convert a php.ini shorthand size such as "512M" or "2G" to bytes. */
function ini_size_bytes(string $value): int
{
    $value = trim($value);
    if ($value === '') {
        return 0;
    }
    $unit = strtolower(substr($value, -1));
    $number = (float) $value;
    return (int) match ($unit) {
        'g' => $number * 1073741824,
        'm' => $number * 1048576,
        'k' => $number * 1024,
        default => $number,
    };
}

/** Human-readable file size (e.g. "48.2 MB"). */
function format_bytes(int $bytes): string
{
    if ($bytes >= 1073741824) {
        return round($bytes / 1073741824, 2) . ' GB';
    }
    if ($bytes >= 1048576) {
        return round($bytes / 1048576, 1) . ' MB';
    }
    if ($bytes >= 1024) {
        return round($bytes / 1024) . ' KB';
    }
    return $bytes . ' B';
}

/**
 * Largest video upload this server will accept, in bytes (0 when unknown).
 * Combines the app limit with PHP's upload_max_filesize and post_max_size so
 * the admin form can show the real ceiling before a big file is sent.
 */
function video_upload_limit(): int
{
    $limits = [];
    $configured = (int) config('uploads.video_max_bytes', 1024 * 1024 * 1024);
    if ($configured > 0) {
        $limits[] = $configured;
    }
    foreach (['upload_max_filesize', 'post_max_size'] as $key) {
        $value = ini_size_bytes((string) ini_get($key));
        if ($value > 0) {
            $limits[] = $value;
        }
    }
    return $limits ? min($limits) : 0;
}

/** @return array<string,string> allowed video MIME => stored extension */
function video_allowed_mimes(): array
{
    return (array) config('uploads.video_allowed_mimes', [
        'video/mp4' => 'mp4',
        'video/x-m4v' => 'm4v',
        'video/webm' => 'webm',
        'video/ogg' => 'ogv',
        'video/quicktime' => 'mov',
    ]);
}

/** MIME type for a video path or URL, based on its extension. */
function video_mime_for_path(string $path): string
{
    $ext = strtolower((string) pathinfo((string) parse_url($path, PHP_URL_PATH), PATHINFO_EXTENSION));
    return match ($ext) {
        'mp4', 'm4v' => 'video/mp4',
        'webm' => 'video/webm',
        'ogg', 'ogv' => 'video/ogg',
        'mov' => 'video/quicktime',
        default => 'video/mp4',
    };
}

/** True when the value points at a video file uploaded through the admin. */
function is_local_video_path(string $path): bool
{
    $path = ltrim(trim($path), '/');
    return $path !== ''
        && !str_contains($path, '..')
        && (bool) preg_match('#^assets/uploads/videos/([A-Za-z0-9._-]+/)*[A-Za-z0-9._-]+\.(mp4|m4v|webm|ogv|ogg|mov)$#i', $path);
}

/** Normalise a video URL / uploaded-file path typed into an admin form. */
function clean_video_source(string $value): string
{
    $value = trim($value);
    if ($value === '') {
        return '';
    }
    if (valid_url($value)) {
        return $value;
    }
    $local = ltrim($value, '/');
    return is_local_video_path($local) ? $local : $value;
}

/**
 * Validate and store an uploaded episode video.
 * The MIME type is detected with finfo (never trusted from the browser) and
 * the stored extension comes from that detection, so the player always knows
 * how to label the file. Files live under assets/uploads/videos/YYYY/MM/.
 *
 * @return array{ok:bool,path:string,error:string}
 */
function handle_video_upload(string $field, string $existing = ''): array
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
        $limit = video_upload_limit();
        $messages = [
            UPLOAD_ERR_INI_SIZE => 'The video is larger than the server accepts'
                . ($limit > 0 ? ' (limit ' . format_bytes($limit) . ')' : '')
                . '. Raise upload_max_filesize and post_max_size, or upload a smaller file.',
            UPLOAD_ERR_FORM_SIZE => 'The video is larger than the form allows.',
            UPLOAD_ERR_PARTIAL => 'The video only partially uploaded. Check your connection and try again.',
            UPLOAD_ERR_NO_FILE => 'No video was selected.',
            UPLOAD_ERR_EXTENSION => 'The upload was stopped by a server extension.',
            UPLOAD_ERR_CANT_WRITE => 'The server could not write the video to disk.',
        ];
        return ['ok' => false, 'path' => $existing, 'error' => $messages[$error] ?? 'The video could not be uploaded.'];
    }

    $tmp = (string) ($file['tmp_name'] ?? '');
    $size = (int) ($file['size'] ?? 0);
    if ($size <= 0) {
        return ['ok' => false, 'path' => $existing, 'error' => 'The video file is empty.'];
    }
    $maxBytes = video_upload_limit();
    if ($maxBytes > 0 && $size > $maxBytes) {
        return ['ok' => false, 'path' => $existing, 'error' => 'Videos must be smaller than ' . format_bytes($maxBytes) . '.'];
    }
    if ($tmp === '' || !is_uploaded_file($tmp)) {
        return ['ok' => false, 'path' => $existing, 'error' => 'The upload could not be verified.'];
    }

    $mimes = video_allowed_mimes();
    $extension = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
    $allowedExt = array_unique(array_merge(array_values($mimes), ['ogg']));
    if (!in_array($extension, $allowedExt, true)) {
        return ['ok' => false, 'path' => $existing, 'error' => 'Only MP4, M4V, WebM, OGV and MOV video files are accepted.'];
    }

    $mime = '';
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo) {
            $mime = (string) finfo_file($finfo, $tmp);
            finfo_close($finfo);
        }
    }
    if (!isset($mimes[$mime])) {
        // Some libmagic builds report Ogg containers as application/ogg.
        if ($mime === 'application/ogg' && in_array($extension, ['ogv', 'ogg'], true)) {
            $mime = 'video/ogg';
        } else {
            return ['ok' => false, 'path' => $existing, 'error' => 'That file is not a recognised video (MP4, M4V, WebM, OGV or MOV).'];
        }
    }
    $storedExtension = $mimes[$mime];

    $relativeDir = 'assets/uploads/videos/' . date('Y/m');
    $targetDir = ROOT_PATH . '/' . $relativeDir;
    if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
        return ['ok' => false, 'path' => $existing, 'error' => 'The video upload directory is not writable.'];
    }

    $filename = bin2hex(random_bytes(12)) . '.' . $storedExtension;
    $target = $targetDir . '/' . $filename;
    if (!move_uploaded_file($tmp, $target)) {
        return ['ok' => false, 'path' => $existing, 'error' => 'The video could not be saved.'];
    }
    @chmod($target, 0644);

    return ['ok' => true, 'path' => $relativeDir . '/' . $filename, 'error' => ''];
}

/** Remove an uploaded video file from disk (only paths under assets/uploads/videos/). */
function delete_local_video(string $path): bool
{
    if (!is_local_video_path($path)) {
        return false;
    }
    $full = ROOT_PATH . '/' . ltrim($path, '/');
    return is_file($full) && @unlink($full);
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
