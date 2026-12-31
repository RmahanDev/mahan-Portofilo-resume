<?php
/**
 * Article: how to check a sitemap before submitting it, submit it in Search Console (Sitemaps report), read the status
 * (Success, Has errors, Couldn't fetch), fix the common errors and remove an old sitemap. Calendar item 6 (10 Dey 1405).
 * Scheduled: saved as a draft with publish_at = 10 Dey 1405, 06:00 Tehran time. publish_due_items() in app/schedule.php
 * publishes it on the first request after that time. Added once per slug, so later edits in the admin panel are never overwritten.
 */

declare(strict_types=1);

return static function (PDO $pdo): void {
    $slug = 'submit-sitemap-search-console-guide';
    $exists = $pdo->prepare('SELECT COUNT(*) FROM posts WHERE slug = ?');
    $exists->execute([$slug]);
    $found = (int) $exists->fetchColumn();
    $exists->closeCursor();
    if ($found > 0) {
        return;
    }

    $dir = __DIR__ . '/content/';
    $insert = $pdo->prepare(
        'INSERT INTO posts (slug, title, category, date_text, cover, excerpt, intro_html, header_image, body_html, meta_title, meta_desc, is_published, publish_at, sort)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?, 0)'
    );
    $insert->execute([
        $slug,
        'نقشهٔ سایت (sitemap) را در Search Console ثبت کنید؛ مراحل و خطاهای رایج',
        'آموزش سئو',
        '۱۰ دی ۱۴۰۵',
        'assets/images/news/submit-sitemap-search-console-guide-cover.jpg',
        'نقشهٔ سایت فهرست آدرس‌های مهم سایت است. این راهنما نشان می‌دهد چطور آن را آزمایش و در Search Console ثبت کنید و خطاهای رایج را رفع کنید.',
        (string) file_get_contents($dir . 'submit-sitemap-search-console-guide.intro.html'),
        'assets/images/news/submit-sitemap-search-console-guide-header.jpg',
        (string) file_get_contents($dir . 'submit-sitemap-search-console-guide.body.html'),
        'ثبت نقشهٔ سایت در Search Console؛ راهنمای گام‌به‌گام',
        'نقشهٔ سایت را بسازید، آزمایش کنید و در Search Console ثبت کنید. خطاهای رایج مثل Couldn’t fetch، ریدایرکت و تاریخ نادرست را بشناسید و درست کنید.',
        '2026-12-31 06:00:00',
    ]);
};
