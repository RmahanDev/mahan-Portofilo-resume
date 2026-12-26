<?php
/**
 * What the admin panel can edit.
 *
 * resources(): list-type content (one DB table each) handled by admin/list.php and admin/edit.php.
 * setting_groups(): single values stored in the `settings` table, edited by admin/settings.php.
 *
 * Field types: text, textarea, html, image, number, percent, bool, select, slug, categories, gallery, schedule.
 * A field with 'hidden' => true is saved but not shown (is_published is set by the publish control).
 */

declare(strict_types=1);

const FEATHER_SOCIAL_ICONS = [
    'feathericon-linkedin'  => 'LinkedIn',
    'feathericon-github'    => 'GitHub',
    'feathericon-instagram' => 'Instagram',
    'feathericon-twitter'   => 'Twitter / X',
    'feathericon-facebook'  => 'Facebook',
    'feathericon-youtube'   => 'YouTube',
    'feathericon-send'      => 'Telegram',
    'feathericon-mail'      => 'Email',
    'feathericon-globe'     => 'Website',
    'feathericon-gitlab'    => 'GitLab',
];

function resources(): array
{
    return [
        'projects' => [
            'table'    => 'projects',
            'title'    => 'نمونه کارها',
            'singular' => 'نمونه کار',
            'icon'     => 'feathericon-briefcase',
            'list'     => ['cover' => 'image', 'title' => 'عنوان', 'card_category' => 'دسته', 'is_published' => 'وضعیت'],
            'view_url' => 'Projects/{slug}',
            'fields'   => [
                'title'          => ['label' => 'عنوان (روی کارت صفحه نمونه کارها)', 'type' => 'text', 'required' => true],
                'slug'           => ['label' => 'آدرس صفحه (Projects/...)', 'type' => 'slug', 'from' => 'title', 'help' => 'فقط حروف انگلیسی، عدد و خط تیره. مثلا: veresk'],
                'cover'          => ['label' => 'تصویر کارت', 'type' => 'image'],
                'card_category'  => ['label' => 'برچسب دسته روی کارت', 'type' => 'text', 'help' => 'اختیاری. اگر خالی بماند، نام دستهٔ اصلی (اولین دسته در ترتیب دسته‌بندی‌ها) نمایش داده می‌شود.'],
                'categories'     => ['label' => 'دسته‌بندی‌ها (برای فیلتر)', 'type' => 'categories'],
                'heading_html'   => ['label' => 'تیتر صفحه پروژه', 'type' => 'text', 'help' => 'برای رفتن به خط بعد از &lt;br&gt; استفاده کنید.', 'raw' => true],
                'header_image'   => ['label' => 'تصویر بالای صفحه پروژه', 'type' => 'image'],
                'client'         => ['label' => 'مشتری', 'type' => 'text', 'col' => 4],
                'category_label' => ['label' => 'دسته بندی (صفحه پروژه)', 'type' => 'text', 'col' => 4, 'help' => 'اختیاری؛ خالی = نام همهٔ دسته‌ها'],
                'date_text'      => ['label' => 'تاریخ', 'type' => 'text', 'col' => 4, 'default' => 'jalali_today'],
                'body_html'      => ['label' => 'توضیحات پروژه', 'type' => 'html'],
                'images'         => ['label' => 'گالری تصاویر (اسلایدر)', 'type' => 'gallery'],
                'meta_title'     => ['label' => 'عنوان تب مرورگر (SEO)', 'type' => 'text', 'col' => 6, 'help' => 'حداکثر حدود ۴۵ تا ۵۵ نویسه (نام سایت خودکار اضافه می‌شود)؛ خالی = عنوان نمونه‌کار.'],
                'meta_desc'      => ['label' => 'توضیحات متا (SEO)', 'type' => 'text', 'col' => 6, 'help' => 'بین ۱۱۰ تا ۱۶۰ نویسه و یکتا برای هر نمونه‌کار؛ خالی = ابتدای متن.'],
                'is_published'   => ['label' => 'نمایش در سایت', 'type' => 'bool', 'default' => 1, 'hidden' => true],
                'publish_at'     => ['label' => 'وضعیت انتشار', 'type' => 'schedule', 'help' => 'زمان‌ها به وقت تهران است.'],
            ],
        ],
        'categories' => [
            'table'    => 'categories',
            'title'    => 'دسته‌بندی نمونه کارها',
            'singular' => 'دسته‌بندی',
            'icon'     => 'feathericon-layers',
            'list'     => ['name' => 'نام', 'slug' => 'شناسه'],
            'fields'   => [
                'name' => ['label' => 'نام (در فیلتر)', 'type' => 'text', 'required' => true],
                'slug' => ['label' => 'شناسه انگلیسی', 'type' => 'slug', 'from' => 'name', 'help' => 'مثلا website یا wordpress'],
                'sort' => ['label' => 'ترتیب', 'type' => 'number', 'col' => 4, 'help' => 'ترتیب نمایش در فیلتر. اولین دستهٔ هر نمونه‌کار، دستهٔ اصلی آن است و روی کارتش نوشته می‌شود؛ پس دسته‌های «نوع کار» (وب‌سایت، افزونه، ...) را قبل از دسته‌های «فناوری» (وردپرس، ...) بگذارید.'],
            ],
        ],
        'post_categories' => [
            'table'    => 'post_categories',
            'title'    => 'دسته‌بندی وبلاگ',
            'singular' => 'دسته‌بندی',
            'icon'     => 'feathericon-layers',
            'list'     => ['name' => 'نام', 'slug' => 'شناسه'],
            'fields'   => [
                'name'        => ['label' => 'نام دسته (روی کارت مقاله و در فهرست دسته‌ها)', 'type' => 'text', 'required' => true],
                'slug'        => ['label' => 'آدرس صفحه (Blogs/category/...)', 'type' => 'slug', 'from' => 'name', 'help' => 'فقط حروف انگلیسی، عدد و خط تیره. مثلا: seo یا wordpress. بخشی از نشانی صفحهٔ دسته است؛ بعد از انتشار مقاله‌ها آن را عوض نکنید تا لینک‌های قبلی از بین نروند.'],
                'description' => ['label' => 'توضیح دسته (بالای صفحهٔ دسته، برای سئو)', 'type' => 'textarea', 'rows' => 4, 'help' => 'یکی دو جمله دربارهٔ اینکه مقاله‌های این دسته به چه موضوعی می‌پردازند. همین متن به‌عنوان توضیح صفحه در گوگل هم به کار می‌رود.'],
                'meta_title'  => ['label' => 'عنوان تب مرورگر (SEO)', 'type' => 'text', 'col' => 6, 'help' => 'حداکثر حدود ۴۵ نویسه (نام سایت خودکار اضافه می‌شود)؛ خالی = «مقاله‌های + نام دسته».'],
                'meta_desc'   => ['label' => 'توضیحات متا (SEO)', 'type' => 'text', 'col' => 6, 'help' => 'بین ۱۱۰ تا ۱۶۰ نویسه؛ خالی = متن توضیح دسته.'],
                'sort'        => ['label' => 'ترتیب', 'type' => 'number', 'col' => 4, 'help' => 'ترتیب نمایش در فهرست دسته‌های وبلاگ و نقشهٔ سایت.'],
            ],
        ],
        'posts' => [
            'table'    => 'posts',
            'title'    => 'وبلاگ',
            'singular' => 'پست',
            'icon'     => 'feathericon-edit',
            'list'     => ['cover' => 'image', 'title' => 'عنوان', 'category_id' => 'دسته', 'is_published' => 'وضعیت'],
            'view_url' => 'Blogs/{slug}',
            'fields'   => [
                'title'        => ['label' => 'عنوان', 'type' => 'text', 'required' => true],
                'slug'         => ['label' => 'آدرس صفحه (Blogs/...)', 'type' => 'slug', 'from' => 'title'],
                'category_id'  => ['label' => 'دسته‌بندی', 'type' => 'select', 'options_from' => ['post_categories', 'id', 'name'], 'blank' => 'انتخاب کنید…', 'required' => true, 'col' => 6, 'help' => 'انتخاب دسته اجباری است. دسته‌های جدید را از «مدیریت دسته‌بندی‌ها» بسازید.'],
                'date_text'    => ['label' => 'تاریخ', 'type' => 'text', 'col' => 6, 'default' => 'jalali_today'],
                'cover'        => ['label' => 'تصویر کارت (صفحه وبلاگ)', 'type' => 'image'],
                'excerpt'      => ['label' => 'خلاصه (روی کارت)', 'type' => 'textarea'],
                'intro_html'   => ['label' => 'مقدمه (زیر تیتر)', 'type' => 'html', 'rows' => 5],
                'header_image' => ['label' => 'تصویر بالای پست', 'type' => 'image'],
                'body_html'    => ['label' => 'متن پست', 'type' => 'html', 'rows' => 18],
                'meta_title'   => ['label' => 'عنوان تب مرورگر (SEO)', 'type' => 'text', 'col' => 6, 'help' => 'حداکثر حدود ۵۵ نویسه؛ خالی = همان عنوان پست.'],
                'meta_desc'    => ['label' => 'توضیحات متا (SEO)', 'type' => 'text', 'col' => 6, 'help' => 'بین ۱۱۰ تا ۱۶۰ نویسه و یکتا؛ خالی = خلاصهٔ پست.'],
                'is_published' => ['label' => 'منتشر شود', 'type' => 'bool', 'default' => 1, 'hidden' => true],
                'publish_at'   => ['label' => 'وضعیت انتشار', 'type' => 'schedule', 'help' => 'زمان‌ها به وقت تهران است.'],
            ],
        ],
        'tool_categories' => [
            'table'    => 'tool_categories',
            'title'    => 'دسته‌بندی سورس کدها',
            'singular' => 'دسته‌بندی',
            'icon'     => 'feathericon-layers',
            'list'     => ['name' => 'نام', 'slug' => 'شناسه'],
            'view_url' => 'Free-Tools/category/{slug}',
            'fields'   => [
                'name'        => ['label' => 'نام دسته (مثلا وردپرس)', 'type' => 'text', 'required' => true],
                'slug'        => ['label' => 'آدرس صفحه (Free-Tools/category/...)', 'type' => 'slug', 'from' => 'name', 'help' => 'فقط حروف انگلیسی، عدد و خط تیره. مثلا: wordpress'],
                'description' => ['label' => 'توضیح دسته (بالای صفحهٔ دسته، برای سئو)', 'type' => 'textarea', 'rows' => 4, 'help' => 'بهتر است کلمهٔ «دانلود رایگان» در آن بیاید.'],
            ],
        ],
        'tools' => [
            'table'    => 'tools',
            'title'    => 'دانلود رایگان سورس کد',
            'singular' => 'سورس کد',
            'icon'     => 'feathericon-download',
            'list'     => ['cover' => 'image', 'title' => 'عنوان', 'category_id' => 'دسته', 'is_published' => 'وضعیت'],
            'view_url' => 'Free-Tools/{slug}',
            'fields'   => [
                'title'         => ['label' => 'عنوان (بدون «دانلود رایگان»؛ خودکار اضافه می‌شود)', 'type' => 'text', 'required' => true],
                'slug'          => ['label' => 'آدرس صفحه (Free-Tools/...)', 'type' => 'slug', 'from' => 'title', 'help' => 'فقط حروف انگلیسی، عدد و خط تیره. مثلا: sms-auth-plugin'],
                'category_id'   => ['label' => 'دسته', 'type' => 'select', 'options_from' => ['tool_categories', 'id', 'name'], 'blank' => 'بدون دسته', 'col' => 6],
                'post_id'       => ['label' => 'مقالهٔ مرتبط (لینک داخلی)', 'type' => 'select', 'options_from' => ['posts', 'id', 'title'], 'blank' => 'بدون مقاله', 'col' => 6],
                'cover'         => ['label' => 'تصویر کارت', 'type' => 'image'],
                'header_image'  => ['label' => 'تصویر بالای صفحه', 'type' => 'image'],
                'excerpt'       => ['label' => 'خلاصه (روی کارت و متای صفحه)', 'type' => 'textarea', 'help' => 'یکی دو جمله دربارهٔ اینکه کد چه کاری می‌کند.'],
                'version'       => ['label' => 'نسخه', 'type' => 'text', 'col' => 4, 'dir' => 'ltr', 'help' => 'مثلا 1.0.0'],
                'license'       => ['label' => 'لایسنس', 'type' => 'text', 'col' => 4, 'dir' => 'ltr', 'default' => 'MIT', 'help' => 'MIT، GPL-2.0، Apache-2.0 و ...'],
                'tech'          => ['label' => 'زبان / فناوری', 'type' => 'text', 'col' => 4, 'dir' => 'ltr', 'help' => 'مثلا PHP, WordPress'],
                'github_url'    => ['label' => 'آدرس مخزن گیتهاب', 'type' => 'github', 'col' => 8, 'dir' => 'ltr', 'help' => 'مثلا https://github.com/mahan/my-plugin. فایلی روی سرور نمی‌آید؛ کاربر ZIP یا دستور clone را از گیتهاب می‌گیرد. اگر مخزن ندارید خالی بگذارید.'],
                'github_branch' => ['label' => 'شاخه (branch)', 'type' => 'text', 'col' => 4, 'dir' => 'ltr', 'default' => 'main'],
                'date_text'     => ['label' => 'تاریخ', 'type' => 'text', 'default' => 'jalali_today'],
                'body_html'     => ['label' => 'توضیحات (نصب، امکانات، آموزش)', 'type' => 'html', 'rows' => 14],
                'files'         => ['label' => 'فایل‌های دانلود (اختیاری، هر نوع فایل)', 'type' => 'files'],
                'faq_text'      => ['label' => 'سؤالات متداول اختصاصی (اختیاری)', 'type' => 'textarea', 'rows' => 6, 'help' => 'هر سؤال در یک خط و جوابش در خط‌های بعدی؛ بین دو سؤال یک خط خالی بگذارید. سؤال‌های «رایگان بودن»، لایسنس و روش دانلود خودکار اضافه می‌شوند.'],
                'meta_title'    => ['label' => 'عنوان تب مرورگر (SEO)', 'type' => 'text', 'col' => 6, 'help' => 'خالی = «دانلود رایگان + عنوان».'],
                'meta_desc'     => ['label' => 'توضیحات متا (SEO)', 'type' => 'text', 'col' => 6, 'help' => 'بین ۱۱۰ تا ۱۶۰ نویسه؛ خالی = خودکار با «دانلود رایگان».'],
                'is_published'  => ['label' => 'منتشر شود', 'type' => 'bool', 'default' => 1, 'hidden' => true],
                'publish_at'    => ['label' => 'وضعیت انتشار', 'type' => 'schedule', 'help' => 'زمان‌ها به وقت تهران است.'],
            ],
        ],
        'service_categories' => [
            'table'    => 'service_categories',
            'title'    => 'دسته‌بندی خدمات',
            'singular' => 'دسته‌بندی',
            'icon'     => 'feathericon-layers',
            'group'    => 'services',
            'list'     => ['icon' => 'image', 'title' => 'نام دسته', 'slug' => 'شناسه'],
            'fields'   => [
                'title'       => ['label' => 'نام دسته (مثلا طراحی و توسعهٔ وب)', 'type' => 'text', 'required' => true, 'col' => 6],
                'slug'        => ['label' => 'شناسه (فقط حروف انگلیسی)', 'type' => 'slug', 'from' => 'title', 'col' => 6, 'help' => 'در فیلتر صفحهٔ خدمات استفاده می‌شود؛ مثلا web. برای دسته‌های فارسی خودتان یک شناسهٔ کوتاه انگلیسی بنویسید.'],
                'icon'        => ['label' => 'آیکون دسته', 'type' => 'image', 'default' => 'assets/icons/icon-cat-web.svg', 'col' => 6],
                'icon_alt'    => ['label' => 'متن جایگزین آیکون', 'type' => 'text', 'col' => 6],
                'description' => ['label' => 'توضیح کوتاه دسته (برای سئو)', 'type' => 'textarea', 'rows' => 3],
            ],
        ],
        'services' => [
            'table'    => 'services',
            'title'    => 'چه کاری انجام می‌دهم',
            'singular' => 'خدمت',
            'icon'     => 'feathericon-grid',
            'group'    => 'about',
            'list'     => ['icon' => 'image', 'title' => 'عنوان', 'category_id' => 'دسته'],
            'fields'   => [
                'title'       => ['label' => 'عنوان', 'type' => 'text', 'required' => true],
                'description' => ['label' => 'توضیح', 'type' => 'textarea'],
                'icon'        => ['label' => 'آیکون', 'type' => 'image', 'default' => 'assets/icons/icon-dev.svg'],
                'icon_alt'    => ['label' => 'متن جایگزین آیکون', 'type' => 'text', 'col' => 6],
                'category_id' => ['label' => 'دسته‌بندی (فیلتر صفحهٔ خدمات)', 'type' => 'select', 'options_from' => ['service_categories', 'id', 'title'], 'blank' => 'بدون دسته', 'col' => 6, 'help' => 'کارت خدمت زیر چیپ همین دسته در صفحهٔ خدمات نشان داده می‌شود. دسته‌ها را از «دسته‌بندی خدمات» بسازید.'],
                'price_mode'  => ['label' => 'نوع قیمت روی کارت صفحهٔ خدمات', 'type' => 'select', 'options' => ['' => 'خودکار (بر اساس مقدارهای قیمت)', 'range' => 'بازهٔ قیمتی', 'fixed' => 'قیمت ثابت', 'monthly' => 'قیمت ماهانه'], 'col' => 6, 'help' => 'خودکار: یک عدد = قیمت ثابت، دو عدد = بازهٔ قیمتی. قیمت فقط وقتی روی کارت می‌آید که فیلد قیمت پر شده باشد.'],
                'price_min'   => ['label' => 'قیمت (تومان) یا حداقل بازهٔ قیمتی', 'type' => 'amount', 'col' => 6, 'help' => 'فقط عدد؛ رقم‌ها خودکار سه‌رقم سه‌رقم جدا می‌شوند. مثلا 5,000,000. خالی بماند تا قیمت نمایش داده نشود.'],
                'price_max'   => ['label' => 'حداکثر بازهٔ قیمتی (تومان)', 'type' => 'amount', 'col' => 6, 'help' => 'فقط برای «بازهٔ قیمتی». خالی بماند تا فقط «از …» نوشته شود.'],
                'time_text'   => ['label' => 'بازهٔ زمان طراحی', 'type' => 'text', 'col' => 6, 'help' => 'مثلا: ۲ تا ۴ هفته. خالی بماند تا روی کارت نیاید.'],
            ],
        ],
        'service_items' => [
            'table'    => 'service_items',
            'title'    => 'جزئیات خدمات (صفحه خدمات)',
            'singular' => 'زیرخدمت',
            'icon'     => 'feathericon-check-square',
            'group'    => 'services',
            'list'     => ['title' => 'عنوان', 'service_id' => 'خدمت', 'description' => 'توضیح'],
            'filter'   => 'service_id',
            'fields'   => [
                'service_id'  => ['label' => 'این زیرخدمت مربوط به کدام خدمت است؟', 'type' => 'select', 'options_from' => ['services', 'id', 'title'], 'col' => 6, 'help' => 'خدمت‌ها از بخش «چه کاری انجام می‌دهم» گرفته می‌شوند. اگر فهرست خالی است، ابتدا یک خدمت بسازید.'],
                'title'       => ['label' => 'عنوان زیرخدمت', 'type' => 'text', 'required' => true, 'col' => 6],
                'description' => ['label' => 'جزئیات (اختیاری)', 'type' => 'textarea', 'rows' => 3, 'help' => 'زیر عنوان در فهرست خدمت نمایش داده می‌شود؛ مثلاً «تا ۵ صفحه، طراحی اختصاصی و سازگار با موبایل».'],
                'icon'        => ['label' => 'آیکون کوچک کنار عنوان (اختیاری)', 'type' => 'text', 'col' => 6, 'dir' => 'ltr', 'help' => 'نام آیکون از فونت Feather؛ مثلا feathericon-layout. خالی بماند تا تیک طلایی نمایش داده شود.'],
            ],
        ],
        'skills' => [
            'table'    => 'skills',
            'title'    => 'مهارت‌های فنی (صفحه درباره من)',
            'singular' => 'مهارت',
            'icon'     => 'feathericon-check-circle',
            'group'    => 'about',
            'list'     => ['text' => 'متن'],
            'fields'   => [
                'text' => ['label' => 'متن مهارت', 'type' => 'text', 'required' => true],
            ],
        ],
        'experiences' => [
            'table'    => 'experiences',
            'title'    => 'خلاصه تجربه کاری (اسلایدر)',
            'singular' => 'تجربه',
            'icon'     => 'feathericon-message-square',
            'group'    => 'about',
            'list'     => ['avatar' => 'image', 'name' => 'مجموعه', 'role' => 'سمت'],
            'fields'   => [
                'name'      => ['label' => 'نام مجموعه', 'type' => 'text', 'required' => true],
                'role'      => ['label' => 'سمت (داخل پاپ‌آپ)', 'type' => 'text'],
                'avatar'    => ['label' => 'لوگو / آواتار', 'type' => 'image'],
                'caption'   => ['label' => 'متن کوتاه روی اسلاید', 'type' => 'textarea'],
                'body_html' => ['label' => 'متن کامل پاپ‌آپ', 'type' => 'html', 'rows' => 6],
            ],
        ],
        'resume_items' => [
            'table'    => 'resume_items',
            'title'    => 'تحصیلات و سوابق',
            'singular' => 'آیتم رزومه',
            'icon'     => 'feathericon-book-open',
            'group'    => 'resume',
            'list'     => ['section' => 'بخش', 'title' => 'عنوان', 'period' => 'زیرعنوان'],
            'filter'   => 'section',
            'fields'   => [
                'section'     => ['label' => 'بخش', 'type' => 'select', 'options' => ['education' => 'تحصیلات و مدارک', 'experience' => 'سوابق شغلی و پروژه‌ها']],
                'title'       => ['label' => 'عنوان', 'type' => 'text', 'required' => true],
                'period'      => ['label' => 'زیرعنوان (محل / دوره)', 'type' => 'text'],
                'description' => ['label' => 'توضیحات', 'type' => 'textarea', 'rows' => 5],
            ],
        ],
        'socials' => [
            'table'    => 'socials',
            'title'    => 'شبکه‌های اجتماعی',
            'singular' => 'لینک اجتماعی',
            'icon'     => 'feathericon-share-2',
            'group'    => 'profile',
            'list'     => ['icon' => 'نوع', 'url' => 'لینک'],
            'fields'   => [
                'icon' => ['label' => 'نوع', 'type' => 'select', 'options' => FEATHER_SOCIAL_ICONS],
                'url'  => ['label' => 'لینک', 'type' => 'text', 'required' => true, 'dir' => 'ltr'],
            ],
        ],
    ];
}

function resource(string $key): array
{
    $all = resources();
    if (!isset($all[$key])) {
        http_response_code(404);
        exit('Unknown section');
    }
    return $all[$key] + ['key' => $key];
}

function setting_groups(): array
{
    return [
        'profile' => [
            'title' => 'پروفایل و سایدبار',
            'icon'  => 'feathericon-user',
            'fields' => [
                'profile_name'        => ['label' => 'نام', 'type' => 'text', 'col' => 6],
                'profile_badge'       => ['label' => 'عنوان زیر نام', 'type' => 'text', 'col' => 6],
                'profile_avatar'      => ['label' => 'عکس پروفایل', 'type' => 'image'],
                'contact_email'       => ['label' => 'ایمیل', 'type' => 'text', 'col' => 6, 'dir' => 'ltr'],
                'contact_phone'       => ['label' => 'تلفن', 'type' => 'text', 'col' => 6, 'dir' => 'ltr'],
                'work_status'         => ['label' => 'وضعیت همکاری', 'type' => 'text', 'col' => 6],
                'location'            => ['label' => 'موقعیت مکانی', 'type' => 'text', 'col' => 6],
                'sidebar_toggle_text' => ['label' => 'متن دکمه موبایل', 'type' => 'text'],
            ],
            'related' => ['socials'],
        ],
        'about' => [
            'title' => 'صفحه درباره من',
            'icon'  => 'feathericon-home',
            'fields' => [
                'about_title'      => ['label' => 'تیتر صفحه', 'type' => 'text'],
                'about_html'       => ['label' => 'متن معرفی', 'type' => 'html', 'rows' => 8],
                'services_title'   => ['label' => 'تیتر بخش خدمات', 'type' => 'text', 'col' => 4],
                'skills_title'     => ['label' => 'تیتر بخش مهارت‌ها', 'type' => 'text', 'col' => 4],
                'experience_title' => ['label' => 'تیتر بخش تجربه کاری', 'type' => 'text', 'col' => 4],
                'home_cta_title'   => ['label' => 'تیتر کادر دعوت به تماس', 'type' => 'text', 'col' => 6],
                'home_cta_button'  => ['label' => 'متن دکمهٔ کادر تماس', 'type' => 'text', 'col' => 6],
                'home_cta_caption' => ['label' => 'متن کادر دعوت به تماس', 'type' => 'text', 'col' => 12],
            ],
            'related' => ['services', 'skills', 'experiences'],
        ],
        'resume' => [
            'title' => 'صفحه رزومه',
            'icon'  => 'feathericon-file-text',
            'fields' => [
                'resume_title'            => ['label' => 'تیتر صفحه', 'type' => 'text', 'col' => 6],
                'resume_education_title'  => ['label' => 'تیتر بخش تحصیلات', 'type' => 'text', 'col' => 6],
                'resume_experience_title' => ['label' => 'تیتر بخش سوابق', 'type' => 'text', 'col' => 6],
                'resume_skills_title'     => ['label' => 'تیتر بخش مهارت‌ها', 'type' => 'text', 'col' => 6],
                'resume_intro_html'       => ['label' => 'متن معرفی (زیر تیتر)', 'type' => 'html', 'rows' => 5],
            ],
            'related' => ['resume_items'],
        ],
        'portfolio' => [
            'title' => 'صفحه نمونه کارها',
            'icon'  => 'feathericon-image',
            'fields' => [
                'portfolio_title'              => ['label' => 'تیتر صفحه', 'type' => 'text', 'col' => 6],
                'portfolio_filter_placeholder' => ['label' => 'متن انتخاب دسته (موبایل)', 'type' => 'text', 'col' => 6],
                'portfolio_filter_all'         => ['label' => 'متن فیلتر «همه»', 'type' => 'text', 'col' => 4],
                'project_page_title'           => ['label' => 'تیتر صفحه هر پروژه', 'type' => 'text', 'col' => 4],
                'portfolio_back_text'          => ['label' => 'متن دکمه بازگشت', 'type' => 'text', 'col' => 4],
                'portfolio_intro_html'         => ['label' => 'متن معرفی (زیر تیتر)', 'type' => 'html', 'rows' => 5],
            ],
            'related' => ['projects', 'categories'],
        ],
        'blog' => [
            'title' => 'صفحه وبلاگ',
            'icon'  => 'feathericon-edit-3',
            'fields' => [
                'blog_title'      => ['label' => 'تیتر صفحه', 'type' => 'text', 'col' => 4],
                'post_page_title' => ['label' => 'تیتر صفحه هر پست', 'type' => 'text', 'col' => 4],
                'blog_empty_text' => ['label' => 'متن وقتی پستی منتشر نشده', 'type' => 'text', 'col' => 4],
                'blog_intro_html' => ['label' => 'متن معرفی (زیر جستجو)', 'type' => 'html', 'rows' => 5],
            ],
            'related' => ['posts', 'post_categories'],
        ],
        'tools' => [
            'title' => 'صفحه دانلود رایگان سورس کد',
            'icon'  => 'feathericon-download',
            'fields' => [
                'nav_tools'             => ['label' => 'منو: دانلودها', 'type' => 'text', 'col' => 4],
                'tools_title'           => ['label' => 'تیتر صفحه (H1)', 'type' => 'text', 'col' => 4],
                'tools_page_title'      => ['label' => 'تیتر بالای صفحهٔ هر سورس کد', 'type' => 'text', 'col' => 4],
                'tools_intro_html'      => ['label' => 'متن معرفی (زیر تیتر)', 'type' => 'html', 'rows' => 6],
                'tools_empty_text'      => ['label' => 'متن وقتی چیزی منتشر نشده', 'type' => 'text'],
                'seo_tools_title'       => ['label' => 'عنوان تب: دانلود رایگان', 'type' => 'text', 'col' => 6],
                'seo_tools_description' => ['label' => 'توضیحات: دانلود رایگان', 'type' => 'text', 'col' => 6],
            ],
            'related' => ['tools', 'tool_categories'],
        ],
        'contact' => [
            'title' => 'صفحه تماس',
            'icon'  => 'feathericon-map-pin',
            'fields' => [
                'contact_title'        => ['label' => 'تیتر صفحه', 'type' => 'text', 'col' => 6],
                'contact_form_title'   => ['label' => 'تیتر فرم', 'type' => 'text', 'col' => 6],
                'contact_intro_html'   => ['label' => 'متن معرفی (زیر تیتر)', 'type' => 'html', 'rows' => 5],
                'contact_success_text' => ['label' => 'پیام بعد از ارسال موفق فرم', 'type' => 'text'],
                'map_lat'              => ['label' => 'عرض جغرافیایی (lat)', 'type' => 'text', 'col' => 4, 'dir' => 'ltr'],
                'map_lng'              => ['label' => 'طول جغرافیایی (lng)', 'type' => 'text', 'col' => 4, 'dir' => 'ltr'],
                'map_zoom'             => ['label' => 'زوم نقشه', 'type' => 'number', 'col' => 4],
                'map_popup'            => ['label' => 'متن روی نشانگر نقشه', 'type' => 'text'],
            ],
        ],
        'services' => [
            'title' => 'صفحه خدمات',
            'icon'  => 'feathericon-briefcase',
            'fields' => [
                'services_enabled'         => ['label' => 'نمایش صفحهٔ خدمات در سایت (منو، صفحه و نقشهٔ سایت)', 'type' => 'bool'],
                'services_page_title'      => ['label' => 'تیتر صفحه (H1)', 'type' => 'text', 'col' => 6],
                'services_includes_title'  => ['label' => 'تیتر فهرست خدمات داخل هر کارت', 'type' => 'text', 'col' => 6],
                'services_page_intro_html' => ['label' => 'متن معرفی (زیر تیتر)', 'type' => 'html', 'rows' => 5],
                'services_cta_text'        => ['label' => 'متن دکمهٔ تماس با ما', 'type' => 'text', 'col' => 6],
                'services_empty_text'      => ['label' => 'متن وقتی هنوز خدمتی ثبت نشده', 'type' => 'text', 'col' => 6],
                'services_home_count'      => ['label' => 'تعداد خدمات در صفحه اصلی', 'type' => 'number', 'col' => 6, 'help' => 'بقیهٔ خدمات با دکمهٔ «نمایش خدمات بیشتر» به صفحهٔ خدمات می‌روند.'],
                'services_more_text'       => ['label' => 'متن دکمهٔ نمایش خدمات بیشتر', 'type' => 'text', 'col' => 6],
            ],
            'related' => ['services', 'service_categories', 'service_items'],
        ],
        'seo' => [
            'title' => 'منو و سئو',
            'icon'  => 'feathericon-search',
            'fields' => [
                'nav_about'                => ['label' => 'منو: درباره من', 'type' => 'text', 'col' => 4],
                'nav_services'             => ['label' => 'منو: خدمات', 'type' => 'text', 'col' => 4],
                'nav_resume'               => ['label' => 'منو: رزومه', 'type' => 'text', 'col' => 4],
                'nav_portfolio'            => ['label' => 'منو: نمونه کارها', 'type' => 'text', 'col' => 4],
                'nav_blog'                 => ['label' => 'منو: وبلاگ', 'type' => 'text', 'col' => 4],
                'nav_contact'              => ['label' => 'منو: تماس', 'type' => 'text', 'col' => 4],
                'site_author'              => ['label' => 'نام سایت / نویسنده (متا)', 'type' => 'text', 'col' => 6, 'dir' => 'ltr'],
                'site_description'         => ['label' => 'توضیحات پیش‌فرض سایت', 'type' => 'text', 'col' => 6],
                'seo_index_title'          => ['label' => 'عنوان تب: درباره من', 'type' => 'text', 'col' => 6],
                'seo_index_description'    => ['label' => 'توضیحات: درباره من', 'type' => 'text', 'col' => 6],
                'seo_resume_title'         => ['label' => 'عنوان تب: رزومه', 'type' => 'text', 'col' => 6],
                'seo_resume_description'   => ['label' => 'توضیحات: رزومه', 'type' => 'text', 'col' => 6],
                'seo_portfolio_title'      => ['label' => 'عنوان تب: نمونه کارها', 'type' => 'text', 'col' => 6],
                'seo_portfolio_description' => ['label' => 'توضیحات: نمونه کارها', 'type' => 'text', 'col' => 6],
                'seo_blog_title'           => ['label' => 'عنوان تب: وبلاگ', 'type' => 'text', 'col' => 6],
                'seo_blog_description'     => ['label' => 'توضیحات: وبلاگ', 'type' => 'text', 'col' => 6],
                'seo_services_title'       => ['label' => 'عنوان تب: خدمات', 'type' => 'text', 'col' => 6],
                'seo_services_description' => ['label' => 'توضیحات: خدمات', 'type' => 'text', 'col' => 6],
                'seo_contact_title'        => ['label' => 'عنوان تب: تماس', 'type' => 'text', 'col' => 6],
                'seo_contact_description'  => ['label' => 'توضیحات: تماس', 'type' => 'text', 'col' => 6],
                'site_url'                 => ['label' => 'آدرس اصلی سایت (مثلا https://example.ir)', 'type' => 'text', 'col' => 12, 'dir' => 'ltr'],
                'seo_google_verification'  => ['label' => 'کد تایید گوگل سرچ کنسول (فقط مقدار content)', 'type' => 'text', 'col' => 6, 'dir' => 'ltr'],
                'seo_bing_verification'    => ['label' => 'کد تایید بینگ (فقط مقدار content)', 'type' => 'text', 'col' => 6, 'dir' => 'ltr'],
            ],
        ],
    ];
}
