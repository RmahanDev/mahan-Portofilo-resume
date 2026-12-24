<?php
/**
 * Two redesign projects made with Wabino: the Wabino agency site (wabino.agency) and the Emygold gold market (emygoldmarket.ir).
 * Items that already exist (same slug) are left untouched, so text edited in the admin is never overwritten.
 */

declare(strict_types=1);

return static function (PDO $pdo): void {
    $projects = [
        [
            'slug'         => 'wabino-website',
            'file'         => 'wabino',
            'title'        => 'وب‌سایت wabino.agency',
            'heading_html' => 'وب‌سایت wabino.agency<br/>بازطراحی با همکاری وابینو',
            'client'       => 'وابینو',
            'image'        => 'assets/images/projects/wabino.jpg',
            'header'       => 'assets/images/projects/wabino-header.jpg',
            'meta_title'   => 'نمونه‌کار بازطراحی وب‌سایت وابینو | آژانس دیجیتال مارکتینگ',
            'meta_desc'    => 'نمونه‌کار بازطراحی وب‌سایت wabino.agency با همکاری وابینو؛ آژانس توسعه کسب‌وکار و دیجیتال مارکتینگ در کرج با خدمات طراحی سایت، سئو و برندینگ.',
        ],
        [
            'slug'         => 'emygoldmarket-website',
            'file'         => 'emygoldmarket',
            'title'        => 'وب‌سایت emygoldmarket.ir',
            'heading_html' => 'وب‌سایت امی گلد<br/>بازطراحی فروشگاه آنلاین طلا با همکاری وابینو',
            'client'       => 'امی گلد',
            'image'        => 'assets/images/projects/emygoldmarket.jpg',
            'header'       => 'assets/images/projects/emygoldmarket-header.jpg',
            'meta_title'   => 'نمونه‌کار بازطراحی سایت امی گلد | خرید آنلاین طلا',
            'meta_desc'    => 'نمونه‌کار بازطراحی وب‌سایت emygoldmarket.ir با همکاری وابینو؛ خرید آنلاین و حضوری طلا با قیمت لحظه‌ای، فاکتور معتبر و شعبه‌های گوهردشت کرج و هشتگرد.',
        ],
    ];

    // Primary category first (the card label falls back to it), then the UI tag.
    $categories = [];
    $lookup = $pdo->prepare('SELECT id FROM categories WHERE slug = ?');
    foreach (['website', 'frontend'] as $slug) {
        $lookup->execute([$slug]);
        $id = (int) $lookup->fetchColumn();
        $lookup->closeCursor();
        if ($id > 0) {
            $categories[] = $id;
        }
    }

    $exists = $pdo->prepare('SELECT COUNT(*) FROM projects WHERE slug = ?');
    $insert = $pdo->prepare(
        'INSERT INTO projects (slug, title, card_category, cover, heading_html, header_image, client, category_label, date_text, body_html, meta_title, meta_desc, is_published, sort)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?)'
    );
    $link = $pdo->prepare('INSERT INTO project_categories (project_id, category_id) VALUES (?, ?)');
    $dir  = __DIR__ . '/content/';

    foreach ($projects as $p) {
        $exists->execute([$p['slug']]);
        $found = (int) $exists->fetchColumn();
        $exists->closeCursor();
        if ($found > 0) {
            continue;
        }
        $insert->execute([
            $p['slug'],
            $p['title'],
            '',
            $p['image'],
            $p['heading_html'],
            $p['header'],
            $p['client'],
            '',
            '',
            (string) file_get_contents($dir . $p['file'] . '.body.html'),
            $p['meta_title'],
            $p['meta_desc'],
            0,
        ]);
        $projectId = (int) $pdo->lastInsertId();
        foreach ($categories as $categoryId) {
            $link->execute([$projectId, $categoryId]);
        }
    }
};
