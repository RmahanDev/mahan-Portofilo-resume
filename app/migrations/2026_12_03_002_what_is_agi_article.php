<?php
/**
 * Article: what AGI is, how it differs from chatbots and agents, and where today's models stand.
 * Scheduled: saved as a draft with publish_at = 13 Azar 1405, 06:00 Tehran time. publish_due_items() in app/schedule.php
 * publishes it on the first request after that time. Added once per slug, so later edits in the admin panel are never overwritten.
 */

declare(strict_types=1);

return static function (PDO $pdo): void {
    $slug = 'what-is-agi';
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
        'AGI چیست؟ همه از آن حرف می‌زنند، اما کسی تعریف واحدی ندارد',
        'هوش مصنوعی',
        '۱۳ آذر ۱۴۰۵',
        'assets/images/news/what-is-agi-cover.jpg',
        'AGI یعنی هوش مصنوعی‌ای که در بیشتر کارهای فکری با انسان برابری کند. این مقاله توضیح می‌دهد AGI دقیقاً چیست، چه فرقی با چت‌بات و ایجنت دارد، و مدل‌های امروزی کجای این مسیر ایستاده‌اند.',
        (string) file_get_contents($dir . 'what-is-agi.intro.html'),
        'assets/images/news/what-is-agi-header.jpg',
        (string) file_get_contents($dir . 'what-is-agi.body.html'),
        'AGI چیست؟ فرق آن با چت‌بات و ایجنت',
        'تعریف ساده AGI یا هوش عمومی مصنوعی، تفاوت آن با چت‌بات و ایجنت، سطح‌های توانایی و اینکه چرا هنوز تعریف واحدی وجود ندارد.',
        '2026-12-04 06:00:00',
    ]);
};
