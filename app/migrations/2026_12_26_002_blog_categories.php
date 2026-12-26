<?php
/**
 * Blog categories: the post_categories table (name, slug, intro text and SEO fields), posts.category_id, the eight
 * site categories, and the category of every article (the published archive and the 30-day content calendar).
 *
 * posts.category (the old text column, still read by the feed) is filled with the category name so every page,
 * the RSS feed and the structured data show the same name. Pages: /Blogs/category/{slug} (blog-category.php).
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/blog.php';

return static function (PDO $pdo): void {
    $pdo->exec('CREATE TABLE IF NOT EXISTS post_categories (
        id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        name        VARCHAR(150) NOT NULL,
        slug        VARCHAR(150) NOT NULL UNIQUE,
        description TEXT         NOT NULL,
        meta_title  VARCHAR(300) NOT NULL DEFAULT \'\',
        meta_desc   VARCHAR(500) NOT NULL DEFAULT \'\',
        sort        INT NOT NULL DEFAULT 0
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');

    $has = $pdo->query("SHOW COLUMNS FROM posts LIKE 'category_id'");
    $exists = $has->fetch() !== false;
    $has->closeCursor();
    if (!$exists) {
        $pdo->exec('ALTER TABLE posts ADD COLUMN category_id INT UNSIGNED NOT NULL DEFAULT 0 AFTER category');
    }

    $idx = $pdo->query("SHOW INDEX FROM posts WHERE Key_name = 'idx_posts_category'");
    $indexed = $idx->fetch() !== false;
    $idx->closeCursor();
    if (!$indexed) {
        $pdo->exec('ALTER TABLE posts ADD INDEX idx_posts_category (category_id)');
    }

    blog_ensure_categories($pdo);
    blog_sync_post_categories($pdo);
};
