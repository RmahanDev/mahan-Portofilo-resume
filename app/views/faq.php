<?php
/**
 * Questions and answers of a free-tools page, shown as an accordion (behaviour: assets/js/tools.js, look: assets/styles/tools.css).
 * Every question has an anchor (#faq-1, #faq-2 ...) that the answers and the links on the page point to; visiting it opens
 * that question. The first answer starts open.
 *
 * @var array  $faq       [[question, answer], ...]
 * @var string $faqTitle  heading of the section
 */
if (empty($faq)) {
    return;
}
?>
<section class="faq" id="faq" aria-labelledby="faq-title">
    <header class="faq__head">
        <h2 class="title title--h2 faq__title" id="faq-title"><?= e($faqTitle) ?></h2>
        <span class="faq__count"><?= fa_digits((string) count($faq)) ?> پرسش</span>
    </header>

    <div class="faq__list">
<?php foreach ($faq as $i => [$question, $answer]):
    $n = $i + 1;
    $open = $i === 0;
?>
        <div class="faq-item<?= $open ? ' is-open' : '' ?>" id="faq-<?= $n ?>">
            <h3 class="faq-item__q">
                <button type="button" class="faq-item__btn" id="faq-<?= $n ?>-btn" aria-expanded="<?= $open ? 'true' : 'false' ?>" aria-controls="faq-<?= $n ?>-panel">
                    <span class="faq-item__num" aria-hidden="true"><?= fa_digits(sprintf('%02d', $n)) ?></span>
                    <span class="faq-item__text"><?= e($question) ?></span>
                    <span class="faq-item__icon" aria-hidden="true"></span>
                </button>
            </h3>
            <div class="faq-item__panel" id="faq-<?= $n ?>-panel" role="region" aria-labelledby="faq-<?= $n ?>-btn">
                <div class="faq-item__inner">
                    <div class="faq-item__answer">
                        <p><?= e($answer) ?></p>
                        <a class="faq-item__link" href="#faq-<?= $n ?>"><i class="feathericon-link" aria-hidden="true"></i>پیوند مستقیم به همین سؤال</a>
                    </div>
                </div>
            </div>
        </div>
<?php endforeach; ?>
    </div>
</section>
