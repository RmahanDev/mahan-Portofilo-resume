<?php
/**
 * Article: why a published page is not in Google, and what each Search Console indexing status means
 * (discovered, crawled, duplicate, noindex, robots.txt) with the next step for each one. Calendar item 4 (8 Dey 1405).
 * Scheduled: saved as a draft with publish_at = 8 Dey 1405, 06:00 Tehran time. publish_due_items() in app/schedule.php
 * publishes it on the first request after that time. Added once per slug, so later edits in the admin panel are never overwritten.
 */

declare(strict_types=1);

return static function (PDO $pdo): void {
    $slug = 'search-console-indexing-status-guide';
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
        'مقاله‌ام در گوگل دیده نمی‌شود؛ وضعیت‌های ایندکس را در Search Console بخوانید',
        'آموزش سئو',
        '۸ دی ۱۴۰۵',
        'assets/images/news/search-console-indexing-status-guide-cover.jpg',
        'صفحهٔ شما منتشر شده اما در گوگل نیست؟ این راهنما وضعیت‌های رایج ایندکس در Search Console را توضیح می‌دهد و برای هر کدام کار بعدی را مشخص می‌کند.',
        (string) file_get_contents($dir . 'search-console-indexing-status-guide.intro.html'),
        'assets/images/news/search-console-indexing-status-guide-header.jpg',
        (string) file_get_contents($dir . 'search-console-indexing-status-guide.body.html'),
        'مقاله در گوگل ایندکس نمی‌شود؟ راهنمای Search Console',
        'چرا صفحهٔ سایت در گوگل دیده نمی‌شود؟ وضعیت‌های «کشف‌شده»، «خزیده‌شده» و «ایندکس نشده» را در Search Console بخوانید و قدم بعدی را بدانید.',
        '2026-12-29 06:00:00',
    ]);
};
