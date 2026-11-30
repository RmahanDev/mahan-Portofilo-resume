<?php
// Sends an uploaded source-code file: /Download/{id}?t={captcha token} (see .htaccess).
// Files are stored under uploads/downloads with random names and are not reachable directly.
require __DIR__ . '/app/bootstrap.php';

header('X-Robots-Tag: noindex, nofollow');
header('X-Content-Type-Options: nosniff');

$id = (int) ($_GET['id'] ?? 0);
$file = $id > 0 ? row(
    'SELECT f.*, t.slug AS tool_slug FROM tool_files f JOIN tools t ON t.id = f.tool_id WHERE f.id = ? AND t.is_published = 1',
    [$id]
) : null;
$abs = $file ? ROOT_PATH . '/' . $file['path'] : '';
if (!$file || strpos($file['path'], UPLOAD_DIR . '/downloads/') !== 0 || strpos($file['path'], '..') !== false || !is_file($abs)) {
    not_found('');
}

// No valid captcha token: back to the tool page, where the button runs the check.
if (!captcha_token_valid((string) ($_GET['t'] ?? ''))) {
    header('Location: ' . url_for(tool_url_path(['slug' => $file['tool_slug']])), true, 302);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($method === 'GET' && !analytics_is_bot((string) ($_SERVER['HTTP_USER_AGENT'] ?? '')) && empty($_COOKIE['pf_admin'])) {
    try {
        q('UPDATE tool_files SET downloads = downloads + 1 WHERE id = ?', [$id]);
        q('UPDATE tools SET downloads = downloads + 1, updated_at = updated_at WHERE id = ?', [(int) $file['tool_id']]);
    } catch (Throwable $e) {
        // A counter must never stop a download.
    }
}

$name = (string) $file['name'];
$ascii = preg_replace('~[^A-Za-z0-9._-]+~', '_', $name) ?: 'download';
$size = (int) filesize($abs);

header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . $ascii . '"; filename*=UTF-8\'\'' . rawurlencode($name));
header('Content-Length: ' . $size);
header('Cache-Control: private, no-store');
if ($method === 'HEAD') {
    exit;
}

@set_time_limit(0);
while (ob_get_level() > 0) {
    ob_end_clean();
}
$h = fopen($abs, 'rb');
if ($h === false) {
    http_response_code(500);
    exit;
}
while (!feof($h) && !connection_aborted()) {
    echo fread($h, 1048576);
    flush();
}
fclose($h);
