/*
 * Services page (/services): the category chips and the one-card-per-slide carousel.
 *
 * The cards are rendered by PHP in the normal page flow; this script only takes over the carousel
 * (Swiper 4, already loaded by plugins.min.js) and the filter chips. Without this script the cards stay
 * a horizontally scrollable row (see the :not(.swiper-container-initialized) rules in services.css).
 */
(function () {
    'use strict';

    var root = document.querySelector('.js-carousel-services');
    if (!root || typeof Swiper === 'undefined') {
        return;
    }

    var wrapper = root.querySelector('.swiper-wrapper');
    var paginationEl = root.querySelector('.swiper-pagination');
    var counterEl = root.querySelector('[data-services-counter]');
    var statusEl = document.querySelector('[data-services-status]');
    var chips = Array.prototype.slice.call(document.querySelectorAll('[data-services-filter]'));
    var reduceMotion = !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);

    // Every slide once, in their server order: the filter moves them in and out of the wrapper.
    var allSlides = [];
    Array.prototype.forEach.call(wrapper.children, function (child) {
        if (child.classList.contains('swiper-slide')) {
            allSlides.push(child);
        }
    });

    var swiper = null;
    var activeFilter = 'all';

    var toFa = function (value) {
        return String(value).replace(/\d/g, function (d) { return '۰۱۲۳۴۵۶۷۸۹'.charAt(+d); });
    };

    function updateCounter() {
        if (!swiper) {
            return;
        }
        if (swiper.isLocked) {
            root.classList.add('is-locked');
        } else {
            root.classList.remove('is-locked');
        }
        if (!counterEl) {
            return;
        }
        counterEl.textContent = swiper.isLocked ? '' : toFa(swiper.activeIndex + 1) + ' از ' + toFa(swiper.slides.length);
    }

    function createSwiper() {
        swiper = new Swiper(root, {
            slidesPerView: 1,
            spaceBetween: 24,
            speed: reduceMotion ? 0 : 420,
            grabCursor: true,
            watchOverflow: true,
            autoHeight: true,
            keyboard: { enabled: true, onlyInViewport: true },
            navigation: { nextEl: '.js-services-next', prevEl: '.js-services-prev' },
            pagination: { el: '.js-carousel-services .swiper-pagination', clickable: true },
            a11y: {
                enabled: true,
                prevSlideMessage: 'خدمت قبلی',
                nextSlideMessage: 'خدمت بعدی',
                firstSlideMessage: 'این اولین خدمت این فهرست است.',
                lastSlideMessage: 'این آخرین خدمت این فهرست است.',
                paginationBulletMessage: 'رفتن به خدمت {{index}}'
            },
            on: {
                init: updateCounter,
                slideChange: updateCounter,
                resize: updateCounter
            }
        });
        // The browser may have scrolled the hidden-overflow container to reach a #service-… link; Swiper moves the
        // wrapper with transform instead, so the container itself has to stay at 0.
        root.scrollLeft = 0;
        root.scrollTop = 0;

        if (document.fonts && document.fonts.ready && document.fonts.ready.then) {
            document.fonts.ready.then(function () {
                if (swiper) {
                    swiper.update();
                    updateCounter();
                }
            });
        }
    }

    function matches(slide, filter) {
        return filter === 'all' || slide.getAttribute('data-services-category') === filter;
    }

    // Shows only the slides of one category (or every slide for 'all') and starts again from the first one.
    // The bundled Swiper 4 cannot re-measure slides reliably after they change, so it is destroyed and created again.
    function applyFilter(filter) {
        if (swiper) {
            swiper.destroy(true, true);
            swiper = null;
        }
        while (wrapper.firstChild) {
            wrapper.removeChild(wrapper.firstChild);
        }
        allSlides.forEach(function (slide) {
            if (matches(slide, filter)) {
                wrapper.appendChild(slide);
            }
        });
        activeFilter = filter;
        createSwiper();
    }

    function setActiveChip(filter) {
        chips.forEach(function (chip) {
            var on = chip.getAttribute('data-services-filter') === filter;
            if (on) {
                chip.classList.add('is-active');
            } else {
                chip.classList.remove('is-active');
            }
            chip.setAttribute('aria-pressed', on ? 'true' : 'false');
        });
    }

    function announce(chip) {
        if (!statusEl || !swiper) {
            return;
        }
        var nameEl = chip.querySelector('.services-chip__name');
        var count = swiper.slides.length;
        statusEl.textContent = (chip.getAttribute('data-services-filter') || 'all') === 'all'
            ? 'همهٔ ' + toFa(count) + ' خدمت نمایش داده شد.'
            : 'دستهٔ «' + (nameEl ? nameEl.textContent.trim() : '') + '»: ' + toFa(count) + ' خدمت نمایش داده شد.';
    }

    chips.forEach(function (chip) {
        chip.addEventListener('click', function () {
            var filter = chip.getAttribute('data-services-filter') || 'all';
            if (filter === activeFilter) {
                return;
            }
            setActiveChip(filter);
            applyFilter(filter);
            announce(chip);
        });
    });

    // A link like /services#service-12 (used in search results and shared links) opens the carousel at that card.
    // Slides hidden by a filter are detached from the document, so the card is looked up in allSlides, not in the DOM.
    function slideOfId(id) {
        for (var i = 0; i < allSlides.length; i++) {
            if (allSlides[i].querySelector('#service-' + id)) {
                return allSlides[i];
            }
        }
        return null;
    }

    function showServiceFromHash() {
        var match = /^#service-(\d+)$/.exec(window.location.hash || '');
        if (!match || !swiper) {
            return;
        }
        var slide = slideOfId(match[1]);
        if (!slide) {
            return;
        }
        if (activeFilter !== 'all') {
            setActiveChip('all');
            applyFilter('all');
        }
        var index = allSlides.indexOf(slide);
        if (index >= 0 && swiper) {
            swiper.slideTo(index, 0, false);
            updateCounter();
        }
    }

    applyFilter('all');
    showServiceFromHash();
    window.addEventListener('hashchange', showServiceFromHash);
    // The browser scrolls to a hash link during page load, after this script has run: put the carousel back in place once more.
    window.addEventListener('load', function () {
        if (!swiper) {
            return;
        }
        if (root.scrollLeft || root.scrollTop) {
            root.scrollLeft = 0;
            root.scrollTop = 0;
        }
        showServiceFromHash();
    });
})();
