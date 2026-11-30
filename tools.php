<?php
// Free source code landing page (/Free-Tools) and category pages (/Free-Tools/category/{slug}), see .htaccess.
$catSlug = (string) ($_GET['cat'] ?? '');
$GLOBALS['ROOT_DEPTH'] = $catSlug !== '' ? 2 : 0;
require __DIR__ . '/app/bootstrap.php';

$prefix = $catSlug !== '' ? '../../' : '';
$active = 'tools';

$category = null;
if ($catSlug !== '') {
    $category = row('SELECT * FROM tool_categories WHERE slug = ?', [$catSlug]);
    if (!$category) {
        not_found($prefix);
    }
}

$tools = published_tools($category ? (int) $category['id'] : 0);
$categories = tool_categories_in_use();

$path = $category ? 'Free-Tools/category/' . rawurlencode($category['slug']) : 'Free-Tools';
$canonicalPath = $path;
$pageName = $category ? 'دانلود رایگان سورس کد ' . $category['name'] : setting('tools_title');
$title = $category ? $pageName : setting('seo_tools_title');
$description = $category
    ? meta_text($category['description'] !== '' ? $category['description'] : 'دانلود رایگان سورس کد و ابزارهای ' . $category['name'] . ' با لایسنس آزاد. بدون ثبت‌نام و پرداخت.', 160)
    : setting('seo_tools_description');
$titleSuffix = true;
if (!$tools) {
    $robots = 'noindex, follow';
}
$boxOuterClass = 'pb-0';

$faq = tools_general_faq();
$items = [];
foreach ($tools as $i => $tool) {
    $items[] = ['@type' => 'ListItem', 'position' => $i + 1, 'url' => url_for(tool_url_path($tool)), 'name' => tool_heading($tool)];
}
$trail = [[setting('tools_title'), 'Free-Tools']];
if ($category) {
    $trail[] = [$pageName, $path];
}
$schema = schema_page('CollectionPage', $path, $pageName, $description !== '' ? $description : setting('site_description'), $trail,
    ['mainEntity' => ['@type' => 'ItemList', 'numberOfItems' => count($items), 'itemListElement' => $items], 'isAccessibleForFree' => true]);
if ($tools) {
    $schema[] = schema_faq(url_for($path), $faq);
}

$extraHead = '    <link rel="stylesheet" type="text/css" href="' . $prefix . 'assets/styles/tools.css?v=' . ASSET_VERSION . '" />' . "\n";

require __DIR__ . '/app/views/layout_top.php';
?>

                        <div class="pb-0 pb-sm-2">
                            <h1 class="title title--h1 title__separate"><?= $category ? e($pageName) : s('tools_title') ?></h1>
                        </div>

                        <div class="caption-post pb-3">
<?php if ($category): ?>
                            <p><?= e($category['description']) ?></p>
<?php else: ?>
                            <?= rich(setting('tools_intro_html'), $prefix) ?>
<?php endif; ?>
                        </div>

<?php if ($categories): ?>
                        <ul class="tool-chips" aria-label="دسته‌بندی">
                            <li><a href="<?= $prefix ?>Free-Tools"<?= !$category ? ' class="is-active"' : '' ?>>همه</a></li>
<?php foreach ($categories as $c): ?>
                            <li><a href="<?= $prefix ?>Free-Tools/category/<?= e(rawurlencode($c['slug'])) ?>"<?= $category && (int) $category['id'] === (int) $c['id'] ? ' class="is-active"' : '' ?>><?= e($c['name']) ?> (<?= fa_digits((string) $c['total']) ?>)</a></li>
<?php endforeach; ?>
                        </ul>
<?php endif; ?>

                        <div class="news-grid">
<?php if (!$tools): ?>
                            <p style="font-size: 45px;"><?= s('tools_empty_text') ?></p>
<?php endif; ?>
<?php foreach ($tools as $i => $tool): $url = $prefix . tool_url_path($tool); $img = $tool['cover'] !== '' ? $tool['cover'] : $tool['header_image']; ?>
                            <article class="news-item box tool-card">
                                <div class="news-item__image-wrap tool-card__media">
                                    <a class="news-item__link" href="<?= e($url) ?>" aria-label="<?= e(tool_heading($tool)) ?>"></a>
<?php if ($img !== ''): ?>
                                    <img class="cover lazyload" src="<?= asset($img, $prefix) ?>" alt="<?= e(tool_heading($tool)) ?>"<?= $i >= 3 ? ' loading="lazy" decoding="async"' : '' ?> />
<?php else: ?>
                                    <div class="tool-card__noimage"><i class="feathericon-package" aria-hidden="true"></i></div>
<?php endif; ?>
                                    <span class="free-badge"><i class="feathericon-gift" aria-hidden="true"></i>رایگان</span>
                                </div>
                                <div class="news-item__caption">
                                    <div class="news-item__date"><span><?= e(tool_label($tool)) ?></span><?= e($tool['license'] !== '' ? $tool['license'] : '') ?><em class="views-badge"><i class="feathericon-download"></i><?= views_text($tool['downloads'] ?? 0) ?></em></div>
                                    <h2 class="title title--h2"><a href="<?= e($url) ?>"><?= e(tool_heading($tool)) ?></a></h2>
                                    <p><?= e($tool['excerpt']) ?></p>
                                </div>
                            </article>
<?php endforeach; ?>
                        </div>

<?php if ($tools): ?>
                        <section class="tool-faq caption-post" style="margin-top:2.5rem">
                            <h2 class="title title--h2">سؤالات متداول دانلود رایگان سورس کد</h2>
<?php foreach ($faq as [$question, $answer]): ?>
                            <details>
                                <summary><?= e($question) ?></summary>
                                <p><?= e($answer) ?></p>
                            </details>
<?php endforeach; ?>
                        </section>
<?php endif; ?>
<?php require __DIR__ . '/app/views/layout_bottom.php';
