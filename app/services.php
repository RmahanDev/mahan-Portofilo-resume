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
 * Every service in display order, each with its sub-services under 'items'.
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
    foreach ($services as &$service) {
        $service['items'] = $bySection[(int) $service['id']] ?? [];
    }
    unset($service);
    return $services;
}
