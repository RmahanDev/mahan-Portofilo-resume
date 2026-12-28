<?php
/**
 * Article: resume for a programmer without company experience, how to describe a personal project
 * (problem, role, stack, result) with a hypothetical before/after example. Scheduled: saved as a draft
 * with publish_at = 7 Dey 1405, 06:00 Tehran time. publish_due_items() in app/schedule.php publishes it
 * on the first request after that time. Added once per slug, so later edits in the admin panel are never overwritten.
 */

declare(strict_types=1);

return static function (PDO $pdo): void {
    $slug = 'resume-without-company-experience';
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
        'رزومهٔ برنامه‌نویس بدون تجربهٔ شرکتی؛ پروژهٔ شخصی را چطور بنویسیم؟',
        'رزومه و کاریابی',
        '۷ دی ۱۴۰۵',
        'assets/images/news/resume-without-company-experience-cover.jpg',
        'بدون تجربهٔ شرکتی هم می‌توانید رزومهٔ قوی داشته باشید. این راهنما نشان می‌دهد چطور پروژه‌های شخصی را با مسئله، نقش، فناوری و نتیجه بنویسید.',
        (string) file_get_contents($dir . 'resume-without-company-experience.intro.html'),
        'assets/images/news/resume-without-company-experience-header.jpg',
        (string) file_get_contents($dir . 'resume-without-company-experience.body.html'),
        'رزومهٔ برنامه‌نویس بدون تجربه؛ با پروژهٔ شخصی',
        'تجربهٔ شرکتی ندارید؟ پروژه‌های شخصی را طوری در رزومه بنویسید که مسئله، نقش، فناوری و نتیجه‌شان روشن باشد. یک مثال فرضی قبل و بعد هم آمده است.',
        '2026-12-28 06:00:00',
    ]);
};
