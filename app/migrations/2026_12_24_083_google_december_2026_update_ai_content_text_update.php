<?php
/**
 * Text update (2026-12-24) for the "google-december-2026-update-ai-content" article.
 * Inserts the update note and the new sections (additions, FAQ, optional summary), read from
 * content/updates/google-december-2026-update-ai-content.html, right after the opening "جواب کوتاه" callout, so the changed
 * text sits near the top, and refreshes the meta description.
 * The data-update marker stops a second insert.
 * The fragment starts with the update note and has exactly two parts, split on the FORM_SEP line.
 */

declare(strict_types=1);

return static function (PDO $pdo): void {
    $slug   = 'google-december-2026-update-ai-content';
    $marker = 'data-update="2026-12-24"';
    $file   = __DIR__ . '/content/updates/google-december-2026-update-ai-content.html';
    $meta   = 'آپدیت دسامبر ۲۰۲۶ گوگل چه زمانی منتشر شد و چه شد، چطور افت رتبه را بررسی کنیم و مرز استفاده از محتوای هوش مصنوعی کجاست؛ با چک‌لیست عملی.';

    $select = $pdo->prepare('SELECT body_html FROM posts WHERE slug = ?');
    $select->execute([$slug]);
    $body = $select->fetchColumn();
    $select->closeCursor();
    if (!is_string($body) || $body === '' || str_contains($body, $marker) || !is_file($file)) {
        return;
    }

    $parts = explode("<!--FORM_SEP-->\n", rtrim((string) file_get_contents($file)), 2);
    $note  = trim($parts[0]);
    $add   = trim($parts[1] ?? '');

    // Anchor: the opening "جواب کوتاه" callout, its first three lines, in front of the old body.
    if (!preg_match('~^(\s*<div class="caption-post">\n<div class="callout">\n<strong class="callout__title">[^<]*</strong>\n<p>.*?</p>\n</div>\n)(.*)$~su', $body, $m)) {
        return;
    }

    $body = $m[1] . "\n" . $note . "\n" . ($add !== '' ? $add . "\n" : '') . $m[2];

    $update = $pdo->prepare('UPDATE posts SET body_html = ?, meta_desc = ? WHERE slug = ?');
    $update->execute([$body, $meta, $slug]);
};
