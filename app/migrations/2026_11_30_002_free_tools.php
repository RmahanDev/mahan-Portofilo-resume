<?php
/**
 * Free source code and tools section (/Free-Tools): categories, tools, uploaded files, and the default texts.
 *
 * A tool has an optional GitHub repository (the visitor downloads the ZIP or clones from GitHub, so nothing heavy is
 * stored here) and optional uploaded files (kept under uploads/downloads and streamed by download.php).
 * Texts are only inserted while the setting does not exist, so anything edited in the admin is kept.
 */

declare(strict_types=1);

return static function (PDO $pdo): void {
    $pdo->exec('CREATE TABLE IF NOT EXISTS tool_categories (
        id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        slug        VARCHAR(150) NOT NULL UNIQUE,
        name        VARCHAR(200) NOT NULL,
        description TEXT         NOT NULL,
        sort        INT NOT NULL DEFAULT 0
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');

    $pdo->exec('CREATE TABLE IF NOT EXISTS tools (
        id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        slug          VARCHAR(150) NOT NULL UNIQUE,
        title         VARCHAR(300) NOT NULL,
        category_id   INT UNSIGNED NOT NULL DEFAULT 0,
        post_id       INT UNSIGNED NOT NULL DEFAULT 0,
        source_type   VARCHAR(20)  NOT NULL DEFAULT \'\',
        source_id     INT UNSIGNED NOT NULL DEFAULT 0,
        cover         VARCHAR(500) NOT NULL DEFAULT \'\',
        header_image  VARCHAR(500) NOT NULL DEFAULT \'\',
        excerpt       TEXT         NOT NULL,
        version       VARCHAR(50)  NOT NULL DEFAULT \'\',
        license       VARCHAR(60)  NOT NULL DEFAULT \'MIT\',
        tech          VARCHAR(200) NOT NULL DEFAULT \'\',
        github_url    VARCHAR(300) NOT NULL DEFAULT \'\',
        github_branch VARCHAR(100) NOT NULL DEFAULT \'main\',
        date_text     VARCHAR(100) NOT NULL DEFAULT \'\',
        body_html     MEDIUMTEXT   NOT NULL,
        faq_text      TEXT         NOT NULL,
        meta_title    VARCHAR(300) NOT NULL DEFAULT \'\',
        meta_desc     VARCHAR(500) NOT NULL DEFAULT \'\',
        is_published  TINYINT(1)   NOT NULL DEFAULT 1,
        publish_at    DATETIME NULL DEFAULT NULL,
        views         INT UNSIGNED NOT NULL DEFAULT 0,
        downloads     INT UNSIGNED NOT NULL DEFAULT 0,
        sort          INT NOT NULL DEFAULT 0,
        created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        KEY idx_tools_category (category_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');

    $pdo->exec('CREATE TABLE IF NOT EXISTS tool_files (
        id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        tool_id   INT UNSIGNED NOT NULL,
        name      VARCHAR(255) NOT NULL,
        path      VARCHAR(500) NOT NULL,
        size      BIGINT UNSIGNED NOT NULL DEFAULT 0,
        downloads INT UNSIGNED NOT NULL DEFAULT 0,
        sort      INT NOT NULL DEFAULT 0,
        CONSTRAINT fk_tool_file FOREIGN KEY (tool_id) REFERENCES tools(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');

    // Default categories (only on the very first run, so deleting one in the admin is respected).
    $count = $pdo->query('SELECT COUNT(*) FROM tool_categories');
    $empty = (int) $count->fetchColumn() === 0;
    $count->closeCursor();
    $migrated = $pdo->query("SELECT COUNT(*) FROM settings WHERE k = 'tools_title'");
    $first = (int) $migrated->fetchColumn() === 0;
    $migrated->closeCursor();
    if ($empty && $first) {
        $insert = $pdo->prepare('INSERT INTO tool_categories (slug, name, description, sort) VALUES (?, ?, ?, ?)');
        $insert->execute(['wordpress', 'وردپرس', 'دانلود رایگان افزونه، قالب و کدهای آماده وردپرس با سورس کامل. همهٔ موردها با لایسنس آزاد منتشر شده‌اند و می‌توانید در سایت شخصی یا پروژهٔ مشتری استفاده کنید.', 1]);
        $insert->execute(['laravel', 'لاراول', 'دانلود رایگان سورس کد پروژه‌ها و پکیج‌های لاراول. کد تمیز، قابل اجرا و آمادهٔ شخصی‌سازی برای یادگیری یا شروع پروژهٔ واقعی.', 2]);
        $insert->execute(['php', 'PHP', 'دانلود رایگان اسکریپت و سورس کد PHP؛ از ابزارهای کوچک تا پروژه‌های کامل، همراه با توضیح نصب و استفاده.', 3]);
        $insert->execute(['tools', 'ابزار و اسکریپت', 'دانلود رایگان ابزارها و اسکریپت‌های کاربردی برنامه‌نویسی و مدیریت وب‌سایت که در کار روزانه به من کمک کرده‌اند.', 4]);
    }

    $defaults = [
        'nav_tools'            => 'دانلودها',
        'tools_title'          => 'دانلود رایگان سورس کد و ابزارها',
        'tools_page_title'     => 'دانلود رایگان سورس کد',
        'tools_empty_text'     => 'به‌زودی سورس کدها و ابزارهای رایگان اینجا قرار می‌گیرند.',
        'tools_intro_html'     => '<p>در این بخش سورس کد پروژه‌ها، افزونه‌ها و ابزارهایی را که خودم ساخته‌ام <strong>رایگان</strong> منتشر می‌کنم. برای دانلود نیازی به ثبت‌نام یا پرداخت نیست؛ هر مورد یا مستقیم از گیتهاب قابل دریافت است (فایل ZIP یا دستور clone) یا فایلش همین‌جا آماده است.</p><p>همهٔ کدها با لایسنس آزاد (بیشتر MIT) منتشر می‌شوند: می‌توانید در پروژهٔ شخصی و تجاری استفاده کنید، تغییر بدهید و یاد بگیرید.</p>',
        'seo_tools_title'      => 'دانلود رایگان سورس کد، افزونه و ابزار',
        'seo_tools_description' => 'دانلود رایگان سورس کد پروژه‌ها، افزونه‌های وردپرس، پکیج‌های لاراول و اسکریپت‌های PHP با لایسنس آزاد MIT. بدون ثبت‌نام، مستقیم از گیتهاب یا فایل آماده.',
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
