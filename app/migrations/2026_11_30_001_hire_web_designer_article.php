<?php
/**
 * Article: hiring a web designer or developer (writing a brief, choosing a freelancer, agency or hire, checking samples, what a developer's salary depends on, and the contract).
 * Added once per slug, so later edits in the admin panel are never overwritten.
 */

declare(strict_types=1);

return static function (PDO $pdo): void {
    $slug = 'hire-web-designer-developer';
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
        'استخدام طراحی سایت و برنامه‌نویس: راهنمای کامل انتخاب، حقوق و قرارداد',
        'کاریابی',
        '۹ آذر ۱۴۰۵',
        'assets/images/news/hire-web-designer-cover.jpg',
        'چطور طراح سایت یا برنامه‌نویس مناسب را پیدا کنیم، حقوق برنامه‌نویس از چه چیزی تعیین می‌شود، ساخت نرم‌افزار و طراحی سایت را چطور بسپاریم و قرارداد را چطور بنویسیم؟',
        (string) file_get_contents($dir . 'hire-web-designer-developer.intro.html'),
        'assets/images/news/hire-web-designer-header.jpg',
        (string) file_get_contents($dir . 'hire-web-designer-developer.body.html'),
        'استخدام طراحی سایت و برنامه‌نویس: راهنمای کامل',
        'راهنمای استخدام طراحی سایت و برنامه‌نویس: بریف، انتخاب فریلنسر یا آژانس، بررسی نمونه‌کار، حقوق برنامه‌نویس، ساخت نرم‌افزار و قرارداد.',
    ]);
};
