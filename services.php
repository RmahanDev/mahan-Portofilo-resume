<?php
// Services page (/services): a category filter above a one-card-per-slide carousel; every card lists its sub-services and has a contact button.
require __DIR__ . '/app/bootstrap.php';

// Switched off in the admin: the page does not exist for visitors (the menu item and sitemap entry go with it).
if (!services_enabled()) {
    not_found();
}

$prefix = '';
$active = 'services';
$boxOuterClass = 'pb-0 services-box';
$path = 'services';

$services = services_with_items();
$categories = service_categories();
$pageName = setting('services_page_title', 'خدمات');
$includesTitle = trim(setting('services_includes_title')) !== '' ? setting('services_includes_title') : 'این خدمت شامل چه خدماتی است؟';
$ctaText = trim(setting('services_cta_text')) !== '' ? setting('services_cta_text') : 'تماس با ما';
$totalCount = count($services);
$totalFa = fa_digits((string) $totalCount);

// How many services each category has; a category with no service gets no chip, so a filter can never open an empty carousel.
$categoryCounts = [];
foreach ($services as $service) {
    $cid = (int) ($service['category_id'] ?? 0);
    if ($cid > 0) {
        $categoryCounts[$cid] = ($categoryCounts[$cid] ?? 0) + 1;
    }
}
$chips = array_values(array_filter($categories, static fn(array $category): bool => ($categoryCounts[(int) $category['id']] ?? 0) > 0));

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
$extraScripts = '    <script src="assets/js/services.js?v=' . ASSET_VERSION . '"></script>' . "\n";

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
                        <section class="services-browser" aria-label="فهرست خدمات">
<?php if ($chips): ?>
                            <div class="services-filter" role="group" aria-label="فیلتر خدمات بر اساس دسته‌بندی">
                                <button type="button" class="services-chip is-active" data-services-filter="all" aria-pressed="true">
                                    <span class="services-chip__icon" aria-hidden="true"><i class="feathericon-grid"></i></span>
                                    <span class="services-chip__name">همه</span>
                                    <span class="services-chip__count"><?= e($totalFa) ?></span>
                                </button>
<?php foreach ($chips as $category): $catSlug = service_category_slug($category); $catIcon = trim((string) $category['icon']); $catCount = $categoryCounts[(int) $category['id']] ?? 0; ?>
                                <button type="button" class="services-chip" data-services-filter="<?= e($catSlug) ?>" aria-pressed="false">
                                    <span class="services-chip__icon" aria-hidden="true">
<?php if ($catIcon !== ''): ?>
                                        <img src="<?= asset($catIcon) ?>" alt="" width="22" height="22" loading="lazy" decoding="async" />
<?php else: ?>
                                        <i class="feathericon-layers"></i>
<?php endif; ?>
                                    </span>
                                    <span class="services-chip__name"><?= e($category['title']) ?></span>
                                    <span class="services-chip__count"><?= e(fa_digits((string) $catCount)) ?></span>
                                </button>
<?php endforeach; ?>
                            </div>
<?php endif; ?>

                            <div class="services-carousel-shell">
                                <div class="services-carousel swiper-container js-carousel-services" role="region" aria-roledescription="carousel" aria-label="کارت‌های خدمات">
                                    <div class="swiper-wrapper services-carousel__track">
    <?php foreach ($services as $service): $icon = trim((string) $service['icon']); $desc = trim((string) $service['description']); $cat = $service['category'] ?? null; $catSlug = $cat ? service_category_slug($cat) : ''; ?>
                                        <div class="swiper-slide services-carousel__slide" data-services-category="<?= e($catSlug) ?>" role="group" aria-roledescription="slide" aria-label="<?= e($service['title']) ?>">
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
    <?php if ($cat): $catBadgeIcon = trim((string) $cat['icon']); ?>
                                                        <span class="service-card__badge">
                                                            <span class="service-card__badge-icon" aria-hidden="true">
    <?php if ($catBadgeIcon !== ''): ?>
                                                                <img src="<?= asset($catBadgeIcon) ?>" alt="" width="16" height="16" loading="lazy" decoding="async" />
    <?php else: ?>
                                                                <i class="feathericon-layers"></i>
    <?php endif; ?>
                                                            </span>
                                                            <span><?= e($cat['title']) ?></span>
                                                        </span>
    <?php endif; ?>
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
    <?php foreach ($service['items'] as $item): $itemDesc = trim((string) $item['description']); $itemIcon = trim((string) ($item['icon'] ?? '')); ?>
                                                        <li class="service-card__item">
    <?php if ($itemIcon !== ''): ?>
                                                            <span class="service-card__item-icon" aria-hidden="true"><i class="<?= e($itemIcon) ?>"></i></span>
    <?php else: ?>
                                                            <span class="service-card__check" aria-hidden="true"><i class="feathericon-check"></i></span>
    <?php endif; ?>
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
    <?php $price = service_price_text($service); $time = fa_digits(trim((string) ($service['time_text'] ?? ''))); ?>
    <?php if ($price !== '' || $time !== ''): ?>
                                                <dl class="service-card__facts">
    <?php if ($price !== ''): ?>
                                                    <div class="service-card__fact service-card__fact--price">
                                                        <dt class="service-card__fact-label"><span class="service-card__fact-icon" aria-hidden="true"><img src="<?= asset('assets/icons/icon-price.svg') ?>" alt="" width="22" height="22" loading="lazy" decoding="async" /></span><span>قیمت</span></dt>
                                                        <dd class="service-card__fact-value"><?= e($price) ?></dd>
                                                    </div>
    <?php endif; ?>
    <?php if ($time !== ''): ?>
                                                    <div class="service-card__fact service-card__fact--time">
                                                        <dt class="service-card__fact-label"><span class="service-card__fact-icon" aria-hidden="true"><img src="<?= asset('assets/icons/icon-time.svg') ?>" alt="" width="22" height="22" loading="lazy" decoding="async" /></span><span>زمان طراحی</span></dt>
                                                        <dd class="service-card__fact-value"><?= e($time) ?></dd>
                                                    </div>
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
                                    <div class="services-carousel__controls">
                                        <div class="services-carousel__arrow services-carousel__arrow--prev js-services-prev" role="button" tabindex="0" aria-label="خدمت قبلی"><i class="feathericon-chevron-right" aria-hidden="true"></i></div>
                                        <div class="services-carousel__pagination swiper-pagination"></div>
                                        <span class="services-carousel__counter" data-services-counter aria-hidden="true"></span>
                                        <div class="services-carousel__arrow services-carousel__arrow--next js-services-next" role="button" tabindex="0" aria-label="خدمت بعدی"><i class="feathericon-chevron-left" aria-hidden="true"></i></div>
                                    </div>
                                </div>
                            </div>
                            <p class="sr-only" role="status" data-services-status></p>
                        </section>
<?php endif; ?>
<?php require __DIR__ . '/app/views/layout_bottom.php';
