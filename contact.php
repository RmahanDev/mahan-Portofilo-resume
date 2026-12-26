<?php
require __DIR__ . '/app/bootstrap.php';

$prefix = '';
$active = 'contact';
$title = setting('seo_contact_title');
$description = setting('seo_contact_description');
$schema = schema_page('ContactPage', 'contact', $title, $description, [[$title, 'contact']]);

$mapConfig = json_encode([
    'lat'   => (float) setting('map_lat', '35.828474'),
    'lng'   => (float) setting('map_lng', '50.969361'),
    'zoom'  => (float) setting('map_zoom', '13'),
    'popup' => setting('map_popup'),
], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);

$extraHead = <<<HTML
    <link href="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.css" rel="stylesheet" />
    <script src="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.js"></script>

    <style>
        #phoneContact::placeholder {
            direction: rtl;
            text-align: right;
        }
        #validator-contact.validation-success { color: var(--color-accent); }
        #validator-contact.validation-danger { color: var(--color-error); }
        .contact-form__hp { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); opacity: 0; pointer-events: none; }
    </style>
    <script>window.MAP_CONFIG = {$mapConfig};</script>
HTML;

$extraScripts = '    <script src="assets/js/tools.js?v=' . ASSET_VERSION . '"></script>' . "\n";
$extraScripts .= <<<'HTML'
    <script src="assets/js/mapbox.init.js"></script>
    <script>
        // Messages are stored in the database and read from the admin panel.
        $(function () {
            var $form = $('#contact-form');
            var $msg = $('#validator-contact');
            var $btn = $form.find('button[type="submit"]');
            var $ts = $form.find('input[name="ts"]');
            var sending = false;

            // common.js binds a demo AJAX handler and the validator plugin; replace them with our own checks.
            if ($.fn.validator) { $form.validator('destroy'); }
            $form.off('submit');

            function latinDigits(value) {
                var fa = '۰۱۲۳۴۵۶۷۸۹', ar = '٠١٢٣٤٥٦٧٨٩';
                return String(value).replace(/[۰-۹٠-٩]/g, function (d) {
                    var i = fa.indexOf(d);
                    return i === -1 ? ar.indexOf(d) : i;
                });
            }

            // Same rules as mobile_normalize() in app/contact.php.
            function normalizeMobile(raw) {
                var value = latinDigits(raw);
                if (/[^0-9\s()+.\-]/.test(value)) { return ''; }
                var number = value.replace(/[^0-9+]/g, '');
                var m = number.match(/^(?:\+98|0098|98)0?(9\d{9})$/) ||
                        number.match(/^0(9\d{9})$/) ||
                        number.match(/^(9\d{9})$/);
                // Same rule as in app/contact.php: nine identical digits after 09 are refused.
                return m && !/^09(\d)\1{8}$/.test('0' + m[1]) ? '0' + m[1] : '';
            }

            function showMessage(text, ok) {
                $msg.removeClass().addClass(ok ? 'validation-success' : 'validation-danger').text(text);
            }

            function finish() {
                sending = false;
                $btn.prop('disabled', false);
            }

            $form.on('submit', function (e) {
                e.preventDefault();
                if (sending) { return; }

                var name = $.trim($('#nameContact').val());
                var email = $.trim($('#emailContact').val());
                var phone = $.trim($('#phoneContact').val());
                var subject = $.trim($('#subjectContact').val());
                var message = $.trim($('#messageContact').val());
                var error = '';

                if (!name || !email || !phone || !subject || !message) {
                    error = 'لطفا همه فیلدهای ضروری را پر کنید.';
                } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                    error = 'ایمیل نادرست است.';
                } else if (!normalizeMobile(phone)) {
                    error = 'شماره موبایل معتبر نیست؛ نمونهٔ درست: ۰۹۱۲۱۲۳۴۵۶۷';
                } else if (message.length < 15 || message.split(/\s+/).length < 3) {
                    error = 'متن پیام خیلی کوتاه است؛ لطفا کمی بیشتر توضیح بدهید (حداقل ۱۵ کاراکتر و ۳ کلمه).';
                }
                if (error) {
                    showMessage(error, false);
                    return;
                }
                if (!window.runCaptcha) {
                    showMessage('بررسی امنیتی ناموفق بود؛ لطفا صفحه را دوباره بارگذاری کنید.', false);
                    return;
                }

                sending = true;
                $btn.prop('disabled', true);

                // Solve the hidden captcha first, then post the form with its token. The token is for this form
                // only ('contact') and works once.
                window.runCaptcha($form.data('captcha') || 'captcha', 'contact').then(function (token) {
                    return $.post('contact-send', $form.serialize() + '&captcha=' + encodeURIComponent(token));
                }).then(function (res) {
                    showMessage((res && res.message) || 'پیام شما با موفقیت ارسال شد.', true);
                    $form[0].reset();
                    $ts.val(Math.floor(Date.now() / 1000));
                    // The token was used up by this message; the next one needs a new puzzle.
                    if (window.captchaReset) { window.captchaReset(); }
                }, function (err) {
                    if (err && err.responseJSON) {
                        showMessage(err.responseJSON.message || 'ارسال پیام انجام نشد، لطفا دوباره تلاش کنید.', false);
                    } else {
                        showMessage('بررسی امنیتی ناموفق بود؛ لطفا صفحه را دوباره بارگذاری کنید.', false);
                    }
                    // A captcha token is single-use on the server. Ask for a new puzzle after anything except a
                    // validation error (422), which leaves the token unspent.
                    if (window.captchaReset && (!err || !err.status || err.status !== 422)) {
                        window.captchaReset();
                    }
                }).then(finish, finish);
            });
        });
    </script>
HTML;
$extraScripts = str_replace('mapbox.init.js', 'mapbox.init.js?v=' . ASSET_VERSION, $extraScripts);

require __DIR__ . '/app/views/layout_top.php';
?>

                        <div class="pb-0 pb-sm-2">
                            <h1 class="title title--h1 title__separate"><?= s('contact_title') ?></h1>
                        </div>

<?php if (trim(setting('contact_intro_html')) !== ''): ?>
                        <div class="caption-post pb-3 contact-intro">
                            <?= rich(setting('contact_intro_html')) ?>
                        </div>
<?php endif; ?>

                        <section class="contact-details box box-inner" aria-labelledby="contact-details-title">
                            <h2 id="contact-details-title" class="title title--h2">اطلاعات تماس</h2>
                            <address class="contact-details__address">
                                <ul class="details-info contact-details__list">
<?php require __DIR__ . '/app/views/contact_items.php'; ?>
                                </ul>
                            </address>
                        </section>

                        <div class="map" id="map"></div>
                        <p class="map-links"><a id="map-google" href="https://www.google.com/maps/search/?api=1&amp;query=<?= e(setting('map_lat', '35.828474')) ?>,<?= e(setting('map_lng', '50.969361')) ?>" target="_blank" rel="noopener"><i class="feathericon-map-pin"></i> مسیریابی با Google Maps</a></p>

                        <h2 class="title title--h2"><?= s('contact_form_title') ?></h2>

                        <form id="contact-form" class="contact-form" data-toggle="validator" data-captcha="<?= e($prefix) ?>captcha">
                            <div class="contact-form__hp" aria-hidden="true">
                                <input type="text" name="website" tabindex="-1" autocomplete="off">
                                <input type="hidden" name="ts" value="<?= time() ?>">
                            </div>
                            <div class="row">
                                <div class="form-group col-12 col-md-6">
                                    <input type="text" class="input form-control" id="nameContact" name="nameContact"
                                        placeholder="نام و نام خانوادگی" required="required" maxlength="200" autocomplete="on"
                                        oninvalid="setCustomValidity('لطفا نام و نام خانوادگی خود را وارد کنید.')"
                                        onkeyup="setCustomValidity('')">
                                    <div class="help-block with-errors"></div>
                                </div>

                                <div class="form-group col-12 col-md-6">
                                    <input type="email" class="input form-control" id="emailContact" name="emailContact"
                                        placeholder="ایمیل" required="required" maxlength="200" autocomplete="on"
                                        oninvalid="setCustomValidity('ایمیل نادرست است.')"
                                        onkeyup="setCustomValidity('')">
                                    <div class="help-block with-errors"></div>
                                </div>

                                <div class="form-group col-12 col-md-12">
                                    <input type="tel" class="input form-control" id="phoneContact" name="phoneContact"
                                        placeholder="شماره موبایل (۰۹۱۲۱۲۳۴۵۶۷)" required="required" maxlength="20"
                                        inputmode="tel" dir="ltr" autocomplete="on"
                                        oninvalid="setCustomValidity('لطفا شماره موبایل را وارد کنید.')"
                                        onkeyup="setCustomValidity('')">
                                    <div class="help-block with-errors"></div>
                                </div>

                                <div class="form-group col-12 col-md-12">
                                    <input type="text" class="input form-control" id="subjectContact"
                                        name="subjectContact" placeholder="موضوع پیام" required="required" maxlength="300"
                                        autocomplete="on" oninvalid="setCustomValidity('لطفا موضوع پیام را وارد کنید.')"
                                        onkeyup="setCustomValidity('')">
                                    <div class="help-block with-errors"></div>
                                </div>

                                <div class="form-group col-12 col-md-12">
                                    <textarea class="textarea form-control" id="messageContact" name="messageContact"
                                        placeholder="پیام... (کمی دربارهٔ درخواست خود توضیح بدهید)" rows="4" required="required"
                                        maxlength="5000"
                                        oninvalid="setCustomValidity('لطفا پیام خود را وارد کنید.')"
                                        onkeyup="setCustomValidity('')"></textarea>
                                    <div class="help-block with-errors"></div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-12 col-md-6 order-2 order-md-1 text-center text-md-start">
                                    <div id="validator-contact" class="hidden"></div>
                                </div>

                                <div class="col-12 col-md-6 order-1 order-md-2 text-end">
                                    <button type="submit" class="btn"><i class="font-icon icon-send"></i> ارسال
                                        پیام</button>
                                </div>
                            </div>
                        </form>
<?php require __DIR__ . '/app/views/layout_bottom.php';
