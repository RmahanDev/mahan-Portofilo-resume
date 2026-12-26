<?php
// JSON index for the live blog search (assets/js/blog.js), served at /blog-search (see .htaccess).
require __DIR__ . '/app/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Robots-Tag: noindex');
header('Cache-Control: public, max-age=120');

$json = json_encode(['posts' => blog_search_index()], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
echo $json !== false ? $json : '{"posts":[]}';
