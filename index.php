<?php
require __DIR__ . '/app/bootstrap.php';

$prefix = '';
$active = 'about';
$title = setting('seo_index_title');
$description = setting('seo_index_description');
$schema = schema_page('ProfilePage', '', $title, $description, [], ['mainEntity' => ['@id' => site_url() . '/#person']]);

$services = rows('SELECT * FROM services ORDER BY sort, id');
// With the services page on, the home page shows the first few services and a button to the full list.
$servicesLimit = services_home_limit();
$servicesMore = services_enabled() && count($services) > $servicesLimit;
if ($servicesMore) {
    $services = array_slice($services, 0, $servicesLimit);
}
$skills = rows('SELECT text FROM skills ORDER BY sort, id');
$skillColumns = array_chunk($skills, max(1, (int) ceil(count($skills) / 2)));
$experiences = rows('SELECT * FROM experiences ORDER BY sort, id');

// Texts of the call-to-action box; editable in the admin ("صفحه درباره من").
$ctaTitle = trim(setting('home_cta_title')) !== '' ? setting('home_cta_title') : 'پروژه یا همکاری دارید؟';
$ctaCaption = trim(setting('home_cta_caption')) !== '' ? setting('home_cta_caption') : 'برای مشاوره، سفارش پروژه یا همکاری، پیام خود را از صفحه تماس ارسال کنید یا مستقیم با شماره تلفن من تماس بگیرید.';
$ctaButton = trim(setting('home_cta_button')) !== '' ? setting('home_cta_button') : 'تماس با من';

ob_start();
foreach ($experiences as $exp): ?>
    <div id="review-<?= (int) $exp['id'] ?>" class="popup mfp-hide mfp-with-anim">
        <div class="row">
            <div class="col-12 col-sm-2 full-rewiew-con-avatar">
                <figure class="box box-avatar">
                    <img src="<?= asset($exp['avatar']) ?>" alt="<?= e($exp['name']) ?>">
                </figure>
                <div class="review-icon-quote"></div>
            </div>
            <div class="col-12 col-sm-10 full-rewiew-con-text">
                <h2 class="title title--h2 mb-1"><?= e($exp['name']) ?></h2>
                <span class="review-date"><?= e($exp['role']) ?></span>
                <?= $exp['body_html'] ?>
            </div>
        </div>
    </div>
<?php endforeach;
$afterMain = ob_get_clean();

require __DIR__ . '/app/views/layout_top.php';
?>

                        <div class="pb-0 pb-sm-2">
                            <h1 class="title title--h1 title__separate"><?= s('about_title') ?></h1>
                            <?= setting('about_html') ?>
                        </div>

                        <section class="home-cta box box-inner" aria-labelledby="home-cta-title">
                            <div class="home-cta__text">
                                <h2 id="home-cta-title" class="title title--h2 home-cta__title"><?= e($ctaTitle) ?></h2>
                                <p class="home-cta__caption"><?= e($ctaCaption) ?></p>
                            </div>
                            <a class="btn home-cta__btn" href="contact"><i class="font-icon icon-phone" aria-hidden="true"></i> <?= e($ctaButton) ?></a>
                        </section>

<?php if ($services): ?>
                        <h2 class="title title--h2 mt-3"><?= s('services_title') ?></h2>
                        <div class="row">
<?php foreach ($services as $service): ?>
                            <div class="col-12 col-lg-6">
                                <div class="case-item box box-inner">
                                    <img class="case-item__icon" src="<?= asset($service['icon']) ?>" alt="<?= e($service['icon_alt']) ?>" />
                                    <div>
                                        <h3 class="title title--h3"><?= e($service['title']) ?></h3>
                                        <p class="case-item__caption"><?= e($service['description']) ?></p>
                                    </div>
                                </div>
                            </div>
<?php endforeach; ?>
                        </div>
<?php if ($servicesMore): ?>
                        <div class="text-center mt-2">
                            <a class="btn" href="services"><i class="feathericon-arrow-left" aria-hidden="true"></i> <?= e(services_more_text()) ?></a>
                        </div>
<?php endif; ?>
<?php endif; ?>

<?php if ($skills): ?>
                        <h2 class="title title--h2 mt-3"><?= s('skills_title') ?></h2>
                        <div class="box box-inner">
                            <div class="row">
<?php foreach ($skillColumns as $column): ?>
                                <div class="col-12 col-md-6">
                                    <ul class="list-unstyled">
<?php foreach ($column as $skill): ?>
                                        <li>✔ <?= e($skill['text']) ?></li>
<?php endforeach; ?>
                                    </ul>
                                </div>
<?php endforeach; ?>
                            </div>
                        </div>
<?php endif; ?>

<?php if ($experiences): ?>
                        <div class="testimonials">
                            <h2 class="title title--h2 mt-3"><?= s('experience_title') ?></h2>

                            <div class="swiper-container js-carousel-review">
                                <div class="swiper-wrapper">
<?php foreach ($experiences as $exp): ?>
                                    <div class="swiper-slide review-item box box-inner js-open-review"
                                        data-mfp-src="#review-<?= (int) $exp['id'] ?>" data-effect="mfp-zoom-out">
                                        <figure class="box box-avatar">
                                            <img src="<?= asset($exp['avatar']) ?>" alt="<?= e($exp['name']) ?>">
                                        </figure>
                                        <h4 class="title title--h3"><?= e($exp['name']) ?></h4>
                                        <p class="review-item__caption"><?= e($exp['caption']) ?></p>
                                    </div>
<?php endforeach; ?>
                                </div>

                                <div class="swiper-pagination"></div>
                            </div>
                        </div>
<?php endif; ?>
<?php require __DIR__ . '/app/views/layout_bottom.php';
