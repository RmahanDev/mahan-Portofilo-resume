<?php
/**
 * Article: senior developer roadmap (what a senior does in software design, the principles of team management and the path to senior).
 * Added once per slug, so later edits in the admin panel are never overwritten.
 */

declare(strict_types=1);

return static function (PDO $pdo): void {
    $slug = 'senior-developer-roadmap';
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
        'مسیر تبدیل شدن به سینیور برنامه‌نویس؛ وظایف، هدف و اصول مدیریت تیم',
        'آموزش',
        '۷ آذر ۱۴۰۵',
        'assets/images/news/senior-developer-roadmap-cover.jpg',
        'سینیور برنامه‌نویس کیست، در طراحی نرم‌افزار چه وظیفه‌ای دارد، چه هدفی باید دنبال کند و با چه مراحلی به این سطح می‌رسد؟',
        (string) file_get_contents($dir . 'senior-developer-roadmap.intro.html'),
        'assets/images/news/senior-developer-roadmap-header.jpg',
        (string) file_get_contents($dir . 'senior-developer-roadmap.body.html'),
        'سینیور برنامه‌نویس: وظایف، هدف و مسیر رشد',
        'وظایف سینیور برنامه‌نویس در طراحی نرم‌افزار، هدف او در تیم، اصول مدیریت تیم برنامه‌نویسی و یک مسیر شش‌مرحله‌ای برای رسیدن به سطح سینیور.',
    ]);
};
