<?php
/**
 * Text update (2026-12-24) for the "learn-web-design-roadmap" article.
 * Appends an update note and new sections, read from content/updates/learn-web-design-roadmap.html, to the end of the body,
 * and refreshes the meta description. It only appends, so text already in the database is kept.
 * The data-update marker stops a second append when the block is already there.
 */

declare(strict_types=1);

return static function (PDO $pdo): void {
    $slug   = 'learn-web-design-roadmap';
    $marker = 'data-update="2026-12-24"';
    $add    = trim((string) file_get_contents(__DIR__ . '/content/updates/learn-web-design-roadmap.html'));
    $meta   = 'نقشهٔ راه یادگیری طراحی سایت از صفر: HTML، CSS، JavaScript و اصول طراحی، به همراه چک‌لیست کیفیت صفحه پیش از تحویل و پاسخ پرسش‌های رایج شروع کار.';

    $select = $pdo->prepare('SELECT body_html FROM posts WHERE slug = ?');
    $select->execute([$slug]);
    $body = $select->fetchColumn();
    $select->closeCursor();
    if (!is_string($body) || $body === '' || str_contains($body, $marker)) {
        return;
    }

    $body  = rtrim($body);
    $close = '</div>';
    if (str_starts_with($body, '<div class="caption-post">') && str_ends_with($body, $close)) {
        $body = substr($body, 0, -strlen($close)) . "\n" . $add . "\n" . $close;
    } else {
        $body .= "\n" . $add;
    }

    $update = $pdo->prepare('UPDATE posts SET body_html = ?, meta_desc = ? WHERE slug = ?');
    $update->execute([$body, $meta, $slug]);
};
