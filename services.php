<?php
// Services page (/services): one card per service from "چه کاری انجام می‌دهم", with its sub-services and a contact button.
require __DIR__ . '/app/bootstrap.php';

// Switched off in the admin: the page does not exist for visitors (the menu item and sitemap entry go with it).
if (!services_enabled()) {
    not_found();
}

$prefix = '';
$active = 'services';
$boxOuterClass = 'pb-0';
$path = 'services';

$services = services_with_items();
$pageName = setting('services_page_title', 'خدمات');
$includesTitle = trim(setting('services_includes_title')) !== '' ? setting('services_includes_title') : 'این خدمت شامل چه خدماتی است؟';
$ctaText = trim(setting('services_cta_text')) !== '' ? setting('services_cta_text') : 'تماس با ما';

// Search-result texts: the dedicated SEO fields first, then a sensible fallback.
$title = trim(setting('seo_services_title'));
if ($title === '') {
    $title = $pageName;
}
$description = trim(setting('seo_services_description'));
if ($description === '') {
    $description = meta_text(setting('services_page_intro_html'), 160);
}
$titleSuffix = true;
if (!$services) {
    $robots = 'noindex, follow'; // an empty page should not be indexed yet
}

// Structured data: the page, its breadcrumb, and one Service per card with its list of offered services.
$items = [];
foreach ($services as $i => $service) {
    $offers = [];
    foreach ($service['items'] as $item) {
        $offered = ['@type' => 'Service', 'name' => $item['title']];
        if (trim((string) $item['description']) !== '') {
            $offered['description'] = $item['description'];
        }
        $offers[] = ['@type' => 'Offer', 'itemOffered' => $offered];
    }
    $node = [
        '@type'       => 'Service',
        'name'        => $service['title'],
        'serviceType' => $service['title'],
        'description' => trim((string) $service['description']) !== '' ? $service['description'] : $service['title'],
        'url'         => url_for($path) . '#service-' . (int) $service['id'],
        'provider'    => ['@id' => site_url() . '/#person'],
    ];
    if ($offers) {
        $node['hasOfferCatalog'] = ['@type' => 'OfferCatalog', 'name' => $service['title'], 'itemListElement' => $offers];
    }
    $items[] = ['@type' => 'ListItem', 'position' => $i + 1, 'item' => $node];
}
$schema = schema_page('CollectionPage', $path, $title, $description !== '' ? $description : setting('site_description'), [[$pageName, $path]],
    ['mainEntity' => ['@type' => 'ItemList', 'numberOfItems' => count($items), 'itemListElement' => $items]]);

$extraHead = '    <link rel="stylesheet" type="text/css" href="assets/styles/services.css?v=' . ASSET_VERSION . '" />' . "\n";

require __DIR__ . '/app/views/layout_top.php';
?>

                        <div class="pb-0 pb-sm-2">
                            <h1 class="title title--h1 title__separate"><?= e($pageName) ?></h1>
                        </div>

<?php if (trim(setting('services_page_intro_html')) !== ''): ?>
                        <div class="caption-post pb-3 services-intro">
                            <?= rich(setting('services_page_intro_html')) ?>
                        </div>
<?php endif; ?>

<?php if (!$services): ?>
                        <p class="services-empty"><?= s('services_empty_text') ?></p>
<?php else: ?>
                        <div class="row services-grid">
<?php foreach ($services as $service): $icon = trim((string) $service['icon']); $desc = trim((string) $service['description']); ?>
                            <div class="col-12 col-lg-6">
                                <article class="service-card box box-inner" id="service-<?= (int) $service['id'] ?>">
                                    <header class="service-card__head">
                                        <span class="service-card__icon" aria-hidden="true">
<?php if ($icon !== ''): ?>
                                            <img src="<?= asset($icon) ?>" alt="" loading="lazy" decoding="async" />
<?php else: ?>
                                            <i class="feathericon-layers"></i>
<?php endif; ?>
                                        </span>
                                        <div class="service-card__heading">
                                            <h2 class="title title--h2 service-card__title"><?= e($service['title']) ?></h2>
<?php if ($desc !== ''): ?>
                                            <p class="service-card__desc"><?= e($desc) ?></p>
<?php endif; ?>
                                        </div>
                                    </header>
<?php if ($service['items']): ?>
                                    <div class="service-card__includes">
                                        <h3 class="title service-card__includes-title"><i class="feathericon-check-circle" aria-hidden="true"></i><span><?= e($includesTitle) ?></span></h3>
                                        <ul class="service-card__list">
<?php foreach ($service['items'] as $item): $itemDesc = trim((string) $item['description']); ?>
                                            <li class="service-card__item">
                                                <span class="service-card__check" aria-hidden="true"><i class="feathericon-check"></i></span>
                                                <div class="service-card__item-body">
                                                    <strong><?= e($item['title']) ?></strong>
<?php if ($itemDesc !== ''): ?>
                                                    <span><?= e($itemDesc) ?></span>
<?php endif; ?>
                                                </div>
                                            </li>
<?php endforeach; ?>
                                        </ul>
                                    </div>
<?php endif; ?>
<?php $price = service_price_text($service); $time = trim((string) ($service['time_text'] ?? '')); ?>
<?php if ($price !== '' || $time !== ''): ?>
                                    <dl class="service-card__facts">
<?php if ($price !== ''): ?>
                                        <div class="service-card__fact"><dt>قیمت</dt><dd><?= e($price) ?></dd></div>
<?php endif; ?>
<?php if ($time !== ''): ?>
                                        <div class="service-card__fact"><dt>زمان طراحی</dt><dd><?= e($time) ?></dd></div>
<?php endif; ?>
                                    </dl>
<?php endif; ?>
                                    <footer class="service-card__foot">
                                        <a class="btn service-card__cta" href="contact" aria-label="<?= e($ctaText . ' برای ' . $service['title']) ?>"><i class="font-icon icon-phone" aria-hidden="true"></i><span><?= e($ctaText) ?></span></a>
                                    </footer>
                                </article>
                            </div>
<?php endforeach; ?>
                        </div>
<?php endif; ?>
<?php require __DIR__ . '/app/views/layout_bottom.php';
