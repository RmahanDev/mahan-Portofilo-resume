/* Free downloads: hidden captcha, download dialog and copy buttons. */
(function () {
    'use strict';

    var tokenValue = '';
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

    /* Solves the puzzle in the background: find n so that sha256(challenge:n) starts with z zeros. */
    function runCaptcha(base) {
        if (tokenValue && Date.now() < tokenUntil) {
            return Promise.resolve(tokenValue);
        }
        var started = Date.now();
        return getJson(endpoint(base, 'a=challenge')).then(function (ch) {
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
                    return getJson(endpoint(base, 'a=solve&c=' + encodeURIComponent(ch.c) + '&n=' + found));
                });
            });
        }).then(function (res) {
            tokenValue = res.t;
            tokenUntil = Date.now() + 8 * 60 * 1000;
            return tokenValue;
        });
    }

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
})();
