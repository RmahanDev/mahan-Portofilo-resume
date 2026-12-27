<?php
/**
 * Article: the January 2027 Google core update (preannounced 16 Dec 2026, scheduled for January 2027;
 * focus on content evaluation including freshness, especially for longer, more complex questions) and
 * what a site owner can prepare today. Scheduled: saved as a draft with publish_at = 6 Dey 1405, 06:00 Tehran time.
 * publish_due_items() in app/schedule.php publishes it on the first request after that time.
 * Added once per slug, so later edits in the admin panel are never overwritten.
 */

declare(strict_types=1);

return static function (PDO $pdo): void {
    $slug = 'january-2027-core-update-preparation';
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
        'آپدیت هسته‌ای ژانویه ۲۰۲۷ اعلام شد؛ سایت شما چه آمادگی‌ای لازم دارد؟',
        'آموزش سئو',
        '۶ دی ۱۴۰۵',
        'assets/images/news/january-2027-core-update-preparation-cover.jpg',
        'گوگل آپدیت هسته‌ای ژانویه ۲۰۲۷ را اعلام کرده است. این راهنما می‌گوید تمرکز آپدیت کجاست، کدام کارها امروز ارزش دارد و کدام‌ها وقت شما را می‌گیرد.',
        (string) file_get_contents($dir . 'january-2027-core-update-preparation.intro.html'),
        'assets/images/news/january-2027-core-update-preparation-header.jpg',
        (string) file_get_contents($dir . 'january-2027-core-update-preparation.body.html'),
        'آپدیت هسته‌ای ژانویه ۲۰۲۷ گوگل؛ آمادگی سایت',
        'گوگل آپدیت هسته‌ای ژانویه ۲۰۲۷ را اعلام کرده و روی تازگی محتوا تمرکز دارد. ببینید امروز چه کاری ارزش دارد و چه کاری وقت شما را می‌گیرد.',
        '2026-12-27 06:00:00',
    ]);
};
