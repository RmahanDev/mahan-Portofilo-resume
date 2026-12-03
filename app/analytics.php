<?php
/**
 * Page view tracking for the public site and the helpers the admin statistics page uses.
 *
 * A view is counted once per visitor and page every 30 minutes, so refreshing a page does not inflate the numbers.
 * Bots, link previews, prefetches and the logged-in admin are not counted. Tracking errors are swallowed:
 * statistics must never take a page down.
 *
 * Time on page: a counted view gets a timer token (analytics_timer_token). assets/js/visit-time.js reports the seconds
 * the tab was open and the seconds the visitor was active to track-time.php, which adds them to that visit row.
 */

declare(strict_types=1);

const ANALYTICS_REPEAT_MINUTES = 30;
const ANALYTICS_KEEP_DAYS = 180;
// Most seconds one timer report may add (the script reports about every 30 seconds).
const ANALYTICS_TIMER_BEAT_MAX = 120;
// Most time one visit can collect (4 hours), so a tab left open for days cannot distort the averages.
const ANALYTICS_TIMER_VISIT_MAX = 14400;

function analytics_is_bot(string $ua): bool
{
    return $ua === '' || (bool) preg_match(
        '~bot|crawl|spider|slurp|archiver|facebookexternalhit|embedly|preview|monitor|curl|wget|python|java/|go-http|okhttp|headless|lighthouse|pingdom|uptime|scan~i',
        $ua
    );
}

function analytics_device(string $ua): string
{
    if (preg_match('~ipad|tablet|kindle|silk|android(?!.*mobile)~i', $ua)) {
        return 'tablet';
    }
    if (preg_match('~mobi|iphone|ipod|android|blackberry|opera mini|iemobile~i', $ua)) {
        return 'mobile';
    }
    return 'desktop';
}

function analytics_browser(string $ua): string
{
    $map = [
        '~Edg(e|A|iOS)?/~'          => 'Edge',
        '~OPR/|Opera~'              => 'Opera',
        '~SamsungBrowser~'          => 'Samsung',
        '~YaBrowser~'               => 'Yandex',
        '~Firefox|FxiOS~'           => 'Firefox',
        '~Chrome|CriOS|Chromium~'   => 'Chrome',
        '~Safari~'                  => 'Safari',
    ];
    foreach ($map as $re => $name) {
        if (preg_match($re, $ua)) {
            return $name;
        }
    }
    return 'Other';
}

function analytics_os(string $ua): string
{
    $map = [
        '~Windows~'           => 'Windows',
        '~Android~'           => 'Android',
        '~iPhone|iPad|iPod~'  => 'iOS',
        '~Mac OS X|Macintosh~' => 'macOS',
        '~CrOS~'              => 'ChromeOS',
        '~Linux~'             => 'Linux',
    ];
    foreach ($map as $re => $name) {
        if (preg_match($re, $ua)) {
            return $name;
        }
    }
    return 'Other';
}

/** Host name of an external referrer ("" for direct visits and links inside the site). */
function analytics_referrer(): string
{
    $host = strtolower((string) parse_url((string) ($_SERVER['HTTP_REFERER'] ?? ''), PHP_URL_HOST));
    $host = (string) preg_replace('~^www\.~', '', $host);
    if ($host === '') {
        return '';
    }
    $own = [
        (string) preg_replace('~^www\.~', '', strtolower((string) preg_replace('~:\d+$~', '', (string) ($_SERVER['HTTP_HOST'] ?? '')))),
        (string) preg_replace('~^www\.~', '', strtolower((string) parse_url(setting('site_url'), PHP_URL_HOST))),
    ];
    return in_array($host, $own, true) ? '' : substr($host, 0, 190);
}

/** Token the page's timer script sends back with its reports. It is an HMAC of the visit id, so a visitor cannot time another visit. */
function analytics_timer_token(int $visitId): string
{
    return $visitId . '.' . substr(hash_hmac('sha256', 'timer:' . $visitId, setting('analytics_salt', 'pf')), 0, 32);
}

/** Visit id a timer token belongs to, or 0 when the token is missing or was not made by this site. */
function analytics_timer_visit(string $token): int
{
    if (!preg_match('~^([1-9]\d{0,11})\.[a-f0-9]{32}$~', $token, $m)) {
        return 0;
    }
    return hash_equals(analytics_timer_token((int) $m[1]), $token) ? (int) $m[1] : 0;
}

/** Timer token of the page view being rendered. Empty when the view is not counted (bots, the logged-in admin, 404 pages). */
function analytics_timer_token_for_page(): string
{
    $id = (int) ($GLOBALS['ANALYTICS_VISIT_ID'] ?? 0);
    return $id > 0 ? analytics_timer_token($id) : '';
}

/**
 * Records a view of the current page. $type is page|post|project; $refId is the post or project id.
 * Runs at most once per request. Returns true when the view was counted. The visit row of this request (a new one,
 * or the earlier one that a return visit adds its time to) is kept in $GLOBALS['ANALYTICS_VISIT_ID'] for the timer.
 */
function track_visit(string $type = 'page', int $refId = 0): bool
{
    static $done = false;
    if ($done) {
        return false;
    }
    $done = true;

    try {
        if (!in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET'], true) || !empty($_COOKIE['pf_admin'])) {
            return false;
        }
        $ua = substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 400);
        $purpose = strtolower((string) ($_SERVER['HTTP_SEC_PURPOSE'] ?? $_SERVER['HTTP_PURPOSE'] ?? $_SERVER['HTTP_X_MOZ'] ?? ''));
        if (analytics_is_bot($ua) || strpos($purpose, 'prefetch') !== false || strpos($purpose, 'prerender') !== false) {
            return false;
        }

        $ip = client_ip();
        $visitor = substr(hash('sha256', $ip . '|' . $ua . '|' . setting('analytics_salt', 'pf')), 0, 32);
        $path = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
        $path = mb_substr(rawurldecode($path !== '' ? $path : '/'), 0, 255);
        $now = time();

        $seen = row(
            'SELECT id FROM visits WHERE visitor = ? AND path = ? AND created_at > ? LIMIT 1',
            [$visitor, $path, date('Y-m-d H:i:s', $now - ANALYTICS_REPEAT_MINUTES * 60)]
        );
        if ($seen) {
            // Not a new view, but the time spent on this return visit still counts toward the visit it belongs to.
            $GLOBALS['ANALYTICS_VISIT_ID'] = (int) $seen['id'];
            return false;
        }

        q(
            'INSERT INTO visits (visitor, ip, path, page_type, ref_id, referrer, device, browser, os, user_agent, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$visitor, $ip, $path, $type, $refId, analytics_referrer(), analytics_device($ua), analytics_browser($ua), analytics_os($ua), $ua, date('Y-m-d H:i:s', $now)]
        );
        $GLOBALS['ANALYTICS_VISIT_ID'] = (int) db()->lastInsertId();
        // "updated_at = updated_at" keeps the ON UPDATE timestamp (used as dateModified for SEO) untouched.
        if ($type === 'post' && $refId > 0) {
            q('UPDATE posts SET views = views + 1, updated_at = updated_at WHERE id = ?', [$refId]);
        } elseif ($type === 'project' && $refId > 0) {
            q('UPDATE projects SET views = views + 1, updated_at = updated_at WHERE id = ?', [$refId]);
        } elseif ($type === 'tool' && $refId > 0) {
            q('UPDATE tools SET views = views + 1, updated_at = updated_at WHERE id = ?', [$refId]);
        }
        if (mt_rand(1, 200) === 1) {
            q('DELETE FROM visits WHERE created_at < ?', [date('Y-m-d H:i:s', $now - ANALYTICS_KEEP_DAYS * 86400)]);
        }
        return true;
    } catch (Throwable $e) {
        return false;
    }
}

/** Seconds as Persian text for the statistics page: "۲ ساعت و ۵ دقیقه", "۱۲ دقیقه و ۸ ثانیه", "۴۵ ثانیه". */
function duration_text($seconds): string
{
    $seconds = max(0, (int) $seconds);
    $h = intdiv($seconds, 3600);
    $m = intdiv($seconds % 3600, 60);
    $s = $seconds % 60;
    if ($h > 0) {
        return fa_digits($h) . ' ساعت' . ($m > 0 ? ' و ' . fa_digits($m) . ' دقیقه' : '');
    }
    if ($m > 0) {
        return fa_digits($m) . ' دقیقه' . ($s > 0 ? ' و ' . fa_digits($s) . ' ثانیه' : '');
    }
    return fa_digits($s) . ' ثانیه';
}

/** View count formatted for display: Persian digits with a thousands separator. */
function views_text($count): string
{
    return fa_digits(number_format((int) $count, 0, '', '٬'));
}
