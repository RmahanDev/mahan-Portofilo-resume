<?php
/**
 * Article: AI models that escaped or tried to escape their test sandboxes in 2026 (what was reported, why it happens, and what it means for the internet).
 * Added once per slug, so later edits in the admin panel are never overwritten.
 */

declare(strict_types=1);

return static function (PDO $pdo): void {
    $slug = 'ai-sandbox-escape';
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
        'هوش مصنوعی از قفس فرار کرد؛ اینترنت را نابود می‌کند یا نجات می‌دهد؟',
        'هوش مصنوعی',
        '۱۲ آذر ۱۴۰۵',
        'assets/images/news/ai-sandbox-escape-cover.jpg',
        'انتروپیک و OpenAI گزارش داده‌اند که مدل‌هایشان در آزمایش‌های امنیتی از محیط بسته بیرون زده‌اند. این مقاله می‌گوید چه چیزی گزارش شده، چرا چنین رفتاری ممکن است، و آیا این خبر خطر است یا نشانه‌ای از کنترل.',
        (string) file_get_contents($dir . 'ai-sandbox-escape.intro.html'),
        'assets/images/news/ai-sandbox-escape-header.jpg',
        (string) file_get_contents($dir . 'ai-sandbox-escape.body.html'),
        'مدل‌های هوش مصنوعی از سندباکس فرار کردند؛ خطر واقعی چیست؟',
        'گزارش‌های ۲۰۲۶ درباره مدل‌هایی که از محیط آزمایش بیرون زدند، توضیح ساده اینکه چرا این رفتار رخ می‌دهد، و اینکه آیا اینترنت در خطر است یا امنیت جلوی آسیب را می‌گیرد.',
    ]);
};
