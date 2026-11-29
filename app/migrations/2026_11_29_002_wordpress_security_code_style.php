<?php
/**
 * Fix: code blocks in the WordPress security article were unreadable (dark text on a dark box).
 * Only rewrites the old <pre><code> markup, so later edits made in the admin panel are never overwritten.
 */

declare(strict_types=1);

return static function (PDO $pdo): void {
    $slug = 'wordpress-security-guide';
    $select = $pdo->prepare('SELECT body_html FROM posts WHERE slug = ?');
    $select->execute([$slug]);
    $body = $select->fetchColumn();
    $select->closeCursor();
    if (!is_string($body) || !str_contains($body, '<pre><code>')) {
        return;
    }

    $fixed = str_replace(
        '<pre><code>',
        '<pre style="color:#f5f5f5;background:#1e1d22;direction:ltr;text-align:left;"><code style="color:#f5f5f5;background:none;">',
        $body
    );
    $update = $pdo->prepare('UPDATE posts SET body_html = ? WHERE slug = ?');
    $update->execute([$fixed, $slug]);
};
