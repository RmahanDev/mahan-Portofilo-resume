<?php
/**
 * Article: the December 2026 Google core update and AI-generated content (why Google became sensitive to scaled AI pages, and how to write pages that rank).
 * Added once per slug, so later edits in the admin panel are never overwritten.
 */

declare(strict_types=1);

return static function (PDO $pdo): void {
    $slug = 'google-december-2026-update-ai-content';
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
        'آپدیت دسامبر ۲۰۲۶ گوگل و محتوای AI؛ چرا گوگل حساس شد؟',
        'هوش مصنوعی',
        '۱۱ آذر ۱۴۰۵',
        'assets/images/news/google-december-2026-update-cover.jpg',
        'گوگل آپدیت هسته‌ای دسامبر ۲۰۲۶ را اعلام کرده است. این آپدیت چه تغییری دارد، چرا گوگل روی محتوای انبوه تولیدشده با AI سخت‌گیر شده و چطور مقاله‌ای بنویسیم که رتبه بگیرد؟',
        (string) file_get_contents($dir . 'google-december-2026-update-ai-content.intro.html'),
        'assets/images/news/google-december-2026-update-header.jpg',
        (string) file_get_contents($dir . 'google-december-2026-update-ai-content.body.html'),
        'آپدیت دسامبر ۲۰۲۶ گوگل و محتوای AI؛ توضیح کامل',
        'آپدیت هسته‌ای دسامبر ۲۰۲۶ گوگل چیست، کی منتشر می‌شود و چرا گوگل روی محتوای انبوه تولیدشده با هوش مصنوعی حساس شده؟ راهنمای عملی برای رتبه گرفتن.',
    ]);
};
