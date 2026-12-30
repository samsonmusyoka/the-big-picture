<?php
/**
 * HTTP range streaming for uploaded video files.
 *
 * Only the development router (router.php) calls this, because PHP's built-in
 * server does not answer Range requests for static files and video seeking
 * would break. On Apache/LiteSpeed/Nginx the web server serves
 * assets/uploads/videos/ directly and handles Range itself.
 */
declare(strict_types=1);

function stream_video_mime(string $path): string
{
    $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
    return match ($ext) {
        'mp4', 'm4v' => 'video/mp4',
        'webm' => 'video/webm',
        'ogv', 'ogg' => 'video/ogg',
        'mov' => 'video/quicktime',
        default => 'application/octet-stream',
    };
}

/**
 * Stream a file to the client, honouring a single "Range: bytes=start-end".
 * Sends 200 for a full response, 206 for partial content and 416 for
 * unsatisfiable ranges.
 */
function stream_video_file(string $file, ?string $mime = null): void
{
    if (!is_file($file) || !is_readable($file)) {
        http_response_code(404);
        exit;
    }

    $size = (int) filesize($file);
    $mime = $mime !== null && $mime !== '' ? $mime : stream_video_mime($file);
    $start = 0;
    $end = max(0, $size - 1);
    $status = 200;

    $range = trim((string) ($_SERVER['HTTP_RANGE'] ?? ''));
    if ($range !== '' && $size > 0) {
        if (preg_match('/^bytes=(\d*)-(\d*)$/i', $range, $m) && ($m[1] !== '' || $m[2] !== '')) {
            if ($m[1] === '') {
                // Suffix range: the last N bytes.
                $start = max(0, $size - (int) $m[2]);
            } else {
                $start = (int) $m[1];
                if ($m[2] !== '') {
                    $end = min((int) $m[2], $size - 1);
                }
            }
            if ($start > $end || $start >= $size) {
                header('Content-Range: bytes */' . $size);
                http_response_code(416);
                exit;
            }
            $status = 206;
        }
    }

    $length = $end - $start + 1;

    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    @set_time_limit(0);

    http_response_code($status);
    header('Content-Type: ' . $mime);
    header('Content-Length: ' . $length);
    header('Accept-Ranges: bytes');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: public, max-age=86400');
    if ($status === 206) {
        header('Content-Range: bytes ' . $start . '-' . $end . '/' . $size);
    }

    if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'HEAD') {
        exit;
    }

    $handle = fopen($file, 'rb');
    if ($handle === false) {
        exit;
    }
    fseek($handle, $start);
    $remaining = $length;
    while ($remaining > 0 && !feof($handle)) {
        $chunk = fread($handle, (int) min(65536, $remaining));
        if ($chunk === false || $chunk === '') {
            break;
        }
        echo $chunk;
        $remaining -= strlen($chunk);
        flush();
    }
    fclose($handle);
    exit;
}
