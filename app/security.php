<?php
/**
 * Security layer for the public site. The admin panel keeps its own guards (CSRF tokens, login lockout)
 * and is not limited by this file.
 *
 *  - security_guard() runs on every public PHP request (called from bootstrap.php). In order it:
 *      1. sends the security headers,
 *      2. refuses methods other than GET, HEAD and POST,
 *      3. refuses long URLs, POST bodies that are too big or not url-encoded (XML, JSON, files),
 *      4. counts the request in the rate-limit buckets below,
 *      5. refuses POST requests that come from another site,
 *      6. refuses paths, query strings and form fields with SQL injection, XSS, XXE or path traversal patterns.
 *  - Rate limit ("session buckets"): every browser has a signed session cookie (pf_sid). Three buckets are checked:
 *      page   30 requests a minute   one visitor on one page
 *      user   90 requests a minute   one visitor on the whole site
 *      ip    300 requests a minute   one IP address (everyone behind it)
 *    A visitor who empties a bucket is cut off for 15 minutes. Each further overflow of the same bucket doubles
 *    the cut-off (30 minutes, 1 hour, ... up to a day). A day without an overflow resets the doubling.
 */

declare(strict_types=1);

// Strict profile: requests per minute.
const SEC_LIMIT_PAGE_PER_MINUTE = 30;
const SEC_LIMIT_USER_PER_MINUTE = 90;
const SEC_LIMIT_IP_PER_MINUTE   = 300;

// Cut-off: 15 minutes at the first overflow, doubling up to one day.
const SEC_LOCK_SECONDS        = 900;
const SEC_LOCK_MAX_SECONDS    = 86400;
const SEC_LOCK_RESET_SECONDS  = 86400;
const SEC_BUCKET_KEEP_SECONDS = 172800;

// Request limits for the public site.
const SEC_MAX_BODY_BYTES = 65536;
const SEC_MAX_URI_LENGTH = 2048;
const SEC_MAX_PARAMS     = 50;

const SEC_VISITOR_COOKIE = 'pf_sid';

function security_is_https(): bool
{
    if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    if (strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https') {
        return true;
    }
    return (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443;
}

/** True for the admin panel pages: they are skipped by the public guard. Only the script that runs is checked,
 *  so a public page with "/admin" appended to its path (e.g. /index.php/admin) stays under the guard. */
function security_is_admin_request(): bool
{
    $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    return preg_match('~(^|/)admin/[^/]+\.php$~', $script) === 1;
}

/** Secret for signing the visitor cookie and hashing bucket keys; created once and kept in settings. */
function security_secret(): string
{
    $secret = setting('security_secret');
    if ($secret === '') {
        $secret = bin2hex(random_bytes(32));
        save_setting('security_secret', $secret);
        settings(true);
    }
    return $secret;
}

/** The site never parses XML. On PHP 7.x make sure libxml does not load external entities (XXE) if that ever changes. */
function security_xml_guard(): void
{
    if (PHP_VERSION_ID < 80000 && function_exists('libxml_disable_entity_loader')) {
        libxml_disable_entity_loader(true);
    }
}

/** Security headers for the public pages. The CSP allows inline scripts and styles because the templates use them. */
function security_headers(): void
{
    if (headers_sent()) {
        return;
    }
    header_remove('X-Powered-By');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=(), usb=()');
    if (security_is_https()) {
        header('Strict-Transport-Security: max-age=31536000');
    }
    header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' https://unpkg.com; style-src 'self' 'unsafe-inline' https://unpkg.com; img-src 'self' data: blob: https:; font-src 'self' data:; connect-src 'self' https://tile.openstreetmap.org https://unpkg.com; worker-src 'self' blob:; frame-src 'self' https://www.openstreetmap.org; frame-ancestors 'self'; base-uri 'self'; form-action 'self'; object-src 'none'");
}

/* ---------- visitor session (bucket key) ---------- */

/**
 * Key of this browser's session bucket. A valid, signed pf_sid cookie is used as it is. Without one, the request is
 * counted under address + browser, and the browser is given a new signed cookie for its next requests.
 */
function security_visitor_key(): string
{
    static $key = null;
    if ($key !== null) {
        return $key;
    }
    $cookie = $_COOKIE[SEC_VISITOR_COOKIE] ?? '';
    if (is_string($cookie) && preg_match('~^([0-9a-f]{32})\.([0-9a-f]{64})$~', $cookie, $m)
        && hash_equals(hash_hmac('sha256', 'sid|' . $m[1], security_secret()), $m[2])) {
        return $key = hash('sha256', 'sid|' . $m[1]);
    }

    $id = bin2hex(random_bytes(16));
    $sig = hash_hmac('sha256', 'sid|' . $id, security_secret());
    if (!headers_sent()) {
        setcookie(SEC_VISITOR_COOKIE, $id . '.' . $sig, [
            'expires'  => 0, // session cookie: the bucket lasts as long as the browser session
            'path'     => '/',
            'secure'   => security_is_https(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
    $ua = substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 200);
    return $key = hash('sha256', 'ua|' . client_ip() . '|' . $ua . '|' . security_secret());
}

/** Short name of the current page: its address path, without the query string and the trailing slash. */
function security_page_bucket(): string
{
    $path = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
    return substr(sha1(rtrim(rawurldecode($path), '/') . '|'), 0, 20);
}

/* ---------- rate limit (token buckets) ---------- */

/**
 * Takes one token from a bucket. Returns ['allowed' => true, 'retry' => 0] or, when the bucket is empty,
 * ['allowed' => false, 'retry' => seconds] and starts the cut-off.
 */
function rate_limit_consume(string $name, int $perMinute, int $now): array
{
    // The table key is a fixed-length hash, so long bucket names never overflow the column.
    $bucket = hash('sha256', $name);
    $pdo = db();
    $capacity = (float) $perMinute;
    $rate = $perMinute / 60.0; // tokens refilled per second

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('SELECT tokens, updated_at, blocked_until, strikes, strike_at FROM rate_limits WHERE bucket = ? FOR UPDATE');
        $stmt->execute([$bucket]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $stmt->closeCursor();

        if ($row === false) {
            $pdo->prepare('INSERT INTO rate_limits (bucket, tokens, updated_at, blocked_until, strikes, strike_at, expires_at) VALUES (?, ?, ?, 0, 0, 0, ?)')
                ->execute([$bucket, $capacity - 1.0, $now, $now + SEC_BUCKET_KEEP_SECONDS]);
            $pdo->commit();
            return ['allowed' => true, 'retry' => 0];
        }

        $blockedUntil = (int) $row['blocked_until'];
        if ($blockedUntil > $now) {
            $pdo->commit();
            return ['allowed' => false, 'retry' => $blockedUntil - $now];
        }

        if ($blockedUntil > 0) {
            // The cut-off has ended: the visitor starts again with a full bucket.
            $tokens = $capacity;
        } else {
            $elapsed = max(0, min($now - (int) $row['updated_at'], 3600));
            $tokens = min($capacity, (float) $row['tokens'] + $elapsed * $rate);
        }

        if ($tokens >= 1.0) {
            $pdo->prepare('UPDATE rate_limits SET tokens = ?, updated_at = ?, blocked_until = 0, expires_at = ? WHERE bucket = ?')
                ->execute([$tokens - 1.0, $now, $now + SEC_BUCKET_KEEP_SECONDS, $bucket]);
            $pdo->commit();
            return ['allowed' => true, 'retry' => 0];
        }

        // Empty bucket: cut access off, and longer each time the same bucket overflows again.
        $strikes = (int) $row['strikes'];
        if ((int) $row['strike_at'] > 0 && $now - (int) $row['strike_at'] > SEC_LOCK_RESET_SECONDS) {
            $strikes = 0;
        }
        $strikes = min($strikes + 1, 12);
        $lock = min(SEC_LOCK_SECONDS * (1 << ($strikes - 1)), SEC_LOCK_MAX_SECONDS);
        $pdo->prepare('UPDATE rate_limits SET tokens = ?, updated_at = ?, blocked_until = ?, strikes = ?, strike_at = ?, expires_at = ? WHERE bucket = ?')
            ->execute([$capacity, $now, $now + $lock, $strikes, $now, $now + $lock + SEC_BUCKET_KEEP_SECONDS, $bucket]);
        $pdo->commit();
        return ['allowed' => false, 'retry' => $lock];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function rate_limit_cleanup(int $now): void
{
    q('DELETE FROM rate_limits WHERE expires_at < ? LIMIT 500', [$now]);
}

/** Applies the three buckets to this request; ends it with HTTP 429 and Retry-After when one of them refuses. */
function security_rate_limit(): void
{
    try {
        $now = time();
        $visitor = security_visitor_key();
        $buckets = [
            ['u|' . $visitor, SEC_LIMIT_USER_PER_MINUTE],
            ['i|' . hash('sha256', client_ip() . '|' . security_secret()), SEC_LIMIT_IP_PER_MINUTE],
            ['p|' . $visitor . '|' . security_page_bucket(), SEC_LIMIT_PAGE_PER_MINUTE],
        ];

        // A bucket that is already cut off refuses at once; this check only reads.
        $keys = array_map(static fn(array $b): string => hash('sha256', $b[0]), $buckets);
        $in = implode(',', array_fill(0, count($keys), '?'));
        $retry = 0;
        foreach (rows("SELECT blocked_until FROM rate_limits WHERE bucket IN ($in)", $keys) as $r) {
            $retry = max($retry, (int) $r['blocked_until'] - $now);
        }
        if ($retry > 0) {
            security_abort(429, null, $retry);
        }

        foreach ($buckets as [$name, $perMinute]) {
            $res = rate_limit_consume($name, $perMinute, $now);
            if (!$res['allowed']) {
                security_abort(429, null, (int) $res['retry']);
            }
        }
        if (mt_rand(1, 250) === 1) {
            rate_limit_cleanup($now);
        }
    } catch (Throwable $e) {
        // A missing table (first request after a deploy) or a database hiccup must never lock visitors out.
    }
}

/* ---------- input filter ---------- */

/** Attack patterns: group name => regex. Public pages never need any of these. */
function security_attack_patterns(): array
{
    return [
        // SQL injection
        'sqli' => '~\bunion\b(?:\s|\+|%20)+(?:all(?:\s|\+|%20)+)?\bselect\b|\binformation_schema\b|\b(?:sleep|benchmark|pg_sleep|load_file|extractvalue|updatexml)\s*\(|\binto\s+(?:out|dump)file\b|\bwaitfor\s+delay\b|\bxp_cmdshell\b|\b(?:drop|truncate|alter)\s+table\b|\binsert\s+into\s+[a-z_][a-z0-9_]*\s*\(|\bupdate\s+[a-z_][a-z0-9_]*\s+set\s+[a-z_][a-z0-9_]*\s*=|\bdelete\s+from\s+[a-z_][a-z0-9_]*\s+(?:where\b|;|--)|\b(?:or|and)\s+[\'"]?\d+[\'"]?\s*=\s*[\'"]?\d+|/\*!\d+|;\s*(?:drop|delete|insert|update|alter|truncate|create)\s+(?:table|database|from|into)\b|--\s*$~i',
        // Cross-site scripting and HTML injection
        'xss' => '~<\s*/?\s*[a-z][a-z0-9]*[\s/>]|<\?php|javascript\s*:|vbscript\s*:|data\s*:\s*text/html|\bon(?:error|load|click|dblclick|mouseover|mouseout|mousemove|mousedown|mouseup|focus|blur|submit|reset|change|input|keydown|keyup|keypress|scroll|wheel|touchstart|touchend|touchmove|pointerdown|pointerover|animationstart|transitionend|toggle|invalid|contextmenu|drag|drop)\s*=~i',
        // XML external entities and XML injection
        'xxe' => '~<!doctype|<!entity|<!\[cdata\[|system\s+["\']\s*(?:file|http|https|php|expect|data|ftp):~i',
        // Path traversal, local file inclusion and stream wrappers
        'lfi' => '~\.\./|\.\.\\\\|(?:^|[\s=])(?:file|php|phar|expect|zip|data|glob)://|/etc/passwd|/proc/self/environ~i',
    ];
}

/**
 * Checks a value (string or nested array from $_GET/$_POST, or the path). Returns the name of the problem found,
 * or null when the value is clean. Control characters (other than tab and line breaks) and over-long values are
 * refused everywhere; the attack patterns are matched only when $patterns is true.
 */
function security_scan_value($value, bool $patterns = true, int $depth = 0): ?string
{
    if (is_array($value)) {
        if ($depth > 4 || count($value) > 200) {
            return 'structure';
        }
        foreach ($value as $item) {
            $found = security_scan_value($item, $patterns, $depth + 1);
            if ($found !== null) {
                return $found;
            }
        }
        return null;
    }
    if (!is_string($value) || $value === '') {
        return null;
    }
    if (preg_match('~[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]~', $value) === 1) {
        return 'control character';
    }
    if (strlen($value) > 20000) {
        return 'too long';
    }
    if (!$patterns) {
        return null;
    }

    // Decode percent- and HTML-encoding (twice at most) so encoded payloads are seen as well.
    $probe = $value;
    for ($i = 0; $i < 2; $i++) {
        $decoded = html_entity_decode(rawurldecode($probe), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if ($decoded === $probe) {
            break;
        }
        $probe = $decoded;
    }

    foreach (security_attack_patterns() as $name => $re) {
        if (preg_match($re, $probe) === 1) {
            return $name;
        }
    }
    return null;
}

/* ---------- refusals ---------- */

/** True for the JSON endpoints (their errors are answered as JSON). */
function security_wants_json(): bool
{
    $path = strtolower((string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH));
    foreach (['contact-send', 'captcha', 'track-time', 'blog-search'] as $endpoint) {
        if ($path === '/' . $endpoint || $path === '/' . $endpoint . '.php') {
            return true;
        }
    }
    if (stripos((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json') !== false) {
        return true;
    }
    return strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest';
}

/** Ends the request with an error status (400, 405, 413, 414, 415, 403, 429). */
function security_abort(int $status, ?string $message = null, int $retry = 0): void
{
    if ($message === null) {
        if ($status === 429) {
            $minutes = max(1, (int) ceil($retry / 60));
            $message = 'تعداد درخواست‌های شما بیش از حد مجاز است. دسترسی شما تا ' . fa_digits((string) $minutes) . ' دقیقهٔ دیگر قطع است؛ بعد از آن دوباره تلاش کنید.';
        } elseif ($status === 413) {
            $message = 'حجم درخواست ارسالی بیش از حد مجاز است.';
        } elseif ($status === 414) {
            $message = 'آدرس درخواستی بیش از حد طولانی است.';
        } elseif ($status === 415) {
            $message = 'قالب این درخواست پشتیبانی نمی‌شود.';
        } elseif ($status === 405) {
            $message = 'این روش درخواست مجاز نیست.';
        } else {
            $message = 'درخواست شما نامعتبر است.';
        }
    }

    if (!headers_sent()) {
        http_response_code($status);
        header('Cache-Control: no-store');
        if ($retry > 0) {
            header('Retry-After: ' . max(1, $retry));
        }
        header('Content-Type: ' . (security_wants_json() ? 'application/json; charset=utf-8' : 'text/html; charset=utf-8'));
    }

    if (security_wants_json()) {
        echo json_encode(['message' => $message, 'retry_after' => $retry > 0 ? $retry : null], JSON_UNESCAPED_UNICODE);
        exit;
    }
    echo '<!DOCTYPE html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex"><title>' . e((string) $status) . '</title></head>'
        . '<body style="margin:0;background:#0a0a0a;color:#f5f5f5;font-family:Tahoma,sans-serif;min-height:100vh;display:flex;align-items:center;justify-content:center;text-align:center">'
        . '<main style="max-width:520px;padding:24px"><h1 style="font-size:20px;line-height:1.9;color:#ffdb6e;font-weight:normal">' . e($message) . '</h1>'
        . '<p style="margin-top:24px"><a href="/" style="color:#ffbc5e">بازگشت به صفحهٔ اصلی</a></p></main></body></html>';
    exit;
}

/* ---------- the public gate ---------- */

/** Runs once per public request (bootstrap.php). Order: headers, method, sizes, rate limit, origin, input filter. */
function security_guard(): void
{
    if (PHP_SAPI === 'cli') {
        return;
    }
    security_headers();

    $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    if (!in_array($method, ['GET', 'HEAD', 'POST'], true)) {
        security_abort(405);
    }
    if (strlen((string) ($_SERVER['REQUEST_URI'] ?? '')) > SEC_MAX_URI_LENGTH) {
        security_abort(414);
    }
    if ($method === 'POST') {
        if ((int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > SEC_MAX_BODY_BYTES) {
            security_abort(413);
        }
        // The public forms post url-encoded fields. XML, JSON and file bodies have no endpoint here
        // (an XML body is the usual carrier of an XXE attack), so they are refused before anything parses them.
        $type = strtolower(trim((string) ($_SERVER['CONTENT_TYPE'] ?? '')));
        if ($type !== '' && strpos($type, 'application/x-www-form-urlencoded') !== 0) {
            security_abort(415);
        }
    }
    if (count($_GET) > SEC_MAX_PARAMS || count($_POST) > SEC_MAX_PARAMS) {
        security_abort(400);
    }

    security_rate_limit();

    if ($method === 'POST' && !security_same_origin()) {
        security_abort(403, 'این درخواست از یک صفحهٔ معتبر این سایت ارسال نشده است.');
    }

    $path = rawurldecode((string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH));
    if (security_scan_value($path) !== null || security_scan_value($_GET) !== null) {
        security_abort(400);
    }
    // Form fields are matched against the attack patterns too. The one exception is the contact message: it is
    // stored as plain text (escaped when an admin reads it) and may describe code, so it only gets the character
    // checks, length limit and the contact form's own rules in contact-send.php.
    foreach ($_POST as $key => $value) {
        $clean = security_scan_value($value, (string) $key !== 'messageContact');
        if ($clean !== null) {
            security_abort(400);
        }
    }
}

/**
 * True when a POST comes from this site: the Origin (or, if absent, the Referer) host must be the site's host.
 * A request that carries neither header is allowed.
 */
function security_same_origin(): bool
{
    $hosts = [];
    $own = strtolower((string) preg_replace('~:\d+$~', '', (string) ($_SERVER['HTTP_HOST'] ?? '')));
    if ($own !== '') {
        $hosts[] = $own;
    }
    $configured = strtolower((string) parse_url(setting('site_url'), PHP_URL_HOST));
    if ($configured !== '') {
        $hosts[] = $configured;
    }
    foreach (['HTTP_ORIGIN', 'HTTP_REFERER'] as $key) {
        $value = (string) ($_SERVER[$key] ?? '');
        if ($value === '' || $value === 'null') {
            continue;
        }
        $host = strtolower((string) parse_url($value, PHP_URL_HOST));
        return $host !== '' && in_array($host, $hosts, true);
    }
    return true;
}

/* ---------- validators and output helpers ---------- */

/** True for an address slug (letters, digits, underscore, dash), the kind post, project and tool pages use. */
function sec_slug($value): bool
{
    return is_string($value)
        && $value !== ''
        && strlen($value) <= 150
        && preg_match('~^[\p{L}\p{N}][\p{L}\p{N}_\-]*$~u', $value) === 1;
}

/**
 * Escapes text for an XML document (sitemap, RSS feed) and removes the control characters XML 1.0 forbids,
 * so stored text can neither break the document nor add markup to it.
 */
function xml_text(?string $text): string
{
    $text = (string) preg_replace('~[\x00-\x08\x0B\x0C\x0E-\x1F]~', '', (string) $text);
    return htmlspecialchars($text, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}
