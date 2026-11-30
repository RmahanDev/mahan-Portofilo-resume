<?php
// Import articles and projects into the free source-code section.
// The originals are only read: nothing is changed in /Blogs or /Projects. Imported items start as drafts,
// so the GitHub link or files can be added before they go public.
require dirname(__DIR__) . '/app/admin/core.php';
require_admin();

/** [type => [label, table, url prefix]] */
$sources = [
    'post'    => ['مقاله‌های وبلاگ', 'posts', 'Blogs/'],
    'project' => ['نمونه‌کارها', 'projects', 'Projects/'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_post();
    $made = [];
    $skipped = 0;
    foreach ($sources as $type => [$label, $table, $urlPrefix]) {
        foreach ((array) ($_POST[$type] ?? []) as $sid) {
            $sid = (int) $sid;
            $src = row("SELECT * FROM {$table} WHERE id = ?", [$sid]);
            $already = row('SELECT id FROM tools WHERE source_type = ? AND source_id = ?', [$type, $sid]);
            if (!$src || $already) {
                $skipped++;
                continue;
            }
            $slug = trim(strtolower((string) preg_replace('~[^A-Za-z0-9]+~', '-', (string) $src['slug'])), '-');
            $slug = $slug !== '' && $slug !== 'category' ? $slug : 'source-' . substr(bin2hex(random_bytes(3)), 0, 6);
            for ($n = 2, $base = $slug; row('SELECT id FROM tools WHERE slug = ?', [$slug]); $n++) {
                $slug = $base . '-' . $n;
            }
            $excerpt = trim((string) ($src['excerpt'] ?? ''));
            if ($excerpt === '') {
                $excerpt = trim((string) $src['meta_desc']) !== '' ? (string) $src['meta_desc'] : meta_text((string) $src['body_html'], 160);
            }
            $sort = (int) row('SELECT COALESCE(MAX(sort), 0) + 1 AS n FROM tools')['n'];
            q(
                'INSERT INTO tools (slug, title, cover, header_image, excerpt, date_text, body_html, faq_text, source_type, source_id, is_published, sort)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?)',
                [$slug, $src['title'], $src['cover'], $src['header_image'], $excerpt, $src['date_text'], '', '', $type, $sid, $sort]
            );
            $made[] = (int) db()->lastInsertId();
        }
    }
    if ($made) {
        flash('success', count($made) . ' مورد به‌صورت پیش‌نویس اضافه شد. لینک گیتهاب یا فایل را اضافه کنید و بعد منتشرش کنید.' . ($skipped ? ' ' . $skipped . ' مورد قبلا اضافه شده بود.' : ''));
        redirect(count($made) === 1 ? 'edit.php?r=tools&id=' . $made[0] : 'list.php?r=tools');
    }
    flash('error', $skipped ? 'موردهای انتخاب‌شده قبلا اضافه شده بودند.' : 'موردی انتخاب نشد.');
    redirect('import.php');
}

$imported = [];
foreach (rows("SELECT source_type, source_id FROM tools WHERE source_type <> ''") as $r) {
    $imported[$r['source_type'] . ':' . $r['source_id']] = true;
}

$pageTitle = 'افزودن سورس کد از مقاله‌ها و نمونه‌کارها';
$menu = 'tools';
require dirname(__DIR__) . '/app/admin/layout_top.php';
?>
                        <div class="admin-toolbar">
                            <a class="admin-link" href="list.php?r=tools"><i class="feathericon-arrow-right"></i> بازگشت به دانلود رایگان سورس کد</a>
                        </div>

                        <div class="admin-alert admin-alert--success">مقاله یا نمونه‌کار انتخاب‌شده فقط خوانده می‌شود و در وبلاگ یا نمونه‌کارها هیچ تغییری نمی‌کند. صفحهٔ سورس کد جدا ساخته می‌شود؛ برچسب «رایگان» و قیمت ۰ فقط در همان صفحه دیده می‌شود. متن کامل مقاله کپی نمی‌شود (برای جلوگیری از محتوای تکراری در گوگل)؛ در صفحهٔ سورس کد لینکی به آن می‌ماند.</div>

                        <form method="post" class="admin-form box box-inner">
                            <?= csrf_field() ?>
<?php foreach ($sources as $type => [$label, $table, $urlPrefix]):
    $items = rows("SELECT id, slug, title, cover, is_published FROM {$table} ORDER BY sort, id DESC");
?>
                            <h2 class="title title--h2"><?= e($label) ?></h2>
<?php if (!$items): ?>
                            <p class="admin-muted">موردی وجود ندارد.</p>
<?php endif; ?>
                            <div class="admin-checks">
<?php foreach ($items as $it): $done = isset($imported[$type . ':' . $it['id']]); $cid = 'imp_' . $type . '_' . (int) $it['id']; ?>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="<?= e($cid) ?>" name="<?= e($type) ?>[]" value="<?= (int) $it['id'] ?>"<?= $done ? ' disabled' : '' ?>>
                                    <label class="form-check-label" for="<?= e($cid) ?>"><?= e($it['title']) ?><?= $it['is_published'] ? '' : ' (پیش‌نویس)' ?><?= $done ? ' ← قبلا اضافه شده' : '' ?></label>
                                </div>
<?php endforeach; ?>
                            </div>
<?php endforeach; ?>
                            <div class="admin-actions">
                                <button type="submit" class="btn"><i class="feathericon-download-cloud"></i> افزودن موردهای انتخاب‌شده به سورس کدها</button>
                            </div>
                        </form>
<?php require dirname(__DIR__) . '/app/admin/layout_bottom.php';
