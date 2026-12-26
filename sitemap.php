<?php
// XML sitemap, served at /sitemap.xml (see .htaccess). Lists every public page, project and article.
require __DIR__ . '/app/bootstrap.php';

header('Content-Type: application/xml; charset=utf-8');
header('X-Robots-Tag: noindex');

/** One <url> block; $image is a site-relative path or ''. */
function sitemap_entry(string $path, ?string $lastmod = null, string $image = '', string $imageTitle = ''): string
{
    $xml = "  <url>\n    <loc>" . xml_text(url_for($path)) . "</loc>\n";
    if ($lastmod) {
        $xml .= '    <lastmod>' . $lastmod . "</lastmod>\n";
    }
    if ($image !== '') {
        $xml .= '    <image:image><image:loc>' . xml_text(absolute_url($image)) . '</image:loc>';
        if ($imageTitle !== '') {
            $xml .= '<image:title>' . xml_text($imageTitle) . '</image:title>';
        }
        $xml .= "</image:image>\n";
    }
    return $xml . "  </url>\n";
}

$newest = static function (string $table): ?string {
    $date = row("SELECT MAX(updated_at) AS d FROM {$table} WHERE is_published = 1")['d'] ?? null;
    return $date ? date('c', strtotime($date)) : null;
};
$postsDate = $newest('posts');
$projectsDate = $newest('projects');

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";

echo sitemap_entry('', max($postsDate, $projectsDate) ?: null, 'assets/images/social.png');
echo sitemap_entry('resume');
echo sitemap_entry('portfolio', $projectsDate);
echo sitemap_entry('blog', $postsDate);
// One address per blog category that has at least one published article (the category pages of blog-category.php).
try {
    foreach (blog_categories_in_use() as $c) {
        echo sitemap_entry('Blogs/category/' . rawurlencode($c['slug']), $c['lastmod'] ? date('c', strtotime($c['lastmod'])) : null);
    }
} catch (Throwable $e) {
    // post_categories is missing (a migration has not run): the articles are still listed below.
}
// Only when the page is on and has at least one service; an enabled but empty page is noindex (see services.php).
if (services_enabled() && services_with_items()) {
    echo sitemap_entry('services');
}
echo sitemap_entry('contact');

foreach (rows('SELECT slug, title, cover, header_image, updated_at FROM projects WHERE is_published = 1 ORDER BY sort, id') as $p) {
    echo sitemap_entry('Projects/' . rawurlencode($p['slug']), date('c', strtotime($p['updated_at'])), $p['header_image'] !== '' ? $p['header_image'] : $p['cover'], $p['title']);
}
foreach (rows('SELECT slug, title, cover, header_image, updated_at FROM posts WHERE is_published = 1 ORDER BY sort, id DESC') as $p) {
    echo sitemap_entry('Blogs/' . rawurlencode($p['slug']), date('c', strtotime($p['updated_at'])), $p['header_image'] !== '' ? $p['header_image'] : $p['cover'], $p['title']);
}

// Free source code: landing page, one page per category that has something in it, and every published tool.
if (tools_exist()) {
    echo sitemap_entry('Free-Tools', $newest('tools'));
    foreach (tool_categories_in_use() as $c) {
        echo sitemap_entry('Free-Tools/category/' . rawurlencode($c['slug']), $newest('tools'));
    }
    foreach (published_tools() as $t) {
        $img = $t['header_image'] !== '' ? $t['header_image'] : $t['cover'];
        echo sitemap_entry(tool_url_path($t), date('c', strtotime($t['updated_at'])), $img, tool_heading($t));
    }
}

echo "</urlset>\n";
