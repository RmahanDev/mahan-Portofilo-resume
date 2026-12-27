<?php
require __DIR__ . '/app/bootstrap.php';

$prefix = '';
$active = 'portfolio';
$title = setting('seo_portfolio_title');
$description = setting('seo_portfolio_description');
$boxOuterClass = 'pb-0 portfolio-box';

$categories = rows('SELECT * FROM categories ORDER BY sort, id');
$projects = rows('SELECT * FROM projects WHERE is_published = 1 ORDER BY sort, id');
$projectCats = [];
foreach (rows('SELECT pc.project_id, c.slug FROM project_categories pc JOIN categories c ON c.id = pc.category_id') as $r) {
    $projectCats[$r['project_id']][] = 'category-' . $r['slug'];
}
$projectCatNames = project_category_names();
// A category with nothing published in it would be a dead filter button.
$used = [];
foreach ($projects as $project) {
    foreach ($projectCats[$project['id']] ?? [] as $c) {
        $used[$c] = true;
    }
}
$categories = array_values(array_filter($categories, static fn($c) => isset($used['category-' . $c['slug']])));

$items = [];
foreach ($projects as $i => $project) {
    $items[] = ['@type' => 'ListItem', 'position' => $i + 1, 'url' => url_for('Projects/' . rawurlencode($project['slug'])), 'name' => $project['title']];
}
$schema = schema_page('CollectionPage', 'portfolio', $title, $description !== '' ? $description : setting('site_description'), [[$title, 'portfolio']],
    ['mainEntity' => ['@type' => 'ItemList', 'numberOfItems' => count($items), 'itemListElement' => $items]]);

require __DIR__ . '/app/views/layout_top.php';
?>

                        <div class="pb-3">
                            <h1 class="title title--h1 title__separate"><?= s('portfolio_title') ?></h1>
                        </div>

<?php if (trim(setting('portfolio_intro_html')) !== ''): ?>
                        <div class="caption-post pb-3 portfolio-intro">
                            <?= rich(setting('portfolio_intro_html')) ?>
                        </div>
<?php endif; ?>

<?php if (!$projects): ?>
                        <p class="portfolio-empty"><?= e(setting('portfolio_empty_text', 'نمونه‌کارها به‌زودی اضافه می‌شوند.')) ?></p>
<?php endif; ?>
                        <div class="select">
                            <span class="placeholder"><?= s('portfolio_filter_placeholder') ?></span>
                            <ul class="filter">
                                <li class="filter__item">دسته‌بندی</li>
                                <li class="filter__item active" data-filter="*"><a class="filter__link active"
                                        href="#filter"><?= s('portfolio_filter_all') ?></a></li>
<?php foreach ($categories as $cat): ?>
                                <li class="filter__item" data-filter=".category-<?= e($cat['slug']) ?>"><a class="filter__link"
                                        href="#filter"><?= e($cat['name']) ?></a></li>
<?php endforeach; ?>
                            </ul>
                            <input type="hidden" name="changemetoo" />
                        </div>

                        <div class="gallery-grid js-masonry js-filter-container">
                            <div class="gutter-sizer"></div>
<?php foreach ($projects as $i => $project): ?>
                            <div class="gallery-grid__item <?= e(implode(' ', $projectCats[$project['id']] ?? [])) ?>">
                                <a href="Projects/<?= e(rawurlencode($project['slug'])) ?>">
                                    <div class="gallery-grid__image-wrap">
                                        <img class="gallery-grid__image cover lazyload"
                                            src="<?= asset($project['cover']) ?>" alt="<?= e($project['title']) ?>"<?= $i >= 3 ? ' loading="lazy" decoding="async"' : '' ?> />
                                    </div>
                                    <div class="gallery-grid__caption">
                                        <h3 class="title gallery-grid__title"><?= e($project['title']) ?></h3>
                                        <span class="gallery-grid__category"><?= e($project['card_category'] !== '' ? $project['card_category'] : ($projectCatNames[(int) $project['id']][0] ?? '')) ?><em class="views-badge"><i class="feathericon-eye"></i><?= views_text($project['views'] ?? 0) ?></em></span>
                                    </div>
                                </a>
                            </div>
<?php endforeach; ?>
                        </div>
<?php require __DIR__ . '/app/views/layout_bottom.php';
