/* Free downloads: hidden captcha, download dialog and copy buttons. */
(function () {
    'use strict';

    var tokenValue = '';
    var tokenScope = '';
    var tokenUntil = 0;

    function sha256Hex(text) {
        var data = new TextEncoder().encode(text);
        return crypto.subtle.digest('SHA-256', data).then(function (buf) {
            var bytes = new Uint8Array(buf), out = '';
            for (var i = 0; i < bytes.length; i++) {
                out += (bytes[i] < 16 ? '0' : '') + bytes[i].toString(16);
            }
            return out;
        });
    }

    function sleep(ms) {
        return new Promise(function (resolve) { setTimeout(resolve, ms); });
    }

    function endpoint(base, query) {
        return base + '?' + query;
    }

    function getJson(url) {
        return fetch(url, { credentials: 'same-origin', cache: 'no-store' }).then(function (r) {
            if (!r.ok) { throw new Error('http ' + r.status); }
            return r.json();
        });
    }

    /* Solves the puzzle in the background: find n so that sha256(challenge:n) starts with z zeros.
       scope is 'download' (default) or 'contact': a token for one scope is refused by the other. */
    function runCaptcha(base, scope) {
        scope = scope || '';
        if (tokenValue && tokenScope === scope && Date.now() < tokenUntil) {
            return Promise.resolve(tokenValue);
        }
        var started = Date.now();
        var scopeQuery = scope ? '&s=' + encodeURIComponent(scope) : '';
        return getJson(endpoint(base, 'a=challenge' + scopeQuery)).then(function (ch) {
            var prefix = new Array(ch.z + 1).join('0');
            var n = 0;
            function step() {
                var batch = [];
                for (var i = 0; i < 64; i++) {
                    batch.push(sha256Hex(ch.c + ':' + (n + i)));
                }
                var base = n;
                n += 64;
                return Promise.all(batch).then(function (hashes) {
                    for (var j = 0; j < hashes.length; j++) {
                        if (hashes[j].indexOf(prefix) === 0) { return base + j; }
                    }
                    return step();
                });
            }
            return step().then(function (found) {
                // Never answer faster than the server accepts.
                var wait = Math.max(0, (ch.wait + 0.4) * 1000 - (Date.now() - started));
                return sleep(wait).then(function () {
                    return getJson(endpoint(base, 'a=solve' + scopeQuery + '&c=' + encodeURIComponent(ch.c) + '&n=' + found));
                });
            });
        }).then(function (res) {
            tokenValue = res.t;
            tokenScope = scope;
            tokenUntil = Date.now() + 8 * 60 * 1000;
            return tokenValue;
        });
    }

    function resetCaptcha() {
        tokenValue = '';
        tokenScope = '';
        tokenUntil = 0;
    }

    // The contact form uses the same puzzle before posting a message.
    window.runCaptcha = runCaptcha;
    window.captchaReset = resetCaptcha;

    function setStatus(el, text, state) {
        if (!el) { return; }
        el.textContent = text;
        el.hidden = !text;
        el.setAttribute('data-state', state || '');
    }

    document.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-download]');
        if (!btn) { return; }
        if (!window.crypto || !crypto.subtle || !window.fetch || !window.Promise) {
            return; // old browser: the button works as a normal link
        }
        e.preventDefault();
        if (btn.getAttribute('aria-busy') === 'true') { return; }

        var status = document.querySelector('[data-captcha-status="' + btn.getAttribute('data-status') + '"]');
        btn.setAttribute('aria-busy', 'true');
        btn.classList.add('is-loading');
        setStatus(status, 'در حال بررسی کپچا…', 'loading');

        runCaptcha(btn.getAttribute('data-captcha') || 'captcha').then(function (token) {
            setStatus(status, '', '');
            if (btn.getAttribute('data-download') === 'file') {
                var url = btn.getAttribute('href');
                window.location.href = url + (url.indexOf('?') === -1 ? '?' : '&') + 't=' + encodeURIComponent(token);
                setStatus(status, 'کپچا تأیید شد؛ دانلود شروع می‌شود.', 'ok');
            } else {
                var dialog = document.getElementById(btn.getAttribute('data-dialog'));
                if (dialog && dialog.showModal) {
                    dialog.showModal();
                } else {
                    window.open(btn.getAttribute('href'), '_blank', 'noopener');
                }
            }
        }).catch(function () {
            tokenValue = '';
            setStatus(status, 'بررسی کپچا ناموفق بود. صفحه را دوباره باز کنید و دوباره تلاش کنید.', 'error');
        }).then(function () {
            btn.removeAttribute('aria-busy');
            btn.classList.remove('is-loading');
        });
    });

    // Dialog: close on the close button, the backdrop and Escape (native).
    document.addEventListener('click', function (e) {
        var close = e.target.closest('[data-dialog-close]');
        if (close) {
            var d = close.closest('dialog');
            if (d) { d.close(); }
            return;
        }
        if (e.target.tagName === 'DIALOG' && e.target.classList.contains('dl-dialog')) {
            e.target.close();
        }
    });

    // Copy buttons.
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-copy]');
        if (!btn) { return; }
        var source = document.getElementById(btn.getAttribute('data-copy'));
        if (!source) { return; }
        var text = source.textContent.trim();
        var label = btn.querySelector('span');
        var done = function () {
            if (!label) { return; }
            var old = label.getAttribute('data-label') || label.textContent;
            label.setAttribute('data-label', old);
            label.textContent = 'کپی شد';
            setTimeout(function () { label.textContent = old; }, 1800);
        };
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(done);
        } else {
            var ta = document.createElement('textarea');
            ta.value = text;
            ta.style.position = 'fixed';
            ta.style.opacity = '0';
            document.body.appendChild(ta);
            ta.select();
            try { document.execCommand('copy'); done(); } catch (err) { /* nothing to do */ }
            document.body.removeChild(ta);
        }
    });

    /* FAQ: accordion, deep links (#faq-N open their question) and a short reveal as each question scrolls into view. */
    function initFaq() {
        var root = document.querySelector('.faq');
        if (!root) { return; }
        var items = Array.prototype.slice.call(root.querySelectorAll('.faq-item'));
        var calm = !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);

        function setOpen(item, open) {
            item.classList.toggle('is-open', open);
            var btn = item.querySelector('.faq-item__btn');
            if (btn) { btn.setAttribute('aria-expanded', open ? 'true' : 'false'); }
        }

        items.forEach(function (item) {
            var btn = item.querySelector('.faq-item__btn');
            if (btn) {
                btn.addEventListener('click', function () {
                    setOpen(item, !item.classList.contains('is-open'));
                });
            }
        });

        // A link such as #faq-3 (jump list, permalink under an answer) opens that question and brings it into view.
        function openFromHash() {
            var id = '';
            try { id = decodeURIComponent(window.location.hash.slice(1)); } catch (err) { return; }
            if (!/^faq-\d+$/.test(id)) { return; }
            var item = document.getElementById(id);
            if (!item || !item.classList.contains('faq-item')) { return; }
            setOpen(item, true);
            if (item.scrollIntoView) {
                item.scrollIntoView({ behavior: calm ? 'auto' : 'smooth', block: 'start' });
            }
        }
        window.addEventListener('hashchange', openFromHash);
        openFromHash();

        if (calm || !('IntersectionObserver' in window)) { return; }

        root.classList.add('faq--ready');
        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (!entry.isIntersecting) { return; }
                var el = entry.target;
                var delay = parseInt(el.style.getPropertyValue('--faq-delay'), 10) || 0;
                el.classList.add('is-in');
                // Once the reveal has finished, drop the stagger so hover feedback is not delayed.
                window.setTimeout(function () { el.classList.add('is-shown'); }, 700 + delay);
                observer.unobserve(el);
            });
        }, { rootMargin: '0px 0px -8% 0px', threshold: 0.1 });

        items.forEach(function (item, i) {
            item.style.setProperty('--faq-delay', Math.min(i, 5) * 80 + 'ms');
            observer.observe(item);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initFaq);
    } else {
        initFaq();
    }
})();
