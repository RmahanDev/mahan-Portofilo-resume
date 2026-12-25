<?php
/**
 * Services page (/services): the sub-services listed under each service ("این خدمت شامل چه خدماتی است؟").
 *
 * The services themselves are the existing `services` rows ("چه کاری انجام می‌دهم"), so nothing is entered twice.
 * service_items holds one row per sub-service, linked to its service by service_id (deleted with it).
 * Texts are inserted only while the setting does not exist, so anything edited in the admin is kept.
 */

declare(strict_types=1);

return static function (PDO $pdo): void {
    $pdo->exec('CREATE TABLE IF NOT EXISTS service_items (
        id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        service_id  INT UNSIGNED NOT NULL,
        title       VARCHAR(300) NOT NULL,
        description TEXT         NOT NULL,
        sort        INT NOT NULL DEFAULT 0,
        KEY idx_service_items_service (service_id),
        CONSTRAINT fk_service_items_service FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');

    $defaults = [
        'services_enabled'         => '1',
        'nav_services'             => 'خدمات',
        'services_page_title'      => 'خدمات',
        'services_page_intro_html' => '<p>در این بخش خدماتی را که ارائه می‌دهم می‌بینید. برای هر خدمت، فهرست دقیق کارهایی که در آن انجام می‌شود آمده است تا پیش از شروع همکاری بدانید چه چیزی دریافت می‌کنید. برای سفارش یا مشاوره، از دکمهٔ «تماس با ما» زیر هر خدمت استفاده کنید.</p>',
        'services_includes_title'  => 'این خدمت شامل چه خدماتی است؟',
        'services_cta_text'        => 'تماس با ما',
        'services_empty_text'      => 'به‌زودی خدمات این بخش اضافه می‌شود.',
        'seo_services_title'       => 'خدمات ماهان رضایی | طراحی وب و مدیریت IT',
        'seo_services_description' => 'خدمات ماهان رضایی: طراحی و توسعهٔ وب با PHP و لاراول، وردپرس، مدیریت IT و امنیت شبکه. جزئیات کامل هر خدمت را ببینید و برای سفارش تماس بگیرید.',
    ];
    $read  = $pdo->prepare('SELECT COUNT(*) FROM settings WHERE k = ?');
    $write = $pdo->prepare('INSERT INTO settings (k, v) VALUES (?, ?)');
    foreach ($defaults as $key => $value) {
        $read->execute([$key]);
        $exists = (int) $read->fetchColumn() > 0;
        $read->closeCursor();
        if (!$exists) {
            $write->execute([$key, $value]);
        }
    }
};
