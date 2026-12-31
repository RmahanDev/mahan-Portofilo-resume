<?php
/**
 * Blog categories, archive queries, pagination and the search behind the live search box.
 *
 * The catalogue in blog_category_catalog() is the single source of truth for the article categories. The
 * post_categories table holds the rows (name, slug, intro text and SEO fields) and posts.category_id points to
 * one of them; posts.category (the old text column) is kept equal to the category name for the feed and for
 * code that still reads it. Migration 2026_12_26_002 creates the tables and fills them, and
 * blog_sync_post_categories() runs after every batch of migrations so a new article added by a migration is
 * attached to its category as soon as it is inserted (see blog_post_categories() for the slug -> category map).
 */

declare(strict_types=1);

const BLOG_PER_PAGE = 10;
/** Category for a post that has none (and the main topic of the site). */
const BLOG_DEFAULT_CATEGORY = 'web-development';
/** Shortest search query (after normalising) that runs a search. Must match assets/js/blog.js. */
const BLOG_SEARCH_MIN = 2;

/** The eight site categories, in the order they are shown in the chips and the sitemap. */
function blog_category_catalog(): array
{
    return [
        [
            'slug'        => 'seo',
            'name'        => 'آموزش سئو',
            'description' => 'راهنمای عملی سئو برای سایت‌های شخصی و شرکتی: از آپدیت‌های گوگل و ابزار Search Console تا انتخاب کلیدواژه، نوشتن عنوان و توضیح متا، لینک‌سازی داخلی و سئوی تصویر. هر مقاله یک قدم مشخص برای بهتر دیده شدن در گوگل است.',
            'meta_title'  => 'آموزش سئو سایت؛ راهنمای گام‌به‌گام',
            'meta_desc'   => 'آموزش سئو سایت به زبان ساده: از آپدیت‌های گوگل و Search Console تا انتخاب کلیدواژه، عنوان و توضیح متا، لینک‌سازی داخلی و سئوی تصویر.',
        ],
        [
            'slug'        => 'wordpress',
            'name'        => 'آموزش وردپرس',
            'description' => 'آموزش وردپرس برای کسانی که می‌خواهند سایتشان سریع، امن و درست بالا بیاید: رفع کندی سایت، محتوای تکراری و تگ کنونیکال، به‌روزرسانی ایمن با استیجینگ، پشتیبان‌گیری و نصب امن افزونه‌ها.',
            'meta_title'  => 'آموزش وردپرس؛ رفع مشکل، امنیت و سرعت',
            'meta_desc'   => 'آموزش وردپرس از صفر تا رفع مشکل: چرا سایت کند است، محتوای تکراری و تگ کنونیکال، به‌روزرسانی امن با استیجینگ، پشتیبان‌گیری و نصب امن افزونه‌ها.',
        ],
        [
            'slug'        => 'laravel',
            'name'        => 'آموزش لاراول',
            'description' => 'آموزش لاراول برای ساخت وب‌سایت و اپلیکیشن با PHP: صف‌ها و ارسال ایمیل و پیامک بدون کندی، اعتبارسنجی فرم‌ها با Form Request و امن نگه داشتن فایل .env و کلیدهای برنامه.',
            'meta_title'  => 'آموزش لاراول؛ صف، اعتبارسنجی و امنیت',
            'meta_desc'   => 'آموزش لاراول با مثال‌های واقعی: صف‌ها برای ایمیل و پیامک بدون کندی سایت، اعتبارسنجی فرم‌ها با Form Request و محافظت از فایل .env و کلیدهای برنامه.',
        ],
        [
            'slug'        => 'web-development',
            'name'        => 'طراحی سایت و برنامه‌نویسی',
            'description' => 'آموزش طراحی سایت و برنامه‌نویسی از صفر: نقشه راه یادگیری، مسیر شدن به برنامه‌نویس ارشد، ساخت نمونه‌کار و پروژه‌های واقعی؛ برای کسی که می‌خواهد حرفه‌ای وارد بازار کار شود.',
            'meta_title'  => 'طراحی سایت و برنامه‌نویسی؛ مسیر یادگیری',
            'meta_desc'   => 'آموزش طراحی سایت و برنامه‌نویسی: نقشه راه یادگیری، مسیر برنامه‌نویس ارشد، ساخت نمونه‌کار حرفه‌ای و تجربه‌های واقعی از اجرای پروژه‌های وب.',
        ],
        [
            'slug'        => 'career',
            'name'        => 'رزومه و کاریابی',
            'description' => 'راهنمای رزومه‌نویسی و کاریابی در حوزهٔ نرم‌افزار: نوشتن رزومه بدون سابقهٔ کار، ساخت نمونه‌کار حرفه‌ای، آمادگی برای مصاحبهٔ فنی و مذاکره برای پروژه؛ همراه با تجربه‌های واقعی.',
            'meta_title'  => 'رزومه و کاریابی؛ راهنمای استخدام برنامه‌نویس',
            'meta_desc'   => 'راهنمای رزومه‌نویسی و کاریابی برای برنامه‌نویسان و طراحان: رزومه بدون سابقهٔ کار، ساخت نمونه‌کار، آمادگی مصاحبهٔ فنی و تعریف شفاف پروژه و بازنگری‌ها.',
        ],
        [
            'slug'        => 'ai',
            'name'        => 'هوش مصنوعی',
            'description' => 'مقالات هوش مصنوعی دربارهٔ ابزارها و مدل‌های روز: مقایسهٔ API و اشتراک، کار با مدل‌های Claude، امنیت هوش مصنوعی و مفهوم AGI؛ به زبان ساده و برای استفادهٔ کاری.',
            'meta_title'  => 'هوش مصنوعی؛ مقالات و آموزش‌های کاربردی',
            'meta_desc'   => 'مقالات هوش مصنوعی به زبان ساده: مقایسهٔ API و اشتراک، مدل‌های Claude، امنیت هوش مصنوعی، مفهوم AGI و کاربردهای واقعی در کار روزمره.',
        ],
        [
            'slug'        => 'hosting-security',
            'name'        => 'هاست و امنیت سایت',
            'description' => 'هر چیزی که برای امن و پایدار نگه داشتن سایت لازم است: انتخاب هاست و سرور، امنیت نسخهٔ PHP، آسیب‌پذیری‌های بحرانی، ایمیل و SPF و DKIM و DMARC، و جلوگیری از نفوذ.',
            'meta_title'  => 'هاست و امنیت سایت؛ راهنمای انتخاب سرور',
            'meta_desc'   => 'راهنمای هاست و امنیت سایت: انتخاب هاست اشتراکی یا سرور ابری، نسخهٔ امن PHP، آسیب‌پذیری‌های بحرانی، تنظیم SPF و DKIM و DMARC و محافظت از فرم تماس.',
        ],
        [
            'slug'        => 'comparison',
            'name'        => 'مقایسه و انتخاب',
            'description' => 'مقایسه‌های فنی و بی‌تعصب برای انتخاب درست: وردپرس یا لاراول، صفحه‌ساز یا کدنویسی اختصاصی، هاست اشتراکی یا سرور ابری. تفاوت گزینه‌ها و اینکه هر کدام برای چه پروژه‌ای مناسب است.',
            'meta_title'  => 'مقایسه و انتخاب؛ کدام فناوری بهتر است؟',
            'meta_desc'   => 'مقایسه‌های فنی برای انتخاب بهتر: وردپرس یا لاراول، صفحه‌ساز یا کدنویسی اختصاصی، هاست اشتراکی یا سرور ابری؛ تفاوت‌ها و اینکه هر کدام به چه پروژه‌ای می‌خورد.',
        ],
    ];
}

/**
 * Slug -> category slug for every article that existed before categories (the published archive) and for the
 * 30-day content calendar (content-calendar-dey-bahman-1405.xlsx, Dey and Bahman 1405). A migration that adds
 * one of these articles later is attached to the category automatically, even if it only fills posts.category
 * with the category name.
 */
function blog_post_categories(): array
{
    return [
        // Published articles.
        'learn-web-design-roadmap'                     => 'web-development',
        'professional-resume-principles'               => 'career',
        'job-hunting-guide'                            => 'career',
        'wordpress-website-design'                     => 'wordpress',
        'laravel-website-design'                       => 'laravel',
        'wordpress-vs-laravel-which-to-choose'         => 'comparison',
        'claude-api-vs-subscription'                   => 'ai',
        'wordpress-learning-roadmap'                   => 'wordpress',
        'senior-developer-roadmap'                     => 'web-development',
        'wordpress-security-guide'                     => 'wordpress',
        'hire-web-designer-developer'                  => 'career',
        'php-hosting-version-security'                 => 'hosting-security',
        'google-december-2026-update-ai-content'       => 'seo',
        'ai-sandbox-escape'                            => 'ai',
        'what-is-agi'                                  => 'ai',
        'claude-opus-5-6-sonnet-5-6'                   => 'ai',
        'measure-december-2026-core-update-search-console' => 'seo',
        'php2shell-php-critical-vulnerability'         => 'hosting-security',
        // Content calendar: 5 Dey 1405 (2026-12-26) to 4 Bahman 1405 (2027-01-24).
        'january-2027-core-update-preparation'         => 'seo',
        'resume-without-company-experience'            => 'career',
        'search-console-indexing-status-guide'         => 'seo',
        'why-wordpress-site-slow-troubleshooting'      => 'wordpress',
        'submit-sitemap-search-console-guide'          => 'seo',
        'laravel-queue-email-sms-without-slowdown'     => 'laravel',
        'portfolio-for-web-designer-developer'         => 'career',
        'claude-code-site-maintenance-experience'      => 'ai',
        'how-to-pick-main-keyword-without-paid-tools'  => 'seo',
        'wordpress-duplicate-content-canonical'        => 'wordpress',
        'seo-title-and-meta-description-guide'         => 'seo',
        'internal-linking-blog-structure'              => 'seo',
        'wordpress-safe-update-staging-guide'          => 'wordpress',
        'laravel-form-request-validation-tutorial'     => 'laravel',
        'image-seo-filename-alt-size-guide'            => 'seo',
        'laravel-env-secrets-security'                 => 'laravel',
        'shared-vps-cloud-hosting-comparison'          => 'hosting-security',
        'wordpress-backup-and-restore-guide'           => 'wordpress',
        'website-domain-migration-without-ranking-loss' => 'seo',
        'dakhlokharj-sms-app-case-study'               => 'web-development',
        'wabino-emygold-redesign-case-study'           => 'web-development',
        'page-builder-vs-custom-code-wordpress'        => 'comparison',
        'seo-article-brief-prompt-guide'               => 'ai',
        'developer-technical-interview-prep'           => 'career',
        'web-project-scope-define-revisions'           => 'career',
        'contact-form-email-spf-dkim-dmarc'            => 'hosting-security',
        'wordpress-zip-plugin-install-safety'          => 'wordpress',
        'natural-link-building-risks'                  => 'seo',
        'personal-site-content-calendar-guide'         => 'seo',
    ];
}

/** Old free-text categories (before post_categories) -> category slug. */
function blog_legacy_categories(): array
{
    return [
        'آموزش'          => 'web-development',
        'طراحی'          => 'web-development',
        'طراحی سایت'     => 'web-development',
        'برنامه‌نویسی'   => 'web-development',
        'رزومه'          => 'career',
        'کاریابی'        => 'career',
        'مقایسه'         => 'comparison',
        'هوش مصنوعی'     => 'ai',
        'وردپرس'         => 'wordpress',
        'لاراول'         => 'laravel',
        'سئو'            => 'seo',
        'هاست'           => 'hosting-security',
        'امنیت'          => 'hosting-security',
    ];
}

/** Writes the catalogue rows into post_categories (new rows, or refresh the catalogue fields of existing ones). */
function blog_ensure_categories(PDO $pdo): void
{
    $stmt = $pdo->prepare(
        'INSERT INTO post_categories (slug, name, description, meta_title, meta_desc, sort) VALUES (?, ?, ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE name = VALUES(name), description = VALUES(description),
                                 meta_title = VALUES(meta_title), meta_desc = VALUES(meta_desc), sort = VALUES(sort)'
    );
    foreach (blog_category_catalog() as $i => $c) {
        $stmt->execute([$c['slug'], $c['name'], $c['description'], $c['meta_title'], $c['meta_desc'], $i + 1]);
    }
}

/**
 * Gives every post a category: posts.category_id when it is already set (chosen in the admin panel), otherwise
 * the slug map, the category name typed in posts.category, an old category name, or the default category.
 * posts.category (the text column the feed reads) is kept equal to the category name.
 * Does not touch updated_at: a category is not a content change for the article date.
 */
function blog_sync_post_categories(PDO $pdo): void
{
    try {
        $rows = $pdo->query('SELECT id, slug, name FROM post_categories')->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        return; // post_categories does not exist yet
    }
    if (!$rows) {
        return;
    }
    $byId = [];
    $bySlug = [];
    $byName = [];
    foreach ($rows as $c) {
        $byId[(int) $c['id']] = (string) $c['name'];
        $bySlug[$c['slug']] = (int) $c['id'];
        $byName[$c['name']] = (int) $c['id'];
    }
    $defaultId = $bySlug[BLOG_DEFAULT_CATEGORY] ?? (int) array_key_first($byId);
    $map = blog_post_categories();
    $legacy = blog_legacy_categories();

    $posts = $pdo->query('SELECT id, slug, category, category_id FROM posts')->fetchAll(PDO::FETCH_ASSOC);
    $set = $pdo->prepare('UPDATE posts SET category_id = ?, category = ?, updated_at = updated_at WHERE id = ?');
    foreach ($posts as $p) {
        $catId = (int) $p['category_id'];
        if (!isset($byId[$catId])) {
            $text = (string) $p['category'];
            if (isset($map[$p['slug']], $bySlug[$map[$p['slug']]])) {
                $catId = $bySlug[$map[$p['slug']]];
            } elseif (isset($byName[$text])) {
                $catId = $byName[$text];
            } elseif (isset($legacy[$text], $bySlug[$legacy[$text]])) {
                $catId = $bySlug[$legacy[$text]];
            } else {
                $catId = $defaultId;
            }
        }
        if ((int) $p['category_id'] !== $catId || (string) $p['category'] !== $byId[$catId]) {
            $set->execute([$catId, $byId[$catId], (int) $p['id']]);
        }
    }
}

/* ---------- URLs ---------- */

/** Root-relative path of a category archive, with /page/N when $page > 1. */
function blog_category_path(string $slug, int $page = 1): string
{
    return 'Blogs/category/' . rawurlencode($slug) . ($page > 1 ? '/page/' . $page : '');
}

/** Root-relative path of a post. */
function blog_post_path(array $post): string
{
    return 'Blogs/' . rawurlencode((string) $post['slug']);
}

/* ---------- queries ---------- */

function blog_category_by_slug(string $slug): ?array
{
    return row('SELECT * FROM post_categories WHERE slug = ?', [$slug]);
}

/**
 * Categories that have at least one published post, with their count and newest post date (chips, sitemap).
 * Uses correlated subqueries instead of GROUP BY over TEXT columns. A failing query must not take the blog
 * pages down: it returns no categories and writes the database message to the PHP error log.
 */
function blog_categories_in_use(): array
{
    try {
        return rows(
            'SELECT c.*,
                    (SELECT COUNT(*) FROM posts p WHERE p.category_id = c.id AND p.is_published = 1) AS total,
                    (SELECT MAX(p.updated_at) FROM posts p WHERE p.category_id = c.id AND p.is_published = 1) AS lastmod
             FROM post_categories c
             WHERE EXISTS (SELECT 1 FROM posts p WHERE p.category_id = c.id AND p.is_published = 1)
             ORDER BY c.sort, c.id'
        );
    } catch (Throwable $e) {
        error_log('blog_categories_in_use: ' . $e->getMessage());
        return [];
    }
}

/** Published posts (newest first), optionally of one category and with a LIMIT / OFFSET. */
function blog_published_posts(int $categoryId = 0, int $limit = 0, int $offset = 0): array
{
    $where = 'p.is_published = 1';
    $params = [];
    if ($categoryId > 0) {
        $where .= ' AND p.category_id = ?';
        $params[] = $categoryId;
    }
    $sql = 'SELECT p.id, p.slug, p.title, p.date_text, p.cover, p.excerpt, p.views, p.sort,
                   COALESCE(NULLIF(c.name, \'\'), p.category) AS category_name,
                   COALESCE(c.slug, \'\') AS category_slug
            FROM posts p
            LEFT JOIN post_categories c ON c.id = p.category_id
            WHERE ' . $where . '
            ORDER BY p.sort, p.id DESC';
    if ($limit > 0) {
        $sql .= ' LIMIT ' . $limit . ' OFFSET ' . max(0, $offset);
    }
    return rows($sql, $params);
}

/** Number of published posts, in total or in one category. */
function blog_published_count(int $categoryId = 0): int
{
    if ($categoryId > 0) {
        return (int) (row('SELECT COUNT(*) AS n FROM posts WHERE is_published = 1 AND category_id = ?', [$categoryId])['n'] ?? 0);
    }
    return (int) (row('SELECT COUNT(*) AS n FROM posts WHERE is_published = 1')['n'] ?? 0);
}

/** Page numbers for the pager: [1, 2, 0, 7, 8] where 0 is a gap (…). Seven pages or fewer are all shown. */
function blog_page_numbers(int $page, int $totalPages): array
{
    if ($totalPages <= 7) {
        return range(1, $totalPages);
    }
    $out = [1];
    $start = max(2, $page - 1);
    $end = min($totalPages - 1, $page + 1);
    if ($start > 2) {
        $out[] = 0;
    }
    for ($i = $start; $i <= $end; $i++) {
        $out[] = $i;
    }
    if ($end < $totalPages - 1) {
        $out[] = 0;
    }
    $out[] = $totalPages;
    return $out;
}

/* ---------- search ---------- */

/**
 * Lower-case, Persian-normalised text used on both sides of a match: Arabic ي/ك become ی/ک, ة/ۀ become ه,
 * آ/أ/إ become ا, Persian and Arabic digits become Latin digits, ZWNJ and harakat are dropped and every run of
 * punctuation or spaces becomes one space. assets/js/blog.js has the same function.
 */
function blog_search_normalize(string $text): string
{
    static $map = null;
    if ($map === null) {
        $map = [
            'ي' => 'ی', 'ى' => 'ی', 'ئ' => 'ی', 'ك' => 'ک', 'ة' => 'ه', 'ۀ' => 'ه', 'ە' => 'ه',
            'أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ٱ' => 'ا', 'ؤ' => 'و',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            "\u{200c}" => '', "\u{200d}" => '', "\u{200e}" => '', "\u{200f}" => '', "\u{0640}" => '', "\u{feff}" => '',
        ];
    }
    $text = mb_strtolower(strtr($text, $map));
    $text = preg_replace('~[\x{064B}-\x{065F}\x{0670}\x{06D6}-\x{06ED}]~u', '', $text) ?? $text;
    $text = preg_replace('~[^\p{L}\p{N}]+~u', ' ', $text) ?? $text;
    return trim($text);
}

/** True when the query is long enough to search (compact length, spaces ignored). */
function blog_search_ready(string $query): bool
{
    return mb_strlen(str_replace(' ', '', blog_search_normalize($query))) >= BLOG_SEARCH_MIN;
}

/** Search terms of a query (normalised, unique). */
function blog_search_tokens(string $query): array
{
    $norm = blog_search_normalize($query);
    if ($norm === '') {
        return [];
    }
    return array_values(array_unique(explode(' ', $norm)));
}

/**
 * How well a post matches the query: 0 = no match. Every term must be found somewhere; a hit in the title
 * counts more than in the category and the excerpt. The phrase without spaces also matches, so «می شود»
 * finds «می‌شود».
 */
function blog_search_score(array $tokens, string $title, string $excerpt, string $category): int
{
    if (!$tokens) {
        return 0;
    }
    $t = blog_search_normalize($title);
    $c = blog_search_normalize($category);
    $e = blog_search_normalize($excerpt);
    $joined = str_replace(' ', '', $t . ' ' . $c . ' ' . $e);
    $score = 0;
    foreach ($tokens as $tok) {
        if (mb_strpos($t, $tok) !== false) {
            $score += 6;
        } elseif (mb_strpos($c, $tok) !== false) {
            $score += 4;
        } elseif (mb_strpos($e, $tok) !== false) {
            $score += 2;
        } elseif (mb_strpos($joined, $tok) !== false) {
            $score += 1;
        } else {
            return 0;
        }
    }
    return $score + 1;
}

/** Published posts matching the query, best match first (same order as the live search in blog.js). */
function blog_search_posts(string $query): array
{
    $tokens = blog_search_tokens($query);
    if (!blog_search_ready($query)) {
        return [];
    }
    $hits = [];
    foreach (blog_published_posts() as $i => $post) {
        $score = blog_search_score($tokens, (string) $post['title'], (string) $post['excerpt'], (string) $post['category_name']);
        if ($score > 0) {
            $post['score'] = $score;
            $post['_i'] = $i;
            $hits[] = $post;
        }
    }
    usort($hits, static function (array $a, array $b): int {
        return $b['score'] <=> $a['score'] ?: $a['_i'] <=> $b['_i'];
    });
    return $hits;
}

/** One-line result message of the live search; assets/js/blog.js writes the same sentence. */
function blog_search_status(int $count, string $query): string
{
    if ($count > 0) {
        return fa_digits((string) $count) . ' مقاله برای «' . $query . '» پیدا شد';
    }
    return 'مقاله‌ای برای «' . $query . '» پیدا نشد';
}

/** Everything the live search needs for every published post, already sorted like blog_published_posts(). */
function blog_search_index(): array
{
    $out = [];
    foreach (blog_published_posts() as $p) {
        $out[] = [
            'title'       => $p['title'],
            'url'         => url_for(blog_post_path($p)),
            'cover'       => $p['cover'] !== '' ? absolute_url($p['cover']) : '',
            'excerpt'     => $p['excerpt'],
            'date'        => $p['date_text'],
            'category'    => (string) $p['category_name'],
            'categoryUrl' => $p['category_slug'] !== '' ? url_for(blog_category_path((string) $p['category_slug'])) : '',
            'views'       => views_text($p['views'] ?? 0),
        ];
    }
    return $out;
}
