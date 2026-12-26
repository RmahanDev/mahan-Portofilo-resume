<?php
// Create / edit form for any resource defined in app/admin/resources.php.
require dirname(__DIR__) . '/app/admin/core.php';
require_admin();

$res = resource((string) ($_GET['r'] ?? ''));
$table = $res['table'];
$fields = $res['fields'];
$id = (int) ($_GET['id'] ?? 0);
$item = $id ? row("SELECT * FROM {$table} WHERE id = ?", [$id]) : null;
if ($id && !$item) {
    flash('error', 'مورد پیدا نشد.');
    redirect('list.php?r=' . $res['key']);
}

/** Columns that live on the row itself (not pivot/gallery helpers). */
$columns = array_filter($fields, static fn($d) => !in_array($d['type'], ['categories', 'gallery', 'files'], true));

// A request bigger than post_max_size arrives with an empty $_POST; say so instead of "invalid request".
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$_POST && !$_FILES && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    flash('error', 'حجم کل فایل‌ها از سقف هاست بیشتر است (post_max_size = ' . ini_get('post_max_size') . '). فایل‌ها را کمتر یا کوچک‌تر انتخاب کنید یا از لینک گیتهاب استفاده کنید.');
    redirect('edit.php?r=' . $res['key'] . ($id ? '&id=' . $id : ''));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_post();
    $data = [];
    $newFiles = [];
    try {
        foreach ($columns as $name => $def) {
            $data[$name] = read_field($name, $def);
        }
        // posts.category (the text column the feed and older code read) mirrors the chosen category row.
        if ($table === 'posts' && array_key_exists('category_id', $data)) {
            $chosen = row('SELECT id, name FROM post_categories WHERE id = ?', [(int) $data['category_id']]);
            if (!$chosen) {
                throw new RuntimeException('دستهٔ انتخاب‌شده پیدا نشد؛ یک دستهٔ دیگر انتخاب کنید.');
            }
            $data['category_id'] = (int) $chosen['id'];
            $data['category'] = $chosen['name'];
        }
        if ($table === 'tools' && ($data['slug'] ?? '') === 'category') {
            throw new RuntimeException('آدرس «category» برای صفحهٔ دسته‌ها رزرو شده است.');
        }

        // The publish choice (draft, now or scheduled) sets both is_published and publish_at.
        if (isset($fields['publish_at'])) {
            [$data['is_published'], $data['publish_at']] = schedule_read_choice('publish_at', $item);
            if ($data['publish_at'] !== null && array_key_exists('date_text', $data)) {
                $data['date_text'] = schedule_date_text($data['date_text'], $item ?? [], $data['publish_at']);
            }
        }

        foreach ($columns as $name => $def) {
            if ($def['type'] !== 'slug') {
                continue;
            }
            if ($data[$name] === '') {
                $source = (string) ($data[$def['from'] ?? ''] ?? '');
                $ascii = trim(strtolower(preg_replace('~[^A-Za-z0-9]+~', '-', $source)), '-');
                $data[$name] = $ascii !== '' ? $ascii : rtrim($res['key'], 's') . '-' . substr(bin2hex(random_bytes(3)), 0, 6);
            }
            $taken = row("SELECT id FROM {$table} WHERE {$name} = ? AND id <> ?", [$data[$name], $id]);
            if ($taken) {
                throw new RuntimeException('آدرس «' . $data[$name] . '» قبلا استفاده شده، یک آدرس دیگر انتخاب کنید.');
            }
        }

        // Source-code files: read before the transaction so a bad upload cancels the whole save.
        if (isset($fields['files'])) {
            foreach (upload_list('files_new') as $file) {
                $stored = store_download_file($file);
                if ($stored !== null) {
                    $newFiles[] = $stored;
                }
            }
        }

        db()->beginTransaction();
        if ($item) {
            $set = implode(', ', array_map(static fn($c) => "{$c} = ?", array_keys($data)));
            q("UPDATE {$table} SET {$set} WHERE id = ?", array_merge(array_values($data), [$id]));
        } else {
            $data['sort'] = (int) row("SELECT COALESCE(MAX(sort), 0) + 1 AS n FROM {$table}")['n'];
            $cols = implode(', ', array_keys($data));
            $marks = implode(', ', array_fill(0, count($data), '?'));
            q("INSERT INTO {$table} ({$cols}) VALUES ({$marks})", array_values($data));
            $id = (int) db()->lastInsertId();
        }

        if (isset($fields['categories'])) {
            q('DELETE FROM project_categories WHERE project_id = ?', [$id]);
            foreach ((array) ($_POST['categories'] ?? []) as $cid) {
                q('INSERT IGNORE INTO project_categories (project_id, category_id) VALUES (?, ?)', [$id, (int) $cid]);
            }
        }

        if (isset($fields['images'])) {
            foreach ((array) ($_POST['gallery'] ?? []) as $imgId => $g) {
                if (!empty($g['delete'])) {
                    q('DELETE FROM project_images WHERE id = ? AND project_id = ?', [(int) $imgId, $id]);
                } else {
                    q('UPDATE project_images SET sort = ? WHERE id = ? AND project_id = ?', [(int) ($g['sort'] ?? 0), (int) $imgId, $id]);
                }
            }
            $next = (int) row('SELECT COALESCE(MAX(sort), 0) AS n FROM project_images WHERE project_id = ?', [$id])['n'];
            foreach (upload_list('gallery_new') as $file) {
                $path = store_upload($file);
                if ($path !== null) {
                    [$w, $h] = image_size($path);
                    q('INSERT INTO project_images (project_id, path, width, height, sort) VALUES (?, ?, ?, ?, ?)', [$id, $path, $w, $h, ++$next]);
                }
            }
        }
        $removedFiles = [];
        if (isset($fields['files'])) {
            foreach ((array) ($_POST['files'] ?? []) as $fileId => $f) {
                if (!empty($f['delete'])) {
                    $old = row('SELECT path FROM tool_files WHERE id = ? AND tool_id = ?', [(int) $fileId, $id]);
                    if ($old) {
                        $removedFiles[] = $old['path'];
                        q('DELETE FROM tool_files WHERE id = ? AND tool_id = ?', [(int) $fileId, $id]);
                    }
                } else {
                    q('UPDATE tool_files SET sort = ? WHERE id = ? AND tool_id = ?', [(int) ($f['sort'] ?? 0), (int) $fileId, $id]);
                }
            }
            $nextFile = (int) row('SELECT COALESCE(MAX(sort), 0) AS n FROM tool_files WHERE tool_id = ?', [$id])['n'];
            foreach ($newFiles as $nf) {
                q('INSERT INTO tool_files (tool_id, name, path, size, sort) VALUES (?, ?, ?, ?, ?)', [$id, $nf['name'], $nf['path'], $nf['size'], ++$nextFile]);
            }
        }
        db()->commit();
        foreach ($removedFiles as $p) {
            delete_download_file($p);
        }

        if (($data['publish_at'] ?? null) !== null) {
            flash('success', $res['singular'] . ' ذخیره شد و در ' . schedule_label($data['publish_at']) . ' منتشر می‌شود.');
        } else {
            flash('success', $res['singular'] . ' ذخیره شد.');
        }
        redirect('edit.php?r=' . $res['key'] . '&id=' . $id);
    } catch (RuntimeException $ex) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
        foreach ($newFiles as $nf) {
            delete_download_file($nf['path']);
        }
        flash('error', $ex->getMessage());
        // Keep what the user typed so nothing is lost.
        $item = array_merge($item ?? [], $data, $_POST);
    }
}

$values = [];
foreach ($fields as $name => $def) {
    if ($def['type'] === 'categories') {
        $values[$name] = isset($_POST['categories'])
            ? array_map('intval', (array) $_POST['categories'])
            : ($id ? array_map('intval', array_column(rows('SELECT category_id FROM project_categories WHERE project_id = ?', [$id]), 'category_id')) : []);
    } elseif ($def['type'] === 'schedule') {
        $values[$name] = ['published' => $item ? (bool) ($item['is_published'] ?? 0) : true, 'at' => $item[$name] ?? null];
    } elseif (!in_array($def['type'], ['gallery', 'files'], true)) {
        $values[$name] = $item[$name] ?? field_default($def);
        if ($name === ($res['filter'] ?? null) && !$item && isset($_GET['f'])) {
            $values[$name] = (string) $_GET['f'];
        }
    }
}
$gallery = ($id && isset($fields['images']))
    ? rows('SELECT * FROM project_images WHERE project_id = ? ORDER BY sort, id', [$id])
    : [];
$toolFiles = ($id && isset($fields['files']))
    ? rows('SELECT * FROM tool_files WHERE tool_id = ? ORDER BY sort, id', [$id])
    : [];

$pageTitle = ($item && $id ? 'ویرایش ' : 'افزودن ') . $res['singular'];
$menu = in_array($res['key'], ['projects', 'posts', 'tools'], true) ? $res['key']
    : ($res['key'] === 'tool_categories' ? 'tools'
        : ($res['key'] === 'post_categories' ? 'posts' : 'settings-' . ($res['group'] ?? 'portfolio')));

require dirname(__DIR__) . '/app/admin/layout_top.php';
?>
                        <div class="admin-toolbar">
                            <a class="admin-link" href="list.php?r=<?= e($res['key']) ?>"><i class="feathericon-arrow-right"></i> بازگشت به <?= e($res['title']) ?></a>
<?php if ($id && !empty($res['view_url']) && !empty($item['is_published'])): ?>
                            <a class="admin-link" target="_blank" href="../<?= e(str_replace('{slug}', rawurlencode($item['slug']), $res['view_url'])) ?>"><i class="feathericon-eye"></i> مشاهده در سایت</a>
<?php endif; ?>
                        </div>

                        <form method="post" enctype="multipart/form-data" class="admin-form box box-inner">
                            <?= csrf_field() ?>
                            <div class="row">
<?php foreach ($fields as $name => $def): ?>
<?php if (!empty($def['hidden'])): continue; endif; ?>
<?php if ($def['type'] === 'files'): ?>
                                <div class="col-12">
                                    <div class="form-group">
                                        <label class="admin-label"><?= e($def['label']) ?></label>
<?php if ($toolFiles): ?>
                                        <div class="admin-files">
<?php foreach ($toolFiles as $tf): ?>
                                            <div class="admin-files__item">
                                                <i class="feathericon-file" aria-hidden="true"></i>
                                                <span class="admin-files__name" dir="auto"><?= e($tf['name']) ?></span>
                                                <span class="admin-muted"><?= e(format_bytes((int) $tf['size'])) ?> · <?= views_text($tf['downloads']) ?> دانلود</span>
                                                <label>ترتیب <input type="number" class="input form-control" name="files[<?= (int) $tf['id'] ?>][sort]" value="<?= (int) $tf['sort'] ?>"></label>
                                                <label class="admin-gallery__del"><input class="form-check-input" type="checkbox" name="files[<?= (int) $tf['id'] ?>][delete]" value="1"> حذف</label>
                                            </div>
<?php endforeach; ?>
                                        </div>
<?php endif; ?>
                                        <label class="btn btn--small admin-image__upload mt-2"><i class="feathericon-upload"></i> افزودن فایل (هر نوع فایل)
                                            <input type="file" name="files_new[]" multiple hidden data-count-label data-noun="فایل">
                                        </label>
                                        <span class="admin-help" data-count-output></span>
                                        <div class="admin-help">سقف هاست برای هر فایل <?= e((string) ini_get('upload_max_filesize')) ?> و برای کل ارسال <?= e((string) ini_get('post_max_size')) ?> است. فایل‌های سنگین را بهتر است با لینک گیتهاب بگذارید تا سرور سنگین نشود.</div>
                                    </div>
                                </div>
<?php elseif ($def['type'] === 'gallery'): ?>
                                <div class="col-12">
                                    <div class="form-group">
                                        <label class="admin-label"><?= e($def['label']) ?></label>
<?php if ($gallery): ?>
                                        <div class="admin-gallery">
<?php foreach ($gallery as $img): ?>
                                            <div class="admin-gallery__item">
                                                <img src="<?= asset($img['path'], '../') ?>" alt="">
                                                <div class="admin-gallery__meta">
                                                    <label>ترتیب <input type="number" class="input form-control" name="gallery[<?= (int) $img['id'] ?>][sort]" value="<?= (int) $img['sort'] ?>"></label>
                                                    <label class="admin-gallery__del"><input class="form-check-input" type="checkbox" name="gallery[<?= (int) $img['id'] ?>][delete]" value="1"> حذف</label>
                                                </div>
                                            </div>
<?php endforeach; ?>
                                        </div>
<?php endif; ?>
                                        <label class="btn btn--small admin-image__upload mt-2"><i class="feathericon-upload"></i> افزودن تصاویر به گالری
                                            <input type="file" name="gallery_new[]" accept="image/*" multiple hidden data-count-label>
                                        </label>
                                        <span class="admin-help" data-count-output></span>
                                    </div>
                                </div>
<?php else: ?>
                                <?= render_field($name, $def, $values[$name]) ?>
<?php endif; ?>
<?php endforeach; ?>
                            </div>
                            <div class="admin-actions">
                                <button type="submit" class="btn"><i class="feathericon-save"></i> ذخیره</button>
                            </div>
                        </form>
<?php require dirname(__DIR__) . '/app/admin/layout_bottom.php';
