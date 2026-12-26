<?php
// Blog index: /blog, paginated /blog/page/N and the server-side fallback of the live search (/blog?q=...). See .htaccess.
$_uriPath = rawurldecode((string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH));
$_paged = preg_match('~/blog/page/[0-9]+/?$~i', $_uriPath) === 1;
$GLOBALS['ROOT_DEPTH'] = $_paged ? 2 : 0;
require __DIR__ . '/app/bootstrap.php';

$prefix = $_paged ? '../../' : '';
$active = 'blog';

$qRaw = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
$qRaw = mb_substr($qRaw, 0, 80);
$isSearch = $qRaw !== '' && blog_search_ready($qRaw);
$pageParam = isset($_GET['page']) && is_string($_GET['page']) ? $_GET['page'] : '';
$page = max(1, (int) $pageParam);

$allTotal = blog_published_count();
$totalPages = max(1, (int) ceil($allTotal / BLOG_PER_PAGE));
$searchCount = 0;
$matches = [];

if ($isSearch) {
    $matches = blog_search_posts($qRaw);
    $searchCount = count($matches);
    $posts = array_slice($matches, 0, BLOG_PER_PAGE);
    $page = 1;
    $totalPages = 1;
} else {
    if ($pageParam !== '' && $page === 1) {
        // /blog/page/1 (and ?page=1) is a duplicate of /blog.
        header('Location: ' . url_for('blog'), true, 301);
        exit;
    }
    if ($page > $totalPages) {
        not_found($prefix);
    }
    $posts = blog_published_posts(0, BLOG_PER_PAGE, ($page - 1) * BLOG_PER_PAGE);
}

$blogName = setting('blog_title') !== '' ? setting('blog_title') : setting('nav_blog');
$seoTitle = setting('seo_blog_title') !== '' ? setting('seo_blog_title') : $blogName;
$description = setting('seo_blog_description') !== '' ? setting('seo_blog_description') : setting('site_description');
$boxOuterClass = 'pb-0 blog-box';

if ($isSearch) {
    // Search result pages are for the visitor, not for search engines.
    $robots = 'noindex, follow';
    $titleSuffix = false;
    $title = 'جستجو برای «' . $qRaw . '» | ' . setting('profile_name');
    $canonicalPath = null;
    $schema = [];
} else {
    $pageLabel = 'صفحهٔ ' . fa_digits((string) $page);
    $title = $page > 1 ? $seoTitle . ' - ' . $pageLabel : $seoTitle;
    $canonicalPath = $page > 1 ? 'blog/page/' . $page : 'blog';
    $items = [];
    $offset = ($page - 1) * BLOG_PER_PAGE;
    foreach ($posts as $i => $post) {
        $items[] = ['@type' => 'ListItem', 'position' => $offset + $i + 1, 'url' => url_for(blog_post_path($post)), 'name' => $post['title']];
    }
    $trail = [[$blogName, 'blog']];
    if ($page > 1) {
        $trail[] = [$pageLabel, $canonicalPath];
    }
    $pageName = $page > 1 ? $seoTitle . ' - ' . $pageLabel : $seoTitle;
    $schema = schema_page('CollectionPage', $canonicalPath, $pageName, $description, $trail,
        ['mainEntity' => ['@type' => 'ItemList', 'numberOfItems' => $allTotal, 'itemListElement' => $items]]);
}

// View variables (app/views/blog_archive.php).
$heading = $blogName;
// The intro shows on the first page of the list only (relative links in it assume /blog as the base).
$introHtml = (!$isSearch && $page === 1) ? rich(setting('blog_intro_html')) : '';
$categories = blog_categories_in_use();
$currentCategoryId = 0;
$basePath = 'blog';
$crumbs = [];
$showSearch = true;
$searchQuery = $qRaw;

$extraHead = '    <link rel="stylesheet" type="text/css" href="' . $prefix . 'assets/styles/blog.css?v=' . ASSET_VERSION . '" />' . "\n";
$extraScripts = '    <script src="' . $prefix . 'assets/js/blog.js?v=' . ASSET_VERSION . '"></script>' . "\n";

require __DIR__ . '/app/views/layout_top.php';
require __DIR__ . '/app/views/blog_archive.php';
require __DIR__ . '/app/views/layout_bottom.php';
