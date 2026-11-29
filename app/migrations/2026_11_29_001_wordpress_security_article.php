<?php
/**
 * Article: WordPress security (free plugins with official links, one professional paid plugin, the basic hardening steps and where to download plugins safely).
 * Added once per slug, so later edits in the admin panel are never overwritten.
 */

declare(strict_types=1);

return static function (PDO $pdo): void {
    $slug = 'wordpress-security-guide';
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
        'امنیت وردپرس: افزونه‌های رایگان و پولی و قدم‌های عملی برای جلوگیری از حمله',
        'وردپرس',
        '۸ آذر ۱۴۰۵',
        'assets/images/news/wordpress-security-cover.jpg',
        'کدام افزونه‌های امنیتی وردپرس رایگان و معتبرند، کدام افزونهٔ پولی حرفه‌ای است، و با چه تنظیماتی می‌توان سایت را در برابر حمله‌های رایج محافظت کرد؟',
        (string) file_get_contents($dir . 'wordpress-security-guide.intro.html'),
        'assets/images/news/wordpress-security-header.jpg',
        (string) file_get_contents($dir . 'wordpress-security-guide.body.html'),
        'امنیت وردپرس: افزونه‌های رایگان و پولی و قدم‌های عملی',
        'افزونه‌های امنیتی رایگان وردپرس با لینک نصب رسمی، یک افزونهٔ پولی حرفه‌ای با لینک خرید و قدم‌های ساده برای جلوگیری از حمله‌های رایج.',
    ]);
};
