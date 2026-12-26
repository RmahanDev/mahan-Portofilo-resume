<?php
// Blog category archive: /Blogs/category/{slug} and /Blogs/category/{slug}/page/{n} (see .htaccess).
$GLOBALS['ROOT_DEPTH'] = 2;
require __DIR__ . '/app/bootstrap.php';

$prefix = '../../';
$active = 'blog';

$catSlug = isset($_GET['cat']) && is_string($_GET['cat']) ? (string) $_GET['cat'] : '';
$pageParam = isset($_GET['page']) && is_string($_GET['page']) ? $_GET['page'] : '';
if (!sec_slug($catSlug)) {
    not_found($prefix);
}
$category = blog_category_by_slug($catSlug);
if (!$category) {
    not_found($prefix);
}
$totalPosts = blog_published_count((int) $category['id']);
if ($totalPosts === 0) {
    not_found($prefix);
}

$page = max(1, (int) $pageParam);
$canonicalCategory = blog_category_path((string) $category['slug']);
if ($catSlug !== $category['slug'] || ($pageParam !== '' && $page === 1)) {
    // /Blogs/category/SEO or .../page/1 are duplicates of the canonical address.
    header('Location: ' . url_for($page > 1 ? blog_category_path((string) $category['slug'], $page) : $canonicalCategory), true, 301);
    exit;
}
$totalPages = max(1, (int) ceil($totalPosts / BLOG_PER_PAGE));
if ($page > $totalPages) {
    not_found($prefix);
}
$posts = blog_published_posts((int) $category['id'], BLOG_PER_PAGE, ($page - 1) * BLOG_PER_PAGE);

$blogName = setting('blog_title') !== '' ? setting('blog_title') : setting('nav_blog');
$catName = (string) $category['name'];
$metaTitle = trim((string) $category['meta_title']) !== '' ? trim((string) $category['meta_title']) : 'مقاله‌های ' . $catName;
$titleSuffix = true;
$description = trim((string) $category['meta_desc']);
if ($description === '') {
    $description = trim((string) $category['description']) !== ''
        ? meta_text((string) $category['description'], 160)
        : meta_text('مقاله‌های دستهٔ ' . $catName . ' در وبلاگ ' . setting('profile_name'), 160);
}

$pageLabel = 'صفحهٔ ' . fa_digits((string) $page);
$title = $page > 1 ? $metaTitle . ' - ' . $pageLabel : $metaTitle;
$canonicalPath = blog_category_path((string) $category['slug'], $page);
$boxOuterClass = 'pb-0 blog-box';

$items = [];
$offset = ($page - 1) * BLOG_PER_PAGE;
foreach ($posts as $i => $post) {
    $items[] = ['@type' => 'ListItem', 'position' => $offset + $i + 1, 'url' => url_for(blog_post_path($post)), 'name' => $post['title']];
}
$trail = [[$blogName, 'blog'], [$catName, $canonicalCategory]];
if ($page > 1) {
    $trail[] = [$pageLabel, $canonicalPath];
}
$schema = schema_page('CollectionPage', $canonicalPath, $title, $description, $trail,
    ['mainEntity' => ['@type' => 'ItemList', 'numberOfItems' => $totalPosts, 'itemListElement' => $items]]);

// View variables (app/views/blog_archive.php).
$heading = $catName;
$introHtml = trim((string) $category['description']) !== '' ? '<p>' . e((string) $category['description']) . '</p>' : '';
$categories = blog_categories_in_use();
$currentCategoryId = (int) $category['id'];
$allTotal = blog_published_count();
$basePath = $canonicalCategory;
$crumbs = [[$blogName, 'blog'], [$catName, $canonicalCategory]];
if ($page > 1) {
    $crumbs[] = [$pageLabel, $canonicalPath];
}
$showSearch = false;
$searchQuery = '';
$searchCount = 0;
$isSearch = false;

$extraHead = '    <link rel="stylesheet" type="text/css" href="' . $prefix . 'assets/styles/blog.css?v=' . ASSET_VERSION . '" />' . "\n";

require __DIR__ . '/app/views/layout_top.php';
require __DIR__ . '/app/views/blog_archive.php';
require __DIR__ . '/app/views/layout_bottom.php';
