<?php
// One free source code page, served at /Free-Tools/{slug} (see .htaccess).
// The "free" label, the price of 0 and the download buttons exist only here, not on the article or project it may come from.
$GLOBALS['ROOT_DEPTH'] = 1;
require __DIR__ . '/app/bootstrap.php';

$prefix = '../';
$slug = (string) ($_GET['slug'] ?? '');
$tool = row(
    'SELECT t.*, c.name AS category_name, c.slug AS category_slug
     FROM tools t LEFT JOIN tool_categories c ON c.id = t.category_id
     WHERE t.slug = ? AND t.is_published = 1',
    [$slug]
);
if (!$tool) {
    not_found($prefix);
}

$gh = tool_github($tool);
$files = tool_files((int) $tool['id']);
$license = $tool['license'] !== '' ? $tool['license'] : 'MIT';
$faq = tool_faq($tool, $gh !== null, $files !== []);
$heading = tool_heading($tool);

// Where the full write-up lives: the article or project this item was imported from, or a chosen article.
$origin = null;
if ($tool['source_type'] === 'post' && (int) $tool['source_id'] > 0) {
    $o = row('SELECT slug, title FROM posts WHERE id = ? AND is_published = 1', [(int) $tool['source_id']]);
    $origin = $o ? ['url' => $prefix . 'Blogs/' . rawurlencode($o['slug']), 'title' => $o['title'], 'kind' => 'مقالهٔ'] : null;
} elseif ($tool['source_type'] === 'project' && (int) $tool['source_id'] > 0) {
    $o = row('SELECT slug, title FROM projects WHERE id = ? AND is_published = 1', [(int) $tool['source_id']]);
    $origin = $o ? ['url' => $prefix . 'Projects/' . rawurlencode($o['slug']), 'title' => $o['title'], 'kind' => 'نمونه‌کار'] : null;
}
if ($origin === null && (int) $tool['post_id'] > 0) {
    $o = row('SELECT slug, title FROM posts WHERE id = ? AND is_published = 1', [(int) $tool['post_id']]);
    $origin = $o ? ['url' => $prefix . 'Blogs/' . rawurlencode($o['slug']), 'title' => $o['title'], 'kind' => 'مقالهٔ'] : null;
}

$active = 'tools';
$title = tool_seo_title($tool);
$description = tool_seo_description($tool);
$scrollLine = true;
$htmlDir = true;
$ogType = 'article';
$titleSuffix = true;
$canonicalPath = tool_url_path($tool);
$toolUrl = url_for($canonicalPath);

$image = $tool['header_image'] !== '' ? $tool['header_image'] : $tool['cover'];
if ($image !== '') {
    $socialImage = absolute_url($image);
    $socialImageAlt = $heading;
}
$published = jalali_text_to_iso($tool['date_text']) ?? substr((string) $tool['created_at'], 0, 10);
$modified = iso_datetime($tool['updated_at']);
if ($modified === null || substr($modified, 0, 10) < $published) {
    $modified = $published;
}
$articleMeta = ['published' => $published, 'modified' => $modified, 'section' => (string) $tool['category_name']];
$person = ['@id' => site_url() . '/#person'];

$code = array_filter([
    '@type'               => 'SoftwareSourceCode',
    '@id'                 => $toolUrl . '#code',
    'name'                => $heading,
    'description'         => $description,
    'url'                 => $toolUrl,
    'mainEntityOfPage'    => ['@type' => 'WebPage', '@id' => $toolUrl],
    'image'               => $image !== '' ? [$socialImage] : null,
    'inLanguage'          => 'fa-IR',
    'programmingLanguage' => $tool['tech'] !== '' ? $tool['tech'] : null,
    'codeRepository'      => $gh ? $gh['web'] : null,
    'version'             => $tool['version'] !== '' ? $tool['version'] : null,
    'license'             => license_url($license) !== '' ? license_url($license) : $license,
    'datePublished'       => $published,
    'dateModified'        => $modified,
    'isAccessibleForFree' => true,
    'author'              => $person,
    'publisher'           => $person,
    'offers'              => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'IRR', 'availability' => 'https://schema.org/InStock', 'url' => $toolUrl],
]);
$schema = [
    $code,
    ['@id' => $toolUrl . '#breadcrumb'] + schema_breadcrumb(array_values(array_filter([
        [setting('profile_name'), site_url() . '/'],
        [setting('tools_title'), url_for('Free-Tools')],
        $tool['category_slug'] ? [$tool['category_name'], url_for('Free-Tools/category/' . rawurlencode($tool['category_slug']))] : null,
        [$heading, $toolUrl],
    ]))),
    schema_faq($toolUrl, $faq),
];

$related = published_tools((int) $tool['category_id'], 3, (int) $tool['id']);
if (count($related) < 3) {
    $have = array_merge([(int) $tool['id']], array_map('intval', array_column($related, 'id')));
    foreach (published_tools(0, 6) as $r) {
        if (count($related) >= 3) {
            break;
        }
        if (!in_array((int) $r['id'], $have, true)) {
            $related[] = $r;
        }
    }
}

$extraHead = '    <link rel="stylesheet" type="text/css" href="' . $prefix . 'assets/styles/tools.css?v=' . ASSET_VERSION . '" />' . "\n";
$extraScripts = '    <script src="' . $prefix . 'assets/js/tools.js?v=' . ASSET_VERSION . '"></script>' . "\n";

$trackType = 'tool';
$trackId = (int) $tool['id'];
require __DIR__ . '/app/views/layout_top.php';
$tool['views'] = (int) ($tool['views'] ?? 0) + ($trackCounted ? 1 : 0);
$captchaUrl = $prefix . 'captcha';
?>

                        <div class="pb-0 pb-sm-2">
                            <h2 class="title title--h1 title__separate"><?= s('tools_page_title') ?></h2>
                        </div>

                        <div class="pb-3">
                            <header class="header-post">
                                <h1 class="title title--h1"><?= e($heading) ?></h1>
                                <ul class="post-meta">
                                    <li><i class="feathericon-gift"></i>رایگان</li>
<?php if ($tool['category_name'] !== null && $tool['category_name'] !== ''): ?>
                                    <li><i class="feathericon-tag"></i><a href="<?= $prefix ?>Free-Tools/category/<?= e(rawurlencode($tool['category_slug'])) ?>"><?= e($tool['category_name']) ?></a></li>
<?php endif; ?>
<?php if ($tool['date_text'] !== ''): ?>
                                    <li><i class="feathericon-calendar"></i><?= e($tool['date_text']) ?></li>
<?php endif; ?>
                                    <li><i class="feathericon-eye"></i><?= views_text($tool['views']) ?> بازدید</li>
                                    <li><i class="feathericon-download"></i><?= views_text($tool['downloads']) ?> دانلود</li>
                                </ul>
<?php if (trim($tool['excerpt']) !== ''): ?>
                                <div class="caption-post">
                                    <p><?= e($tool['excerpt']) ?></p>
                                </div>
<?php endif; ?>
<?php if ($tool['header_image'] !== ''): ?>
                                <div class="header-post__image-wrap">
                                    <img class="cover lazyload" src="<?= asset($tool['header_image'], $prefix) ?>" alt="<?= e($heading) ?>" fetchpriority="high" />
                                </div>
<?php endif; ?>
                            </header>

                            <ul class="tool-facts">
                                <li><span>قیمت</span><strong class="is-free">۰ تومان (رایگان)</strong></li>
                                <li><span>لایسنس</span><strong dir="ltr"><?php if (license_url($license) !== ''): ?><a href="<?= e(license_url($license)) ?>" target="_blank" rel="noopener nofollow"><?= e($license) ?></a><?php else: ?><?= e($license) ?><?php endif; ?></strong></li>
<?php if ($tool['version'] !== ''): ?>
                                <li><span>نسخه</span><strong dir="ltr"><?= e($tool['version']) ?></strong></li>
<?php endif; ?>
<?php if ($tool['tech'] !== ''): ?>
                                <li><span>زبان / فناوری</span><strong dir="ltr"><?= e($tool['tech']) ?></strong></li>
<?php endif; ?>
                            </ul>

                            <div class="tool-offer">
                                <div class="tool-offer__price"><b>رایگان</b><small>بدون ثبت‌نام و پرداخت</small></div>
                                <div class="tool-offer__actions">
<?php if ($gh): ?>
                                    <a class="btn" href="<?= e($gh['web']) ?>" data-download="modal" data-dialog="dl-github" data-status="main" data-captcha="<?= e($captchaUrl) ?>"><i class="feathericon-download" aria-hidden="true"></i>دانلود سورس کد</a>
<?php endif; ?>
                                    <p class="captcha-status" data-captcha-status="main" role="status" aria-live="polite" hidden></p>
<?php if (!$gh && !$files): ?>
                                    <span class="admin-muted">لینک دانلود به‌زودی اضافه می‌شود.</span>
<?php endif; ?>
                                </div>
                            </div>

<?php if ($files): ?>
                            <h2 class="title title--h2">فایل‌های دانلود</h2>
                            <ul class="tool-files">
<?php foreach ($files as $f): ?>
                                <li>
                                    <i class="feathericon-file" aria-hidden="true"></i>
                                    <span class="tool-files__name" dir="auto"><?= e($f['name']) ?></span>
                                    <span class="tool-files__meta"><?= e(format_bytes((int) $f['size'])) ?> · <?= views_text($f['downloads']) ?> دانلود</span>
                                    <a class="btn btn--small" href="<?= $prefix ?>Download/<?= (int) $f['id'] ?>" rel="nofollow" data-download="file" data-status="f<?= (int) $f['id'] ?>" data-captcha="<?= e($captchaUrl) ?>"><i class="feathericon-download" aria-hidden="true"></i>دانلود</a>
                                    <p class="captcha-status" data-captcha-status="f<?= (int) $f['id'] ?>" role="status" aria-live="polite" hidden></p>
                                </li>
<?php endforeach; ?>
                            </ul>
<?php endif; ?>

<?php if ($origin): ?>
                            <div class="tool-source">توضیحات کامل و آموزش این سورس کد را در <?= e($origin['kind']) ?> <a href="<?= e($origin['url']) ?>">«<?= e($origin['title']) ?>»</a> بخوانید.</div>
<?php endif; ?>

<?php if (trim($tool['body_html']) !== ''): ?>
                            <div class="caption-post">
                                <?= rich($tool['body_html'], $prefix) ?>
                            </div>
<?php endif; ?>

                            <section class="tool-faq caption-post" style="margin-top:2.5rem">
                                <h2 class="title title--h2">سؤالات متداول</h2>
<?php foreach ($faq as [$question, $answer]): ?>
                                <details>
                                    <summary><?= e($question) ?></summary>
                                    <p><?= e($answer) ?></p>
                                </details>
<?php endforeach; ?>
                            </section>

<?php
$linkHeading = 'سورس کدهای رایگان دیگر';
$linkMore = 'دانلود رایگان';
$linkCards = array_map(static fn($r) => ['url' => $prefix . tool_url_path($r), 'title' => tool_heading($r), 'image' => $r['cover'] !== '' ? $r['cover'] : $r['header_image'], 'label' => tool_label($r)], $related);
$linkCards = array_values(array_filter($linkCards, static fn($c) => $c['image'] !== ''));
require __DIR__ . '/app/views/link_cards.php';
?>
                        </div>
<?php
ob_start();
if ($gh): ?>
    <dialog class="dl-dialog" id="dl-github" aria-labelledby="dl-github-title">
        <div class="dl-dialog__inner">
            <div class="dl-dialog__head">
                <h2 class="title title--h3" id="dl-github-title">دانلود سورس کد <?= e($tool['title']) ?></h2>
                <button type="button" class="dl-dialog__close" data-dialog-close aria-label="بستن"><i class="feathericon-x" aria-hidden="true"></i></button>
            </div>
            <span class="dl-dialog__label">دستور کلون پروژه (ترمینال)</span>
            <div class="dl-dialog__code">
                <code id="dl-clone"><?= e($gh['command']) ?></code>
                <button type="button" class="btn btn--small" data-copy="dl-clone"><i class="feathericon-copy" aria-hidden="true"></i> <span>کپی</span></button>
            </div>
            <div class="dl-dialog__actions">
                <a class="btn" href="<?= e($gh['zip']) ?>" rel="nofollow noopener"><i class="feathericon-download" aria-hidden="true"></i>دانلود فایل ZIP</a>
                <a class="btn btn--small" href="<?= e($gh['web']) ?>" target="_blank" rel="noopener"><i class="feathericon-github" aria-hidden="true"></i>مشاهده در گیتهاب</a>
            </div>
            <p class="dl-dialog__note">فایل مستقیم از گیتهاب دریافت می‌شود و روی این سایت ذخیره نشده است. لایسنس: <span dir="ltr"><?= e($license) ?></span></p>
        </div>
    </dialog>
<?php endif;
$afterMain = ob_get_clean();
require __DIR__ . '/app/views/layout_bottom.php';
