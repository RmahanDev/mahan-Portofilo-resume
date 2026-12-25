<?php
/**
 * Services, part 2 (2026-12-25): categories and the complete sub-service list.
 *
 * - service_categories: the four groups shown as filter chips above the services carousel.
 * - services.category_id: the group each service belongs to (0 = no group).
 * - service_items.icon: the Feather icon class shown beside each sub-service title.
 * - Each of the fifteen services gets its full list of sub-services (title, one-line description, icon).
 *
 * Services are looked up by title (Arabic ي/ك, spaces and half-spaces ignored), so the rows inserted by migration 004
 * or edited later in the admin keep their ids and edits. Sub-services are never deleted: an item is added only when
 * the service has no item with that title yet, and an existing category is left untouched. Running the migration
 * again changes nothing, so a failed run can safely be repeated.
 */

declare(strict_types=1);

return static function (PDO $pdo): void {
    $pdo->exec('CREATE TABLE IF NOT EXISTS service_categories (
        id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        title       VARCHAR(150) NOT NULL,
        slug        VARCHAR(100) NOT NULL UNIQUE,
        description TEXT         NOT NULL,
        icon        VARCHAR(500) NOT NULL DEFAULT \'\',
        icon_alt    VARCHAR(200) NOT NULL DEFAULT \'\',
        sort        INT NOT NULL DEFAULT 0
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');

    $hasColumn = static function (PDO $pdo, string $table, string $column): bool {
        $stmt = $pdo->query("SHOW COLUMNS FROM {$table} LIKE " . $pdo->quote($column));
        $exists = $stmt->fetch() !== false;
        $stmt->closeCursor();
        return $exists;
    };
    if (!$hasColumn($pdo, 'services', 'category_id')) {
        $pdo->exec('ALTER TABLE services ADD COLUMN category_id INT UNSIGNED NOT NULL DEFAULT 0');
        $pdo->exec('ALTER TABLE services ADD KEY idx_services_category (category_id)');
    }
    if (!$hasColumn($pdo, 'service_items', 'icon')) {
        $pdo->exec("ALTER TABLE service_items ADD COLUMN icon VARCHAR(60) NOT NULL DEFAULT ''");
    }

    // slug => [title, description, icon, icon alt text]
    $categories = [
        'web'         => ['طراحی و توسعهٔ وب', 'طراحی سایت وردپرسی و اختصاصی، فرانت‌اند، افزونه، معماری سایت و پایگاه داده؛ همهٔ خدمت‌های ساخت و توسعهٔ وب.', 'assets/icons/icon-cat-web.svg', 'طراحی وب'],
        'mobile'      => ['اپلیکیشن موبایل', 'ساخت اپلیکیشن اندروید و iOS از طراحی رابط کاربری تا انتشار در بازار و اپ استور.', 'assets/icons/icon-cat-mobile.svg', 'اپلیکیشن موبایل'],
        'ai'          => ['هوش مصنوعی و ابزارها', 'راهکارهای هوش مصنوعی، ابزارهای آنلاین و سامانه‌های CRM برای خودکارسازی کارها و مدیریت مشتریان.', 'assets/icons/icon-cat-ai.svg', 'هوش مصنوعی و ابزار'],
        'seo-support' => ['سئو، امنیت و پشتیبانی', 'سئو و تولید محتوا، امنیت سایت و نرم‌افزار، مشاوره و برنامه‌ریزی و پشتیبانی و نگهداری سایت.', 'assets/icons/icon-cat-seo.svg', 'سئو، امنیت و پشتیبانی'],
    ];
    $findCat = $pdo->prepare('SELECT id FROM service_categories WHERE slug = ?');
    $insertCat = $pdo->prepare('INSERT INTO service_categories (title, slug, description, icon, icon_alt, sort) VALUES (?, ?, ?, ?, ?, ?)');
    $catIds = [];
    $catSort = 0;
    foreach ($categories as $slug => [$title, $description, $icon, $alt]) {
        $catSort++;
        $findCat->execute([$slug]);
        $cid = $findCat->fetchColumn();
        $findCat->closeCursor();
        if ($cid === false) {
            $insertCat->execute([$title, $slug, $description, $icon, $alt, $catSort]);
            $cid = $pdo->lastInsertId();
        }
        $catIds[$slug] = (int) $cid;
    }

    // Title key that ignores Arabic ي/ك, spaces and half-spaces, so a re-typed title still matches.
    $key = static fn(string $title): string => trim(str_replace(['ي', 'ك', 'ى', '‌', ' '], ['ی', 'ک', 'ی', '', ''], $title));
    $serviceIds = [];
    $stmt = $pdo->query('SELECT id, title FROM services');
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $serviceIds[$key((string) $row['title'])] = (int) $row['id'];
    }

    // service title => [category slug, [[sub-service title, one-line description, Feather icon class], ...]]
    $catalog = [
        'طراحی سایت وردپرسی' => ['web', [
            ['طراحی قالب اختصاصی', 'قالب وردپرس از صفر مطابق هویت برند شما، بدون قالب آماده و بدون کد اضافه.', 'feathericon-layout'],
            ['راه‌اندازی قالب استاندارد', 'نصب و شخصی‌سازی قالب‌های حرفه‌ای با تنظیمات کامل فارسی و راست‌چین.', 'feathericon-layers'],
            ['صفحات و منوهای سایت', 'ساخت صفحات اصلی مثل خانه، خدمات، درباره ما و تماس با چیدمان و منوی منظم.', 'feathericon-file-text'],
            ['فرم تماس و دریافت سفارش', 'فرم تماس، فرم سفارش و اتصال به پیامک یا واتساپ برای پاسخ سریع به مشتریان.', 'feathericon-mail'],
            ['افزونه‌های ضروری', 'نصب و تنظیم افزونه‌های سئو، کش، امنیت، پشتیبان‌گیری و فروشگاه متناسب با نیاز سایت.', 'feathericon-package'],
            ['سرعت و بهینه‌سازی', 'بهینه‌سازی تصاویر، کش و کدها برای بارگذاری سریع سایت در موبایل و دسکتاپ.', 'feathericon-zap'],
            ['ووکامرس و فروشگاه', 'راه‌اندازی فروشگاه اینترنتی با ووکامرس، درگاه پرداخت ایرانی و مدیریت محصولات.', 'feathericon-shopping-cart'],
            ['آموزش مدیریت سایت', 'تحویل سایت همراه با آموزش تصویری و متنی مدیریت محتوا، صفحات و محصولات.', 'feathericon-book-open'],
        ]],
        'طراحی سایت اختصاصی' => ['web', [
            ['تحلیل نیاز و مستندسازی', 'بررسی نیاز کسب‌وکار و نوشتن سندی روشن از امکانات، صفحات و جریان کاربری پیش از کدنویسی.', 'feathericon-clipboard'],
            ['طراحی اختصاصی رابط کاربری', 'طراحی ظاهر سایت از صفر متناسب با برند، بدون شبیه بودن به قالب‌های آماده.', 'feathericon-pen-tool'],
            ['توسعه با PHP و لاراول', 'کدنویسی سمت سرور با PHP یا فریمورک لاراول، تمیز و قابل توسعه برای سال‌های بعد.', 'feathericon-code'],
            ['پنل مدیریت اختصاصی', 'پنل مدیریت ساده و فارسی برای ویرایش محتوا، کاربران، سفارش‌ها و گزارش‌ها.', 'feathericon-sliders'],
            ['سایت چندزبانه', 'ساخت سایت فارسی و انگلیسی (و زبان‌های بیشتر) با ساختار درست برای سئوی بین‌المللی.', 'feathericon-globe'],
            ['عضویت و حساب کاربری', 'ثبت‌نام، ورود، بازیابی رمز، پروفایل و سطح دسترسی کاربران با امنیت کامل.', 'feathericon-users'],
            ['درگاه پرداخت و فروشگاه', 'اتصال به درگاه‌های پرداخت ایرانی، سبد خرید، فاکتور و مدیریت سفارش‌ها.', 'feathericon-credit-card'],
            ['تست، تحویل و آموزش', 'تست کامل امکانات روی مرورگرها و موبایل، تحویل کد و آموزش استفاده از پنل.', 'feathericon-check-square'],
        ]],
        'طراحی ابزار' => ['ai', [
            ['ماشین‌حساب آنلاین', 'ماشین‌حساب‌های تخصصی مثل محاسبه اقساط، مالیات، وزن، ارز و هر فرمول مورد نیاز کاربران.', 'feathericon-percent'],
            ['مبدل واحد و فرمت', 'مبدل تاریخ شمسی و میلادی، واحدهای اندازه‌گیری، ارز و فایل‌ها با نتیجهٔ فوری.', 'feathericon-refresh-cw'],
            ['فرم هوشمند و پرسشنامه', 'فرم‌های چندمرحله‌ای با اعتبارسنجی، محاسبهٔ خودکار امتیاز و ارسال نتیجه به ایمیل یا پیامک.', 'feathericon-clipboard'],
            ['سامانهٔ محاسباتی', 'ابزارهای محاسباتی متصل به پایگاه داده مثل استعلام قیمت، برآورد هزینه و ثبت سفارش.', 'feathericon-activity'],
            ['داشبورد نمایش داده', 'داشبوردهای نموداری برای نمایش آمار و گزارش‌های کسب‌وکار با بروزرسانی خودکار.', 'feathericon-bar-chart-2'],
            ['اتصال به API بیرونی', 'اتصال ابزار به سرویس‌های بیرونی مثل ارسال پیامک، نقشه، پرداخت و اطلاعات مکانی.', 'feathericon-link-2'],
            ['ابزار قابل جاسازی در سایت', 'ابزارهایی که با یک کد کوتاه در هر صفحه وبلاگ یا سایت وردپرسی قرار می‌گیرند.', 'feathericon-copy'],
        ]],
        'طراحی هوش مصنوعی' => ['ai', [
            ['چت‌بات پاسخگوی سایت', 'چت‌بات فارسی که از روی محتوای سایت شما به پرسش مشتریان پاسخ می‌دهد.', 'feathericon-message-circle'],
            ['دستیار هوشمند جست‌وجو', 'جست‌وجوی معنایی در مقالات و خدمات با پاسخ خلاصه و لینک به صفحهٔ مرتبط.', 'feathericon-search'],
            ['خودکارسازی پاسخ‌ها', 'پاسخ خودکار به سؤالات پرتکرار در سایت، واتساپ و اینستاگرام با کنترل کامل شما.', 'feathericon-zap'],
            ['تولید محتوای کمک‌کننده', 'ابزار پیشنهاد تیتر، خلاصه‌سازی مقالات و تولید پیش‌نویس محتوا مطابق لحن برند.', 'feathericon-edit-3'],
            ['طبقه‌بندی و تحلیل پیام‌ها', 'دسته‌بندی خودکار پیام‌های تماس و نظرات مشتریان برای پاسخگویی سریع‌تر تیم.', 'feathericon-inbox'],
            ['دستیار داخلی تیم', 'بستری برای پرسش کارکنان از اسناد و دستورالعمل‌های داخلی شرکت به زبان فارسی.', 'feathericon-briefcase'],
            ['اتصال امن به مدل‌های زبانی', 'اتصال سمت سرور به سرویس‌های مدل زبانی با نگهداری کلیدها و داده‌ها روی سرور خودتان.', 'feathericon-lock'],
        ]],
        'طراحی افزونه اختصاصی' => ['web', [
            ['افزونه وردپرس سفارشی', 'افزونه‌ای دقیقاً برای نیاز شما، از یک فیلد ساده تا یک سیستم کامل مدیریتی.', 'feathericon-package'],
            ['افزونه ووکامرس', 'امکانات سفارشی فروشگاه مثل قیمت‌گذاری خاص، حمل‌ونقل ویژه و گزارش‌های فروش.', 'feathericon-shopping-bag'],
            ['شورت‌کد و ویجت', 'ساخت شورت‌کد یا ویجت برای نمایش محتوای خاص در هر جای قالب وردپرس.', 'feathericon-code'],
            ['اتصال وردپرس به سرویس بیرونی', 'ارسال و دریافت داده با APIها، درگاه پرداخت، پیامک، انبارداری و نرم‌افزارهای حسابداری.', 'feathericon-link'],
            ['افزونه PHP برای سایت اختصاصی', 'ماژول‌های مستقل PHP برای سایت‌های غیر وردپرسی با کد تمیز و مستندسازی کامل.', 'feathericon-file-text'],
            ['به‌روزرسانی و سازگاری', 'افزونه‌ای که با نسخه‌های جدید وردپرس و PHP سازگار بماند و به‌روزرسانی آن ساده باشد.', 'feathericon-refresh-ccw'],
            ['رفع مشکل افزونه‌های آماده', 'پیدا کردن علت خطا و ناسازگاری افزونه‌های موجود و اصلاح آن بدون از دست رفتن داده‌ها.', 'feathericon-tool'],
        ]],
        'طراحی فرانت اند' => ['web', [
            ['پیاده‌سازی طراحی به کد', 'تبدیل طرح فیگما یا تصویر به HTML و CSS دقیق، پیکسل به پیکسل و مطابق طرح.', 'feathericon-figma'],
            ['چیدمان واکنش‌گرا', 'نمایش درست سایت در موبایل، تبلت و دسکتاپ با چیدمان روان و بدون به‌هم‌ریختگی.', 'feathericon-smartphone'],
            ['انیمیشن و تعامل‌های سبک', 'انیمیشن‌های ظریف برای اسکرول، منوها و دکمه‌ها با حفظ سرعت و دسترس‌پذیری.', 'feathericon-zap'],
            ['رابط کاربری اپلیکیشن', 'ساخت صفحات وب‌اپلیکیشن با JavaScript و فریمورک‌های مدرن و اتصال به API.', 'feathericon-monitor'],
            ['بهینه‌سازی سرعت فرانت', 'کاهش حجم کد، بارگذاری هوشمند تصاویر و رفع مشکل‌های Core Web Vitals.', 'feathericon-activity'],
            ['دسترس‌پذیری (a11y)', 'ساخت رابطی که با صفحه‌کلید، صفحه‌خوان و حالت‌های مختلف نمایش قابل استفاده باشد.', 'feathericon-eye'],
            ['بازطراحی رابط موجود', 'بهبود ظاهر و تجربهٔ کاربری سایت فعلی بدون تغییر ساختار و محتوا.', 'feathericon-sliders'],
        ]],
        'امنیت سایت و نرم افزار' => ['seo-support', [
            ['بررسی آسیب‌پذیری', 'اسکن سایت و کد برای پیدا کردن حفره‌های امنیتی رایج و ارائهٔ گزارش و راه‌حل.', 'feathericon-shield'],
            ['سخت‌سازی وردپرس و PHP', 'بستن مسیرهای حمله، محدود کردن ورود، غیرفعال کردن ویرایش فایل و تنظیم درست سرور.', 'feathericon-lock'],
            ['ممیزی کد', 'بررسی خط‌به‌خط کد برای یافتن تزریق SQL، XSS، CSRF و دسترسی‌های ناامن.', 'feathericon-code'],
            ['محافظت از ورود و فرم‌ها', 'محدودیت تلاش‌های ورود، کپچا، ضد اسپم فرم‌ها و محافظت از پنل مدیریت.', 'feathericon-key'],
            ['پشتیبان‌گیری امن', 'پشتیبان‌گیری خودکار از فایل و پایگاه داده با امکان بازیابی سریع و مطمئن.', 'feathericon-hard-drive'],
            ['پایش و هشدار', 'بررسی دوره‌ای تغییر فایل‌ها، ورودهای مشکوک و از کار افتادن سایت با اطلاع‌رسانی سریع.', 'feathericon-eye'],
            ['پاک‌سازی پس از نفوذ', 'حذف کد مخرب، بستن راه ورود مجدد و بازگرداندن امنیت سایت پس از هک.', 'feathericon-refresh-cw'],
        ]],
        'ساخت اپلیکیشن اندرویدی' => ['mobile', [
            ['طراحی رابط کاربری', 'طراحی صفحه‌های اپ مطابق راهنمای Material با تجربهٔ کاربری فارسی و راست‌چین.', 'feathericon-smartphone'],
            ['توسعه با Kotlin', 'کدنویسی اپ اندروید با Kotlin و معماری تمیز برای اجرای روان روی دستگاه‌های مختلف.', 'feathericon-code'],
            ['اتصال به سرور و API', 'ارسال و دریافت داده با REST API، ورود کاربر، همگام‌سازی و مدیریت اتصال اینترنت.', 'feathericon-cloud'],
            ['ذخیره‌سازی امن اطلاعات', 'ذخیرهٔ داده روی دستگاه یا سرور با رمزنگاری و رعایت نکات حریم خصوصی کاربر.', 'feathericon-database'],
            ['اعلان (Notification)', 'ارسال اعلان به کاربران برای سفارش‌ها، پیام‌ها و رویدادهای مهم اپ.', 'feathericon-bell'],
            ['تست و بهینه‌سازی', 'تست اپ روی دستگاه‌های مختلف، رفع خطا و بهبود سرعت و مصرف باتری.', 'feathericon-check-square'],
            ['انتشار در بازار', 'آماده‌سازی نسخهٔ نهایی، ساخت فایل APK و انتشار اپ در کافه‌بازار و مایکت.', 'feathericon-upload-cloud'],
        ]],
        'ساخت اپلیکیشن برای اپل' => ['mobile', [
            ['طراحی مطابق راهنمای اپل', 'رابط کاربری iPhone و iPad مطابق Human Interface Guidelines و حالت تیره.', 'feathericon-smartphone'],
            ['توسعه iOS', 'ساخت اپ با Swift برای آیفون و آیپد با عملکرد روان و سازگاری با نسخه‌های جدید iOS.', 'feathericon-code'],
            ['اتصال به سرور و API', 'همگام‌سازی داده با سرور، ورود کاربر و پشتیبانی از حساب کاربری اپل.', 'feathericon-cloud'],
            ['اعلان‌های هوشمند', 'ارسال اعلان از طریق APNs برای پیام‌ها و رویدادهای مهم اپ.', 'feathericon-bell'],
            ['پرداخت درون‌برنامه‌ای', 'پیاده‌سازی خرید درون‌برنامه‌ای با In-App Purchase مطابق قوانین اپ استور.', 'feathericon-credit-card'],
            ['تست و بازبینی اپ استور', 'رفع ایرادهای تست اپل و آماده‌سازی اطلاعات متنی و تصویری لازم برای بازبینی.', 'feathericon-check-circle'],
            ['انتشار در App Store', 'ساخت حساب توسعه‌دهنده، آپلود نسخهٔ نهایی و پیگیری تا انتشار در اپ استور.', 'feathericon-upload-cloud'],
        ]],
        'مشاوره و برنامه ریزی' => ['seo-support', [
            ['تحلیل نیاز کسب‌وکار', 'گفت‌وگو درباره هدف‌ها و کاربران شما و تبدیل آن به فهرست روشن نیازها.', 'feathericon-clipboard'],
            ['انتخاب فناوری مناسب', 'انتخاب درست بین وردپرس، لاراول، اپ موبایل یا ابزار آماده با توجه به بودجه و زمان.', 'feathericon-compass'],
            ['برآورد هزینه و زمان', 'برآورد واقع‌بینانه هزینه و زمان هر بخش از پروژه و اولویت‌بندی برای شروع.', 'feathericon-clock'],
            ['نقشهٔ راه پروژه', 'نقشهٔ راه مرحله‌ای از شروع تا تحویل با اهداف قابل اندازه‌گیری در هر گام.', 'feathericon-map'],
            ['مستندسازی و تحویل دانش', 'نوشتن سند فنی و راهنمای راه‌اندازی تا تیم شما بعداً به آن نیاز پیدا نکند.', 'feathericon-file-text'],
            ['بازبینی پروژه‌های نیمه‌کاره', 'بررسی پروژه‌ای که قبلاً شروع شده و پیشنهاد مسیر ادامه یا اصلاح آن.', 'feathericon-search'],
        ]],
        'سئو و محتوا گذاری' => ['seo-support', [
            ['تحقیق کلمات کلیدی', 'پیدا کردن عبارت‌هایی که مشتریان شما در گوگل جست‌وجو می‌کنند و پایهٔ برنامهٔ محتوا.', 'feathericon-search'],
            ['سئوی فنی', 'اصلاح ریدایرکت، آدرس‌ها، ایندکس، نقشهٔ سایت و خطاهای خزش گوگل.', 'feathericon-settings'],
            ['بهینه‌سازی تیتر و متا', 'نوشتن و اصلاح عنوان‌ها و توضیحات متا برای نرخ کلیک بیشتر در نتایج گوگل.', 'feathericon-type'],
            ['ساختار داده (Schema)', 'افزودن اسکیمای مقاله، محصول، سازمان و پرسش‌های متداول برای نمایش بهتر در گوگل.', 'feathericon-code'],
            ['سرعت و تجربهٔ صفحه', 'بهبود سرعت بارگذاری و تجربهٔ کاربر برای رضایت کاربران و رتبهٔ بهتر گوگل.', 'feathericon-zap'],
            ['تولید محتوا', 'نوشتن مقاله‌های تخصصی و مفید مرتبط با خدمات، مطابق کلمات کلیدی هدف.', 'feathericon-edit-3'],
            ['لینک‌سازی داخلی', 'اتصال مقاله‌ها و خدمات با لینک‌های مناسب برای انتقال اعتبار و راهنمایی کاربران.', 'feathericon-link-2'],
            ['گزارش و پایش رتبه', 'گزارش ماهانهٔ وضعیت رتبه‌ها، بازدید ارگانیک و کارهای انجام‌شده برای بهبود مستمر.', 'feathericon-bar-chart'],
        ]],
        'طراحی دیتابیس' => ['web', [
            ['طراحی جدول‌ها و روابط', 'ساخت جدول‌های ساختارمند و روابط درست میان داده‌ها در MySQL و MariaDB.', 'feathericon-database'],
            ['ایندکس‌گذاری و بهینه‌سازی', 'افزودن ایندکس‌های مناسب و بهینه‌سازی کوئری‌های کند برای پاسخ سریع‌تر.', 'feathericon-zap'],
            ['انتقال امن داده‌ها', 'انتقال داده از سیستم قدیمی یا فایل اکسل به پایگاه دادهٔ جدید بدون از دست رفتن اطلاعات.', 'feathericon-refresh-cw'],
            ['پشتیبان‌گیری و بازیابی', 'برنامهٔ منظم پشتیبان‌گیری و تمرین بازیابی برای اطمینان از سالم بودن داده‌ها.', 'feathericon-hard-drive'],
            ['طراحی برای فروشگاه و CRM', 'مدل دادهٔ مشتری، محصول، سفارش، فاکتور و گزارش‌گیری برای سامانه‌های فروش.', 'feathericon-shopping-bag'],
            ['امنیت پایگاه داده', 'کنترل دسترسی کاربران، جلوگیری از تزریق SQL و تنظیم درست دسترسی‌ها.', 'feathericon-lock'],
            ['مستندسازی ساختار', 'نوشتن نمودار و توضیح جدول‌ها و روابط برای توسعه‌دهندگان بعدی.', 'feathericon-file-text'],
        ]],
        'طراحی معماری و ساختار سایت' => ['web', [
            ['نقشهٔ صفحات و آدرس‌ها', 'تعیین صفحه‌های مورد نیاز و آدرس‌های تمیز و سئوشده با ساختار سلسله‌مراتبی.', 'feathericon-map'],
            ['معماری اطلاعات', 'دسته‌بندی محتوا، منوها و مسیر حرکت کاربر برای پیدا کردن آسان مطالب.', 'feathericon-layers'],
            ['جریان کاربری (User Flow)', 'نقشهٔ مسیر کاربر از ورود تا خرید یا تماس و حذف قدم‌های اضافی.', 'feathericon-navigation'],
            ['ساختار منو و ناوبری', 'طراحی منوی اصلی، منوی موبایل و فوتر به‌گونه‌ای که کاربر گم نشود.', 'feathericon-menu'],
            ['نقشهٔ راه بلاگ و محتوا', 'ساختار دسته‌ها، برچسب‌ها و لینک‌های داخلی برای رشد ارگانیک سایت.', 'feathericon-edit'],
            ['معماری مقیاس‌پذیر', 'طراحی ساختاری که افزودن صفحات، زبان‌ها و امکانات جدید را آسان کند.', 'feathericon-server'],
            ['سند معماری سایت', 'مستندسازی ساختار، نقشهٔ سایت و تصمیم‌های فنی برای تیم‌های بعدی.', 'feathericon-file-text'],
        ]],
        'طراحی CRM' => ['ai', [
            ['مدیریت سرنخ‌ها (Leads)', 'ثبت سرنخ‌های فروش از فرم سایت، تلفن و شبکه‌های اجتماعی در یک جا.', 'feathericon-inbox'],
            ['پروندهٔ مشتریان', 'ذخیرهٔ اطلاعات تماس، تاریخچهٔ خرید و یادداشت‌های گفت‌وگو با هر مشتری.', 'feathericon-user'],
            ['قیف و مراحل فروش', 'تعریف مراحل فروش (تماس، پیش‌فاکتور، مذاکره، فروش) و جابه‌جایی سرنخ‌ها میان آن‌ها.', 'feathericon-filter'],
            ['پیگیری و یادآوری کارها', 'تعیین کار برای کارشناسان و یادآوری خودکار پیگیری مشتریان در زمان مناسب.', 'feathericon-calendar'],
            ['فاکتور و پیش‌فاکتور', 'صدور پیش‌فاکتور و فاکتور، محاسبهٔ مالیات و اتصال به درگاه پرداخت.', 'feathericon-file-text'],
            ['گزارش فروش و عملکرد', 'گزارش‌های نموداری از فروش، عملکرد کارشناسان و نرخ تبدیل سرنخ‌ها.', 'feathericon-bar-chart-2'],
            ['دسترسی نقش‌ها و تاریخچه', 'سطح دسترسی مدیر، کارشناس و پشتیبان با ثبت تاریخچهٔ همهٔ تغییرات.', 'feathericon-shield'],
        ]],
        'پشتیبانی سایت' => ['seo-support', [
            ['به‌روزرسانی وردپرس و افزونه‌ها', 'به‌روزرسانی منظم هسته، قالب و افزونه‌ها با تست پس از هر به‌روزرسانی.', 'feathericon-refresh-cw'],
            ['رفع خطا و خرابی', 'بررسی و رفع سریع خطاهای صفحه، خطای 500، نمایش نادرست یا از کار افتادن سایت.', 'feathericon-tool'],
            ['پشتیبان‌گیری دوره‌ای', 'پشتیبان خودکار روزانه یا هفتگی از فایل و دیتابیس با نگهداری نسخه‌های گذشته.', 'feathericon-hard-drive'],
            ['پایش امنیت', 'بررسی منظم امنیت سایت، تغییر فایل‌های ناشناخته و تلاش‌های ورود مشکوک.', 'feathericon-shield'],
            ['تغییرات کوچک محتوایی', 'تغییر متن، تصویر، منو و صفحات به‌درخواست شما در سریع‌ترین زمان.', 'feathericon-edit-2'],
            ['بهبود سرعت و کش', 'تنظیم کش، فشرده‌سازی تصاویر و بهبود سرعت سایت به‌صورت دوره‌ای.', 'feathericon-zap'],
            ['رفع مشکل با هاستینگ', 'پیگیری خطاهای سرور، ایمیل، SSL و هماهنگی با پشتیبانی هاست.', 'feathericon-server'],
            ['گزارش ماهانه وضعیت', 'گزارش دوره‌ای از کارهای انجام‌شده، وضعیت امنیت، سرعت و مشکلات احتمالی.', 'feathericon-bar-chart'],
        ]],
    ];

    $findItem = $pdo->prepare('SELECT id FROM service_items WHERE service_id = ? AND title = ?');
    $insertItem = $pdo->prepare('INSERT INTO service_items (service_id, title, description, icon, sort) VALUES (?, ?, ?, ?, ?)');
    $updateCategory = $pdo->prepare('UPDATE services SET category_id = ? WHERE id = ?');
    $maxSort = $pdo->prepare('SELECT COALESCE(MAX(sort), 0) FROM service_items WHERE service_id = ?');

    foreach ($catalog as $serviceTitle => [$categorySlug, $items]) {
        $serviceId = $serviceIds[$key($serviceTitle)] ?? 0;
        if ($serviceId === 0) {
            continue; // the service was renamed or removed in the admin; leave its sub-services alone
        }
        $updateCategory->execute([$catIds[$categorySlug], $serviceId]);

        $maxSort->execute([$serviceId]);
        $sort = (int) $maxSort->fetchColumn();
        $maxSort->closeCursor();

        foreach ($items as [$title, $description, $icon]) {
            $findItem->execute([$serviceId, $title]);
            $exists = $findItem->fetchColumn() !== false;
            $findItem->closeCursor();
            if ($exists) {
                continue;
            }
            $insertItem->execute([$serviceId, $title, $description, $icon, ++$sort]);
        }
    }
};
