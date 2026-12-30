<?php
/**
 * Article: why a WordPress site is slow and a step-by-step troubleshooting order (measure first, then page cache,
 * images, plugins and theme, then PHP version and hosting), Core Web Vitals thresholds and why speed is only one
 * factor. Calendar item 5 (9 Dey 1405).
 * Scheduled: saved as a draft with publish_at = 9 Dey 1405, 06:00 Tehran time. publish_due_items() in app/schedule.php
 * publishes it on the first request after that time. Added once per slug, so later edits in the admin panel are never overwritten.
 */

declare(strict_types=1);

return static function (PDO $pdo): void {
    $slug = 'why-wordpress-site-slow-troubleshooting';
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
        'چرا سایت وردپرسی من کند است؟ عیب‌یابی گام‌به‌گام تا رفع مشکل',
        'آموزش وردپرس',
        '۹ دی ۱۴۰۵',
        'assets/images/news/why-wordpress-site-slow-troubleshooting-cover.jpg',
        'سایت وردپرسی کند است؟ این راهنما علت‌ها را به ترتیب پیدا می‌کند: از اندازه‌گیری تا هاست، تصویر، افزونه و کش، و می‌گوید هر مرحله چه اثری دارد.',
        (string) file_get_contents($dir . 'why-wordpress-site-slow-troubleshooting.intro.html'),
        'assets/images/news/why-wordpress-site-slow-troubleshooting-header.jpg',
        (string) file_get_contents($dir . 'why-wordpress-site-slow-troubleshooting.body.html'),
        'عیب‌یابی کندی سایت وردپرس؛ راهنمای گام‌به‌گام',
        'سایت وردپرسی شما کند است؟ علت‌های رایج مثل هاست ضعیف، تصویر سنگین، افزونهٔ زیاد و نبود کش را پیدا کنید و با ترتیب درست رفعشان کنید.',
        '2026-12-30 06:00:00',
    ]);
};
