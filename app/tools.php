<?php
/**
 * Free source code and tools (/Free-Tools): GitHub links, SEO text, FAQ and structured data.
 *
 * A tool can offer a GitHub repository (ZIP and clone links are built here, nothing is stored on this server)
 * and/or files uploaded in the admin (kept in uploads/downloads and streamed by download.php).
 */

declare(strict_types=1);

/** True when at least one tool is public. Until then the menu item, sitemap entry and landing page stay hidden. */
function tools_exist(): bool
{
    static $exist = null;
    if ($exist === null) {
        try {
            $exist = row('SELECT id FROM tools WHERE is_published = 1 LIMIT 1') !== null;
        } catch (Throwable $e) {
            $exist = false; // the migration has not run yet
        }
    }
    return $exist;
}

/**
 * Reads a GitHub repository address. Accepts https://github.com/owner/repo, with or without ".git" or a trailing slash.
 *
 * @return array{owner: string, repo: string, web: string, clone: string}|null
 */
function github_parse(string $url): ?array
{
    if (!preg_match('~^https?://(?:www\.)?github\.com/([A-Za-z0-9_.-]+)/([A-Za-z0-9_.-]+?)(?:\.git)?/?(?:[?#].*)?$~i', trim($url), $m)) {
        return null;
    }
    if ($m[2] === '' || $m[1] === '.' || $m[1] === '..' || $m[2] === '.' || $m[2] === '..') {
        return null;
    }
    $web = 'https://github.com/' . $m[1] . '/' . $m[2];
    return ['owner' => $m[1], 'repo' => $m[2], 'web' => $web, 'clone' => $web . '.git'];
}

/** Branch name that is safe to put in a URL; falls back to main. */
function github_branch(string $branch): string
{
    $branch = trim($branch);
    return preg_match('~^[A-Za-z0-9._\-]+(?:/[A-Za-z0-9._\-]+)*$~', $branch) && strpos($branch, '..') === false ? $branch : 'main';
}

/** Link and commands of a tool's GitHub repository, or null when it has none. */
function tool_github(array $tool): ?array
{
    $gh = github_parse((string) ($tool['github_url'] ?? ''));
    if ($gh === null) {
        return null;
    }
    $branch = github_branch((string) ($tool['github_branch'] ?? 'main'));
    $gh['branch'] = $branch;
    $gh['zip'] = $gh['web'] . '/archive/refs/heads/' . implode('/', array_map('rawurlencode', explode('/', $branch))) . '.zip';
    $gh['command'] = 'git clone ' . $gh['clone'];
    return $gh;
}

/** File size for people: "۱٫۲ مگابایت". */
function format_bytes(int $bytes): string
{
    if ($bytes < 1024) {
        return fa_digits((string) $bytes) . ' بایت';
    }
    if ($bytes < 1048576) {
        return fa_digits((string) round($bytes / 1024, 1)) . ' کیلوبایت';
    }
    if ($bytes < 1073741824) {
        return fa_digits((string) round($bytes / 1048576, 1)) . ' مگابایت';
    }
    return fa_digits((string) round($bytes / 1073741824, 2)) . ' گیگابایت';
}

/** Address of the license text on spdx.org for ids such as MIT or Apache-2.0; '' for anything else. */
function license_url(string $license): string
{
    return preg_match('~^[A-Za-z0-9.+\-]{2,40}$~', $license) ? 'https://spdx.org/licenses/' . rawurlencode($license) . '.html' : '';
}

function tool_url_path(array $tool): string
{
    return 'Free-Tools/' . rawurlencode($tool['slug']);
}

/** Heading of a tool page: "دانلود رایگان ..." unless the title already says "دانلود". */
function tool_heading(array $tool): string
{
    return mb_strpos($tool['title'], 'دانلود') !== false ? $tool['title'] : 'دانلود رایگان ' . $tool['title'];
}

function tool_seo_title(array $tool): string
{
    return trim((string) ($tool['meta_title'] ?? '')) !== '' ? $tool['meta_title'] : tool_heading($tool);
}

function tool_seo_description(array $tool): string
{
    if (trim((string) ($tool['meta_desc'] ?? '')) !== '') {
        return $tool['meta_desc'];
    }
    $lead = 'دانلود رایگان سورس کد ' . $tool['title'] . ' با لایسنس ' . ($tool['license'] !== '' ? $tool['license'] : 'آزاد') . '. ';
    $text = $tool['excerpt'] !== '' ? $tool['excerpt'] : meta_text($tool['body_html'], 120);
    return meta_text($lead . $text, 160);
}

/**
 * Questions and answers written in the admin: blocks separated by an empty line,
 * the first line of a block is the question and the rest is the answer.
 *
 * @return array<int, array{0: string, 1: string}>
 */
function faq_parse(string $text): array
{
    $out = [];
    foreach (preg_split('~(?:\r?\n){2,}~', trim($text)) ?: [] as $block) {
        $lines = preg_split('~\r?\n~', trim($block)) ?: [];
        $question = trim((string) array_shift($lines));
        $answer = trim(implode(' ', array_map('trim', $lines)));
        if ($question !== '' && $answer !== '') {
            $out[] = [$question, $answer];
        }
    }
    return $out;
}

/** Answer about what a license allows. MIT is explained; other licenses point to their own text. */
function license_answer(string $license): string
{
    $license = $license !== '' ? $license : 'MIT';
    if (strcasecmp($license, 'MIT') === 0) {
        return 'لایسنس MIT اجازه می‌دهد از کد در پروژهٔ شخصی و تجاری استفاده کنید، آن را تغییر بدهید و دوباره منتشر کنید. فقط باید متن لایسنس و نام سازنده را در کپی‌ها نگه دارید. کد بدون هیچ ضمانتی ارائه می‌شود؛ پس پیش از استفاده در محیط واقعی آن را تست کنید.';
    }
    return 'شرایط استفاده، تغییر و انتشار این کد در لایسنس ' . $license . ' آمده است. پیش از استفاده در پروژه‌های تجاری، متن کامل لایسنس را در فایل LICENSE سورس کد یا در صفحهٔ لایسنس بخوانید.';
}

/** Questions every tool page shows (the visible text is also the FAQPage structured data). */
function tool_faq(array $tool, bool $hasGithub, bool $hasFiles): array
{
    $license = $tool['license'] !== '' ? $tool['license'] : 'MIT';
    $title = $tool['title'];
    if ($hasGithub && $hasFiles) {
        $how = 'روی دکمهٔ «دانلود سورس کد» بزنید تا فایل ZIP پروژه را مستقیم از گیتهاب بگیرید یا دستور git clone را کپی کنید. فایل‌های آماده هم در بخش «فایل‌های دانلود» همین صفحه هستند.';
    } elseif ($hasGithub) {
        $how = 'روی دکمهٔ «دانلود سورس کد» بزنید. در پنجره‌ای که باز می‌شود می‌توانید فایل ZIP پروژه را مستقیم از گیتهاب دانلود کنید یا دستور git clone را کپی و در ترمینال اجرا کنید.';
    } else {
        $how = 'در بخش «فایل‌های دانلود» همین صفحه، روی دکمهٔ دانلود کنار فایل مورد نظر بزنید. نیازی به ثبت‌نام نیست.';
    }

    $faq = faq_parse((string) ($tool['faq_text'] ?? ''));
    $faq[] = ['آیا دانلود ' . $title . ' واقعاً رایگان است؟', 'بله. ' . $title . ' کاملاً رایگان است و برای دانلود نیازی به پرداخت، ثبت‌نام یا اشتراک ندارید. سورس کد با لایسنس ' . $license . ' منتشر شده است.'];
    $faq[] = ['لایسنس ' . $license . ' چه اجازه‌ای به من می‌دهد؟', license_answer($license)];
    $faq[] = ['چطور ' . $title . ' را دانلود کنم؟', $how];
    $faq[] = ['اگر در نصب یا شخصی‌سازی به مشکل خوردم چه کنم؟', 'از صفحهٔ تماس برای من پیام بگذارید. برای شخصی‌سازی و پروژه‌های اختصاصی هم همکاری می‌کنم.'];
    return $faq;
}

/** Questions for the landing page. */
function tools_general_faq(): array
{
    return [
        ['آیا این سورس کدها و ابزارها واقعاً رایگان هستند؟', 'بله. همهٔ مورد‌های این بخش رایگان‌اند و برای دانلود نه پرداخت لازم است و نه ثبت‌نام.'],
        ['لایسنس کدها چیست؟', 'بیشتر کدها با لایسنس MIT منتشر می‌شوند. این لایسنس اجازهٔ استفاده در پروژهٔ شخصی و تجاری، تغییر و انتشار دوباره را می‌دهد؛ فقط متن لایسنس و نام سازنده باید در کپی‌ها بماند. لایسنس هر مورد در صفحهٔ خودش نوشته شده است.'],
        ['سورس کد را از کجا دانلود کنم؟', 'در صفحهٔ هر مورد، یا فایل ZIP مستقیم از گیتهاب دانلود می‌شود (و دستور git clone هم آماده است)، یا فایل‌های آماده همان‌جا قرار دارند.'],
        ['می‌توانم کد را برای مشتری‌هایم استفاده کنم؟', 'در لایسنس MIT بله؛ می‌توانید در پروژهٔ مشتری هم استفاده کنید. فقط نباید متن لایسنس را حذف کنید و باید کد را پیش از انتشار تست کنید.'],
    ];
}

/** FAQPage structured data for a list of [question, answer]. */
function schema_faq(string $pageUrl, array $faq): ?array
{
    if (!$faq) {
        return null;
    }
    $entities = [];
    foreach ($faq as [$question, $answer]) {
        $entities[] = ['@type' => 'Question', 'name' => $question, 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $answer]];
    }
    return ['@type' => 'FAQPage', '@id' => $pageUrl . '#faq', 'mainEntity' => $entities];
}

/** Published tools, newest first (the admin order wins: lower sort number first). */
function published_tools(int $categoryId = 0, int $limit = 0, int $exceptId = 0): array
{
    $where = 't.is_published = 1';
    $params = [];
    if ($categoryId > 0) {
        $where .= ' AND t.category_id = ?';
        $params[] = $categoryId;
    }
    if ($exceptId > 0) {
        $where .= ' AND t.id <> ?';
        $params[] = $exceptId;
    }
    $sql = 'SELECT t.*, c.name AS category_name, c.slug AS category_slug
            FROM tools t LEFT JOIN tool_categories c ON c.id = t.category_id
            WHERE ' . $where . ' ORDER BY t.sort, t.id DESC' . ($limit > 0 ? ' LIMIT ' . $limit : '');
    return rows($sql, $params);
}

/** Categories that hold at least one published tool, with that count. */
function tool_categories_in_use(): array
{
    return rows(
        'SELECT c.*, COUNT(t.id) AS total FROM tool_categories c
         JOIN tools t ON t.category_id = c.id AND t.is_published = 1
         GROUP BY c.id, c.slug, c.name, c.description, c.sort ORDER BY c.sort, c.id'
    );
}

function tool_files(int $toolId): array
{
    return rows('SELECT * FROM tool_files WHERE tool_id = ? ORDER BY sort, id', [$toolId]);
}

/** Text for the card of a tool: category name, or "ابزار" when it has none. */
function tool_label(array $tool): string
{
    return (string) (($tool['category_name'] ?? '') !== '' ? $tool['category_name'] : 'ابزار');
}

/* ---------- hidden captcha (proof of work) ----------
 * The visitor's browser solves a small puzzle by itself; nothing is typed or clicked, and no third-party
 * service is involved. A solved puzzle gives a token that is bound to the visitor's address and to one
 * purpose (scope): 'download' for the free downloads, 'contact' for the contact form. Tokens work once. */

const CAPTCHA_ZEROS = 3;          // hex zeros the hash must start with (about 4000 tries)
const CAPTCHA_MIN_SECONDS = 1;    // solving faster than this is refused
const CAPTCHA_MAX_SECONDS = 300;  // a challenge expires after five minutes
const CAPTCHA_TOKEN_SECONDS = 600;
const CAPTCHA_SCOPES = ['download', 'contact'];

function captcha_scope(string $scope): string
{
    return in_array($scope, CAPTCHA_SCOPES, true) ? $scope : 'download';
}

function captcha_secret(): string
{
    $secret = setting('captcha_secret');
    if ($secret === '') {
        $secret = bin2hex(random_bytes(32));
        save_setting('captcha_secret', $secret);
        settings(true);
    }
    return $secret;
}

function captcha_sign(string $scope, string $data): string
{
    return hash_hmac('sha256', $scope . '|' . $data . '|' . client_ip(), captcha_secret());
}

/** A new puzzle "nonce.timestamp.signature" bound to the visitor's address and the scope. */
function captcha_challenge(string $scope = 'download'): string
{
    $s = captcha_scope($scope) === 'contact' ? 'C' : 'D';
    $payload = bin2hex(random_bytes(8)) . '.' . time();
    return $payload . '.' . captcha_sign($s . 'c', $payload);
}

/** Checks the solution of a puzzle; returns a token for that scope, or null when it is wrong, too fast or expired. */
function captcha_solve(string $challenge, string $nonce, string $scope = 'download'): ?string
{
    $s = captcha_scope($scope) === 'contact' ? 'C' : 'D';
    if (!preg_match('~^([0-9a-f]{16})\.(\d{9,11})\.([0-9a-f]{64})$~', $challenge, $m) || !preg_match('~^\d{1,12}$~', $nonce)) {
        return null;
    }
    if (!hash_equals(captcha_sign($s . 'c', $m[1] . '.' . $m[2]), $m[3])) {
        return null;
    }
    $age = time() - (int) $m[2];
    if ($age < CAPTCHA_MIN_SECONDS || $age > CAPTCHA_MAX_SECONDS) {
        return null;
    }
    if (strncmp(hash('sha256', $challenge . ':' . $nonce), str_repeat('0', CAPTCHA_ZEROS), CAPTCHA_ZEROS) !== 0) {
        return null;
    }
    $exp = (string) (time() + CAPTCHA_TOKEN_SECONDS);
    return $exp . '.' . captcha_sign($s . 't', $exp);
}

function captcha_token_expiry(string $token, string $scope = 'download'): int
{
    $s = captcha_scope($scope) === 'contact' ? 'C' : 'D';
    if (!preg_match('~^(\d{9,11})\.([0-9a-f]{64})$~', $token, $m) || (int) $m[1] < time()) {
        return 0;
    }
    return hash_equals(captcha_sign($s . 't', $m[1]), $m[2]) ? (int) $m[1] : 0;
}

function captcha_token_valid(string $token, string $scope = 'download'): bool
{
    return captcha_token_expiry($token, $scope) > 0;
}

/**
 * Uses a token once: true only the first time a valid, unexpired token of this scope is presented.
 * A replayed or forged token returns false. Unused rows are pruned after a day.
 */
function captcha_token_spend(string $token, string $scope = 'download'): bool
{
    $exp = captcha_token_expiry($token, $scope);
    if ($exp <= 0) {
        return false;
    }
    $hash = hash('sha256', $token);
    try {
        q('INSERT INTO captcha_used (token_hash, expires_at) VALUES (?, ?)', [$hash, $exp + 86400]);
    } catch (Throwable $e) {
        return false; // primary key clash: the token was already used
    }
    if (mt_rand(1, 50) === 1) {
        try {
            q('DELETE FROM captcha_used WHERE expires_at < ? LIMIT 500', [time()]);
        } catch (Throwable $e) {
            // Housekeeping only.
        }
    }
    return true;
}
