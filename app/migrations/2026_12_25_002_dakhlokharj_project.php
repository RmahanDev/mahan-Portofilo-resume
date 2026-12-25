<?php
/**
 * Portfolio item for the Dakhl-o-Kharj SMS app (Android, Kotlin, REST API), plus its category "اپلیکیشن موبایل".
 * The category is added once (looked up by slug). An item that already exists (same slug) is left untouched,
 * so text edited in the admin is never overwritten.
 */

declare(strict_types=1);

return static function (PDO $pdo): void {
    $one = static function (string $sql, array $params = []) use ($pdo) {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $value = $stmt->fetchColumn();
        $stmt->closeCursor();
        return $value;
    };

    $categoryId = (int) $one('SELECT id FROM categories WHERE slug = ?', ['mobile-app']);
    // Sort 2 equals web-app's sort, so the new category is listed right after it (ties are ordered by id).
    if ($categoryId === 0) {
        $pdo->prepare('INSERT INTO categories (slug, name, sort) VALUES (?, ?, ?)')
            ->execute(['mobile-app', 'اپلیکیشن موبایل', 2]);
        $categoryId = (int) $pdo->lastInsertId();
    }

    $slug = 'dakhlokharj-sms-app';
    if ((int) $one('SELECT COUNT(*) FROM projects WHERE slug = ?', [$slug]) > 0) {
        return;
    }

    $pdo->prepare(
        'INSERT INTO projects (slug, title, card_category, cover, heading_html, header_image, client, category_label, date_text, body_html, meta_title, meta_desc, is_published, sort)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?)'
    )->execute([
        $slug,
        'اپلیکیشن دخل‌وخرج پیامکی',
        '',
        'assets/images/projects/dakhlokharj.jpg',
        'اپلیکیشن دخل‌وخرج پیامکی<br/>حساب‌وکتاب خودکار از روی پیامک بانک',
        'assets/images/projects/dakhlokharj-header.jpg',
        '',
        '',
        '',
        (string) file_get_contents(__DIR__ . '/content/dakhlokharj.body.html'),
        'نمونه‌کار اپلیکیشن دخل‌وخرج پیامکی | حساب‌وکتاب خودکار از پیامک بانک',
        'نمونه‌کار اپلیکیشن اندروید دخل‌وخرج پیامکی با Kotlin؛ ثبت خودکار دخل و خرج از روی پیامک بانک، بودجهٔ ماهانه، گزارش و تقویم شمسی. دانلود رایگان.',
        0,
    ]);
    $projectId = (int) $pdo->lastInsertId();
    $pdo->prepare('INSERT INTO project_categories (project_id, category_id) VALUES (?, ?)')
        ->execute([$projectId, $categoryId]);
};
