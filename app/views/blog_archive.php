<?php
/**
 * Blog archive: breadcrumb, heading, category chips, search box, article cards, pagination.
 * Included after layout_top.php by blog.php (/blog, /blog/page/N) and blog-category.php (/Blogs/category/{slug}[/page/N]).
 *
 * @var string $prefix
 * @var string $heading          H1
 * @var string $introHtml        category intro ('' or safe HTML)
 * @var array  $posts            blog_published_posts() rows
 * @var array  $categories       blog_categories_in_use() rows
 * @var int    $currentCategoryId  0 on the main blog page
 * @var int    $allTotal         all published posts (count on the "همه" chip)
 * @var int    $page
 * @var int    $totalPages
 * @var string $basePath         'blog' or 'Blogs/category/{slug}' (pagination links, without $prefix)
 * @var array  $crumbs           visual breadcrumb [[name, path], ...], without the home crumb; empty = hidden
 * @var bool   $showSearch
 * @var string $searchQuery      the query typed in the box ('' when not searching)
 * @var int    $searchCount      matches shown when $isSearch
 * @var bool   $isSearch
 */
$pageUrl = static function (int $n) use ($prefix, $basePath): string {
    return $prefix . $basePath . ($n > 1 ? '/page/' . $n : '');
};
$blogHome = $prefix . 'blog';
?>
<?php if ($crumbs): ?>
                        <nav class="blog-crumbs" aria-label="مسیر صفحه">
                            <ol>
<?php foreach ($crumbs as $i => $crumb): ?>
<?php if ($i === count($crumbs) - 1): ?>
                                <li aria-current="page"><?= e($crumb[0]) ?></li>
<?php else: ?>
                                <li><a href="<?= e($prefix . $crumb[1]) ?>"><?= e($crumb[0]) ?></a></li>
<?php endif; ?>
<?php endforeach; ?>
                            </ol>
                        </nav>
<?php endif; ?>

                        <div class="blog-head">
                            <div class="pb-0 pb-sm-2">
                                <h1 class="title title--h1 title__separate"><?= e($heading) ?></h1>
                            </div>
<?php if ($showSearch): ?>
                            <form class="blog-search" role="search" method="get" action="<?= e($blogHome) ?>"
                                  data-blog-search data-blog-index="<?= e($prefix . 'blog-search') ?>" data-blog-base="<?= e(url_for('blog')) ?>" data-blog-state="<?= $isSearch ? 'search' : 'list' ?>">
                                <label class="sr-only" for="blog-q">جستجو در مقاله‌ها</label>
                                <span class="blog-search__icon" aria-hidden="true"><i class="feathericon-search"></i></span>
                                <input type="search" class="blog-search__input" id="blog-q" name="q" value="<?= e($searchQuery) ?>"
                                       placeholder="جستجو در مقاله‌ها…" autocomplete="off" spellcheck="false" enterkeyhint="search" maxlength="80" data-blog-search-input />
                                <button type="button" class="blog-search__clear" data-blog-search-clear aria-label="پاک کردن جستجو" hidden><i class="feathericon-x" aria-hidden="true"></i></button>
                                <button type="submit" class="blog-search__submit">جستجو</button>
                            </form>
<?php endif; ?>
                        </div>

<?php if ($categories): ?>
                        <ul class="blog-chips" aria-label="دسته‌بندی مقاله‌ها">
                            <li><a href="<?= e($blogHome) ?>"<?= $currentCategoryId === 0 ? ' class="is-active" aria-current="page"' : '' ?>>همه <span class="blog-chips__count"><?= fa_digits((string) $allTotal) ?></span></a></li>
<?php foreach ($categories as $c): ?>
                            <li><a href="<?= e($prefix . blog_category_path((string) $c['slug'])) ?>"<?= $currentCategoryId === (int) $c['id'] ? ' class="is-active" aria-current="page"' : '' ?>><?= e($c['name']) ?> <span class="blog-chips__count"><?= fa_digits((string) $c['total']) ?></span></a></li>
<?php endforeach; ?>
                        </ul>
<?php endif; ?>

<?php if ($introHtml !== ''): ?>
                        <div class="caption-post blog-intro"><?= $introHtml ?></div>
<?php endif; ?>

                        <p class="blog-status" role="status" aria-live="polite" data-blog-status<?= $isSearch ? '' : ' hidden' ?>>
                            <span data-blog-status-text><?= $isSearch ? e(blog_search_status($searchCount, $searchQuery)) : '' ?></span>
                            <a class="blog-status__reset" href="<?= e($blogHome) ?>" data-blog-reset<?= $isSearch ? '' : ' hidden' ?>>نمایش همهٔ مقاله‌ها</a>
                        </p>

                        <div data-blog-results>
                            <div class="news-grid" data-blog-grid>
<?php if (!$posts && !$isSearch): ?>
                                <p class="blog-empty__title" style="font-size: 45px;"><?= s('blog_empty_text') ?></p>
<?php endif; ?>
<?php foreach ($posts as $i => $post): $url = $prefix . blog_post_path($post); ?>
                                <article class="news-item box">
                                    <div class="news-item__image-wrap">
                                        <a class="news-item__link" href="<?= e($url) ?>"></a>
                                        <img class="cover lazyload" src="<?= asset($post['cover'], $prefix) ?>" alt="<?= e($post['title']) ?>"<?= $i >= 3 ? ' loading="lazy" decoding="async"' : '' ?> />
                                    </div>
                                    <div class="news-item__caption">
                                        <div class="news-item__date">
                                            <span><?php if ((string) $post['category_slug'] !== ''): ?><a href="<?= e($prefix . blog_category_path((string) $post['category_slug'])) ?>"><?= e($post['category_name']) ?></a><?php else: ?><?= e($post['category_name']) ?><?php endif; ?></span><?= e($post['date_text']) ?><em class="views-badge"><i class="feathericon-eye"></i><?= views_text($post['views'] ?? 0) ?></em>
                                        </div>
                                        <h2 class="title title--h2"><a href="<?= e($url) ?>"><?= e($post['title']) ?></a></h2>
                                        <p><?= e($post['excerpt']) ?></p>
                                    </div>
                                </article>
<?php endforeach; ?>
                            </div>

                            <div class="blog-empty" data-blog-empty<?= ($isSearch && !$posts) ? '' : ' hidden' ?>>
                                <p class="blog-empty__title">نتیجه‌ای پیدا نشد</p>
                                <p class="blog-empty__hint">برای «<span data-blog-empty-q><?= $isSearch ? e($searchQuery) : '' ?></span>» مقاله‌ای پیدا نشد. عبارت دیگری را امتحان کنید یا همهٔ مقاله‌ها را ببینید.</p>
                                <button type="button" class="btn btn--small" data-blog-search-clear>نمایش همهٔ مقاله‌ها</button>
                            </div>
                        </div>

<?php if (!$isSearch && $totalPages > 1): ?>
                        <nav class="blog-pagination" aria-label="صفحه‌بندی مقاله‌ها" data-blog-pagination>
<?php if ($page > 1): ?>
                            <a class="blog-pagination__btn" href="<?= e($pageUrl($page - 1)) ?>" rel="prev" aria-label="صفحهٔ قبلی"><i class="feathericon-chevron-right" aria-hidden="true"></i></a>
<?php else: ?>
                            <span class="blog-pagination__btn is-disabled" aria-disabled="true"><i class="feathericon-chevron-right" aria-hidden="true"></i></span>
<?php endif; ?>
<?php foreach (blog_page_numbers($page, $totalPages) as $n): ?>
<?php if ($n === 0): ?>
                            <span class="blog-pagination__gap" aria-hidden="true">…</span>
<?php elseif ($n === $page): ?>
                            <span class="blog-pagination__num is-current" aria-current="page"><?= fa_digits((string) $n) ?></span>
<?php else: ?>
                            <a class="blog-pagination__num" href="<?= e($pageUrl($n)) ?>" aria-label="صفحهٔ <?= fa_digits((string) $n) ?>"><?= fa_digits((string) $n) ?></a>
<?php endif; ?>
<?php endforeach; ?>
<?php if ($page < $totalPages): ?>
                            <a class="blog-pagination__btn" href="<?= e($pageUrl($page + 1)) ?>" rel="next" aria-label="صفحهٔ بعدی"><i class="feathericon-chevron-left" aria-hidden="true"></i></a>
<?php else: ?>
                            <span class="blog-pagination__btn is-disabled" aria-disabled="true"><i class="feathericon-chevron-left" aria-hidden="true"></i></span>
<?php endif; ?>
                            <span class="blog-pagination__info">صفحهٔ <?= fa_digits((string) $page) ?> از <?= fa_digits((string) $totalPages) ?></span>
                        </nav>
<?php endif; ?>
