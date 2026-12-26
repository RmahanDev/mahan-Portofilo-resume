/* Blog live search: filters the article cards while the visitor types, without leaving the page.
   The index of posts comes once from /blog-search (blog-search.php). The matching rules (normalisation,
   every word must match, title/category/excerpt weight) are the same as blog_search_posts() in app/blog.php,
   so the server-rendered /blog?q=... page shows the same results when JavaScript is off. */
(function () {
    'use strict';

    var form = document.querySelector('[data-blog-search]');
    if (!form || typeof window.fetch !== 'function') {
        return;
    }
    var input = form.querySelector('[data-blog-search-input]');
    var grid = document.querySelector('[data-blog-grid]');
    var empty = document.querySelector('[data-blog-empty]');
    var status = document.querySelector('[data-blog-status]');
    var statusText = status ? status.querySelector('[data-blog-status-text]') : null;
    var resetLink = status ? status.querySelector('[data-blog-reset]') : null;
    var pagination = document.querySelector('[data-blog-pagination]');
    if (!input || !grid) {
        return;
    }

    var indexUrl = form.getAttribute('data-blog-index') || 'blog-search';
    var baseUrl = form.getAttribute('data-blog-base') || '';
    // True when the page came from the server with ?q=...: the full list is not in the page.
    var serverSearch = form.getAttribute('data-blog-state') === 'search';
    // The list as it arrived, without the reveal classes enhance.js put on the cards: those cards were
    // already shown (or are watched by an IntersectionObserver that no longer knows a copy of them).
    var defaultHtml = null;
    if (!serverSearch) {
        var copy = grid.cloneNode(true);
        var marked = copy.querySelectorAll('.reveal, .is-in');
        for (var m = 0; m < marked.length; m++) {
            marked[m].classList.remove('reveal');
            marked[m].classList.remove('is-in');
            marked[m].style.removeProperty('--rd');
        }
        defaultHtml = copy.innerHTML;
    }
    var maxResults = 10;

    /* ---------- Persian text normalisation (mirror of blog_search_normalize in app/blog.php) ---------- */

    var CHAR_MAP = {
        'ي': 'ی', 'ى': 'ی', 'ئ': 'ی', 'ك': 'ک', 'ة': 'ه', 'ۀ': 'ه', 'ە': 'ه',
        'أ': 'ا', 'إ': 'ا', 'آ': 'ا', 'ٱ': 'ا', 'ؤ': 'و',
        '۰': '0', '۱': '1', '۲': '2', '۳': '3', '۴': '4', '۵': '5', '۶': '6', '۷': '7', '۸': '8', '۹': '9',
        '٠': '0', '١': '1', '٢': '2', '٣': '3', '٤': '4', '٥': '5', '٦': '6', '٧': '7', '٨': '8', '٩': '9',
        '\u200c': '', '\u200d': '', '\u200e': '', '\u200f': '', '\u0640': '', '\ufeff': ''
    };
    var HARAKAT = /[\u064B-\u065F\u0670\u06D6-\u06ED]/;
    var WORD = null;
    try {
        WORD = new RegExp('[\\p{L}\\p{N}]', 'u');
    } catch (e) {
        WORD = /[A-Za-z0-9\u0621-\u063A\u0641-\u064A\u066E-\u06D3]/;
    }

    function mapChar(c) {
        var m = CHAR_MAP.hasOwnProperty(c) ? CHAR_MAP[c] : c;
        return HARAKAT.test(m) ? '' : m;
    }

    /* Normalised string plus, for every normalised character, its offset in the original text (for <mark>). */
    function normalizeMap(text) {
        var src = String(text == null ? '' : text);
        var out = '';
        var map = [];
        var i, c, m;
        for (i = 0; i < src.length; i++) {
            c = src.charAt(i).toLowerCase();
            if (c.length > 1) { c = c.charAt(0); }
            m = mapChar(c);
            if (m === '') { continue; }
            if (WORD.test(m)) {
                out += m;
                map.push(i);
            } else if (out.length && out.charAt(out.length - 1) !== ' ') {
                out += ' ';
                map.push(i);
            }
        }
        while (out.length && out.charAt(out.length - 1) === ' ') {
            out = out.slice(0, -1);
            map.pop();
        }
        return { text: out, map: map };
    }

    function normalize(text) {
        return normalizeMap(text).text;
    }

    function tokensOf(query) {
        var norm = normalize(query);
        if (!norm) { return []; }
        var parts = norm.split(' '), out = [];
        for (var i = 0; i < parts.length; i++) {
            if (parts[i] && out.indexOf(parts[i]) === -1) { out.push(parts[i]); }
        }
        return out;
    }

    function ready(query) {
        return normalize(query).replace(/ /g, '').length >= 2;
    }

    function scoreOf(tokens, post) {
        if (!tokens.length) { return 0; }
        var t = normalize(post.title);
        var c = normalize(post.category);
        var e = normalize(post.excerpt || '');
        var joined = (t + ' ' + c + ' ' + e).replace(/ /g, '');
        var score = 0;
        for (var i = 0; i < tokens.length; i++) {
            var tok = tokens[i];
            if (t.indexOf(tok) !== -1) { score += 6; }
            else if (c.indexOf(tok) !== -1) { score += 4; }
            else if (e.indexOf(tok) !== -1) { score += 2; }
            else if (joined.indexOf(tok) !== -1) { score += 1; }
            else { return 0; }
        }
        return score + 1;
    }

    function search(query) {
        var tokens = tokensOf(query), hits = [];
        for (var i = 0; i < index.length; i++) {
            var s = scoreOf(tokens, index[i]);
            if (s > 0) { hits.push({ post: index[i], score: s, order: i }); }
        }
        hits.sort(function (a, b) { return (b.score - a.score) || (a.order - b.order); });
        return hits;
    }

    function faDigits(value) {
        return String(value).replace(/[0-9]/g, function (d) { return '۰۱۲۳۴۵۶۷۸۹'.charAt(Number(d)); });
    }

    function statusFor(count, query) {
        if (count > 0) { return faDigits(count) + ' مقاله برای «' + query + '» پیدا شد'; }
        return 'مقاله‌ای برای «' + query + '» پیدا نشد';
    }

    /* ---------- DOM ---------- */

    var index = null;
    var loading = false;
    var failed = false;
    var waiters = [];

    function el(tag, className, text) {
        var node = document.createElement(tag);
        if (className) { node.className = className; }
        if (text != null) { node.textContent = text; }
        return node;
    }

    /* Text node with the query terms wrapped in <mark class="blog-mark">. */
    function highlight(text, tokens) {
        var value = String(text == null ? '' : text);
        var frag = document.createDocumentFragment();
        var nm = normalizeMap(value);
        var ranges = [], i, j, at, from, end;
        for (i = 0; i < tokens.length; i++) {
            from = 0;
            while ((at = nm.text.indexOf(tokens[i], from)) !== -1) {
                end = at + tokens[i].length - 1;
                ranges.push([nm.map[at], nm.map[end] + 1]);
                from = at + tokens[i].length;
            }
        }
        if (!ranges.length) {
            frag.appendChild(document.createTextNode(value));
            return frag;
        }
        ranges.sort(function (a, b) { return a[0] - b[0]; });
        var merged = [ranges[0]];
        for (j = 1; j < ranges.length; j++) {
            var last = merged[merged.length - 1];
            if (ranges[j][0] <= last[1]) {
                last[1] = Math.max(last[1], ranges[j][1]);
            } else {
                merged.push(ranges[j]);
            }
        }
        var cursor = 0;
        for (i = 0; i < merged.length; i++) {
            if (merged[i][0] > cursor) {
                frag.appendChild(document.createTextNode(value.slice(cursor, merged[i][0])));
            }
            frag.appendChild(el('mark', 'blog-mark', value.slice(merged[i][0], merged[i][1])));
            cursor = merged[i][1];
        }
        if (cursor < value.length) {
            frag.appendChild(document.createTextNode(value.slice(cursor)));
        }
        return frag;
    }

    /* Same markup as the cards in app/views/blog_archive.php, so a result looks like the normal list. */
    function buildCard(post, tokens, number) {
        var article = el('article', 'news-item box');
        var media = el('div', 'news-item__image-wrap');
        var link = el('a', 'news-item__link');
        link.href = post.url;
        media.appendChild(link);
        if (post.cover) {
            var img = el('img', 'cover lazyload');
            img.src = post.cover;
            img.alt = post.title;
            if (number >= 3) {
                img.setAttribute('loading', 'lazy');
                img.setAttribute('decoding', 'async');
            }
            media.appendChild(img);
        }
        article.appendChild(media);

        var caption = el('div', 'news-item__caption');
        var date = el('div', 'news-item__date');
        var cat = el('span');
        if (post.categoryUrl) {
            var catLink = el('a', null, post.category);
            catLink.href = post.categoryUrl;
            cat.appendChild(catLink);
        } else {
            cat.textContent = post.category;
        }
        date.appendChild(cat);
        date.appendChild(document.createTextNode(post.date || ''));
        var views = el('em', 'views-badge');
        views.appendChild(el('i', 'feathericon-eye'));
        views.appendChild(document.createTextNode(post.views || ''));
        date.appendChild(views);
        caption.appendChild(date);

        var h2 = el('h2', 'title title--h2');
        var titleLink = el('a');
        titleLink.href = post.url;
        titleLink.appendChild(highlight(post.title, tokens));
        h2.appendChild(titleLink);
        caption.appendChild(h2);

        var excerpt = el('p');
        excerpt.appendChild(highlight(post.excerpt || '', tokens));
        caption.appendChild(excerpt);

        article.appendChild(caption);
        return article;
    }

    function setStatus(message) {
        if (!status) { return; }
        if (statusText) { statusText.textContent = message || ''; }
        status.hidden = !message;
        if (resetLink) { resetLink.hidden = !message; }
    }

    function toggleClear(show) {
        var buttons = form.querySelectorAll('[data-blog-search-clear]');
        for (var i = 0; i < buttons.length; i++) {
            if (buttons[i].parentNode === form) { buttons[i].hidden = !show; }
        }
    }

    function updateUrl(query) {
        if (!window.history || !window.history.replaceState || !window.URLSearchParams) { return; }
        var params = new URLSearchParams(window.location.search);
        if (query) { params.set('q', query); } else { params.delete('q'); }
        var qs = params.toString();
        var next = window.location.pathname + (qs ? '?' + qs : '');
        if (next !== window.location.pathname + window.location.search) {
            window.history.replaceState(null, '', next);
        }
    }

    function renderSearch(query) {
        var tokens = tokensOf(query);
        var hits = search(query);
        var count = Math.min(hits.length, maxResults), i;
        grid.innerHTML = '';
        for (i = 0; i < count; i++) {
            grid.appendChild(buildCard(hits[i].post, tokens, i));
        }
        grid.hidden = count === 0;
        if (empty) {
            empty.hidden = count !== 0;
            var slot = empty.querySelector('[data-blog-empty-q]');
            if (slot) { slot.textContent = query; }
        }
        if (pagination) { pagination.hidden = true; }
        setStatus(statusFor(hits.length, query));
    }

    function restoreDefault() {
        if (serverSearch) { return; }
        grid.innerHTML = defaultHtml;
        grid.hidden = false;
        if (empty) { empty.hidden = true; }
        if (pagination) { pagination.hidden = false; }
        setStatus('');
    }

    function loadIndex(done) {
        if (index !== null) { done(); return; }
        waiters.push(done);
        if (loading) { return; }
        loading = true;
        fetch(indexUrl, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
            .then(function (r) {
                if (!r.ok) { throw new Error('http ' + r.status); }
                return r.json();
            })
            .then(function (data) {
                index = data && data.posts && data.posts.length ? data.posts : [];
            })
            .catch(function () {
                failed = true;
            })
            .then(function () {
                loading = false;
                var list = waiters;
                waiters = [];
                for (var i = 0; i < list.length; i++) { list[i](); }
            });
    }

    function runSearch(query) {
        if (failed) {
            setStatus('جستجو در حال حاضر در دسترس نیست؛ دوباره تلاش کنید.');
            return;
        }
        if (index === null) {
            setStatus('در حال جستجو…');
            loadIndex(function () {
                if (index !== null) { renderSearch(currentQuery()); }
                else if (failed) { setStatus('جستجو در حال حاضر در دسترس نیست؛ دوباره تلاش کنید.'); }
            });
            return;
        }
        renderSearch(query);
    }

    function currentQuery() {
        return input.value.replace(/^\s+|\s+$/g, '');
    }

    function clearSearch() {
        input.value = '';
        toggleClear(false);
        if (serverSearch) {
            window.location.href = baseUrl || form.action;
            return;
        }
        restoreDefault();
        updateUrl('');
        input.focus();
    }

    function applyQuery() {
        var query = currentQuery();
        toggleClear(input.value !== '');
        if (query === '' && serverSearch) {
            clearSearch();
            return;
        }
        if (!ready(query)) {
            updateUrl('');
            if (serverSearch) {
                // The cards in the page belong to the server query, not to what is typed now: hide them.
                grid.hidden = true;
                if (empty) { empty.hidden = true; }
            } else {
                restoreDefault();
            }
            setStatus(query === '' ? '' : 'برای جستجو حداقل ۲ حرف بنویسید.');
            return;
        }
        updateUrl(query);
        runSearch(query);
    }

    /* ---------- events ---------- */

    input.addEventListener('input', applyQuery);
    input.addEventListener('search', applyQuery);
    input.addEventListener('keydown', function (ev) {
        if (ev.key === 'Escape' && input.value !== '') {
            ev.preventDefault();
            clearSearch();
        }
    });
    input.addEventListener('focus', function () {
        // Start fetching the index as soon as the visitor wants to search, so the first results are instant.
        if (index === null && !failed) { loadIndex(function () { if (index !== null && ready(currentQuery())) { renderSearch(currentQuery()); } }); }
    });

    form.addEventListener('submit', function (ev) {
        var query = currentQuery();
        if (failed) { return; } // let the browser send the form to /blog?q=... (server-side search)
        ev.preventDefault();
        if (query !== '' && ready(query)) {
            updateUrl(query);
            runSearch(query);
            input.blur();
        }
    });

    var clears = document.querySelectorAll('[data-blog-search-clear]');
    for (var i = 0; i < clears.length; i++) {
        clears[i].addEventListener('click', function (ev) {
            ev.preventDefault();
            clearSearch();
        });
    }
    if (resetLink) {
        resetLink.addEventListener('click', function (ev) {
            if (serverSearch) { return; } // a normal link to the blog page
            ev.preventDefault();
            clearSearch();
        });
    }

    toggleClear(input.value !== '');
})();
