<?php
/**
 * Article: measuring the effect of the December 2026 Google core update in Search Console
 * (equal-length before/after comparison, query/page/country filters, and signs of a real content effect).
 * Scheduled: saved as a draft with publish_at = 5 Dey 1405, 06:00 Tehran time. publish_due_items() in app/schedule.php
 * publishes it on the first request after that time. Added once per slug, so later edits in the admin panel are never overwritten.
 */

declare(strict_types=1);

return static function (PDO $pdo): void {
    $slug = 'measure-december-2026-core-update-search-console';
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
        'آپدیت هسته‌ای دسامبر ۲۰۲۶ تمام شد؛ تأثیرش را در Search Console چطور بسنجیم؟',
        'آموزش',
        '۵ دی ۱۴۰۵',
        'assets/images/news/measure-december-2026-core-update-search-console-cover.jpg',
        'آپدیت هسته‌ای دسامبر ۲۰۲۶ گوگل کامل شده است. این راهنما نشان می‌دهد چطور با Search Console دو بازهٔ هم‌طول را مقایسه کنید و بفهمید تغییر ترافیک سایت واقعی است یا نوسان معمولی.',
        (string) file_get_contents($dir . 'measure-december-2026-core-update-search-console.intro.html'),
        'assets/images/news/measure-december-2026-core-update-search-console-header.jpg',
        (string) file_get_contents($dir . 'measure-december-2026-core-update-search-console.body.html'),
        'سنجش تأثیر آپدیت هسته‌ای دسامبر ۲۰۲۶ گوگل',
        'آپدیت هسته‌ای دسامبر ۲۰۲۶ گوگل از ۲ تا ۱۸ دسامبر منتشر شد. یاد بگیرید با Search Console دو بازهٔ هم‌طول را مقایسه کنید و قبل از نتیجه‌گیری عجله نکنید.',
        '2026-12-26 06:00:00',
    ]);
};
