<?php
/**
 * Article: Laravel queues (Laravel 13) for sending email and SMS without slowing down the request. Covers the problem with
 * synchronous sending, Job + dispatch, queue:work, Supervisor, tries/backoff/failed_jobs and SMS security notes.
 * Calendar item 7 (11 Dey 1405).
 * Scheduled: saved as a draft with publish_at = 11 Dey 1405, 06:00 Tehran time. publish_due_items() in app/schedule.php
 * publishes it on the first request after that time. Added once per slug, so later edits in the admin panel are never overwritten.
 */

declare(strict_types=1);

return static function (PDO $pdo): void {
    $slug = 'laravel-queue-email-sms-without-slowdown';
    $exists = $pdo->prepare('SELECT COUNT(*) FROM posts WHERE slug = ?');
    $exists->execute([$slug]);
    $found = (int) $exists->fetchColumn();
    $exists->closeCursor();
    if ($found > 0) {
        return;
    }

    $dir = __DIR__ . '/content/';
    $insert = $pdo->prepare(
        'INSERT INTO posts (slug, title, category, date_text, cover, excerpt, intro_html, header_image, body_html, meta_title, meta_desc, is_published, publish_at, sort)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?, 0)'
    );
    $insert->execute([
        $slug,
        'صف (Queue) در لاراول؛ ارسال ایمیل و پیامک بدون کند شدن سایت',
        'آموزش لاراول',
        '۱۱ دی ۱۴۰۵',
        'assets/images/news/laravel-queue-email-sms-without-slowdown-cover.jpg',
        'ارسال ایمیل و پیامک در لاراول اگر همزمان با درخواست کاربر انجام شود، صفحه را کند می‌کند. با صف (Queue) این کارها را به پس‌زمینه ببرید و یک نمونه کد قابل اجرا بگیرید.',
        (string) file_get_contents($dir . 'laravel-queue-email-sms-without-slowdown.intro.html'),
        'assets/images/news/laravel-queue-email-sms-without-slowdown-header.jpg',
        (string) file_get_contents($dir . 'laravel-queue-email-sms-without-slowdown.body.html'),
        'صف (Queue) لاراول برای ایمیل و پیامک',
        'چرا ارسال ایمیل یا پیامک سایت لاراولی را کند می‌کند؟ با صف (Queue) کارهای سنگین را به پس‌زمینه ببرید؛ یک نمونه کد ساده همراه با گام‌های اجرا.',
        '2027-01-01 06:00:00',
    ]);
};
