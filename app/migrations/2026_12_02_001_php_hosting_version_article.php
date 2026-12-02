<?php
/**
 * Article: the PHP version of a host (why not to rush above 8.3, PHP2Shell and other PHP bugs, and the attacks that reach a site).
 * Added once per slug, so later edits in the admin panel are never overwritten.
 */

declare(strict_types=1);

return static function (PDO $pdo): void {
    $slug = 'php-hosting-version-security';
    $exists = $pdo->prepare('SELECT COUNT(*) FROM posts WHERE slug = ?');
    $exists->execute([$slug]);
    $found = (int) $exists->fetchColumn();
    $exists->closeCursor();
    if ($found > 0) {
        return;
    }

    $dir = __DIR__ . '/content/';
    $insert = $pdo->prepare(
        'INSERT INTO posts (slug, title, category, date_text, cover, excerpt, intro_html, header_image, body_html, meta_title, meta_desc, is_published, sort)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, 0)'
    );
    $insert->execute([
        $slug,
        'نسخهٔ PHP هاست: چرا عجله نکنیم و چه حمله‌هایی سایت را تهدید می‌کند؟',
        'وردپرس',
        '۱۱ آذر ۱۴۰۵',
        'assets/images/news/php-hosting-version-cover.jpg',
        'نسخهٔ PHP هاست چه اثری روی امنیت سایت دارد؟ وضعیت پشتیبانی نسخه‌های ۸.۲ تا ۸.۶، باگ‌های بحرانی PHP2Shell و چک‌لیستی برای پرسیدن از هاست را بخوانید.',
        (string) file_get_contents($dir . 'php-hosting-version-security.intro.html'),
        'assets/images/news/php-hosting-version-header.jpg',
        (string) file_get_contents($dir . 'php-hosting-version-security.body.html'),
        'نسخه PHP هاست: ریسک‌ها، باگ‌ها و حمله‌های رایج',
        'نسخه PHP هاست چه خطری برای سایت دارد؟ پشتیبانی نسخه‌های ۸.۲ تا ۸.۶، باگ بحرانی PHP2Shell و حمله‌های رایج به هاست‌های اشتراکی را با چک‌لیست بخوانید.',
    ]);
};
