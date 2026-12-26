<?php
/**
 * Services page (/services): the services from the "چه کاری انجام می‌دهم" list, each with its sub-services.
 *
 * services       one row per service (title, description, icon), shared with the home page section
 * service_items  the sub-services of a service ("این خدمت شامل چه خدماتی است؟"), linked by service_id
 */

declare(strict_types=1);

/** True when the services page is switched on in the admin (تنظیمات صفحه خدمات ← نمایش صفحهٔ خدمات). */
function services_enabled(): bool
{
    return setting('services_enabled') === '1';
}

/**
 * Every service category in display order (title, slug, description, icon), or [] before its table exists.
 * The categories are the filter chips above the services carousel.
 */
function service_categories(): array
{
    try {
        return rows('SELECT * FROM service_categories ORDER BY sort, id');
    } catch (Throwable $e) {
        return [];
    }
}

/** Slug that identifies a category in the filter chips and on its cards (a stable fallback when the slug is empty). */
function service_category_slug(array $category): string
{
    $slug = trim((string) ($category['slug'] ?? ''));
    return $slug !== '' ? $slug : 'cat-' . (int) ($category['id'] ?? 0);
}

/**
 * Every service in display order, each with its sub-services under 'items' and its category (or null) under 'category'.
 * Returns [] when there is no service yet or the migration has not run.
 */
function services_with_items(): array
{
    try {
        $services = rows('SELECT * FROM services ORDER BY sort, id');
        if (!$services) {
            return [];
        }
        $items = rows('SELECT * FROM service_items ORDER BY sort, id');
    } catch (Throwable $e) {
        return []; // the service_items table is created by the migration
    }
    $bySection = [];
    foreach ($items as $item) {
        $bySection[(int) $item['service_id']][] = $item;
    }
    $categories = [];
    foreach (service_categories() as $category) {
        $categories[(int) $category['id']] = $category;
    }
    foreach ($services as &$service) {
        $service['items'] = $bySection[(int) $service['id']] ?? [];
        $service['category'] = $categories[(int) ($service['category_id'] ?? 0)] ?? null;
    }
    unset($service);
    return $services;
}

/** How many services the home page shows before the button to the full list (admin setting, at least 1). */
function services_home_limit(): int
{
    $count = (int) setting('services_home_count', '4');
    return $count >= 1 ? $count : 4;
}

/** Text of the home-page button that opens the full services page. */
function services_more_text(): string
{
    $text = trim(setting('services_more_text'));
    return $text !== '' ? $text : 'نمایش خدمات بیشتر';
}

/**
 * Price line of a service card, e.g. "از ۵٬۰۰۰٬۰۰۰ تا ۱۰٬۰۰۰٬۰۰۰ تومان". Empty only when no amount is filled.
 * price_mode: range (بازهٔ قیمتی), fixed (قیمت ثابت) or monthly (قیمت ماهانه); price_min and price_max are in toman.
 * An empty price_mode means automatic: one filled amount is a fixed price, two amounts make a range. A filled amount
 * is never hidden by the type not being chosen (the admin select starts empty for every service).
 */
function service_price_text(array $service): string
{
    $mode = (string) ($service['price_mode'] ?? '');
    $min = $service['price_min'] ?? null;
    $max = $service['price_max'] ?? null;
    $hasMin = $min !== null && $min !== '';
    $hasMax = $max !== null && $max !== '';
    if (!$hasMin && !$hasMax) {
        return '';
    }
    if (!$hasMin) {
        // Only the maximum field was filled (e.g. the price was typed there): show it as the one price.
        $min = $max;
        $hasMax = false;
    }
    if (!in_array($mode, ['range', 'fixed', 'monthly'], true)) {
        $mode = $hasMax ? 'range' : 'fixed';
    }
    $money = static fn($amount): string => fa_digits(number_format((int) $amount, 0, '', '٬'));
    if ($mode === 'fixed') {
        return $money($min) . ' تومان';
    }
    if ($mode === 'monthly') {
        return $money($min) . ' تومان در ماه';
    }
    if (!$hasMax) {
        return 'از ' . $money($min) . ' تومان';
    }
    $low = min((int) $min, (int) $max);
    $high = max((int) $min, (int) $max);
    return 'از ' . $money($low) . ' تا ' . $money($high) . ' تومان';
}
