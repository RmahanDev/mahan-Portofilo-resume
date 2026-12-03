/*
 * Time on page. For a page view that the server counted, this reports two numbers to track-time.php:
 * "open" seconds, while the tab was visible, and "active" seconds, while the visitor was really using the page
 * (scrolling, moving the mouse, typing or touching the screen within the last minute).
 * Reports go out about every 30 seconds, and at once when the tab is hidden or the page is left.
 * layout_bottom.php loads this file only for counted views, so bots, the logged-in admin and 404 pages send nothing.
 */
(function () {
    'use strict';

    var script = document.currentScript;
    var token = script ? script.getAttribute('data-token') : '';
    var endpoint = script ? script.getAttribute('data-endpoint') : '';
    if (!token || !endpoint || !window.URLSearchParams || !(window.fetch || navigator.sendBeacon)) {
        return;
    }

    var TICK_MS = 5000;      // how often the clock is read; a short tick keeps the active time close to the truth (reports still go out every 30 s)
    var SEND_MS = 30000;     // send once this much open time has built up
    var IDLE_MS = 60000;     // this long without any interaction and the visitor is no longer active
    var MAX_GAP_MS = 60000;  // a longer pause between two readings (laptop asleep, frozen tab) is not counted

    var visible = document.visibilityState !== 'hidden';
    var last = Date.now();          // time of the previous reading
    var lastActivity = last;        // time of the latest interaction
    var firstActivity = null;       // first interaction since the previous reading
    var windowEnd = last + IDLE_MS; // the visitor counts as active until this time (from earlier interactions)
    var openMs = 0;
    var activeMs = 0;

    ['mousemove', 'mousedown', 'keydown', 'scroll', 'wheel', 'touchstart'].forEach(function (name) {
        window.addEventListener(name, function () {
            var t = Date.now();
            if (firstActivity === null) {
                firstActivity = t;
            }
            lastActivity = t;
        }, { capture: true, passive: true });
    });

    // Adds the time since the previous reading. Time while the tab was hidden is never added.
    // Active time is the part of this step that lies within IDLE_MS of an interaction: the window left over from
    // earlier interactions, plus the window that starts at the first interaction inside this step.
    function read() {
        var now = Date.now();
        var start = last;
        var elapsed = now - start;
        var carried = windowEnd;
        var fresh = firstActivity;
        last = now;
        windowEnd = lastActivity + IDLE_MS;
        firstActivity = null;
        if (!visible || elapsed <= 0 || elapsed > MAX_GAP_MS) {
            return;
        }
        openMs += elapsed;
        var spans = [];
        if (carried > start) {
            spans.push([start, Math.min(now, carried)]);
        }
        if (fresh !== null && fresh < now) {
            spans.push([fresh, Math.min(now, windowEnd)]);
        }
        activeMs += covered(spans);
    }

    // Total length of a list of [from, to] spans, counting overlaps once.
    function covered(spans) {
        spans.sort(function (a, b) {
            return a[0] - b[0];
        });
        var total = 0;
        var end = -Infinity;
        spans.forEach(function (s) {
            var from = Math.max(s[0], end);
            if (s[1] > from) {
                total += s[1] - from;
                end = s[1];
            }
        });
        return total;
    }

    function send(leaving) {
        read();
        var open = Math.round(openMs / 1000);
        var active = Math.min(open, Math.round(activeMs / 1000));
        openMs = 0;
        activeMs = 0;
        if (open <= 0) {
            return;
        }
        var body = new URLSearchParams();
        body.set('token', token);
        body.set('open', String(open));
        body.set('active', String(active));
        // While the page is being left, sendBeacon is the reliable choice; fetch is the fallback.
        var queued = leaving && navigator.sendBeacon ? navigator.sendBeacon(endpoint, body) : false;
        if (!queued && window.fetch) {
            fetch(endpoint, { method: 'POST', body: body, keepalive: true, credentials: 'same-origin' }).catch(function () {});
        }
    }

    setInterval(function () {
        read();
        if (openMs >= SEND_MS) {
            send(false);
        }
    }, TICK_MS);

    document.addEventListener('visibilitychange', function () {
        read();
        visible = document.visibilityState !== 'hidden';
        if (!visible) {
            send(true);
        }
    });

    window.addEventListener('pagehide', function () {
        send(true);
    });
})();
