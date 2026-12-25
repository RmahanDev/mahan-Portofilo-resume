<?php
/**
 * Article: Claude Opus 5.6 and Sonnet 5.6 (what changed, the new safeguards and usage limits, and what the Google December 2026 core update means for site owners).
 * Added once per slug, so later edits in the admin panel are never overwritten.
 */

declare(strict_types=1);

return static function (PDO $pdo): void {
    $slug = 'claude-opus-5-6-sonnet-5-6';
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
        'Claude Opus 5.6 و Sonnet 5.6 منتشر شد؛ امکانات تازه، محدودیت‌ها و گاردریل‌های جدید',
        'هوش مصنوعی',
        '۴ دی ۱۴۰۵',
        'assets/images/news/claude-opus-5-6-sonnet-5-6-cover.jpg',
        'Claude Opus 5.6 و Sonnet 5.6 با قیمت قبلی منتشر شدند. این مقاله توضیح می‌دهد چه چیزی بهتر شده، کدام حوزه‌ها گاردریل سخت‌گیرانه گرفته‌اند و آپدیت دسامبر گوگل برای سایت شما چه معنایی دارد.',
        (string) file_get_contents($dir . 'claude-opus-5-6-sonnet-5-6.intro.html'),
        'assets/images/news/claude-opus-5-6-sonnet-5-6-header.jpg',
        (string) file_get_contents($dir . 'claude-opus-5-6-sonnet-5-6.body.html'),
        'Claude Opus 5.6 و Sonnet 5.6؛ گاردریل‌ها و محدودیت‌های تازه',
        'Claude Opus 5.6 و Sonnet 5.6 منتشر شدند: امکانات تازه، گاردریل‌ها و محدودیت‌های جدید، و معنای این تغییرات برای سئو بعد از آپدیت دسامبر گوگل.',
    ]);
};
