<?php
/**
 * Services content (2026-12-25): the fifteen services of the "چه کاری انجام می‌دهم" list, each with a title, an icon
 * and a description written for search engines.
 *
 * The old services and their sub-services are deleted first, so the list starts again with these fifteen.
 * Sub-services are not written here: they are added in the admin ("جزئیات خدمات (صفحه خدمات)").
 * Price and design time (price_mode, price_min, price_max, time_text) are added empty: a card shows them only once filled in.
 * Settings are inserted only while missing, and the services page search texts are replaced only while they still hold
 * the wording of migration 003, so anything edited in the admin is kept.
 * Deleting and inserting again on a retry gives the same result, so a failed run can safely be repeated.
 */

declare(strict_types=1);

return static function (PDO $pdo): void {
    // Price and design time for each service (filled in later from the admin).
    $columns = [
        'price_mode' => "ADD COLUMN price_mode VARCHAR(10) NOT NULL DEFAULT ''",
        'price_min'  => 'ADD COLUMN price_min BIGINT UNSIGNED NULL DEFAULT NULL',
        'price_max'  => 'ADD COLUMN price_max BIGINT UNSIGNED NULL DEFAULT NULL',
        'time_text'  => "ADD COLUMN time_text VARCHAR(120) NOT NULL DEFAULT ''",
    ];
    foreach ($columns as $name => $definition) {
        $has = $pdo->query("SHOW COLUMNS FROM services LIKE '{$name}'");
        $exists = $has->fetch() !== false;
        $has->closeCursor();
        if (!$exists) {
            $pdo->exec('ALTER TABLE services ' . $definition);
        }
    }

    // Start again: sub-services first, then the services they belong to.
    $pdo->exec('DELETE FROM service_items');
    $pdo->exec('DELETE FROM services');

    // [title, description, icon, icon alt text]
    $services = [
        ['طراحی سایت وردپرسی', 'طراحی سایت وردپرسی با قالب اختصاصی یا قالب استاندارد، واکنش‌گرا برای موبایل و دسکتاپ، با پیکربندی کامل فارسی و راست‌چین، سرعت بالا و ساختاری آماده برای سئو و امنیت.', 'assets/icons/icon-design.svg', 'طراحی وردپرس'],
        ['طراحی سایت اختصاصی', 'طراحی سایت اختصاصی با PHP و Laravel بدون وابستگی به قالب آماده؛ طراحی منحصر به فرد، کد تمیز و سرعت بالا، با امکاناتی که دقیقاً متناسب با کسب‌وکار و نیاز کاربران شما ساخته می‌شود.', 'assets/icons/icon-dev.svg', 'توسعه وب'],
        ['طراحی ابزار', 'طراحی ابزار آنلاین و کاربردی برای سایت شما، از ماشین‌حساب، مبدل و فرم هوشمند تا داشبورد و سامانهٔ محاسباتی، با رابط ساده، واکنش‌گرا و متصل به پایگاه داده.', 'assets/icons/icon-dev.svg', 'طراحی ابزار'],
        ['طراحی هوش مصنوعی', 'طراحی و پیاده‌سازی راهکارهای هوش مصنوعی برای سایت و سامانه‌ها، مثل چت‌بات پاسخ‌گوی مشتری، دستیار هوشمند جست‌وجو و خودکارسازی پاسخ‌ها، با اتصال امن به سرویس‌های مدل زبانی.', 'assets/icons/icon-dev.svg', 'هوش مصنوعی'],
        ['طراحی افزونه اختصاصی', 'طراحی افزونهٔ اختصاصی وردپرس یا PHP برای امکانی که در افزونه‌های آماده نیست؛ کدی امن و استاندارد که با به‌روزرسانی‌های وردپرس سازگار بماند و دقیقاً مطابق نیاز شما کار کند.', 'assets/icons/icon-dev.svg', 'افزونه وردپرس'],
        ['طراحی فرانت اند', 'طراحی فرانت‌اند و رابط کاربری سایت یا اپلیکیشن با HTML، CSS و JavaScript؛ چیدمان واکنش‌گرا، انیمیشن‌های سبک، دسترس‌پذیری مناسب و سرعت بارگذاری بالا برای تجربهٔ کاربری بهتر.', 'assets/icons/icon-design.svg', 'رابط کاربری'],
        ['امنیت سایت و نرم افزار', 'امنیت سایت و نرم‌افزار با بررسی آسیب‌پذیری، سخت‌سازی وردپرس و PHP، ممیزی کد، محافظت در برابر حمله‌های تزریق و تلاش‌های ورود تکراری، و پشتیبان‌گیری برای جلوگیری از هک و نشت اطلاعات.', 'assets/icons/icon-dev.svg', 'امنیت سایت'],
        ['ساخت اپلیکیشن اندرویدی', 'ساخت اپلیکیشن اندرویدی با Kotlin از طراحی رابط تا انتشار در بازار؛ با اتصال به API و پایگاه داده، ذخیرهٔ امن اطلاعات و ساختاری آماده برای توسعه‌های بعدی کسب‌وکار شما.', 'assets/icons/icon-app.svg', 'اپلیکیشن اندروید'],
        ['ساخت اپلیکیشن برای اپل', 'ساخت اپلیکیشن برای iPhone و iPad (iOS) مطابق راهنمای طراحی اپل؛ رابط کاربری روان، اتصال به سرور و کمک در آماده‌سازی و انتشار اپلیکیشن در App Store.', 'assets/icons/icon-app.svg', 'اپلیکیشن iOS'],
        ['مشاوره و برنامه ریزی', 'مشاوره و برنامه‌ریزی پروژه‌های وب و اپلیکیشن پیش از شروع کار: تحلیل نیاز، انتخاب فناوری مناسب، برآورد هزینه و زمان، نقشهٔ راه و اولویت‌بندی مرحله‌های کار.', 'assets/icons/icon-quote.svg', 'مشاوره'],
        ['سئو و محتوا گذاری', 'سئوی فنی و محتوایی سایت شامل تحقیق کلمات کلیدی فارسی، بهینه‌سازی تیتر و توضیحات متا، ساختار داده‌ای، سرعت صفحه و تولید محتوای تخصصی برای جذب بازدید از گوگل.', 'assets/icons/icon-photo.svg', 'سئو و محتوا'],
        ['طراحی دیتابیس', 'طراحی ساختار پایگاه داده MySQL و MariaDB: جدول‌بندی درست، روابط میان داده‌ها، ایندکس‌گذاری برای سرعت بیشتر و انتقال امن داده‌های موجود بدون از دست رفتن اطلاعات.', 'assets/icons/icon-dev.svg', 'پایگاه داده'],
        ['طراحی معماری و ساختار سایت', 'طراحی معماری و ساختار سایت پیش از کدنویسی: نقشهٔ صفحات، آدرس‌های تمیز، معماری اطلاعات، جریان کاربری و منوها برای سئو، مقیاس‌پذیری و تجربهٔ کاربری بهتر.', 'assets/icons/icon-design.svg', 'معماری سایت'],
        ['طراحی CRM', 'طراحی سامانهٔ CRM یا مدیریت ارتباط با مشتری اختصاصی برای ثبت سرنخ‌ها، پیگیری فروش، پروندهٔ مشتریان، یادآوری کارها و گزارش‌گیری، متناسب با فرایند فروش شما.', 'assets/icons/icon-dev.svg', 'CRM'],
        ['پشتیبانی سایت', 'پشتیبانی و نگهداری سایت شامل به‌روزرسانی وردپرس، PHP و افزونه‌ها، رفع خطا، پشتیبان‌گیری دوره‌ای، پایش امنیت و پاسخ‌گویی سریع به تغییرات کوچک و مشکلات فنی.', 'assets/icons/icon-quote.svg', 'پشتیبانی سایت'],
    ];
    $insert = $pdo->prepare('INSERT INTO services (title, description, icon, icon_alt, sort) VALUES (?, ?, ?, ?, ?)');
    foreach ($services as $i => [$title, $description, $icon, $alt]) {
        $insert->execute([$title, $description, $icon, $alt, $i + 1]);
    }

    // Settings: how many services the home page shows before the button to the full list, and that button's text.
    $read = $pdo->prepare('SELECT COUNT(*) FROM settings WHERE k = ?');
    $write = $pdo->prepare('INSERT INTO settings (k, v) VALUES (?, ?)');
    foreach (['services_home_count' => '4', 'services_more_text' => 'نمایش خدمات بیشتر'] as $key => $value) {
        $read->execute([$key]);
        $exists = (int) $read->fetchColumn() > 0;
        $read->closeCursor();
        if (!$exists) {
            $write->execute([$key, $value]);
        }
    }

    // Search texts of the services page: replaced only while they still hold the migration 003 wording.
    $replace = $pdo->prepare('UPDATE settings SET v = ? WHERE k = ? AND v = ?');
    $replace->execute([
        'خدمات ماهان رضایی | طراحی سایت، اپلیکیشن و سئو',
        'seo_services_title',
        'خدمات ماهان رضایی | طراحی وب و مدیریت IT',
    ]);
    $replace->execute([
        'خدمات طراحی سایت وردپرسی و اختصاصی، افزونه و فرانت‌اند، اپلیکیشن اندروید و iOS، امنیت، سئو، دیتابیس، CRM و پشتیبانی سایت. فهرست کامل هر خدمت را ببینید.',
        'seo_services_description',
        'خدمات ماهان رضایی: طراحی و توسعهٔ وب با PHP و لاراول، وردپرس، مدیریت IT و امنیت شبکه. جزئیات کامل هر خدمت را ببینید و برای سفارش تماس بگیرید.',
    ]);
};
